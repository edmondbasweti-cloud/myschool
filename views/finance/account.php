<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$student = $account['student'];
$billed = 0.0;
$settled = 0.0;
$outstanding = 0.0;
foreach ($account['invoices'] as $invoice) {
    if ($invoice['status'] === 'Cancelled') {
        continue;
    }
    $billed += (float)$invoice['total_amount'];
    $settled += (float)$invoice['paid_amount'];
    $outstanding += (float)$invoice['balance'];
}
?>
<style>
    .finance-page{--green:#087a48;--ink:#19392c;--muted:#718078;--line:#e4ece7;max-width:1320px;margin:auto;color:var(--ink)}.finance-page *{box-sizing:border-box}
    .fin-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;margin-bottom:1rem;flex-wrap:wrap}.fin-head h1{font-size:1.55rem;margin:0;color:#17382a}.fin-head p{margin:.35rem 0 0;color:var(--muted);font-size:.84rem}
    .fin-nav{display:flex;gap:.45rem;flex-wrap:wrap}.fin-btn{display:inline-flex;align-items:center;justify-content:center;border:1px solid var(--line);border-radius:8px;padding:.55rem .78rem;background:#fff;color:#355448;text-decoration:none;font-size:.78rem;font-weight:700;cursor:pointer}.fin-btn.primary{background:var(--green);border-color:var(--green);color:#fff}
    .fin-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.75rem;margin-bottom:1rem}.fin-kpi,.fin-card{background:#fff;border:1px solid var(--line);border-radius:11px;overflow:hidden}.fin-kpi{padding:.85rem 1rem}.fin-kpi span{display:block;color:var(--muted);font-size:.72rem;margin-bottom:.3rem}.fin-kpi strong{font-size:1rem;color:#193b2c}.fin-balance-due{color:#b42318!important;font-weight:800}.fin-credit-amount{color:#16803c!important;font-weight:800}
    .fin-card{margin-bottom:1rem}.fin-card-head{padding:.85rem 1rem;border-bottom:1px solid var(--line)}.fin-card-head h2{font-size:.94rem;margin:0;color:#1e3b2e}.fin-card-head p{font-size:.76rem;color:var(--muted);margin:.25rem 0 0}.fin-card-body{padding:1rem}
    .fin-table-wrap{overflow:auto}.fin-table{width:100%;border-collapse:collapse;min-width:730px}.fin-table th{padding:.65rem .8rem;background:#f7faf8;text-align:left;font-size:.66rem;text-transform:uppercase;letter-spacing:.04em;color:#6d7e74;white-space:nowrap}.fin-table td{padding:.68rem .8rem;border-top:1px solid #edf2ee;font-size:.78rem;color:#43544a;vertical-align:middle}
    .fin-form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(155px,1fr));gap:.7rem;align-items:end}.fin-label{display:block;font-size:.72rem;font-weight:700;color:#506259}.fin-input,.fin-select{display:block;width:100%;margin-top:.3rem;padding:.58rem .65rem;border:1px solid #dce6df;border-radius:7px;background:#fff;font-size:.81rem}
    .fin-link{color:var(--green);font-weight:700;text-decoration:none}.fin-pill{display:inline-block;border-radius:99px;padding:.23rem .52rem;font-size:.68rem;font-weight:700}.fin-empty{text-align:center;color:#829087!important;padding:1.5rem!important}.fin-alert{padding:.72rem .9rem;border-radius:8px;margin:.7rem 0 1rem;font-size:.83rem}.fin-alert.success{background:#e8f6ec;color:#17633b}.fin-alert.error{background:#fff1eb;color:#9a3e18}
    @media(max-width:850px){.fin-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:600px){.fin-grid{grid-template-columns:1fr 1fr}.fin-nav{width:100%}.fin-btn{flex:1}.fin-card-body{padding:.75rem}}
</style>
<div class="page-wrap"><div class="page-content" style="width:100%;">
<main class="finance-page">
    <a class="fin-btn" href="/finance/accounts" aria-label="Back to student accounts" style="margin-bottom:.7rem">&larr; Back to accounts</a>
    <header class="fin-head"><div><h1><?= $escape($student['first_name'] . ' ' . $student['last_name']) ?></h1><p><?= $escape($student['admission_number']) ?> · <?= $escape($student['class_name'] ?? '—') ?> · <?= $escape($student['category_name'] ?? 'General') ?></p></div><nav class="fin-nav" aria-label="Finance navigation"><a class="fin-btn" href="/finance/accounts">All accounts</a><a class="fin-btn" href="/finance/invoices">Invoices</a><a class="fin-btn" href="/finance/accounts/<?= (int)$student['id'] ?>/statement.pdf">Statement PDF</a></nav></header>
    <?php if ($flash): ?><div class="fin-alert <?= $escape($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= $escape($flash['message']) ?></div><?php endif; ?>
    <section class="fin-grid" aria-label="Account overview">
        <article class="fin-kpi"><span>Total billed</span><strong>KES <?= number_format($billed, 2) ?></strong></article>
        <article class="fin-kpi"><span>Settled</span><strong>KES <?= number_format($settled, 2) ?></strong></article>
        <article class="fin-kpi"><span>Outstanding</span><strong class="<?= $outstanding > 0 ? 'fin-balance-due' : '' ?>">KES <?= number_format($outstanding, 2) ?></strong></article>
        <article class="fin-kpi"><span>Available student credit</span><strong class="<?= (float)$account['creditBalance'] > 0 ? 'fin-credit-amount' : '' ?>">KES <?= number_format((float)$account['creditBalance'], 2) ?></strong></article>
    </section>

    <?php if ($canManage): ?>
    <section class="fin-card"><div class="fin-card-head"><h2>Account actions</h2><p>Opening balances become traceable invoices; available credit is applied automatically to outstanding fees.</p></div><div class="fin-card-body">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
            <form method="POST" action="/finance/invoices/generate" class="fin-form-grid">
                <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>"><input type="hidden" name="student_id" value="<?= (int)$student['id'] ?>">
                <label class="fin-label">Academic year<input class="fin-input" name="academic_year" required pattern="[0-9]{4}/[0-9]{4}" value="<?= date('Y') ?>/<?= date('Y') + 1 ?>"></label>
                <label class="fin-label">Term<select class="fin-select" name="term" required><?php for ($term = 1; $term <= 3; $term++): ?><option value="<?= $term ?>">Term <?= $term ?></option><?php endfor; ?></select></label>
                <button class="fin-btn primary" type="submit">Generate individual invoice</button>
            </form>
            <form method="POST" action="/finance/accounts/<?= (int)$student['id'] ?>/opening-balance" class="fin-form-grid">
                <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>">
                <label class="fin-label">Opening academic year<input class="fin-input" name="academic_year" required pattern="[0-9]{4}/[0-9]{4}" value="<?= date('Y') ?>/<?= date('Y') + 1 ?>"></label>
                <label class="fin-label">Opening arrears (KES)<input class="fin-input" type="number" name="amount" required min="0.01" step="0.01"></label>
                <button class="fin-btn primary" type="submit">Record opening balance</button>
            </form>
        </div>
        <form method="POST" action="/finance/categories/assign" class="fin-form-grid" style="margin-top:1rem;grid-template-columns:1fr auto">
            <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>"><input type="hidden" name="student_id" value="<?= (int)$student['id'] ?>">
            <label class="fin-label">Student fee category<select class="fin-select" name="category_id" required><?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= $category['name'] === ($student['category_name'] ?? 'General') ? 'selected' : '' ?>><?= $escape($category['name']) ?></option><?php endforeach; ?></select></label>
            <button class="fin-btn" type="submit">Update category</button>
        </form>
    </div></section>
    <?php endif; ?>

    <section class="fin-card"><div class="fin-card-head"><h2>Invoices and balances</h2><p>Every charge, carried balance and credit settlement remains visible.</p></div>
        <div class="fin-table-wrap"><table class="fin-table"><thead><tr><th>Invoice</th><th>Year / term</th><th>Created</th><th>Total</th><th>Settled</th><th>Balance</th><th>Status</th><th>Action</th></tr></thead><tbody>
        <?php if (!$account['invoices']): ?><tr><td class="fin-empty" colspan="8">No invoices recorded.</td></tr><?php else: foreach ($account['invoices'] as $invoice): ?>
            <tr><td><?= $escape($invoice['invoice_number']) ?></td><td><?= $escape($invoice['academic_year']) ?> · T<?= (int)$invoice['term'] ?></td><td><?= $escape(substr($invoice['created_at'], 0, 10)) ?></td><td>KES <?= number_format((float)$invoice['total_amount'], 2) ?></td><td>KES <?= number_format((float)$invoice['paid_amount'], 2) ?></td><td class="<?= (float)$invoice['balance'] > 0 ? 'fin-balance-due' : '' ?>">KES <?= number_format((float)$invoice['balance'], 2) ?></td><td><?= $escape($invoice['status'] === 'Partial' ? 'Partially Paid' : $invoice['status']) ?></td><td><a class="fin-link" href="/finance/invoices/<?= (int)$invoice['id'] ?>">View</a> · <a class="fin-link" href="/finance/invoices/<?= (int)$invoice['id'] ?>/pdf">PDF</a></td></tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>

    <section class="fin-card"><div class="fin-card-head"><h2>Payment ledger</h2><p>Pending entries are not included in settled balances; approved payments have receipt PDFs.</p></div>
        <div class="fin-table-wrap"><table class="fin-table"><thead><tr><th>Date</th><th>Receipt</th><th>Invoice</th><th>Method / reference</th><th>Amount</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        <?php if (!$account['payments']): ?><tr><td class="fin-empty" colspan="7">No payments recorded.</td></tr><?php else: foreach ($account['payments'] as $payment): ?>
            <tr><td><?= $escape($payment['payment_date']) ?></td><td><?= $escape(str_starts_with($payment['receipt_number'], 'PENDING-') ? 'Pending approval' : $payment['receipt_number']) ?></td><td><?= $escape($payment['invoice_number']) ?></td><td><?= $escape($payment['payment_method']) ?> · <?= $escape($payment['reference_number'] ?? '—') ?></td><td>KES <?= number_format((float)$payment['amount'], 2) ?></td><td><?= $escape($payment['approval_status'] ?? 'Approved') ?></td><td><?php if ($payment['approval_status'] === 'Approved'): ?><a class="fin-link" href="/finance/payments/<?= (int)$payment['id'] ?>/receipt.pdf?invoice_id=<?= (int)$payment['invoice_id'] ?>">PDF</a><?php endif; ?><?php if ($canManage && in_array($payment['approval_status'], ['Pending', 'Approved'], true)): ?><a class="fin-link" style="margin-left:.5rem" href="/finance/invoices/<?= (int)$payment['invoice_id'] ?>#payment-edit-<?= (int)$payment['id'] ?>">Edit payment</a><?php endif; ?></td></tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>

    <section class="fin-card"><div class="fin-card-head"><h2>Student credits</h2><p>Overpayments are retained and applied to outstanding invoices automatically.</p></div>
        <div class="fin-table-wrap"><table class="fin-table"><thead><tr><th>Date</th><th>Credit</th><th>Applied</th><th>Available</th><th>Status</th></tr></thead><tbody>
        <?php if (!$account['credits']): ?><tr><td class="fin-empty" colspan="5">No student credits.</td></tr><?php else: foreach ($account['credits'] as $credit): ?>
            <tr><td><?= $escape(substr($credit['created_at'], 0, 10)) ?></td><td>KES <?= number_format((float)$credit['amount'], 2) ?></td><td>KES <?= number_format((float)$credit['applied_amount'], 2) ?></td><td class="<?= (float)$credit['amount'] > (float)$credit['applied_amount'] ? 'fin-credit-amount' : '' ?>">KES <?= number_format(max(0, (float)$credit['amount'] - (float)$credit['applied_amount']), 2) ?></td><td><?= $escape($credit['status']) ?></td></tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>
</main>
</div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
