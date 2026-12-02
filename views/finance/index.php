<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$e = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$maxCollection = max([1.0, ...array_map(static fn(array $row): float => (float)$row['total'], $collections)]);
$collectionMap = [];
foreach ($collections as $row) $collectionMap[$row['month_key']] = $row;
$chartMonths = [];
$monthCursor = new DateTimeImmutable('first day of this month');
for ($offset = 5; $offset >= 0; $offset--) {
    $month = $monthCursor->modify('-' . $offset . ' months');
    $key = $month->format('Y-m');
    $chartMonths[] = ['label' => $month->format('M'), 'total' => (float)($collectionMap[$key]['total'] ?? 0)];
}
?>
<style>
.fhome{--ink:#172a22;--muted:#74827a;--line:#e7ece8;--green:#11734b;--mint:#eaf5ee;max-width:1500px;margin:0 auto;color:var(--ink)}
.fhome *{box-sizing:border-box}.fhome a{color:inherit;text-decoration:none}
.fh-top{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;margin-bottom:22px}.fh-eyebrow{font-size:11px;font-weight:800;letter-spacing:.11em;text-transform:uppercase;color:var(--green)}
.fh-top h1{font-size:30px;letter-spacing:-.04em;margin:5px 0}.fh-top p{font-size:14px;color:var(--muted);margin:0}.fh-actions{display:flex;gap:8px;flex-wrap:wrap}
.fh-button{display:inline-flex;align-items:center;justify-content:center;padding:10px 14px;border:1px solid var(--line);border-radius:9px;background:#fff;font-size:13px;font-weight:750}.fh-button.primary{background:var(--green);color:#fff;border-color:var(--green)}.fh-button:hover,.fh-link:hover{transform:translateY(-1px)}
.fh-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:14px}.fh-kpis--readonly{grid-template-columns:repeat(3,minmax(0,1fr))}.fh-kpi,.fh-panel,.fh-module{background:#fff;border:1px solid var(--line);border-radius:14px}
.fh-kpi{padding:17px 18px;position:relative;overflow:hidden}.fh-kpi:after{content:'';position:absolute;width:70px;height:70px;border-radius:50%;right:-27px;top:-27px;background:var(--mint)}.fh-kpi span{display:block;color:var(--muted);font-size:12px;font-weight:650}.fh-kpi strong{display:block;margin-top:8px;font-size:23px;letter-spacing:-.035em;position:relative;z-index:1}.fh-kpi small{display:block;margin-top:6px;color:var(--muted);font-size:11px}
.fh-main{display:grid;grid-template-columns:minmax(0,1.45fr) minmax(290px,.75fr);gap:14px;margin:14px 0}.fh-panel{overflow:hidden}.fh-panel-head{display:flex;justify-content:space-between;align-items:center;padding:17px 18px;border-bottom:1px solid var(--line);gap:10px}.fh-panel-head h2{font-size:15px;margin:0}.fh-panel-head p{font-size:11px;color:var(--muted);margin:4px 0 0}.fh-panel-body{padding:18px}.fh-chart{height:205px;display:flex;align-items:flex-end;justify-content:space-around;gap:12px;border-bottom:1px solid var(--line);padding:4px 8px 0}.fh-month{height:100%;flex:1;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;gap:8px;min-width:26px}.fh-bar-wrap{height:165px;width:100%;display:flex;align-items:flex-end;justify-content:center}.fh-bar{width:min(38px,70%);min-height:3px;border-radius:7px 7px 2px 2px;background:linear-gradient(180deg,#55b887,#12744c)}.fh-month b{font-size:10px;color:var(--muted);font-weight:650}.fh-legend{display:flex;justify-content:space-between;margin-top:12px;font-size:11px;color:var(--muted)}
.fh-shortcuts{display:grid;gap:9px}.fh-shortcut{display:flex;align-items:center;gap:12px;padding:12px;border:1px solid var(--line);border-radius:11px;transition:.15s}.fh-shortcut:hover{background:#f8fbf9;border-color:#cfe3d5}.fh-icon{width:37px;height:37px;display:grid;place-items:center;background:var(--mint);color:var(--green);border-radius:10px;font-size:17px;font-weight:800;flex-shrink:0}.fh-shortcut strong{display:block;font-size:12px}.fh-shortcut small{display:block;color:var(--muted);font-size:10px;margin-top:3px}.fh-arrow{margin-left:auto;color:#99a59e;font-size:19px}
.fh-modules{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:11px;margin:14px 0}.fh-module{padding:15px;transition:.15s}.fh-module:hover{border-color:#bdd9c8;box-shadow:0 7px 18px #1837290b;transform:translateY(-2px)}.fh-module .fh-icon{margin-bottom:12px}.fh-module strong{font-size:13px;display:block}.fh-module p{font-size:11px;line-height:1.5;color:var(--muted);margin:5px 0 10px}.fh-module span{font-size:11px;color:var(--green);font-weight:750}
.fh-table-wrap{overflow:auto}.fh-table{width:100%;border-collapse:collapse;min-width:500px}.fh-table th{text-align:left;font-size:10px;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);padding:11px 16px;background:#fafcfb}.fh-table td{padding:12px 16px;border-top:1px solid #eef1ef;font-size:12px}.fh-person{display:flex;align-items:center;gap:9px}.fh-avatar{width:30px;height:30px;border-radius:50%;display:grid;place-items:center;background:#eaf5ee;color:var(--green);font-size:10px;font-weight:800}.fh-person small{display:block;color:var(--muted);font-size:10px;margin-top:2px}.fh-money{text-align:right;font-weight:750;white-space:nowrap}.fh-empty{text-align:center!important;color:var(--muted);padding:24px!important}
@media(max-width:1000px){.fh-kpis{grid-template-columns:repeat(2,1fr)}.fh-modules{grid-template-columns:repeat(2,1fr)}}@media(max-width:720px){.fh-top{display:block}.fh-actions{margin-top:14px}.fh-main{grid-template-columns:1fr}.fh-top h1{font-size:25px}.fh-kpi strong{font-size:19px}}@media(max-width:440px){.fh-kpis{gap:8px}.fh-kpi{padding:13px}.fh-modules{gap:8px}.fh-module{padding:12px}}
</style>
<div class="page-wrap"><div class="page-content">
<main class="fhome">
    <header class="fh-top"><div><div class="fh-eyebrow">School finance</div><h1>Finance overview</h1><p><?= $canManageFinance ? 'Track collections, balances, spending, and the work waiting for review.' : 'Review fee collections, student balances, and payment history.' ?></p></div>
        <div class="fh-actions"><a class="fh-button" href="/finance/payments">All fee payments</a><a class="fh-button primary" href="/finance/invoices">Open invoices</a></div>
    </header>
    <section class="fh-kpis<?= $canManageFinance ? '' : ' fh-kpis--readonly' ?>" aria-label="Finance summary">
        <article class="fh-kpi"><span>Fees billed</span><strong>KES <?= number_format((float)$summary['billed'], 2) ?></strong><small>Across active invoices</small></article>
        <article class="fh-kpi"><span>Fees collected</span><strong>KES <?= number_format((float)$summary['collected'], 2) ?></strong><small>Approved receipts</small></article>
        <article class="fh-kpi"><span>Outstanding fees</span><strong>KES <?= number_format((float)$summary['outstanding'], 2) ?></strong><small><?= number_format((int)$summary['students_with_balance']) ?> student accounts with a balance</small></article>
        <?php if ($canManageFinance): ?><article class="fh-kpi"><span>Expenses posted</span><strong>KES <?= number_format((float)$summary['expenses'], 2) ?></strong><small>Posted expense records</small></article><?php endif; ?>
    </section>
    <div class="fh-main">
        <section class="fh-panel"><header class="fh-panel-head"><div><h2>Collection trend</h2><p>Approved payments over the last six months</p></div><a class="fh-button" href="<?= $canManageFinance ? '/finance/reports' : '/finance/payments' ?>"><?= $canManageFinance ? 'Full report' : 'Payment history' ?></a></header>
            <div class="fh-panel-body"><div class="fh-chart" role="img" aria-label="Monthly approved collections for the past six months">
                <?php foreach ($chartMonths as $month): $height = (float)$month['total'] > 0 ? max(5, (float)$month['total'] / $maxCollection * 100) : 2; ?>
                    <div class="fh-month" title="<?= $e($month['label']) ?>: KES <?= number_format((float)$month['total'], 2) ?>"><div class="fh-bar-wrap"><div class="fh-bar" style="height:<?= number_format($height, 1, '.', '') ?>%"></div></div><b><?= $e($month['label']) ?></b></div>
                <?php endforeach; ?>
            </div><div class="fh-legend"><span>Monthly collections</span><span>Amounts in KES</span></div></div>
        </section>
        <?php if (!$canManageFinance): ?><section class="fh-panel"><header class="fh-panel-head"><div><h2>Read-only payment tools</h2><p>Check payment records and print confirmed receipts</p></div></header><div class="fh-panel-body fh-shortcuts"><a class="fh-shortcut" href="/finance/payments"><span class="fh-icon">⌕</span><span><strong>Browse all fee payments</strong><small>Search by student, admission number, receipt, or reference</small></span><b class="fh-arrow">›</b></a><a class="fh-shortcut" href="/finance/accounts"><span class="fh-icon">▤</span><span><strong>Check student fee accounts</strong><small>Review balances and payment history</small></span><b class="fh-arrow">›</b></a></div></section><?php endif; ?>
        <?php if ($canManageFinance): ?><section class="fh-panel"><header class="fh-panel-head"><div><h2>Quick actions</h2><p>Common bursar tasks</p></div></header><div class="fh-panel-body fh-shortcuts">
            <a class="fh-shortcut" href="/finance/fees"><span class="fh-icon">＋</span><span><strong>Set up fee billing</strong><small>Create fee structures by class, stream, and term</small></span><b class="fh-arrow">›</b></a>
            <a class="fh-shortcut" href="/finance/invoices"><span class="fh-icon">↗</span><span><strong>Record a payment</strong><small>Find a student invoice and issue a receipt</small></span><b class="fh-arrow">›</b></a>
            <a class="fh-shortcut" href="/finance/expenses"><span class="fh-icon">−</span><span><strong>Record an expense</strong><small>Post spending to the school expense register</small></span><b class="fh-arrow">›</b></a>
            <?php if ($canApprove): ?><a class="fh-shortcut" href="/finance/approvals"><span class="fh-icon">✓</span><span><strong>Review approvals</strong><small><?= number_format((int)$summary['pending']) ?> items waiting for review</small></span><b class="fh-arrow">›</b></a><?php endif; ?>
        </div></section><?php endif; ?>
    </div>
    <?php if ($canManageFinance): ?><section class="fh-modules" aria-label="Finance modules">
        <a class="fh-module" href="/finance/accounts"><span class="fh-icon">▤</span><strong>Student accounts</strong><p>Statements, arrears, opening balances, and account history.</p><span>View accounts →</span></a>
        <a class="fh-module" href="/finance/budgets"><span class="fh-icon">◷</span><strong>Budgets</strong><p>Compare planned spending with posted expenses.</p><span>Manage budgets →</span></a>
        <a class="fh-module" href="/finance/scholarships"><span class="fh-icon">◇</span><strong>Scholarships &amp; bursaries</strong><p>Request and review student fee support.</p><span>Manage awards →</span></a>
        <a class="fh-module" href="/finance/trial-balance"><span class="fh-icon">≋</span><strong>General ledger</strong><p>Review posted journals and trial balance totals.</p><span>Open trial balance →</span></a>
    </section><?php endif; ?>
    <section class="fh-panel"><header class="fh-panel-head"><div><h2>Recent fee payments</h2><p>Latest payment records, including pending review</p></div><a class="fh-button" href="/finance/payments">View all payments</a></header>
        <div class="fh-table-wrap"><table class="fh-table"><thead><tr><th>Student</th><th>Receipt</th><th>Method</th><th>Date</th><th>Status</th><th class="fh-money">Amount</th><th>Actions</th></tr></thead><tbody>
        <?php if (!$recentPayments): ?><tr><td class="fh-empty" colspan="7">No payments have been recorded yet.</td></tr><?php else: foreach ($recentPayments as $payment): ?>
            <tr><td><div class="fh-person"><?php $studentAvatarStudent = $payment; $studentAvatarStyle = 'width:30px;height:30px;flex:0 0 30px;border-radius:50%;object-fit:cover;'; require BASE_PATH . '/views/shared/student-avatar.php'; ?><span><?= $e($payment['first_name'] . ' ' . $payment['last_name']) ?><small><?= $e($payment['admission_number']) ?></small></span></div></td><td><?= $e($payment['receipt_number']) ?></td><td><?= $e($payment['payment_method']) ?></td><td><?= $e($payment['payment_date']) ?></td><td><?= $e($payment['approval_status']) ?></td><td class="fh-money">KES <?= number_format((float)$payment['amount'], 2) ?></td><td><a class="fh-link" href="/finance/invoices/<?= (int)$payment['invoice_id'] ?>">Check</a><?php if ($payment['approval_status'] === 'Approved'): ?> · <a class="fh-link" href="/finance/payments/<?= (int)$payment['id'] ?>/receipt.pdf?invoice_id=<?= (int)$payment['invoice_id'] ?>">Print receipt</a><?php endif; ?></td></tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>
</main></div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
