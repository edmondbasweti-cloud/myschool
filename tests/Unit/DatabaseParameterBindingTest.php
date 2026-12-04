<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Core\Database;
use PDO;
use PHPUnit\Framework\TestCase;

final class DatabaseParameterBindingTest extends TestCase
{
    public function testIntegerPaginationParametersAreBoundAsIntegers(): void
    {
        $database = new Database([]);
        $database->useSharedConnection(new PDO('sqlite::memory:'));

        $rows = $database->query(
            'SELECT typeof(?) AS parameter_type LIMIT ? OFFSET ?',
            [42, 1, 0]
        );

        self::assertSame('integer', $rows[0]['parameter_type']);
    }

    public function testNamedBooleanNullAndStringParametersKeepTheirTypes(): void
    {
        $database = new Database([]);
        $database->useSharedConnection(new PDO('sqlite::memory:'));

        $row = $database->queryOne(
            'SELECT typeof(:boolean_value) AS boolean_type,
                    typeof(:null_value) AS null_type,
                    typeof(:string_value) AS string_type',
            ['boolean_value' => true, 'null_value' => null, 'string_value' => 'text']
        );

        self::assertSame('integer', $row['boolean_type']);
        self::assertSame('null', $row['null_type']);
        self::assertSame('text', $row['string_type']);
    }
}
