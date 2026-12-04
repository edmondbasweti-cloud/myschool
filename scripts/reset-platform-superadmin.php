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
    throw new RuntimeException('This reset command must run from the local source checkout.');
}

Dotenv\Dotenv::createUnsafeImmutable(BASE_PATH, ['.env.local', '.env'], false)->safeLoad();
$environmentOverrides = $_ENV;
$config = require $configPath;
if (!is_array($config)) {
    throw new RuntimeException('Configuration file must return an array.');
}
foreach ($config as $key => $value) {
    $environmentValue = $_ENV[$key] ?? null;
    if (!is_string($environmentValue) || trim($environmentValue) === '') {
        $environmentValue = getenv($key);
    }
    if (is_string($environmentValue) && $environmentValue !== '') {
        $value = $environmentValue;
    }
    $_ENV[$key] = $value;
}
foreach ($environmentOverrides as $key => $value) {
    $_ENV[$key] = $value;
}
unset($environmentOverrides, $configPath, $config, $key, $value, $environmentValue);

$databaseHost = trim((string) ($_ENV['DB_HOST'] ?? ''));
$databaseName = trim((string) ($_ENV['DB_DATABASE'] ?? ''));
$databasePort = (int) ($_ENV['DB_PORT'] ?? 3306);
$databaseUser = (string) ($_ENV['DB_USERNAME'] ?? '');
$databasePassword = (string) ($_ENV['DB_PASSWORD'] ?? '');
$targetEmail = 'superadmin@ebassoft.com';

if (!preg_match('/^[a-z0-9.-]+\.tidbcloud\.com$/i', $databaseHost)) {
    throw new RuntimeException('Refusing to reset: the configured database host is not TiDB Cloud.');
}
if (!preg_match('/^[A-Za-z0-9_$-]{1,64}$/', $databaseName) || $databasePort < 1 || $databasePort > 65535) {
    throw new RuntimeException('The configured database name or port is invalid.');
}

$databaseConfirmation = fgets(STDIN);
$password = fgets(STDIN);
$passwordConfirmation = fgets(STDIN);
if ($databaseConfirmation === false || $password === false || $passwordConfirmation === false) {
    throw new RuntimeException('Reset input was incomplete; no changes were made.');
}
$databaseConfirmation = rtrim($databaseConfirmation, "\r\n");
$password = rtrim($password, "\r\n");
$passwordConfirmation = rtrim($passwordConfirmation, "\r\n");

try {
    $expectedConfirmation = 'RESET ' . $databaseName . ' ON ' . $databaseHost;
    if (!hash_equals($expectedConfirmation, $databaseConfirmation)) {
        throw new RuntimeException('Database confirmation did not match; no changes were made.');
    }
    if (mb_strlen($password, 'UTF-8') < 16) {
        throw new RuntimeException('The new password must be at least 16 characters.');
    }
    if (!hash_equals($password, $passwordConfirmation)) {
        throw new RuntimeException('Password confirmation did not match; no changes were made.');
    }
    if (!defined('PASSWORD_ARGON2ID')) {
        throw new RuntimeException('Argon2id password hashing is unavailable in this PHP installation.');
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $databaseHost,
        $databasePort,
        $databaseName
    );
    $pdo = new PDO($dsn, $databaseUser, $databasePassword, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    unset($databasePassword);

    try {
        $pdo->beginTransaction();
        $accountQuery = $pdo->prepare(
            'SELECT id, is_active FROM tenant_admins WHERE email = ? LIMIT 2 FOR UPDATE'
        );
        $accountQuery->execute([$targetEmail]);
        $accounts = $accountQuery->fetchAll();

        if (count($accounts) !== 1 || (int) $accounts[0]['is_active'] !== 1) {
            throw new RuntimeException('The active Super Admin account was not found uniquely; no changes were made.');
        }

        $passwordHash = password_hash($password, PASSWORD_ARGON2ID);
        if (!is_string($passwordHash)) {
            throw new RuntimeException('Password hashing failed; no changes were made.');
        }

        $update = $pdo->prepare(
            'UPDATE tenant_admins SET password_hash = ?, updated_at = NOW() WHERE id = ? AND is_active = 1'
        );
        $update->execute([$passwordHash, (int) $accounts[0]['id']]);
        if ($update->rowCount() !== 1) {
            throw new RuntimeException('The account was not updated; no changes were made.');
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
    fwrite(STDOUT, "Password reset for {$targetEmail} on the configured TiDB database.\n");
} finally {
    if (function_exists('sodium_memzero')) {
        sodium_memzero($password);
        sodium_memzero($passwordConfirmation);
    }
    unset($password, $passwordConfirmation);
}
