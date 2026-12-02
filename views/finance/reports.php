<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$reconciliationGap = (float)($reconciliation['approved_payments'] ?? 0) - (float)($reconciliation['accounted'] ?? 0);
$collectionMax = max(array_merge([1.0], array_map(static fn(array $row): float => (float)$row['collected'], $monthly)));
$expenseMax = max(array_merge([1.0], array_map(static fn(array $row): float => (float)$row['amount'], $expenses)));
$methodTotal = array_sum(array_map(static fn(array $row): float => (float)$row['total'], $byMethod));
$schoolDetails = (new \E2060\Services\SchoolInformationService())->get();
$schoolDetails += ['name' => $_ENV['SCHOOL_NAME'] ?? $_ENV['APP_NAME'] ?? 'School', 'code' => '', 'motto' => '', 'principal' => '', 'email' => '', 'phone' => '', 'address' => ''];
$schoolLogoPath = str_replace('\\', '/', trim((string)($_ENV['SCHOOL_LOGO_PATH'] ?? '')));
$schoolLogoUrl = str_starts_with($schoolLogoPath, 'public/') ? '/' . substr($schoolLogoPath, 7) : '';
?>
<style>
    .finance-page{--green:#087a48;--ink:#19392c;--muted:#718078;--line:#e4ece7;max-width:1440px;margin:auto;color:var(--ink)}.finance-page *{box-sizing:border-box}
    .fin-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;margin-bottom:1rem;flex-wrap:wrap}.fin-head h1{font-size:1.55rem;margin:0;color:#17382a}.fin-head p{margin:.35rem 0 0;color:var(--muted);font-size:.84rem}
    .fin-nav{display:flex;gap:.45rem;flex-wrap:wrap}.fin-btn{display:inline-flex;align-items:center;justify-content:center;border:1px solid var(--line);border-radius:8px;padding:.54rem .76rem;background:#fff;color:#355448;text-decoration:none;font-size:.78rem;font-weight:700;cursor:pointer}.fin-btn.primary{background:var(--green);border-color:var(--green);color:#fff}
    .fin-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.75rem;margin-bottom:1rem}.fin-kpi,.fin-card{background:#fff;border:1px solid var(--line);border-radius:11px;overflow:hidden}.fin-kpi{padding:.9rem 1rem}.fin-kpi span{display:block;color:var(--muted);font-size:.72rem;margin-bottom:.3rem}.fin-kpi strong{font-size:1rem;color:#193b2c}
    .fin-card{margin-bottom:1rem}.fin-card-head{padding:.85rem 1rem;border-bottom:1px solid var(--line)}.fin-card-head h2{font-size:.94rem;margin:0;color:#1e3b2e}.fin-card-head p{font-size:.76rem;color:var(--muted);margin:.25rem 0 0}.fin-card-body{padding:1rem}
    .fin-chart-grid{display:grid;grid-template-columns:1.5fr 1fr;gap:1rem}.fin-table-wrap{overflow:auto}.fin-table{width:100%;border-collapse:collapse;min-width:620px}.fin-table th{padding:.65rem .8rem;background:#f7faf8;text-align:left;font-size:.66rem;text-transform:uppercase;letter-spacing:.04em;color:#6d7e74;white-space:nowrap}.fin-table td{padding:.68rem .8rem;border-top:1px solid #edf2ee;font-size:.78rem;color:#43544a;white-space:nowrap}
    .fin-bars{display:flex;align-items:flex-end;gap:.45rem;height:190px;padding:.5rem .25rem 0}.fin-bar-column{flex:1;min-width:28px;height:100%;display:flex;flex-direction:column;justify-content:flex-end;text-align:center}.fin-bar-value{height:1.1rem;font-size:.62rem;color:#65756b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.fin-bar-fill{width:75%;min-height:0;margin:0 auto;background:#087a48;border-radius:5px 5px 0 0}.fin-bar-label{padding-top:.35rem;font-size:.65rem;color:#68776e}.fin-empty-chart{display:grid;place-items:center;min-height:150px;color:#718078;font-size:.8rem}
    .fin-method-list{display:grid;gap:.85rem}.fin-method-row{display:grid;grid-template-columns:1fr auto;gap:.25rem .7rem;font-size:.76rem;color:#43544a}.fin-method-row strong{font-variant-numeric:tabular-nums}.fin-method-track{grid-column:1/-1;height:8px;border-radius:99px;background:#edf2ee;overflow:hidden}.fin-method-track span{display:block;height:100%;border-radius:99px;background:#168454}
    .fin-alert{padding:.72rem .9rem;border-radius:8px;margin:.7rem 0 1rem;font-size:.83rem}.fin-alert.success{background:#e8f6ec;color:#17633b}.fin-alert.error{background:#fff1eb;color:#9a3e18}.fin-muted{color:#718078;font-size:.77rem}
    .fin-filter{display:flex;gap:.55rem;align-items:center;flex-wrap:wrap}.fin-filter select{padding:.48rem .6rem;border:1px solid #dce6df;border-radius:7px;background:#fff}
    .fee-print-letterhead{display:none}
    @media print{body *{visibility:hidden!important}.print-letterhead{display:none!important}.page-wrap,.page-content,.finance-page{display:block!important;position:static!important;width:100%!important;max-width:none!important;margin:0!important;padding:0!important}.finance-page>:not(#classStreamAnalysis){display:none!important}.fee-print-letterhead,#classStreamAnalysis,#classStreamAnalysis *{visibility:visible!important}.fee-print-letterhead{display:flex!important;align-items:center;gap:16px;padding:0 0 12px;margin:0 0 14px;border-bottom:3px double #087a48;color:#19392c}.fee-print-logo{width:74px;height:74px;object-fit:contain;flex:0 0 74px}.fee-print-details{flex:1;text-align:center}.fee-print-details h1{font-size:19pt;line-height:1.15;letter-spacing:.04em;text-transform:uppercase;margin:0;color:#087a48}.fee-print-details p{font-size:8.5pt;line-height:1.35;margin:3px 0 0;color:#34483c}.fee-print-details .fee-school-motto{font-style:italic}.fee-report-title{text-align:center;margin:0 0 4px;font-size:13pt;color:#182e23}.fee-report-period{text-align:center;margin:0 0 14px;font-size:9pt;color:#48584e}#classStreamAnalysis{position:static;width:100%;margin:0;border:0;border-radius:0;overflow:visible}#classStreamAnalysis .fin-card-head{display:none}#classStreamAnalysis .fin-table-wrap{overflow:visible}#classStreamAnalysis .fin-table{min-width:0;width:100%}#classStreamAnalysis .fin-table th,#classStreamAnalysis .fin-table td{white-space:normal;color:#111;border:1px solid #888}#classStreamAnalysis .fin-table th{background:#eaf3ed!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}.no-print{display:none!important}@page{size:A4 portrait;margin:15mm}}
    @media(max-width:900px){.fin-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.fin-chart-grid{grid-template-columns:1fr}}@media(max-width:600px){.fin-grid{grid-template-columns:1fr 1fr}.fin-nav{width:100%}.fin-btn{flex:1}.fin-card-body{padding:.75rem}}
</style>
<div class="page-wrap"><div class="page-content" style="width:100%;">
<main class="finance-page">
    <header class="fin-head"><div><h1>Financial reports</h1><p>Collections, arrears, class analysis, cashier totals, discounts and reconciliation.</p></div>
        <nav class="fin-nav" aria-label="Finance navigation"><a class="fin-btn" href="/finance">Overview</a><a class="fin-btn" href="/finance/invoices">Invoices</a><a class="fin-btn" href="/finance/expenses">Expenses</a><a class="fin-btn" href="/finance/budgets">Budgets</a><a class="fin-btn" href="/finance/voteheads">Voteheads</a><a class="fin-btn" href="/finance/scholarships">Scholarships</a><a class="fin-btn" href="/finance/accounts">Accounts</a><a class="fin-btn" href="/finance/trial-balance">Trial balance</a><?php if ($canExport): ?><a class="fin-btn" href="/data-exchange/finance.pdf">Export PDF</a><a class="fin-btn" href="/data-exchange/finance.xlsx">Export Excel</a><?php endif; ?></nav>
    </header>
    <?php if ($flash): ?><div class="fin-alert <?= $escape($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= $escape($flash['message']) ?></div><?php endif; ?>
    <form method="GET" action="/finance/reports" class="fin-filter" style="margin-bottom:1rem"><label for="report-year" class="fin-muted">Reporting year</label><select id="report-year" name="year"><?php for ($yearOption = (int)date('Y') + 1; $yearOption >= (int)date('Y') - 7; $yearOption--): ?><option value="<?= $yearOption ?>" <?= $year === $yearOption ? 'selected' : '' ?>><?= $yearOption ?></option><?php endfor; ?></select><button class="fin-btn primary" type="submit">Apply</button></form>

    <section class="fin-grid" aria-label="Annual finance summary">
        <article class="fin-kpi"><span>Total fees billed · <?= (int)$year ?></span><strong>KES <?= number_format((float)$summary['billed'], 2) ?></strong></article>
        <article class="fin-kpi"><span>Payments collected</span><strong>KES <?= number_format((float)$summary['collected'], 2) ?></strong></article>
        <article class="fin-kpi"><span>Outstanding fee balances</span><strong>KES <?= number_format((float)$summary['outstanding'], 2) ?></strong></article>
        <article class="fin-kpi"><span>Collection percentage</span><strong><?= number_format((float)$summary['collection_percent'], 1) ?>%</strong></article>
    </section>
    <section class="fin-grid" aria-label="Daily collections and cash">
        <article class="fin-kpi"><span>Collected today</span><strong>KES <?= number_format((float)($daily['amount'] ?? 0), 2) ?></strong></article>
        <article class="fin-kpi"><span>Transactions today</span><strong><?= number_format((int)($daily['count'] ?? 0)) ?></strong></article>
        <article class="fin-kpi"><span>Expenses · <?= (int)$year ?></span><strong>KES <?= number_format((float)$summary['expenses'], 2) ?></strong></article>
        <article class="fin-kpi"><span>Net cash collection</span><strong>KES <?= number_format((float)$summary['net'], 2) ?></strong></article>
    </section>

    <div class="fin-chart-grid">
        <section class="fin-card"><div class="fin-card-head"><h2>Monthly collection trend</h2><p>Approved payments grouped by payment date.</p></div><div class="fin-card-body">
            <?php if (!$monthly): ?><div class="fin-empty-chart">No collections recorded for <?= (int)$year ?>.</div><?php else: ?>
                <div class="fin-bars" role="img" aria-label="Monthly approved fee collections">
                    <?php foreach ($monthly as $row): $value = (float)$row['collected']; $height = $value > 0 ? max(2, $value / $collectionMax * 100) : 0; ?>
                        <div class="fin-bar-column" title="<?= $escape($row['month']) ?>: KES <?= number_format($value, 2) ?>">
                            <span class="fin-bar-value"><?= number_format($value, 0) ?></span>
                            <span class="fin-bar-fill" style="height:<?= number_format($height, 2, '.', '') ?>%"></span>
                            <span class="fin-bar-label"><?= $escape($row['month']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div></section>
        <section class="fin-card"><div class="fin-card-head"><h2>Payment method analysis</h2><p>Confirmed payments in the selected year.</p></div><div class="fin-card-body">
            <?php if (!$byMethod): ?><div class="fin-empty-chart">No payment methods to report.</div><?php else: ?>
                <div class="fin-method-list" role="list">
                    <?php foreach ($byMethod as $row): $value = (float)$row['total']; $width = $methodTotal > 0 ? $value / $methodTotal * 100 : 0; ?>
                        <div class="fin-method-row" role="listitem"><span><?= $escape($row['payment_method']) ?></span><strong>KES <?= number_format($value, 2) ?></strong><div class="fin-method-track" aria-hidden="true"><span style="width:<?= number_format($width, 2, '.', '') ?>%"></span></div></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div></section>
    </div>
    <section class="fin-card"><div class="fin-card-head"><h2>Monthly expenses</h2><p>Recorded expenses for <?= (int)$year ?>.</p></div><div class="fin-card-body">
        <?php if (!$expenses): ?><div class="fin-empty-chart">No expenses recorded for <?= (int)$year ?>.</div><?php else: ?>
            <div class="fin-bars" role="img" aria-label="Monthly school expenses">
                <?php foreach ($expenses as $row): $value = (float)$row['amount']; $height = $value > 0 ? max(2, $value / $expenseMax * 100) : 0; ?>
                    <div class="fin-bar-column" title="<?= $escape($row['month']) ?>: KES <?= number_format($value, 2) ?>">
                        <span class="fin-bar-value"><?= number_format($value, 0) ?></span>
                        <span class="fin-bar-fill" style="height:<?= number_format($height, 2, '.', '') ?>%;background:#c95a4b"></span>
                        <span class="fin-bar-label"><?= $escape($row['month']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div></section>

    <section class="fin-card"><div class="fin-card-head"><h2>Budget performance by votehead</h2><p>Calendar-year budgets compared with posted expenses for <?= (int)$year ?>; reversed expenses are excluded.</p></div>
        <div class="fin-table-wrap"><table class="fin-table"><thead><tr><th>Votehead</th><th>Budget</th><th>Actual</th><th>Remaining / (over)</th><th>Utilization</th></tr></thead><tbody>
        <?php $hasBudgetRows = false; foreach ($budgets as $budget): if ($budget['budget_amount'] === null && (float)$budget['actual_amount'] === 0.0) { continue; } $hasBudgetRows = true; $budgetAmount = (float)($budget['budget_amount'] ?? 0); $actualAmount = (float)$budget['actual_amount']; $variance = $budgetAmount - $actualAmount; ?>
            <tr><td><?= $escape($budget['votehead_name']) ?></td><td><?= $budgetAmount > 0 ? 'KES ' . number_format($budgetAmount, 2) : 'Not set' ?></td><td>KES <?= number_format($actualAmount, 2) ?></td><td style="color:<?= $variance < 0 ? '#a33d2c' : '#087a48' ?>">KES <?= number_format($variance, 2) ?></td><td><?= $budgetAmount > 0 ? number_format($actualAmount / $budgetAmount * 100, 1) . '%' : '—' ?></td></tr>
        <?php endforeach; if (!$hasBudgetRows): ?><tr><td class="fin-muted" colspan="5">No budgets or posted expenses to report for this year.</td></tr><?php endif; ?>
        </tbody></table></div>
    </section>

    <section class="fin-card" id="classStreamAnalysis">
        <header class="fee-print-letterhead">
            <?php if ($schoolLogoUrl !== ''): ?><img class="fee-print-logo" src="<?= $escape($schoolLogoUrl) ?>" alt="School logo"><?php endif; ?>
            <div class="fee-print-details"><h1><?= $escape($schoolDetails['name']) ?></h1>
                <?php if ($schoolDetails['motto'] !== ''): ?><p class="fee-school-motto"><?= $escape($schoolDetails['motto']) ?></p><?php endif; ?>
                <?php $identityDetails = array_filter([($schoolDetails['code'] !== '' ? 'School Code: ' . $schoolDetails['code'] : ''), ($schoolDetails['principal'] !== '' ? 'Principal: ' . $schoolDetails['principal'] : '')]); if ($identityDetails): ?><p><?= $escape(implode('  |  ', $identityDetails)) ?></p><?php endif; ?>
                <?php if ($schoolDetails['address'] !== ''): ?><p><?= nl2br($escape($schoolDetails['address'])) ?></p><?php endif; ?>
                <?php $contactDetails = array_filter([($schoolDetails['phone'] !== '' ? 'Phone: ' . $schoolDetails['phone'] : ''), ($schoolDetails['email'] !== '' ? 'Email: ' . $schoolDetails['email'] : '')]); if ($contactDetails): ?><p><?= $escape(implode('  |  ', $contactDetails)) ?></p><?php endif; ?>
            </div>
        </header>
        <h2 class="fee-report-title">Class and Stream Fee Analysis</h2><p class="fee-report-period">Invoices and balances by current student class · Reporting year <?= (int)$year ?> · Printed <?= $escape(date('d M Y')) ?></p>
        <div class="fin-card-head" style="display:flex;align-items:center;justify-content:space-between;gap:1rem"><div><h2>Class and stream fee analysis</h2><p>Invoices and balances by current student class.</p></div><button class="fin-btn no-print" type="button" onclick="window.print()">Print analysis</button></div>
        <div class="fin-table-wrap"><table class="fin-table"><thead><tr><th>Grade</th><th>Stream</th><th>Billed</th><th>Settled</th><th>Outstanding</th><th>Collection rate</th></tr></thead><tbody>
        <?php if (!$classAnalysis): ?><tr><td class="fin-muted" colspan="6">No class billing data available.</td></tr><?php else: foreach ($classAnalysis as $row): $rate = (float)$row['billed'] > 0 ? (float)$row['settled'] / (float)$row['billed'] * 100 : 0; ?>
            <tr><td><?= $escape($row['grade_name'] ?? 'Unassigned') ?></td><td><?= $escape($row['stream_name'] ?? '—') ?></td><td>KES <?= number_format((float)$row['billed'], 2) ?></td><td>KES <?= number_format((float)$row['settled'], 2) ?></td><td>KES <?= number_format((float)$row['outstanding'], 2) ?></td><td><?= number_format($rate, 1) ?>%</td></tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>

    <div class="fin-chart-grid">
        <section class="fin-card"><div class="fin-card-head"><h2>Cashier collection report</h2><p>Approved transactions grouped by the staff member who entered them.</p></div>
            <div class="fin-table-wrap"><table class="fin-table"><thead><tr><th>Cashier</th><th>Transactions</th><th>Total collected</th></tr></thead><tbody><?php if (!$cashiers): ?><tr><td class="fin-muted" colspan="3">No cashier collections recorded.</td></tr><?php else: foreach ($cashiers as $cashier): ?><tr><td><?= $escape($cashier['cashier'] ?? 'Unassigned') ?></td><td><?= number_format((int)$cashier['payment_count']) ?></td><td>KES <?= number_format((float)$cashier['total'], 2) ?></td></tr><?php endforeach; endif; ?></tbody></table></div>
        </section>
        <section class="fin-card"><div class="fin-card-head"><h2>Discounts and bursaries</h2><p>Requests and approvals by adjustment type; scholarships are shown separately below.</p></div>
            <div class="fin-table-wrap"><table class="fin-table"><thead><tr><th>Type</th><th>Status</th><th>Records</th><th>Amount</th></tr></thead><tbody><?php if (!$adjustments): ?><tr><td class="fin-muted" colspan="4">No adjustment requests recorded.</td></tr><?php else: foreach ($adjustments as $item): ?><tr><td><?= $escape($item['adjustment_type']) ?></td><td><?= $escape($item['status']) ?></td><td><?= number_format((int)$item['record_count']) ?></td><td>KES <?= number_format((float)$item['total'], 2) ?></td></tr><?php endforeach; endif; ?></tbody></table></div>
        </section>
        <section class="fin-card"><div class="fin-card-head"><h2>Free and paid scholarships</h2><p>Free awards are fee relief, not collections. Posted paid awards are school collections.</p></div>
            <div class="fin-table-wrap"><table class="fin-table"><thead><tr><th>Type</th><th>Status</th><th>Awards</th><th>Amount</th></tr></thead><tbody><?php if (!$scholarships): ?><tr><td class="fin-muted" colspan="4">No scholarship awards recorded.</td></tr><?php else: foreach ($scholarships as $item): ?><tr><td><?= $escape($item['scholarship_type']) ?></td><td><?= $escape($item['status']) ?></td><td><?= number_format((int)$item['record_count']) ?></td><td>KES <?= number_format((float)$item['total'], 2) ?></td></tr><?php endforeach; endif; ?></tbody></table></div>
            <?php if ($scholarshipPayers): ?><div class="fin-card-head"><h2>Paid scholarship sponsors</h2></div><div class="fin-table-wrap"><table class="fin-table"><thead><tr><th>Payer / sponsor</th><th>Paid awards</th><th>Total</th></tr></thead><tbody><?php foreach ($scholarshipPayers as $payer): ?><tr><td><?= $escape($payer['payer_name'] ?? 'Unspecified') ?></td><td><?= number_format((int)$payer['award_count']) ?></td><td>KES <?= number_format((float)$payer['total'], 2) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
        </section>
    </div>
    <section class="fin-card"><div class="fin-card-head"><h2>Student credits and reconciliation</h2><p>Excess payments are carried forward and automatically applied to future invoice balances.</p></div>
        <div class="fin-card-body" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:.8rem">
            <div><span class="fin-muted">Credit issued</span><br><strong>KES <?= number_format((float)($creditTotals['issued'] ?? 0), 2) ?></strong></div>
            <div><span class="fin-muted">Credit applied</span><br><strong>KES <?= number_format((float)($creditTotals['applied'] ?? 0), 2) ?></strong></div>
            <div><span class="fin-muted">Credit available</span><br><strong>KES <?= number_format((float)($creditTotals['available'] ?? 0), 2) ?></strong></div>
            <div><span class="fin-muted">Payment reconciliation difference</span><br><strong style="color:<?= abs($reconciliationGap) < 0.01 ? '#087a48' : '#aa3e2d' ?>">KES <?= number_format($reconciliationGap, 2) ?></strong></div>
        </div>
    </section>
</main>
</div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
