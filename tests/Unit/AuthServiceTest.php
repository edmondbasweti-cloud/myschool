<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use PHPUnit\Framework\TestCase;
use E2060\Services\AuthService;
use E2060\Repositories\UserRepository;
use E2060\Repositories\AuditLogRepository;
use E2060\Core\Session;
use E2060\Core\Logger;

/**
 * Authentication Service Tests
 */
class AuthServiceTest extends TestCase
{
    private AuthService $authService;
    private $userRepository;
    private $auditRepository;
    private $session;
    private $logger;

    protected function setUp(): void
    {
        // Create mocks
        $this->userRepository = $this->createMock(UserRepository::class);
        $this->auditRepository = $this->createMock(AuditLogRepository::class);
        $this->session = $this->createMock(Session::class);
        $this->logger = $this->createMock(Logger::class);

        // Create service instance
        $this->authService = new AuthService(
            $this->userRepository,
            $this->auditRepository,
            $this->session,
            $this->logger
        );
    }

    public function testLoginWithInvalidUser(): void
    {
        $this->userRepository
            ->method('findByEmail')
            ->willReturn(null);

        $result = $this->authService->login('test@example.com', 'password', '127.0.0.1');

        $this->assertFalse($result['success']);
        $this->assertEquals('Invalid credentials', $result['message']);
    }

    public function testLoginWithInactiveUser(): void
    {
        $this->userRepository
            ->method('findByEmail')
            ->willReturn([
                'id' => 1,
                'email' => 'test@example.com',
                'is_active' => false,
                'password_hash' => password_hash('password', PASSWORD_ARGON2ID)
            ]);

        $result = $this->authService->login('test@example.com', 'password', '127.0.0.1');

        $this->assertFalse($result['success']);
        $this->assertEquals('Account is inactive', $result['message']);
    }

    public function testStudentTemporaryPasswordRequiresChangeAtLogin(): void
    {
        $sessionValues = [];
        $studentUser = [
            'id' => 7,
            'email' => 'student-7@students.e2060.local',
            'first_name' => 'Amina',
            'last_name' => 'Student',
            'role_id' => 4,
            'role_name' => 'Student',
            'is_active' => true,
            'must_change_password' => true,
            'password_hash' => password_hash('unique-temporary-password', PASSWORD_ARGON2ID),
        ];
        $this->userRepository->expects($this->once())
            ->method('findByEmail')
            ->with('ADM-007')
            ->willReturn(null);
        $this->userRepository->expects($this->once())
            ->method('findByAdmissionNumber')
            ->with('ADM-007')
            ->willReturn($studentUser);
        $this->userRepository->expects($this->once())
            ->method('updateLastLogin')
            ->with(7, '127.0.0.1');
        $this->session->expects($this->once())->method('clear');
        $this->session->expects($this->once())->method('regenerate');
        $this->session->expects($this->exactly(7))
            ->method('set')
            ->willReturnCallback(static function (string $key, mixed $value) use (&$sessionValues): void {
                $sessionValues[$key] = $value;
            });
        $this->auditRepository->expects($this->once())->method('log');
        $this->logger->expects($this->once())->method('info');

        $result = $this->authService->login('ADM-007', 'unique-temporary-password', '127.0.0.1');

        self::assertTrue($result['success']);
        self::assertSame('Student', $result['user']['role_name']);
        self::assertTrue($result['user']['must_change_password']);
        self::assertTrue($result['user']['is_first_login']);
        self::assertTrue($sessionValues['_retired_student_password_checked']);
    }

    public function testPreviouslyLoggedInUserIsNotMarkedAsFirstLogin(): void
    {
        $this->userRepository->method('findByEmail')->willReturn([
            'id' => 15,
            'email' => 'teacher@example.test',
            'first_name' => 'Amina',
            'last_name' => 'Teacher',
            'role_id' => 3,
            'role_name' => 'Teacher',
            'is_active' => true,
            'last_login_at' => '2026-11-30 09:00:00',
            'password_hash' => password_hash('correct-password', PASSWORD_ARGON2ID),
        ]);

        $result = $this->authService->login('teacher@example.test', 'correct-password', '127.0.0.1');

        self::assertTrue($result['success']);
        self::assertFalse($result['user']['is_first_login']);
    }

    public function testStudentCannotLoginWithRetiredSharedPassword(): void
    {
        $studentUser = [
            'id' => 7,
            'email' => 'student-7@students.e2060.local',
            'role_name' => 'Student',
            'is_active' => true,
            'password_hash' => password_hash('12345678', PASSWORD_ARGON2ID),
        ];
        $this->userRepository->method('findByEmail')->willReturn(null);
        $this->userRepository->method('findByAdmissionNumber')->willReturn($studentUser);
        $this->auditRepository->expects($this->once())->method('logAnonymous');
        $this->logger->expects($this->once())->method('warning');
        $this->userRepository->expects($this->never())->method('updateLastLogin');
        $this->session->expects($this->never())->method('set');

        $result = $this->authService->login('ADM-007', '12345678', '127.0.0.1');

        self::assertFalse($result['success']);
        self::assertSame('Invalid credentials', $result['message']);
    }

    public function testTemporarySchoolAdminMustChangePasswordAtLogin(): void
    {
        $admin = [
            'id' => 12,
            'email' => 'admin@school.example',
            'first_name' => 'School',
            'last_name' => 'Admin',
            'role_id' => 1,
            'role_name' => 'Superadmin',
            'is_active' => true,
            'must_change_password' => true,
            'password_hash' => password_hash('unique-temporary-password', PASSWORD_ARGON2ID),
        ];
        $sessionValues = [];

        $this->userRepository->expects($this->once())
            ->method('findByEmail')
            ->with('admin@school.example')
            ->willReturn($admin);
        $this->userRepository->expects($this->once())->method('updateLastLogin');
        $this->session->expects($this->once())->method('clear');
        $this->session->expects($this->once())->method('regenerate');
        $this->session->expects($this->exactly(6))
            ->method('set')
            ->willReturnCallback(static function (string $key, mixed $value) use (&$sessionValues): void {
                $sessionValues[$key] = $value;
            });
        $this->auditRepository->expects($this->once())->method('log');
        $this->logger->expects($this->once())->method('info');

        $result = $this->authService->login('admin@school.example', 'unique-temporary-password', '127.0.0.1');

        self::assertTrue($result['success']);
        self::assertTrue($result['user']['must_change_password']);
        self::assertTrue($sessionValues['must_change_password']);
    }

    public function testIsAuthenticatedReturnsTrueWhenLoggedIn(): void
    {
        $this->session
            ->method('has')
            ->with('user_id')
            ->willReturn(true);

        $this->assertTrue($this->authService->isAuthenticated());
    }

    public function testIsAuthenticatedReturnsFalseWhenNotLoggedIn(): void
    {
        $this->session
            ->method('has')
            ->with('user_id')
            ->willReturn(false);

        $this->assertFalse($this->authService->isAuthenticated());
    }
}
