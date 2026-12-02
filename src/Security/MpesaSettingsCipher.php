<?php

declare(strict_types=1);

namespace E2060\Security;

use RuntimeException;

final class MpesaSettingsCipher
{
    public function __construct(private string $tenantContext = '')
    {
    }

    public function isAvailable(): bool
    {
        try {
            $this->key();
            return true;
        } catch (RuntimeException) {
            return false;
        }
    }

    public function encrypt(string $plaintext): string
    {
        if ($plaintext === '') {
            throw new RuntimeException('An empty M-Pesa credential cannot be encrypted.');
        }

        $nonce = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt(
            $plaintext,
            'aes-256-gcm',
            $this->key(),
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            $this->additionalData(),
            16
        );
        if ($ciphertext === false || strlen($tag) !== 16) {
            throw new RuntimeException('Unable to encrypt the M-Pesa credential.');
        }

        return 'v1:' . base64_encode($nonce . $tag . $ciphertext);
    }

    public function decrypt(string $encoded): string
    {
        if (!str_starts_with($encoded, 'v1:')) {
            throw new RuntimeException('The saved M-Pesa credential has an unsupported format.');
        }

        $payload = base64_decode(substr($encoded, 3), true);
        if ($payload === false || strlen($payload) < 29) {
            throw new RuntimeException('The saved M-Pesa credential is invalid.');
        }

        $nonce = substr($payload, 0, 12);
        $tag = substr($payload, 12, 16);
        $ciphertext = substr($payload, 28);
        $plaintext = openssl_decrypt(
            $ciphertext,
            'aes-256-gcm',
            $this->key(),
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            $this->additionalData()
        );
        if ($plaintext === false) {
            throw new RuntimeException('Unable to decrypt the saved M-Pesa credential. Check the encryption key.');
        }

        return $plaintext;
    }

    public function signTenantSlug(string $slug): string
    {
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug)) {
            throw new RuntimeException('Unable to sign an invalid tenant slug.');
        }

        return hash_hmac('sha256', 'mpesa-callback-tenant:v1:' . $slug, $this->key());
    }

    public function verifyTenantSlug(string $slug, string $signature): bool
    {
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug)
            || !preg_match('/^[a-f0-9]{64}$/iD', $signature)) {
            return false;
        }

        try {
            return hash_equals($this->signTenantSlug($slug), strtolower($signature));
        } catch (RuntimeException) {
            return false;
        }
    }

    private function key(): string
    {
        $encodedKey = trim((string)($_ENV['MPESA_SETTINGS_ENCRYPTION_KEY'] ?? ''));
        if (!preg_match('/^[a-f0-9]{64}$/iD', $encodedKey)) {
            throw new RuntimeException(
                'Configure MPESA_SETTINGS_ENCRYPTION_KEY as a randomly generated 64-character hexadecimal key.'
            );
        }

        $key = hex2bin($encodedKey);
        if ($key === false || strlen($key) !== 32) {
            throw new RuntimeException('The M-Pesa settings encryption key is invalid.');
        }

        return $key;
    }

    private function additionalData(): string
    {
        return 'ebas-school-mpesa-settings:v1:' . $this->tenantContext;
    }
}
