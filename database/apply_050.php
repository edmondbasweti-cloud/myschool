<?php
// One-time migration runner — delete this file after use.
require_once __DIR__ . '/../vendor/autoload.php';
(Dotenv\Dotenv::createImmutable(__DIR__ . '/..'))->load();

$pdo = new PDO(
    sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $_ENV['DB_HOST'] ?? 'localhost',
        $_ENV['DB_PORT'] ?? 3306,
        $_ENV['DB_DATABASE'] ?? ''),
    $_ENV['DB_USERNAME'] ?? 'root',
    $_ENV['DB_PASSWORD'] ?? '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS photo_path VARCHAR(255) NULL AFTER last_name");
echo "Done: photo_path column added to users table. Delete this file now.";
