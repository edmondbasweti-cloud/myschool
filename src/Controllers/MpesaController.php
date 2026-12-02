<?php

declare(strict_types=1);

namespace E2060\Controllers;

use E2060\Services\AuthService;
use E2060\Services\FinanceService;
use E2060\Services\MpesaService;
use E2060\Services\PermissionService;

class MpesaController extends Controller
{
    public function __construct(
        private AuthService       $auth,
        private FinanceService    $finance,
        private MpesaService      $mpesa,
        private PermissionService $permissions
    ) {
    }

    /** GET /mpesa/pay/{invoiceId} — show STK push form (auth required) */
    public function showPayForm(): string
    {
        $user      = $this->requireAuth();
        $invoiceId = (int)$this->input('id', 0);
        $parentEmail = $this->parentScope($user);
        if ($parentEmail === '') {
            http_response_code(404);
            return $this->view('errors/404', ['title' => 'Invoice not found']);
        }
        $invoice   = $this->finance->getInvoice($invoiceId, $parentEmail);

        if (!$invoice || (float)$invoice['balance'] <= 0) {
            http_response_code(404);
            return $this->view('errors/404', ['title' => 'Invoice not found']);
        }

        return $this->view('finance/mpesa-pay', [
            'user'    => $user,
            'invoice' => $invoice,
            'flash'   => $this->pullFlash(),
        ]);
    }

    /** POST /mpesa/initiate — trigger STK push (auth required) */
    public function initiate(): void
    {
        $user      = $this->requireAuth();
        $invoiceId = (int)$this->input('invoice_id', 0);
        $phone     = trim((string)$this->input('phone', ''));

        $parentEmail = $this->parentScope($user);
        if ($parentEmail === '') {
            $this->json(['success' => false, 'message' => 'Invoice not found or already paid.'], 404);
        }
        $invoice     = $this->finance->getInvoice($invoiceId, $parentEmail);

        if (!$invoice || (float)$invoice['balance'] <= 0) {
            $this->json(['success' => false, 'message' => 'Invoice not found or already paid.']);
        }

        $amountCents = (int)round((float)$invoice['balance'] * 100);
        $accountRef  = $invoice['admission_number'] ?? ('INV' . $invoiceId);

        try {
            $checkoutId = $this->mpesa->stkPush($phone, $amountCents, $invoiceId, $accountRef);
            $this->json(['success' => true, 'checkout_id' => $checkoutId]);
        } catch (\RuntimeException $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /** GET /mpesa/status — poll transaction status (auth required) */
    public function status(): void
    {
        $user = $this->requireAuth();
        $checkoutId = trim((string)$this->input('checkout_id', ''));
        if ($checkoutId === '') {
            $this->json(['status' => 'NotFound']);
        }
        $this->json($this->mpesa->queryStatus($checkoutId, $this->parentScope($user)));
    }

    /**
     * POST /mpesa/callback — tenant-signed Safaricom callback, IP-restricted by school environment.
     * Returns HTTP 200 with a JSON acknowledgement regardless of outcome.
     */
    public function callback(): void
    {
        // Only accept POST from Safaricom IP ranges
        $this->verifySafaricomIp();

        $raw     = file_get_contents('php://input');
        $payload = json_decode((string)$raw, true) ?? [];

        try {
            $this->mpesa->processCallback($payload);
        } catch (\Throwable $e) {
            // Log but always return 200 so Safaricom doesn't retry indefinitely
            error_log('M-Pesa callback error: ' . $e->getMessage());
        }

        header('Content-Type: application/json');
        echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
        exit;
    }

    // ----------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------

    private function requireAuth(): array
    {
        $user = $this->auth->getCurrentUser();
        if (!$user) {
            http_response_code(403);
            echo $this->view('errors/403', ['title' => 'Access Denied']);
            exit;
        }
        return $user;
    }

    private function parentScope(array $user): ?string
    {
        if ($this->permissions->canAny(['finance.view', 'finance.manage', 'finance.payments.view'])) {
            return null;
        }
        $email = trim((string)($user['email'] ?? ''));
        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '';
    }

    private function pullFlash(): ?array
    {
        $flash = $_SESSION['mpesa_flash'] ?? null;
        unset($_SESSION['mpesa_flash']);
        return is_array($flash) ? $flash : null;
    }

    private function json(array $data): never
    {
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    /**
     * Restrict callback to Safaricom's published IP ranges.
     * Logs and rejects anything else with 403.
     */
    private function verifySafaricomIp(): void
    {
        $safaricomCidrs = [
            '196.201.214.0/24',
            '196.201.213.0/24',
        ];
        $remoteIp = $_SERVER['REMOTE_ADDR'] ?? '';
        foreach ($safaricomCidrs as $cidr) {
            if ($this->ipInCidr($remoteIp, $cidr)) {
                return;
            }
        }
        // In sandbox mode allow any IP so local testing works
        if ($this->mpesa->callbackEnvironment() === 'sandbox') {
            return;
        }
        error_log('M-Pesa callback rejected from IP: ' . $remoteIp);
        http_response_code(403);
        exit;
    }

    private function ipInCidr(string $ip, string $cidr): bool
    {
        [$subnet, $bits] = explode('/', $cidr);
        $ip     = ip2long($ip);
        $subnet = ip2long($subnet);
        $mask   = -1 << (32 - (int)$bits);
        return ($ip & $mask) === ($subnet & $mask);
    }
}
