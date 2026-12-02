<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Security\MpesaSettingsCipher;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class MpesaSettingsCipherTest extends TestCase
{
    private ?string $previousKey = null;
    private bool $keyWasSet = false;

    protected function setUp(): void
    {
        $this->keyWasSet = array_key_exists('MPESA_SETTINGS_ENCRYPTION_KEY', $_ENV);
        $this->previousKey = $this->keyWasSet ? (string)$_ENV['MPESA_SETTINGS_ENCRYPTION_KEY'] : null;
        $_ENV['MPESA_SETTINGS_ENCRYPTION_KEY'] = bin2hex(random_bytes(32));
    }

    protected function tearDown(): void
    {
        if ($this->keyWasSet) {
            $_ENV['MPESA_SETTINGS_ENCRYPTION_KEY'] = $this->previousKey;
        } else {
            unset($_ENV['MPESA_SETTINGS_ENCRYPTION_KEY']);
        }
    }

    public function testEncryptsAndDecryptsCredentialsForTheSameTenant(): void
    {
        $cipher = new MpesaSettingsCipher('school_db_one');
        $encrypted = $cipher->encrypt('daraja-secret-value');

        self::assertStringStartsWith('v1:', $encrypted);
        self::assertNotSame('daraja-secret-value', $encrypted);
        self::assertSame('daraja-secret-value', $cipher->decrypt($encrypted));
    }

    public function testCredentialCiphertextCannotBeMovedBetweenSchoolDatabases(): void
    {
        $encrypted = (new MpesaSettingsCipher('school_db_one'))->encrypt('daraja-secret-value');

        $this->expectException(RuntimeException::class);
        (new MpesaSettingsCipher('school_db_two'))->decrypt($encrypted);
    }

    public function testCallbackTenantSignatureIsBoundToTheSlug(): void
    {
        $cipher = new MpesaSettingsCipher();
        $signature = $cipher->signTenantSlug('greenfield-school');

        self::assertTrue($cipher->verifyTenantSlug('greenfield-school', $signature));
        self::assertFalse($cipher->verifyTenantSlug('another-school', $signature));
        self::assertFalse($cipher->verifyTenantSlug('invalid/slug', $signature));
    }
}
