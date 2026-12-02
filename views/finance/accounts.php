<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>
<style>
    .finance-page{--green:#087a48;--ink:#19392c;--muted:#718078;--line:#e4ece7;width:100%;max-width:none;margin:0;color:var(--ink)}.finance-page *{box-sizing:border-box}.finance-accounts-content{width:100%;padding:clamp(8px,1.25vw,18px)!important}.accounts-filter,.finance-page>.fin-card{width:100%}
    .fin-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;margin-bottom:1rem;flex-wrap:wrap}.fin-head h1{font-size:1.55rem;margin:0;color:#17382a}.fin-head p{margin:.35rem 0 0;color:var(--muted);font-size:.84rem}
    .fin-nav{display:flex;gap:.45rem;flex-wrap:wrap}.fin-btn{display:inline-flex;align-items:center;justify-content:center;border:1px solid var(--line);border-radius:8px;padding:.56rem .8rem;background:#fff;color:#355448;text-decoration:none;font-size:.79rem;font-weight:700;cursor:pointer}.fin-btn.primary{background:var(--green);border-color:var(--green);color:#fff}
    .fin-card{background:#fff;border:1px solid var(--line);border-radius:11px;overflow:hidden}.fin-card-head{padding:.9rem 1rem;border-bottom:1px solid var(--line)}.fin-card-head h2{font-size:.94rem;margin:0;color:#1e3b2e}.fin-card-head p{font-size:.76rem;color:var(--muted);margin:.25rem 0 0}.fin-table-wrap{overflow:auto}
    .fin-table{width:100%;border-collapse:collapse;min-width:780px}.fin-table th{padding:.68rem .8rem;background:#f7faf8;text-align:left;font-size:.66rem;text-transform:uppercase;letter-spacing:.04em;color:#6d7e74;white-space:nowrap}.fin-table td{padding:.68rem .8rem;border-top:1px solid #edf2ee;font-size:.79rem;color:#43544a;vertical-align:middle}
    .fin-input,.fin-select{padding:.52rem .6rem;border:1px solid #dce6df;border-radius:7px;background:#fff;font-size:.78rem}.fin-link{color:var(--green);font-weight:700;text-decoration:none}.fin-strong{font-weight:750;color:#203d30!important}.balance-due{color:#b42318!important;font-weight:800}.fin-empty{text-align:center;color:#829087!important;padding:2rem!important}
    .fin-filter{display:flex;gap:.6rem;align-items:end;flex-wrap:wrap;margin-bottom:1rem}.fin-filter label{font-size:.72rem;font-weight:700;color:#506259}.fin-alert{padding:.72rem .9rem;border-radius:8px;margin:.7rem 0 1rem;font-size:.83rem}.fin-alert.success{background:#e8f6ec;color:#17633b}.fin-alert.error{background:#fff1eb;color:#9a3e18}
    .accounts-filter{display:grid;grid-template-columns:minmax(220px,2fr) repeat(4,minmax(130px,1fr)) auto;gap:.65rem;align-items:end;padding:.85rem;background:#f7faf8;border:1px solid var(--line);border-radius:10px;margin-bottom:1rem}.accounts-filter label{display:grid;gap:.3rem;font-size:.7rem;font-weight:700;color:#506259}.accounts-filter .fin-input,.accounts-filter .fin-select{width:100%;min-height:40px}.accounts-filter-actions{display:flex;gap:.4rem}.accounts-filter-actions .fin-btn{min-height:40px}.accounts-live-count{font-weight:700;color:#4b6255}@media(max-width:900px){.accounts-filter{grid-template-columns:repeat(2,minmax(0,1fr))}.accounts-filter label:first-child{grid-column:1/-1}}@media(max-width:520px){.accounts-filter{grid-template-columns:1fr}.accounts-filter label:first-child{grid-column:auto}.accounts-filter-actions .fin-btn{flex:1}}
    @media(max-width:600px){.fin-nav{width:100%}.fin-btn{flex:1}}
    .accounts-table th:nth-child(2),.accounts-table td:nth-child(2){display:none}.account-admission{display:block;margin-top:.15rem;color:#718078;font-size:.68rem;font-weight:600}
    @media(max-width:600px){
        .finance-accounts-content{padding:8px!important}.finance-page{padding:0!important}.fin-head{gap:.55rem;margin-bottom:.7rem}.fin-head h1{font-size:1.2rem}.fin-head p{font-size:.74rem}
        .fin-nav{gap:.35rem}.fin-nav .fin-btn{min-height:36px;padding:.4rem .5rem;font-size:.69rem}
        .accounts-filter{grid-template-columns:repeat(2,minmax(0,1fr));gap:.45rem;padding:.6rem;margin-bottom:.7rem}.accounts-filter label:first-child{grid-column:1/-1}
        .accounts-filter label{font-size:.65rem}.accounts-filter .fin-input,.accounts-filter .fin-select{min-height:38px;padding:.4rem;font-size:16px}.accounts-filter-actions{grid-column:1/-1}.accounts-filter-actions .fin-btn{min-height:38px}
        .fin-card{border-radius:9px}.fin-card-head{padding:.65rem .75rem}.fin-card-head h2{font-size:.85rem}.fin-card-head p{font-size:.68rem;margin-top:.15rem}
        .fin-table-wrap{overflow:visible}.accounts-table{display:block;width:100%;min-width:0}.accounts-table thead{display:none}.accounts-table tbody{display:grid;gap:.5rem;padding:.5rem}
        .accounts-table tbody tr{display:grid;grid-template-columns:minmax(0,1fr) 70px 78px 54px;grid-template-areas:"student paid balance actions";gap:.3rem;padding:.45rem .3rem;border-bottom:1px solid #e6eee8;background:#fff;align-items:center}
        .accounts-table tbody tr td{display:block;min-width:0;padding:.1rem!important;border:0;font-size:.72rem!important;overflow-wrap:anywhere}
        .accounts-table tbody tr td:first-child{grid-area:student}.accounts-table tbody tr td:nth-child(2),.accounts-table tbody tr td:nth-child(3),.accounts-table tbody tr td:nth-child(4),.accounts-table tbody tr td:nth-child(8){display:none}
        .accounts-table tbody tr td:nth-child(5){grid-area:paid;white-space:nowrap;font-size:.64rem!important}.accounts-table tbody tr td:nth-child(6){grid-area:balance;font-size:.64rem!important;font-weight:750;color:#19392c;white-space:nowrap}
        .accounts-table tbody tr td:nth-child(7){grid-area:actions;display:flex;justify-content:center;gap:.2rem}
        .accounts-table tbody tr td:nth-child(5)::before,.accounts-table tbody tr td:nth-child(6)::before{display:block;margin-bottom:.08rem;font-size:.54rem;font-weight:700;color:#7a8980;text-transform:uppercase;letter-spacing:.02em}
        .accounts-table tbody tr td:nth-child(5)::before{content:'Paid'}.accounts-table tbody tr td:nth-child(6)::before{content:'Balance'}
        .accounts-table tbody tr td:nth-child(7) .fin-link{font-size:.65rem}.accounts-table tbody tr td:nth-child(7) .fin-link:first-child{font-weight:800}
        .accounts-table tbody tr.accounts-empty{display:block}.accounts-table tbody tr.accounts-empty td{display:block;text-align:center;padding:.75rem!important}
    }
</style>
<div class="page-wrap"><div class="page-content finance-accounts-content">
<main class="finance-page">
    <header class="fin-head"><div><h1>Student fee accounts</h1><p>Balances, payment records, and printable account statements.</p></div><nav class="fin-nav" aria-label="Finance navigation"><a class="fin-btn" href="/finance">Overview</a><a class="fin-btn" href="/finance/invoices">← Back to invoices</a><?php if ($canViewPaymentHistory): ?><a class="fin-btn" href="/finance/payments">Payment history</a><?php endif; ?><?php if ($canManage): ?><a class="fin-btn" href="/finance/reports">Reports</a><?php endif; ?></nav></header>
    <?php if ($flash): ?><div class="fin-alert <?= $escape($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= $escape($flash['message']) ?></div><?php endif; ?>
    <form class="accounts-filter" method="GET" action="/finance/accounts" id="accountsFilter">
        <label>Find student<input class="fin-input" id="accountLiveSearch" type="search" name="search" value="<?= $escape($search) ?>" placeholder="Name or admission number" autocomplete="off"></label>
        <label>Class / grade<select class="fin-select" id="accountGradeFilter" name="grade_id"><option value="">All grades</option><?php foreach ($grades as $grade): ?><option value="<?= (int)$grade['id'] ?>" <?= $gradeId === (int)$grade['id'] ? 'selected' : '' ?>><?= $escape($grade['name']) ?></option><?php endforeach; ?></select></label>
        <label>Stream<select class="fin-select" id="accountStreamFilter" name="stream_id"><option value="">All streams</option><?php foreach ($streams as $stream): ?><option value="<?= (int)$stream['id'] ?>" data-grade="<?= (int)$stream['grade_id'] ?>" <?= $streamId === (int)$stream['id'] ? 'selected' : '' ?>><?= $escape($stream['name']) ?></option><?php endforeach; ?></select></label>
        <label>Fee category<select class="fin-select" id="accountCategoryFilter" name="category_id"><option value="">All categories</option><?php foreach ($filterCategories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= $categoryId === (int)$category['id'] ? 'selected' : '' ?>><?= $escape($category['name']) ?></option><?php endforeach; ?></select></label>
        <label>Balance<select class="fin-select" id="accountBalanceFilter" name="balance"><option value="" <?= $balanceFilter === '' ? 'selected' : '' ?>>All accounts</option><option value="balance" <?= $balanceFilter === 'balance' ? 'selected' : '' ?>>Outstanding balance</option><option value="clear" <?= $balanceFilter === 'clear' ? 'selected' : '' ?>>Paid / clear</option></select></label>
        <div class="accounts-filter-actions"><button class="fin-btn primary" type="submit">Filter</button><a class="fin-btn" href="/finance/accounts">Clear</a></div>
    </form>
    <section class="fin-card"><div class="fin-card-head"><h2>Accounts</h2><p><span class="accounts-live-count" id="accountsLiveCount"><?= count($students) ?></span> student account(s) shown</p></div>
        <div class="fin-table-wrap"><table class="fin-table accounts-table"><thead><tr><th>Student</th><th>Admission</th><th>Class / stream</th><th>Fee category</th><th>Paid (KES)</th><th>Balance (KES)</th><th>Account</th><?php if ($canManage): ?><th>Assign category</th><?php endif; ?></tr></thead><tbody>
        <?php if (!$students): ?><tr class="accounts-empty"><td class="fin-empty" colspan="<?= $canManage ? 8 : 7 ?>">No student accounts found.</td></tr><?php else: foreach ($students as $student): ?>
            <tr><td class="fin-strong"><?= $escape($student['first_name'] . ' ' . $student['last_name']) ?><span class="account-admission"><?= $escape($student['admission_number']) ?></span></td><td><?= $escape($student['admission_number']) ?></td><td><?= $escape(trim(($student['grade_name'] ?? '') . ' ' . ($student['stream_name'] ?? '')) ?: 'â€”') ?></td><td><?= $escape($student['category_name'] ?? 'General') ?></td><td><?= number_format((float)$student['paid_amount'], 2) ?></td><td class="<?= (float)$student['outstanding'] > 0 ? 'balance-due' : '' ?>"><?= number_format((float)$student['outstanding'], 2) ?></td>
                <td><a class="fin-link" href="/finance/accounts/<?= (int)$student['id'] ?>">View</a> | <a class="fin-link" href="/finance/accounts/<?= (int)$student['id'] ?>/statement.pdf">PDF</a></td>
                <?php if ($canManage): ?><td><form method="POST" action="/finance/categories/assign" style="display:flex;gap:.35rem"><input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>"><input type="hidden" name="student_id" value="<?= (int)$student['id'] ?>"><select class="fin-select" name="category_id" required><?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= $category['name'] === ($student['category_name'] ?? 'General') ? 'selected' : '' ?>><?= $escape($category['name']) ?></option><?php endforeach; ?></select><button class="fin-btn primary" type="submit">Save</button></form></td><?php endif; ?>
            </tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>
</main>
</div></div>
<script>
(() => {
    const form=document.getElementById('accountsFilter');
    const search=document.getElementById('accountLiveSearch');
    const grade=document.getElementById('accountGradeFilter');
    const stream=document.getElementById('accountStreamFilter');
    const category=document.getElementById('accountCategoryFilter');
    const balance=document.getElementById('accountBalanceFilter');
    const rows=[...document.querySelectorAll('.fin-table tbody tr:not(.accounts-empty)')];
    const count=document.getElementById('accountsLiveCount');
    const empty=document.querySelector('.accounts-empty');
    function liveSearch(){
        const query=search.value.trim().toLocaleLowerCase();let shown=0;
        rows.forEach(row=>{const visible=!query||row.innerText.toLocaleLowerCase().includes(query);row.hidden=!visible;if(visible)shown++});
        count.textContent=shown;if(empty)empty.hidden=shown>0;
    }
    function updateStreams(){
        [...stream.options].forEach(option=>{if(option.value)option.hidden=!!grade.value&&option.dataset.grade!==grade.value});
        if(stream.selectedOptions[0]?.hidden)stream.value='';
    }
    search.addEventListener('input',liveSearch);
    grade.addEventListener('change',updateStreams);
    [grade,stream,category,balance].forEach(control=>control.addEventListener('change',()=>form.requestSubmit()));
    updateStreams();liveSearch();
})();
</script>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
