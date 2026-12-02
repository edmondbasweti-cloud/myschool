<?php
declare(strict_types=1);

namespace E2060\Services;

use E2060\Security\TemporaryPasswordGenerator;
use InvalidArgumentException;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

/**
 * TenantProvisioningService
 *
 * Creates a new school database, runs all migrations against it,
 * and manages tenant lifecycle (activate, deactivate).
 */
class TenantProvisioningService
{
    private ?PDO $registryPdo = null;

    // ----------------------------------------------------------------
    // Public API
    // ----------------------------------------------------------------

    /**
     * Provision a brand-new school:
     *   1. Create the MySQL database
     *   2. Run all migration files against it
     *   3. Create per-tenant storage directories
     */
    public function provision(
        string $slug,
        string $dbName,
        string $dbHost = 'localhost',
        string $dbUser = 'root',
        string $dbPass = '',
        ?array $initialAdmin = null
    ): ?string {
        if (!preg_match('/^[A-Za-z0-9_]{1,64}$/D', $dbName)) {
            throw new RuntimeException('Invalid tenant database name.');
        }
        $this->validateTenantCredentials($dbUser, $dbPass);

        $rootPdo = $this->rootPdo($dbHost, $dbUser, $dbPass);

        // 1. Create database
        $rootPdo->exec(
            "CREATE DATABASE IF NOT EXISTS `{$dbName}`
             DEFAULT CHARACTER SET utf8mb4
             DEFAULT COLLATE utf8mb4_unicode_ci"
        );

        // 2. Connect to the new database and run migrations
        $tenantPdo = $this->tenantPdo($dbHost, $dbName, $dbUser, $dbPass);
        $this->runMigrations($tenantPdo);

        // 3. Create storage directories
        $this->createStorageDirectories($slug);

        if ($initialAdmin === null) {
            return null;
        }

        $temporaryPassword = $this->createInitialAdmin($tenantPdo, $initialAdmin);
        $profilePath = BASE_PATH . '/storage/tenants/' . $slug . '/config/school.json';
        (new SchoolInformationService($profilePath))->save([
            'name' => (string)$initialAdmin['school_name'],
            'code' => '',
            'motto' => '',
            'principal' => (string)$initialAdmin['name'],
            'email' => (string)$initialAdmin['email'],
            'phone' => (string)($initialAdmin['phone'] ?? ''),
            'address' => '',
        ], false);

        return $temporaryPassword;
    }

    public function resetSchoolAdminPassword(array $tenant, string $email): string
    {
        $email = trim($email);
        $dbName = (string)($tenant['db_name'] ?? '');
        $host = (string)($tenant['db_host'] ?? 'localhost');
        $username = (string)($tenant['db_username'] ?? 'root');
        $password = (string)($tenant['db_password'] ?? '');
        $port = (int)($tenant['db_port'] ?? 3306);

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('The school email address is missing or invalid.');
        }
        if (!preg_match('/^[A-Za-z0-9_]{1,64}$/D', $dbName)) {
            throw new RuntimeException('The school database name is invalid.');
        }
        if ($port < 1 || $port > 65535) {
            throw new RuntimeException('The school database port is invalid.');
        }

        $pdo = $this->tenantPdo($host, $dbName, $username, $password, $port);
        $pdo->exec(
            'ALTER TABLE users
             ADD COLUMN IF NOT EXISTS must_change_password TINYINT(1) NOT NULL DEFAULT 0 AFTER is_active'
        );

        $find = $pdo->prepare(
            "SELECT u.id
             FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE u.email = ?
               AND u.is_active = 1
               AND u.deleted_at IS NULL
               AND LOWER(r.name) IN ('superadmin', 'super admin')
             LIMIT 1"
        );
        $find->execute([$email]);
        $userId = $find->fetchColumn();
        if ($userId === false) {
            throw new RuntimeException('No active school Superadmin account matches the saved school email.');
        }

        $temporaryPassword = TemporaryPasswordGenerator::generate();
        $pdo->beginTransaction();
        try {
            $update = $pdo->prepare(
                'UPDATE users
                 SET password_hash = ?, must_change_password = 1, updated_at = NOW()
                 WHERE id = ? AND is_active = 1 AND deleted_at IS NULL'
            );
            $update->execute([
                password_hash($temporaryPassword, PASSWORD_ARGON2ID),
                (int)$userId,
            ]);
            if ($update->rowCount() !== 1) {
                throw new RuntimeException('The school administrator password was not updated.');
            }
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }

        return $temporaryPassword;
    }

    /**
     * Activate or deactivate a tenant by ID.
     */
    public function setActive(int $tenantId, bool $active): void
    {
        $pdo  = $this->registry();
        $stmt = $pdo->prepare("UPDATE tenants SET is_active = ? WHERE id = ?");
        $stmt->execute([(int)$active, $tenantId]);
    }

    /**
     * Verify super-admin credentials against the registry.
     */
    public function verifySuperAdmin(string $email, string $password): bool
    {
        $pdo  = $this->registry();
        $stmt = $pdo->prepare(
            "SELECT password_hash FROM tenant_admins WHERE email = ? AND is_active = 1 LIMIT 1"
        );
        $stmt->execute([$email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return false;
        }

        return password_verify($password, $row['password_hash']);
    }

    /**
     * Return the editable fields for an active platform administrator.
     */
    public function getSuperAdminProfile(string $email): ?array
    {
        $stmt = $this->registry()->prepare(
            'SELECT id, email, full_name FROM tenant_admins WHERE email = ? AND is_active = 1 LIMIT 1'
        );
        $stmt->execute([$email]);
        $profile = $stmt->fetch(PDO::FETCH_ASSOC);

        return $profile ?: null;
    }

    /**
     * Update an administrator's profile after confirming their current password.
     */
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
            $duplicate = $pdo->prepare(
                'SELECT 1 FROM tenant_admins WHERE email = ? AND id <> ? LIMIT 1'
            );
            $duplicate->execute([$newEmail, $adminId]);
            if ($duplicate->fetchColumn() !== false) {
                throw new InvalidArgumentException('That email address is already used by another platform administrator.');
            }

            if ($newPassword !== null) {
                $passwordHash = password_hash($newPassword, PASSWORD_ARGON2ID);
                if (!is_string($passwordHash)) {
                    throw new RuntimeException('Unable to secure the new platform administrator password.');
                }
                $update = $pdo->prepare(
                    'UPDATE tenant_admins SET email = ?, full_name = ?, password_hash = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND is_active = 1'
                );
                $update->execute([$newEmail, $fullName, $passwordHash, $adminId]);
            } else {
                $update = $pdo->prepare(
                    'UPDATE tenant_admins SET email = ?, full_name = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND is_active = 1'
                );
                $update->execute([$newEmail, $fullName, $adminId]);
            }

            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    // ----------------------------------------------------------------
    // Private
    // ----------------------------------------------------------------

    /**
     * Run tenant database migrations. Registry migrations are handled separately.
     */
    private function runMigrations(PDO $pdo): void
    {
        $migrationPath = BASE_PATH . '/database/migrations';
        $files         = glob($migrationPath . '/*.sql') ?: [];
        sort($files);

        foreach ($files as $file) {
            $sql = file_get_contents($file);
            if ($sql === false || trim($sql) === '') {
                continue;
            }
            if (preg_match('/^\s*USE\s+`?ebas_registry`?\s*;/im', $sql) === 1) {
                continue;
            }

            // Split on semicolons to execute statements individually
            $statements = array_filter(
                array_map('trim', explode(';', $sql)),
                fn($s) => $s !== ''
            );

            foreach ($statements as $statement) {
                try {
                    $pdo->exec($statement);
                } catch (PDOException $e) {
                    // Skip duplicate-key / already-exists errors during re-runs
                    if (!in_array($e->getCode(), ['23000', '42S01'], true)) {
                        throw new RuntimeException(
                            "Migration failed in {$file}: " . $e->getMessage()
                        );
                    }
                }
            }
        }
    }

    /**
     * Create the per-tenant storage directories and default school.json.
     */
    private function createStorageDirectories(string $slug): void
    {
        $dirs = [
            BASE_PATH . '/storage/sessions/' . $slug,
            BASE_PATH . '/storage/cache/'    . $slug,
            BASE_PATH . '/storage/logs/'     . $slug,
            BASE_PATH . '/storage/tenants/'  . $slug . '/config',
            BASE_PATH . '/public/uploads/'   . $slug . '/school',
            BASE_PATH . '/public/uploads/'   . $slug . '/students',
            BASE_PATH . '/public/uploads/'   . $slug . '/documents',
        ];

        foreach ($dirs as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
        }

        // Write a basic .htaccess to protect session/cache/log dirs
        $htaccess = "Order deny,allow\nDeny from all\n";
        foreach ([
            BASE_PATH . '/storage/sessions/' . $slug,
            BASE_PATH . '/storage/cache/'    . $slug,
            BASE_PATH . '/storage/logs/'     . $slug,
        ] as $protectedDir) {
            $htFile = $protectedDir . '/.htaccess';
            if (!file_exists($htFile)) {
                file_put_contents($htFile, $htaccess);
            }
        }

        // Write default school.json for the new tenant
        $schoolJsonPath = BASE_PATH . '/storage/tenants/' . $slug . '/config/school.json';
        if (!file_exists($schoolJsonPath)) {
            file_put_contents($schoolJsonPath, json_encode([
                'name'      => '',
                'code'      => '',
                'motto'     => '',
                'principal' => '',
                'email'     => '',
                'phone'     => '',
                'address'   => '',
                'setup_complete' => false,
            ], JSON_PRETTY_PRINT) . PHP_EOL);
        }
    }

    private function createInitialAdmin(PDO $pdo, array $admin): string
    {
        $email = trim((string)($admin['email'] ?? ''));
        $name = trim((string)($admin['name'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '') {
            throw new RuntimeException('A valid school administrator name and email are required.');
        }

        $roleId = $pdo->query("SELECT id FROM roles WHERE name = 'Superadmin' LIMIT 1")->fetchColumn();
        if ($roleId === false) {
            throw new RuntimeException('The tenant Superadmin role is unavailable after migrations.');
        }

        $nameParts = preg_split('/\s+/', $name, 2) ?: [];
        $firstName = $nameParts[0] ?? '';
        $lastName = $nameParts[1] ?? 'School Admin';
        if (mb_strlen($firstName) > 100 || mb_strlen($lastName) > 100) {
            throw new RuntimeException('The school administrator name must fit within 100 characters per name field.');
        }
        $temporaryPassword = TemporaryPasswordGenerator::generate();
        $passwordHash = password_hash($temporaryPassword, PASSWORD_ARGON2ID);

        $find = $pdo->prepare('SELECT id, must_change_password FROM users WHERE email = ? LIMIT 1');
        $find->execute([$email]);
        $existing = $find->fetch(PDO::FETCH_ASSOC);
        if ($existing) {
            if (!(bool)$existing['must_change_password']) {
                throw new RuntimeException('An account with the school administrator email already exists in this school database.');
            }
            $update = $pdo->prepare(
                'UPDATE users
                 SET password_hash = ?, first_name = ?, last_name = ?, role_id = ?, is_active = 1,
                     must_change_password = 1, updated_at = NOW()
                 WHERE id = ?'
            );
            $update->execute([$passwordHash, $firstName, $lastName, (int)$roleId, (int)$existing['id']]);
        } else {
            $insert = $pdo->prepare(
                'INSERT INTO users
                    (email, password_hash, first_name, last_name, role_id, is_active, must_change_password, created_at)
                 VALUES (?, ?, ?, ?, ?, 1, 1, NOW())'
            );
            $insert->execute([$email, $passwordHash, $firstName, $lastName, (int)$roleId]);
        }

        return $temporaryPassword;
    }

    // ----------------------------------------------------------------
    // PDO helpers
    // ----------------------------------------------------------------

    private function rootPdo(string $host, string $user, string $pass): PDO
    {
        return new PDO(
            "mysql:host={$host};charset=utf8mb4",
            $user,
            $pass,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
    }

    private function tenantPdo(string $host, string $dbName, string $user, string $pass, int $port = 3306): PDO
    {
        $this->validateTenantCredentials($user, $pass);
        return new PDO(
            "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4",
            $user,
            $pass,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
    }

    private function validateTenantCredentials(string $username, string $password): void
    {
        if (strtolower((string)($_ENV['APP_ENV'] ?? '')) === 'production'
            && (trim($username) === '' || strtolower(trim($username)) === 'root' || trim($password) === '')) {
            throw new RuntimeException('Production tenant databases must use dedicated non-root accounts with nonblank passwords.');
        }
    }

    private function registry(): PDO
    {
        if ($this->registryPdo !== null) {
            return $this->registryPdo;
        }

        $host   = $_ENV['REGISTRY_DB_HOST']     ?? $_ENV['DB_HOST']     ?? 'localhost';
        $port   = (int)($_ENV['REGISTRY_DB_PORT'] ?? $_ENV['DB_PORT']   ?? 3306);
        $dbName = $_ENV['REGISTRY_DB_NAME']     ?? 'ebas_registry';
        $user   = $_ENV['REGISTRY_DB_USERNAME'] ?? $_ENV['DB_USERNAME'] ?? 'root';
        $pass   = $_ENV['REGISTRY_DB_PASSWORD'] ?? $_ENV['DB_PASSWORD'] ?? '';

        $this->registryPdo = new PDO(
            "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4",
            $user,
            $pass,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );

        return $this->registryPdo;
    }
}
