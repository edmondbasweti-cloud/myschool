<?php

declare(strict_types=1);

/**
 * Correct the original seeded afternoon timetable times without changing any
 * timetable periods that have since been edited manually.
 *
 * Run from the project root with: php database/fix_default_timetable_periods.php
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;

Dotenv::createImmutable(dirname(__DIR__))->load();

$host = $_ENV['DB_HOST'] ?? 'localhost';
$port = (int)($_ENV['DB_PORT'] ?? 3306);
$database = $_ENV['DB_DATABASE'] ?? $_ENV['DB_NAME'] ?? 'e2060_school';
$username = $_ENV['DB_USERNAME'] ?? $_ENV['DB_USER'] ?? 'root';
$password = $_ENV['DB_PASSWORD'] ?? $_ENV['DB_PASS'] ?? '';
$charset = $_ENV['DB_CHARSET'] ?? 'utf8mb4';

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$database};charset={$charset}",
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );

    $corrections = [
        6 => ['old_start'=>'12:30:00','old_end'=>'01:15:00','new_start'=>'12:30:00','new_end'=>'13:15:00','break'=>'Lunch Break'],
        7 => ['old_start'=>'01:15:00','old_end'=>'02:15:00','new_start'=>'13:15:00','new_end'=>'14:15:00','break'=>null],
        8 => ['old_start'=>'02:15:00','old_end'=>'03:15:00','new_start'=>'14:15:00','new_end'=>'15:15:00','break'=>null],
    ];
    $updated = 0;
    $alreadyCorrect = 0;
    $customized = [];

    $pdo->beginTransaction();
    foreach ($corrections as $periodNumber => $times) {
        $find = $pdo->prepare('SELECT start_time,end_time,break_type FROM timetable_periods WHERE period_number=? FOR UPDATE');
        $find->execute([$periodNumber]);
        $period = $find->fetch();

        if (!$period) {
            $customized[] = "Period {$periodNumber} was not found";
            continue;
        }

        if ($period['start_time'] === $times['new_start'] && $period['end_time'] === $times['new_end']) {
            $alreadyCorrect++;
            continue;
        }

        $isOriginalSeed = $period['start_time'] === $times['old_start']
            && $period['end_time'] === $times['old_end']
            && $period['break_type'] === $times['break'];
        if (!$isOriginalSeed) {
            $customized[] = "Period {$periodNumber} was left unchanged because its times were customized";
            continue;
        }

        $update = $pdo->prepare('UPDATE timetable_periods SET start_time=?,end_time=? WHERE period_number=?');
        $update->execute([$times['new_start'],$times['new_end'],$periodNumber]);
        $updated += $update->rowCount();
    }
    $pdo->commit();

    echo "Connected to {$database}.\n";
    echo "Updated {$updated} period(s); {$alreadyCorrect} already correct.\n";
    foreach ($customized as $message) echo "Skipped: {$message}.\n";
    exit(0);
} catch (Throwable $error) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, 'Timetable period correction failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
