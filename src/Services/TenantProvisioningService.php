<?php declare(strict_types=1);

namespace E2060\Services;

use E2060\Core\DatabaseConnectionOptions;
use E2060\Security\TemporaryPasswordGenerator;
use InvalidArgumentException;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

/**
 * TenantProvisioningService — Single-Database Edition
 *
 * Provisions a new school by:
 *   1. Inserting a tenant row in the registry
 *   2. Seeding roles, permissions, grades, subjects into the shared DB
 *   3. Creating the initial school admin user
 *   4. Creating per-tenant storage directories
 *
 * No CREATE DATABASE — everything goes into the single shared DB.
 */
class TenantProvisioningService
{
    private ?PDO $registryPdo = null;
    private ?PDO $mainPdo     = null;

    // ----------------------------------------------------------------
    // Public API
    // ----------------------------------------------------------------

    public function provision(
        string $slug,
        string $schoolName,
        ?array $initialAdmin = null
    ): ?string {
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/i', $slug)) {
            throw new RuntimeException('Invalid tenant slug. Use lowercase letters, numbers and hyphens only.');
        }

        $db = $this->main();

        // 1. Insert tenant into registry
        $tenantId = $this->insertTenantRegistry($slug, $schoolName);

        // 2. Seed per-tenant reference data
        $this->seedRoles($db, $tenantId);
        $this->seedGrades($db, $tenantId);
        $this->seedSubjects($db, $tenantId);
        $this->seedTimetablePeriods($db, $tenantId);
        $this->seedSchoolDays($db, $tenantId);
        $this->seedGradingScales($db, $tenantId);
        $this->seedAssessmentTypes($db, $tenantId);

        // 3. Create storage directories
        $this->createStorageDirectories($slug);

        if ($initialAdmin === null) {
            return null;
        }

        // 4. Create initial admin user
        $temporaryPassword = $this->createInitialAdmin($db, $tenantId, $initialAdmin);

        // 5. Save school profile
        $profilePath = BASE_PATH . '/storage/tenants/' . $slug . '/config/school.json';
        (new SchoolInformationService($profilePath))->save([
            'name'      => $schoolName,
            'code'      => '',
            'motto'     => '',
            'principal' => (string)($initialAdmin['name'] ?? ''),
            'email'     => (string)($initialAdmin['email'] ?? ''),
            'phone'     => (string)($initialAdmin['phone'] ?? ''),
            'address'   => '',
        ], false);

        return $temporaryPassword;
    }

    public function setActive(int $tenantId, bool $active): void
    {
        $this->registry()->prepare('UPDATE tenants SET is_active = ? WHERE id = ?')
            ->execute([(int)$active, $tenantId]);
    }

    public function verifySuperAdmin(string $email, string $password): bool
    {
        $stmt = $this->registry()->prepare(
            'SELECT password_hash FROM tenant_admins WHERE email = ? AND is_active = 1 LIMIT 1'
        );
        $stmt->execute([$email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row && password_verify($password, $row['password_hash']);
    }

    public function getSuperAdminProfile(string $email): ?array
    {
        $stmt = $this->registry()->prepare(
            'SELECT id, email, full_name FROM tenant_admins WHERE email = ? AND is_active = 1 LIMIT 1'
        );
        $stmt->execute([$email]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updateSuperAdminProfile(
        string $currentEmail,
        string $currentPassword,
        string $newEmail,
        string $fullName,
        ?string $newPassword
    ): void {
        $pdo = $this->registry();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'SELECT id, password_hash FROM tenant_admins WHERE email = ? AND is_active = 1 LIMIT 1 FOR UPDATE'
            );
            $stmt->execute([$currentEmail]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$admin || !password_verify($currentPassword, (string)$admin['password_hash'])) {
                throw new InvalidArgumentException('Your current password is incorrect.');
            }
            $adminId = (int)$admin['id'];
            $dup = $pdo->prepare('SELECT 1 FROM tenant_admins WHERE email = ? AND id <> ? LIMIT 1');
            $dup->execute([$newEmail, $adminId]);
            if ($dup->fetchColumn() !== false) {
                throw new InvalidArgumentException('That email is already used by another administrator.');
            }
            if ($newPassword !== null) {
                $hash = password_hash($newPassword, PASSWORD_ARGON2ID);
                $pdo->prepare('UPDATE tenant_admins SET email=?, full_name=?, password_hash=?, updated_at=NOW() WHERE id=?')
                    ->execute([$newEmail, $fullName, $hash, $adminId]);
            } else {
                $pdo->prepare('UPDATE tenant_admins SET email=?, full_name=?, updated_at=NOW() WHERE id=?')
                    ->execute([$newEmail, $fullName, $adminId]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public function resetSchoolAdminPassword(array $tenant, string $email): string
    {
        $email    = trim($email);
        $tenantId = (int)($tenant['id'] ?? 0);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Invalid school email address.');
        }

        $db = $this->main();
        $db->exec('ALTER TABLE users ADD COLUMN IF NOT EXISTS must_change_password TINYINT(1) NOT NULL DEFAULT 0 AFTER is_active');

        $find = $db->prepare(
            "SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id
             WHERE u.tenant_id = ? AND u.email = ? AND u.is_active = 1 AND u.deleted_at IS NULL
               AND LOWER(r.name) IN ('superadmin','super admin') LIMIT 1"
        );
        $find->execute([$tenantId, $email]);
        $userId = $find->fetchColumn();
        if ($userId === false) {
            throw new RuntimeException('No active Superadmin account matches that email.');
        }

        $tmp = TemporaryPasswordGenerator::generate();
        $db->beginTransaction();
        try {
            $db->prepare('UPDATE users SET password_hash=?, must_change_password=1, updated_at=NOW() WHERE id=? AND tenant_id=?')
               ->execute([password_hash($tmp, PASSWORD_ARGON2ID), (int)$userId, $tenantId]);
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
        return $tmp;
    }

    // ----------------------------------------------------------------
    // Seeding helpers
    // ----------------------------------------------------------------

    private function insertTenantRegistry(string $slug, string $name): int
    {
        $pdo  = $this->registry();
        $stmt = $pdo->prepare(
            'INSERT INTO tenants (slug, name, subdomain, plan, is_active) VALUES (?, ?, ?, ?, 1)'
        );
        $stmt->execute([$slug, $name, $slug, 'free_trial']);
        return (int)$pdo->lastInsertId();
    }

    private function seedRoles(PDO $db, int $tenantId): void
    {
        $roles = [
            ['Super Admin', 'Full system access'],
            ['Admin',       'Administrative access'],
            ['Teacher',     'Teacher access'],
            ['Student',     'Student access'],
            ['Parent',      'Parent/Guardian access'],
        ];
        $stmt = $db->prepare(
            'INSERT IGNORE INTO roles (tenant_id, name, description) VALUES (?, ?, ?)'
        );
        foreach ($roles as [$name, $desc]) {
            $stmt->execute([$tenantId, $name, $desc]);
        }

        // Assign all permissions to Super Admin
        $superAdminId = $db->prepare('SELECT id FROM roles WHERE tenant_id=? AND name="Super Admin" LIMIT 1');
        $superAdminId->execute([$tenantId]);
        $saId = (int)$superAdminId->fetchColumn();

        if ($saId > 0) {
            $perms = $db->query('SELECT id FROM permissions')->fetchAll(PDO::FETCH_COLUMN);
            $ins   = $db->prepare('INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)');
            foreach ($perms as $pid) {
                $ins->execute([$saId, $pid]);
            }
        }
    }

    private function seedGrades(PDO $db, int $tenantId): void
    {
        $grades = [
            ['Grade 1',1],['Grade 2',2],['Grade 3',3],['Grade 4',4],
            ['Grade 5',5],['Grade 6',6],
            ['Form 1',7],['Form 2',8],['Form 3',9],['Form 4',10],
        ];
        $stmt = $db->prepare('INSERT IGNORE INTO grades (tenant_id, name, level) VALUES (?, ?, ?)');
        foreach ($grades as [$name, $level]) {
            $stmt->execute([$tenantId, $name, $level]);
        }

        // Two streams per grade
        $allGrades = $db->prepare('SELECT id FROM grades WHERE tenant_id = ?');
        $allGrades->execute([$tenantId]);
        $streamStmt = $db->prepare(
            'INSERT IGNORE INTO streams (tenant_id, grade_id, name, class_code, capacity) VALUES (?, ?, ?, ?, 50)'
        );
        foreach ($allGrades->fetchAll(PDO::FETCH_COLUMN) as $gid) {
            $streamStmt->execute([$tenantId, $gid, 'Stream A', "G{$gid}A"]);
            $streamStmt->execute([$tenantId, $gid, 'Stream B', "G{$gid}B"]);
        }
    }

    private function seedSubjects(PDO $db, int $tenantId): void
    {
        $subjects = [
            ['ENG','English','Language',true],['KIS','Kiswahili','Language',true],
            ['MATH','Mathematics','Science',true],['SCI','Science','Science',true],
            ['SST','Social Studies','Humanities',true],['CRE','Religious Studies','Humanities',false],
            ['HIST','History','Humanities',false],['GEO','Geography','Humanities',false],
            ['COMP','Computer Science','Technology',false],['ART','Art & Craft','Creative',false],
            ['MUSIC','Music','Creative',false],['PE','Physical Education','Health',false],
            ['AGRI','Agriculture','Science',false],['BST','Business Studies','Business',false],
            ['PHY','Physics','Science',false],['CHEM','Chemistry','Science',false],
            ['BIO','Biology','Science',false],
        ];
        $stmt = $db->prepare(
            'INSERT IGNORE INTO subjects (tenant_id, code, name, category, is_compulsory) VALUES (?, ?, ?, ?, ?)'
        );
        foreach ($subjects as [$code, $name, $cat, $comp]) {
            $stmt->execute([$tenantId, $code, $name, $cat, (int)$comp]);
        }
    }

    private function seedTimetablePeriods(PDO $db, int $tenantId): void
    {
        $periods = [
            [1,'08:00:00','09:00:00',60,null],
            [2,'09:00:00','10:00:00',60,null],
            [3,'10:00:00','10:30:00',30,'Morning Break'],
            [4,'10:30:00','11:30:00',60,null],
            [5,'11:30:00','12:30:00',60,null],
            [6,'12:30:00','13:15:00',45,'Lunch Break'],
            [7,'13:15:00','14:15:00',60,null],
            [8,'14:15:00','15:15:00',60,null],
        ];
        $stmt = $db->prepare(
            'INSERT IGNORE INTO timetable_periods (tenant_id, period_number, start_time, end_time, duration_minutes, break_type) VALUES (?,?,?,?,?,?)'
        );
        foreach ($periods as $p) {
            $stmt->execute([$tenantId, ...$p]);
        }
    }

    private function seedSchoolDays(PDO $db, int $tenantId): void
    {
        $days = [
            [1,'Monday',1],[2,'Tuesday',1],[3,'Wednesday',1],
            [4,'Thursday',1],[5,'Friday',1],[6,'Saturday',0],[7,'Sunday',0],
        ];
        $stmt = $db->prepare(
            'INSERT IGNORE INTO school_days (tenant_id, day_of_week, day_name, is_school_day) VALUES (?,?,?,?)'
        );
        foreach ($days as $d) {
            $stmt->execute([$tenantId, ...$d]);
        }
    }

    private function seedGradingScales(PDO $db, int $tenantId): void
    {
        $db->prepare('INSERT IGNORE INTO grading_scales (tenant_id, name, description, scale_type) VALUES (?,?,?,?)')
           ->execute([$tenantId, 'Kenya CBC Scale', 'CBC competency-based grading', 'Letter']);
        $db->prepare('INSERT IGNORE INTO grading_scales (tenant_id, name, description, scale_type) VALUES (?,?,?,?)')
           ->execute([$tenantId, 'Kenya A-E Scale', 'Standard A to E grading', 'Letter']);

        $cbcId = $db->prepare('SELECT id FROM grading_scales WHERE tenant_id=? AND name="Kenya CBC Scale" LIMIT 1');
        $cbcId->execute([$tenantId]);
        $cbc = (int)$cbcId->fetchColumn();

        $aeId = $db->prepare('SELECT id FROM grading_scales WHERE tenant_id=? AND name="Kenya A-E Scale" LIMIT 1');
        $aeId->execute([$tenantId]);
        $ae = (int)$aeId->fetchColumn();

        $rStmt = $db->prepare(
            'INSERT IGNORE INTO grading_scale_ranges (tenant_id, grading_scale_id, grade_code, grade_name, min_score, max_score, color_code, points) VALUES (?,?,?,?,?,?,?,?)'
        );
        foreach ([
            [$cbc,'EE','Exceeds Expectation',80,100,'#27ae60',4.0],
            [$cbc,'ME','Meets Expectation',60,79,'#3498db',3.0],
            [$cbc,'AE','Approaches Expectation',40,59,'#f39c12',2.0],
            [$cbc,'BE','Below Expectation',0,39,'#e74c3c',1.0],
            [$ae,'A','Excellent',80,100,'#27ae60',4.0],
            [$ae,'B','Good',70,79,'#3498db',3.5],
            [$ae,'C','Satisfactory',60,69,'#f39c12',3.0],
            [$ae,'D','Adequate',50,59,'#e67e22',2.0],
            [$ae,'E','Poor',0,49,'#c0392b',1.0],
        ] as $r) {
            $rStmt->execute([$tenantId, ...$r]);
        }
    }

    private function seedAssessmentTypes(PDO $db, int $tenantId): void
    {
        $types = [
            ['Quiz',10,20],['Test',20,50],['Assignment',15,30],
            ['Project',15,50],['Exam',40,100],['Practical',10,30],
            ['CAT',20,40],['Oral',10,20],
        ];
        $stmt = $db->prepare(
            'INSERT IGNORE INTO assessment_types (tenant_id, name, weight_percentage, max_score) VALUES (?,?,?,?)'
        );
        foreach ($types as [$name, $weight, $max]) {
            $stmt->execute([$tenantId, $name, $weight, $max]);
        }
    }

    private function createInitialAdmin(PDO $db, int $tenantId, array $admin): string
    {
        $email = trim((string)($admin['email'] ?? ''));
        $name  = trim((string)($admin['name']  ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '') {
            throw new RuntimeException('Valid school administrator name and email are required.');
        }

        $roleStmt = $db->prepare('SELECT id FROM roles WHERE tenant_id=? AND name="Super Admin" LIMIT 1');
        $roleStmt->execute([$tenantId]);
        $roleId = $roleStmt->fetchColumn();
        if ($roleId === false) {
            throw new RuntimeException('Super Admin role not found after seeding.');
        }

        $parts     = preg_split('/\s+/', $name, 2) ?: [];
        $firstName = $parts[0] ?? $name;
        $lastName  = $parts[1] ?? 'Admin';
        $tmp       = TemporaryPasswordGenerator::generateRegistrationAdmin();
        $hash      = password_hash($tmp, PASSWORD_ARGON2ID);

        $db->prepare(
            'INSERT INTO users (
                 tenant_id, email, password_hash, first_name, last_name, role_id,
                 is_active, must_change_password, created_at
             )
             VALUES (?, ?, ?, ?, ?, ?, 1, 1, NOW())
             ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash),
                 must_change_password=1, updated_at=NOW()'
        )->execute([$tenantId, $email, $hash, $firstName, $lastName, (int)$roleId]);

        return $tmp;
    }

    private function createStorageDirectories(string $slug): void
    {
        $dirs = [
            BASE_PATH  . '/storage/sessions/' . $slug,
            BASE_PATH  . '/storage/cache/'    . $slug,
            BASE_PATH  . '/storage/logs/'     . $slug,
            BASE_PATH  . '/storage/tenants/'  . $slug . '/config',
            PUBLIC_PATH . '/uploads/' . $slug . '/school',
            PUBLIC_PATH . '/uploads/' . $slug . '/students',
        ];
        foreach ($dirs as $dir) {
            if (!is_dir($dir)) mkdir($dir, 0755, true);
        }

        $deny = "Order deny,allow\nDeny from all\n";
        foreach (['sessions','cache','logs'] as $type) {
            $f = BASE_PATH . "/storage/{$type}/{$slug}/.htaccess";
            if (!file_exists($f)) file_put_contents($f, $deny);
        }

        $json = BASE_PATH . '/storage/tenants/' . $slug . '/config/school.json';
        if (!file_exists($json)) {
            file_put_contents($json, json_encode([
                'name' => '', 'code' => '', 'motto' => '',
                'principal' => '', 'email' => '', 'phone' => '',
                'address' => '', 'setup_complete' => false,
            ], JSON_PRETTY_PRINT));
        }
    }

    // ----------------------------------------------------------------
    // PDO helpers
    // ----------------------------------------------------------------

    private function main(): PDO
    {
        if ($this->mainPdo !== null) {
            return $this->mainPdo;
        }
        $host   = $_ENV['DB_HOST']      ?? 'localhost';
        $port   = (int)($_ENV['DB_PORT'] ?? 3306);
        $dbName = $_ENV['DB_DATABASE']  ?? '';
        $user   = $_ENV['DB_USERNAME']  ?? 'root';
        $pass   = $_ENV['DB_PASSWORD']  ?? '';

        if ($dbName === '') {
            throw new RuntimeException('DB_DATABASE is not configured.');
        }

        $this->mainPdo = new PDO(
            "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4",
            $user, $pass,
            DatabaseConnectionOptions::forHost($host, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ])
        );
        return $this->mainPdo;
    }

    private function registry(): PDO
    {
        if ($this->registryPdo !== null) {
            return $this->registryPdo;
        }
        // Registry tables are in the same main database
        $this->registryPdo = $this->main();
        return $this->registryPdo;
    }
}
