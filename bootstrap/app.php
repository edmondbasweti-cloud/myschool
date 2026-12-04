<?php
declare(strict_types=1);

use E2060\Core\Application;
use E2060\Core\Container;
use E2060\Core\Config;
use E2060\Core\Database;
use E2060\Core\Router;
use E2060\Core\Session;
use E2060\Core\Logger;
use E2060\Core\TenantManager;
use E2060\Core\Cache;
use E2060\Core\CacheStore;
use E2060\Core\RedisCache;
use E2060\Core\DatabaseSessionHandler;
use E2060\Security\ProductionEnvironmentValidator;
use E2060\Services\SchoolInformationService;
use Dotenv\Dotenv;

// Load local overrides before private deployment settings and non-secret defaults.
Dotenv::createUnsafeImmutable(BASE_PATH, ['.env.local', '.env'], false)->safeLoad();

// config.php is intentionally excluded from deployments; .env is sufficient there.
$_environmentOverrides = $_ENV;
$configPath = BASE_PATH . '/config.php';
$_configValues = is_file($configPath) ? require $configPath : [];
if (!is_array($_configValues)) {
    throw new RuntimeException('Configuration file must return an array.');
}
foreach ($_configValues as $__k => $__v) {
    $__v = $_environmentOverrides[$__k] ?? $__v;
    $_ENV[$__k] = $__v;
    $_SERVER[$__k] = $__v;
}
foreach ($_environmentOverrides as $__k => $__v) {
    $_SERVER[$__k] = $__v;
}
unset($_configValues, $_environmentOverrides, $configPath, $__k, $__v);

// Load global helper functions
require BASE_PATH . '/src/Core/helpers.php';

// Keep production responses opaque even if APP_DEBUG is misconfigured.
$isProduction = strtolower((string)($_ENV['APP_ENV'] ?? '')) === 'production';
if (!$isProduction && ($_ENV['APP_DEBUG'] ?? 'false') === 'true') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', '0');
}

ProductionEnvironmentValidator::validate($_ENV);

$_databaseName = trim((string)($_ENV['DB_DATABASE'] ?? ''));
$_registryDatabaseName = trim((string)($_ENV['REGISTRY_DB_NAME'] ?? ''));
if ($_registryDatabaseName !== '' && $_registryDatabaseName !== $_databaseName) {
    throw new RuntimeException('REGISTRY_DB_NAME must match DB_DATABASE in single-database mode.');
}
unset($_databaseName, $_registryDatabaseName);

// Set default timezone
date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'UTC');

// ----------------------------------------------------------------
// Create the dependency injection container
// ----------------------------------------------------------------
$container = new Container();

// ----------------------------------------------------------------
// TenantManager — resolves which school this request belongs to
// ----------------------------------------------------------------
$container->singleton(TenantManager::class, function () {
    return new TenantManager([
        'host'        => $_ENV['DB_HOST'] ?? 'localhost',
        'port'        => (int)($_ENV['DB_PORT'] ?? 3306),
        'database'    => $_ENV['DB_DATABASE'] ?? 'e2060_school',
        'username'    => $_ENV['DB_USERNAME'] ?? 'root',
        'password'    => $_ENV['DB_PASSWORD'] ?? '',
        'saas_base_domain' => $_ENV['SAAS_BASE_DOMAIN'] ?? '',
    ]);
});

// ----------------------------------------------------------------
// Config — base app config (DB values are overridden per-tenant at runtime)
// ----------------------------------------------------------------
$container->singleton(Config::class, function () {
    return new Config([
        'app' => [
            'name'     => $_ENV['APP_NAME'],
            'env'      => $_ENV['APP_ENV'],
            'debug'    => $_ENV['APP_DEBUG'] === 'true',
            'url'      => $_ENV['APP_URL'],
            'timezone' => $_ENV['APP_TIMEZONE'],
            'key'      => $_ENV['APP_KEY'],
        ],
        'database' => [
            'connection' => $_ENV['DB_CONNECTION'],
            'host'       => $_ENV['DB_HOST'],
            'port'       => (int)$_ENV['DB_PORT'],
            'database'   => $_ENV['DB_DATABASE'],
            'username'   => $_ENV['DB_USERNAME'],
            'password'   => $_ENV['DB_PASSWORD'],
            'charset'    => $_ENV['DB_CHARSET'],
            'collation'  => $_ENV['DB_COLLATION'],
        ],
        'session' => [
            'lifetime' => (int)$_ENV['SESSION_LIFETIME'],
            'secure'   => $_ENV['SESSION_SECURE'] === 'true',
            'httponly' => $_ENV['SESSION_HTTPONLY'] === 'true',
            'samesite' => $_ENV['SESSION_SAMESITE'],
            'driver'   => strtolower((string)($_ENV['SESSION_DRIVER'] ?? (
                in_array(strtolower((string)$_ENV['APP_ENV']), ['production', 'staging'], true)
                    ? 'database'
                    : 'file'
            ))),
        ],
        'rate_limit' => [
            'login' => (int)$_ENV['RATE_LIMIT_LOGIN'],
            'api'   => (int)$_ENV['RATE_LIMIT_API'],
        ],
        'logging' => [
            'level'       => $_ENV['LOG_LEVEL'],
            'path'        => BASE_PATH . '/' . ($_ENV['LOG_PATH'] ?? 'storage/logs'),
            'tenant_slug' => $_ENV['TENANT_SLUG'] ?? '',
        ],
    ]);
});

// ----------------------------------------------------------------
// Logger
// ----------------------------------------------------------------
$container->singleton(Logger::class, function (Container $c) {
    $config = $c->get(Config::class);
    return new Logger($config->get('logging'));
});

// ----------------------------------------------------------------
// Database — single shared database, tenant isolation via tenant_id
// ----------------------------------------------------------------
$container->singleton(Database::class, function (Container $c) {
    $config = $c->get(Config::class);
    return new Database($config->get('database'));
});

// ----------------------------------------------------------------
// Session — tenant-scoped so sessions from School A cannot bleed into School B
// ----------------------------------------------------------------
$container->singleton(Session::class, function (Container $c) {
    $config        = $c->get(Config::class);
    $tenantManager = $c->get(TenantManager::class);

    $slug        = $tenantManager->hasTenant() && !$tenantManager->isCentralHost()
        ? $tenantManager->slug()
        : '_platform';
    $sessionPath = BASE_PATH . '/storage/sessions/' . $slug;

    $sessionConfig = $config->get('session');
    $sessionConfig['save_path'] = $sessionPath;
    if ($sessionConfig['driver'] === 'database') {
        $sessionScope = strtolower(trim((string)($_SERVER['HTTP_HOST'] ?? 'default')));
        $sessionConfig['handler'] = new DatabaseSessionHandler(
            $tenantManager->databaseConnection(),
            $sessionScope
        );
    } elseif (!is_dir($sessionPath)) {
        mkdir($sessionPath, 0755, true);
    }

    return new Session($sessionConfig);
});

// ----------------------------------------------------------------
// Cache — tenant-scoped file cache
// ----------------------------------------------------------------
$container->singleton(Cache::class, function (Container $c) {
    $tenantManager = $c->get(TenantManager::class);
    $slug          = $tenantManager->hasTenant() ? $tenantManager->slug() : '_platform';
    return new Cache(BASE_PATH . '/storage/cache', $slug);
});

$container->singleton(CacheStore::class, function (Container $c) {
    $tenantManager = $c->get(TenantManager::class);
    $slug          = $tenantManager->hasTenant() ? $tenantManager->slug() : '_platform';
    $fileCache     = new Cache(BASE_PATH . '/storage/cache', $slug);
    return new RedisCache($slug, $fileCache);
});

// ----------------------------------------------------------------
// Router
// ----------------------------------------------------------------
$container->singleton(Router::class, function (Container $c) {
    return new Router($c);
});

// ----------------------------------------------------------------
// Application
// ----------------------------------------------------------------
$app = new Application($container);

// Load routes
require BASE_PATH . '/routes/web.php';

return $app;
