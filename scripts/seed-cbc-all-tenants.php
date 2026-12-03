<?php declare(strict_types=1);

/**
 * Seed CBC learning areas for all tenants — Single-DB Edition
 * Usage: php scripts/seed-cbc-all-tenants.php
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

use E2060\Core\TenantManager;

$manager = new TenantManager([
    'host'             => $_ENV['DB_HOST'] ?? 'localhost',
    'port'             => (int)($_ENV['DB_PORT'] ?? 3306),
    'database'         => $_ENV['DB_DATABASE'] ?? 'e2060_school',
    'username'         => $_ENV['DB_USERNAME'] ?? 'root',
    'password'         => $_ENV['DB_PASSWORD'] ?? '',
    'saas_base_domain' => $_ENV['SAAS_BASE_DOMAIN']     ?? '',
]);

$pdo = new PDO(
    sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $_ENV['DB_HOST']     ?? 'localhost',
        (int)($_ENV['DB_PORT'] ?? 3306),
        $_ENV['DB_DATABASE'] ?? ''
    ),
    $_ENV['DB_USERNAME'] ?? 'root',
    $_ENV['DB_PASSWORD'] ?? '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$tenants = $manager->allTenants();
$ok = 0; $failed = 0;

foreach ($tenants as $tenant) {
    $tenantId = (int)$tenant['id'];
    $slug     = (string)$tenant['slug'];

    try {
        // Seed CBC subjects scoped to this tenant
        $subjects = [
            ['PP-ENG','English (PP)','Language',true],['PP-KIS','Kiswahili (PP)','Language',true],
            ['PP-MTH','Mathematics (PP)','Science',true],['PP-ENV','Environmental Activities','Science',true],
            ['PP-HYG','Hygiene & Nutrition','Health',true],['PP-CRE','CRE (PP)','Humanities',false],
            ['PP-ART','Creative Activities','Creative',false],['PP-MUS','Music & Movement','Creative',false],
            ['LP-ENG','English (LP)','Language',true],['LP-KIS','Kiswahili (LP)','Language',true],
            ['LP-MTH','Mathematics (LP)','Science',true],['LP-SCI','Integrated Science (LP)','Science',true],
            ['LP-SST','Social Studies (LP)','Humanities',true],['LP-CRE','CRE (LP)','Humanities',false],
            ['LP-ART','Art & Craft (LP)','Creative',false],['LP-MUS','Music (LP)','Creative',false],
            ['LP-PE','Physical Education (LP)','Health',false],
            ['UP-ENG','English (UP)','Language',true],['UP-KIS','Kiswahili (UP)','Language',true],
            ['UP-MTH','Mathematics (UP)','Science',true],['UP-SCI','Integrated Science (UP)','Science',true],
            ['UP-SST','Social Studies (UP)','Humanities',true],['UP-CRE','CRE (UP)','Humanities',false],
            ['UP-COMP','Computer Science (UP)','Technology',false],['UP-ART','Art (UP)','Creative',false],
            ['JS-ENG','English (JS)','Language',true],['JS-KIS','Kiswahili (JS)','Language',true],
            ['JS-MTH','Mathematics (JS)','Science',true],['JS-INT','Integrated Science (JS)','Science',true],
            ['JS-SST','Social Studies (JS)','Humanities',true],['JS-CRE','CRE (JS)','Humanities',false],
            ['JS-COMP','Computer Science (JS)','Technology',false],['JS-ART','Art (JS)','Creative',false],
            ['JS-MUS','Music (JS)','Creative',false],['JS-PE','Physical Education (JS)','Health',false],
            ['JS-AGRI','Agriculture (JS)','Science',false],['JS-HEC','Home Science (JS)','Science',false],
        ];
        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO subjects (tenant_id, code, name, category, is_compulsory) VALUES (?,?,?,?,?)'
        );
        foreach ($subjects as [$code, $name, $cat, $comp]) {
            $stmt->execute([$tenantId, $code, $name, $cat, (int)$comp]);
        }
        $count = (int)$pdo->prepare(
            "SELECT COUNT(*) FROM subjects WHERE tenant_id=? AND (code LIKE 'PP-%' OR code LIKE 'LP-%' OR code LIKE 'UP-%' OR code LIKE 'JS-%')"
        )->execute([$tenantId]) ? $pdo->query("SELECT FOUND_ROWS()")->fetchColumn() : 0;

        // Re-count properly
        $cStmt = $pdo->prepare("SELECT COUNT(*) FROM subjects WHERE tenant_id=? AND (code LIKE 'PP-%' OR code LIKE 'LP-%' OR code LIKE 'UP-%' OR code LIKE 'JS-%')");
        $cStmt->execute([$tenantId]);
        $count = (int)$cStmt->fetchColumn();

        echo "OK {$slug}: {$count} CBC subjects\n";
        $ok++;
    } catch (\Throwable $e) {
        fwrite(STDERR, "FAILED {$slug}: " . $e->getMessage() . "\n");
        $failed++;
    }
}

echo "CBC seeding finished: {$ok} school(s) seeded, {$failed} failed.\n";
exit($failed === 0 ? 0 : 1);
