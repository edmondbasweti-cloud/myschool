<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Core\Database;
use PDO;
use PHPUnit\Framework\TestCase;

final class DatabaseSharedConnectionTest extends TestCase
{
    public function testDatabaseUsesTheExistingSharedConnection(): void
    {
        $connection = new PDO('sqlite::memory:');
        $database = new Database([]);

        $database->useSharedConnection($connection);

        self::assertSame($connection, $database->getConnection());
    }
}
