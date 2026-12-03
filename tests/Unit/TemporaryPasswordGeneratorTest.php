<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Security\TemporaryPasswordGenerator;
use PHPUnit\Framework\TestCase;

class TemporaryPasswordGeneratorTest extends TestCase
{
    public function testGeneratesAOneTimePasswordMeetingTheAccountLengthRequirement(): void
    {
        $password = TemporaryPasswordGenerator::generate();

        self::assertSame(18, strlen($password));
        self::assertMatchesRegularExpression('/^[ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%&*]{18}$/', $password);
    }

    public function testGeneratesReadableRegistrationAdminPasswordWithUniqueSuffix(): void
    {
        $password = TemporaryPasswordGenerator::generateRegistrationAdmin();

        self::assertMatchesRegularExpression('/^2027EBAS![ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{8}$/', $password);
    }
}
