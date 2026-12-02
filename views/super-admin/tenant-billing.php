<?php
$school = $school ?? [];
$subscription = $subscription ?? null;
$invoices = $invoices ?? [];
$payments = $payments ?? [];
$paymentDue = (bool)($paymentDue ?? false);
$h = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$kes = static fn($value): string => 'KES ' . number_format((float)$value, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $h($title ?? 'School Billing') ?></title>
    <?php require __DIR__ . '/partials/layout-styles.php'; ?>
    <style>
        .tenant-billing{width:100%;max-width:1180px;margin:0 auto}
        .tenant-billing-header{display:flex;align-items:flex-end;justify-content:space-between;gap:14px;margin-bottom:16px}
        .tenant-billing-header h1{margin:4px 0;color:#20342a;font-size:23px}
        .tenant-billing-header p{margin:0;color:#718078;font-size:12px}
        .tenant-billing-eyebrow{color:#087a48;font-size:10px;font-weight:800;letter-spacing:.1em;text-transform:uppercase}
        .tenant-billing-back{display:inline-flex;align-items:center;min-height:36px;padding:0 12px;border:1px solid #dbe6de;border-radius:8px;background:#fff;color:#315b40;font-size:12px;font-weight:700;text-decoration:none}
        .tenant-billing-back:hover{background:#f6faf7}
        .tenant-billing-note{margin-bottom:14px;padding:11px 13px;border:1px solid #dcebe1;border-radius:9px;background:#f6faf7;color:#52665a;font-size:11px;line-height:1.5}
        .tenant-billing-note.due{border-color:#f4cfcc;background:#fff0ef;color:#9c241b}
        .tenant-billing-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px;margin-bottom:14px}
        .tenant-billing-stat,.tenant-billing-card{overflow:hidden;border:1px solid #e4ebe6;border-radius:10px;background:#fff;box-shadow:0 3px 12px rgba(20,52,36,.04)}
        .tenant-billing-stat{padding:13px 15px}
        .tenant-billing-stat span{display:block;color:#718078;font-size:10px;font-weight:700;text-transform:uppercase}
        .tenant-billing-stat strong{display:block;margin-top:5px;color:#20342a;font-size:15px}
        .tenant-billing-card{margin-bottom:14px}
        .tenant-billing-card header{padding:13px 15px;border-bottom:1px solid #edf1ee}
        .tenant-billing-card h2{margin:0;color:#20342a;font-size:14px}
        .tenant-billing-card p{margin:4px 0 0;color:#718078;font-size:10px}
        .tenant-billing-table-wrap{overflow-x:auto}
        .tenant-billing-table{width:100%;border-collapse:collapse}
        .tenant-billing-table th{padding:9px 11px;background:#f8fbf9;color:#718078;font-size:9px;font-weight:750;letter-spacing:.05em;text-align:left;text-transform:uppercase;white-space:nowrap}
        .tenant-billing-table td{padding:10px 11px;border-top:1px solid #edf1ee;color:#43564a;font-size:11px;vertical-align:middle}
        .tenant-billing-table td strong{color:#20342a}
        .tenant-billing-status{display:inline-flex;padding:4px 8px;border-radius:999px;background:#f1f5f2;color:#5f6b63;font-size:9px;font-weight:750;text-transform:capitalize;white-space:nowrap}
        .tenant-billing-status.paid,.tenant-billing-status.completed{background:#e9f6ed;color:#17653a}
        .tenant-billing-status.sent,.tenant-billing-status.overdue,.tenant-billing-status.pending{background:#fff6dd;color:#8a5b00}
        .tenant-billing-status.failed,.tenant-billing-status.cancelled,.tenant-billing-status.refunded{background:#fff0ef;color:#9c241b}
        .tenant-billing-empty{padding:22px 14px;color:#718078;font-size:11px;text-align:center}
        @media(max-width:700px){.tenant-billing-header{align-items:flex-start;flex-direction:column}.tenant-billing-header h1{font-size:20px}}
    </style>
</head>
<body>
    <?php require __DIR__ . '/partials/layout-start.php'; ?>
    <div class="platform-content-area">
        <main class="tenant-billing">
            <header class="tenant-billing-header">
                <div>
                    <div class="tenant-billing-eyebrow">Read-only platform view</div>
                    <h1><?= $h($school['name'] ?? 'School billing') ?></h1>
                    <p><?= $h($school['slug'] ?? '') ?> · Billing details shared with the school subscription page.</p>
                </div>
                <a class="tenant-billing-back" href="/super-admin/billing">Back to platform billing</a>
            </header>

            <?php if ($paymentDue): ?>
                <div class="tenant-billing-note due" role="status">This school has an issued invoice that is still unpaid. Mark it paid from the platform billing page after payment is confirmed.</div>
            <?php else: ?>
                <div class="tenant-billing-note" role="status">No issued unpaid invoice is currently due for this school.</div>
            <?php endif; ?>

            <div class="tenant-billing-grid">
                <section class="tenant-billing-stat"><span>Assigned plan</span><strong><?= $h($subscription['plan_name'] ?? $school['plan'] ?? 'Not available') ?></strong></section>
                <section class="tenant-billing-stat"><span>Subscription status</span><strong><?= $subscription ? ((int)($subscription['is_active'] ?? 0) === 1 ? 'Active' : 'Inactive') : 'No subscription' ?></strong></section>
                <section class="tenant-billing-stat"><span>Billing cycle</span><strong><?= $h($subscription ? ucfirst((string)($subscription['billing_cycle'] ?? '')) : '—') ?></strong></section>
                <section class="tenant-billing-stat"><span>Subscription expires</span><strong><?= $h($subscription['expires_at'] ?? '—') ?></strong></section>
            </div>

            <section class="tenant-billing-card">
                <header><h2>Invoices</h2><p>Live invoice status shared with the school’s subscription page.</p></header>
                <?php if ($invoices === []): ?>
                    <div class="tenant-billing-empty">No invoices have been issued to this school.</div>
                <?php else: ?>
                    <div class="tenant-billing-table-wrap"><table class="tenant-billing-table">
                        <thead><tr><th>Invoice</th><th>Plan</th><th>Issued</th><th>Due</th><th>Amount</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($invoices as $invoice): ?>
                            <?php $status = strtolower((string)($invoice['display_status'] ?? $invoice['status'] ?? 'unknown')); ?>
                            <tr>
                                <td><strong><?= $h($invoice['invoice_number'] ?? '—') ?></strong></td>
                                <td><?= $h($invoice['plan_name'] ?? '—') ?></td>
                                <td><?= $h($invoice['created_at'] ?? '—') ?></td>
                                <td><?= $h($invoice['due_date'] ?? '—') ?></td>
                                <td><strong><?= $h($invoice['currency'] ?? 'KES') ?> <?= number_format((float)($invoice['amount'] ?? 0), 2) ?></strong></td>
                                <td><span class="tenant-billing-status <?= $h($status) ?>"><?= $h($status) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table></div>
                <?php endif; ?>
            </section>

            <section class="tenant-billing-card">
                <header><h2>Payment history</h2><p>Payments recorded by the school or by the platform administrator.</p></header>
                <?php if ($payments === []): ?>
                    <div class="tenant-billing-empty">No payments have been recorded for this school.</div>
                <?php else: ?>
                    <div class="tenant-billing-table-wrap"><table class="tenant-billing-table">
                        <thead><tr><th>Date</th><th>Amount</th><th>Method</th><th>Reference / note</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($payments as $payment): ?>
                            <?php
                                $status = strtolower((string)($payment['status'] ?? 'unknown'));
                                $paymentDate = $payment['paid_at'] ?? $payment['created_at'] ?? '—';
                                $reference = $payment['mpesa_code'] ?? $payment['cheque_number'] ?? $payment['notes'] ?? $payment['sender_name'] ?? '—';
                            ?>
                            <tr>
                                <td><?= $h($paymentDate) ?></td>
                                <td><strong><?= $h($payment['currency'] ?? 'KES') ?> <?= number_format((float)($payment['amount'] ?? 0), 2) ?></strong></td>
                                <td><?= $h(ucwords(str_replace('_', ' ', (string)($payment['payment_method'] ?? '—')))) ?></td>
                                <td><?= $h($reference) ?></td>
                                <td><span class="tenant-billing-status <?= $h($status) ?>"><?= $h($status) ?></span></td>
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
