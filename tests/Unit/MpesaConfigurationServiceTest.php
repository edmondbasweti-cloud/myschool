<?php

declare(strict_types=1);

namespace E2060\Tests\Unit;

use E2060\Core\Database;
use E2060\Security\MpesaSettingsCipher;
use E2060\Services\MpesaConfigurationService;
use PHPUnit\Framework\TestCase;

final class MpesaConfigurationServiceTest extends TestCase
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

    public function testPublicSettingsNeverExposeStoredCredentials(): void
    {
        $cipher = new MpesaSettingsCipher('school_db');
        $row = [
            'business_shortcode' => '123456',
            'environment' => 'production',
            'enabled' => 1,
            'consumer_key_ciphertext' => $cipher->encrypt('consumer-key'),
            'consumer_secret_ciphertext' => $cipher->encrypt('consumer-secret'),
            'passkey_ciphertext' => $cipher->encrypt('passkey'),
            'updated_at' => '2026-03-01 10:00:00',
        ];
        $database = $this->createMock(Database::class);
        $database->method('currentDatabase')->willReturn('school_db');
        $database->method('queryOne')->willReturn($row);

        $settings = (new MpesaConfigurationService($database))->publicSettings();

        self::assertTrue($settings['configured']);
        self::assertTrue($settings['enabled']);
        self::assertSame('123456', $settings['business_shortcode']);
        self::assertArrayNotHasKey('consumer_key', $settings);
        self::assertArrayNotHasKey('consumer_secret', $settings);
        self::assertArrayNotHasKey('passkey', $settings);
        self::assertArrayNotHasKey('consumer_key_ciphertext', $settings);
    }
}
