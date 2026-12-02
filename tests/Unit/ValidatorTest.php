<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use PHPUnit\Framework\TestCase;
use E2060\Validators\LoginValidator;

/**
 * Validator Tests
 */
class ValidatorTest extends TestCase
{
    public function testLoginValidatorRequiresLoginIdentifier(): void
    {
        $validator = new LoginValidator(['password' => 'test123']);
        
        $this->assertFalse($validator->validate());
        $this->assertArrayHasKey('identifier', $validator->getErrors());
    }

    public function testLoginValidatorRequiresPassword(): void
    {
        $validator = new LoginValidator(['identifier' => 'STU-001']);
        
        $this->assertFalse($validator->validate());
        $this->assertArrayHasKey('password', $validator->getErrors());
    }

    public function testLoginValidatorAcceptsAdmissionNumber(): void
    {
        $validator = new LoginValidator([
            'identifier' => ' ADM-2026-001 ',
            'password' => 'test123'
        ]);
        
        $this->assertTrue($validator->validate());
        $this->assertSame('ADM-2026-001', $validator->validated()['identifier']);
    }

    public function testLoginValidatorPassesWithValidData(): void
    {
        $validator = new LoginValidator([
            'identifier' => 'test@example.com',
            'password' => 'test123'
        ]);
        
        $this->assertTrue($validator->validate());
        $this->assertEmpty($validator->getErrors());
    }

    public function testLoginValidatorRejectsControlCharactersInIdentifier(): void
    {
        $validator = new LoginValidator([
            'identifier' => "ADM-001\ninvalid",
            'password' => 'test123',
        ]);

        self::assertFalse($validator->validate());
        self::assertArrayHasKey('identifier', $validator->getErrors());
    }
}
