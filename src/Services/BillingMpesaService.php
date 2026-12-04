<?php

declare(strict_types=1);

namespace E2060\Services;

use E2060\Core\DatabaseConnectionOptions;
use PDO;
use RuntimeException;

/**
 * BillingMpesaService
 *
 * Handles Safaricom M-Pesa STK Push for platform subscription payments.
 * Stores platform billing settings in the shared database.
 * Credentials are stored AES-256-GCM encrypted in billing_mpesa_settings.
 */
final class BillingMpesaService
{
    private ?PDO $pdo = null;

    public function __construct(private BillingService $billing)
    {}

    // ----------------------------------------------------------------
    // Settings
    // ----------------------------------------------------------------

    public function getPublicSettings(): array
    {
        $row = $this->findSettings();
        return [
            'enabled'     => $row !== null && (bool)$row['enabled'],
            'shortcode'   => (string)($row['shortcode'] ?? ''),
            'environment' => (string)($row['environment'] ?? 'sandbox'),
            'configured'  => $this->hasCredentials($row),
        ];
    }

    public function saveSettings(array $input): void
    {
        $shortcode   = $this->str($input, 'shortcode');
        $environment = $this->str($input, 'environment');
        $enabled     = ($input['enabled'] ?? '') === '1';
        $consumerKey = $this->str($input, 'consumer_key');
        $secret      = $this->str($input, 'consumer_secret');
        $passkey     = $this->str($input, 'passkey');

        if ($shortcode !== '' && !preg_match('/^\d{5,10}$/D', $shortcode)) {
            throw new \InvalidArgumentException('Enter a valid M-Pesa shortcode (5–10 digits).');
        }
        if (!in_array($environment, ['sandbox', 'production'], true)) {
            throw new \InvalidArgumentException('Choose Sandbox or Production.');
        }

        $existing = $this->findSettings();
        $encKey    = $consumerKey !== '' ? $this->encrypt($consumerKey) : (string)($existing['consumer_key'] ?? '');
        $encSecret = $secret      !== '' ? $this->encrypt($secret)      : (string)($existing['consumer_secret'] ?? '');
        $encPass   = $passkey     !== '' ? $this->encrypt($passkey)      : (string)($existing['passkey'] ?? '');
        $sc        = $shortcode   !== '' ? $shortcode                    : (string)($existing['shortcode'] ?? '');

        if ($enabled && ($sc === '' || $encKey === '' || $encSecret === '' || $encPass === '')) {
            throw new \InvalidArgumentException('Enter all M-Pesa credentials before enabling.');
        }

        $callbackSecret = $existing['callback_secret'] ?? '';
        if ($callbackSecret === '') {
            $callbackSecret = bin2hex(random_bytes(24));
        }

        $this->connection()->prepare(
            "INSERT INTO billing_mpesa_settings
                (id, consumer_key, consumer_secret, passkey, shortcode, environment, enabled, callback_secret)
             VALUES (1, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                consumer_key=VALUES(consumer_key), consumer_secret=VALUES(consumer_secret),
                passkey=VALUES(passkey), shortcode=VALUES(shortcode),
                environment=VALUES(environment), enabled=VALUES(enabled)"
        )->execute([$encKey, $encSecret, $encPass, $sc, $environment, $enabled ? 1 : 0, $callbackSecret]);
    }

    // ----------------------------------------------------------------
    // STK Push
    // ----------------------------------------------------------------

    /**
     * Initiate STK Push for a subscription payment.
     * Returns the CheckoutRequestID for polling.
     */
    public function stkPush(int $tenantId, string $phone, float $amount, ?int $invoiceId = null): string
    {
        $settings = $this->loadCredentials();
        $phone    = $this->normalizePhone($phone);
        $amountKes = (int)ceil($amount); // M-Pesa requires whole KES
        if ($amountKes < 1) {
            throw new RuntimeException('Minimum M-Pesa payment is KES 1.');
        }

        $timestamp = date('YmdHis');
        $password  = base64_encode($settings['shortcode'] . $settings['passkey'] . $timestamp);
        $appUrl    = rtrim((string)($_ENV['APP_URL'] ?? ''), '/');
        $callbackUrl = $appUrl . '/super-admin/billing/mpesa/callback?sig=' . rawurlencode($settings['callback_secret']);

        $payload = [
            'BusinessShortCode' => $settings['shortcode'],
            'Password'          => $password,
            'Timestamp'         => $timestamp,
            'TransactionType'   => 'CustomerPayBillOnline',
            'Amount'            => $amountKes,
            'PartyA'            => $phone,
            'PartyB'            => $settings['shortcode'],
            'PhoneNumber'       => $phone,
            'CallBackURL'       => $callbackUrl,
            'AccountReference'  => 'EBAS-SUB',
            'TransactionDesc'   => 'Platform Subscription',
        ];

        $token    = $this->accessToken($settings);
        $response = $this->curlPost(
            $settings['base_url'] . '/mpesa/stkpush/v1/processrequest',
            $payload,
            ['Authorization: Bearer ' . $token, 'Content-Type: application/json'],
            $settings['sandbox']
        );
        $data = json_decode($response, true) ?? [];

        if (($data['ResponseCode'] ?? '') !== '0') {
            $msg = $data['errorMessage'] ?? ($data['ResponseDescription'] ?? 'STK push failed.');
            throw new RuntimeException('M-Pesa: ' . $msg);
        }

        $checkoutId = (string)$data['CheckoutRequestID'];
        $this->connection()->prepare(
            "INSERT INTO billing_mpesa_transactions
                (tenant_id, invoice_id, checkout_request_id, merchant_request_id, phone, amount_cents, status)
             VALUES (?, ?, ?, ?, ?, ?, 'Pending')"
        )->execute([
            $tenantId,
            $invoiceId,
            $checkoutId,
            $data['MerchantRequestID'] ?? '',
            $phone,
            (int)round($amount * 100),
        ]);

        return $checkoutId;
    }

    /**
     * Poll transaction status from local DB.
     */
    public function queryStatus(string $checkoutId, int $tenantId): array
    {
        $stmt = $this->connection()->prepare(
            "SELECT status, mpesa_receipt, paid_amount_cents, result_desc
             FROM billing_mpesa_transactions
             WHERE checkout_request_id = ? AND tenant_id = ?"
        );
        $stmt->execute([$checkoutId, $tenantId]);
        $tx = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$tx) {
            return ['status' => 'NotFound'];
        }
        return [
            'status'       => $tx['status'],
            'receipt'      => $tx['mpesa_receipt'],
            'amount_cents' => $tx['paid_amount_cents'],
            'message'      => $tx['result_desc'],
        ];
    }

    /**
     * Process Safaricom callback. Returns true on success.
     */
    public function processCallback(array $payload, string $sig): bool
    {
        $settings = $this->findSettings();
        if (!$settings || !hash_equals((string)$settings['callback_secret'], $sig)) {
            return false;
        }

        $body       = $payload['Body']['stkCallback'] ?? null;
        if (!$body) return false;

        $checkoutId = (string)($body['CheckoutRequestID'] ?? '');
        $resultCode = (int)($body['ResultCode'] ?? -1);
        $resultDesc = (string)($body['ResultDesc'] ?? '');

        $stmt = $this->connection()->prepare(
            "SELECT * FROM billing_mpesa_transactions WHERE checkout_request_id = ? AND status = 'Pending'"
        );
        $stmt->execute([$checkoutId]);
        $tx = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$tx) return false;

        if ($resultCode !== 0) {
            $this->connection()->prepare(
                "UPDATE billing_mpesa_transactions SET status='Failed', result_desc=?, updated_at=NOW() WHERE id=?"
            )->execute([$resultDesc, $tx['id']]);
            return true;
        }

        $items = $body['CallbackMetadata']['Item'] ?? [];
        $meta  = [];
        foreach ($items as $item) {
            $meta[$item['Name']] = $item['Value'] ?? null;
        }

        $receipt   = (string)($meta['MpesaReceiptNumber'] ?? '');
        $paidCents = (int)round((float)($meta['Amount'] ?? 0) * 100);

        if ($receipt === '' || $paidCents <= 0) return false;

        // Idempotency
        $dup = $this->connection()->prepare(
            "SELECT id FROM billing_mpesa_transactions WHERE mpesa_receipt = ? AND status = 'Completed'"
        );
        $dup->execute([$receipt]);
        if ($dup->fetch()) return true;

        $this->connection()->prepare(
            "UPDATE billing_mpesa_transactions
             SET status='Completed', mpesa_receipt=?, paid_amount_cents=?, result_desc=?, updated_at=NOW()
             WHERE id=?"
        )->execute([$receipt, $paidCents, $resultDesc, $tx['id']]);

        // Auto-record into billing_payments
        try {
            $this->billing->recordTenantPayment((int)$tx['tenant_id'], [
                'payment_method' => 'mpesa_stk',
                'amount'         => number_format($paidCents / 100, 2, '.', ''),
                'mpesa_code'     => $receipt,
                'mpesa_phone'    => (string)$tx['phone'],
                'notes'          => 'M-Pesa STK Push. Receipt: ' . $receipt,
            ]);
        } catch (\Throwable $e) {
            error_log('BillingMpesaService: payment recording failed: ' . $e->getMessage());
        }

        return true;
    }

    public function isSandbox(): bool
    {
        $row = $this->findSettings();
        return !$row || (string)$row['environment'] !== 'production';
    }

    // ----------------------------------------------------------------
    // Private
    // ----------------------------------------------------------------

    private function loadCredentials(): array
    {
        $row = $this->findSettings();
        if (!$row || !(bool)$row['enabled'] || !$this->hasCredentials($row)) {
            throw new RuntimeException('Platform M-Pesa STK Push is not configured or enabled.');
        }
        $sandbox = (string)$row['environment'] !== 'production';
        $appUrl  = rtrim((string)($_ENV['APP_URL'] ?? ''), '/');
        if (!$sandbox) {
            $scheme = strtolower((string)(parse_url($appUrl, PHP_URL_SCHEME) ?? ''));
            if ($scheme !== 'https') {
                throw new RuntimeException('Production M-Pesa requires HTTPS APP_URL.');
            }
        }
        return [
            'consumer_key'    => $this->decrypt((string)$row['consumer_key']),
            'consumer_secret' => $this->decrypt((string)$row['consumer_secret']),
            'passkey'         => $this->decrypt((string)$row['passkey']),
            'shortcode'       => (string)$row['shortcode'],
            'callback_secret' => (string)$row['callback_secret'],
            'sandbox'         => $sandbox,
            'base_url'        => $sandbox
                ? 'https://sandbox.safaricom.co.ke'
                : 'https://api.safaricom.co.ke',
        ];
    }

    private function accessToken(array $settings): string
    {
        $cacheKey = 'billing_mpesa_token_' . md5($settings['consumer_key']);
        $stmt = $this->connection()->prepare(
            "SELECT token FROM billing_mpesa_token_cache WHERE cache_key=? AND expires_at > NOW()"
        );
        $stmt->execute([$cacheKey]);
        $cached = $stmt->fetchColumn();
        if ($cached !== false) return (string)$cached;

        $credentials = base64_encode($settings['consumer_key'] . ':' . $settings['consumer_secret']);
        $response    = $this->curlGet(
            $settings['base_url'] . '/oauth/v1/generate?grant_type=client_credentials',
            ['Authorization: Basic ' . $credentials],
            $settings['sandbox']
        );
        $data = json_decode($response, true) ?? [];
        if (empty($data['access_token'])) {
            throw new RuntimeException('Could not connect to M-Pesa. Check credentials.');
        }

        $expiresIn = max(60, (int)($data['expires_in'] ?? 3600)) - 30;
        // Best-effort cache (table may not exist yet in older installs)
        try {
            $this->connection()->prepare(
                "INSERT INTO billing_mpesa_token_cache (cache_key, token, expires_at)
                 VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND))
                 ON DUPLICATE KEY UPDATE token=VALUES(token), expires_at=VALUES(expires_at)"
            )->execute([$cacheKey, $data['access_token'], $expiresIn]);
        } catch (\Throwable) {}

        return (string)$data['access_token'];
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/\D/', '', $phone) ?? '';
        if (str_starts_with($phone, '0')) $phone = '254' . substr($phone, 1);
        $phone = ltrim($phone, '+');
        if (!preg_match('/^2547\d{8}$/', $phone)) {
            throw new RuntimeException('Enter a valid Kenyan Safaricom number (07XXXXXXXX).');
        }
        return $phone;
    }

    private function findSettings(): ?array
    {
        try {
            $stmt = $this->connection()->query(
                "SELECT * FROM billing_mpesa_settings WHERE id=1 LIMIT 1"
            );
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function hasCredentials(?array $row): bool
    {
        return $row !== null
            && trim((string)($row['shortcode'] ?? '')) !== ''
            && trim((string)($row['consumer_key'] ?? '')) !== ''
            && trim((string)($row['consumer_secret'] ?? '')) !== ''
            && trim((string)($row['passkey'] ?? '')) !== '';
    }

    private function encrypt(string $plaintext): string
    {
        $key    = $this->encryptionKey();
        $iv     = random_bytes(12);
        $tag    = '';
        $cipher = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) throw new RuntimeException('Encryption failed.');
        return base64_encode($iv . $tag . $cipher);
    }

    private function decrypt(string $ciphertext): string
    {
        $raw    = base64_decode($ciphertext, true);
        if ($raw === false || strlen($raw) < 28) throw new RuntimeException('Invalid ciphertext.');
        $iv     = substr($raw, 0, 12);
        $tag    = substr($raw, 12, 16);
        $data   = substr($raw, 28);
        $key    = $this->encryptionKey();
        $plain  = openssl_decrypt($data, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($plain === false) throw new RuntimeException('Decryption failed.');
        return $plain;
    }

    private function encryptionKey(): string
    {
        $appKey = (string)($_ENV['APP_KEY'] ?? '');
        if (strlen($appKey) < 16) throw new RuntimeException('APP_KEY is not set or too short.');
        return substr(hash('sha256', $appKey, true), 0, 32);
    }

    private function curlPost(string $url, array $payload, array $headers, bool $sandbox): string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => !$sandbox,
        ]);
        $response = curl_exec($ch);
        if ($response === false) throw new RuntimeException('M-Pesa network error: ' . curl_error($ch));
        curl_close($ch);
        return (string)$response;
    }

    private function curlGet(string $url, array $headers, bool $sandbox): string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => !$sandbox,
        ]);
        $response = curl_exec($ch);
        if ($response === false) throw new RuntimeException('M-Pesa network error: ' . curl_error($ch));
        curl_close($ch);
        return (string)$response;
    }

    private function registry(): PDO
    {
        $host   = $_ENV['DB_HOST'] ?? 'localhost';
        $port   = (int)($_ENV['DB_PORT'] ?? 3306);
        $dbName = $_ENV['DB_DATABASE'] ?? 'e2060_school';
        $user   = $_ENV['DB_USERNAME'] ?? 'root';
        $pass   = $_ENV['DB_PASSWORD'] ?? '';
        return new PDO(
            "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4",
            $user, $pass,
            DatabaseConnectionOptions::forHost($host, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ])
        );
    }

    private function connection(): PDO
    {
        if ($this->pdo === null) {
            $this->pdo = $this->registry();
        }

        return $this->pdo;
    }

    private function str(array $input, string $key): string
    {
        $v = $input[$key] ?? '';
        return is_string($v) ? trim($v) : '';
    }
}
