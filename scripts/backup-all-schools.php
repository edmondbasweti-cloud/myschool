<?php declare(strict_types=1);

/**
 * Backup All Schools — Single-DB Edition
 *
 * One shared database backup + per-school file backups.
 * Run daily via cron:
 *   0 2 * * * php /path/to/scripts/backup-all-schools.php
 */

if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only.'); }

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

$configPath = BASE_PATH . '/config.php';
if (is_file($configPath)) {
    foreach (require $configPath as $k => $v) { $_ENV[$k] = $v; }
} else {
    (new Dotenv\Dotenv(BASE_PATH))->safeLoad();
}

use E2060\Core\TenantManager;
use E2060\Services\BackupService;

echo "\n╔════════════════════════════════════════════════════════════╗\n";
echo "║      EBAS SOFTWARES — Automated School Backups             ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n\n";
echo "[" . date('Y-m-d H:i:s') . "] Starting backup process...\n\n";

$manager = new TenantManager([
    'host'             => $_ENV['DB_HOST'] ?? 'localhost',
    'port'             => (int)($_ENV['DB_PORT'] ?? 3306),
    'database'         => $_ENV['DB_DATABASE'] ?? 'e2060_school',
    'username'         => $_ENV['DB_USERNAME'] ?? 'root',
    'password'         => $_ENV['DB_PASSWORD'] ?? '',
    'saas_base_domain' => $_ENV['SAAS_BASE_DOMAIN']     ?? '',
]);

$backup  = new BackupService();
$tenants = $manager->allTenants();
$active  = array_filter($tenants, fn($t) => (bool)$t['is_active']);

echo "Found " . count($tenants) . " schools (" . count($active) . " active).\n\n";

// ----------------------------------------------------------------
// Step 1: Single shared DB backup (covers ALL schools)
// ----------------------------------------------------------------
echo "  [DB] Backing up shared database (" . ($_ENV['DB_DATABASE'] ?? 'e2060_school') . ")...\n";
$dbBackupFile = null;
try {
    $dbBackupFile = $backup->backupDatabase('shared');
    echo "       ✓ {$dbBackupFile}\n\n";
} catch (\Throwable $e) {
    echo "       ✗ FAILED: " . $e->getMessage() . "\n\n";
}

// ----------------------------------------------------------------
// Step 2: Per-school file backups
// ----------------------------------------------------------------
$fileSuccess = 0;
$fileFailed  = 0;

foreach ($active as $tenant) {
    echo "  [Files] {$tenant['name']} ({$tenant['slug']})...";
    try {
        $file = $backup->backupFiles($tenant['slug']);
        echo " ✓ {$file}\n";
        $fileSuccess++;
    } catch (\Throwable $e) {
        echo " ✗ " . $e->getMessage() . "\n";
        $fileFailed++;
    }
}

// ----------------------------------------------------------------
// Cleanup
// ----------------------------------------------------------------
echo "\nCleaning up old backups (retention: " . ($_ENV['BACKUP_RETENTION_DAYS'] ?? 30) . " days)...\n";
$deleted = $backup->cleanupOldBackups();
echo "  Deleted {$deleted} old backup file(s).\n\n";

echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║  BACKUP SUMMARY                                            ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n";
echo "  DB backup    : " . ($dbBackupFile ? "✓ {$dbBackupFile}" : "✗ failed") . "\n";
echo "  File backups : {$fileSuccess} succeeded, {$fileFailed} failed\n";
echo "  Deleted old  : {$deleted} files\n";
echo "\n[" . date('Y-m-d H:i:s') . "] Backup process complete.\n\n";

exit(($dbBackupFile === null || $fileFailed > 0) ? 1 : 0);
