<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Core\Session;
use E2060\Core\TenantManager;
use E2060\Middleware\AuthMiddleware;
use E2060\Repositories\UserRepository;
use PHPUnit\Framework\TestCase;

final class AuthMiddlewareRoleRefreshTest extends TestCase
{
    public function testCurrentDatabaseRoleReplacesStaleSessionRoleBeforeRequestContinues(): void
    {
        $previousSession = $_SESSION ?? null;
        $_SESSION = ['user_id' => 7, 'role_id' => 2];

        try {
            $session = new Session([]);
            $tenants = new TenantManager([]);
            $users = $this->createMock(UserRepository::class);
            $users->method('findById')->with(7)->willReturn([
                'id' => 7,
                'role_id' => 9,
                'role_name' => 'Custom manager',
                'must_change_password' => 0,
            ]);

            $continuedWithUpdatedRole = false;
            $middleware = new AuthMiddleware($session, $tenants, $users);
            $middleware->handle(static function () use (&$continuedWithUpdatedRole): void {
                $continuedWithUpdatedRole = (int)($_SESSION['role_id'] ?? 0) === 9;
            });

            self::assertTrue($continuedWithUpdatedRole);
        } finally {
            if ($previousSession === null) {
                unset($_SESSION);
            } else {
                $_SESSION = $previousSession;
            }
        }
    }
}
