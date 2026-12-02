<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Controllers\Controller;
use E2060\Middleware\PermissionMiddleware;
use E2060\Security\RoutePermissionPolicy;
use E2060\Services\PermissionService;
use PHPUnit\Framework\TestCase;

final class PermissionMiddlewareTest extends TestCase
{
    public function testRouteAccessUsesTheSamePermissionCheckAsProtectedRequests(): void
    {
        $permissions = $this->createMock(PermissionService::class);
        $permissions->method('can')
            ->willReturnCallback(static fn(string $permission): bool => $permission === 'attendance.view');
        $middleware = new PermissionMiddleware($permissions, new RoutePermissionPolicy());

        self::assertTrue($middleware->allows('GET', '/attendance'));
        self::assertFalse($middleware->allows('GET', '/elearning'));
        self::assertFalse($middleware->allows('GET', '/unmapped/private'));
        self::assertTrue($middleware->allows('GET', '/account/security'));
    }

    public function testRouteAccessHandlesTenantBasePathsAndFinanceExceptions(): void
    {
        $previousAppUrl = $_ENV['APP_URL'] ?? null;
        $_ENV['APP_URL'] = 'https://school.example.test/myschool';

        try {
            $permissions = $this->createMock(PermissionService::class);
            $permissions->expects(self::exactly(2))
                ->method('canAny')
                ->willReturnCallback(static function (array $keys): bool {
                    return in_array('finance.parent_view', $keys, true);
                });
            $middleware = new PermissionMiddleware($permissions, new RoutePermissionPolicy());

            self::assertTrue($middleware->allows('GET', '/myschool/finance/invoices'));
            self::assertTrue($middleware->allows('GET', '/myschool/finance/accounts'));
        } finally {
            if ($previousAppUrl === null) {
                unset($_ENV['APP_URL']);
            } else {
                $_ENV['APP_URL'] = $previousAppUrl;
            }
        }
    }

    public function testRoleNavigationAccessFollowsAssignedPermissions(): void
    {
        $previousAppUrl = $_ENV['APP_URL'] ?? null;
        $_ENV['APP_URL'] = 'https://school.example.test/myschool';

        try {
            $permissions = $this->createMock(PermissionService::class);
            $permissions->method('can')
                ->willReturnCallback(static fn(string $permission): bool => $permission === 'roles.view');
            $middleware = new PermissionMiddleware($permissions, new RoutePermissionPolicy());

            self::assertTrue($middleware->allows('GET', '/myschool/system/roles'));
            self::assertFalse($middleware->allows('POST', '/myschool/system/roles'));
        } finally {
            if ($previousAppUrl === null) {
                unset($_ENV['APP_URL']);
            } else {
                $_ENV['APP_URL'] = $previousAppUrl;
            }
        }
    }

    public function testDeniedNavigationItemsAreRemovedWithoutChangingOtherLinks(): void
    {
        $controller = new class extends Controller {
            public function filterNavigation(string $html): string
            {
                return $this->filterNavigationLinks($html);
            }
        };
        $controller->setViewNavigationAccessProvider(
            static fn(string $path): bool => $path === '/dashboard#home'
        );

        $html = '<aside><a class="nav-item" href="/dashboard#home">Home</a>'
            . '<a class="nav-item" href="/finance">Finance</a>'
            . '<a class="ordinary-link" href="/finance">Help</a></aside>';
        $filtered = $controller->filterNavigation($html);

        self::assertStringContainsString('>Home</a>', $filtered);
        self::assertStringNotContainsString('>Finance</a>', $filtered);
        self::assertStringContainsString('>Help</a>', $filtered);
    }
}
