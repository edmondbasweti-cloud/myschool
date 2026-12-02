<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>
<style>
    .credits-page{--green:#087a48;--ink:#19392c;--muted:#718078;--line:#e4ece7;max-width:1320px;margin:auto;color:var(--ink)}.credits-page *{box-sizing:border-box}
    .credits-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;margin-bottom:1rem;flex-wrap:wrap}.credits-head h1{font-size:1.55rem;margin:0;color:#17382a}.credits-head p{margin:.35rem 0 0;color:var(--muted);font-size:.84rem}
    .credits-nav{display:flex;gap:.45rem;flex-wrap:wrap}.credits-btn{display:inline-flex;align-items:center;justify-content:center;border:1px solid var(--line);border-radius:8px;padding:.56rem .8rem;background:#fff;color:#355448;text-decoration:none;font-size:.79rem;font-weight:700;cursor:pointer}.credits-btn.primary{background:var(--green);border-color:var(--green);color:#fff}
    .credits-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.75rem;margin-bottom:1rem}.credits-kpi,.credits-card{background:#fff;border:1px solid var(--line);border-radius:11px;overflow:hidden}.credits-kpi{padding:.85rem 1rem}.credits-kpi span{display:block;color:var(--muted);font-size:.72rem;margin-bottom:.3rem}.credits-kpi strong{font-size:1rem;color:#193b2c}
    .credits-filter{display:flex;gap:.5rem;align-items:end;flex-wrap:wrap;margin-bottom:1rem;padding:.85rem;background:#f7faf8;border:1px solid var(--line);border-radius:10px}.credits-filter label{display:grid;gap:.3rem;flex:1;min-width:220px;font-size:.72rem;font-weight:700;color:#506259}.credits-input{width:100%;min-height:40px;padding:.52rem .6rem;border:1px solid #dce6df;border-radius:7px;background:#fff;font-size:.82rem}.credits-filter-actions{display:flex;gap:.4rem}
    .credits-card-head{padding:.9rem 1rem;border-bottom:1px solid var(--line)}.credits-card-head h2{font-size:.94rem;margin:0;color:#1e3b2e}.credits-card-head p{font-size:.76rem;color:var(--muted);margin:.25rem 0 0}.credits-table-wrap{overflow:auto}
    .credits-table{width:100%;border-collapse:collapse;min-width:760px}.credits-table th{padding:.68rem .8rem;background:#f7faf8;text-align:left;font-size:.66rem;text-transform:uppercase;letter-spacing:.04em;color:#6d7e74;white-space:nowrap}.credits-table td{padding:.68rem .8rem;border-top:1px solid #edf2ee;font-size:.79rem;color:#43544a;vertical-align:middle}.credits-table [hidden]{display:none!important}
    .credits-link{color:var(--green);font-weight:700;text-decoration:none}.credits-strong{font-weight:750;color:#203d30!important}.credits-kpi .credits-available,.credits-table td.credits-available{color:#16803c!important;font-weight:800}.credits-muted{display:block;margin-top:.15rem;color:var(--muted);font-size:.69rem}.credits-empty{text-align:center;color:#829087!important;padding:2rem!important}
    @media(max-width:600px){.credits-page{padding:0!important}.credits-head{gap:.55rem;margin-bottom:.7rem}.credits-head h1{font-size:1.2rem}.credits-head p{font-size:.74rem}.credits-nav{width:100%}.credits-btn{flex:1;min-height:36px;padding:.4rem .5rem;font-size:.69rem}.credits-grid{gap:.5rem;margin-bottom:.7rem}.credits-kpi{padding:.65rem .7rem}.credits-kpi span{font-size:.66rem}.credits-kpi strong{font-size:.86rem}.credits-filter{gap:.45rem;padding:.6rem;margin-bottom:.7rem}.credits-filter label{font-size:.65rem}.credits-input{min-height:38px;padding:.4rem;font-size:16px}.credits-filter-actions{width:100%}.credits-filter-actions .credits-btn{flex:1}.credits-card{border-radius:9px}.credits-card-head{padding:.65rem .75rem}.credits-card-head h2{font-size:.85rem}.credits-card-head p{font-size:.68rem}.credits-table-wrap{overflow:visible}.credits-table{display:block;width:100%;min-width:0}.credits-table thead{display:none}.credits-table tbody{display:grid;gap:.5rem;padding:.5rem}.credits-table tbody tr{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:.3rem;padding:.45rem .3rem;border-bottom:1px solid #e6eee8;background:#fff;align-items:center}.credits-table tbody tr td{display:block;min-width:0;padding:.1rem!important;border:0;font-size:.72rem!important;overflow-wrap:anywhere}.credits-table tbody tr td:first-child{grid-column:1/-1}.credits-table tbody tr td:nth-child(2),.credits-table tbody tr td:nth-child(3),.credits-table tbody tr td:nth-child(4),.credits-table tbody tr td:nth-child(5),.credits-table tbody tr td:nth-child(7){display:none}.credits-table tbody tr td:nth-child(6){font-weight:750;color:#19392c}.credits-table tbody tr td:nth-child(6)::before{content:'Available ';font-size:.58rem;font-weight:700;color:#7a8980;text-transform:uppercase}.credits-table tbody tr td:last-child{text-align:right}.credits-table tbody tr.credits-empty{display:block}.credits-table tbody tr.credits-empty td{display:block;text-align:center;padding:.75rem!important}}
</style>
<div class="page-wrap"><div class="page-content" style="width:100%;">
<main class="credits-page">
    <header class="credits-head">
        <div><h1>Students with Credits</h1><p>Students with unused credit from approved upfront or excess payments, available for future fees.</p></div>
        <nav class="credits-nav" aria-label="Finance navigation"><a class="credits-btn" href="/finance">Finance overview</a><a class="credits-btn" href="/finance/accounts">Student accounts</a></nav>
    </header>
    <section class="credits-grid" aria-label="Available credit summary">
        <article class="credits-kpi"><span>Students with available credit</span><strong><?= number_format((int)$summary['student_count']) ?></strong></article>
        <article class="credits-kpi"><span>Total available credit</span><strong class="credits-available">KES <?= number_format((float)$summary['available_total'], 2) ?></strong></article>
    </section>
    <form class="credits-filter" method="GET" action="/finance/credits">
        <label>Find student<input class="credits-input" id="creditsLiveSearch" type="search" name="search" value="<?= $escape($search) ?>" placeholder="Name or admission number" autocomplete="off"></label>
        <div class="credits-filter-actions"><button class="credits-btn primary" type="submit">Search</button><a class="credits-btn" href="/finance/credits">Clear</a></div>
    </form>
    <section class="credits-card">
        <div class="credits-card-head"><h2>Credit balances</h2><p><span id="creditsLiveCount" aria-live="polite"><?= number_format(count($students)) ?></span> student(s) shown. Only remaining, non-reversed credit is included.</p></div>
        <div class="credits-table-wrap"><table class="credits-table"><thead><tr><th>Student</th><th>Admission number</th><th>Class / stream</th><th>Credit entries</th><th>Partially applied</th><th>Available credit (KES)</th><th>Latest credit</th><th>Account</th></tr></thead><tbody>
        <?php foreach ($students as $student): ?>
            <?php $fullName = trim(implode(' ', array_filter([$student['first_name'] ?? '', $student['middle_name'] ?? '', $student['last_name'] ?? '']))); ?>
            <tr>
                <td class="credits-strong"><?= $escape($fullName) ?></td>
                <td><?= $escape($student['admission_number'] ?? '') ?></td>
                <td><?= $escape(trim(($student['grade_name'] ?? '') . ' ' . ($student['stream_name'] ?? '')) ?: '—') ?></td>
                <td><?= number_format((int)$student['credit_entries']) ?></td>
                <td><?= number_format((float)$student['applied_credit'], 2) ?></td>
                <td class="credits-available"><?= number_format((float)$student['available_credit'], 2) ?></td>
                <td><?= $escape(substr((string)$student['latest_credit'], 0, 10)) ?></td>
                <td><a class="credits-link" href="/finance/accounts/<?= (int)$student['id'] ?>">View account</a></td>
            </tr>
        <?php endforeach; ?>
        <tr class="credits-empty" <?= $students ? 'hidden' : '' ?>><td colspan="8" class="credits-empty">No students with available credit found.</td></tr>
        </tbody></table></div>
    </section>
</main>
</div></div>
<script>
(() => {
    const search = document.getElementById('creditsLiveSearch');
    const rows = [...document.querySelectorAll('.credits-table tbody tr:not(.credits-empty)')];
    const count = document.getElementById('creditsLiveCount');
    const empty = document.querySelector('.credits-empty');
    function filterCredits() {
        const query = search.value.trim().toLocaleLowerCase();
        let shown = 0;
        rows.forEach(row => {
            const visible = !query || row.innerText.toLocaleLowerCase().includes(query);
            row.hidden = !visible;
            if (visible) shown++;
        });
        count.textContent = shown.toLocaleString();
        empty.hidden = shown > 0;
    }
    search.addEventListener('input', filterCredits);
    filterCredits();
})();
</script>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
