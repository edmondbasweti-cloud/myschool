<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$e = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$assignedPlan = $assignedPlan ?? null;
$subscription = $subscription ?? null;
$payments = $payments ?? [];
$invoices = $invoices ?? [];
$ps          = $platformSettings ?? [];
$payPaybill  = trim((string)($ps['mpesa_paybill'] ?? ''));
$payAccount  = trim((string)($ps['mpesa_account_name'] ?? ''));
$payPhone    = trim((string)($ps['mpesa_phone'] ?? ''));
$payCompany  = trim((string)($ps['company_name'] ?? 'EBAS SOFTWARES'));
$payEmail    = trim((string)($ps['support_email'] ?? $ps['company_email'] ?? ''));
$payHasDetails = $payPaybill !== '' || $payPhone !== '';
$paySuccess  = $paySuccess ?? null;
$payError    = $payError ?? null;
$newPayId    = $newPayId ?? null;
$planFeatures = is_array($assignedPlan['features'] ?? null)
    ? $assignedPlan['features']
    : json_decode((string)($assignedPlan['features'] ?? '[]'), true);
$planFeatures = is_array($planFeatures)
    ? array_values(array_filter($planFeatures, static fn(mixed $feature): bool => is_scalar($feature) && trim((string)$feature) !== ''))
    : [];
$status = 'not subscribed';
if (is_array($subscription)) {
    $status = (int)($subscription['is_active'] ?? 0) !== 1
        ? 'inactive'
        : ((string)($subscription['expires_at'] ?? '') < date('Y-m-d') ? 'expired' : 'active');
}
$planName = $assignedPlan['name'] ?? $subscription['plan_name'] ?? null;
?>
<style>
.school-billing{max-width:1450px;margin:0 auto;color:#183226}
.sb-header{margin-bottom:20px;display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:12px}.sb-header-left{min-width:0}.sb-eyebrow{color:#087a48;font-size:11px;font-weight:800;letter-spacing:.11em;text-transform:uppercase}.sb-header h1{font-size:29px;letter-spacing:-.035em;margin:5px 0}.sb-header p{color:#718078;font-size:13px;margin:0}.sb-dl-btn{display:inline-flex;align-items:center;gap:7px;background:linear-gradient(135deg,#087a48,#059669);color:#fff;font-size:12px;font-weight:700;padding:10px 16px;border-radius:9px;text-decoration:none;white-space:nowrap;box-shadow:0 2px 8px rgba(8,122,72,.25);transition:opacity .15s}.sb-dl-btn:hover{opacity:.88}.sb-dl-btn svg{flex-shrink:0}
.sb-pay-btn{display:inline-flex;align-items:center;gap:7px;background:linear-gradient(135deg,#1d4ed8,#2563eb);color:#fff;font-size:12px;font-weight:700;padding:10px 16px;border-radius:9px;border:none;cursor:pointer;white-space:nowrap;box-shadow:0 2px 8px rgba(37,99,235,.3);transition:opacity .15s}.sb-pay-btn:hover{opacity:.88}.sb-pay-btn svg{flex-shrink:0}
.sb-autorenew-badge{display:inline-flex;align-items:center;gap:6px;background:#fff3cd;border:1px solid #ffc107;color:#856404;font-size:11px;font-weight:700;padding:7px 12px;border-radius:9px;white-space:nowrap}.sb-autorenew-badge svg{flex-shrink:0;color:#d97706}.sb-header-actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.sb-modal-backdrop{display:none;position:fixed;inset:0;background:rgba(10,25,15,.55);backdrop-filter:blur(3px);z-index:900;align-items:center;justify-content:center;padding:16px}.sb-modal-backdrop.open{display:flex}
.sb-modal{background:#fff;border-radius:16px;box-shadow:0 24px 64px rgba(0,0,0,.22);width:100%;max-width:460px;overflow:hidden}
.sb-modal-top{background:linear-gradient(135deg,#1d4ed8,#2563eb);padding:22px 24px 18px;position:relative;color:#fff}
.sb-modal-top h3{font-size:18px;font-weight:800;margin:0 0 4px;letter-spacing:-.02em}
.sb-modal-top p{font-size:12px;color:rgba(255,255,255,.8);margin:0}
.sb-modal-close{position:absolute;right:14px;top:14px;background:rgba(255,255,255,.15);border:0;border-radius:8px;color:#fff;cursor:pointer;width:32px;height:32px;display:flex;align-items:center;justify-content:center}.sb-modal-close:hover{background:rgba(255,255,255,.28)}
.sb-modal-body{padding:22px 24px 24px}
.sb-pay-row{display:flex;align-items:center;justify-content:space-between;padding:12px 14px;border-radius:10px;background:#f6f9f7;border:1px solid #e4ebe6;margin-bottom:10px}
.sb-pay-row-label{font-size:11px;color:#718078;font-weight:600;margin-bottom:3px}
.sb-pay-row-value{font-size:16px;font-weight:800;color:#183226;letter-spacing:.01em}
.sb-pay-copy{background:#087a48;border:0;border-radius:7px;color:#fff;cursor:pointer;font-size:10px;font-weight:700;padding:6px 10px;white-space:nowrap;transition:background .15s}.sb-pay-copy:hover{background:#075d39}
.sb-pay-copy.copied{background:#059669}
.sb-pay-amount{background:linear-gradient(135deg,#e8f5ee,#d1fae5);border:1px solid #a7f3d0;border-radius:10px;padding:14px;text-align:center;margin-bottom:14px}
.sb-pay-amount span{display:block;font-size:11px;color:#065f46;font-weight:600;margin-bottom:4px}
.sb-pay-amount strong{display:block;font-size:26px;font-weight:900;color:#065f46;letter-spacing:-.02em}
.sb-pay-steps{background:#f8fbf9;border-radius:10px;padding:12px 14px;margin-bottom:14px}
.sb-pay-steps p{font-size:11px;font-weight:700;color:#4a5e51;margin:0 0 8px}
.sb-pay-steps ol{margin:0;padding-left:16px}
.sb-pay-steps li{font-size:12px;color:#52665a;line-height:1.6;margin-bottom:2px}
.sb-pay-contact{font-size:11px;color:#718078;text-align:center;margin:0}
.sb-card{background:#fff;border:1px solid #e4ebe6;border-radius:13px;margin:14px 0;overflow:hidden}.sb-card-head{padding:17px 19px;border-bottom:1px solid #e9efeb}.sb-card-head h2{font-size:16px;margin:0}.sb-card-head p{color:#718078;font-size:12px;margin:5px 0 0}.sb-details{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:1px;background:#e9efeb}.sb-detail{background:#fff;padding:18px}.sb-detail span{display:block;color:#718078;font-size:12px;margin-bottom:7px}.sb-detail strong{font-size:16px}.sb-status{display:inline-flex;padding:5px 10px;border-radius:999px;background:#eef2f0;color:#526158;font-size:12px;font-weight:750;text-transform:capitalize}.sb-status.active{background:#e9f6ed;color:#17653a}.sb-status.expired{background:#fff0ef;color:#9c241b}.sb-note{background:#eaf5ee;border:1px solid #d5e9db;border-radius:10px;color:#315b40;font-size:13px;line-height:1.55;padding:14px 16px;margin:16px 0}.sb-table-wrap{overflow:auto}.sb-table{width:100%;border-collapse:collapse;min-width:740px}.sb-table th,.sb-table td{padding:12px 15px;border-bottom:1px solid #edf1ee;text-align:left;white-space:nowrap;font-size:13px}.sb-table th{background:#fafcfb;color:#718078;font-size:10px;letter-spacing:.06em;text-transform:uppercase}.sb-empty{color:#718078;padding:24px;text-align:center}.sb-badge{display:inline-block;padding:4px 9px;border-radius:999px;background:#eef2f0;color:#526158;font-size:11px;font-weight:700;text-transform:capitalize}.sb-badge.completed,.sb-badge.paid{background:#e9f6ed;color:#17653a}.sb-badge.pending,.sb-badge.sent{background:#fff6dd;color:#8a5b00}.sb-badge.overdue,.sb-badge.failed,.sb-badge.refunded{background:#fff0ef;color:#9c241b}
.sb-plan-spec{padding:18px 20px}.sb-plan-description{color:#586c5f;font-size:13px;line-height:1.6;margin:0 0 18px}.sb-plan-spec h3{font-size:13px;margin:0 0 10px}.sb-plan-limits{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;margin-bottom:18px}.sb-plan-limit{background:#f6f9f7;border:1px solid #e6eee8;border-radius:8px;padding:12px}.sb-plan-limit span{display:block;color:#718078;font-size:11px}.sb-plan-limit strong{display:block;font-size:14px;margin-top:4px}.sb-feature-list{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:8px;list-style:none;margin:0;padding:0}.sb-feature-list li{background:#f2f7f3;border-radius:8px;color:#345342;font-size:13px;line-height:1.45;padding:10px 12px}.sb-no-features{color:#718078;font-size:12px;margin:0}
.sb-tab{background:#f2f7f3;border:1px solid #d3dfd6;border-radius:8px;color:#4a5e51;cursor:pointer;font:700 11px inherit;padding:8px 14px;transition:background .15s}.sb-tab.active{background:#1d4ed8;border-color:#1d4ed8;color:#fff}.sb-tab:hover:not(.active){background:#e4ede6}
@media(max-width:600px){.sb-header h1{font-size:24px}.sb-detail{padding:14px}}
</style>
<div class="page-wrap"><div class="page-content">
<main class="school-billing">
    <header class="sb-header">
        <div class="sb-header-left">
            <div class="sb-eyebrow">School account</div>
            <h1>Billing</h1>
            <p>Subscription details and payment records for <?= $e($school['name'] ?? 'your school') ?>.</p>
        </div>
        <div class="sb-header-actions">
            <?php if (!empty($invoices)): ?>
                <a class="sb-dl-btn" href="/subscription/invoices/<?= (int)$invoices[0]['id'] ?>" target="_blank" rel="noopener">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    Download Invoice
                </a>
            <?php endif; ?>
            <button class="sb-pay-btn" id="sbPayBtn">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2"/><path d="M1 10h22"/></svg>
                Pay Now
            </button>
            <span class="sb-autorenew-badge">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/></svg>
                Auto-renew: <?= $subscription && (int)($subscription['auto_renew'] ?? 0) === 1 ? 'Enabled' : 'Not enabled' ?>
            </span>
        </div>
    </header>

    <?php
        $termlyPrice = round((float)($assignedPlan['price_monthly'] ?? 0) * 3, 2);
        $dueInvoice = null;
        foreach ($invoices as $inv) {
            if (in_array(strtolower((string)($inv['status'] ?? '')), ['sent','pending','overdue'], true)) {
                $dueInvoice = $inv; break;
            }
        }
        $payAmount = $dueInvoice ? (float)$dueInvoice['amount'] : $termlyPrice;
    ?>
    <?php if (!empty($paySuccess)): ?>
    <div style="background:#eaf6ed;border:1px solid #cae8d2;border-radius:10px;color:#17653a;font-size:13px;padding:13px 16px;margin-bottom:14px;display:flex;align-items:center;justify-content:space-between;gap:12px">
        <span>&#10003; <?= $e($paySuccess) ?></span>
        <?php if ($newPayId): ?><a href="/subscription/receipt?id=<?= (int)$newPayId ?>" target="_blank" style="background:#087a48;color:#fff;padding:7px 13px;border-radius:7px;font-size:12px;font-weight:700;text-decoration:none">Download Receipt</a><?php endif; ?>
    </div>
    <?php endif; ?>
    <?php if (!empty($payError)): ?>
    <div style="background:#fff0ef;border:1px solid #f4cfcc;border-radius:10px;color:#9c241b;font-size:13px;padding:13px 16px;margin-bottom:14px"><?= $e($payError) ?></div>
    <?php endif; ?>
    <!-- Pay Modal -->
    <div class="sb-modal-backdrop" id="sbPayModal" role="dialog" aria-modal="true" aria-labelledby="sbPayModalTitle">
        <div class="sb-modal" style="max-width:520px;max-height:90vh;overflow-y:auto">
            <div class="sb-modal-top">
                <button class="sb-modal-close" id="sbPayModalClose" aria-label="Close">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
                <h3 id="sbPayModalTitle">Pay Subscription</h3>
                <p>Choose a payment method below</p>
            </div>
            <div class="sb-modal-body">
                <div class="sb-pay-amount"><span>Amount due</span><strong>KES <?= number_format($payAmount, 2) ?></strong></div>
                <div style="display:flex;gap:6px;margin-bottom:16px">
                    <button class="sb-tab active" data-tab="mpesa">M-Pesa</button>
                    <button class="sb-tab" data-tab="cheque">Cheque</button>
                    <button class="sb-tab" data-tab="bank">Bank Transfer</button>
                </div>
                <div class="sb-tab-panel" id="tab-mpesa">
                    <?php if ($payHasDetails): ?>
                    <div style="background:#f6f9f7;border:1px solid #e4ebe6;border-radius:10px;padding:12px 14px;margin-bottom:12px;font-size:12px">
                        <?php if ($payPaybill !== ''): ?>
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px"><span style="color:#718078">Paybill No.</span><span style="font-weight:800"><?= $e($payPaybill) ?> <button class="sb-pay-copy" data-copy="<?= $e($payPaybill) ?>">Copy</button></span></div>
                        <?php if ($payAccount !== ''): ?><div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px"><span style="color:#718078">Account</span><span style="font-weight:800"><?= $e($payAccount) ?> <button class="sb-pay-copy" data-copy="<?= $e($payAccount) ?>">Copy</button></span></div><?php endif; ?>
                        <?php elseif ($payPhone !== ''): ?>
                        <div style="display:flex;justify-content:space-between;align-items:center"><span style="color:#718078">Send Money To</span><span style="font-weight:800"><?= $e($payPhone) ?> <button class="sb-pay-copy" data-copy="<?= $e($payPhone) ?>">Copy</button></span></div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    <form method="POST" action="/subscription/pay">
                        <input type="hidden" name="csrf_token" value="<?= $e(\E2060\Middleware\CsrfMiddleware::token()) ?>">
                        <input type="hidden" name="payment_method" value="mpesa_manual">
                        <input type="hidden" name="amount" value="<?= $e($payAmount) ?>">
                        <label style="display:block;font-size:11px;font-weight:700;color:#4a5e51;margin-bottom:5px">Paste M-Pesa confirmation SMS *</label>
                        <textarea name="mpesa_message" required rows="3" placeholder="e.g. RFG7H8I9J0 Confirmed. Ksh5,000.00 received from JOHN DOE 254712345678..." style="width:100%;border:1px solid #d3dfd6;border-radius:8px;font:inherit;font-size:12px;padding:9px 10px;resize:vertical;margin-bottom:12px"></textarea>
                        <p style="font-size:10px;color:#718078;margin:0 0 12px">The code, amount and phone are extracted automatically.</p>
                        <button type="submit" class="sb-pay-btn" style="width:100%;justify-content:center">Confirm M-Pesa Payment</button>
                    </form>
                </div>
                <div class="sb-tab-panel" id="tab-cheque" style="display:none">
                    <form method="POST" action="/subscription/pay">
                        <input type="hidden" name="csrf_token" value="<?= $e(\E2060\Middleware\CsrfMiddleware::token()) ?>">
                        <input type="hidden" name="payment_method" value="cheque">
                        <div style="display:grid;gap:10px;margin-bottom:14px">
                            <div><label style="display:block;font-size:11px;font-weight:700;color:#4a5e51;margin-bottom:4px">Amount (KES) *</label><input type="number" name="amount" required min="1" step="0.01" value="<?= $e($payAmount) ?>" style="width:100%;border:1px solid #d3dfd6;border-radius:8px;font:inherit;font-size:12px;padding:9px 10px"></div>
                            <div><label style="display:block;font-size:11px;font-weight:700;color:#4a5e51;margin-bottom:4px">Cheque Number *</label><input type="text" name="cheque_number" required maxlength="100" placeholder="e.g. 001234" style="width:100%;border:1px solid #d3dfd6;border-radius:8px;font:inherit;font-size:12px;padding:9px 10px"></div>
                            <div><label style="display:block;font-size:11px;font-weight:700;color:#4a5e51;margin-bottom:4px">Bank / Sender Name</label><input type="text" name="sender_name" maxlength="200" placeholder="e.g. Equity Bank" style="width:100%;border:1px solid #d3dfd6;border-radius:8px;font:inherit;font-size:12px;padding:9px 10px"></div>
                            <div><label style="display:block;font-size:11px;font-weight:700;color:#4a5e51;margin-bottom:4px">Notes</label><input type="text" name="notes" maxlength="500" placeholder="Optional" style="width:100%;border:1px solid #d3dfd6;border-radius:8px;font:inherit;font-size:12px;padding:9px 10px"></div>
                        </div>
                        <button type="submit" class="sb-pay-btn" style="width:100%;justify-content:center">Submit Cheque Payment</button>
                    </form>
                </div>
                <div class="sb-tab-panel" id="tab-bank" style="display:none">
                    <form method="POST" action="/subscription/pay">
                        <input type="hidden" name="csrf_token" value="<?= $e(\E2060\Middleware\CsrfMiddleware::token()) ?>">
                        <input type="hidden" name="payment_method" value="bank_transfer">
                        <div style="display:grid;gap:10px;margin-bottom:14px">
                            <div><label style="display:block;font-size:11px;font-weight:700;color:#4a5e51;margin-bottom:4px">Amount (KES) *</label><input type="number" name="amount" required min="1" step="0.01" value="<?= $e($payAmount) ?>" style="width:100%;border:1px solid #d3dfd6;border-radius:8px;font:inherit;font-size:12px;padding:9px 10px"></div>
                            <div><label style="display:block;font-size:11px;font-weight:700;color:#4a5e51;margin-bottom:4px">Sender / Bank Name</label><input type="text" name="sender_name" maxlength="200" placeholder="e.g. KCB Bank" style="width:100%;border:1px solid #d3dfd6;border-radius:8px;font:inherit;font-size:12px;padding:9px 10px"></div>
                            <div><label style="display:block;font-size:11px;font-weight:700;color:#4a5e51;margin-bottom:4px">Transaction Reference / Notes</label><input type="text" name="notes" maxlength="500" placeholder="e.g. EFT ref 20250101" style="width:100%;border:1px solid #d3dfd6;border-radius:8px;font:inherit;font-size:12px;padding:9px 10px"></div>
                        </div>
                        <button type="submit" class="sb-pay-btn" style="width:100%;justify-content:center">Submit Bank Transfer</button>
                    </form>
                </div>
                <?php if ($payEmail !== ''): ?><p class="sb-pay-contact" style="margin-top:12px">Questions? Contact <strong><?= $e($payEmail) ?></strong></p><?php endif; ?>
            </div>
        </div>
    </div>

    <section class="sb-card">
        <header class="sb-card-head">
            <h2><?= $planName !== null ? 'Your assigned plan' : 'Plan information unavailable' ?></h2>
            <p>Billing details for this school only.</p>
        </header>
        <div class="sb-details">
            <div class="sb-detail"><span>Plan</span><strong><?= $e($planName ?? 'Contact platform support') ?></strong></div>
            <?php
                $annualPrice = (float)($assignedPlan['price_annually'] ?? $subscription['amount'] ?? 0);
            ?>
            <div class="sb-detail"><span>Termly price</span><strong>KES <?= number_format($termlyPrice, 2) ?></strong></div>
            <?php if ($assignedPlan !== null): ?>
                <div class="sb-detail"><span>Annual price</span><strong>KES <?= number_format($annualPrice, 2) ?></strong></div>
                <?php if ((float)($assignedPlan['setup_fee'] ?? 0) > 0): ?>
                    <div class="sb-detail"><span>One-time setup fee</span><strong>KES <?= number_format((float)$assignedPlan['setup_fee'], 2) ?></strong></div>
                <?php endif; ?>
            <?php endif; ?>
            <div class="sb-detail"><span>Subscription status</span><span class="sb-status <?= $e($status) ?>"><?= $e($subscription ? $status : 'plan assigned') ?></span></div>
            <div class="sb-detail"><span>Billing cycle</span><strong><?= $e($subscription ? ucfirst((string)($subscription['billing_cycle'] ?? 'Not set')) : 'Termly') ?></strong></div>
            <div class="sb-detail"><span>Current term</span><strong><?= $subscription ? $e($subscription['starts_at'] . ' – ' . $subscription['expires_at']) : 'Not set' ?></strong></div>

        </div>
        <?php if ($assignedPlan !== null): ?>
            <div class="sb-plan-spec">
                <?php if (trim((string)($assignedPlan['description'] ?? '')) !== ''): ?>
                    <p class="sb-plan-description"><?= $e($assignedPlan['description']) ?></p>
                <?php endif; ?>
                <h3>Plan limits</h3>
                <div class="sb-plan-limits">
                    <div class="sb-plan-limit"><span>Maximum students</span><strong><?= number_format((int)($assignedPlan['max_students'] ?? 0)) ?></strong></div>
                    <div class="sb-plan-limit"><span>Maximum users</span><strong><?= number_format((int)($assignedPlan['max_users'] ?? 0)) ?></strong></div>
                    <div class="sb-plan-limit"><span>Storage</span><strong><?= number_format((int)($assignedPlan['max_storage_gb'] ?? 0)) ?> GB</strong></div>
                </div>
                <h3>Included features</h3>
                <?php if ($planFeatures !== []): ?>
                    <ul class="sb-feature-list">
                        <?php foreach ($planFeatures as $feature): ?>
                            <li><?= $e($feature) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="sb-no-features">No features have been configured for this plan.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

    <div class="sb-note">Invoices are issued by the platform administrator. Contact them to change your plan or request an invoice.</div>

    <section class="sb-card">
        <header class="sb-card-head"><h2>Invoices</h2><p>Open, paid, and past-due invoices for your school.</p></header>
        <?php if ($invoices === []): ?>
            <p class="sb-empty">No invoices have been issued to this school yet.</p>
        <?php else: ?>
            <div class="sb-table-wrap"><table class="sb-table">
                <thead><tr><th>Invoice</th><th>Plan</th><th>Issued</th><th>Due</th><th>Amount</th><th>Status</th><th>Document</th></tr></thead>
                <tbody>
                <?php foreach ($invoices as $invoice): ?>
                    <?php
                        $invoiceStatus = strtolower((string)($invoice['display_status'] ?? $invoice['status'] ?? 'unknown'));
                        $invoiceStatusClass = in_array($invoiceStatus, ['sent', 'paid', 'overdue', 'draft', 'cancelled'], true)
                            ? $invoiceStatus
                            : 'unknown';
                    ?>
                    <tr>
                        <td><strong><?= $e($invoice['invoice_number']) ?></strong></td>
                        <td><?= $e($invoice['plan_name'] ?? '—') ?></td>
                        <td><?= $e(date('d M Y', strtotime((string)$invoice['created_at']))) ?></td>
                        <td><?= $e(date('d M Y', strtotime((string)$invoice['due_date']))) ?></td>
                        <td><strong><?= $e($invoice['currency'] ?? 'KES') ?> <?= number_format((float)$invoice['amount'], 2) ?></strong></td>
                        <td><span class="sb-badge <?= $e($invoiceStatusClass) ?>"><?= $e($invoiceStatus) ?></span></td>
                        <td><a href="/subscription/invoices/<?= (int)$invoice['id'] ?>" target="_blank" rel="noopener">View / Print</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </section>

    <section class="sb-card">
        <header class="sb-card-head"><h2>Subscription payment history</h2><p>Recorded platform subscription payments for this school.</p></header>
        <?php if ($payments === []): ?>
            <p class="sb-empty">No subscription payments have been recorded yet.</p>
        <?php else: ?>
            <div class="sb-table-wrap"><table class="sb-table">
                <thead><tr><th>Date</th><th>Amount</th><th>Method</th><th>Reference</th><th>Phone / Cheque</th><th>Status</th><th>Receipt</th></tr></thead>
                <tbody>
                <?php foreach ($payments as $payment): ?>
                    <?php
                        $paymentStatus = strtolower((string)($payment['status'] ?? 'unknown'));
                        $statusClass = in_array($paymentStatus, ['pending', 'completed', 'failed', 'refunded'], true) ? $paymentStatus : 'unknown';
                        $paidAt = $payment['paid_at'] ?? $payment['created_at'] ?? null;
                        $paidTimestamp = $paidAt ? strtotime((string)$paidAt) : false;
                        $ref = $payment['mpesa_code'] ?? $payment['cheque_number'] ?? $payment['notes'] ?? '—';
                        $secondary = $payment['mpesa_phone'] ?? $payment['sender_name'] ?? '—';
                    ?>
                    <tr>
                        <td><?= $paidTimestamp !== false ? $e(date('d M Y, H:i', $paidTimestamp)) : '—' ?></td>
                        <td><strong><?= $e($payment['currency'] ?? 'KES') ?> <?= number_format((float)($payment['amount'] ?? 0), 2) ?></strong></td>
                        <td><?= $e(ucwords(str_replace('_', ' ', (string)($payment['payment_method'] ?? '—')))) ?></td>
                        <td><?= $e($ref) ?></td>
                        <td><?= $e($secondary) ?></td>
                        <td><span class="sb-badge <?= $e($statusClass) ?>"><?= $e($paymentStatus) ?></span></td>
                        <td><a href="/subscription/receipt?id=<?= (int)$payment['id'] ?>" target="_blank" rel="noopener" style="color:#087a48;font-weight:700;font-size:12px">Download</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </section>
</main>
</div></div>
<script>
(function(){
    // modal open/close
    const btn = document.getElementById('sbPayBtn');
    const modal = document.getElementById('sbPayModal');
    const close = document.getElementById('sbPayModalClose');
    function open(){ modal.classList.add('open'); document.body.style.overflow='hidden'; close.focus(); }
    function shut(){ modal.classList.remove('open'); document.body.style.overflow=''; }
    btn.addEventListener('click', open);
    close.addEventListener('click', shut);
    modal.addEventListener('click', e=>{ if(e.target===modal) shut(); });
    document.addEventListener('keydown', e=>{ if(e.key==='Escape') shut(); });
    // tab switching
    document.querySelectorAll('.sb-tab').forEach(tab=>{
        tab.addEventListener('click', ()=>{
            document.querySelectorAll('.sb-tab').forEach(t=>t.classList.remove('active'));
            document.querySelectorAll('.sb-tab-panel').forEach(p=>p.style.display='none');
            tab.classList.add('active');
            const panel = document.getElementById('tab-'+tab.dataset.tab);
            if(panel) panel.style.display='block';
        });
    });
    // copy buttons
    document.querySelectorAll('.sb-pay-copy').forEach(b=>{
        b.addEventListener('click', ()=>{
            navigator.clipboard.writeText(b.dataset.copy).then(()=>{
                const orig = b.textContent;
                b.textContent='Copied!';
                b.classList.add('copied');
                setTimeout(()=>{ b.textContent=orig; b.classList.remove('copied'); }, 2000);
            });
        });
    });
})();
</script>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
