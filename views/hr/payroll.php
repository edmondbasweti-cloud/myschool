<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$e=static fn(mixed $value):string=>htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');
$money=static fn(mixed $value):string=>'KES '.number_format((float)$value,2);
$run=$data['run'];
$items=$data['items'];
$defaultVotehead=0;
foreach($voteheads as $votehead){if(strtolower($votehead['name'])==='salaries'){$defaultVotehead=(int)$votehead['id'];break;}}
if(!$defaultVotehead&&!empty($voteheads))$defaultVotehead=(int)$voteheads[0]['id'];
$configured=array_values(array_filter($data['staff'],static fn(array $staff):bool=>!empty($staff['profile_id'])&&($staff['effective_from']??'')<=date('Y-m-t',strtotime($month.'-01'))));
$estimateGross=array_sum(array_map(static fn(array $staff):float=>(float)$staff['basic_salary']+(float)$staff['monthly_allowances'],$configured));
$estimateDeductions=array_sum(array_map(static fn(array $staff):float=>(float)$staff['monthly_deductions'],$configured));
?>
<style>
.payroll-page{width:100%;max-width:none;margin:0;color:#203b2e}.payroll-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:1rem}.payroll-head h1{margin:0;color:#17382a;font-size:1.5rem}.payroll-head p{margin:.3rem 0 0;color:#718078;font-size:.82rem}.payroll-nav{display:flex;gap:.45rem;flex-wrap:wrap;margin:.8rem 0 1rem}.payroll-nav a,.payroll-button{display:inline-flex;align-items:center;justify-content:center;padding:.55rem .78rem;border:1px solid #dce8e0;border-radius:7px;background:#fff;color:#315340;text-decoration:none;font-size:.78rem;font-weight:750;cursor:pointer}.payroll-nav a.active,.payroll-button.primary{background:#087a48;border-color:#087a48;color:#fff}.payroll-card{background:#fff;border:1px solid #dce8e0;border-radius:10px;margin-bottom:1rem;overflow:hidden}.payroll-card-head{display:flex;justify-content:space-between;align-items:center;gap:.6rem;flex-wrap:wrap;padding:.85rem 1rem;border-bottom:1px solid #e7eee9}.payroll-card-head h2{margin:0;color:#244b36;font-size:.96rem}.payroll-card-head p{margin:.25rem 0 0;color:#718078;font-size:.75rem}.payroll-card-body{padding:1rem}.payroll-filters{display:flex;align-items:flex-end;gap:.6rem;flex-wrap:wrap}.payroll-filters label,.payroll-form-label{display:grid;gap:.28rem;color:#53665b;font-size:.72rem;font-weight:700}.payroll-input,.payroll-select{min-height:39px;padding:.48rem .58rem;border:1px solid #d3e1d8;border-radius:6px;background:#fff;color:#294638;font:inherit;font-size:.8rem;box-sizing:border-box}.payroll-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.7rem;margin-bottom:1rem}.payroll-kpi{padding:.8rem .9rem;background:#fff;border:1px solid #e0eae4;border-radius:9px;min-width:0}.payroll-kpi span{display:block;color:#718078;font-size:.68rem;font-weight:700}.payroll-kpi strong{display:block;margin-top:.28rem;color:#17442e;font-size:1.25rem}.payroll-kpi small{display:block;margin-top:.22rem;color:#7a8980;font-size:.68rem}.payroll-table-wrap{overflow:auto}.payroll-table{width:100%;min-width:1050px;border-collapse:collapse}.payroll-table th{padding:.62rem .65rem;background:#f3f8f5;color:#617368;text-align:left;font-size:.65rem;text-transform:uppercase;white-space:nowrap}.payroll-table td{padding:.6rem .65rem;border-top:1px solid #edf2ee;vertical-align:middle;font-size:.78rem}.payroll-table input{width:120px}.payroll-staff{min-width:170px}.payroll-staff strong{display:block;color:#294638}.payroll-staff small{color:#77867d}.payroll-note{color:#66796d;font-size:.74rem;line-height:1.5}.payroll-alert{padding:.7rem .85rem;margin-bottom:.8rem;border-radius:7px;font-size:.82rem}.payroll-alert.success{background:#eaf7ef;color:#17683d}.payroll-alert.error{background:#fff1f0;color:#a23326}.payroll-status{display:inline-flex;padding:.27rem .55rem;border-radius:999px;background:#fff6df;color:#8b5b0c;font-size:.7rem;font-weight:750}.payroll-status.posted{background:#e5f5eb;color:#17683d}.payroll-actions{display:flex;align-items:flex-end;gap:.55rem;flex-wrap:wrap}.payroll-actions form{display:flex;align-items:flex-end;gap:.5rem;flex-wrap:wrap}.payroll-empty{padding:2rem;text-align:center;color:#75847b;font-size:.82rem}
@media(max-width:760px){.page-wrap:has(.payroll-page) .page-content{padding:.75rem!important}.payroll-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.payroll-card-body{padding:.7rem}.payroll-nav{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}.payroll-nav a{min-height:42px}}
@media print{.sidebar,.topnav,.payroll-nav,.payroll-filters,.payroll-actions,.profile-save,.no-print{display:none!important}.page-wrap{margin:0!important;padding:0!important;width:100%!important}.payroll-page{max-width:none}.payroll-card{break-inside:avoid;border-color:#aaa;box-shadow:none}.payroll-table{min-width:0}.payroll-table thead{display:table-header-group}.payroll-table tr{break-inside:avoid}.payroll-table th{background:#eee!important;color:#111}}
</style>
<div class="page-wrap"><div class="page-content" style="width:100%"><main class="payroll-page">
    <header class="payroll-head"><div><h1>HR &amp; Payroll</h1><p>Configure recurring staff pay, prepare monthly payroll, and post the net payroll amount to the Finance expense ledger.</p></div></header>
    <nav class="payroll-nav" aria-label="HR navigation"><a href="/hr/staff">Staff directory</a><a class="active" href="/hr/payroll">Payroll</a><a href="/hr/leave">Leave management</a><a href="/finance/expenses">Finance expenses</a></nav>
    <?php if($flash): ?><div role="status" class="payroll-alert <?= $e($flash['type']) ?>"><?= $e($flash['message']) ?></div><?php endif; ?>
    <section class="payroll-card no-print"><div class="payroll-card-body"><form class="payroll-filters" method="GET" action="/hr/payroll"><label>Payroll month<input class="payroll-input" type="month" name="month" value="<?= $e($month) ?>" required></label><button class="payroll-button primary" type="submit">Load month</button></form></div></section>
    <section class="payroll-kpis" aria-label="Payroll totals">
        <article class="payroll-kpi"><span>Included staff</span><strong><?= number_format($run?(int)$run['staff_count']:count($configured)) ?></strong><small><?= $run?'Saved payroll snapshot':'With an effective salary profile' ?></small></article>
        <article class="payroll-kpi"><span>Gross payroll</span><strong><?= $money($run?$run['gross_total']:$estimateGross) ?></strong><small>Basic salary plus monthly allowances</small></article>
        <article class="payroll-kpi"><span>Deductions</span><strong><?= $money($run?$run['deductions_total']:$estimateDeductions) ?></strong><small>Configured monthly deductions</small></article>
        <article class="payroll-kpi"><span>Net payroll</span><strong><?= $money($run?$run['net_total']:$estimateGross-$estimateDeductions) ?></strong><small>Amount to post as salary expense</small></article>
    </section>

    <section class="payroll-card">
        <header class="payroll-card-head"><div><h2>Staff salary profiles</h2><p>Monthly KES amounts. Changes affect future payroll runs; saved runs keep their original salary snapshot.</p></div><span><?= count($data['staff']) ?> active staff accounts</span></header>
        <div class="payroll-table-wrap"><table class="payroll-table"><thead><tr><th>Staff member</th><th>Role</th><th>Basic salary</th><th>Monthly allowances</th><th>Monthly deductions</th><th>Effective from</th><th>Profile note</th><th></th></tr></thead><tbody>
            <?php if(!$data['staff']): ?><tr><td colspan="8" class="payroll-empty">No active staff accounts are available.</td></tr><?php else: foreach($data['staff'] as $person): $formId='pay-profile-'.(int)$person['id']; ?>
            <tr>
                <td class="payroll-staff"><form id="<?= $formId ?>" method="POST" action="/hr/payroll/staff"><input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token']??'') ?>"><input type="hidden" name="staff_user_id" value="<?= (int)$person['id'] ?>"><input type="hidden" name="month" value="<?= $e($month) ?>"></form><strong><?= $e($person['first_name'].' '.$person['last_name']) ?></strong><small><?= $e($person['email']??'') ?></small></td>
                <td><?= $e($person['role_name']) ?></td>
                <td><input form="<?= $formId ?>" class="payroll-input" type="number" min="0.01" max="9999999999" step="0.01" name="basic_salary" value="<?= $e($person['basic_salary']??'') ?>" placeholder="0.00" required aria-label="Basic salary for <?= $e($person['first_name'].' '.$person['last_name']) ?>"></td>
                <td><input form="<?= $formId ?>" class="payroll-input" type="number" min="0" max="9999999999" step="0.01" name="monthly_allowances" value="<?= $e($person['monthly_allowances']??'0.00') ?>" required aria-label="Monthly allowances"></td>
                <td><input form="<?= $formId ?>" class="payroll-input" type="number" min="0" max="9999999999" step="0.01" name="monthly_deductions" value="<?= $e($person['monthly_deductions']??'0.00') ?>" required aria-label="Monthly deductions"></td>
                <td><input form="<?= $formId ?>" class="payroll-input" type="date" name="effective_from" value="<?= $e($person['effective_from']??date('Y-m-01')) ?>" required aria-label="Effective date"></td>
                <td><input form="<?= $formId ?>" class="payroll-input" style="width:170px" type="text" name="notes" maxlength="1000" value="<?= $e($person['notes']??'') ?>" placeholder="Optional note"></td>
                <td><button form="<?= $formId ?>" class="payroll-button profile-save" type="submit">Save profile</button></td>
            </tr>
            <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>

    <section class="payroll-card">
        <header class="payroll-card-head"><div><h2>Payroll run · <?= $e(date('F Y',strtotime($month.'-01'))) ?></h2><p>Process creates a reviewable draft. Posting creates a linked Salaries expense and finance journal entry.</p></div><?php if($run): ?><span class="payroll-status <?= $run['status']==='Posted'?'posted':'' ?>"><?= $e($run['status']) ?></span><?php endif; ?></header>
        <div class="payroll-card-body">
            <?php if(!$run): ?>
                <div class="payroll-actions"><form method="POST" action="/hr/payroll/process"><input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token']??'') ?>"><input type="hidden" name="month" value="<?= $e($month) ?>"><button class="payroll-button primary" type="submit" <?= !$configured?'disabled':'' ?>>Process payroll for <?= $e($month) ?></button></form><span class="payroll-note">Profiles effective by month end are included. Configure salary profiles above first.</span></div>
            <?php else: ?>
                <div class="payroll-actions no-print">
                    <a class="payroll-button" href="/hr/payroll/<?= (int)$run['id'] ?>/payslips" target="_blank" rel="noopener">Print payslips</a>
                    <a class="payroll-button" href="/hr/payroll/report.csv?run_id=<?= (int)$run['id'] ?>">Download CSV</a>
                    <?php if($run['status']==='Draft'): ?>
                    <form method="POST" action="/hr/payroll/process" onsubmit="return confirm('Recalculate this draft from the current salary profiles? Its saved staff totals will be replaced.');"><input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token']??'') ?>"><input type="hidden" name="month" value="<?= $e($month) ?>"><button class="payroll-button" type="submit">Recalculate draft</button></form>
                    <form method="POST" action="/hr/payroll/<?= (int)$run['id'] ?>/post"><input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token']??'') ?>"><input type="hidden" name="month" value="<?= $e($month) ?>">
                        <label class="payroll-form-label">Salary votehead<select class="payroll-select" name="votehead_id" required><?php foreach($voteheads as $votehead): ?><option value="<?= (int)$votehead['id'] ?>" <?= (int)$votehead['id']===$defaultVotehead?'selected':'' ?>><?= $e($votehead['name']) ?></option><?php endforeach; ?></select></label>
                        <label class="payroll-form-label">Payment method<select class="payroll-select" name="payment_method" required><?php foreach($paymentMethods as $method): ?><option value="<?= $e($method) ?>" <?= $method==='Bank Transfer'?'selected':'' ?>><?= $e($method) ?></option><?php endforeach; ?></select></label>
                        <label class="payroll-form-label">Payment date<input class="payroll-input" type="date" name="expense_date" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required></label>
                        <button class="payroll-button primary" type="submit" <?= !$voteheads?'disabled':'' ?>>Post net payroll to Finance</button>
                    </form>
                    <?php endif; ?>
                </div>
                <?php if($run['status']==='Posted'): ?><p class="payroll-note" style="margin:.85rem 0 0"><?php if($run['finance_expense_id']): ?><a href="/finance/expenses?year=<?= (int)substr((string)$run['expense_date'],0,4) ?>#expense-<?= (int)$run['finance_expense_id'] ?>" style="color:#087a48;font-weight:750">Open Finance expense #<?= (int)$run['finance_expense_id'] ?></a><?php else: ?>Finance expense not found<?php endif; ?> · <?= $e($run['finance_expense_status']??'') ?><?= !empty($run['reference_number'])?' · Ref '.$e($run['reference_number']):'' ?><?= !empty($run['expense_date'])?' · '.$e($run['expense_date']):'' ?><?= !empty($run['payment_method'])?' · '.$e($run['payment_method']):'' ?></p><?php endif; ?>
            <?php endif; ?>
            <?php if($run&&$run['status']==='Draft'&&!$voteheads): ?><p class="payroll-alert error" style="margin-top:.8rem">Finance has no active voteheads. Activate or create the Salaries votehead before posting.</p><?php endif; ?>
        </div>
        <?php if($run): ?><div class="payroll-table-wrap"><table class="payroll-table"><thead><tr><th>Staff member</th><th>Role at processing</th><th>Basic salary</th><th>Allowances</th><th>Gross</th><th>Deductions</th><th>Net pay</th></tr></thead><tbody>
            <?php foreach($items as $item): ?><tr><td class="payroll-staff"><strong><?= $e($item['staff_name_snapshot']) ?></strong><small>Effective <?= $e($item['effective_from']) ?></small></td><td><?= $e($item['role_snapshot']) ?></td><td><?= $money($item['basic_salary']) ?></td><td><?= $money($item['allowances']) ?></td><td><?= $money($item['gross_pay']) ?></td><td><?= $money($item['deductions']) ?></td><td><strong><?= $money($item['net_pay']) ?></strong></td></tr><?php endforeach; ?>
            <tr><td colspan="2"><strong>Run totals</strong></td><td></td><td></td><td><strong><?= $money($run['gross_total']) ?></strong></td><td><strong><?= $money($run['deductions_total']) ?></strong></td><td><strong><?= $money($run['net_total']) ?></strong></td></tr>
        </tbody></table></div><?php endif; ?>
    </section>
    <p class="payroll-note">Payroll profiles store monthly amounts in KES. Deductions are administrator-entered payroll adjustments; this system does not calculate statutory tax or contribution rules. Posting records net pay as a Salaries expense in Finance; deductions and gross totals remain visible on the payroll run and payslips.</p>
</main></div></div>
<?php $content=ob_get_clean();require BASE_PATH . '/views/layout/app.php'; ?>
