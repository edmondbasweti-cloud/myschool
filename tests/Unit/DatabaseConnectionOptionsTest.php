<?php
declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Core\DatabaseConnectionOptions;
use PDO;
use PHPUnit\Framework\TestCase;

final class DatabaseConnectionOptionsTest extends TestCase
{
    public function testLocalHostsDoNotEnableTls(): void
    {
        $baseOptions = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];

        self::assertSame($baseOptions, DatabaseConnectionOptions::forHost('localhost', $baseOptions));
        self::assertSame($baseOptions, DatabaseConnectionOptions::forHost('127.0.0.1', $baseOptions));
        self::assertSame($baseOptions, DatabaseConnectionOptions::forHost('::1', $baseOptions));
    }

    public function testRemoteHostsUseTheBundledCaAndVerifyTheServerCertificate(): void
    {
        $options = DatabaseConnectionOptions::forHost('gateway01.ap-northeast-1.prod.aws.tidbcloud.com');
        $caPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'certs' . DIRECTORY_SEPARATOR . 'isrgrootx1.pem';

        self::assertSame($caPath, $options[PDO::MYSQL_ATTR_SSL_CA]);
        self::assertTrue($options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT]);
        self::assertFileExists($options[PDO::MYSQL_ATTR_SSL_CA]);
    }
}
