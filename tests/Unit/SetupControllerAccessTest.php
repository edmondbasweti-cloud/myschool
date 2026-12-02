<?php
declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Controllers\SetupController;
use PHPUnit\Framework\TestCase;

class SetupControllerAccessTest extends TestCase
{
    private array $originalEnv;
    private array $originalServer;

    protected function setUp(): void
    {
        $this->originalEnv = $_ENV;
        $this->originalServer = $_SERVER;
        $_ENV['APP_ENV'] = 'local';
        $_SERVER['HTTP_HOST'] = 'localhost:8000';
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
    }

    protected function tearDown(): void
    {
        $_ENV = $this->originalEnv;
        $_SERVER = $this->originalServer;
    }

    public function testLocalDevelopmentLoopbackCanOpenInstaller(): void
    {
        self::assertTrue(SetupController::isLocalAccessAllowed());
    }

    public function testInstallerIsDeniedForRemoteClients(): void
    {
        $_SERVER['REMOTE_ADDR'] = '192.0.2.10';
        self::assertFalse(SetupController::isLocalAccessAllowed());
    }

    public function testInstallerIsDeniedInProduction(): void
    {
        $_ENV['APP_ENV'] = 'production';
        self::assertFalse(SetupController::isLocalAccessAllowed());
    }
}
