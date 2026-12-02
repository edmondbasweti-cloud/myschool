<?php
declare(strict_types=1);

/**
 * Backup All Schools
 *
 * Run daily via cron:
 *   0 2 * * * php /path/to/scripts/backup-all-schools.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

use Dotenv\Dotenv;
use E2060\Core\TenantManager;
use E2060\Services\BackupService;

$dotenv = Dotenv::createImmutable(BASE_PATH);
$dotenv->safeLoad();

echo "\n╔════════════════════════════════════════════════════════════╗\n";
echo "║      EBAS SOFTWARES — Automated School Backups             ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n\n";
echo "[" . date('Y-m-d H:i:s') . "] Starting backup process...\n\n";

$manager = new TenantManager([
    'host'     => $_ENV['REGISTRY_DB_HOST']     ?? 'localhost',
    'port'     => (int)($_ENV['REGISTRY_DB_PORT'] ?? 3306),
    'database' => $_ENV['REGISTRY_DB_NAME']     ?? 'ebas_registry',
    'username' => $_ENV['REGISTRY_DB_USERNAME'] ?? $_ENV['DB_USERNAME'] ?? 'root',
    'password' => $_ENV['REGISTRY_DB_PASSWORD'] ?? $_ENV['DB_PASSWORD'] ?? '',
]);

$backup  = new BackupService();
$tenants = $manager->allTenants();

$total   = 0;
$success = 0;
$failed  = 0;

echo "Found " . count($tenants) . " schools.\n\n";

foreach ($tenants as $tenant) {
    if (!$tenant['is_active']) {
        continue;
    }

    $total++;
    echo "  [{$total}] {$tenant['name']} ({$tenant['slug']})...\n";

    try {
        $result = $backup->backupSchool($tenant['slug'], $tenant['db_name'], $tenant);
        
        if (isset($result['db'])) {
            echo "      ✓ Database: {$result['db']}\n";
        } else {
            echo "      ✗ Database: {$result['db_error']}\n";
        }

        if (isset($result['files'])) {
            echo "      ✓ Files: {$result['files']}\n";
        } else {
            echo "      ✗ Files: {$result['files_error']}\n";
        }

        if (isset($result['db']) && isset($result['files'])) {
            $success++;
        } else {
            $failed++;
        }
    } catch (\Throwable $e) {
        echo "      ✗ FAILED: {$e->getMessage()}\n";
        $failed++;
    }

    echo "\n";
}

// Cleanup old backups
echo "Cleaning up old backups (retention: " . ($_ENV['BACKUP_RETENTION_DAYS'] ?? 30) . " days)...\n";
$deleted = $backup->cleanupOldBackups();
echo "  Deleted {$deleted} old backup file(s).\n\n";

echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║  BACKUP SUMMARY                                            ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n";
echo "  Total schools:   {$total}\n";
echo "  Successful:      {$success}\n";
echo "  Failed:          {$failed}\n";
echo "  Deleted old:     {$deleted} files\n";
echo "\n[" . date('Y-m-d H:i:s') . "] Backup process complete.\n\n";

exit($failed > 0 ? 1 : 0);
