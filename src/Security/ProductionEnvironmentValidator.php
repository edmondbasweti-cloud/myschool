<?php

declare(strict_types=1);

namespace E2060\Security;

use RuntimeException;

final class ProductionEnvironmentValidator
{
    public static function validate(array $environment): void
    {
        if (strtolower(trim((string)($environment['APP_ENV'] ?? ''))) !== 'production') {
            return;
        }

        $errors = [];
        if (filter_var($environment['APP_DEBUG'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) !== false) {
            $errors[] = 'APP_DEBUG must be false';
        }

        $appUrl = (string)($environment['APP_URL'] ?? '');
        if (filter_var($appUrl, FILTER_VALIDATE_URL) === false
            || strtolower((string)parse_url($appUrl, PHP_URL_SCHEME)) !== 'https') {
            $errors[] = 'APP_URL must be a valid HTTPS URL';
        }

        if (filter_var($environment['SESSION_SECURE'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) !== true) {
            $errors[] = 'SESSION_SECURE must be true';
        }
        if (filter_var($environment['SESSION_HTTPONLY'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) !== true) {
            $errors[] = 'SESSION_HTTPONLY must be true';
        }
        if (!in_array(strtolower((string)($environment['SESSION_SAMESITE'] ?? '')), ['lax', 'strict'], true)) {
            $errors[] = 'SESSION_SAMESITE must be Lax or Strict';
        }

        $appKey = trim((string)($environment['APP_KEY'] ?? ''));
        if (strlen($appKey) < 32
            || preg_match('/^(.)\1+$/', $appKey)
            || preg_match('/change[-_ ]?me|generate|example|placeholder|your[-_ ]/i', $appKey)) {
            $errors[] = 'APP_KEY must contain at least 32 non-repeating characters';
        }

        self::validateDatabaseCredentials(
            'DB_USERNAME',
            (string)($environment['DB_USERNAME'] ?? ''),
            (string)($environment['DB_PASSWORD'] ?? ''),
            $errors
        );
        self::validateDatabaseCredentials(
            'REGISTRY_DB_USERNAME',
            (string)($environment['REGISTRY_DB_USERNAME'] ?? $environment['DB_USERNAME'] ?? ''),
            (string)($environment['REGISTRY_DB_PASSWORD'] ?? $environment['DB_PASSWORD'] ?? ''),
            $errors
        );

        if ($errors !== []) {
            throw new RuntimeException('Unsafe production configuration: ' . implode('; ', $errors) . '.');
        }
    }

    private static function validateDatabaseCredentials(string $setting, string $username, string $password, array &$errors): void
    {
        if (trim($username) === ''
            || strtolower(trim($username)) === 'root'
            || self::isPlaceholder($username)) {
            $errors[] = "{$setting} must use a dedicated non-root database account";
        }
        if (trim($password) === '' || self::isPlaceholder($password)) {
            $errors[] = str_replace('USERNAME', 'PASSWORD', $setting) . ' must be nonblank and not a placeholder';
        }
    }

    private static function isPlaceholder(string $value): bool
    {
        return preg_match('/^(your[-_ ]|change[-_ ]?me|example|placeholder|password|secret|generate)/i', trim($value)) === 1;
    }
}
