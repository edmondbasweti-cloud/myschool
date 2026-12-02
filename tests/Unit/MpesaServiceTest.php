<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Core\Database;
use E2060\Core\Logger;
use E2060\Core\TenantManager;
use E2060\Services\MpesaService;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class MpesaServiceTest extends TestCase
{
    public function testSharedEnvironmentCredentialsDoNotEnableSchoolFeePayments(): void
    {
        $previousEnvironment = $_ENV;
        $_ENV['MPESA_CONSUMER_KEY'] = 'shared-consumer-key';
        $_ENV['MPESA_CONSUMER_SECRET'] = 'shared-consumer-secret';
        $_ENV['MPESA_SHORTCODE'] = '123456';
        $_ENV['MPESA_PASSKEY'] = 'shared-passkey';
        $_ENV['MPESA_ENV'] = 'production';

        try {
            $database = $this->createMock(Database::class);
            $database->method('currentDatabase')->willReturn('school_db');
            $database->method('queryOne')->willReturn(null);

            $service = new MpesaService(
                $database,
                $this->createMock(Logger::class),
                new TenantManager([])
            );

            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('M-Pesa fee payments are not enabled for this school.');
            $service->stkPush('0712345678', 100, 1, 'STUDENT-1');
        } finally {
            $_ENV = $previousEnvironment;
        }
    }
}
