<?php
declare(strict_types=1);

/**
 * EBAS SOFTWARES — Deactivate/Activate Tenant CLI
 * Usage:
 *   php scripts/deactivate-tenant.php --slug=greenfield-academy
 *   php scripts/deactivate-tenant.php --slug=greenfield-academy --activate
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

use Dotenv\Dotenv;
use E2060\Services\TenantProvisioningService;
use E2060\Core\TenantManager;

$dotenv = Dotenv::createImmutable(BASE_PATH);
$dotenv->safeLoad();

$opts     = getopt('', ['slug:', 'activate']);
$slug     = $opts['slug'] ?? null;
$activate = isset($opts['activate']);

if (!$slug) {
    echo "\nUsage: php scripts/deactivate-tenant.php --slug=school-slug [--activate]\n\n";
    exit(1);
}

$manager = new TenantManager([
    'host'     => $_ENV['REGISTRY_DB_HOST']     ?? 'localhost',
    'port'     => (int)($_ENV['REGISTRY_DB_PORT'] ?? 3306),
    'database' => $_ENV['REGISTRY_DB_NAME']     ?? 'ebas_registry',
    'username' => $_ENV['REGISTRY_DB_USERNAME'] ?? $_ENV['DB_USERNAME'] ?? 'root',
    'password' => $_ENV['REGISTRY_DB_PASSWORD'] ?? $_ENV['DB_PASSWORD'] ?? '',
]);

// Find the tenant
$tenants = $manager->allTenants();
$tenant  = null;
foreach ($tenants as $t) {
    if ($t['slug'] === $slug) {
        $tenant = $t;
        break;
    }
}

if (!$tenant) {
    echo "\nError: No tenant found with slug '{$slug}'.\n\n";
    exit(1);
}

$provisioner = new TenantProvisioningService();
$provisioner->setActive((int)$tenant['id'], $activate);

$action = $activate ? 'activated' : 'deactivated';
echo "\n  ✓ School '{$tenant['name']}' has been {$action}.\n\n";
exit(0);
