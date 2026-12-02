<?php

declare(strict_types=1);

use Dotenv\Dotenv;

require_once __DIR__ . '/../../vendor/autoload.php';

$basePath = dirname(__DIR__, 2);
Dotenv::createImmutable($basePath)->load();

if (strtolower((string)($_ENV['APP_ENV'] ?? '')) !== 'development') {
    fwrite(STDERR, "Demo accounts may only be seeded when APP_ENV=development.\n");
    exit(1);
}

$schoolDatabase = (string)($_ENV['DB_DATABASE'] ?? '');
if ($schoolDatabase === '' || in_array(strtolower($schoolDatabase), ['mysql', 'information_schema', 'performance_schema'], true)) {
    fwrite(STDERR, "DB_DATABASE must name the development school database.\n");
    exit(1);
}

$schoolPdo = new PDO(
    sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $_ENV['DB_HOST'] ?? 'localhost',
        (int)($_ENV['DB_PORT'] ?? 3306),
        $schoolDatabase,
        $_ENV['DB_CHARSET'] ?? 'utf8mb4'
    ),
    $_ENV['DB_USERNAME'] ?? 'root',
    $_ENV['DB_PASSWORD'] ?? '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$demoPassword = 'Demo@1234';
$accountDefinitions = [
    ['email' => 'demo.admin@example.test', 'role' => 'Admin', 'first_name' => 'Demo', 'last_name' => 'Administrator'],
    ['email' => 'demo.teacher@example.test', 'role' => 'Teacher', 'first_name' => 'Demo', 'last_name' => 'Teacher'],
    ['email' => 'demo.headteacher@example.test', 'role' => 'Headteacher', 'first_name' => 'Demo', 'last_name' => 'Headteacher'],
    ['email' => 'demo.bursar@example.test', 'role' => 'Bursar', 'first_name' => 'Demo', 'last_name' => 'Bursar'],
    ['email' => 'demo.accounts@example.test', 'role' => 'Accounts', 'first_name' => 'Demo', 'last_name' => 'Accounts'],
    ['email' => 'demo.dean@example.test', 'role' => 'Dean of Studies', 'first_name' => 'Demo', 'last_name' => 'Dean'],
    ['email' => 'demo.librarian@example.test', 'role' => 'Librarian', 'first_name' => 'Demo', 'last_name' => 'Librarian'],
    ['email' => 'demo.superadmin@example.test', 'role' => 'Superadmin', 'first_name' => 'Demo', 'last_name' => 'School Superadmin'],
    ['email' => 'seed.parent01@example.test', 'role' => 'Parent', 'first_name' => 'Sample', 'last_name' => 'Parent 01'],
];

$upsertUser = static function (PDO $pdo, array $account, string $password): int {
    $roleQuery = $pdo->prepare('SELECT id FROM roles WHERE name=? LIMIT 1');
    $roleQuery->execute([$account['role']]);
    $roleId = $roleQuery->fetchColumn();
    if ($roleId === false) {
        throw new RuntimeException('Required role is missing: ' . $account['role']);
    }

    $saveUser = $pdo->prepare(
        'INSERT INTO users (email,password_hash,first_name,last_name,role_id,is_active,deleted_at)
         VALUES (?,?,?,?,?,1,NULL)
         ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash),first_name=VALUES(first_name),
             last_name=VALUES(last_name),role_id=VALUES(role_id),is_active=1,deleted_at=NULL'
    );
    $saveUser->execute([
        $account['email'],
        password_hash($password, PASSWORD_ARGON2ID),
        $account['first_name'],
        $account['last_name'],
        (int)$roleId,
    ]);

    $userQuery = $pdo->prepare('SELECT id FROM users WHERE email=? LIMIT 1');
    $userQuery->execute([$account['email']]);
    return (int)$userQuery->fetchColumn();
};

$schoolPdo->beginTransaction();
try {
    $studentQuery = $schoolPdo->prepare(
        "SELECT id,first_name,last_name,portal_user_id,guardian_email
         FROM students WHERE admission_number=? AND deleted_at IS NULL LIMIT 1"
    );
    $studentQuery->execute(['TEST-SEED-2026-001']);
    $sampleStudent = $studentQuery->fetch(PDO::FETCH_ASSOC);
    if (!$sampleStudent) {
        throw new RuntimeException('Sample student TEST-SEED-2026-001 is missing. Run seed_20_test_students.sql first.');
    }
    if (strtolower(trim((string)$sampleStudent['guardian_email'])) !== 'seed.parent01@example.test') {
        throw new RuntimeException('Sample student TEST-SEED-2026-001 is linked to a different guardian email; refusing to change it.');
    }

    $studentAccount = [
        'email' => 'demo.student@example.test',
        'role' => 'Student',
        'first_name' => (string)$sampleStudent['first_name'],
        'last_name' => (string)$sampleStudent['last_name'],
    ];
    $accounts = $accountDefinitions;
    $accounts[] = $studentAccount;

    $userIds = [];
    foreach ($accounts as $account) {
        $userIds[$account['email']] = $upsertUser($schoolPdo, $account, $demoPassword);
    }

    $teacherUserId = $userIds['demo.teacher@example.test'];
    $teacherProfile = $schoolPdo->prepare('SELECT id FROM teachers WHERE user_id=? LIMIT 1');
    $teacherProfile->execute([$teacherUserId]);
    if ($teacherProfile->fetchColumn() === false) {
        $employeeNumber = $schoolPdo->prepare('SELECT id FROM teachers WHERE employee_number=? LIMIT 1');
        $employeeNumber->execute(['DEMO-TEACHER-001']);
        if ($employeeNumber->fetchColumn() !== false) {
            throw new RuntimeException('Employee number DEMO-TEACHER-001 is already assigned to another teacher.');
        }
        $schoolPdo->prepare(
            "INSERT INTO teachers (user_id,employee_number,qualification,specialization,date_of_joining,department,is_active,deleted_at)
             VALUES (?,?,?,?,'2026-01-05','General',1,NULL)"
        )->execute([$teacherUserId, 'DEMO-TEACHER-001', 'Bachelor of Education', 'General Studies']);
    } else {
        $schoolPdo->prepare('UPDATE teachers SET is_active=1,deleted_at=NULL WHERE user_id=?')->execute([$teacherUserId]);
    }

    $linkedUserId = (int)($sampleStudent['portal_user_id'] ?? 0);
    $demoStudentUserId = $userIds['demo.student@example.test'];
    if ($linkedUserId !== 0 && $linkedUserId !== $demoStudentUserId) {
        throw new RuntimeException('Sample student TEST-SEED-2026-001 is already linked to another portal user; refusing to replace it.');
    }
    $schoolPdo->prepare('UPDATE students SET portal_user_id=? WHERE id=?')->execute([
        $demoStudentUserId,
        (int)$sampleStudent['id'],
    ]);

    $schoolPdo->commit();
} catch (Throwable $exception) {
    if ($schoolPdo->inTransaction()) {
        $schoolPdo->rollBack();
    }
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}

$registryDatabase = (string)($_ENV['REGISTRY_DB_NAME'] ?? 'ebas_registry');
$registryPdo = new PDO(
    sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $_ENV['REGISTRY_DB_HOST'] ?? $_ENV['DB_HOST'] ?? 'localhost',
        (int)($_ENV['REGISTRY_DB_PORT'] ?? $_ENV['DB_PORT'] ?? 3306),
        $registryDatabase,
        $_ENV['DB_CHARSET'] ?? 'utf8mb4'
    ),
    $_ENV['REGISTRY_DB_USERNAME'] ?? $_ENV['DB_USERNAME'] ?? 'root',
    $_ENV['REGISTRY_DB_PASSWORD'] ?? $_ENV['DB_PASSWORD'] ?? '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$registryPdo->prepare(
    'INSERT INTO tenant_admins (email,password_hash,full_name,is_active)
     VALUES (?,?,?,1)
     ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash),full_name=VALUES(full_name),is_active=1'
)->execute([
    'demo.platform@ebassoft.com',
    password_hash($demoPassword, PASSWORD_ARGON2ID),
    'Demo Platform Administrator',
]);

echo 'Development demo accounts are ready. Shared password: ' . $demoPassword . PHP_EOL;
echo 'Seeded ' . count($accounts) . ' school accounts and 1 platform administrator.' . PHP_EOL;
