<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Core\CacheStore;
use E2060\Core\Session;
use E2060\Repositories\PermissionRepository;
use E2060\Services\PermissionService;
use PHPUnit\Framework\TestCase;

final class PermissionServiceRoleBoundaryTest extends TestCase
{
    private function nullCache(): CacheStore
    {
        $cache = $this->createMock(CacheStore::class);
        $cache->method('get')->willReturn(null);
        return $cache;
    }

    public function testDeputyAdminIsDeniedFinanceAndPayrollEvenIfPermissionRowsExist(): void
    {
        $session = new Session([]);
        $session->set('role_id', 4);
        $repository = $this->createMock(PermissionRepository::class);
        $repository->method('getRoleName')->willReturn('Admin');
        $service = new PermissionService($repository, $session, $this->nullCache());
        self::assertFalse($service->can('finance.view'));
        self::assertFalse($service->can('finance.manage'));
        self::assertFalse($service->can('finance.export'));
        self::assertFalse($service->can('hr.payroll'));
    }

    public function testSuperadminBypassesPermissionRows(): void
    {
        $session = new Session([]);
        $session->set('role_id', 1);
        $repository = $this->createMock(PermissionRepository::class);
        $repository->method('getRoleName')->willReturn('Superadmin');
        $service = new PermissionService($repository, $session, $this->nullCache());
        self::assertTrue($service->can('any.future.permission'));
    }

    public function testClassTeacherGetsOnlyClassScopedStudentAndFinanceAccess(): void
    {
        $session = new Session([]);
        $session->set('role_id', 5);
        $session->set('user_id', 42);
        $repository = $this->createMock(PermissionRepository::class);
        $repository->method('getRoleName')->willReturn('Teacher');
        $repository->method('isClassTeacher')->with(42)->willReturn(true);
        $service = new PermissionService($repository, $session, $this->nullCache());
        self::assertTrue($service->can('students.view'));
        self::assertTrue($service->can('students.manage'));
        self::assertTrue($service->can('finance.class_view'));
        self::assertFalse($service->can('finance.view'));
        self::assertFalse($service->can('finance.manage'));
        self::assertFalse($service->can('library.manage'));
    }

    public function testNonClassTeacherCannotManageStudentsOrViewFees(): void
    {
        $session = new Session([]);
        $session->set('role_id', 6);
        $session->set('user_id', 43);
        $repository = $this->createMock(PermissionRepository::class);
        $repository->method('getRoleName')->willReturn('Teacher');
        $repository->method('isClassTeacher')->with(43)->willReturn(false);
        $service = new PermissionService($repository, $session, $this->nullCache());
        self::assertFalse($service->can('students.view'));
        self::assertFalse($service->can('students.manage'));
        self::assertFalse($service->can('finance.class_view'));
    }
}
