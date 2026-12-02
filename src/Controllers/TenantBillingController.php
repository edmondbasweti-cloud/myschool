<?php

declare(strict_types=1);

namespace E2060\Controllers;

use E2060\Core\Session;
use E2060\Core\TenantManager;
use E2060\Services\AuthService;
use E2060\Services\BillingService;
use E2060\Services\EmailService;
use E2060\Services\PlatformSettingsService;

final class TenantBillingController extends Controller
{
    public function __construct(
        private AuthService $auth,
        private TenantManager $tenantManager,
        private BillingService $billing,
        private PlatformSettingsService $platformSettings,
        private Session $session,
        private ?EmailService $emailService = null
    ) {
        $this->emailService = $emailService ?? new EmailService();
    }

    public function index(): string
    {
        $context = $this->schoolAdminContext();
        if (is_string($context)) {
            return $context;
        }

        $user = $context['user'];
        $tenant = $context['school'];
        $tenantId = (int)$tenant['id'];

        try {
            $platformSettings = $this->platformSettings->get();
        } catch (\Throwable $e) {
            $platformSettings = $this->platformSettings->defaults();
        }

        return $this->view('subscription/index', [
            'title' => 'School Billing',
            'user' => $user,
            'school' => $tenant,
            'assignedPlan' => $this->billing->getPlanByCode((string)($tenant['plan'] ?? '')),
            'subscription' => $this->billing->getActiveSubscription($tenantId),
            'payments' => $this->billing->getSchoolSubscriptionPayments($tenantId),
            'invoices' => $this->billing->getInvoicesForTenant($tenantId),
            'platformSettings' => $platformSettings,
            'paySuccess' => $this->session->getFlash('pay_success'),
            'payError' => $this->session->getFlash('pay_error'),
            'newPayId' => $this->session->getFlash('new_payment_id'),
        ]);
    }

    public function invoice(): string
    {
        $context = $this->schoolAdminContext();
        if (is_string($context)) {
            return $context;
        }

        $invoiceId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        $invoice = $invoiceId !== false && $invoiceId !== null && $invoiceId > 0
            ? $this->billing->getInvoiceForTenant((int)$invoiceId, (int)$context['school']['id'])
            : null;
        if ($invoice === null) {
            http_response_code(404);
            return $this->view('errors/404', ['title' => 'Invoice not found']);
        }

        try {
            $companyDetails = $this->platformSettings->get();
        } catch (\Throwable $exception) {
            error_log('Unable to load platform invoice details: ' . $exception->getMessage());
            $companyDetails = $this->platformSettings->defaults();
        }

        return $this->view('subscription/invoice', [
            'title' => 'Invoice ' . $invoice['invoice_number'],
            'school' => $context['school'],
            'invoice' => $invoice,
            'companyDetails' => $companyDetails,
        ]);
    }

    public function pay(): void
    {
        $context = $this->schoolAdminContext();
        if (is_string($context)) {
            http_response_code(400);
            echo json_encode(['error' => 'Unauthorized']);
            return;
        }

        $tenantId = (int)$context['school']['id'];
        $method   = trim($_POST['payment_method'] ?? '');
        $amount   = filter_var($_POST['amount'] ?? '', FILTER_VALIDATE_FLOAT);

        if (!in_array($method, ['mpesa_manual', 'cheque', 'bank_transfer'], true) || $amount === false || $amount <= 0) {
            $this->session->flash('pay_error', 'Select a valid payment method and enter an amount greater than zero.');
            $this->redirect('/subscription');
        }

        $data = ['payment_method' => $method, 'amount' => $amount];

        if ($method === 'mpesa_manual') {
            $sms = trim($_POST['mpesa_message'] ?? '');
            if ($sms === '') {
                $this->session->flash('pay_error', 'Paste the M-Pesa confirmation SMS.');
                $this->redirect('/subscription');
            }
            $parsed = $this->billing->parseMpesaSms($sms);
            if ($parsed === null) {
                $this->session->flash('pay_error', 'Could not read the M-Pesa SMS. Paste the full confirmation message.');
                $this->redirect('/subscription');
            }
            $data['mpesa_code']    = $parsed['code'];
            $data['mpesa_phone']   = $parsed['phone'] ?? '';
            $data['mpesa_message'] = $sms;
            $data['amount']        = $parsed['amount'];
        } elseif ($method === 'cheque') {
            $cheque = trim($_POST['cheque_number'] ?? '');
            $sender = trim($_POST['sender_name'] ?? '');
            if ($cheque === '') {
                $this->session->flash('pay_error', 'Enter the cheque number.');
                $this->redirect('/subscription');
            }
            $data['cheque_number'] = $cheque;
            $data['sender_name']   = $sender;
            $data['notes']         = trim($_POST['notes'] ?? '');
        } else {
            $data['sender_name'] = trim($_POST['sender_name'] ?? '');
            $data['notes']       = trim($_POST['notes'] ?? '');
        }

        try {
            $paymentId = $this->billing->recordTenantPayment($tenantId, $data);
            $this->sendReceiptEmail($tenantId, $paymentId, $context);
            $this->session->flash('pay_success', 'Payment recorded. Your receipt is ready to download.');
            $this->session->flash('new_payment_id', $paymentId);
        } catch (\Throwable $ex) {
            $this->session->flash('pay_error', 'Payment could not be recorded: ' . $ex->getMessage());
        }
        $this->redirect('/subscription');
    }

    public function receipt(): string
    {
        $context = $this->schoolAdminContext();
        if (is_string($context)) return $context;

        $paymentId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        $payment   = $paymentId ? $this->billing->getPaymentById((int)$paymentId, (int)$context['school']['id']) : null;
        if ($payment === null) {
            http_response_code(404);
            return $this->view('errors/404', ['title' => 'Receipt not found']);
        }

        try {
            $companyDetails = $this->platformSettings->get();
        } catch (\Throwable) {
            $companyDetails = $this->platformSettings->defaults();
        }

        return $this->view('subscription/receipt', [
            'title'          => 'Payment Receipt',
            'school'         => $context['school'],
            'payment'        => $payment,
            'companyDetails' => $companyDetails,
        ]);
    }

    public function mpesaInitiate(): void
    {
        $context = $this->schoolAdminContext();
        header('Content-Type: application/json');
        if (is_string($context)) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
            exit;
        }

        $tenantId = (int)$context['school']['id'];
        $phone    = trim((string)($_POST['phone'] ?? ''));
        $amount   = filter_var($_POST['amount'] ?? '', FILTER_VALIDATE_FLOAT);
        $invoiceId = filter_var($_POST['invoice_id'] ?? '', FILTER_VALIDATE_INT) ?: null;

        if (!$amount || $amount <= 0 || $phone === '') {
            echo json_encode(['success' => false, 'message' => 'Enter a phone number and amount.']);
            exit;
        }

        try {
            $mpesa = new \E2060\Services\BillingMpesaService($this->billing);
            $checkoutId = $mpesa->stkPush($tenantId, $phone, (float)$amount, $invoiceId ?: null);
            echo json_encode(['success' => true, 'checkout_id' => $checkoutId]);
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    public function mpesaStatus(): void
    {
        $context = $this->schoolAdminContext();
        header('Content-Type: application/json');
        if (is_string($context)) {
            echo json_encode(['status' => 'Unauthorized']);
            exit;
        }
        $tenantId   = (int)$context['school']['id'];
        $checkoutId = trim((string)($_GET['checkout_id'] ?? ''));
        if (!$checkoutId) {
            echo json_encode(['status' => 'NotFound']);
            exit;
        }
        $mpesa = new \E2060\Services\BillingMpesaService($this->billing);
        echo json_encode($mpesa->queryStatus($checkoutId, $tenantId));
        exit;
    }

    public function mpesaCallback(): void
    {
        $sig  = trim((string)($_GET['sig'] ?? ''));
        $raw  = (string)file_get_contents('php://input');
        $data = json_decode($raw, true) ?? [];
        try {
            $mpesa = new \E2060\Services\BillingMpesaService($this->billing);
            $mpesa->processCallback($data, $sig);
        } catch (\Throwable $e) {
            error_log('Subscription M-Pesa callback error: ' . $e->getMessage());
        }
        header('Content-Type: application/json');
        echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
        exit;
    }

    private function sendReceiptEmail(int $tenantId, int $paymentId, array $context): void
    {
        try {
            $payment = $this->billing->getPaymentById($paymentId, $tenantId);
            if ($payment === null) return;

            $companyDetails = $this->platformSettings->get();
            $companyName    = $companyDetails['company_name'] ?? 'EBAS SOFTWARES';
            $school         = $context['school'];
            $adminEmail     = (string)($context['user']['email'] ?? '');
            if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) return;

            $method  = ucwords(str_replace('_', ' ', (string)($payment['payment_method'] ?? '')));
            $amount  = 'KES ' . number_format((float)$payment['amount'], 2);
            $ref     = $payment['mpesa_code'] ?? $payment['cheque_number'] ?? $payment['sender_name'] ?? '—';
            $date    = date('d M Y, H:i', strtotime((string)($payment['paid_at'] ?? $payment['created_at'] ?? 'now')));
            $receiptUrl = rtrim((string)($_ENV['APP_URL'] ?? ''), '/') . '/subscription/receipt?id=' . $paymentId;

            $body = '
<div style="font-family:Segoe UI,Arial,sans-serif;max-width:560px;margin:0 auto;border:1px solid #e4ebe6;border-radius:12px;overflow:hidden">
  <div style="background:linear-gradient(135deg,#087a48,#059669);padding:24px 28px;color:#fff">
    <div style="font-size:18px;font-weight:800;margin-bottom:4px">' . htmlspecialchars($companyName) . '</div>
    <div style="font-size:13px;opacity:.85">Payment Receipt</div>
  </div>
  <div style="padding:24px 28px">
    <p style="margin:0 0 16px;font-size:14px;color:#183226">Dear <strong>' . htmlspecialchars((string)($school['name'] ?? '')) . '</strong>,</p>
    <p style="margin:0 0 20px;font-size:13px;color:#52665a">Your subscription payment has been recorded successfully. Details below:</p>
    <table style="width:100%;border-collapse:collapse;font-size:13px">
      <tr style="background:#f6f9f7"><td style="padding:10px 12px;color:#718078;border-bottom:1px solid #e4ebe6">Amount</td><td style="padding:10px 12px;font-weight:700;color:#183226;border-bottom:1px solid #e4ebe6">' . $amount . '</td></tr>
      <tr><td style="padding:10px 12px;color:#718078;border-bottom:1px solid #e4ebe6">Method</td><td style="padding:10px 12px;border-bottom:1px solid #e4ebe6">' . htmlspecialchars($method) . '</td></tr>
      <tr style="background:#f6f9f7"><td style="padding:10px 12px;color:#718078;border-bottom:1px solid #e4ebe6">Reference</td><td style="padding:10px 12px;border-bottom:1px solid #e4ebe6">' . htmlspecialchars($ref) . '</td></tr>
      <tr><td style="padding:10px 12px;color:#718078">Date</td><td style="padding:10px 12px">' . $date . '</td></tr>
    </table>
    <div style="margin-top:22px;text-align:center">
      <a href="' . $receiptUrl . '" style="background:#087a48;color:#fff;padding:11px 22px;border-radius:8px;text-decoration:none;font-weight:700;font-size:13px">Download Receipt &rarr;</a>
    </div>
    <p style="margin-top:20px;font-size:11px;color:#718078;text-align:center">Thank you for your payment. Contact us if you have any questions.</p>
  </div>
</div>';

            $this->emailService->send($adminEmail, 'Payment Receipt — ' . $companyName, $body);
        } catch (\Throwable) {
            // non-fatal — payment is already recorded
        }
    }

    private function schoolAdminContext(): array|string
    {
        if (!$this->tenantManager->hasTenant()) {
            http_response_code(404);
            return $this->view('errors/404', ['title' => 'School billing not found']);
        }

        $user = $this->auth->getCurrentUser();
        $role = strtolower(trim((string)($user['role_name'] ?? '')));
        if ($user === null || !in_array($role, ['superadmin', 'super admin', 'admin'], true)) {
            http_response_code(403);
            return $this->view('errors/403', [
                'title' => 'Billing access denied',
                'message' => 'Only school administrators can view this school subscription.',
            ]);
        }

        return ['user' => $user, 'school' => $this->tenantManager->current()];
    }
}
