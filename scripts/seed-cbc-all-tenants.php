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

$migration = BASE_PATH . '/database/migrations/057_seed_cbc_learning_areas.sql';
$sql = file_get_contents($migration);
if ($sql === false) {
    fwrite(STDERR, "Could not read the CBC subject seed migration.\n");
    exit(1);
}

$ok = 0;
$failed = 0;

foreach ($manager->allTenants() as $tenant) {
    $slug = (string)($tenant['slug'] ?? '');
    $host = (string)($tenant['db_host'] ?? 'localhost');
    $database = (string)($tenant['db_name'] ?? '');
    $port = (int)($tenant['db_port'] ?? 3306);
    $username = (string)($tenant['db_username'] ?? '');
    $password = (string)($tenant['db_password'] ?? '');

    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/D', $database)) {
        fwrite(STDERR, "FAILED {$slug}: invalid database name.\n");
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

        $pdo->exec(rtrim(trim($sql), ';'));
        $count = (int)$pdo->query(
            "SELECT COUNT(*) FROM subjects
             WHERE code LIKE 'PP-%'
                OR code LIKE 'LP-%'
                OR code LIKE 'UP-%'
                OR code LIKE 'JS-%'"
        )->fetchColumn();

        echo "OK {$slug}: {$count} CBC subjects\n";
        $ok++;
    } catch (Throwable $exception) {
        error_log("CBC subject seed failed for {$slug}: " . $exception->getMessage());
        fwrite(STDERR, "FAILED {$slug}: see the PHP error log.\n");
        $failed++;
    }
}

echo "CBC subject seeding finished: {$ok} school(s) seeded, {$failed} failed.\n";
exit($failed === 0 ? 0 : 1);
