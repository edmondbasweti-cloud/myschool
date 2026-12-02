<?php
$payments = $payments ?? [];
$invoices = $invoices ?? [];
$subscriptions = $subscriptions ?? [];
$summary = $summary ?? [];
$tenants = $tenants ?? [];
$invoiceDueDays = $invoiceDueDays ?? 7;
$phone = $_ENV['MPESA_PHONE'] ?? '0114733232';
$h = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$kes = static fn($value): string => 'KES ' . number_format((float)$value, 2);
$mpesaSettings = (new \E2060\Services\BillingMpesaService(new \E2060\Services\BillingService()))->getPublicSettings();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $h($title ?? 'Billing & Payments') ?></title>
    <?php require __DIR__ . '/partials/layout-styles.php'; ?>
    <style>
        * { box-sizing: border-box; }
        .billing-dashboard { width: 100%; max-width: 1440px; margin: 0 auto; }
        .billing-header { display:flex; align-items:flex-end; justify-content:space-between; gap:16px; margin-bottom:18px; }
        .billing-eyebrow { color:#087a48; font-size:10px; font-weight:800; letter-spacing:.12em; text-transform:uppercase; }
        .billing-header h1 { margin:4px 0 3px; color:#20342a; font-size:24px; letter-spacing:-.03em; }
        .billing-header p { margin:0; color:#718078; font-size:12px; }
        .billing-btn { display:inline-flex; align-items:center; justify-content:center; min-height:36px; padding:0 13px; border:1px solid transparent; border-radius:8px; background:#087a48; color:#fff; font-size:12px; font-weight:700; text-decoration:none; cursor:pointer; white-space:nowrap; }
        .billing-btn:hover { background:#075d39; color:#fff; }
        .billing-btn-secondary { border-color:#dbe6de; background:#fff; color:#315b40; }
        .billing-btn-secondary:hover { background:#f6faf7; color:#20342a; }
        .billing-kpis { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:10px; margin-bottom:16px; }
        .billing-kpi { min-width:0; padding:14px 15px; border:1px solid #e4ebe6; border-radius:11px; background:#fff; box-shadow:0 3px 12px rgba(20,52,36,.045); }
        .billing-kpi-label { display:block; min-height:28px; color:#718078; font-size:10px; font-weight:700; letter-spacing:.045em; line-height:1.35; text-transform:uppercase; }
        .billing-kpi-value { display:block; margin-top:5px; color:#20342a; font-size:21px; font-weight:750; letter-spacing:-.025em; overflow-wrap:anywhere; }
        .billing-kpi:nth-child(1) .billing-kpi-value { color:#087a48; }
        .billing-kpi:nth-child(3) .billing-kpi-value { color:#16734a; }
        .billing-kpi:nth-child(4) .billing-kpi-value { color:#a66a0a; }
        .billing-actions { display:grid; grid-template-columns:minmax(0,1.15fr) minmax(0,.85fr); gap:13px; align-items:start; margin-bottom:14px; }
        .billing-card { min-width:0; overflow:hidden; border:1px solid #e4ebe6; border-radius:11px; background:#fff; box-shadow:0 3px 12px rgba(20,52,36,.045); }
        .billing-card-header { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; padding:15px 17px 12px; border-bottom:1px solid #edf1ee; }
        .billing-card-header h2 { margin:0; color:#20342a; font-size:14px; font-weight:750; }
        .billing-card-header p { margin:4px 0 0; color:#718078; font-size:10px; line-height:1.5; }
        .billing-card-body { padding:15px 17px 17px; }
        .invoice-batch { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:11px 12px; border:1px solid #dcebe1; border-radius:9px; background:#f6faf7; }
        .invoice-batch strong { display:block; color:#244334; font-size:11px; }
        .invoice-batch p { margin:4px 0 0; color:#718078; font-size:10px; line-height:1.45; }
        .invoice-batch form { flex:0 0 auto; }
        .billing-divider { height:1px; margin:14px 0; background:#edf1ee; }
        .billing-fields { display:grid; grid-template-columns:minmax(0,1fr) 145px; gap:10px; align-items:end; }
        .billing-field label { display:block; margin:0 0 5px; color:#43564a; font-size:10px; font-weight:700; }
        .billing-field input,.billing-field select,.billing-field textarea { display:block; width:100%; min-height:38px; padding:8px 10px; border:1px solid #d3dfd6; border-radius:7px; background:#fff; color:#20342a; font:inherit; font-size:12px; }
        .billing-field textarea { min-height:92px; resize:vertical; line-height:1.5; }
        .billing-field input:focus,.billing-field select:focus,.billing-field textarea:focus { border-color:#70b58b; outline:3px solid rgba(8,122,72,.1); }
        .billing-form-submit { margin-top:11px; }
        .mpesa-note { margin-bottom:12px; padding:10px 11px; border:1px solid #dcebe1; border-radius:8px; background:#f6faf7; color:#52665a; font-size:10px; line-height:1.5; }
        .mpesa-note strong { color:#075d39; }
        .mpesa-example { margin-top:5px; color:#718078; }
        .billing-notice { margin-bottom:12px; padding:10px 12px; border:1px solid #cae8d2; border-radius:8px; background:#eaf6ed; color:#17653a; font-size:11px; line-height:1.45; }
        .billing-notice.error { border-color:#f4cfcc; background:#fff0ef; color:#9c241b; }
        .billing-table-card { margin-bottom:14px; }
        .billing-table-wrap { overflow-x:auto; }
        .billing-table { width:100%; border-collapse:collapse; }
        .billing-table th { padding:9px 11px; background:#f8fbf9; color:#718078; font-size:9px; font-weight:750; letter-spacing:.06em; text-align:left; text-transform:uppercase; white-space:nowrap; }
        .billing-table td { padding:10px 11px; border-top:1px solid #edf1ee; color:#43564a; font-size:11px; vertical-align:middle; }
        .billing-table td strong { color:#20342a; }
        .billing-school-name { display:block; color:#20342a; font-size:11px; font-weight:700; }
        .billing-school-slug { display:block; margin-top:2px; color:#87928b; font-size:9px; }
        .billing-status { display:inline-flex; align-items:center; border-radius:999px; padding:4px 8px; font-size:9px; font-weight:750; line-height:1; text-transform:capitalize; white-space:nowrap; }
        .billing-status-success { background:#e9f6ed; color:#17653a; }
        .billing-status-pending { background:#fff6dd; color:#8a5b00; }
        .billing-status-danger { background:#fff0ef; color:#9c241b; }
        .billing-status-neutral { background:#f1f5f2; color:#5f6b63; }
        .billing-btn-paid { border-color:#087a48; background:#087a48; }
        .billing-btn-paid:hover { border-color:#075d39; background:#075d39; }
        .billing-empty { padding:25px 14px; color:#718078; font-size:11px; text-align:center; }
        @media (max-width:1150px) { .billing-kpis { grid-template-columns:repeat(3,minmax(0,1fr)); } .billing-actions { grid-template-columns:1fr; } }
        @media (max-width:700px) {
            .billing-header { align-items:flex-start; flex-direction:column; }
            .billing-header h1 { font-size:21px; }
            .billing-kpis { grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; }
            .billing-kpi { padding:11px 12px; }
            .billing-kpi-value { font-size:19px; }
            .billing-card-header,.billing-card-body { padding-left:13px; padding-right:13px; }
            .billing-fields { grid-template-columns:1fr; }
            .invoice-batch { align-items:flex-start; flex-direction:column; }
            .invoice-batch form,.invoice-batch .billing-btn { width:100%; }
        }
    </style>
</head>
<body>
    <?php require __DIR__ . '/partials/layout-start.php'; ?>

    <div class="platform-content-area">
        <main class="billing-dashboard">
            <header class="billing-header">
                <div>
                    <div class="billing-eyebrow">Platform finance</div>
                    <h1>Billing &amp; Payments</h1>
                    <p>Manage school invoices, review subscriptions, and track recorded payments.</p>
                </div>
                <a class="billing-btn billing-btn-secondary" href="/super-admin/plans">Manage plans</a>
            </header>

            <?php if (!empty($success)): ?><div class="billing-notice" role="status"><?= $h($success) ?></div><?php endif; ?>
            <?php if (!empty($error)): ?><div class="billing-notice error" role="alert"><?= $h($error) ?></div><?php endif; ?>

            <div class="billing-kpis">
                <section class="billing-kpi"><span class="billing-kpi-label">Active subscriptions</span><strong class="billing-kpi-value"><?= number_format((int)($summary['active_subscriptions'] ?? 0)) ?></strong></section>
                <section class="billing-kpi"><span class="billing-kpi-label">Expired subscriptions</span><strong class="billing-kpi-value"><?= number_format((int)($summary['expired_subscriptions'] ?? 0)) ?></strong></section>
                <section class="billing-kpi"><span class="billing-kpi-label">Collected payments</span><strong class="billing-kpi-value"><?= $h($kes($summary['collected_amount'] ?? 0)) ?></strong></section>
                <section class="billing-kpi"><span class="billing-kpi-label">Pending payments</span><strong class="billing-kpi-value"><?= number_format((int)($summary['pending_payments'] ?? 0)) ?></strong></section>
                <section class="billing-kpi"><span class="billing-kpi-label">Payments recorded</span><strong class="billing-kpi-value"><?= number_format((int)($summary['total_payments'] ?? 0)) ?></strong></section>
            </div>

            <div class="billing-actions">
                <section class="billing-card">
                    <div class="billing-card-header">
                        <div><h2>Invoice management</h2><p>Issue an invoice for one school or generate missing invoices in a batch.</p></div>
                    </div>
                    <div class="billing-card-body">
                        <div class="invoice-batch">
                            <div>
                                <strong>Generate missing invoices</strong>
                                <p>Creates invoices for paid assigned plans that do not already have one. Free and trial plans are skipped.</p>
                            </div>
                            <form method="POST" action="/super-admin/billing/issue-missing-invoices">
                                <input type="hidden" name="csrf_token" value="<?= $h(\E2060\Middleware\CsrfMiddleware::token()) ?>">
                                <button type="submit" class="billing-btn">Generate invoices</button>
                            </form>
                        </div>

                        <div class="billing-divider"></div>
                        <form method="POST" action="/super-admin/billing/issue-invoice">
                            <input type="hidden" name="csrf_token" value="<?= $h(\E2060\Middleware\CsrfMiddleware::token()) ?>">
                            <div class="billing-fields">
                                <div class="billing-field">
                                    <label for="invoice_tenant_id">School</label>
                                    <select id="invoice_tenant_id" name="tenant_id" required>
                                        <option value="">Select a school</option>
                                        <?php foreach ($tenants as $tenant): ?>
                                        <option value="<?= (int)$tenant['id'] ?>"><?= $h($tenant['name']) ?> — <?= $h(ucwords(str_replace('_', ' ', (string)($tenant['plan'] ?? 'unknown')))) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="billing-field">
                                    <label for="invoice_due_days">Due in days</label>
                                    <input id="invoice_due_days" name="due_days" type="number" min="1" max="90" value="<?= (int)$invoiceDueDays ?>" required>
                                </div>
                            </div>
                            <button type="submit" class="billing-btn billing-form-submit">Issue school invoice</button>
                        </form>
                    </div>
                </section>

                <section class="billing-card">
                    <div class="billing-card-header">
                        <div><h2>Record an M-Pesa payment</h2><p>Match a confirmed payment to the school that sent it.</p></div>
                    </div>
                    <div class="billing-card-body">
                        <div class="mpesa-note">
                            Send payment to Till/Paybill <strong><?= $h($phone) ?></strong>. Paste the complete confirmation SMS so the payment reference and sender can be recorded.
                            <div class="mpesa-example">Example: “RFG7H8I9J0 Confirmed. Ksh5,000.00 received from JOHN DOE...”</div>
                        </div>
                        <form method="POST" action="/super-admin/billing/record-payment">
                            <input type="hidden" name="csrf_token" value="<?= $h(\E2060\Middleware\CsrfMiddleware::token()) ?>">
                            <div class="billing-field">
                                <label for="payment_tenant_id">School</label>
                                <select id="payment_tenant_id" name="tenant_id" required>
                                    <option value="">Select a school</option>
                                    <?php foreach ($tenants as $tenant): ?>
                                    <option value="<?= (int)$tenant['id'] ?>"><?= $h($tenant['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="billing-field" style="margin-top:11px;">
                                <label for="mpesa_message">M-Pesa confirmation SMS</label>
                                <textarea id="mpesa_message" name="mpesa_message" rows="3" required placeholder="Paste the full M-Pesa confirmation SMS"></textarea>
                            </div>
                            <button type="submit" class="billing-btn billing-form-submit">Record payment</button>
                        </form>
                    </div>
                </section>
            </div>

            <section class="billing-card billing-table-card">
                <div class="billing-card-header">
                    <div><h2>School invoices</h2><p>Mark received offline payments as paid. Each action records a manual payment and extends the subscription.</p></div>
                    <span class="billing-status billing-status-neutral"><?= number_format(count($invoices)) ?> shown</span>
                </div>
                <?php if (empty($invoices)): ?>
                    <div class="billing-empty">No invoices have been issued yet.</div>
                <?php else: ?>
                    <div class="billing-table-wrap"><table class="billing-table">
                        <thead><tr><th>Invoice</th><th>School</th><th>Plan</th><th>Due date</th><th>Amount</th><th>Status</th><th>Actions</th></tr></thead>
                        <tbody>
                        <?php foreach ($invoices as $invoice): ?>
                            <?php
                                $invoiceStatus = strtolower((string)($invoice['display_status'] ?? $invoice['status'] ?? 'unknown'));
                                $invoiceStatusClass = match ($invoiceStatus) {
                                    'paid' => 'success',
                                    'sent', 'overdue' => 'pending',
                                    'cancelled' => 'danger',
                                    default => 'neutral',
                                };
                                $canMarkPaid = in_array($invoiceStatus, ['sent', 'overdue'], true);
                            ?>
                            <tr>
                                <td><strong><?= $h($invoice['invoice_number'] ?? '—') ?></strong></td>
                                <td><span class="billing-school-name"><?= $h($invoice['school_name'] ?? 'N/A') ?></span><span class="billing-school-slug"><?= $h($invoice['slug'] ?? '') ?></span></td>
                                <td><?= $h($invoice['plan_name'] ?? '—') ?></td>
                                <td><?= $h($invoice['due_date'] ?? '—') ?></td>
                                <td><strong><?= $h($kes($invoice['amount'] ?? 0)) ?></strong></td>
                                <td><span class="billing-status billing-status-<?= $invoiceStatusClass ?>"><?= $h($invoiceStatus) ?></span></td>
                                <td>
                                    <a class="billing-btn billing-btn-secondary" href="/super-admin/billing/tenants/<?= (int)$invoice['tenant_id'] ?>">View billing</a>
                                    <?php if ($canMarkPaid): ?>
                                    <form method="POST" action="/super-admin/billing/mark-paid" onsubmit="return confirm('Confirm payment received? This records a manual payment and extends the subscription.');">
                                        <input type="hidden" name="csrf_token" value="<?= $h(\E2060\Middleware\CsrfMiddleware::token()) ?>">
                                        <input type="hidden" name="invoice_id" value="<?= (int)$invoice['id'] ?>">
                                        <button type="submit" class="billing-btn billing-btn-paid">Mark paid</button>
                                    </form>
                                    <?php else: ?>
                                    <span class="billing-status billing-status-neutral">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table></div>
                <?php endif; ?>
            </section>

            <section class="billing-card billing-table-card">
                <div class="billing-card-header">
                    <div><h2>Recent payments</h2><p>Up to 100 newest transactions across all statuses.</p></div>
                    <span class="billing-status billing-status-neutral"><?= number_format(count($payments)) ?> shown</span>
                </div>
                <?php if (empty($payments)): ?>
                    <div class="billing-empty">No payments have been recorded yet.</div>
                <?php else: ?>
                    <div class="billing-table-wrap"><table class="billing-table">
                        <thead><tr><th>Date</th><th>School</th><th>Plan</th><th>Method</th><th>Amount</th><th>Reference / note</th><th>Phone / sender</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($payments as $payment): ?>
                            <?php
                                $status = strtolower((string)($payment['status'] ?? 'unknown'));
                                $statusClass = match ($status) {
                                    'completed' => 'success',
                                    'pending' => 'pending',
                                    'failed', 'refunded' => 'danger',
                                    default => 'neutral',
                                };
                                $paymentDate = $payment['paid_at'] ?? $payment['created_at'] ?? null;
                                $paymentReference = $payment['mpesa_code'] ?? $payment['cheque_number'] ?? $payment['notes'] ?? '—';
                                $paymentContact = $payment['mpesa_phone'] ?? $payment['sender_name'] ?? '—';
                            ?>
                            <tr>
                                <td><?= $paymentDate ? $h(date('d M Y, H:i', strtotime((string)$paymentDate))) : '—' ?></td>
                                <td><span class="billing-school-name"><?= $h($payment['school_name'] ?? 'N/A') ?></span><span class="billing-school-slug"><?= $h($payment['slug'] ?? '') ?></span></td>
                                <td><?= $h($payment['plan_name'] ?? '—') ?></td>
                                <td><?= $h(ucwords(str_replace('_', ' ', (string)($payment['payment_method'] ?? '—')))) ?></td>
                                <td><strong><?= $h($payment['currency'] ?? 'KES') ?> <?= number_format((float)($payment['amount'] ?? 0), 2) ?></strong></td>
                                <td><code><?= $h($paymentReference) ?></code></td>
                                <td><?= $h($paymentContact) ?></td>
                                <td><span class="billing-status billing-status-<?= $statusClass ?>"><?= $h($status) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table></div>
                <?php endif; ?>
            </section>

            <section class="billing-card billing-table-card">
                <div class="billing-card-header">
                    <div><h2>School subscriptions</h2><p>Current plan, billing cycle, amount, and subscription period.</p></div>
                    <span class="billing-status billing-status-neutral"><?= number_format(count($subscriptions)) ?> total</span>
                </div>
                <?php if (empty($subscriptions)): ?>
                    <div class="billing-empty">No subscriptions have been created yet.</div>
                <?php else: ?>
                    <div class="billing-table-wrap"><table class="billing-table">
                        <thead><tr><th>School</th><th>Plan</th><th>Cycle</th><th>Amount</th><th>Starts</th><th>Expires</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($subscriptions as $subscription): ?>
                            <?php
                                $isActive = (int)($subscription['is_active'] ?? 0) === 1;
                                $expiresAt = strtotime((string)($subscription['expires_at'] ?? ''));
                                $isExpired = $expiresAt !== false && $expiresAt < strtotime('today');
                                $status = !$isActive ? 'inactive' : ($isExpired ? 'expired' : 'active');
                                $statusClass = $status === 'active' ? 'success' : ($status === 'expired' ? 'pending' : 'neutral');
                            ?>
                            <tr>
                                <td><span class="billing-school-name"><?= $h($subscription['school_name'] ?? 'N/A') ?></span><span class="billing-school-slug"><?= $h($subscription['slug'] ?? '') ?></span></td>
                                <td><?= $h($subscription['plan_name'] ?? '—') ?></td>
                                <td><?= $h(ucfirst((string)($subscription['billing_cycle'] ?? '—'))) ?></td>
                                <td><strong><?= $h($kes($subscription['amount'] ?? 0)) ?></strong></td>
                                <td><?= $h($subscription['starts_at'] ?? '—') ?></td>
                                <td><?= $h($subscription['expires_at'] ?? '—') ?></td>
                                <td><span class="billing-status billing-status-<?= $statusClass ?>"><?= $h($status) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table></div>
                <?php endif; ?>
            </section>
        </main>
    </div>
    <?php require __DIR__ . '/partials/layout-end.php'; ?>
</body>
</html>
