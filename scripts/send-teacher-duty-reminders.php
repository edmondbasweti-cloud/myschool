<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

use Dotenv\Dotenv;
use E2060\Core\Database;
use E2060\Core\TenantManager;
use E2060\Services\EmailService;
use E2060\Services\TeacherDutyRosterReminderService;

$dotenv = Dotenv::createImmutable(BASE_PATH);
$dotenv->safeLoad();

$timeZone = trim((string)($_ENV['APP_TIMEZONE'] ?? 'Africa/Nairobi'));
try {
    date_default_timezone_set($timeZone);
} catch (\Throwable $exception) {
    fwrite(STDERR, 'Invalid APP_TIMEZONE: ' . $timeZone . PHP_EOL);
    exit(1);
}

$dryRun = in_array('--dry-run', $argv, true);
$today = new DateTimeImmutable('today');
$logPath = BASE_PATH . '/storage/logs/teacher-duty-reminders.log';
$log = static function (string $message) use ($logPath): void {
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    echo $line;
    if (file_put_contents($logPath, $line, FILE_APPEND | LOCK_EX) === false) {
        throw new RuntimeException('Unable to write the teacher duty reminder log.');
    }
};

$manager = new TenantManager([
    'host' => $_ENV['REGISTRY_DB_HOST'] ?? 'localhost',
    'port' => (int)($_ENV['REGISTRY_DB_PORT'] ?? 3306),
    'database' => $_ENV['REGISTRY_DB_NAME'] ?? 'ebas_registry',
    'username' => $_ENV['REGISTRY_DB_USERNAME'] ?? $_ENV['DB_USERNAME'] ?? 'root',
    'password' => $_ENV['REGISTRY_DB_PASSWORD'] ?? $_ENV['DB_PASSWORD'] ?? '',
]);
$tenants = $manager->allTenants();
$email = new EmailService();
$totals = ['due' => 0, 'sent' => 0, 'failed' => 0, 'not_configured' => 0];
$tenantFailures = 0;

$log(sprintf(
    'Starting teacher duty email check for %s%s.',
    $today->format('Y-m-d'),
    $dryRun ? ' (dry run)' : ''
));

foreach ($tenants as $tenant) {
    if (empty($tenant['is_active'])) {
        continue;
    }

    try {
        $database = new Database([
            'connection' => 'mysql',
            'host' => (string)$tenant['db_host'],
            'port' => (int)$tenant['db_port'],
            'database' => (string)$tenant['db_name'],
            'username' => (string)$tenant['db_username'],
            'password' => (string)$tenant['db_password'],
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
        ]);
        $service = new TeacherDutyRosterReminderService($database, $email);
        $counts = $service->sendDue($today, $dryRun);
        foreach ($totals as $key => $value) {
            $totals[$key] += $counts[$key] ?? 0;
        }
        $log(sprintf(
            '%s: due=%d sent=%d failed=%d not_configured=%d.',
            (string)$tenant['slug'],
            $counts['due'],
            $counts['sent'],
            $counts['failed'],
            $counts['not_configured']
        ));
        if ($counts['failed'] > 0 || $counts['not_configured'] > 0) {
            $tenantFailures++;
        }
    } catch (\Throwable $exception) {
        $tenantFailures++;
        $log(sprintf('%s: processing failed (%s).', (string)$tenant['slug'], $exception->getMessage()));
    }
}

$log(sprintf(
    'Completed: schools=%d due=%d sent=%d failed=%d not_configured=%d.',
    count(array_filter($tenants, static fn(array $tenant): bool => !empty($tenant['is_active']))),
    $totals['due'],
    $totals['sent'],
    $totals['failed'],
    $totals['not_configured']
));

exit($tenantFailures > 0 ? 1 : 0);
