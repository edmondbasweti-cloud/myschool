<?php

declare(strict_types=1);

namespace E2060\Services;

use E2060\Core\DatabaseConnectionOptions;
use PDO;
use RuntimeException;

final class PlatformSecurityService
{
    private const AUTO_BLOCK_FAILURE_THRESHOLD = 10;

    private ?PDO $registryPdo = null;

    public function useSharedConnection(PDO $pdo): void
    {
        $this->registryPdo = $pdo;
    }

    public function recordLogin(
        bool $isSuperAdmin,
        bool $succeeded,
        string $identifier,
        ?string $details = null
    ): void {
        $eventType = $isSuperAdmin ? 'super_admin.login' : 'school.login';
        $actor = $succeeded ? trim($identifier) : $this->maskIdentifier($identifier);
        $description = $details ?? sprintf(
            '%s sign-in %s.',
            $isSuperAdmin ? 'Platform administrator' : 'School user',
            $succeeded ? 'succeeded' : 'failed'
        );

        $this->record(
            $eventType,
            $succeeded ? 'success' : 'failure',
            $actor,
            $description
        );

        if (!$succeeded) {
            $this->blockRepeatedFailures($isSuperAdmin);
        }
    }

    public function recordCentralLoginFailure(string $identifier, ?string $details = null): void
    {
        $this->record(
            'central.login',
            'failure',
            $this->maskIdentifier($identifier),
            $details ?? 'Central-host sign-in failed.'
        );
        $this->blockRepeatedFailures(false);
    }

    public function record(
        string $eventType,
        string $outcome,
        ?string $actorEmail,
        string $details
    ): void {
        if (!preg_match('/^[a-z0-9._-]{1,80}$/iD', $eventType)) {
            throw new \InvalidArgumentException('Invalid security event type.');
        }
        if (!in_array($outcome, ['success', 'failure', 'warning', 'info'], true)) {
            throw new \InvalidArgumentException('Invalid security event outcome.');
        }

        $stmt = $this->registry()->prepare("
            INSERT INTO platform_security_events
                (event_type, outcome, actor_email, ip_address, user_agent, details)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $eventType,
            $outcome,
            $actorEmail !== null && $actorEmail !== '' ? mb_substr($actorEmail, 0, 254) : null,
            $_SERVER['REMOTE_ADDR'] ?? null,
            mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            mb_substr($details, 0, 1000),
        ]);
    }

    public function dashboard(string $period = '7d', string $outcome = 'all', string $search = ''): array
    {
        $search = mb_substr(trim($search), 0, 100);
        $periods = [
            '24h' => '24 HOUR',
            '7d' => '7 DAY',
            '30d' => '30 DAY',
            'all' => null,
        ];
        if (!array_key_exists($period, $periods)) {
            $period = '7d';
        }
        if (!in_array($outcome, ['all', 'success', 'failure', 'warning', 'info'], true)) {
            $outcome = 'all';
        }

        $summary = $this->registry()->query("
            SELECT
                COALESCE(SUM(event_type IN ('super_admin.login', 'school.login', 'central.login') AND outcome = 'failure'
                    AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)), 0) AS failed_logins_24h,
                COALESCE(SUM(event_type IN ('super_admin.login', 'school.login', 'central.login') AND outcome = 'success'
                    AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)), 0) AS successful_logins_24h,
                COALESCE(SUM(event_type = 'settings.updated'
                    AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)), 0) AS settings_changes_30d,
                COALESCE(SUM(created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)), 0) AS events_30d
            FROM platform_security_events
        ")->fetch(PDO::FETCH_ASSOC) ?: [];
        $summary['active_ip_blocks'] = (int)$this->registry()->query("
            SELECT COUNT(*)
            FROM platform_security_ip_blocks
            WHERE released_at IS NULL AND blocked_until > NOW()
        ")->fetchColumn();

        $suspiciousIps = $this->registry()->query("
            SELECT ip_address, COUNT(*) AS failed_attempts, MAX(created_at) AS last_attempt
            FROM platform_security_events
            WHERE event_type IN ('super_admin.login', 'school.login', 'central.login')
              AND outcome = 'failure'
              AND ip_address IS NOT NULL
              AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
            GROUP BY ip_address
            HAVING COUNT(*) >= 3
            ORDER BY failed_attempts DESC, last_attempt DESC
            LIMIT 50
        ")->fetchAll(PDO::FETCH_ASSOC);

        $activeIpBlocks = $this->registry()->query("
            SELECT ip_address, reason, source, blocked_by, blocked_until, created_at
            FROM platform_security_ip_blocks
            WHERE released_at IS NULL AND blocked_until > NOW()
            ORDER BY blocked_until DESC
            LIMIT 100
        ")->fetchAll(PDO::FETCH_ASSOC);

        $where = [];
        $params = [];
        if ($periods[$period] !== null) {
            $where[] = 'created_at >= DATE_SUB(NOW(), INTERVAL ' . $periods[$period] . ')';
        }
        if ($outcome !== 'all') {
            $where[] = 'outcome = ?';
            $params[] = $outcome;
        }
        if ($search !== '') {
            $where[] = '(event_type LIKE ? OR COALESCE(actor_email, \'\') LIKE ? OR COALESCE(ip_address, \'\') LIKE ? OR details LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like);
        }
        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $total = $this->registry()->prepare(
            'SELECT COUNT(*) FROM platform_security_events' . $whereSql
        );
        $total->execute($params);
        $events = $this->registry()->prepare(
            'SELECT id, event_type, outcome, actor_email, ip_address, user_agent, details, created_at
             FROM platform_security_events' . $whereSql . ' ORDER BY id DESC LIMIT 100'
        );
        $events->execute($params);

        return [
            'summary' => $summary,
            'events' => $events->fetchAll(PDO::FETCH_ASSOC),
            'total' => (int)$total->fetchColumn(),
            'period' => $period,
            'outcome' => $outcome,
            'search' => mb_substr($search, 0, 100),
            'checks' => $this->configurationChecks(),
            'suspicious_ips' => $suspiciousIps,
            'active_ip_blocks' => $activeIpBlocks,
        ];
    }

    public function isIpBlocked(string $ipAddress): bool
    {
        if (filter_var($ipAddress, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        $statement = $this->registry()->prepare("
            SELECT 1
            FROM platform_security_ip_blocks
            WHERE ip_address = ? AND released_at IS NULL AND blocked_until > NOW()
            LIMIT 1
        ");
        $statement->execute([$ipAddress]);

        return $statement->fetchColumn() !== false;
    }

    public function blockIp(string $ipAddress, string $reason, int $durationHours, string $actorEmail): void
    {
        if (filter_var($ipAddress, FILTER_VALIDATE_IP) === false) {
            throw new \InvalidArgumentException('Enter a valid IPv4 or IPv6 address.');
        }
        if (!in_array($durationHours, [1, 6, 24], true)) {
            throw new \InvalidArgumentException('Choose a block duration of 1, 6, or 24 hours.');
        }

        $reason = trim($reason);
        if ($reason === '') {
            throw new \InvalidArgumentException('Enter a reason for blocking this IP address.');
        }

        $this->saveIpBlock(
            $ipAddress,
            mb_substr($reason, 0, 255),
            'manual',
            trim($actorEmail),
            $durationHours
        );
    }

    public function unblockIp(string $ipAddress, string $actorEmail): void
    {
        if (filter_var($ipAddress, FILTER_VALIDATE_IP) === false) {
            throw new \InvalidArgumentException('The IP address is invalid.');
        }

        $pdo = $this->registry();
        $pdo->beginTransaction();
        try {
            $statement = $pdo->prepare("
                UPDATE platform_security_ip_blocks
                SET released_at = NOW(), released_by = ?
                WHERE ip_address = ? AND released_at IS NULL AND blocked_until > NOW()
            ");
            $statement->execute([trim($actorEmail), $ipAddress]);
            if ($statement->rowCount() === 0) {
                throw new RuntimeException('There is no active block for that IP address.');
            }

            $this->record(
                'security.ip_unblocked',
                'info',
                trim($actorEmail),
                "Removed the temporary sign-in block for {$ipAddress}."
            );
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    private function configurationChecks(): array
    {
        $environment = strtolower(trim((string)($_ENV['APP_ENV'] ?? 'production')));
        $production = $environment === 'production';
        $appUrl = strtolower(trim((string)($_ENV['APP_URL'] ?? '')));
        $httpsUrl = str_starts_with($appUrl, 'https://');
        $debug = filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $appKey = strtolower(trim((string)($_ENV['APP_KEY'] ?? '')));
        $appKeySet = $appKey !== '' && !in_array($appKey, ['changeme', 'change-me', 'your-secret-key'], true);
        $httpOnly = filter_var($_ENV['SESSION_HTTPONLY'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $secureCookies = filter_var($_ENV['SESSION_SECURE'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $sameSite = strtolower(trim((string)($_ENV['SESSION_SAMESITE'] ?? 'lax')));

        return [
            [
                'label' => 'Super Admin login rate limit',
                'status' => 'good',
                'detail' => 'Limited to 10 attempts per IP in a 15-minute window.',
            ],
            [
                'label' => 'Debug mode',
                'status' => !$debug ? 'good' : 'warning',
                'detail' => !$debug ? 'Disabled' : 'Enabled; disable it on production systems.',
            ],
            [
                'label' => 'Application key',
                'status' => $appKeySet ? 'good' : 'warning',
                'detail' => $appKeySet ? 'Configured' : 'Missing; configure APP_KEY in the environment.',
            ],
            [
                'label' => 'HTTPS',
                'status' => $httpsUrl ? 'good' : ($production ? 'warning' : 'info'),
                'detail' => $httpsUrl ? 'APP_URL uses HTTPS.' : 'APP_URL is not configured for HTTPS.',
            ],
            [
                'label' => 'Secure session cookies',
                'status' => $secureCookies ? 'good' : ($production ? 'warning' : 'info'),
                'detail' => $secureCookies ? 'Enabled' : 'Disabled; enable when serving the platform over HTTPS.',
            ],
            [
                'label' => 'HTTP-only session cookies',
                'status' => $httpOnly ? 'good' : 'warning',
                'detail' => $httpOnly ? 'Enabled' : 'Disabled; enable SESSION_HTTPONLY.',
            ],
            [
                'label' => 'SameSite session policy',
                'status' => in_array($sameSite, ['strict', 'lax'], true) ? 'good' : 'warning',
                'detail' => in_array($sameSite, ['strict', 'lax'], true) ? ucfirst($sameSite) : 'Use Strict or Lax.',
            ],
        ];
    }

    private function blockRepeatedFailures(bool $isSuperAdmin): void
    {
        $ipAddress = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        if (filter_var($ipAddress, FILTER_VALIDATE_IP) === false || $this->isIpBlocked($ipAddress)) {
            return;
        }

        $eventTypes = $isSuperAdmin
            ? ['super_admin.login']
            : ['school.login', 'central.login'];
        $threshold = $isSuperAdmin ? self::AUTO_BLOCK_FAILURE_THRESHOLD : 30;
        $placeholders = implode(', ', array_fill(0, count($eventTypes), '?'));
        $statement = $this->registry()->prepare("
            SELECT COUNT(*)
            FROM platform_security_events
            WHERE event_type IN ({$placeholders})
              AND outcome = 'failure'
              AND ip_address = ?
              AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)
        ");
        $statement->execute(array_merge($eventTypes, [$ipAddress]));
        if ((int)$statement->fetchColumn() < $threshold) {
            return;
        }

        $this->saveIpBlock(
            $ipAddress,
            sprintf(
                'Automatic temporary block after %d failed %s sign-ins.',
                $threshold,
                $isSuperAdmin ? 'Super Admin' : 'school'
            ),
            'automatic',
            null,
            1
        );
    }

    private function saveIpBlock(
        string $ipAddress,
        string $reason,
        string $source,
        ?string $actorEmail,
        int $durationHours
    ): void {
        $pdo = $this->registry();
        $pdo->beginTransaction();
        try {
            $statement = $pdo->prepare("
                INSERT INTO platform_security_ip_blocks
                    (ip_address, reason, source, blocked_by, blocked_until, released_at, released_by)
                VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL {$durationHours} HOUR), NULL, NULL)
                ON DUPLICATE KEY UPDATE
                    reason = VALUES(reason),
                    source = VALUES(source),
                    blocked_by = VALUES(blocked_by),
                    blocked_until = GREATEST(blocked_until, VALUES(blocked_until)),
                    released_at = NULL,
                    released_by = NULL
            ");
            $statement->execute([$ipAddress, $reason, $source, $actorEmail]);

            $this->record(
                'security.ip_blocked',
                'warning',
                $actorEmail,
                sprintf(
                    '%s temporary sign-in block applied to %s for %d hour(s): %s',
                    ucfirst($source),
                    $ipAddress,
                    $durationHours,
                    $reason
                )
            );
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    private function maskIdentifier(string $identifier): string
    {
        $identifier = trim($identifier);
        if (str_contains($identifier, '@')) {
            [$name, $domain] = explode('@', $identifier, 2);
            return substr($name, 0, 1) . '***@' . $domain;
        }
        return $identifier === '' ? 'Unknown' : substr($identifier, 0, 1) . '***';
    }

    private function registry(): PDO
    {
        if ($this->registryPdo !== null) {
            return $this->registryPdo;
        }

        $host = $_ENV['DB_HOST'] ?? 'localhost';
        $port = (int)($_ENV['DB_PORT'] ?? 3306);
        $database = $_ENV['DB_DATABASE'] ?? 'e2060_school';
        $username = $_ENV['DB_USERNAME'] ?? 'root';
        $password = $_ENV['DB_PASSWORD'] ?? '';

        if (!preg_match('/^[A-Za-z0-9_]{1,64}$/D', $database)) {
            throw new RuntimeException('Invalid shared database name.');
        }

        $this->registryPdo = new PDO(
            "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
            $username,
            $password,
            DatabaseConnectionOptions::forHost($host, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ])
        );

        return $this->registryPdo;
    }
}
