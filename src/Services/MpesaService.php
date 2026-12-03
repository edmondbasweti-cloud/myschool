<?php

declare(strict_types=1);

namespace E2060\Services;

use E2060\Core\Database;
use E2060\Core\Logger;
use E2060\Core\TenantManager;
use RuntimeException;

class MpesaService
{
    private string $consumerKey;
    private string $consumerSecret;
    private string $shortcode;
    private string $passkey;
    private string $callbackUrl;
    private bool $sandbox;
    private MpesaConfigurationService $configuration;

    public function __construct(
        private Database $db,
        private Logger $logger,
        private TenantManager $tenantManager,
        ?MpesaConfigurationService $configuration = null
    ) {
        $this->configuration = $configuration ?? new MpesaConfigurationService($db);
        $this->consumerKey = '';
        $this->consumerSecret = '';
        $this->shortcode = '';
        $this->passkey = '';
        $this->callbackUrl = '';
        $this->sandbox = false;
    }

    private function baseUrl(): string
    {
        return $this->sandbox
            ? 'https://sandbox.safaricom.co.ke'
            : 'https://api.safaricom.co.ke';
    }

    private function accessToken(): string
    {
        $cacheKey = 'mpesa_token_' . md5($this->consumerKey);
        $cached   = $this->db->queryOne(
            "SELECT token, expires_at FROM mpesa_token_cache WHERE cache_key=? AND expires_at > NOW()",
            [$cacheKey]
        );
        if ($cached) {
            return $cached['token'];
        }

        $credentials = base64_encode($this->consumerKey . ':' . $this->consumerSecret);
        $response    = $this->curlGet(
            $this->baseUrl() . '/oauth/v1/generate?grant_type=client_credentials',
            ['Authorization: Basic ' . $credentials]
        );
        $data = json_decode($response, true);
        if (empty($data['access_token'])) {
            $this->logger->error('M-Pesa token fetch failed', ['response' => $response]);
            throw new RuntimeException('Could not connect to M-Pesa. Please try again later.');
        }

        $expiresIn = max(60, (int)($data['expires_in'] ?? 3600)) - 30;
        $this->db->execute(
            "INSERT INTO mpesa_token_cache (cache_key, token, expires_at)
             VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND))
             ON DUPLICATE KEY UPDATE token=VALUES(token), expires_at=VALUES(expires_at)",
            [$cacheKey, $data['access_token'], $expiresIn]
        );
        return $data['access_token'];
    }

    /**
     * Initiate STK Push (Lipa Na M-Pesa Online).
     * Returns the CheckoutRequestID for polling/matching the callback.
     */
    public function stkPush(string $phone, int $amountCents, int $invoiceId, string $accountRef): string
    {
        if ($amountCents < 100) { // minimum KES 1
            throw new RuntimeException('Minimum M-Pesa payment is KES 1.');
        }
        $this->loadSchoolConfiguration();
        $phone = $this->normalizePhone($phone);
        $amount = (int)round($amountCents / 100);
        $timestamp = date('YmdHis');
        $password  = base64_encode($this->shortcode . $this->passkey . $timestamp);

        $payload = [
            'BusinessShortCode' => $this->shortcode,
            'Password'          => $password,
            'Timestamp'         => $timestamp,
            'TransactionType'   => 'CustomerPayBillOnline',
            'Amount'            => $amount,
            'PartyA'            => $phone,
            'PartyB'            => $this->shortcode,
            'PhoneNumber'       => $phone,
            'CallBackURL'       => $this->callbackUrl,
            'AccountReference'  => mb_substr($accountRef, 0, 12),
            'TransactionDesc'   => 'School Fee Payment',
        ];

        $token    = $this->accessToken();
        $response = $this->curlPost(
            $this->baseUrl() . '/mpesa/stkpush/v1/processrequest',
            $payload,
            ['Authorization: Bearer ' . $token, 'Content-Type: application/json']
        );
        $data = json_decode($response, true);

        $this->logger->info('M-Pesa STK push initiated', [
            'invoice_id'  => $invoiceId,
            'phone'       => $phone,
            'amount'      => $amount,
            'response_code' => $data['ResponseCode'] ?? 'n/a',
        ]);

        if (($data['ResponseCode'] ?? '') !== '0') {
            $msg = $data['errorMessage'] ?? ($data['ResponseDescription'] ?? 'STK push failed.');
            throw new RuntimeException('M-Pesa: ' . $msg);
        }

        $checkoutId = $data['CheckoutRequestID'];
        $this->db->execute(
            "INSERT INTO mpesa_transactions
                (invoice_id, checkout_request_id, merchant_request_id, phone, amount_cents, status, created_at)
             VALUES (?, ?, ?, ?, ?, 'Pending', NOW())",
            [$invoiceId, $checkoutId, $data['MerchantRequestID'] ?? '', $phone, $amountCents]
        );
        return $checkoutId;
    }

    /**
     * Process the Daraja callback payload.
     * Called by MpesaController::callback() — no auth required (Safaricom calls it).
     */
    public function processCallback(array $payload): void
    {
        $body     = $payload['Body']['stkCallback'] ?? null;
        if (!$body) {
            $this->logger->warning('M-Pesa callback: missing stkCallback body');
            return;
        }

        $checkoutId = $body['CheckoutRequestID'] ?? '';
        $resultCode = (int)($body['ResultCode'] ?? -1);
        $resultDesc = $body['ResultDesc'] ?? '';

        $tx = $this->db->queryOne(
            "SELECT * FROM mpesa_transactions WHERE checkout_request_id=? AND status='Pending'",
            [$checkoutId]
        );
        if (!$tx) {
            $this->logger->warning('M-Pesa callback: no pending transaction', ['checkout_id' => $checkoutId]);
            return;
        }

        if ($resultCode !== 0) {
            $this->db->execute(
                "UPDATE mpesa_transactions SET status='Failed', result_desc=?, updated_at=NOW() WHERE id=?",
                [$resultDesc, $tx['id']]
            );
            $this->logger->info('M-Pesa payment failed', ['checkout_id' => $checkoutId, 'desc' => $resultDesc]);
            return;
        }

        // Extract metadata items
        $items = $body['CallbackMetadata']['Item'] ?? [];
        $meta  = [];
        foreach ($items as $item) {
            $meta[$item['Name']] = $item['Value'] ?? null;
        }

        $mpesaRef  = (string)($meta['MpesaReceiptNumber'] ?? '');
        $paidCents = (int)round((float)($meta['Amount'] ?? 0) * 100);

        if ($mpesaRef === '' || $paidCents <= 0) {
            $this->logger->error('M-Pesa callback: invalid metadata', ['meta' => $meta]);
            $this->db->execute(
                "UPDATE mpesa_transactions SET status='Failed', result_desc='Invalid callback metadata', updated_at=NOW() WHERE id=?",
                [$tx['id']]
            );
            return;
        }

        // Idempotency: skip if already processed
        if ($this->db->queryOne("SELECT id FROM mpesa_transactions WHERE mpesa_receipt=? AND status='Completed'", [$mpesaRef])) {
            return;
        }

        $this->db->execute(
            "UPDATE mpesa_transactions
             SET status='Completed', mpesa_receipt=?, paid_amount_cents=?, result_desc=?, updated_at=NOW()
             WHERE id=?",
            [$mpesaRef, $paidCents, $resultDesc, $tx['id']]
        );

        // Auto-record the payment into the finance system
        try {
            $financeService = new FinanceService($this->db, $this->tenantManager);
            $financeService->createPayment((int)$tx['invoice_id'], [
                'amount'           => number_format($paidCents / 100, 2, '.', ''),
                'payment_date'     => date('Y-m-d'),
                'payment_method'   => 'M-Pesa',
                'reference_number' => $mpesaRef,
                'notes'            => 'M-Pesa STK Push. Phone: ' . $tx['phone'],
            ], 0); // userId=0 = system
        } catch (\Throwable $e) {
            $this->logger->error('M-Pesa: finance recording failed', [
                'checkout_id' => $checkoutId,
                'error'       => $e->getMessage(),
            ]);
            $this->db->execute(
                "UPDATE mpesa_transactions SET status='RecordingFailed', result_desc=?, updated_at=NOW() WHERE id=?",
                [$e->getMessage(), $tx['id']]
            );
        }
    }

    public function callbackEnvironment(): string
    {
        return $this->configuration->callbackEnvironment();
    }

    private function loadSchoolConfiguration(): void
    {
        $credentials = $this->configuration->credentials();
        if ($credentials === null) {
            throw new RuntimeException('M-Pesa fee payments are not enabled for this school.');
        }

        $tenantSlug = $this->tenantManager->slug();
        if ($tenantSlug === '') {
            throw new RuntimeException('M-Pesa fee payments require a school tenant context.');
        }

        $this->consumerKey = $credentials['consumer_key'];
        $this->consumerSecret = $credentials['consumer_secret'];
        $this->shortcode = $credentials['business_shortcode'];
        $this->passkey = $credentials['passkey'];
        $this->sandbox = $credentials['environment'] === 'sandbox';
        $appUrl = rtrim((string)($_ENV['APP_URL'] ?? ''), '/');
        $urlParts = parse_url($appUrl);
        if (!is_array($urlParts)
            || !in_array(strtolower((string)($urlParts['scheme'] ?? '')), ['http', 'https'], true)
            || empty($urlParts['host'])
            || isset($urlParts['query'])
            || isset($urlParts['fragment'])) {
            throw new RuntimeException('Set a valid APP_URL before initiating M-Pesa payments.');
        }
        if (!$this->sandbox && strtolower((string)$urlParts['scheme']) !== 'https') {
            throw new RuntimeException('Production M-Pesa payments require APP_URL to use HTTPS.');
        }

        $signature = $this->configuration->signCallbackTenant($tenantSlug);
        $this->callbackUrl = $appUrl . '/mpesa/callback?tenant_slug=' . rawurlencode($tenantSlug)
            . '&tenant_sig=' . rawurlencode($signature);
    }

    /**
     * Query the status of an STK push from Daraja (for polling).
     */
    public function queryStatus(string $checkoutId, ?string $parentEmail = null): array
    {
        if ($parentEmail === '') {
            return ['status' => 'NotFound'];
        }

        if ($parentEmail === null) {
            $tx = $this->db->queryOne(
                "SELECT status, mpesa_receipt, paid_amount_cents, result_desc
                 FROM mpesa_transactions WHERE checkout_request_id=?",
                [$checkoutId]
            );
        } else {
            $tx = $this->db->queryOne(
                "SELECT m.status, m.mpesa_receipt, m.paid_amount_cents, m.result_desc
                 FROM mpesa_transactions m
                 JOIN invoices i ON i.id=m.invoice_id
                 JOIN students s ON s.id=i.student_id
                 WHERE m.checkout_request_id=?
                   AND (LOWER(s.father_email)=LOWER(?) OR LOWER(s.mother_email)=LOWER(?) OR LOWER(s.guardian_email)=LOWER(?))",
                [$checkoutId, $parentEmail, $parentEmail, $parentEmail]
            );
        }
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

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/\D/', '', $phone);
        if (str_starts_with($phone, '0')) {
            $phone = '254' . substr($phone, 1);
        }
        if (str_starts_with($phone, '+')) {
            $phone = ltrim($phone, '+');
        }
        if (!preg_match('/^2547\d{8}$/', $phone)) {
            throw new RuntimeException('Enter a valid Kenyan Safaricom phone number (07XXXXXXXX).');
        }
        return $phone;
    }

    private function curlPost(string $url, array $payload, array $headers): string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => !$this->sandbox,
        ]);
        $response = curl_exec($ch);
        if ($response === false) {
            throw new RuntimeException('M-Pesa network error: ' . curl_error($ch));
        }
        curl_close($ch);
        return (string)$response;
    }

    private function curlGet(string $url, array $headers): string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => !$this->sandbox,
        ]);
        $response = curl_exec($ch);
        if ($response === false) {
            throw new RuntimeException('M-Pesa network error: ' . curl_error($ch));
        }
        curl_close($ch);
        return (string)$response;
    }
}
