<?php
declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Services\SslService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class SslServiceTest extends TestCase
{
    public function testNormalizesHostnames(): void
    {
        self::assertSame('portal.school.example', SslService::normalizeDomain(' Portal.School.Example '));
    }

    public function testRemovesDnsRootDot(): void
    {
        self::assertSame('portal.school.example', SslService::normalizeDomain('portal.school.example.'));
    }

    public function testRejectsUrlRatherThanHostname(): void
    {
        $this->expectException(InvalidArgumentException::class);
        SslService::normalizeDomain('https://portal.school.example/path');
    }

    public function testRejectsIpAddress(): void
    {
        $this->expectException(InvalidArgumentException::class);
        SslService::normalizeDomain('192.0.2.10');
    }

    public function testRejectsSingleLabelHost(): void
    {
        $this->expectException(InvalidArgumentException::class);
        SslService::normalizeDomain('school');
    }
}
