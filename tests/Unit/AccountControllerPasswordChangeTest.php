<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Controllers\AccountController;
use E2060\Core\Database;
use E2060\Core\TenantManager;
use E2060\Services\AuthService;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class AccountControllerPasswordChangeRedirect extends RuntimeException
{
    public function __construct(public readonly string $path)
    {
        parent::__construct($path);
    }
}

final class TestableAccountController extends AccountController
{
    protected function redirect(string $path): void
    {
        throw new AccountControllerPasswordChangeRedirect($path);
    }
}

final class AccountControllerPasswordChangeTest extends TestCase
{
    public function testRequiredPasswordChangeUpdatesPasswordAndTenantAuditLog(): void
    {
        $connection = new PDO('sqlite::memory:');
        $connection->sqliteCreateFunction('NOW', static fn(): string => date('Y-m-d H:i:s'));
        $connection->exec(
            'CREATE TABLE users (
                id INTEGER PRIMARY KEY,
                tenant_id INTEGER NOT NULL,
                password_hash TEXT NOT NULL,
                must_change_password INTEGER NOT NULL DEFAULT 1,
                updated_at TEXT NULL,
                deleted_at TEXT NULL,
                is_active INTEGER NOT NULL DEFAULT 1
            )'
        );
        $connection->exec(
            'CREATE TABLE audit_logs (
                tenant_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL,
                action TEXT NOT NULL,
                description TEXT NOT NULL,
                metadata TEXT NOT NULL,
                ip_address TEXT NULL,
                user_agent TEXT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
        $connection->prepare(
            'INSERT INTO users (id, tenant_id, password_hash) VALUES (?, ?, ?)'
        )->execute([23, 17, password_hash('temporary-password', PASSWORD_ARGON2ID)]);

        $database = new Database([]);
        $database->useSharedConnection($connection);

        $tenantManager = new TenantManager([]);
        $tenantProperty = new \ReflectionProperty(TenantManager::class, 'tenant');
        $tenantProperty->setValue($tenantManager, ['id' => 17, 'slug' => 'north', 'is_active' => 1]);

        $auth = $this->createMock(AuthService::class);
        $auth->expects(self::once())
            ->method('getCurrentUser')
            ->willReturn([
                'id' => 23,
                'role_name' => 'Teacher',
                'must_change_password' => true,
            ]);
        $auth->expects(self::once())->method('completeRequiredPasswordChange');

        $controller = new TestableAccountController($auth, $database, $tenantManager);
        $hadSession = array_key_exists('_SESSION', $GLOBALS);
        $previousSession = $_SESSION ?? null;
        $previousPost = $_POST;
        $previousServer = $_SERVER;

        try {
            $_SESSION = ['must_change_password' => true];
            $_POST = [
                'current_password' => 'temporary-password',
                'new_password' => 'A-new-secure-password-2026',
                'new_password_confirmation' => 'A-new-secure-password-2026',
            ];
            $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
            $_SERVER['HTTP_USER_AGENT'] = 'AccountControllerPasswordChangeTest';

            try {
                $controller->changePassword();
                self::fail('Expected the required-password-change redirect.');
            } catch (AccountControllerPasswordChangeRedirect $redirect) {
                self::assertSame('/dashboard', $redirect->path);
            }

            $user = $connection->query(
                'SELECT password_hash, must_change_password FROM users WHERE id=23'
            )->fetch(PDO::FETCH_ASSOC);
            self::assertIsArray($user);
            self::assertTrue(password_verify('A-new-secure-password-2026', $user['password_hash']));
            self::assertSame(0, (int)$user['must_change_password']);

            $audit = $connection->query(
                'SELECT tenant_id, user_id, action FROM audit_logs'
            )->fetch(PDO::FETCH_ASSOC);
            self::assertIsArray($audit);
            self::assertSame(17, (int)$audit['tenant_id']);
            self::assertSame(23, (int)$audit['user_id']);
            self::assertSame('account.password_changed', $audit['action']);
        } finally {
            if ($hadSession) {
                $_SESSION = $previousSession;
            } else {
                unset($_SESSION);
            }
            $_POST = $previousPost;
            $_SERVER = $previousServer;
        }
    }
}
