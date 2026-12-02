<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

use Dotenv\Dotenv;
use E2060\Core\Cache;
use E2060\Core\TenantManager;

Dotenv::createImmutable(BASE_PATH)->safeLoad();

$manager = new TenantManager([
    'host' => $_ENV['REGISTRY_DB_HOST'] ?? $_ENV['DB_HOST'] ?? 'localhost',
    'port' => (int)($_ENV['REGISTRY_DB_PORT'] ?? $_ENV['DB_PORT'] ?? 3306),
    'database' => $_ENV['REGISTRY_DB_NAME'] ?? 'ebas_registry',
    'username' => $_ENV['REGISTRY_DB_USERNAME'] ?? $_ENV['DB_USERNAME'] ?? 'root',
    'password' => $_ENV['REGISTRY_DB_PASSWORD'] ?? $_ENV['DB_PASSWORD'] ?? '',
]);

$migrationPath = BASE_PATH . '/database/migrations/058_dean_elearning_access.sql';
$sql = file_get_contents($migrationPath);
if ($sql === false || trim($sql) === '') {
    fwrite(STDERR, "Could not read the Dean eLearning access migration.\n");
    exit(1);
}

$sql = preg_replace('/^[ \t]*--[^\r\n]*(?:\r?\n|$)/m', '', $sql) ?? $sql;
$statements = array_values(array_filter(array_map('trim', explode(';', $sql))));
$failed = 0;
$migrated = 0;

try {
    $tenants = $manager->allTenants();
    if ($tenants === []) {
        echo "No registered schools found.\n";
        exit(0);
    }

    foreach ($tenants as $tenant) {
        $slug = (string)($tenant['slug'] ?? '');
        $host = (string)($tenant['db_host'] ?? 'localhost');
        $database = (string)($tenant['db_name'] ?? '');
        $port = (int)($tenant['db_port'] ?? 3306);
        $username = (string)($tenant['db_username'] ?? '');
        $password = (string)($tenant['db_password'] ?? '');

        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/iD', $slug)
            || !preg_match('/^[A-Za-z0-9_]{1,64}$/D', $database)
            || (!filter_var($host, FILTER_VALIDATE_IP)
                && !preg_match('/^[A-Za-z0-9][A-Za-z0-9.-]{0,252}$/D', $host))
            || $port < 1
            || $port > 65535) {
            fwrite(STDERR, "FAILED {$slug}: invalid database metadata.\n");
            $failed++;
            continue;
        }

        try {
            $pdo = new PDO(
                "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
                $username,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );

            $pdo->beginTransaction();
            foreach ($statements as $statement) {
                $pdo->exec($statement);
            }

            $roles = $pdo->query(
                "SELECT id, name FROM roles
                 WHERE LOWER(TRIM(name)) IN ('dean','dean of studies')"
            )->fetchAll();
            $verify = $pdo->prepare(
                "SELECT COUNT(DISTINCT p.permission_key)
                 FROM role_permissions rp
                 JOIN permissions p ON p.id=rp.permission_id
                 WHERE rp.role_id=?
                   AND p.permission_key IN ('elearning.view','elearning.manage_all')"
            );

            foreach ($roles as $role) {
                $verify->execute([(int)$role['id']]);
                if ((int)$verify->fetchColumn() !== 2) {
                    throw new RuntimeException(
                        'eLearning permissions did not verify for a Dean role.'
                    );
                }
            }

            $pdo->commit();
            $permissionCache = new Cache(BASE_PATH . '/storage/cache', $slug);
            foreach ($roles as $role) {
                $permissionCache->forget('permissions_role_' . (int)$role['id']);
            }

            $roleSummary = $roles === [] ? 'no Dean role found' : count($roles) . ' Dean role(s) granted';
            echo "OK {$slug}: {$roleSummary}\n";
            $migrated++;
        } catch (Throwable $exception) {
            if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Dean eLearning migration failed for ' . $slug . ': ' . $exception->getMessage());
            fwrite(STDERR, "FAILED {$slug}: migration failed; see the PHP error log.\n");
            $failed++;
        }
    }
} catch (Throwable $exception) {
    error_log('Dean eLearning migration could not read the tenant registry: ' . $exception->getMessage());
    fwrite(STDERR, "Could not read the tenant registry; see the PHP error log.\n");
    exit(1);
}

echo "Dean eLearning access migration finished: {$migrated} school(s) migrated, {$failed} failed.\n";
exit($failed === 0 ? 0 : 1);
