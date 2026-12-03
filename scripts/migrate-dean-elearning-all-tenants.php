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

Dotenv::createImmutable(BASE_PATH)->safeLoad();

$database = (string)($_ENV['DB_DATABASE'] ?? '');
if (!preg_match('/^[A-Za-z0-9_]{1,64}$/D', $database)) {
    fwrite(STDERR, "DB_DATABASE must name the shared application database.\n");
    exit(1);
}

$pdo = new PDO(
    sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $_ENV['DB_HOST'] ?? 'localhost',
        (int)($_ENV['DB_PORT'] ?? 3306),
        $database
    ),
    $_ENV['DB_USERNAME'] ?? 'root',
    $_ENV['DB_PASSWORD'] ?? '',
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);

$migrationPath = BASE_PATH . '/database/migrations/058_dean_elearning_access.sql';
$sql = file_get_contents($migrationPath);
if ($sql === false || trim($sql) === '') {
    fwrite(STDERR, "Could not read the Dean eLearning access migration.\n");
    exit(1);
}

$sql = preg_replace('/^[ \t]*--[^\r\n]*(?:\r?\n|$)/m', '', $sql) ?? $sql;
$statements = array_values(array_filter(array_map('trim', explode(';', $sql))));

try {
    $pdo->beginTransaction();
    foreach ($statements as $statement) {
        $pdo->exec($statement);
    }

    $roles = $pdo->query(
        "SELECT r.id, t.slug
         FROM roles r
         LEFT JOIN tenants t ON t.id = r.tenant_id
         WHERE LOWER(TRIM(r.name)) IN ('dean','dean of studies')"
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
            throw new RuntimeException('eLearning permissions did not verify for a Dean role.');
        }
    }
    $pdo->commit();

    foreach ($roles as $role) {
        if ($role['slug'] !== null) {
            $cache = new Cache(BASE_PATH . '/storage/cache', (string)$role['slug']);
            $cache->forget('permissions_role_' . (int)$role['id']);
        }
    }

    echo sprintf(
        "Dean eLearning access migration applied to the shared database; %d Dean role(s) verified.\n",
        count($roles)
    );
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Dean eLearning migration failed: {$exception->getMessage()}\n");
    exit(1);
}
