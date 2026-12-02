<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$decisionForm = static function (string $action, int $id) use ($escape): string {
    return '<form method="POST" action="' . $escape($action) . '" style="display:flex;gap:.45rem;align-items:end;flex-wrap:wrap">'
        . '<input type="hidden" name="csrf_token" value="' . $escape($_SESSION['csrf_token'] ?? '') . '">'
        . '<input class="fin-input" name="notes" maxlength="500" placeholder="Decision note (optional)" style="width:185px;margin:0">'
        . '<button class="fin-btn primary" name="decision" value="approve" type="submit">Approve</button>'
        . '<button class="fin-btn danger" name="decision" value="reject" type="submit">Reject</button></form>';
};
?>
<style>
    .finance-page{--green:#087a48;--ink:#19392c;--muted:#718078;--line:#e4ece7;max-width:1280px;margin:auto;color:var(--ink)}.finance-page *{box-sizing:border-box}
    .fin-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;margin-bottom:1rem;flex-wrap:wrap}.fin-head h1{font-size:1.55rem;margin:0;color:#17382a}.fin-head p{margin:.35rem 0 0;color:var(--muted);font-size:.84rem}
    .fin-nav{display:flex;gap:.45rem;flex-wrap:wrap}.fin-btn{display:inline-flex;align-items:center;justify-content:center;border:1px solid var(--line);border-radius:8px;padding:.5rem .68rem;background:#fff;color:#355448;text-decoration:none;font-size:.75rem;font-weight:700;cursor:pointer}.fin-btn.primary{background:var(--green);border-color:var(--green);color:#fff}.fin-btn.danger{background:#a83d2d;border-color:#a83d2d;color:#fff}
    .fin-card{background:#fff;border:1px solid var(--line);border-radius:11px;overflow:hidden;margin-bottom:1rem}.fin-card-head{padding:.85rem 1rem;border-bottom:1px solid var(--line)}.fin-card-head h2{font-size:.94rem;margin:0;color:#1e3b2e}.fin-card-head p{font-size:.76rem;color:var(--muted);margin:.25rem 0 0}.fin-table-wrap{overflow:auto}
    .fin-table{width:100%;border-collapse:collapse;min-width:800px}.fin-table th{padding:.65rem .8rem;background:#f7faf8;text-align:left;font-size:.66rem;text-transform:uppercase;letter-spacing:.04em;color:#6d7e74;white-space:nowrap}.fin-table td{padding:.7rem .8rem;border-top:1px solid #edf2ee;font-size:.78rem;color:#43544a;vertical-align:middle}
    .fin-input{padding:.48rem .6rem;border:1px solid #dce6df;border-radius:7px;background:#fff;font-size:.77rem}.fin-alert{padding:.72rem .9rem;border-radius:8px;margin:.7rem 0 1rem;font-size:.83rem}.fin-alert.success{background:#e8f6ec;color:#17633b}.fin-alert.error{background:#fff1eb;color:#9a3e18}.fin-muted{color:#718078;font-size:.78rem;padding:1rem}
    @media(max-width:600px){.fin-nav{width:100%}.fin-btn{flex:1}.fin-card-head{padding:.75rem}}
</style>
<div class="page-wrap"><div class="page-content" style="width:100%;">
<main class="finance-page">
    <header class="fin-head"><div><h1>Finance approvals</h1><p>Payments, bursaries, discounts and invoice cancellations require a different approver.</p></div>
        <nav class="fin-nav" aria-label="Finance navigation"><a class="fin-btn" href="/finance">Overview</a><a class="fin-btn" href="/finance/invoices">Invoices</a><a class="fin-btn" href="/finance/accounts">Accounts</a></nav>
    </header>
    <?php if ($flash): ?><div class="fin-alert <?= $escape($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= $escape($flash['message']) ?></div><?php endif; ?>
    <?php if (!$canApprove): ?><div class="fin-alert error">You can review the queue, but only an authorized approver can approve, reject or reverse transactions.</div><?php endif; ?>

    <section class="fin-card"><div class="fin-card-head"><h2>Payments awaiting approval</h2><p>Invoice balances and official receipts are updated only after approval.</p></div>
        <div class="fin-table-wrap"><table class="fin-table"><thead><tr><th>Student</th><th>Invoice</th><th>Date</th><th>Method / reference</th><th>Amount</th><th>Entered by</th><th>Decision</th></tr></thead><tbody>
        <?php if (!$queue['payments']): ?><tr><td class="fin-muted" colspan="7">No payments are awaiting approval.</td></tr><?php else: foreach ($queue['payments'] as $payment): ?>
            <tr><td><?= $escape($payment['first_name'] . ' ' . $payment['last_name']) ?><br><small><?= $escape($payment['admission_number']) ?></small></td>
                <td><a href="/finance/invoices/<?= (int)$payment['invoice_id'] ?>"><?= $escape($payment['invoice_number']) ?></a></td>
                <td><?= $escape($payment['payment_date']) ?></td>
                <td><?= $escape($payment['payment_method']) ?><br><small><?= $escape($payment['reference_number'] ?? '—') ?></small></td>
                <td>KES <?= number_format((float)$payment['amount'], 2) ?></td><td><?= $escape($payment['requested_by_name'] ?? '—') ?></td>
                <td><?php if ($canApprove && (int)$payment['requested_by'] !== (int)$user['id']): ?><?= $decisionForm('/finance/payments/' . (int)$payment['id'] . '/review', (int)$payment['id']) ?><?php elseif ((int)$payment['requested_by'] === (int)$user['id']): ?><span class="fin-muted">Cannot approve own entry</span><?php else: ?><span class="fin-muted">Approval permission required</span><?php endif; ?></td></tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>

    <section class="fin-card"><div class="fin-card-head"><h2>Discounts, bursaries and scholarships</h2><p>Approved adjustments are recorded as negative invoice items and reduce the unpaid balance.</p></div>
        <div class="fin-table-wrap"><table class="fin-table"><thead><tr><th>Student</th><th>Invoice</th><th>Type</th><th>Reason</th><th>Amount</th><th>Requested by</th><th>Decision</th></tr></thead><tbody>
        <?php if (!$queue['adjustments']): ?><tr><td class="fin-muted" colspan="7">No adjustments are awaiting approval.</td></tr><?php else: foreach ($queue['adjustments'] as $item): ?>
            <tr><td><?= $escape($item['first_name'] . ' ' . $item['last_name']) ?><br><small><?= $escape($item['admission_number']) ?></small></td><td><?= $escape($item['invoice_number']) ?></td><td><?= $escape($item['adjustment_type']) ?></td><td><?= $escape($item['description']) ?></td><td>KES <?= number_format((float)$item['amount'], 2) ?></td><td><?= $escape($item['requested_by_name'] ?? '—') ?></td>
                <td><?php if ($canApprove && (int)$item['requested_by'] !== (int)$user['id']): ?><?= $decisionForm('/finance/adjustments/' . (int)$item['id'] . '/review', (int)$item['id']) ?><?php elseif ((int)$item['requested_by'] === (int)$user['id']): ?><span class="fin-muted">Cannot approve own request</span><?php else: ?><span class="fin-muted">Approval permission required</span><?php endif; ?></td></tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>

    <section class="fin-card"><div class="fin-card-head"><h2>Invoice cancellations</h2><p>Invoices with payments applied cannot be cancelled; confirmed transactions are retained.</p></div>
        <div class="fin-table-wrap"><table class="fin-table"><thead><tr><th>Student</th><th>Invoice</th><th>Reason</th><th>Requested by</th><th>Decision</th></tr></thead><tbody>
        <?php if (!$queue['cancellations']): ?><tr><td class="fin-muted" colspan="5">No cancellations are awaiting approval.</td></tr><?php else: foreach ($queue['cancellations'] as $item): ?>
            <tr><td><?= $escape($item['first_name'] . ' ' . $item['last_name']) ?><br><small><?= $escape($item['admission_number']) ?></small></td><td><a href="/finance/invoices/<?= (int)$item['invoice_id'] ?>"><?= $escape($item['invoice_number']) ?></a></td><td><?= $escape($item['reason']) ?></td><td><?= $escape($item['requested_by_name'] ?? '—') ?></td>
                <td><?php if ($canApprove && (int)$item['requested_by'] !== (int)$user['id']): ?><?= $decisionForm('/finance/cancellations/' . (int)$item['id'] . '/review', (int)$item['id']) ?><?php elseif ((int)$item['requested_by'] === (int)$user['id']): ?><span class="fin-muted">Cannot approve own request</span><?php else: ?><span class="fin-muted">Approval permission required</span><?php endif; ?></td></tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>

    <section class="fin-card"><div class="fin-card-head"><h2>Approved payments · reversal</h2><p>Reversals are recorded as a permanent ledger state. Applied credits must be reversed before the source payment.</p></div>
        <div class="fin-table-wrap"><table class="fin-table"><thead><tr><th>Student</th><th>Invoice</th><th>Date</th><th>Method / reference</th><th>Receipt</th><th>Amount</th><th>Action</th></tr></thead><tbody>
        <?php if (!$queue['reversiblePayments']): ?><tr><td class="fin-muted" colspan="7">No approved payments found.</td></tr><?php else: foreach ($queue['reversiblePayments'] as $payment): ?>
            <tr><td><?= $escape($payment['first_name'] . ' ' . $payment['last_name']) ?><br><small><?= $escape($payment['admission_number']) ?></small></td><td><?= $escape($payment['invoice_number']) ?></td><td><?= $escape($payment['payment_date']) ?></td><td><?= $escape($payment['payment_method']) ?><br><small><?= $escape($payment['reference_number'] ?? '—') ?></small></td><td><?= $escape($payment['receipt_number']) ?></td><td>KES <?= number_format((float)$payment['amount'], 2) ?></td>
                <td><?php if ($canApprove && (int)$payment['requested_by'] !== (int)$user['id']): ?><form method="POST" action="/finance/payments/<?= (int)$payment['id'] ?>/reverse" style="display:flex;gap:.4rem"><input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>"><input class="fin-input" name="reason" required maxlength="500" placeholder="Reason"><button class="fin-btn danger" type="submit">Reverse</button></form><?php elseif ((int)$payment['requested_by'] === (int)$user['id']): ?><span class="fin-muted">Cannot reverse own entry</span><?php endif; ?></td></tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>
</main>
</div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
