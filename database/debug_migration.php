<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

$host = $_ENV['DB_HOST'] ?? 'localhost';
$user = $_ENV['DB_USER'] ?? 'root';
$password = $_ENV['DB_PASS'] ?? '';
$database = $_ENV['DB_NAME'] ?? 'e2060_school';

$pdo = new PDO(
    "mysql:host={$host};dbname={$database}",
    $user,
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$sql = file_get_contents(__DIR__ . '/migrations/006_create_grading_schema.sql');

$statements = array_filter(
    array_map('trim', explode(';', $sql)),
    fn($stmt) => !empty($stmt) && !str_starts_with($stmt, '--')
);

echo "Raw file size: " . filesize(__DIR__ . '/migrations/006_create_grading_schema.sql') . " bytes\n";

$sql = file_get_contents(__DIR__ . '/migrations/006_create_grading_schema.sql');

echo "After read: " . strlen($sql) . " characters\n\n";

// Check for CREATE TABLE
$creates = substr_count($sql, 'CREATE TABLE');
$inserts = substr_count($sql, 'INSERT INTO');
echo "CREATE TABLE count (substring search): $creates\n";
echo "INSERT INTO count (substring search): $inserts\n\n";

$statements = array_filter(
    array_map('trim', explode(';', $sql)),
    fn($stmt) => !empty($stmt) && !str_starts_with($stmt, '--')
);

echo "After split and filter: " . count($statements) . " statements\n\n";

$createCount = 0;
$insertCount = 0;

foreach ($statements as $i => $statement) {
    $type = 'UNKNOWN';
    if (str_starts_with(strtolower(trim($statement)), 'create')) {
        $createCount++;
        $type = 'CREATE TABLE';
    } elseif (str_starts_with(strtolower(trim($statement)), 'insert')) {
        $insertCount++;
        $type = 'INSERT';
    }
    
    $preview = strlen($statement) > 60 ? substr($statement, 0, 57) . '...' : $statement;
    echo "$i: [$type] $preview\n";
}

echo "\n\nSummary:\n";
echo "CREATE TABLE statements: $createCount\n";
echo "INSERT statements: $insertCount\n";
