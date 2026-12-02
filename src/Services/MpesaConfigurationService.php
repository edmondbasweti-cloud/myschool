<?php

declare(strict_types=1);

namespace E2060\Services;

use E2060\Core\Database;
use E2060\Security\MpesaSettingsCipher;
use InvalidArgumentException;
use Throwable;

final class MpesaConfigurationService
{
    private MpesaSettingsCipher $cipher;

    public function __construct(private Database $db)
    {
        $this->cipher = new MpesaSettingsCipher($db->currentDatabase());
    }

    public function publicSettings(): array
    {
        $row = $this->findSettings();
        $configured = $this->hasCredentials($row);

        return [
            'configured' => $configured,
            'enabled' => $configured && (bool)$row['enabled'],
            'environment' => in_array($row['environment'] ?? '', ['sandbox', 'production'], true)
                ? (string)$row['environment']
                : 'sandbox',
            'business_shortcode' => (string)($row['business_shortcode'] ?? ''),
            'updated_at' => $row['updated_at'] ?? null,
            'encryption_available' => $this->cipher->isAvailable(),
        ];
    }

    public function credentials(): ?array
    {
        $row = $this->findSettings();
        if (!$row || !(bool)$row['enabled']) {
            return null;
        }
        if (!$this->hasCredentials($row)) {
            throw new \RuntimeException('The school M-Pesa settings are incomplete. Contact the school administrator.');
        }

        return [
            'consumer_key' => $this->cipher->decrypt((string)$row['consumer_key_ciphertext']),
            'consumer_secret' => $this->cipher->decrypt((string)$row['consumer_secret_ciphertext']),
            'passkey' => $this->cipher->decrypt((string)$row['passkey_ciphertext']),
            'business_shortcode' => (string)$row['business_shortcode'],
            'environment' => (string)$row['environment'],
        ];
    }

    public function callbackEnvironment(): string
    {
        $row = $this->findSettings();
        return $row && (bool)$row['enabled']
            && in_array($row['environment'] ?? '', ['sandbox', 'production'], true)
            ? (string)$row['environment']
            : 'production';
    }

    public function signCallbackTenant(string $slug): string
    {
        return $this->cipher->signTenantSlug($slug);
    }

    public function save(
        array $input,
        int $userId,
        string $ipAddress,
        string $userAgent
    ): void {
        if ($userId < 1) {
            throw new InvalidArgumentException('A signed-in school administrator is required.');
        }

        $shortcode = $this->inputString($input, 'business_shortcode');
        $environment = $this->inputString($input, 'environment');
        $enabledValue = $input['enabled'] ?? '';
        if (!is_string($enabledValue)) {
            throw new InvalidArgumentException('Choose a valid M-Pesa enabled setting.');
        }
        if (!in_array($enabledValue, ['', '1'], true)) {
            throw new InvalidArgumentException('Choose a valid M-Pesa enabled setting.');
        }
        $enabled = $enabledValue === '1';
        $consumerKey = $this->inputString($input, 'consumer_key');
        $consumerSecret = $this->inputString($input, 'consumer_secret');
        $passkey = $this->inputString($input, 'passkey');

        if ($shortcode !== '' && !preg_match('/^\d{5,10}$/D', $shortcode)) {
            throw new InvalidArgumentException('Enter a valid M-Pesa business shortcode containing 5 to 10 digits.');
        }
        if (!in_array($environment, ['sandbox', 'production'], true)) {
            throw new InvalidArgumentException('Choose either Sandbox or Production environment.');
        }
        foreach ([
            'Consumer Key' => [$consumerKey, 512],
            'Consumer Secret' => [$consumerSecret, 512],
            'Passkey' => [$passkey, 512],
        ] as $label => [$value, $maximumLength]) {
            if (mb_strlen($value) > $maximumLength || preg_match('/[\x00-\x1F\x7F]/', $value)) {
                throw new InvalidArgumentException($label . ' contains invalid characters or exceeds its maximum length.');
            }
        }
        if (mb_strlen($shortcode) > 20 || mb_strlen($userAgent) > 255) {
            throw new InvalidArgumentException('The M-Pesa settings contain an invalid field value.');
        }

        $existing = $this->findSettings();
        if ($shortcode === '') {
            $shortcode = (string)($existing['business_shortcode'] ?? '');
        }
        $encryptedKey = $consumerKey !== ''
            ? $this->cipher->encrypt($consumerKey)
            : (string)($existing['consumer_key_ciphertext'] ?? '');
        $encryptedSecret = $consumerSecret !== ''
            ? $this->cipher->encrypt($consumerSecret)
            : (string)($existing['consumer_secret_ciphertext'] ?? '');
        $encryptedPasskey = $passkey !== ''
            ? $this->cipher->encrypt($passkey)
            : (string)($existing['passkey_ciphertext'] ?? '');

        $hasCredentials = $shortcode !== ''
            && $encryptedKey !== ''
            && $encryptedSecret !== ''
            && $encryptedPasskey !== '';
        if ($enabled && !$hasCredentials) {
            throw new InvalidArgumentException('Enter all M-Pesa credentials before enabling fee payments.');
        }
        if ($enabled && !$this->cipher->isAvailable()) {
            throw new InvalidArgumentException(
                'School M-Pesa payments cannot be enabled until the server encryption key is configured.'
            );
        }

        $pdo = $this->db->getConnection();
        $pdo->beginTransaction();
        try {
            $this->db->execute(
                "INSERT INTO school_mpesa_settings
                    (id, business_shortcode, environment, enabled, consumer_key_ciphertext,
                     consumer_secret_ciphertext, passkey_ciphertext, updated_by)
                 VALUES (1, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    business_shortcode=VALUES(business_shortcode),
                    environment=VALUES(environment),
                    enabled=VALUES(enabled),
                    consumer_key_ciphertext=VALUES(consumer_key_ciphertext),
                    consumer_secret_ciphertext=VALUES(consumer_secret_ciphertext),
                    passkey_ciphertext=VALUES(passkey_ciphertext),
                    updated_by=VALUES(updated_by),
                    updated_at=CURRENT_TIMESTAMP",
                [
                    $shortcode,
                    $environment,
                    $enabled ? 1 : 0,
                    $encryptedKey,
                    $encryptedSecret,
                    $encryptedPasskey,
                    $userId,
                ]
            );
            $this->db->execute(
                'INSERT INTO audit_logs (user_id, action, description, ip_address, user_agent)
                 VALUES (?, ?, ?, ?, ?)',
                [
                    $userId,
                    'settings.mpesa_updated',
                    'Updated school M-Pesa fee payment settings.',
                    $ipAddress !== '' ? $ipAddress : null,
                    $userAgent,
                ]
            );
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    private function findSettings(): ?array
    {
        return $this->db->queryOne(
            'SELECT business_shortcode, environment, enabled, consumer_key_ciphertext,
                    consumer_secret_ciphertext, passkey_ciphertext, updated_at
             FROM school_mpesa_settings WHERE id=1'
        );
    }

    private function hasCredentials(?array $row): bool
    {
        return $row !== null
            && trim((string)($row['business_shortcode'] ?? '')) !== ''
            && trim((string)($row['consumer_key_ciphertext'] ?? '')) !== ''
            && trim((string)($row['consumer_secret_ciphertext'] ?? '')) !== ''
            && trim((string)($row['passkey_ciphertext'] ?? '')) !== '';
    }

    private function inputString(array $input, string $key): string
    {
        $value = $input[$key] ?? '';
        if (!is_string($value)) {
            throw new InvalidArgumentException('The M-Pesa settings contain an invalid field value.');
        }

        return trim($value);
    }
}
