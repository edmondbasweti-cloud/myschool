<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

$configPath = BASE_PATH . '/config.php';
if (!is_file($configPath)) {
    throw new RuntimeException('Run this migration from the local source checkout.');
}

Dotenv\Dotenv::createUnsafeImmutable(BASE_PATH, ['.env.local', '.env'], false)->safeLoad();
$environmentOverrides = $_ENV;
$config = require $configPath;
if (!is_array($config)) {
    throw new RuntimeException('Configuration file must return an array.');
}
foreach ($config as $key => $value) {
    $value = $environmentOverrides[$key] ?? $value;
    $_ENV[$key] = $value;
}
foreach ($environmentOverrides as $key => $value) {
    $_ENV[$key] = $value;
}
unset($configPath, $config, $environmentOverrides, $key, $value);

$host = trim((string)($_ENV['DB_HOST'] ?? ''));
$database = trim((string)($_ENV['DB_DATABASE'] ?? ''));
$port = (int)($_ENV['DB_PORT'] ?? 3306);
$username = (string)($_ENV['DB_USERNAME'] ?? '');
$password = (string)($_ENV['DB_PASSWORD'] ?? '');

if (!preg_match('/^[a-z0-9.-]+\.tidbcloud\.com$/i', $host)) {
    throw new RuntimeException('Refusing to migrate: configured DB_HOST is not TiDB Cloud.');
}
if (!preg_match('/^[A-Za-z0-9_$-]{1,64}$/', $database) || $port < 1 || $port > 65535) {
    throw new RuntimeException('Configured DB_DATABASE or DB_PORT is invalid.');
}
if ($username === '' || $password === '') {
    throw new RuntimeException('Database credentials are missing from the local environment.');
}

$requiredColumns = [
    'student_count' => 'INT UNSIGNED NOT NULL DEFAULT 0',
    'teacher_count' => 'INT UNSIGNED NOT NULL DEFAULT 0',
    'school_location' => "VARCHAR(255) NOT NULL DEFAULT ''",
    'contact_person' => "VARCHAR(200) NOT NULL DEFAULT ''",
    'contact_phone' => "VARCHAR(30) NOT NULL DEFAULT ''",
];

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $database),
        $username,
        $password,
        E2060\Core\DatabaseConnectionOptions::forHost($host, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ])
    );
    unset($password);

    $columns = $pdo->query('SHOW COLUMNS FROM school_registration_requests')
        ->fetchAll(PDO::FETCH_COLUMN, 0);
    $existingColumns = array_fill_keys($columns, true);
    $addedColumns = [];

    foreach ($requiredColumns as $column => $definition) {
        if (isset($existingColumns[$column])) {
            continue;
        }

        $pdo->exec(
            "ALTER TABLE school_registration_requests ADD COLUMN `{$column}` {$definition}"
        );
        $addedColumns[] = $column;
    }

    $verifiedColumns = $pdo->query('SHOW COLUMNS FROM school_registration_requests')
        ->fetchAll(PDO::FETCH_COLUMN, 0);
    $missingColumns = array_diff(array_keys($requiredColumns), $verifiedColumns);
    if ($missingColumns !== []) {
        throw new RuntimeException('Registration migration did not create all required columns.');
    }

    echo $addedColumns === []
        ? "School registration schema already has all required columns.\n"
        : 'Added registration columns: ' . implode(', ', $addedColumns) . "\n";
} catch (PDOException $exception) {
    unset($password);
    fwrite(
        STDERR,
        'School registration migration failed (SQLSTATE ' . $exception->getCode()
            . '). Credentials and connection details were suppressed.' . PHP_EOL
    );
    exit(1);
}
