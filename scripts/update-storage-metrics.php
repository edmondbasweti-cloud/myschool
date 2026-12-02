<?php
declare(strict_types=1);

/**
 * Update Storage Metrics for All Tenants
 *
 * Run this daily via cron:
 *   0 3 * * * php /path/to/scripts/update-storage-metrics.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

use Dotenv\Dotenv;
use E2060\Core\TenantManager;
use E2060\Services\TenantAnalyticsService;

$dotenv = Dotenv::createImmutable(BASE_PATH);
$dotenv->safeLoad();

echo "[" . date('Y-m-d H:i:s') . "] Updating storage metrics for all tenants...\n";

$manager = new TenantManager([
    'host'     => $_ENV['REGISTRY_DB_HOST']     ?? 'localhost',
    'port'     => (int)($_ENV['REGISTRY_DB_PORT'] ?? 3306),
    'database' => $_ENV['REGISTRY_DB_NAME']     ?? 'ebas_registry',
    'username' => $_ENV['REGISTRY_DB_USERNAME'] ?? $_ENV['DB_USERNAME'] ?? 'root',
    'password' => $_ENV['REGISTRY_DB_PASSWORD'] ?? $_ENV['DB_PASSWORD'] ?? '',
]);

$analytics = new TenantAnalyticsService();
$tenants   = $manager->allTenants();

foreach ($tenants as $tenant) {
    if (!$tenant['is_active']) {
        continue;
    }

    echo "  Processing {$tenant['name']} ({$tenant['slug']})... ";
    
    try {
        $analytics->updateStorageMetrics(
            (int)$tenant['id'],
            $tenant['slug'],
            $tenant['db_name']
        );
        echo "done.\n";
    } catch (\Throwable $e) {
        echo "FAILED: {$e->getMessage()}\n";
    }
}

echo "[" . date('Y-m-d H:i:s') . "] Complete.\n";
exit(0);
