<?php
declare(strict_types=1);

namespace E2060\Services;

use InvalidArgumentException;
use RuntimeException;

class SslService
{
    public static function normalizeDomain(string $domain): string
    {
        $domain = strtolower(trim($domain));
        if (str_ends_with($domain, '.')) {
            $domain = substr($domain, 0, -1);
        }
        if (
            $domain === ''
            || strlen($domain) > 253
            || !str_contains($domain, '.')
            || str_contains($domain, '://')
            || str_contains($domain, '/')
            || str_contains($domain, ':')
            || filter_var($domain, FILTER_VALIDATE_IP)
            || !filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
        ) {
            throw new InvalidArgumentException('Enter a valid hostname without a scheme, port, or path.');
        }

        return $domain;
    }

    /**
     * Return a local certificate status without making network requests.
     *
     * @return array{status:string,expires_at:?int}
     */
    public function certificateStatus(string $domain): array
    {
        $domain = self::normalizeDomain($domain);
        $path = $this->certificateDirectory() . DIRECTORY_SEPARATOR
            . $domain . DIRECTORY_SEPARATOR . 'fullchain.pem';

        if (!is_file($path)) {
            return ['status' => 'missing', 'expires_at' => null];
        }

        $certificate = @file_get_contents($path);
        $parsed = $certificate === false ? false : @openssl_x509_parse($certificate);
        if (
            $parsed === false
            || !isset($parsed['validTo_time_t'])
            || !openssl_x509_checkhost($certificate, $domain)
        ) {
            return ['status' => 'invalid', 'expires_at' => null];
        }

        $expiresAt = (int)$parsed['validTo_time_t'];
        return [
            'status' => $expiresAt <= time() ? 'expired' : 'valid',
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * Obtain/renew a certificate using the configured Certbot webroot.
     */
    public function provisionCertificate(string $domain): void
    {
        $domain = self::normalizeDomain($domain);
        $webroot = trim($_ENV['SSL_WEBROOT'] ?? '');
        $email = trim($_ENV['CERTBOT_EMAIL'] ?? '');
        $certbot = trim($_ENV['CERTBOT_BIN'] ?? 'certbot');

        if ($webroot === '' || !is_dir($webroot)) {
            throw new RuntimeException('Set SSL_WEBROOT to the existing public webroot before provisioning certificates.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Set CERTBOT_EMAIL to a valid certificate renewal contact address.');
        }

        $command = implode(' ', array_map('escapeshellarg', [
            $certbot,
            'certonly',
            '--webroot',
            '--webroot-path',
            $webroot,
            '--domain',
            $domain,
            '--non-interactive',
            '--agree-tos',
            '--email',
            $email,
            '--keep-until-expiring',
        ])) . ' 2>&1';

        exec($command, $output, $exitCode);
        if ($exitCode !== 0) {
            throw new RuntimeException(
                'Certbot failed to provision ' . $domain . ': ' . implode("\n", $output)
            );
        }

        if ($this->certificateStatus($domain)['status'] !== 'valid') {
            throw new RuntimeException('Certbot completed, but a valid certificate was not found in SSL_CERTIFICATE_DIR.');
        }
    }

    private function certificateDirectory(): string
    {
        return rtrim($_ENV['SSL_CERTIFICATE_DIR'] ?? '/etc/letsencrypt/live', '/\\');
    }
}
