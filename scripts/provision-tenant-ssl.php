<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

use Dotenv\Dotenv;
use E2060\Core\TenantManager;
use E2060\Services\SslService;

Dotenv::createImmutable(BASE_PATH)->safeLoad();

$slug = $argv[1] ?? '';
if (!preg_match('/^[a-z0-9][a-z0-9-]{0,99}$/D', $slug)) {
    fwrite(STDERR, "Usage: php scripts/provision-tenant-ssl.php <school-slug>\n");
    exit(2);
}

$manager = new TenantManager([
    'host' => $_ENV['REGISTRY_DB_HOST'] ?? $_ENV['DB_HOST'] ?? 'localhost',
    'port' => (int)($_ENV['REGISTRY_DB_PORT'] ?? $_ENV['DB_PORT'] ?? 3306),
    'database' => $_ENV['REGISTRY_DB_NAME'] ?? 'ebas_registry',
    'username' => $_ENV['REGISTRY_DB_USERNAME'] ?? $_ENV['DB_USERNAME'] ?? 'root',
    'password' => $_ENV['REGISTRY_DB_PASSWORD'] ?? $_ENV['DB_PASSWORD'] ?? '',
]);

try {
    $tenant = null;
    foreach ($manager->allTenants() as $candidate) {
        if ($candidate['slug'] === $slug) {
            $tenant = $candidate;
            break;
        }
    }

    if ($tenant === null || empty($tenant['domain'])) {
        throw new RuntimeException("No custom domain is configured for school '{$slug}'.");
    }

    (new SslService())->provisionCertificate($tenant['domain']);
    fwrite(STDOUT, "Certificate provisioned and validated for {$tenant['domain']}.\n");
} catch (Throwable $e) {
    fwrite(STDERR, "SSL provisioning failed: {$e->getMessage()}\n");
    exit(1);
}
