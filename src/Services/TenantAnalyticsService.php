<?php
declare(strict_types=1);

namespace E2060\Services;

use E2060\Core\TenantManager;
use PDO;
use PDOException;
use RuntimeException;

/**
 * TenantAnalyticsService
 *
 * Tracks and reports per-school usage metrics:
 * - Requests per day
 * - Unique users per day
 * - Storage used (uploads)
 * - Database size
 */
class TenantAnalyticsService
{
    private ?PDO $registryPdo = null;

    // ----------------------------------------------------------------
    // Track Usage
    // ----------------------------------------------------------------

    /**
     * Record a request for the current tenant.
     */
    public function trackRequest(int $tenantId, ?int $userId = null): void
    {
        $pdo = $this->registry();
        $today = date('Y-m-d');

        // Insert real-time metric
        $stmt = $pdo->prepare("
            INSERT INTO tenant_usage_realtime (tenant_id, metric, value)
            VALUES (?, 'request', 1)
        ");
        $stmt->execute([$tenantId]);

        $newUniqueUser = 0;
        if ($userId !== null && $userId > 0) {
            $stmt = $pdo->prepare("
                INSERT INTO tenant_usage_users_daily (tenant_id, date, user_id)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE user_id = VALUES(user_id)
            ");
            $stmt->execute([$tenantId, $today, $userId]);
            $newUniqueUser = $stmt->rowCount() === 1 ? 1 : 0;
        }

        // Update daily aggregate
        $stmt = $pdo->prepare("
            INSERT INTO tenant_usage_daily (tenant_id, date, request_count, unique_users)
            VALUES (?, ?, 1, ?)
            ON DUPLICATE KEY UPDATE 
                request_count = request_count + 1,
                unique_users = unique_users + VALUES(unique_users)
        ");
        $stmt->execute([$tenantId, $today, $newUniqueUser]);
    }

    /**
     * Record a login for analytics.
     */
    public function trackLogin(int $tenantId): void
    {
        $pdo  = $this->registry();
        $stmt = $pdo->prepare("
            INSERT INTO tenant_usage_realtime (tenant_id, metric, value)
            VALUES (?, 'login', 1)
        ");
        $stmt->execute([$tenantId]);
    }

    /**
     * Record an error for monitoring.
     */
    public function trackError(int $tenantId): void
    {
        $pdo  = $this->registry();
        $stmt = $pdo->prepare("
            INSERT INTO tenant_usage_realtime (tenant_id, metric, value)
            VALUES (?, 'error', 1)
        ");
        $stmt->execute([$tenantId]);
    }

    // ----------------------------------------------------------------
    // Calculate Storage & DB Size (run via cron daily)
    // ----------------------------------------------------------------

    /**
     * Update storage and DB size for a tenant.
     */
    public function updateStorageMetrics(int $tenantId, string $slug, string $dbName): void
    {
        // Calculate storage used (uploads directory)
        $uploadPath = BASE_PATH . "/public/uploads/{$slug}";
        $storageMb  = $this->getDirectorySize($uploadPath);

        // Calculate database size
        $dbSizeMb = $this->getDatabaseSize($dbName);

        // Update daily record
        $today = date('Y-m-d');
        $pdo   = $this->registry();
        $stmt  = $pdo->prepare("
            INSERT INTO tenant_usage_daily (tenant_id, date, storage_mb, db_size_mb, request_count)
            VALUES (?, ?, ?, ?, 0)
            ON DUPLICATE KEY UPDATE
                storage_mb = VALUES(storage_mb),
                db_size_mb = VALUES(db_size_mb)
        ");
        $stmt->execute([$tenantId, $today, $storageMb, $dbSizeMb]);
    }

    // ----------------------------------------------------------------
    // Reporting
    // ----------------------------------------------------------------

    /**
     * Get daily usage for a tenant over the last N days.
     */
    public function getDailyUsage(int $tenantId, int $days = 30): array
    {
        $pdo  = $this->registry();
        $stmt = $pdo->prepare("
            SELECT date, request_count, unique_users, storage_mb, db_size_mb
            FROM tenant_usage_daily
            WHERE tenant_id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
            ORDER BY date DESC
        ");
        $stmt->execute([$tenantId, $days]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get summary stats for a tenant.
     */
    public function getSummary(int $tenantId): array
    {
        $pdo  = $this->registry();
        $stmt = $pdo->prepare("
            SELECT 
                SUM(request_count) as total_requests,
                MAX(unique_users) as max_users,
                AVG(storage_mb) as avg_storage_mb,
                MAX(db_size_mb) as latest_db_mb
            FROM tenant_usage_daily
            WHERE tenant_id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        ");
        $stmt->execute([$tenantId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Get real-time request count for the current hour.
     */
    public function getHourlyRequestCount(int $tenantId): int
    {
        $pdo  = $this->registry();
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count
            FROM tenant_usage_realtime
            WHERE tenant_id = ? 
              AND metric = 'request'
              AND timestamp >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ");
        $stmt->execute([$tenantId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)($row['count'] ?? 0);
    }

    /**
     * Get all tenants' usage (super-admin dashboard).
     */
    public function getAllTenantsUsage(): array
    {
        $pdo  = $this->registry();
        $stmt = $pdo->query("
            SELECT 
                t.id,
                t.name,
                t.slug,
                t.plan,
                COALESCE(SUM(u.request_count), 0) as total_requests,
                COALESCE(MAX(u.unique_users), 0) as max_daily_users,
                COALESCE(MAX(u.storage_mb), 0) as storage_mb,
                COALESCE(MAX(u.db_size_mb), 0) as db_size_mb
            FROM tenants t
            LEFT JOIN tenant_usage_daily u ON t.id = u.tenant_id
                AND u.date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            WHERE t.is_active = 1
            GROUP BY t.id, t.name, t.slug, t.plan
            ORDER BY total_requests DESC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Collect enrollment and finance totals from a tenant database.
     */
    public function getSchoolOverview(array $tenant): array
    {
        $overview = [
            'connection_available' => false,
            'students_available' => false,
            'finance_available' => false,
            'students_total' => null,
            'students_active' => null,
            'gender_male' => null,
            'gender_female' => null,
            'gender_other' => null,
            'gender_unspecified' => null,
            'fees_billed' => null,
            'fees_collected' => null,
            'fees_outstanding' => null,
            'invoices_total' => null,
            'invoices_paid' => null,
            'payments_approved' => null,
        ];

        $tenantId = (int)($tenant['id'] ?? 0);
        $database = (string)($tenant['db_name'] ?? '');
        if ($database === '') {
            error_log("School overview unavailable for tenant {$tenantId}: database name is missing.");
            return $overview;
        }

        try {
            $pdo = new PDO(
                sprintf(
                    'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                    (string)($tenant['db_host'] ?? 'localhost'),
                    (int)($tenant['db_port'] ?? 3306),
                    $database
                ),
                (string)($tenant['db_username'] ?? ''),
                (string)($tenant['db_password'] ?? ''),
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
            $overview['connection_available'] = true;
        } catch (PDOException $e) {
            error_log("School overview database connection failed for tenant {$tenantId} ({$database}): " . $e->getMessage());
            return $overview;
        }

        try {
            $studentStats = $pdo->query("
                SELECT COUNT(*) AS students_total,
                       COALESCE(SUM(is_active = 1), 0) AS students_active,
                       COALESCE(SUM(gender = 'Male'), 0) AS gender_male,
                       COALESCE(SUM(gender = 'Female'), 0) AS gender_female,
                       COALESCE(SUM(gender = 'Other'), 0) AS gender_other,
                       COALESCE(SUM(gender IS NULL OR gender NOT IN ('Male', 'Female', 'Other')), 0) AS gender_unspecified
                FROM students
                WHERE deleted_at IS NULL
            ")->fetch();

            if ($studentStats !== false) {
                foreach ($studentStats as $key => $value) {
                    $overview[$key] = (int)$value;
                }
                $overview['students_available'] = true;
            }
        } catch (PDOException $e) {
            error_log("School enrollment metrics unavailable for tenant {$tenantId} ({$database}): " . $e->getMessage());
        }

        try {
            $invoiceStats = $pdo->query("
                SELECT COUNT(*) AS invoices_total,
                       COALESCE(SUM(status = 'Paid'), 0) AS invoices_paid,
                       COALESCE(SUM(total_amount), 0) AS fees_billed,
                       COALESCE(SUM(CASE WHEN status NOT IN ('Paid', 'Waived', 'Cancelled') THEN balance ELSE 0 END), 0) AS fees_outstanding
                FROM invoices
                WHERE status <> 'Cancelled'
            ")->fetch();

            $paymentStats = $pdo->query("
                SELECT COUNT(*) AS payments_approved,
                       COALESCE(SUM(p.amount), 0) AS fees_collected
                FROM payments p
                LEFT JOIN finance_payment_reviews r ON r.payment_id = p.id
                WHERE COALESCE(r.status, 'Approved') = 'Approved'
            ")->fetch();

            if ($invoiceStats !== false && $paymentStats !== false) {
                $overview['invoices_total'] = (int)$invoiceStats['invoices_total'];
                $overview['invoices_paid'] = (int)$invoiceStats['invoices_paid'];
                $overview['fees_billed'] = (float)$invoiceStats['fees_billed'];
                $overview['fees_outstanding'] = (float)$invoiceStats['fees_outstanding'];
                $overview['payments_approved'] = (int)$paymentStats['payments_approved'];
                $overview['fees_collected'] = (float)$paymentStats['fees_collected'];
                $overview['finance_available'] = true;
            }
        } catch (PDOException $e) {
            error_log("School finance metrics unavailable for tenant {$tenantId} ({$database}): " . $e->getMessage());
        }

        return $overview;
    }

    // ----------------------------------------------------------------
    // Private Helpers
    // ----------------------------------------------------------------

    private function getDirectorySize(string $path): float
    {
        if (!is_dir($path)) {
            return 0.0;
        }

        $size = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path)) as $file) {
            if ($file->isFile()) {
                $size += $file->getSize();
            }
        }

        return round($size / 1024 / 1024, 2); // Convert to MB
    }

    private function getDatabaseSize(string $dbName): float
    {
        try {
            $pdo  = $this->registry();
            $stmt = $pdo->prepare("
                SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb
                FROM information_schema.tables
                WHERE table_schema = ?
            ");
            $stmt->execute([$dbName]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return (float)($row['size_mb'] ?? 0);
        } catch (\Throwable $e) {
            error_log("Failed to get DB size for {$dbName}: " . $e->getMessage());
            return 0.0;
        }
    }

    private function registry(): PDO
    {
        if ($this->registryPdo !== null) {
            return $this->registryPdo;
        }

        $host   = $_ENV['REGISTRY_DB_HOST']     ?? $_ENV['DB_HOST']     ?? 'localhost';
        $port   = (int)($_ENV['REGISTRY_DB_PORT'] ?? $_ENV['DB_PORT']   ?? 3306);
        $dbName = $_ENV['REGISTRY_DB_NAME']     ?? 'ebas_registry';
        $user   = $_ENV['REGISTRY_DB_USERNAME'] ?? $_ENV['DB_USERNAME'] ?? 'root';
        $pass   = $_ENV['REGISTRY_DB_PASSWORD'] ?? $_ENV['DB_PASSWORD'] ?? '';

        $this->registryPdo = new PDO(
            "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4",
            $user,
            $pass,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );

        return $this->registryPdo;
    }
}
