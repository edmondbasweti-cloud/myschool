<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$statusLabel = $invoice['status'] === 'Partial' ? 'Partially Paid' : $invoice['status'];
$statusColor = match ($invoice['status']) {
    'Paid' => ['#e5f6ec', '#167445'],
    'Partial', 'Partially Paid' => ['#fff6df', '#8a5b08'],
    'Overdue' => ['#fee9e7', '#9c3025'],
    'Cancelled' => ['#edf0ee', '#5a6c61'],
    default => ['#fff0ed', '#a44224'],
};
$mpesaPaybill = trim((string)($mpesaPaybill ?? ''));
?>
<style>
    .finance-page{--green:#087a48;--ink:#19392c;--muted:#718078;--line:#e4ece7;width:100%;max-width:none;margin:0;color:var(--ink)}.finance-page *{box-sizing:border-box}
    .fin-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;margin-bottom:1rem;flex-wrap:wrap}.fin-head h1{font-size:1.55rem;margin:0;color:#17382a}.fin-head p{margin:.35rem 0 0;color:var(--muted);font-size:.84rem}
    .fin-nav{display:flex;gap:.45rem;flex-wrap:wrap}.fin-btn{display:inline-flex;align-items:center;justify-content:center;border:1px solid var(--line);border-radius:8px;padding:.56rem .8rem;background:#fff;color:#355448;text-decoration:none;font-size:.79rem;font-weight:700;cursor:pointer}.fin-btn.primary{background:var(--green);border-color:var(--green);color:#fff}.fin-btn.danger{background:#a83d2d;border-color:#a83d2d;color:#fff}
    .fin-alert{padding:.72rem .9rem;border-radius:8px;margin:.7rem 0 1rem;font-size:.83rem}.fin-alert.success{background:#e8f6ec;color:#17633b}.fin-alert.error{background:#fff1eb;color:#9a3e18}
    .fin-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.75rem;margin-bottom:1rem}.fin-kpi,.fin-card{background:#fff;border:1px solid var(--line);border-radius:11px;overflow:hidden}.fin-kpi{padding:.85rem 1rem}.fin-kpi span{display:block;color:var(--muted);font-size:.72rem;margin-bottom:.3rem}.fin-kpi strong{font-size:1rem;color:#193b2c}
    .fin-card{margin-bottom:1rem}.fin-card-head{padding:.85rem 1rem;border-bottom:1px solid var(--line)}.fin-card-head h2{font-size:.94rem;margin:0;color:#1e3b2e}.fin-card-head p{font-size:.76rem;color:var(--muted);margin:.25rem 0 0}.fin-card-body{padding:1rem}
    .fin-table-wrap{overflow:auto}.fin-table{width:100%;border-collapse:collapse;min-width:620px}.fin-table th{padding:.65rem .8rem;background:#f7faf8;text-align:left;font-size:.66rem;text-transform:uppercase;letter-spacing:.04em;color:#6d7e74;white-space:nowrap}.fin-table td{padding:.68rem .8rem;border-top:1px solid #edf2ee;font-size:.79rem;color:#43544a;vertical-align:middle}
    .fin-form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(155px,1fr));gap:.7rem;align-items:end}.fin-label{display:block;font-size:.72rem;font-weight:700;color:#506259}.fin-input,.fin-select{display:block;width:100%;margin-top:.3rem;padding:.58rem .65rem;border:1px solid #dce6df;border-radius:7px;background:#fff;font-size:.81rem}
    .fin-pill{display:inline-block;border-radius:99px;padding:.24rem .55rem;font-size:.68rem;font-weight:700}.fin-link{color:var(--green);font-weight:700;text-decoration:none}.fin-muted{color:#718078;font-size:.76rem}.fin-actions{display:flex;gap:.45rem;flex-wrap:wrap}.fin-item-note{background:#f5faf6;border:1px solid #dcece1;border-radius:8px;padding:.7rem .8rem;color:#496355;font-size:.78rem;margin-bottom:.8rem}
    .payment-edit{min-width:150px}.payment-edit summary{cursor:pointer;color:var(--green);font-weight:750;font-size:.76rem}.payment-edit-form{display:grid;grid-template-columns:repeat(2,minmax(140px,1fr));gap:.55rem;min-width:min(560px,80vw);padding:.7rem;margin-top:.5rem;border:1px solid var(--line);border-radius:8px;background:#f8fbf9}.payment-edit-form label{font-size:.68rem;font-weight:700;color:#506259}.payment-edit-form input,.payment-edit-form select{display:block;width:100%;margin-top:.25rem;padding:.45rem .5rem;border:1px solid #dce6df;border-radius:6px;background:#fff;font-size:.76rem}.payment-edit-form .wide{grid-column:1/-1}.payment-edit-note{grid-column:1/-1;margin:0;color:var(--muted);font-size:.68rem}.payment-edit-form button{grid-column:1/-1;justify-self:start}
    .invoice-hero{display:flex;justify-content:space-between;align-items:center;gap:1.25rem;flex-wrap:wrap;padding:1.2rem 1.3rem;margin-bottom:1rem;border:1px solid #cfe4d6;border-radius:10px;background:#f3faf5}.invoice-hero h1{font-size:1.45rem;margin:0;color:#17382a}.invoice-hero p{margin:.38rem 0 0;color:#65766c;font-size:.83rem}.invoice-summary{grid-template-columns:repeat(4,minmax(0,1fr));gap:.65rem}.invoice-summary .fin-kpi{padding:1rem 1.05rem;border-radius:9px;box-shadow:none}.invoice-summary .fin-kpi span{font-size:.7rem;text-transform:uppercase;letter-spacing:.035em}.invoice-summary .fin-kpi strong{font-size:1.15rem}.invoice-summary .fin-kpi:nth-child(3){border-color:#f1d9a5;background:#fffcf4}.payment-entry-card{border-color:#b9ddc6;box-shadow:none}.payment-entry-card .fin-card-head{background:#f1faf4}.payment-entry-card .fin-card-body{padding:1.15rem}.payment-entry-card .fin-form-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:.85rem}.payment-entry-card .fin-input,.payment-entry-card .fin-select{padding:.68rem .72rem}.balance-helper{display:flex;justify-content:space-between;align-items:center;gap:.5rem;margin-top:.35rem}.balance-helper small{font-size:.68rem;color:#7a8980}
    @media(max-width:850px){.invoice-summary{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:600px){.invoice-hero{padding:1rem}.invoice-hero .fin-nav{width:100%}.invoice-summary{grid-template-columns:1fr 1fr}.payment-entry-card .fin-form-grid{grid-template-columns:1fr}}
    @media(max-width:850px){.fin-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:600px){.fin-grid{grid-template-columns:1fr 1fr}.fin-nav{width:100%}.fin-btn{flex:1}.fin-card-body{padding:.75rem}}
    .finance-page .invoice-hero{padding:.7rem .9rem;margin-bottom:.55rem;gap:.7rem;border-radius:8px}
    .finance-page .invoice-hero h1{font-size:1.2rem}
    .finance-page .invoice-hero p{margin-top:.2rem;font-size:.75rem}
    .finance-page .fin-nav{gap:.35rem}
    .finance-page .fin-btn{min-height:34px;padding:.42rem .62rem;font-size:.72rem}
    .finance-page .fin-grid{gap:.5rem;margin-bottom:.55rem}
    .finance-page .invoice-summary .fin-kpi{padding:.6rem .75rem;border-radius:7px}
    .finance-page .invoice-summary .fin-kpi span{font-size:.62rem;margin-bottom:.15rem}
    .finance-page .invoice-summary .fin-kpi strong{font-size:.95rem}
    .finance-page .fin-card{margin-bottom:.55rem;border-radius:8px}
    .finance-page .fin-card-head{padding:.58rem .75rem}
    .finance-page .fin-card-head h2{font-size:.84rem}
    .finance-page .fin-card-head p{font-size:.68rem;margin-top:.15rem}
    .finance-page .fin-card-body{padding:.7rem}
    .finance-page .fin-table th{padding:.5rem .62rem;font-size:.61rem}
    .finance-page .fin-table td{padding:.5rem .62rem;font-size:.72rem}
    .finance-page .fin-form-grid{gap:.55rem}
    .finance-page .fin-input,.finance-page .fin-select{margin-top:.2rem;padding:.48rem .55rem;font-size:.75rem}
    .finance-page .payment-entry-card .fin-card-body{padding:.75rem}
    .finance-page .payment-entry-card .fin-form-grid{gap:.6rem}
    .finance-page .payment-entry-card .fin-input,.finance-page .payment-entry-card .fin-select{padding:.52rem .58rem}
    .finance-page .fin-item-note{padding:.55rem .65rem;margin-bottom:.55rem;font-size:.72rem}
    .finance-page .payment-edit-form{gap:.4rem;padding:.55rem;margin-top:.35rem}
    .finance-page .payment-edit-form input,.finance-page .payment-edit-form select{padding:.38rem .45rem}
    @media(max-width:600px){.finance-page .invoice-hero{padding:.65rem}.finance-page .fin-card-body{padding:.6rem}.finance-page .payment-entry-card .fin-form-grid{grid-template-columns:1fr}}
</style>
<div class="page-wrap"><div class="page-content" style="width:100%;padding:clamp(12px,2vw,28px)">
<main class="finance-page">
    <header class="invoice-hero">
        <div><h1>Invoice <?= $escape($invoice['invoice_number']) ?></h1><p><?= $escape($invoice['first_name'] . ' ' . $invoice['last_name']) ?> · <?= $escape($invoice['admission_number']) ?> · <?= $escape($invoice['class_name'] ?? '—') ?></p></div>
        <nav class="fin-nav" aria-label="Finance navigation"><a class="fin-btn" href="/finance">Finance overview</a><a class="fin-btn" href="/finance/invoices">Invoices</a><a class="fin-btn" href="/finance/accounts/<?= (int)$invoice['student_id'] ?>">Student account</a><a class="fin-btn" href="/finance/invoices/<?= (int)$invoice['id'] ?>/pdf">Download PDF</a></nav>
    </header>
    <?php if ($flash): ?><div class="fin-alert <?= $escape($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= $escape($flash['message']) ?></div><?php endif; ?>
    <section class="fin-grid invoice-summary" aria-label="Invoice summary">
        <article class="fin-kpi"><span>Total billed</span><strong>KES <?= number_format((float)$invoice['total_amount'], 2) ?></strong></article>
        <article class="fin-kpi"><span>Paid / settled</span><strong>KES <?= number_format((float)$invoice['paid_amount'], 2) ?></strong></article>
        <article class="fin-kpi"><span>Outstanding</span><strong>KES <?= number_format((float)$invoice['balance'], 2) ?></strong></article>
        <article class="fin-kpi"><span>Status</span><strong><span class="fin-pill" style="background:<?= $statusColor[0] ?>;color:<?= $statusColor[1] ?>"><?= $escape($statusLabel) ?></span></strong></article>
    </section>
    <section class="fin-card">
        <div class="fin-card-head"><h2>Invoice details</h2><p><?= $escape($invoice['academic_year']) ?> · Term <?= (int)$invoice['term'] ?> · Due <?= $escape($invoice['due_date'] ?? 'not set') ?></p></div>
        <div class="fin-table-wrap"><table class="fin-table"><thead><tr><th>Fee item</th><th>Amount</th></tr></thead><tbody>
            <?php foreach ($invoice['items'] as $item): ?><tr><td><?= $escape($item['description']) ?></td><td>KES <?= number_format((float)$item['amount'], 2) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    </section>

    <section class="fin-card">
        <div class="fin-card-head"><h2>Payment history</h2><p>New payments update the invoice balance immediately. Receipts are available for confirmed transactions; extra payments remain as student credit.</p></div>
        <div class="fin-table-wrap"><table class="fin-table"><thead><tr><th>Receipt</th><th>Date</th><th>Method</th><th>Reference</th><th>Amount</th><th>Approval</th><th>Action</th></tr></thead><tbody>
        <?php if (!$invoice['payments']): ?><tr><td colspan="7" style="padding:1.5rem;color:#829087;text-align:center">No payments recorded.</td></tr><?php else: foreach ($invoice['payments'] as $payment): ?>
            <tr id="payment-<?= (int)$payment['id'] ?>">
                <td><?= $escape(str_starts_with($payment['receipt_number'], 'PENDING-') ? 'Pending receipt' : $payment['receipt_number']) ?></td>
                <td><?= $escape($payment['payment_date']) ?></td><td><?= $escape($payment['payment_method']) ?></td><td><?= $escape($payment['reference_number'] ?? '—') ?></td>
                <td>KES <?= number_format((float)$payment['amount'], 2) ?></td><td><?= $escape($payment['approval_status'] ?? 'Approved') ?></td>
                <td>
                    <?php if ($payment['approval_status'] === 'Approved'): ?><a class="fin-link" href="/finance/payments/<?= (int)$payment['id'] ?>/receipt.pdf?invoice_id=<?= (int)$invoice['id'] ?>">Receipt PDF</a><?php endif; ?>
                    <?php if ($canManage && in_array($payment['approval_status'], ['Pending', 'Approved'], true)): ?>
                        <details class="payment-edit" id="payment-edit-<?= (int)$payment['id'] ?>">
                            <summary>Edit payment</summary>
                            <form class="payment-edit-form" method="POST" action="/finance/payments/<?= (int)$payment['id'] ?>/edit">
                                <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>">
                                <label>Amount (KES)<input type="number" name="amount" min="0.01" step="0.01" required value="<?= $escape($payment['amount']) ?>"></label>
                                <label>Payment date<input type="date" name="payment_date" required value="<?= $escape($payment['payment_date']) ?>" max="<?= date('Y-m-d') ?>"></label>
                                <label>Method<select name="payment_method" required><?php foreach (['Cash','M-Pesa','Bank Transfer','Cheque','Card','Other','Scholarship'] as $method): ?><option value="<?= $escape($method) ?>" <?= $payment['payment_method'] === $method ? 'selected' : '' ?>><?= $escape($method) ?></option><?php endforeach; ?></select></label>
                                <label>Reference<input name="reference_number" maxlength="100" value="<?= $escape($payment['reference_number'] ?? '') ?>"></label>
                                <label class="wide">Notes<input name="notes" maxlength="1000" value="<?= $escape($payment['notes'] ?? '') ?>"></label>
                                <p class="payment-edit-note">Changes save immediately without approval and are recorded in the finance audit trail. If the new amount is lower, allocations are reduced in fee-item order; any extra remains student credit.</p>
                                <button class="fin-btn primary" type="submit">Save payment changes</button>
                            </form>
                        </details>
                    <?php endif; ?>
                    <?php if ($canApprove && $payment['approval_status'] === 'Approved' && (int)$payment['received_by'] !== (int)$user['id']): ?>
                        <form method="POST" action="/finance/payments/<?= (int)$payment['id'] ?>/reverse" style="display:inline-flex;gap:.3rem;margin-left:.4rem">
                            <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>">
                            <input class="fin-input" name="reason" required maxlength="500" placeholder="Reversal reason" style="width:130px;margin:0;padding:.3rem .4rem">
                            <button class="fin-btn danger" type="submit" style="padding:.3rem .45rem">Reverse</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>

    <?php if ($invoice['adjustments']): ?>
    <section class="fin-card"><div class="fin-card-head"><h2>Discounts, bursaries and scholarships</h2></div>
        <div class="fin-table-wrap"><table class="fin-table"><thead><tr><th>Type</th><th>Description</th><th>Amount</th><th>Status</th><th>Requested</th></tr></thead><tbody>
        <?php foreach ($invoice['adjustments'] as $adjustment): ?><tr><td><?= $escape($adjustment['adjustment_type']) ?></td><td><?= $escape($adjustment['description']) ?></td><td>KES <?= number_format((float)$adjustment['amount'], 2) ?></td><td><?= $escape($adjustment['status']) ?></td><td><?= $escape($adjustment['requested_at']) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    </section>
    <?php endif; ?>

    <?php if ($canManage && $invoice['status'] !== 'Cancelled'): ?>
    <section class="fin-card payment-entry-card" id="record-payment">
        <div class="fin-card-head"><h2>Record a payment</h2><p>Apply a payment to this invoice. Any excess is added to the student’s available credit.</p></div>
        <div class="fin-card-body">
            <?php if ((float)$invoice['balance'] <= 0): ?><div class="fin-item-note">This invoice is fully settled. You can still record an upfront payment; the excess will be held as student credit and may be applied to other outstanding fees.</div><?php endif; ?>
            <?php if ($mpesaPaybill !== ''): ?><div class="fin-item-note">M-Pesa Paybill: <strong><?= $escape($mpesaPaybill) ?></strong>. Enter the M-Pesa transaction code as the reference.</div><?php endif; ?>
            <form method="POST" action="/finance/invoices/<?= (int)$invoice['id'] ?>/payments">
                <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>">
                <div class="fin-form-grid">
                    <label class="fin-label">Amount (KES)<input class="fin-input" id="paymentAmount" type="number" name="amount" required min="0.01" step="0.01" inputmode="decimal" placeholder="0.00"><span class="balance-helper"><small>Balance: KES <?= number_format((float)$invoice['balance'], 2) ?></small><?php if ((float)$invoice['balance'] > 0): ?><button type="button" class="fin-link" id="fillInvoiceBalance" style="border:0;background:none;padding:0;cursor:pointer">Use balance</button><?php endif; ?></span></label>
                    <label class="fin-label">Method<select class="fin-select" name="payment_method" required><?php foreach (['Cash','M-Pesa','Bank Transfer','Cheque','Card','Other'] as $method): ?><option value="<?= $method ?>"><?= $method ?></option><?php endforeach; ?></select></label>
                    <label class="fin-label">Reference<input class="fin-input" name="reference_number" maxlength="100" placeholder="Required for M-Pesa / bank / cheque"></label>
                    <label class="fin-label">Payment date<input class="fin-input" type="date" name="payment_date" required value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>"></label>
                    <label class="fin-label">Notes<input class="fin-input" name="notes" maxlength="1000" placeholder="Optional"></label>
                </div>
                <?php if ((float)$invoice['balance'] > 0): ?><div style="margin-top:1rem">
                    <strong style="font-size:.8rem;color:#264437">Allocate payment to fee items (optional)</strong>
                    <p class="fin-muted">Leave all allocations blank to apply the payment to the invoice in fee-item order. Any excess becomes student credit.</p>
                    <div class="fin-table-wrap"><table class="fin-table"><thead><tr><th>Fee item</th><th>Charge</th><th>Allocation (KES)</th></tr></thead><tbody>
                    <?php foreach ($invoice['items'] as $item): if ((float)$item['amount'] <= 0) { continue; } ?>
                        <tr><td><?= $escape($item['description']) ?></td><td>KES <?= number_format((float)$item['amount'], 2) ?></td><td><input class="fin-input" type="number" name="allocations[<?= (int)$item['id'] ?>]" min="0" step="0.01" style="max-width:180px"></td></tr>
                    <?php endforeach; ?>
                    </tbody></table></div>
                </div><?php endif; ?>
                <button class="fin-btn primary" type="submit" style="margin-top:.9rem">Record payment and issue receipt</button>
            </form>
        </div>
    </section>

    <?php endif; ?>
</main>
</div></div>
<script>
document.getElementById('fillInvoiceBalance')?.addEventListener('click', () => {
    const amount = document.getElementById('paymentAmount');
    amount.value = <?= json_encode(number_format((float)$invoice['balance'], 2, '.', '')) ?>;
    amount.focus();
});
</script>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
