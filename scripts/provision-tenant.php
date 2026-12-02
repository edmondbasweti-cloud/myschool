<?php
declare(strict_types=1);

/**
 * EBAS SOFTWARES — Tenant Provisioning CLI Script
 *
 * Usage:
 *   php scripts/provision-tenant.php --name="Greenfield Academy" --slug=greenfield-academy
 *
 * Optional flags:
 *   --db-host=localhost
 *   --db-user=root
 *   --db-pass=secret
 *   --plan=trial|basic|premium|enterprise
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script must be run from the command line.');
}

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/vendor/autoload.php';

use Dotenv\Dotenv;
use E2060\Services\TenantProvisioningService;
use E2060\Core\TenantManager;

// Load .env
$dotenv = Dotenv::createImmutable(BASE_PATH);
$dotenv->safeLoad();

// ----------------------------------------------------------------
// Parse arguments
// ----------------------------------------------------------------
$opts = getopt('', [
    'name:',
    'slug:',
    'db-host::',
    'db-user::',
    'db-pass::',
    'plan::',
    'list',
]);

// --list: show all tenants
if (isset($opts['list'])) {
    $manager = new TenantManager([
        'host'     => $_ENV['REGISTRY_DB_HOST']     ?? 'localhost',
        'port'     => (int)($_ENV['REGISTRY_DB_PORT'] ?? 3306),
        'database' => $_ENV['REGISTRY_DB_NAME']     ?? 'ebas_registry',
        'username' => $_ENV['REGISTRY_DB_USERNAME'] ?? $_ENV['DB_USERNAME'] ?? 'root',
        'password' => $_ENV['REGISTRY_DB_PASSWORD'] ?? $_ENV['DB_PASSWORD'] ?? '',
    ]);
    $tenants = $manager->allTenants();
    echo "\n  Registered Schools (" . count($tenants) . ")\n";
    echo "  " . str_repeat('-', 60) . "\n";
    foreach ($tenants as $t) {
        $status = $t['is_active'] ? '✓ active  ' : '✗ inactive';
        printf("  [%s] %-30s  slug: %-20s  db: %s\n",
            $status,
            $t['name'],
            $t['slug'],
            $t['db_name']
        );
    }
    echo "\n";
    exit(0);
}

// Validate required args
if (empty($opts['name']) || empty($opts['slug'])) {
    echo "\nUsage: php scripts/provision-tenant.php --name=\"School Name\" --slug=school-slug\n\n";
    echo "Options:\n";
    echo "  --name=       School full name (required)\n";
    echo "  --slug=       URL slug, e.g. greenfield-academy (required)\n";
    echo "  --db-host=    MySQL host (default: localhost)\n";
    echo "  --db-user=    MySQL username (default: root)\n";
    echo "  --db-pass=    MySQL password (default: empty)\n";
    echo "  --plan=       Subscription plan: trial|basic|premium|enterprise (default: trial)\n";
    echo "  --list        List all registered schools\n\n";
    exit(1);
}

$name   = trim($opts['name']);
$slug   = strtolower(preg_replace('/[^a-z0-9]+/i', '-', trim($opts['slug'])));
$dbHost = $opts['db-host'] ?? $_ENV['DB_HOST'] ?? 'localhost';
$dbUser = $opts['db-user'] ?? $_ENV['REGISTRY_DB_USERNAME'] ?? $_ENV['DB_USERNAME'] ?? 'root';
$dbPass = $opts['db-pass'] ?? $_ENV['REGISTRY_DB_PASSWORD'] ?? $_ENV['DB_PASSWORD'] ?? '';
$plan   = $opts['plan']    ?? 'trial';
$dbName = 'ebas_' . str_replace('-', '_', $slug);

echo "\n  EBAS SOFTWARES — Tenant Provisioner\n";
echo "  " . str_repeat('=', 50) . "\n";
echo "  School : {$name}\n";
echo "  Slug   : {$slug}\n";
echo "  DB     : {$dbName} @ {$dbHost}\n";
echo "  Plan   : {$plan}\n";
echo "  " . str_repeat('-', 50) . "\n";

// ----------------------------------------------------------------
// Step 1: Register in registry
// ----------------------------------------------------------------
echo "  [1/3] Registering in tenant registry...";

$manager = new TenantManager([
    'host'     => $_ENV['REGISTRY_DB_HOST']     ?? 'localhost',
    'port'     => (int)($_ENV['REGISTRY_DB_PORT'] ?? 3306),
    'database' => $_ENV['REGISTRY_DB_NAME']     ?? 'ebas_registry',
    'username' => $_ENV['REGISTRY_DB_USERNAME'] ?? $_ENV['DB_USERNAME'] ?? 'root',
    'password' => $_ENV['REGISTRY_DB_PASSWORD'] ?? $_ENV['DB_PASSWORD'] ?? '',
]);

try {
    $manager->createTenant([
        'slug'        => $slug,
        'name'        => $name,
        'db_name'     => $dbName,
        'db_host'     => $dbHost,
        'db_username' => $dbUser,
        'db_password' => $dbPass,
        'subdomain'   => $slug,
        'plan'        => $plan,
        'is_active'   => 1,
    ]);
    echo " done.\n";
} catch (\Throwable $e) {
    echo " FAILED: " . $e->getMessage() . "\n";
    exit(1);
}

// ----------------------------------------------------------------
// Step 2: Provision database + run migrations
// ----------------------------------------------------------------
echo "  [2/3] Creating database and running migrations...";

$provisioner = new TenantProvisioningService();

try {
    $provisioner->provision($slug, $dbName, $dbHost, $dbUser, $dbPass);
    echo " done.\n";
} catch (\Throwable $e) {
    echo " FAILED: " . $e->getMessage() . "\n";
    exit(1);
}

// ----------------------------------------------------------------
// Step 3: Done
// ----------------------------------------------------------------
echo "  [3/3] Creating storage directories... done.\n";
echo "  " . str_repeat('=', 50) . "\n";
echo "  ✓ School '{$name}' provisioned successfully!\n";
echo "  Access: https://{$slug}.yoursaas.com\n\n";

exit(0);
