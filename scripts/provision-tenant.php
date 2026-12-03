<?php declare(strict_types=1);

/**
 * EBAS SOFTWARES — Tenant Provisioning CLI
 *
 * Usage:
 *   php scripts/provision-tenant.php --name="Greenfield Academy" --slug=greenfield-academy
 *
 * Options:
 *   --plan=free_trial|basic|premium|enterprise
 *   --admin-name="Jane Wanjiku"
 *   --admin-email=admin@school.ac.ke
 *   --list   List all registered schools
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
use E2060\Services\TenantProvisioningService;

$registryConfig = [
    'host'             => $_ENV['DB_HOST'] ?? 'localhost',
    'port'             => (int)($_ENV['DB_PORT'] ?? 3306),
    'database'         => $_ENV['DB_DATABASE'] ?? 'e2060_school',
    'username'         => $_ENV['DB_USERNAME'] ?? 'root',
    'password'         => $_ENV['DB_PASSWORD'] ?? '',
    'saas_base_domain' => $_ENV['SAAS_BASE_DOMAIN']     ?? '',
];

$opts = getopt('', ['name:', 'slug:', 'plan::', 'admin-name::', 'admin-email::', 'list']);

// --list
if (isset($opts['list'])) {
    $tenants = (new TenantManager($registryConfig))->allTenants();
    echo "\n  Registered Schools (" . count($tenants) . ")\n";
    echo "  " . str_repeat('-', 65) . "\n";
    printf("  %-4s  %-35s  %-22s  %s\n", 'ID', 'School Name', 'Slug', 'Plan');
    echo "  " . str_repeat('-', 65) . "\n";
    foreach ($tenants as $t) {
        printf("  %-4d  %-35s  %-22s  %s\n",
            $t['id'], substr($t['name'], 0, 35), $t['slug'],
            $t['plan'] . ($t['is_active'] ? '' : ' [inactive]')
        );
    }
    echo "\n";
    exit(0);
}

if (empty($opts['name']) || empty($opts['slug'])) {
    echo "\nUsage: php scripts/provision-tenant.php --name=\"School Name\" --slug=school-slug\n\n";
    echo "Options:\n";
    echo "  --name=         School full name (required)\n";
    echo "  --slug=         URL slug, e.g. greenfield-academy (required)\n";
    echo "  --plan=         Plan code (default: free_trial)\n";
    echo "  --admin-name=   Administrator full name\n";
    echo "  --admin-email=  Administrator login email\n";
    echo "  --list          List all registered schools\n\n";
    exit(1);
}

$name       = trim($opts['name']);
$slug       = strtolower(preg_replace('/[^a-z0-9]+/i', '-', trim($opts['slug'])));
$plan       = $opts['plan']        ?? 'free_trial';
$adminName  = $opts['admin-name']  ?? '';
$adminEmail = $opts['admin-email'] ?? '';

echo "\n  EBAS SOFTWARES — Tenant Provisioner (Single-DB)\n";
echo "  " . str_repeat('=', 50) . "\n";
echo "  School : {$name}\n";
echo "  Slug   : {$slug}\n";
echo "  Plan   : {$plan}\n";
echo "  DB     : " . ($_ENV['DB_DATABASE'] ?? 'e2060_school') . " (shared)\n";
echo "  " . str_repeat('-', 50) . "\n";

$provisioner = new TenantProvisioningService();

$initialAdmin = ($adminName !== '' && $adminEmail !== '') ? [
    'name'        => $adminName,
    'email'       => $adminEmail,
    'school_name' => $name,
    'phone'       => '',
] : null;

try {
    $tmpPassword = $provisioner->provision($slug, $name, $initialAdmin);
    echo "  ✓ School '{$name}' provisioned successfully!\n";
    if ($tmpPassword !== null) {
        echo "  ✓ Admin login : {$adminEmail}\n";
        echo "  ✓ Temp password: {$tmpPassword}  (must change at first login)\n";
    }
    echo "\n";
} catch (\Throwable $e) {
    echo "  ✗ FAILED: " . $e->getMessage() . "\n\n";
    exit(1);
}

exit(0);
