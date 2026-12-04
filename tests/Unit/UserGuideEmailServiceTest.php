<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Services\EmailService;
use E2060\Services\UserGuideEmailService;
use PHPUnit\Framework\TestCase;

final class UserGuideEmailServiceTest extends TestCase
{
    public function testTeacherGetsTeacherGuideAndBrandedFooter(): void
    {
        $message = (new UserGuideEmailService(new EmailService()))
            ->compose('Ava', 'Teacher', 'Greenfield Academy');

        self::assertSame(2, $message['guide_count']);
        self::assertStringContainsString('Teacher guide', $message['body']);
        self::assertStringNotContainsString('Accounts and bursar guide', $message['body']);
        self::assertStringContainsString('EBAS SOFTWARES', $message['body']);
        self::assertStringContainsString('CBC/CBE academics, finance, staff management', $message['body']);
    }

    public function testSuperadminAndHeadteacherReceiveAllRoleGuides(): void
    {
        $service = new UserGuideEmailService(new EmailService());

        foreach (['Superadmin', 'Headteacher'] as $role) {
            $message = $service->compose('Sam', $role, 'Greenfield Academy');

            self::assertSame(8, $message['guide_count']);
            self::assertStringContainsString('Teacher guide', $message['body']);
            self::assertStringContainsString('Parent guide', $message['body']);
            self::assertStringContainsString('Student guide', $message['body']);
        }
    }

    public function testEmailUsesTenantLinksAndEscapesUserSuppliedContent(): void
    {
        $oldAppUrl = $_ENV['APP_URL'] ?? null;
        $oldBaseDomain = $_ENV['SAAS_BASE_DOMAIN'] ?? null;
        $_ENV['APP_URL'] = 'https://platform.example/myschool';
        $_ENV['SAAS_BASE_DOMAIN'] = 'example.test';

        try {
            $message = (new UserGuideEmailService(new EmailService()))
                ->compose('Ava <script>', 'Teacher', '<b>Greenfield</b>', 'greenfield');
        } finally {
            if ($oldAppUrl === null) {
                unset($_ENV['APP_URL']);
            } else {
                $_ENV['APP_URL'] = $oldAppUrl;
            }
            if ($oldBaseDomain === null) {
                unset($_ENV['SAAS_BASE_DOMAIN']);
            } else {
                $_ENV['SAAS_BASE_DOMAIN'] = $oldBaseDomain;
            }
        }

        self::assertStringContainsString('https://greenfield.example.test/myschool/login', $message['body']);
        self::assertStringContainsString('https://greenfield.example.test/myschool/assets/images/ebas-softwares-logo.jpg', $message['body']);
        self::assertStringContainsString('Ava &lt;script&gt;', $message['body']);
        self::assertStringContainsString('&lt;b&gt;Greenfield&lt;/b&gt;', $message['body']);
        self::assertStringNotContainsString('<script>', $message['body']);
    }

    public function testSendDelegatesBrandedMessageToEmailService(): void
    {
        $email = $this->createMock(EmailService::class);
        $email->expects(self::once())
            ->method('send')
            ->with(
                'teacher@example.test',
                'Your Teacher guide for Greenfield Academy - EBAS SOFTWARES',
                self::callback(static fn(string $body): bool => str_contains($body, 'Teacher guide') && str_contains($body, 'EBAS SOFTWARES'))
            )
            ->willReturn(['success' => true, 'configured' => true, 'message' => 'Email sent successfully.']);

        $result = (new UserGuideEmailService($email))
            ->send('teacher@example.test', 'Ava', 'Teacher', 'Greenfield Academy');

        self::assertTrue($result['success']);
    }

    public function testMissingRecipientIsReportedWithoutCallingEmailService(): void
    {
        $email = $this->createMock(EmailService::class);
        $email->expects(self::never())->method('send');

        $result = (new UserGuideEmailService($email))
            ->send('', 'Ava', 'Teacher', 'Greenfield Academy');

        self::assertFalse($result['success']);
        self::assertSame('No valid recipient email address is available.', $result['message']);
    }

    public function testUnconfiguredSmtpFailureIsReturnedExplicitly(): void
    {
        $email = $this->createMock(EmailService::class);
        $email->expects(self::once())
            ->method('send')
            ->willReturn(['success' => false, 'configured' => false, 'message' => 'SMTP email is not enabled.']);

        $result = (new UserGuideEmailService($email))
            ->send('teacher@example.test', 'Ava', 'Teacher', 'Greenfield Academy');

        self::assertFalse($result['success']);
        self::assertSame('SMTP is not configured.', $result['message']);
    }
}
