<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$operationNames = [
    'expenses' => 'Expenses',
    'budgets' => 'Budgets',
    'voteheads' => 'Voteheads',
    'scholarships' => 'Scholarships',
];
$postedExpenseTotal = 0.0;
foreach (($expenses ?? []) as $expense) {
    if ($expense['status'] === 'Posted') {
        $postedExpenseTotal += (float)$expense['amount'];
    }
}
$scholarshipSummary = ['posted' => 0, 'free_count' => 0, 'free_total' => 0.0, 'paid_count' => 0, 'paid_total' => 0.0];
foreach (($scholarships ?? []) as $award) {
    if ($award['status'] !== 'Approved') {
        continue;
    }
    $scholarshipSummary['posted']++;
    if ($award['scholarship_type'] === 'Free') {
        $scholarshipSummary['free_count']++;
        $scholarshipSummary['free_total'] += (float)$award['amount'];
    } elseif ($award['scholarship_type'] === 'Paid') {
        $scholarshipSummary['paid_count']++;
        $scholarshipSummary['paid_total'] += (float)$award['amount'];
    }
}
?>
<style>
    .finance-page{--green:#087a48;--ink:#19392c;--muted:#718078;--line:#e4ece7;width:100%;max-width:none;margin:0;color:var(--ink)}.finance-page *{box-sizing:border-box}
    .fin-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;margin-bottom:1rem;flex-wrap:wrap}.fin-head h1{font-size:1.55rem;margin:0;color:#17382a}.fin-head p{margin:.35rem 0 0;color:var(--muted);font-size:.84rem}
    .fin-nav{display:flex;gap:.45rem;flex-wrap:wrap}.fin-btn{display:inline-flex;align-items:center;justify-content:center;border:1px solid var(--line);border-radius:8px;padding:.54rem .76rem;background:#fff;color:#355448;text-decoration:none;font-size:.78rem;font-weight:700;cursor:pointer}.fin-btn.primary{background:var(--green);border-color:var(--green);color:#fff}.fin-btn.danger{color:#9a3e18;border-color:#f0c7b9}
    .fin-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.75rem;margin-bottom:1rem}.fin-kpi,.fin-card{background:#fff;border:1px solid var(--line);border-radius:11px;overflow:hidden}.fin-kpi{padding:.9rem 1rem}.fin-kpi span{display:block;color:var(--muted);font-size:.72rem;margin-bottom:.3rem}.fin-kpi strong{font-size:1rem;color:#193b2c}.fin-kpi .fin-kpi-detail{margin:.3rem 0 0;font-size:.7rem}
    .fin-card{margin-bottom:1rem}.fin-card-head{padding:.85rem 1rem;border-bottom:1px solid var(--line)}.fin-card-head h2{font-size:.94rem;margin:0;color:#1e3b2e}.fin-card-head p{font-size:.76rem;color:var(--muted);margin:.25rem 0 0}.fin-card-body{padding:1rem}
    .fin-form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(165px,1fr));gap:.75rem;align-items:end}.fin-label{display:block;font-size:.73rem;font-weight:700;color:#506259}.fin-label[hidden]{display:none}.fin-input,.fin-select{display:block;width:100%;margin-top:.34rem;padding:.62rem .68rem;border:1px solid #dce6df;border-radius:7px;background:#fff;color:#25382e;font-size:.82rem}
    .scholarship-picker .fin-input{margin-bottom:.35rem}.scholarship-search-results{position:static;max-height:220px;margin-top:.3rem;overflow:auto;background:#fff;border:1px solid #dce6df;border-radius:8px;box-shadow:0 6px 16px rgba(25,57,44,.1)}.scholarship-search-results[hidden],.scholarship-selected[hidden]{display:none}.scholarship-invoice-option{display:block;width:100%;padding:.65rem .75rem;border:0;border-bottom:1px solid #edf2ee;background:#fff;text-align:left;color:#25382e;cursor:pointer}.scholarship-invoice-option:last-child{border-bottom:0}.scholarship-invoice-option:hover,.scholarship-invoice-option:focus{background:#f1f8f3;outline:2px solid #087a48;outline-offset:-2px}.scholarship-invoice-option strong,.scholarship-invoice-option small{display:block}.scholarship-invoice-option small{margin-top:.18rem;color:#718078;font-size:.72rem}.scholarship-selected{margin-top:.45rem;padding:.55rem .65rem;border-radius:7px;background:#e8f6ec;color:#17633b;font-size:.76rem}
    .scholarship-register{min-width:1050px}.scholarship-actions{min-width:290px;vertical-align:top!important}.scholarship-action-row{display:flex;align-items:flex-start;gap:.35rem;flex-wrap:wrap}.scholarship-edit summary{list-style:none}.scholarship-edit summary::-webkit-details-marker{display:none}.scholarship-edit-form{display:grid;gap:.45rem;margin-top:.45rem;padding:.65rem;border:1px solid var(--line);border-radius:8px;background:#fbfdfb}.scholarship-edit-form .fin-label{font-size:.68rem}.scholarship-edit-form .fin-input{padding:.48rem .55rem;font-size:.76rem}.scholarship-reverse-form{display:flex;align-items:center;gap:.3rem;margin:0}.scholarship-reverse-form .fin-input{width:115px;min-width:0;margin:0;padding:.4rem .45rem;font-size:.72rem}.scholarship-reverse-form .fin-btn{padding:.44rem .5rem;white-space:nowrap}
    .fin-table-wrap{overflow:auto}.fin-table{width:100%;border-collapse:collapse;min-width:720px}.fin-table th{padding:.65rem .8rem;background:#f7faf8;text-align:left;font-size:.66rem;text-transform:uppercase;letter-spacing:.04em;color:#6d7e74;white-space:nowrap}.fin-table td{padding:.68rem .8rem;border-top:1px solid #edf2ee;font-size:.78rem;color:#43544a;vertical-align:middle}.fin-muted{color:#718078;font-size:.77rem}.fin-alert{padding:.72rem .9rem;border-radius:8px;margin:.7rem 0 1rem;font-size:.83rem}.fin-alert.success{background:#e8f6ec;color:#17633b}.fin-alert.error{background:#fff1eb;color:#9a3e18}.fin-pill{display:inline-block;border-radius:99px;padding:.24rem .55rem;font-size:.68rem;font-weight:700;background:#e9f6ed;color:#187545}.fin-pill.inactive,.fin-pill.reversed{background:#f1f2f1;color:#66736b}.fin-filter{display:flex;gap:.55rem;align-items:center;flex-wrap:wrap}.fin-inline-form{display:flex;gap:.4rem;align-items:center;flex-wrap:wrap}.fin-inline-form .fin-input{width:auto;min-width:140px;margin:0}
    @media(max-width:850px){.fin-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:600px){.fin-grid{grid-template-columns:1fr 1fr}.fin-nav{width:100%}.fin-btn{flex:1}.fin-card-body{padding:.75rem}}
</style>
<?php if ($section === 'scholarships'): ?>
<style>
    .scholarship-page .fin-head{align-items:center;margin-bottom:1.25rem}
    .scholarship-eyebrow{margin:0 0 .35rem;color:#087a48;font-size:.68rem;font-weight:800;letter-spacing:.11em;text-transform:uppercase}
    .scholarship-page .fin-head h1{font-size:clamp(1.6rem,2.4vw,2rem);letter-spacing:-.04em}
    .scholarship-page .fin-head p:not(.scholarship-eyebrow){max-width:760px;line-height:1.55}
    .scholarship-page .fin-nav{gap:.5rem}
    .scholarship-page .fin-btn{min-height:40px;padding:.58rem .85rem}
    .scholarship-page .fin-grid{gap:.9rem;margin-bottom:1.15rem}
    .scholarship-page .fin-kpi{position:relative;min-height:108px;padding:1rem 1.05rem 1rem 1.15rem;border-color:#e1eae4;border-radius:12px;box-shadow:0 2px 8px rgba(24,55,39,.035)}
    .scholarship-page .fin-kpi:before{position:absolute;inset:0 auto 0 0;width:4px;background:#087a48;content:""}
    .scholarship-page .fin-kpi:nth-child(2):before{background:#5275b8}
    .scholarship-page .fin-kpi:nth-child(3):before{background:#15865a}
    .scholarship-page .fin-kpi:nth-child(4):before{background:#a47719}
    .scholarship-page .fin-kpi span{font-size:.74rem}
    .scholarship-page .fin-kpi strong{display:block;margin:.2rem 0;font-size:1.25rem;font-variant-numeric:tabular-nums}
    .scholarship-page .fin-kpi .fin-kpi-detail{font-size:.73rem}
    .scholarship-page .fin-card{border-color:#e1eae4;border-radius:12px;box-shadow:0 2px 8px rgba(24,55,39,.03)}
    .scholarship-page .fin-card-head{display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;padding:1rem 1.15rem}
    .scholarship-page .fin-card-head h2{font-size:1rem;letter-spacing:-.01em}
    .scholarship-page .fin-card-head p{max-width:820px;line-height:1.5}
    .scholarship-page .fin-card-body{padding:1.15rem}
    .scholarship-page .scholarship-form-grid{display:grid;grid-template-columns:minmax(0,1fr);gap:1rem;align-items:stretch}
    .scholarship-page .scholarship-form-section{min-width:0;padding:1rem;border:1px solid #e6eee8;border-radius:10px;background:#fcfdfc}
    .scholarship-page .scholarship-form-section-heading{display:flex;align-items:flex-start;gap:.7rem;margin-bottom:.85rem}
    .scholarship-step-number{display:grid;flex:0 0 30px;height:30px;place-items:center;border-radius:50%;background:#e8f6ec;color:#17633b;font-size:.72rem;font-weight:800}
    .scholarship-page .scholarship-form-section-heading h3{margin:0;color:#203d30;font-size:.86rem}
    .scholarship-page .scholarship-form-section-heading p{margin:.22rem 0 0;color:#718078;font-size:.72rem;line-height:1.45}
    .scholarship-page .scholarship-field-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.75rem}
    .scholarship-page .scholarship-picker{max-width:760px}
    .scholarship-page #scholarship-invoice-search-status{display:block;margin-top:.4rem;line-height:1.45}
    .scholarship-page .fin-label{font-size:.75rem;line-height:1.45}
    .scholarship-page .fin-input,.scholarship-page .fin-select{min-height:42px}
    .scholarship-page .scholarship-form-note{align-self:center;margin:0;padding:.8rem;border-radius:8px;background:#f2f7f3;color:#52675b;font-size:.73rem;line-height:1.55}
    .scholarship-page .scholarship-form-note strong{color:#284b39}
    .scholarship-page .scholarship-form-actions{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:.1rem .1rem 0}
    .scholarship-page .scholarship-form-actions p{margin:0;color:#718078;font-size:.72rem}
    .scholarship-page .scholarship-form-submit{min-height:44px;padding:.7rem 1.15rem}
    .scholarship-page .scholarship-register-head{align-items:center}
    .scholarship-page .scholarship-year-filter{display:flex;align-items:center;gap:.45rem;margin:0}
    .scholarship-page .scholarship-register{min-width:920px}
    .scholarship-page .scholarship-register th{padding:.75rem .8rem}
    .scholarship-page .scholarship-register td{padding:.78rem .8rem;vertical-align:top}
    .scholarship-page .scholarship-register tbody tr:hover{background:#f9fcfa}
    .scholarship-student-name{font-weight:750;color:#203d30}
    .scholarship-secondary{display:block;margin-top:.18rem;color:#718078;font-size:.71rem;line-height:1.4;white-space:normal}
    .scholarship-type{display:inline-flex;padding:.28rem .58rem;border-radius:99px;background:#edf5ff;color:#315b91;font-size:.68rem;font-weight:750;white-space:nowrap}
    .scholarship-type.free{background:#e8f6ec;color:#17633b}
    .scholarship-amount{font-weight:750;font-variant-numeric:tabular-nums;white-space:nowrap}
    .scholarship-page .fin-pill.approved{background:#e8f6ec;color:#17633b}
    .scholarship-page .fin-pill.rejected{background:#fff0ed;color:#9a3e18}
    .scholarship-register-title{display:flex;align-items:center;gap:.65rem;flex-wrap:wrap}
    .scholarship-register-count{padding:.25rem .55rem;border-radius:99px;background:#f0f5f1;color:#52675b;font-size:.68rem;font-weight:750}
    .scholarship-page .scholarship-actions{min-width:130px}
    .scholarship-manage>summary,.scholarship-edit>summary,.scholarship-reverse>summary{list-style:none}
    .scholarship-manage>summary::-webkit-details-marker,.scholarship-edit>summary::-webkit-details-marker,.scholarship-reverse>summary::-webkit-details-marker{display:none}
    .scholarship-manage>summary{min-width:96px}
    .scholarship-manage-panel{display:grid;gap:.5rem;min-width:250px;margin-top:.5rem;padding:.65rem;border:1px solid #e4ece7;border-radius:8px;background:#fff;box-shadow:0 5px 16px rgba(24,55,39,.08)}
    .scholarship-edit>summary,.scholarship-reverse>summary{width:100%;justify-content:flex-start}
    .scholarship-edit-form{display:grid;gap:.55rem;margin-top:.5rem;padding:.65rem;border:1px solid #e8eee9;border-radius:8px;background:#f9fbf9}
    .scholarship-edit-form .fin-label{font-size:.7rem}
    .scholarship-edit-form .fin-input{min-height:38px;padding:.48rem .55rem;font-size:.76rem}
    .scholarship-reverse>p{margin:.45rem 0;color:#718078;font-size:.7rem;line-height:1.45}
    .scholarship-reverse-form{display:grid;gap:.45rem;margin:0}
    .scholarship-reverse-form .fin-input{width:100%;min-width:0;margin:0;padding:.5rem .55rem;font-size:.74rem}
    .scholarship-reverse-form .fin-btn{width:100%;min-height:38px;white-space:nowrap}
    @media(max-width:850px){.scholarship-page .scholarship-field-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:700px){.scholarship-page .fin-head{align-items:flex-start}.scholarship-page .fin-nav{width:100%}.scholarship-page .fin-nav .fin-btn{flex:1}.scholarship-page .fin-card-head{align-items:flex-start}.scholarship-page .scholarship-year-filter{width:100%}.scholarship-page .scholarship-form-actions{align-items:stretch;flex-direction:column-reverse}.scholarship-page .scholarship-form-submit{width:100%}}
    @media(max-width:520px){.scholarship-page .fin-grid{grid-template-columns:1fr 1fr}.scholarship-page .scholarship-field-grid{grid-template-columns:1fr}.scholarship-page .scholarship-form-section{padding:.8rem}.scholarship-page .scholarship-year-filter select{flex:1}.scholarship-page .scholarship-actions{min-width:120px}}
</style>
<?php endif; ?>
<div class="page-wrap"><div class="page-content" style="width:100%;">
<main class="finance-page<?= $section === 'scholarships' ? ' scholarship-page' : '' ?>">
    <header class="fin-head">
        <div>
            <?php if ($section === 'scholarships'): ?>
                <p class="scholarship-eyebrow">Student support &amp; sponsorships</p>
                <h1>Scholarships &amp; bursaries</h1>
                <p>Record fee relief and sponsor payments, then review the award register and its audit-preserved actions.</p>
            <?php else: ?>
                <h1><?= $escape($operationNames[$section] ?? 'Finance operations') ?></h1>
                <p>Post and track school finance operations with a complete audit trail.</p>
            <?php endif; ?>
        </div>
        <nav class="fin-nav" aria-label="Finance operations">
            <?php if ($section === 'scholarships'): ?>
                <a class="fin-btn" href="/finance">Finance overview</a>
                <a class="fin-btn" href="/finance/invoices">Invoices</a>
                <a class="fin-btn" href="/finance/reports">Reports</a>
                <a class="fin-btn primary" href="#record-scholarship">Record award</a>
            <?php else: ?>
                <?php foreach ($operationNames as $path => $label): ?><a class="fin-btn<?= $path === $section ? ' primary' : '' ?>" href="/finance/<?= $path ?>"><?= $escape($label) ?></a><?php endforeach; ?>
                <a class="fin-btn" href="/finance/fees">Fees</a><a class="fin-btn" href="/finance/reports">Reports</a>
            <?php endif; ?>
        </nav>
    </header>
    <?php if ($flash): ?><div class="fin-alert <?= $escape($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= $escape($flash['message']) ?></div><?php endif; ?>

    <?php if ($section === 'expenses'): ?>
        <section class="fin-grid" aria-label="Expense summary">
            <article class="fin-kpi"><span>Posted expenses · <?= (int)$year ?></span><strong>KES <?= number_format($postedExpenseTotal, 2) ?></strong></article>
            <article class="fin-kpi"><span>Transactions</span><strong><?= number_format(count(array_filter($expenses, static fn(array $expense): bool => $expense['status'] === 'Posted'))) ?></strong></article>
            <article class="fin-kpi"><span>Accounting</span><strong>Immediate posting</strong></article>
            <article class="fin-kpi"><span>Reversals</span><strong>Audit-preserved</strong></article>
        </section>
        <section class="fin-card"><div class="fin-card-head"><h2>Record an expense</h2><p>Expenses post immediately; use a reversal with a reason to correct an entry. Spending above budget is allowed and reported as an overrun.</p></div>
            <div class="fin-card-body"><form method="POST" action="/finance/expenses" class="fin-form-grid">
                <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>">
                <label class="fin-label">Expense title<input class="fin-input" name="title" maxlength="255" required></label>
                <label class="fin-label">Category<select class="fin-select" name="category" required><?php foreach ($categories as $category): ?><option value="<?= $escape($category) ?>"><?= $escape($category) ?></option><?php endforeach; ?></select></label>
                <label class="fin-label">Votehead<select class="fin-select" name="votehead_id" required><option value="">Select votehead</option><?php foreach ($voteheads as $votehead): ?><option value="<?= (int)$votehead['id'] ?>"><?= $escape($votehead['name']) ?></option><?php endforeach; ?></select></label>
                <label class="fin-label">Amount (KES)<input class="fin-input" type="number" name="amount" min="0.01" step="0.01" required></label>
                <label class="fin-label">Expense date<input class="fin-input" type="date" name="expense_date" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required></label>
                <label class="fin-label">Vendor / payee<input class="fin-input" name="vendor" maxlength="150"></label>
                <label class="fin-label">Payment method<select class="fin-select" name="payment_method" required><?php foreach ($paymentMethods as $method): ?><option value="<?= $escape($method) ?>"><?= $escape($method) ?></option><?php endforeach; ?></select></label>
                <label class="fin-label">Reference number<input class="fin-input" name="reference_number" maxlength="100"></label>
                <label class="fin-label">Description<input class="fin-input" name="description" maxlength="5000"></label>
                <button class="fin-btn primary" type="submit">Post expense</button>
            </form></div>
        </section>
        <section class="fin-card"><div class="fin-card-head"><h2>Expense ledger</h2><form method="GET" action="/finance/expenses" class="fin-filter"><label class="fin-muted" for="expense-year">Calendar year</label><select class="fin-select" style="width:auto" id="expense-year" name="year"><?php for ($option = (int)date('Y') + 1; $option >= (int)date('Y') - 7; $option--): ?><option value="<?= $option ?>" <?= $year === $option ? 'selected' : '' ?>><?= $option ?></option><?php endfor; ?></select><button class="fin-btn" type="submit">Apply</button></form></div>
            <div class="fin-table-wrap"><table class="fin-table"><thead><tr><th>Date</th><th>Expense</th><th>Votehead</th><th>Category</th><th>Vendor / reference</th><th>Method</th><th>Amount</th><th>Status / action</th></tr></thead><tbody>
                <?php if (!$expenses): ?><tr><td class="fin-muted" colspan="8">No expenses recorded for this calendar year.</td></tr><?php else: foreach ($expenses as $expense): ?><tr id="expense-<?= (int)$expense['id'] ?>">
                    <td><?= $escape($expense['expense_date']) ?></td><td><strong><?= $escape($expense['title']) ?></strong><br><span class="fin-muted"><?= $escape($expense['description'] ?? '') ?></span><?php if (!empty($expense['payroll_run_id'])): ?><br><a href="/hr/payroll?month=<?= urlencode((string)$expense['payroll_period']) ?>" style="display:inline-block;margin-top:.3rem;color:#087a48;font-size:.72rem;font-weight:700">Open payroll run <?= $escape($expense['payroll_period']) ?> →</a><?php endif; ?></td>
                    <td><?= $escape($expense['votehead_name'] ?? '—') ?></td><td><?= $escape($expense['category']) ?></td>
                    <td><?= $escape($expense['vendor'] ?? '—') ?><br><span class="fin-muted"><?= $escape($expense['reference_number'] ?? '—') ?></span></td>
                    <td><?= $escape($expense['payment_method']) ?></td><td>KES <?= number_format((float)$expense['amount'], 2) ?></td>
                    <td><?php if ($expense['status'] === 'Posted'): ?><span class="fin-pill">Posted</span><form method="POST" action="/finance/expenses/<?= (int)$expense['id'] ?>/reverse" class="fin-inline-form" onsubmit="return confirm('Reverse this posted expense? The transaction remains in the audit trail.');"><input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>"><input class="fin-input" name="reason" maxlength="500" required placeholder="Reason to reverse"><button class="fin-btn danger" type="submit">Reverse</button></form><?php else: ?><span class="fin-pill reversed">Reversed</span><br><span class="fin-muted"><?= $escape($expense['reversal_reason'] ?? '') ?></span><?php endif; ?></td>
                </tr><?php endforeach; endif; ?>
            </tbody></table></div>
        </section>
    <?php elseif ($section === 'budgets'): ?>
        <section class="fin-card"><div class="fin-card-head"><h2>Set a calendar-year budget</h2><p>Budgets are tracked by votehead and year. Actuals include posted expenses only and do not block entries when over budget.</p></div>
            <div class="fin-card-body"><form method="POST" action="/finance/budgets" class="fin-form-grid">
                <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>">
                <label class="fin-label">Calendar year<input class="fin-input" type="number" name="calendar_year" min="2000" max="2100" value="<?= (int)$year ?>" required></label>
                <label class="fin-label">Votehead<select class="fin-select" name="votehead_id" required><option value="">Select votehead</option><?php foreach ($voteheads as $votehead): ?><option value="<?= (int)$votehead['id'] ?>"><?= $escape($votehead['name']) ?></option><?php endforeach; ?></select></label>
                <label class="fin-label">Budget amount (KES)<input class="fin-input" type="number" name="amount" min="0.01" step="0.01" required></label>
                <button class="fin-btn primary" type="submit">Save budget</button>
            </form></div>
        </section>
        <section class="fin-card"><div class="fin-card-head"><h2>Budget vs actual · <?= (int)$year ?></h2><form method="GET" action="/finance/budgets" class="fin-filter"><label class="fin-muted" for="budget-year">Calendar year</label><select class="fin-select" style="width:auto" id="budget-year" name="year"><?php for ($option = (int)date('Y') + 1; $option >= (int)date('Y') - 7; $option--): ?><option value="<?= $option ?>" <?= $year === $option ? 'selected' : '' ?>><?= $option ?></option><?php endfor; ?></select><button class="fin-btn" type="submit">Apply</button></form></div>
            <div class="fin-table-wrap"><table class="fin-table"><thead><tr><th>Votehead</th><th>Budget</th><th>Posted actual</th><th>Remaining / (over)</th><th>Utilization</th></tr></thead><tbody>
                <?php if (!$budgets): ?><tr><td class="fin-muted" colspan="5">Create a votehead to begin budget tracking.</td></tr><?php else: foreach ($budgets as $budget): $budgetAmount = (float)($budget['budget_amount'] ?? 0); $actualAmount = (float)$budget['actual_amount']; $variance = $budgetAmount - $actualAmount; $utilization = $budgetAmount > 0 ? $actualAmount / $budgetAmount * 100 : null; ?><tr>
                    <td><?= $escape($budget['votehead_name']) ?><?= !(bool)$budget['is_active'] ? ' · inactive' : '' ?></td><td><?= $budgetAmount > 0 ? 'KES ' . number_format($budgetAmount, 2) : 'Not set' ?></td><td>KES <?= number_format($actualAmount, 2) ?></td><td style="color:<?= $variance < 0 ? '#a33d2c' : '#087a48' ?>">KES <?= number_format($variance, 2) ?></td><td><?= $utilization === null ? '—' : number_format($utilization, 1) . '%' ?></td>
                </tr><?php endforeach; endif; ?>
            </tbody></table></div>
        </section>
    <?php elseif ($section === 'voteheads'): ?>
        <section class="fin-card"><div class="fin-card-head"><h2>Create a votehead</h2><p>Voteheads categorize expenses and anchor annual budgets. Deactivate rather than delete a votehead already used in records.</p></div>
            <div class="fin-card-body"><form method="POST" action="/finance/voteheads" class="fin-form-grid"><input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>">
                <label class="fin-label">Name<input class="fin-input" name="name" maxlength="100" required></label><label class="fin-label">Description<input class="fin-input" name="description" maxlength="255"></label><button class="fin-btn primary" type="submit">Add votehead</button>
            </form></div>
        </section>
        <section class="fin-card"><div class="fin-card-head"><h2>Votehead register</h2><p>Seeded voteheads are ready to use; existing entries cannot be permanently deleted.</p></div><div class="fin-table-wrap"><table class="fin-table"><thead><tr><th>Name</th><th>Description</th><th>Status</th><th>Action</th></tr></thead><tbody>
            <?php foreach ($voteheads as $votehead): ?><tr><td><strong><?= $escape($votehead['name']) ?></strong></td><td><?= $escape($votehead['description'] ?? '—') ?></td><td><span class="fin-pill<?= !(bool)$votehead['is_active'] ? ' inactive' : '' ?>"><?= (bool)$votehead['is_active'] ? 'Active' : 'Inactive' ?></span></td><td><form method="POST" action="/finance/voteheads/<?= (int)$votehead['id'] ?>/status"><input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>"><input type="hidden" name="is_active" value="<?= (bool)$votehead['is_active'] ? '0' : '1' ?>"><button class="fin-btn" type="submit"><?= (bool)$votehead['is_active'] ? 'Deactivate' : 'Activate' ?></button></form></td></tr><?php endforeach; ?>
        </tbody></table></div></section>
    <?php elseif ($section === 'scholarships'): ?>
        <section class="fin-grid scholarship-summary" aria-label="Scholarship summary">
            <article class="fin-kpi"><span>Total awards</span><strong><?= count($scholarships ?? []) ?></strong><span class="fin-kpi-detail">In the selected calendar year</span></article>
            <article class="fin-kpi"><span>Currently posted</span><strong><?= (int)$scholarshipSummary['posted'] ?></strong><span class="fin-kpi-detail">Awards on student accounts</span></article>
            <article class="fin-kpi"><span>Fee relief</span><strong><?= (int)$scholarshipSummary['free_count'] ?> awards</strong><span class="fin-kpi-detail">KES <?= number_format($scholarshipSummary['free_total'], 2) ?> credited</span></article>
            <article class="fin-kpi"><span>Sponsor payments</span><strong><?= (int)$scholarshipSummary['paid_count'] ?> awards</strong><span class="fin-kpi-detail">KES <?= number_format($scholarshipSummary['paid_total'], 2) ?> collected</span></article>
        </section>
        <section class="fin-card" id="record-scholarship"><div class="fin-card-head"><div><h2>Record an award</h2><p>Add student support to the finance register in three short steps.</p></div></div>
            <div class="fin-card-body"><form method="POST" action="/finance/scholarships" class="scholarship-form-grid" id="scholarship-form"><input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>">
                <section class="scholarship-form-section scholarship-student-section" aria-labelledby="scholarship-step-student">
                    <div class="scholarship-form-section-heading"><span class="scholarship-step-number">01</span><div><h3 id="scholarship-step-student">Choose a student invoice</h3><p>Search by student name or admission number, then select the matching invoice.</p></div></div>
                    <div class="fin-label scholarship-picker"><label for="scholarship-invoice-search">Student</label><input class="fin-input" id="scholarship-invoice-search" type="search" autocomplete="off" placeholder="Start typing a student name or admission number" aria-autocomplete="list" aria-controls="scholarship-invoice-results" aria-expanded="false" required><input type="hidden" id="scholarship-invoice-id" name="invoice_id"><div class="scholarship-search-results" id="scholarship-invoice-results" role="listbox" aria-label="Matching student invoices" hidden></div><div class="scholarship-selected" id="scholarship-invoice-selected" aria-live="polite" hidden></div><span id="scholarship-invoice-search-status" class="fin-muted" aria-live="polite">Type at least 2 characters to search.</span></div>
                </section>
                <section class="scholarship-form-section" aria-labelledby="scholarship-step-details">
                    <div class="scholarship-form-section-heading"><span class="scholarship-step-number">02</span><div><h3 id="scholarship-step-details">Set award details</h3><p>Choose how the award is applied and when it was given.</p></div></div>
                    <div class="scholarship-field-grid">
                        <label class="fin-label">Scholarship type<select class="fin-select" id="scholarship-type" name="scholarship_type" required><option value="Free">Free · fee relief</option><option value="Paid">Paid · sponsor payment</option></select></label>
                        <label class="fin-label">Amount (KES)<input class="fin-input" type="number" name="amount" min="0.01" step="0.01" required></label>
                        <label class="fin-label">Award / payment date<input class="fin-input" type="date" name="award_date" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required></label>
                    </div>
                </section>
                <section class="scholarship-form-section" aria-labelledby="scholarship-step-sponsor">
                    <div class="scholarship-form-section-heading"><span class="scholarship-step-number">03</span><div><h3 id="scholarship-step-sponsor">Add sponsor and description</h3><p>Paid awards require a sponsor name. Add a reference if available.</p></div></div>
                    <div class="scholarship-field-grid">
                        <label class="fin-label">Payer / sponsor name<input class="fin-input" name="payer_name" maxlength="150"></label>
                        <label class="fin-label">Payment reference <span class="fin-muted">(optional)</span><input class="fin-input" name="reference_number" maxlength="100"></label>
                        <label class="fin-label">Description<input class="fin-input" name="description" maxlength="255" required placeholder="e.g. Term 1 tuition support"></label>
                    </div>
                </section>
                <p class="scholarship-form-note"><strong>Free:</strong> reduces the student’s invoice balance. <strong>Paid:</strong> records a sponsor payment as a collection.</p>
                <div class="scholarship-form-actions"><p>Review the student and award details before posting.</p><button class="fin-btn primary scholarship-form-submit" type="submit">Post award</button></div>
            </form></div>
        </section>
        <section class="fin-card"><div class="fin-card-head scholarship-register-head"><div><div class="scholarship-register-title"><h2>Award register</h2><span class="scholarship-register-count"><?= count($scholarships ?? []) ?> awards</span></div><p>Use Manage on a posted award to edit it or reverse it with an audit reason.</p></div><form method="GET" action="/finance/scholarships" class="fin-filter scholarship-year-filter"><label class="fin-muted" for="scholarship-year">Calendar year</label><select class="fin-select" style="width:auto" id="scholarship-year" name="year"><?php for ($option = (int)date('Y') + 1; $option >= (int)date('Y') - 7; $option--): ?><option value="<?= $option ?>" <?= $year === $option ? 'selected' : '' ?>><?= $option ?></option><?php endfor; ?></select><button class="fin-btn" type="submit">Apply</button></form></div>
            <div class="fin-table-wrap"><table class="fin-table scholarship-register"><thead><tr><th>Award date</th><th>Student</th><th>Support type</th><th>Sponsor / details</th><th>Amount</th><th>Status / receipt</th><th>Manage</th></tr></thead><tbody>
                <?php if (!$scholarships): ?><tr><td class="fin-muted" colspan="7">No scholarship awards recorded for this calendar year.</td></tr><?php else: foreach ($scholarships as $award): $awardStatus = $award['status'] === 'Approved' ? 'Posted' : $award['status']; $awardStatusClass = $award['status'] === 'Approved' ? 'approved' : ($award['status'] === 'Rejected' ? 'rejected' : ''); ?>
                    <tr>
                        <td><?= $escape($award['award_date']) ?></td>
                        <td><span class="scholarship-student-name"><?= $escape($award['first_name'] . ' ' . $award['last_name']) ?></span><span class="scholarship-secondary"><?= $escape($award['admission_number']) ?></span></td>
                        <td><span class="scholarship-type<?= $award['scholarship_type'] === 'Free' ? ' free' : '' ?>"><?= $escape($award['scholarship_type'] === 'Free' ? 'Fee relief' : 'Sponsor payment') ?></span></td>
                        <td><strong><?= $escape($award['payer_name'] ?? 'School support') ?></strong><span class="scholarship-secondary"><?= $escape($award['description']) ?></span><span class="scholarship-secondary">Invoice <?= $escape($award['invoice_number']) ?></span></td>
                        <td class="scholarship-amount">KES <?= number_format((float)$award['amount'], 2) ?></td>
                        <td><span class="fin-pill <?= $awardStatusClass ?>"><?= $escape($awardStatus) ?></span><?php if ($award['receipt_number']): ?><span class="scholarship-secondary"><?= $escape($award['receipt_number']) ?></span><?php endif; ?></td>
                        <td class="scholarship-actions">
                            <?php if ($award['status'] === 'Approved'): ?>
                                <details class="scholarship-manage">
                                    <summary class="fin-btn">Manage</summary>
                                    <div class="scholarship-manage-panel">
                                        <details class="scholarship-edit">
                                            <summary class="fin-btn">Edit award</summary>
                                            <form method="POST" action="/finance/scholarships/<?= (int)$award['id'] ?>/edit" class="scholarship-edit-form">
                                                <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>">
                                                <label class="fin-label">Amount (KES)<input class="fin-input" type="number" name="amount" min="0.01" step="0.01" value="<?= $escape($award['amount']) ?>" required></label>
                                                <label class="fin-label">Award / payment date<input class="fin-input" type="date" name="award_date" max="<?= date('Y-m-d') ?>" value="<?= $escape($award['award_date']) ?>" required></label>
                                                <?php if ($award['scholarship_type'] === 'Paid'): ?>
                                                    <label class="fin-label">Payer / sponsor<input class="fin-input" name="payer_name" maxlength="150" value="<?= $escape($award['payer_name'] ?? '') ?>" required></label>
                                                    <label class="fin-label">Payment reference<input class="fin-input" name="reference_number" maxlength="100" value="<?= $escape($award['reference_number'] ?? '') ?>"></label>
                                                <?php endif; ?>
                                                <label class="fin-label">Description<input class="fin-input" name="description" maxlength="255" value="<?= $escape($award['description']) ?>" required></label>
                                                <button class="fin-btn primary" type="submit">Save changes</button>
                                            </form>
                                        </details>
                                        <details class="scholarship-reverse">
                                            <summary class="fin-btn danger">Reverse award</summary>
                                            <p>This removes the award from the student account but keeps its audit history.</p>
                                            <form method="POST" action="/finance/scholarships/<?= (int)$award['id'] ?>/reverse" class="scholarship-reverse-form" onsubmit="return confirm('Reverse this scholarship award?');">
                                                <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>">
                                                <label class="fin-label">Reason for reversal<input class="fin-input" name="reason" maxlength="500" required placeholder="Enter a reason"></label>
                                                <button class="fin-btn danger" type="submit">Confirm reversal</button>
                                            </form>
                                        </details>
                                    </div>
                                </details>
                            <?php else: ?>
                                <span class="fin-muted">No actions available</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody></table></div>
        </section>
        <script>
        (() => {
            const type = document.getElementById('scholarship-type');
            const payerInput = document.querySelector('[name="payer_name"]');
            const searchInput = document.getElementById('scholarship-invoice-search');
            const invoiceIdInput = document.getElementById('scholarship-invoice-id');
            const results = document.getElementById('scholarship-invoice-results');
            const selectedInvoice = document.getElementById('scholarship-invoice-selected');
            const searchStatus = document.getElementById('scholarship-invoice-search-status');
            let searchTimer;
            let searchRequest;
            const closeResults = () => {
                results.hidden = true;
                searchInput.setAttribute('aria-expanded', 'false');
            };
            const updateScholarshipFields = () => {
                const paid = type.value === 'Paid';
                payerInput.required = paid;
            };
            searchInput.addEventListener('input', () => {
                clearTimeout(searchTimer);
                if (searchRequest) searchRequest.abort();
                invoiceIdInput.value = '';
                selectedInvoice.hidden = true;
                selectedInvoice.textContent = '';
                searchInput.setCustomValidity('');
                results.replaceChildren();
                const query = searchInput.value.trim();
                if (query.length < 2) {
                    closeResults();
                    searchStatus.textContent = 'Type at least 2 characters, then select the student invoice from the results.';
                    return;
                }
                searchStatus.textContent = 'Searching students and invoices…';
                searchTimer = setTimeout(async () => {
                    searchRequest = new AbortController();
                    try {
                        const response = await fetch('/finance/scholarships/search?q=' + encodeURIComponent(query), {
                            headers: {'Accept': 'application/json'},
                            signal: searchRequest.signal
                        });
                        const data = await response.json();
                        if (!response.ok) throw new Error(data.error || 'Invoice search failed.');
                        const invoices = data.invoices || [];
                        results.replaceChildren();
                        invoices.forEach(invoice => {
                            const name = [invoice.first_name, invoice.middle_name, invoice.last_name].filter(Boolean).join(' ');
                            const balance = Number(invoice.balance || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
                            const option = document.createElement('button');
                            option.type = 'button';
                            option.className = 'scholarship-invoice-option';
                            option.setAttribute('role', 'option');
                            option.setAttribute('aria-selected', 'false');
                            const studentName = document.createElement('strong');
                            studentName.textContent = name;
                            const invoiceDetails = document.createElement('small');
                            invoiceDetails.textContent = invoice.admission_number + ' · ' + invoice.invoice_number + ' · balance KES ' + balance;
                            option.append(studentName, invoiceDetails);
                            option.addEventListener('click', () => {
                                invoiceIdInput.value = String(invoice.id);
                                searchInput.value = name;
                                searchInput.setCustomValidity('');
                                selectedInvoice.textContent = 'Selected: ' + name + ' · ' + invoice.admission_number + ' · ' + invoice.invoice_number + ' · balance KES ' + balance;
                                selectedInvoice.hidden = false;
                                searchStatus.textContent = 'Student invoice selected.';
                                closeResults();
                            });
                            results.append(option);
                        });
                        results.hidden = invoices.length === 0;
                        searchInput.setAttribute('aria-expanded', invoices.length ? 'true' : 'false');
                        searchStatus.textContent = invoices.length
                            ? invoices.length + ' matching invoice(s). Select a student to continue.'
                            : 'No non-cancelled invoices matched. Check the student or invoice details.';
                    } catch (error) {
                        if (error.name !== 'AbortError') {
                            closeResults();
                            searchStatus.textContent = error.message || 'Invoice search failed.';
                        }
                    }
                }, 220);
            });
            document.getElementById('scholarship-form').addEventListener('submit', event => {
                if (!invoiceIdInput.value) {
                    event.preventDefault();
                    searchInput.setCustomValidity('Select a student invoice from the search results.');
                    searchInput.reportValidity();
                }
            });
            type.addEventListener('change', updateScholarshipFields);
            updateScholarshipFields();
        })();
        </script>
    <?php endif; ?>
</main>
</div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
