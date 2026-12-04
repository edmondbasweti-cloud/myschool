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
    public function __construct(private TenantManager $tenantManager)
    {}

    // ----------------------------------------------------------------
    // Track Usage
    // ----------------------------------------------------------------

    /**
     * Record a request for the current tenant.
     */
    public function trackRequest(int $tenantId, ?int $userId = null, ?string $module = null): void
    {
        $pdo = $this->registry();
        $today = date('Y-m-d');

        if ($module !== null && !preg_match('/^[a-z][a-z0-9_]{0,30}$/D', $module)) {
            throw new \InvalidArgumentException('Invalid analytics module.');
        }

        // Store one real-time row per request, classified when its module is known.
        $stmt = $pdo->prepare("
            INSERT INTO tenant_usage_realtime (tenant_id, metric, value)
            VALUES (?, ?, 1)
        ");
        $stmt->execute([$tenantId, $module === null ? 'request' : 'module_' . $module]);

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
    public function updateStorageMetrics(int $tenantId, string $slug): void
    {
        $uploadPath = PUBLIC_PATH . "/uploads/{$slug}";
        $storageMb  = $this->getDirectorySize($uploadPath);
        $dbSizeMb   = $this->getDatabaseSize();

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
              AND (metric = 'request' OR LEFT(metric, 7) = 'module_')
              AND timestamp >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ");
        $stmt->execute([$tenantId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)($row['count'] ?? 0);
    }

    /**
     * Get all tenants' usage (super-admin dashboard).
     */
    public function getAllTenantsUsage(?PDO $pdo = null): array
    {
        $pdo = $pdo ?? $this->registry();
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
     * Get categorized requests per active tenant for the last 30 days.
     */
    public function getAllTenantsModuleUsage(): array
    {
        $pdo = $this->registry();
        $moduleRows = $pdo->query("
            SELECT tenant_id, SUBSTRING(metric, 8) AS module, SUM(value) AS request_count
            FROM tenant_usage_realtime
            WHERE LEFT(metric, 7) = 'module_'
              AND timestamp >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            GROUP BY tenant_id, SUBSTRING(metric, 8)
        ")->fetchAll(PDO::FETCH_ASSOC);

        $moduleUsage = [];
        foreach ($moduleRows as $moduleRow) {
            $tenantId = (int)$moduleRow['tenant_id'];
            $moduleUsage[$tenantId][(string)$moduleRow['module']] = (int)$moduleRow['request_count'];
        }

        return $moduleUsage;
    }

    /**
     * Collect enrollment and finance totals for all schools in the shared database.
     */
    public function getAllSchoolsOverview(array $tenants, ?PDO $pdo = null): array
    {
        $overviews = [];
        foreach ($tenants as $tenant) {
            $tenantId = (int)($tenant['id'] ?? 0);
            if ($tenantId > 0) {
                $overviews[$tenantId] = $this->emptySchoolOverview();
            }
        }
        if ($overviews === []) {
            return [];
        }

        try {
            $pdo = $pdo ?? $this->mainDb();
        } catch (PDOException $exception) {
            error_log('School overview DB connection failed: ' . $exception->getMessage());
            return $overviews;
        }

        foreach ($overviews as &$overview) {
            $overview['connection_available'] = true;
        }
        unset($overview);

        try {
            $studentsByTenant = $pdo->query("
                SELECT tenant_id,
                       COUNT(*) AS students_total,
                       COALESCE(SUM(is_active = 1), 0) AS students_active,
                       COALESCE(SUM(gender = 'Male'), 0) AS gender_male,
                       COALESCE(SUM(gender = 'Female'), 0) AS gender_female,
                       COALESCE(SUM(gender = 'Other'), 0) AS gender_other,
                       COALESCE(SUM(gender IS NULL OR gender NOT IN ('Male','Female','Other')), 0) AS gender_unspecified
                FROM students
                WHERE deleted_at IS NULL
                GROUP BY tenant_id
            ")->fetchAll(PDO::FETCH_ASSOC);

            foreach ($overviews as &$overview) {
                $overview['students_available'] = true;
                foreach ([
                    'students_total',
                    'students_active',
                    'gender_male',
                    'gender_female',
                    'gender_other',
                    'gender_unspecified',
                ] as $key) {
                    $overview[$key] = 0;
                }
            }
            unset($overview);

            foreach ($studentsByTenant as $row) {
                $tenantId = (int)$row['tenant_id'];
                if (!isset($overviews[$tenantId])) {
                    continue;
                }
                foreach ([
                    'students_total',
                    'students_active',
                    'gender_male',
                    'gender_female',
                    'gender_other',
                    'gender_unspecified',
                ] as $key) {
                    $overviews[$tenantId][$key] = (int)$row[$key];
                }
            }
        } catch (PDOException $exception) {
            error_log('School enrollment metrics unavailable: ' . $exception->getMessage());
        }

        try {
            $invoicesByTenant = $pdo->query("
                SELECT tenant_id,
                       COUNT(*) AS invoices_total,
                       COALESCE(SUM(status = 'Paid'), 0) AS invoices_paid,
                       COALESCE(SUM(total_amount), 0) AS fees_billed,
                       COALESCE(SUM(CASE WHEN status NOT IN ('Paid','Waived','Cancelled') THEN balance ELSE 0 END), 0) AS fees_outstanding
                FROM invoices
                WHERE status <> 'Cancelled'
                GROUP BY tenant_id
            ")->fetchAll(PDO::FETCH_ASSOC);

            $paymentsByTenant = $pdo->query("
                SELECT p.tenant_id,
                       COUNT(*) AS payments_approved,
                       COALESCE(SUM(p.amount), 0) AS fees_collected
                FROM payments p
                LEFT JOIN finance_payment_reviews r ON r.payment_id = p.id
                WHERE COALESCE(r.status, 'Approved') = 'Approved'
                GROUP BY p.tenant_id
            ")->fetchAll(PDO::FETCH_ASSOC);

            foreach ($overviews as &$overview) {
                $overview['finance_available'] = true;
                $overview['invoices_total'] = 0;
                $overview['invoices_paid'] = 0;
                $overview['fees_billed'] = 0.0;
                $overview['fees_collected'] = 0.0;
                $overview['fees_outstanding'] = 0.0;
                $overview['payments_approved'] = 0;
            }
            unset($overview);

            foreach ($invoicesByTenant as $row) {
                $tenantId = (int)$row['tenant_id'];
                if (!isset($overviews[$tenantId])) {
                    continue;
                }
                $overviews[$tenantId]['invoices_total'] = (int)$row['invoices_total'];
                $overviews[$tenantId]['invoices_paid'] = (int)$row['invoices_paid'];
                $overviews[$tenantId]['fees_billed'] = (float)$row['fees_billed'];
                $overviews[$tenantId]['fees_outstanding'] = (float)$row['fees_outstanding'];
            }

            foreach ($paymentsByTenant as $row) {
                $tenantId = (int)$row['tenant_id'];
                if (!isset($overviews[$tenantId])) {
                    continue;
                }
                $overviews[$tenantId]['payments_approved'] = (int)$row['payments_approved'];
                $overviews[$tenantId]['fees_collected'] = (float)$row['fees_collected'];
            }
        } catch (PDOException $exception) {
            error_log('School finance metrics unavailable: ' . $exception->getMessage());
        }

        return $overviews;
    }

    /**
     * Collect enrollment and finance totals from one school.
     */
    public function getSchoolOverview(array $tenant): array
    {
        $overview = $this->emptySchoolOverview();

        $tenantId = (int)($tenant['id'] ?? 0);
        if ($tenantId === 0) {
            return $overview;
        }

        // Single-DB: query the shared main database scoped by tenant_id
        try {
            $pdo = $this->mainDb();
            $overview['connection_available'] = true;
        } catch (PDOException $e) {
            error_log("School overview DB connection failed for tenant {$tenantId}: " . $e->getMessage());
            return $overview;
        }

        try {
            $studentStats = $pdo->prepare("
                SELECT COUNT(*) AS students_total,
                       COALESCE(SUM(is_active = 1), 0) AS students_active,
                       COALESCE(SUM(gender = 'Male'), 0) AS gender_male,
                       COALESCE(SUM(gender = 'Female'), 0) AS gender_female,
                       COALESCE(SUM(gender = 'Other'), 0) AS gender_other,
                       COALESCE(SUM(gender IS NULL OR gender NOT IN ('Male','Female','Other')), 0) AS gender_unspecified
                FROM students WHERE tenant_id = ? AND deleted_at IS NULL
            ");
            $studentStats->execute([$tenantId]);
            $row = $studentStats->fetch();
            if ($row !== false) {
                foreach ($row as $key => $value) {
                    $overview[$key] = (int)$value;
                }
                $overview['students_available'] = true;
            }
        } catch (PDOException $e) {
            error_log("School enrollment metrics unavailable for tenant {$tenantId}: " . $e->getMessage());
        }

        try {
            $invoiceStats = $pdo->prepare("
                SELECT COUNT(*) AS invoices_total,
                       COALESCE(SUM(status = 'Paid'), 0) AS invoices_paid,
                       COALESCE(SUM(total_amount), 0) AS fees_billed,
                       COALESCE(SUM(CASE WHEN status NOT IN ('Paid','Waived','Cancelled') THEN balance ELSE 0 END), 0) AS fees_outstanding
                FROM invoices WHERE tenant_id = ? AND status <> 'Cancelled'
            ");
            $invoiceStats->execute([$tenantId]);
            $iRow = $invoiceStats->fetch();

            $paymentStats = $pdo->prepare("
                SELECT COUNT(*) AS payments_approved,
                       COALESCE(SUM(p.amount), 0) AS fees_collected
                FROM payments p
                LEFT JOIN finance_payment_reviews r ON r.payment_id = p.id
                WHERE p.tenant_id = ? AND COALESCE(r.status, 'Approved') = 'Approved'
            ");
            $paymentStats->execute([$tenantId]);
            $pRow = $paymentStats->fetch();

            if ($iRow !== false && $pRow !== false) {
                $overview['invoices_total']    = (int)$iRow['invoices_total'];
                $overview['invoices_paid']     = (int)$iRow['invoices_paid'];
                $overview['fees_billed']       = (float)$iRow['fees_billed'];
                $overview['fees_outstanding']  = (float)$iRow['fees_outstanding'];
                $overview['payments_approved'] = (int)$pRow['payments_approved'];
                $overview['fees_collected']    = (float)$pRow['fees_collected'];
                $overview['finance_available'] = true;
            }
        } catch (PDOException $e) {
            error_log("School finance metrics unavailable for tenant {$tenantId}: " . $e->getMessage());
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

    private function getDatabaseSize(): float
    {
        try {
            $dbName = $_ENV['DB_DATABASE'] ?? '';
            if ($dbName === '') return 0.0;
            $pdo  = $this->registry();
            $stmt = $pdo->prepare("
                SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb
                FROM information_schema.tables WHERE table_schema = ?
            ");
            $stmt->execute([$dbName]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return (float)($row['size_mb'] ?? 0);
        } catch (\Throwable $e) {
            error_log('Failed to get DB size: ' . $e->getMessage());
            return 0.0;
        }
    }

    private function mainDb(): PDO
    {
        return $this->tenantManager->databaseConnection();
    }

    private function registry(): PDO
    {
        return $this->tenantManager->databaseConnection();
    }

    private function emptySchoolOverview(): array
    {
        return [
            'connection_available' => false,
            'students_available'   => false,
            'finance_available'    => false,
            'students_total'       => null,
            'students_active'      => null,
            'gender_male'          => null,
            'gender_female'        => null,
            'gender_other'         => null,
            'gender_unspecified'   => null,
            'fees_billed'          => null,
            'fees_collected'       => null,
            'fees_outstanding'     => null,
            'invoices_total'       => null,
            'invoices_paid'        => null,
            'payments_approved'    => null,
        ];
    }
}
