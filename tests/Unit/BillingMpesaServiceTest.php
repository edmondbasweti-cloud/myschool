<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Services\BillingMpesaService;
use E2060\Services\BillingService;
use PHPUnit\Framework\TestCase;

final class BillingMpesaServiceTest extends TestCase
{
    public function testConstructionDoesNotConnectToTheDatabase(): void
    {
        $originalEnvironment = $_ENV;
        $_ENV = array_replace($_ENV, [
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => 1,
            'DB_DATABASE' => 'e2060_school',
            'DB_USERNAME' => 'test',
            'DB_PASSWORD' => '',
        ]);

        try {
            $service = new BillingMpesaService(new BillingService());

            self::assertInstanceOf(BillingMpesaService::class, $service);
        } finally {
            $_ENV = $originalEnvironment;
        }
    }
}
