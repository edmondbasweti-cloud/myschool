<?php
declare(strict_types=1);

/**
 * EBAS SOFTWARES — List Tenants CLI
 * Usage: php scripts/list-tenants.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

use Dotenv\Dotenv;
use E2060\Core\TenantManager;

$dotenv = Dotenv::createImmutable(BASE_PATH);
$dotenv->safeLoad();

$manager = new TenantManager([
    'host'     => $_ENV['REGISTRY_DB_HOST']     ?? 'localhost',
    'port'     => (int)($_ENV['REGISTRY_DB_PORT'] ?? 3306),
    'database' => $_ENV['REGISTRY_DB_NAME']     ?? 'ebas_registry',
    'username' => $_ENV['REGISTRY_DB_USERNAME'] ?? $_ENV['DB_USERNAME'] ?? 'root',
    'password' => $_ENV['REGISTRY_DB_PASSWORD'] ?? $_ENV['DB_PASSWORD'] ?? '',
]);

$tenants = $manager->allTenants();

echo "\n  Registered Schools (" . count($tenants) . ")\n";
echo "  " . str_repeat('-', 70) . "\n";
printf("  %-3s  %-30s  %-20s  %-10s  %s\n", 'ID', 'School Name', 'Slug', 'Plan', 'Status');
echo "  " . str_repeat('-', 70) . "\n";

foreach ($tenants as $t) {
    printf(
        "  %-3d  %-30s  %-20s  %-10s  %s\n",
        $t['id'],
        substr($t['name'], 0, 30),
        $t['slug'],
        $t['plan'],
        $t['is_active'] ? 'Active' : 'Inactive'
    );
}

echo "\n";
exit(0);
