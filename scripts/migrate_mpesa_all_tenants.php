<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

use Dotenv\Dotenv;
use E2060\Core\TenantManager;

Dotenv::createImmutable(BASE_PATH)->safeLoad();

$manager = new TenantManager([
    'host' => $_ENV['REGISTRY_DB_HOST'] ?? $_ENV['DB_HOST'] ?? 'localhost',
    'port' => (int)($_ENV['REGISTRY_DB_PORT'] ?? $_ENV['DB_PORT'] ?? 3306),
    'database' => $_ENV['REGISTRY_DB_NAME'] ?? 'ebas_registry',
    'username' => $_ENV['REGISTRY_DB_USERNAME'] ?? $_ENV['DB_USERNAME'] ?? 'root',
    'password' => $_ENV['REGISTRY_DB_PASSWORD'] ?? $_ENV['DB_PASSWORD'] ?? '',
]);

$migrations = [
    '054_mpesa_transactions.sql',
    '055_school_mpesa_settings.sql',
];
$migrationDirectory = BASE_PATH . '/database/migrations';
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
            error_log('M-Pesa tenant migration skipped invalid registry metadata for tenant ' . $slug);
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

            foreach ($migrations as $migration) {
                $path = $migrationDirectory . DIRECTORY_SEPARATOR . $migration;
                $sql = file_get_contents($path);
                if ($sql === false) {
                    throw new RuntimeException('Unable to read a required M-Pesa migration.');
                }

                $sql = preg_replace('/^[ \t]*--[^\r\n]*(?:\r?\n|$)/m', '', $sql) ?? $sql;
                foreach (explode(';', $sql) as $statement) {
                    $statement = trim($statement);
                    if ($statement !== '') {
                        $pdo->exec($statement);
                    }
                }
            }

            echo "OK {$slug}\n";
            $migrated++;
        } catch (Throwable $exception) {
            error_log('M-Pesa tenant migration failed for ' . $slug . ': ' . $exception->getMessage());
            fwrite(STDERR, "FAILED {$slug}: migration failed; see the PHP error log.\n");
            $failed++;
        }
    }
} catch (Throwable $exception) {
    error_log('M-Pesa tenant migration could not read the tenant registry: ' . $exception->getMessage());
    fwrite(STDERR, "Could not read the tenant registry; see the PHP error log.\n");
    exit(1);
}

echo "M-Pesa migrations finished: {$migrated} school(s) migrated, {$failed} failed.\n";
exit($failed === 0 ? 0 : 1);
