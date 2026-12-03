<?php declare(strict_types=1);

/**
 * Apply M-Pesa migrations to the shared database — Single-DB Edition
 * Usage: php scripts/migrate_mpesa_all_tenants.php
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

$migrations = [
    '054_mpesa_transactions.sql',
    '055_school_mpesa_settings.sql',
];
$migrationDir = BASE_PATH . '/database/migrations';

$pdo = new PDO(
    sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $_ENV['DB_HOST']     ?? 'localhost',
        (int)($_ENV['DB_PORT'] ?? 3306),
        $_ENV['DB_DATABASE'] ?? ''
    ),
    $_ENV['DB_USERNAME'] ?? 'root',
    $_ENV['DB_PASSWORD'] ?? '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$applied = 0; $failed = 0;

foreach ($migrations as $migration) {
    $path = $migrationDir . DIRECTORY_SEPARATOR . $migration;
    $sql  = file_get_contents($path);
    if ($sql === false) {
        fwrite(STDERR, "Cannot read: {$migration}\n");
        $failed++;
        continue;
    }

    $sql = preg_replace('/^[ \t]*--[^\r\n]*(?:\r?\n|$)/m', '', $sql) ?? $sql;

    try {
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
            $pdo->exec($stmt);
        }
        echo "✓ Applied: {$migration}\n";
        $applied++;
    } catch (PDOException $e) {
        if (str_contains($e->getMessage(), 'already exists')
            || str_contains($e->getMessage(), 'Duplicate')) {
            echo "⊘ Already applied: {$migration}\n";
            $applied++;
        } else {
            fwrite(STDERR, "✗ FAILED {$migration}: " . $e->getMessage() . "\n");
            $failed++;
        }
    }
}

echo "\nM-Pesa migrations: {$applied} applied, {$failed} failed.\n";
exit($failed === 0 ? 0 : 1);
