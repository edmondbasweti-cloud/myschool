<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Core\Config;
use E2060\Core\Logger;
use E2060\Repositories\PasswordResetRepository;
use E2060\Repositories\UserRepository;
use E2060\Services\EmailService;
use E2060\Services\PasswordResetService;
use PHPUnit\Framework\TestCase;

class PasswordResetServiceTest extends TestCase
{
    private UserRepository $users;
    private PasswordResetRepository $resets;
    private EmailService $email;
    private Logger $logger;
    private PasswordResetService $service;

    protected function setUp(): void
    {
        $this->users = $this->createMock(UserRepository::class);
        $this->resets = $this->createMock(PasswordResetRepository::class);
        $this->email = $this->createMock(EmailService::class);
        $this->logger = $this->createMock(Logger::class);
        $this->service = new PasswordResetService(
            $this->users,
            $this->resets,
            $this->email,
            new Config(['app' => ['url' => 'https://school.example']]),
            $this->logger
        );
    }

    public function testUnknownEmailDoesNotIssueOrSendResetToken(): void
    {
        $this->users->expects(self::once())
            ->method('findByEmail')
            ->with('unknown@example.com')
            ->willReturn(null);
        $this->resets->expects(self::never())->method('storeToken');
        $this->email->expects(self::never())->method('send');

        $this->service->requestReset(' unknown@example.com ');
    }

    public function testResetEmailContainsRawTokenWhileOnlyHashIsStored(): void
    {
        $this->users->method('findByEmail')->willReturn([
            'id' => 42,
            'email' => 'maria@example.com',
            'first_name' => 'Maria',
            'is_active' => 1,
        ]);
        $this->resets->method('wasRecentlyRequested')->with(42)->willReturn(false);

        $storedHash = null;
        $this->resets->expects(self::once())
            ->method('storeToken')
            ->with(42, self::callback(static function (string $hash) use (&$storedHash): bool {
                $storedHash = $hash;
                return (bool)preg_match('/^[a-f0-9]{64}$/D', $hash);
            }));

        $emailToken = null;
        $this->email->expects(self::once())
            ->method('send')
            ->with(
                'maria@example.com',
                'Reset your EBAS SOFTWARES password',
                self::callback(static function (string $body) use (&$emailToken): bool {
                    if (!preg_match('/token=([a-f0-9]{64})/', $body, $matches)) {
                        return false;
                    }
                    $emailToken = $matches[1];
                    return str_contains($body, 'https://school.example/reset-password?token=');
                })
            )
            ->willReturn(['success' => true, 'configured' => true, 'message' => 'Email sent successfully.']);

        $this->service->requestReset('maria@example.com');

        self::assertNotNull($storedHash);
        self::assertNotNull($emailToken);
        self::assertSame(hash('sha256', $emailToken), $storedHash);
        self::assertNotSame($emailToken, $storedHash);
    }

    public function testGeneratedLocalStudentAddressCannotReceiveResetEmail(): void
    {
        $this->users->method('findByEmail')->willReturn([
            'id' => 7,
            'email' => 'student-7@students.e2060.local',
            'is_active' => 1,
        ]);
        $this->resets->expects(self::never())->method('storeToken');
        $this->email->expects(self::never())->method('send');

        $this->service->requestReset('student-7@students.e2060.local');
    }

    public function testRecentRequestIsThrottledAndTokensAreOneTimeHashed(): void
    {
        $this->users->method('findByEmail')->willReturn([
            'id' => 12,
            'email' => 'user@example.com',
            'is_active' => 1,
        ]);
        $this->resets->method('wasRecentlyRequested')->with(12)->willReturn(true);
        $this->email->expects(self::never())->method('send');
        $this->resets->expects(self::never())->method('storeToken');

        $this->service->requestReset('user@example.com');

        $token = str_repeat('a', 64);
        $this->resets->expects(self::once())
            ->method('hasValidToken')
            ->with(hash('sha256', $token))
            ->willReturn(true);
        self::assertFalse($this->service->isTokenValid('invalid'));
        self::assertTrue($this->service->isTokenValid($token));

        $this->resets->expects(self::once())
            ->method('consumeToken')
            ->with(
                hash('sha256', $token),
                self::callback(static fn(string $hash): bool => password_verify('Strong8!', $hash))
            )
            ->willReturn(true);
        self::assertTrue($this->service->resetPassword($token, 'Strong8!'));
    }

    public function testResetRejectsShortPasswordsWithoutConsumingToken(): void
    {
        $this->resets->expects(self::never())->method('consumeToken');

        self::assertFalse($this->service->resetPassword(str_repeat('b', 64), 'Short7'));
    }
}
