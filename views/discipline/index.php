<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
?>
<style>
    .discipline-page{width:100%;max-width:none}
    .discipline-filter input,.discipline-filter select{box-sizing:border-box;min-height:42px}
    .discipline-table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch}
    .discipline-table{width:100%;border-collapse:collapse;min-width:600px}
    .discipline-admission{display:none}
    .discipline-live-toolbar{display:flex;align-items:center;justify-content:space-between;gap:.6rem;flex-wrap:wrap;padding:.65rem .85rem;border-bottom:1px solid #e8eee9;background:#fff}
    .discipline-live-toolbar input{width:100%;max-width:420px;min-height:42px;padding:.5rem .7rem;border:1px solid #d5e1d9;border-radius:7px;font:inherit;font-size:.82rem}
    .discipline-print-report{display:none}
    .discipline-print-view>.discipline-print-report{display:block!important;position:static!important;width:100%;padding:0!important;color:#111;background:#fff}
    .discipline-print-view>:not(.discipline-print-report){display:none!important}
    .discipline-summary-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:.7rem;margin:0 0 1.1rem}
    .discipline-summary-card{min-width:0;padding:.85rem .9rem;background:#fff;border:1px solid #e1ebe4;border-radius:10px;box-shadow:0 2px 7px rgba(28,66,43,.035)}
    .discipline-summary-card span{display:block;color:#718078;font-size:.69rem;font-weight:700}
    .discipline-summary-card strong{display:block;margin-top:.35rem;color:#1d4930;font-size:1.4rem;line-height:1.1}
    .discipline-summary-card.reported{border-top:3px solid #d9534f}.discipline-summary-card.reported strong{color:#a33b32}
    .discipline-summary-card.review{border-top:3px solid #e3a52d}.discipline-summary-card.review strong{color:#91600d}
    .discipline-summary-card.resolved{border-top:3px solid #38a36a}.discipline-summary-card.resolved strong{color:#17683d}
    .discipline-summary-card.closed{border-top:3px solid #87938b}
    .severity-badge{display:inline-flex;align-items:center;gap:.42rem;padding:.28rem .58rem;border-radius:999px;font-size:.72rem;font-weight:750;white-space:nowrap}
    .severity-badge::before{content:"";width:9px;height:9px;border-radius:50%;background:currentColor;animation:severity-twinkle 1.25s ease-in-out infinite}
    .severity-low{color:#9a6700;background:#fff7cc}.severity-medium{color:#187044;background:#e4f6e9}.severity-high{color:#b42318;background:#ffebe8}.severity-none{color:#68756d;background:#edf1ee}
    @keyframes severity-twinkle{0%,100%{opacity:1;box-shadow:0 0 0 0 currentColor}50%{opacity:.38;box-shadow:0 0 0 4px transparent}}
    @media(prefers-reduced-motion:reduce){.severity-badge::before{animation:none}}
    @media print{body *{visibility:hidden!important}.discipline-print-report,.discipline-print-report *{visibility:visible!important}.discipline-print-report{display:block!important;position:absolute;left:0;top:0;width:100%;padding:1rem;color:#111;background:#fff}.discipline-print-report table{width:100%;border-collapse:collapse;margin-top:1rem}.discipline-print-report th,.discipline-print-report td{border:1px solid #777;padding:.4rem;text-align:left;vertical-align:top}.discipline-print-report h1{margin:0 0 .35rem;font-size:20pt}.discipline-print-report p{margin:.2rem 0}.discipline-print-report *{white-space:normal!important}.discipline-actions,.discipline-live-toolbar,.discipline-filter,.discipline-head{display:none!important}@page{size:A4 landscape;margin:12mm}}
    @media(max-width:900px){.discipline-summary-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
    @media(max-width:650px){
        .page-wrap:has(.discipline-page) .page-content{padding:.75rem!important}
        .discipline-summary-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:.55rem;margin-bottom:.85rem}.discipline-summary-card{padding:.7rem}.discipline-summary-card strong{font-size:1.2rem}
        .discipline-head{align-items:flex-start!important}
        .discipline-head>div,.discipline-head>a{width:100%}
        .discipline-head>a{justify-content:center;min-height:44px}
        .discipline-filter{padding:.75rem!important;gap:.65rem!important}
        .discipline-filter>div{flex:1 1 100%!important;min-width:0!important}
        .discipline-filter button,.discipline-filter a{min-height:42px;flex:1;display:inline-flex;align-items:center;justify-content:center}
        .discipline-filter>div:last-child{width:100%}
        .discipline-table-wrap{overflow:visible}
        .discipline-table{display:block;min-width:0;width:100%}
        .discipline-table thead{display:none}
        .discipline-table tbody{display:grid;gap:.65rem;padding:.65rem}
        .discipline-table tbody tr{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr));gap:.55rem .75rem;border:1px solid #dce9e0;border-radius:10px;padding:.8rem;background:#fff}
        .discipline-table tbody tr:hover{background:#fff!important}
        .discipline-table tbody tr.discipline-empty-row{display:block!important}
        .discipline-table tbody tr.discipline-empty-row td::before{content:none}
        .discipline-table tbody tr td{display:block;border:0;padding:.1rem!important;min-width:0;font-size:.82rem!important;white-space:normal!important;max-width:none!important;overflow:visible!important}
        .discipline-table tbody tr td:first-child{grid-column:1/-1;padding-bottom:.5rem!important;border-bottom:1px solid #edf2ee}
        .discipline-table tbody tr td::before{content:attr(data-label);display:block;margin-bottom:.2rem;font-size:.62rem;font-weight:700;color:#77867d;text-transform:uppercase;letter-spacing:.04em}
        .discipline-table tbody tr td:first-child::before{content:'Student'}
        .discipline-admission{display:block;margin-top:.15rem;font-size:.69rem;color:#748178;font-weight:500}
        .discipline-table tbody tr td:last-child{align-self:center}
        .discipline-table tbody tr td:nth-child(8){grid-column:1/-1;border-top:1px solid #edf2ee;padding-top:.5rem!important}
        .discipline-case-actions{display:flex;gap:.7rem;flex-wrap:wrap}
        .discipline-case-actions a,.discipline-case-actions button{padding:.42rem .55rem!important;border:1px solid #dce8e0!important;border-radius:6px;background:#fff;font-size:.73rem!important;text-decoration:none}
        .discipline-empty{grid-column:1/-1}
    }
</style>
<div class="page-wrap"><div class="page-content discipline-page<?= $printMode ? ' discipline-print-view' : '' ?>" style="width:100%;">

<?php if (isset($_SESSION['success_message'])): ?>
<div style="background:#d1fae5;border:1px solid #6ee7b7;color:#065f46;padding:.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.875rem;">
    ✓ <?= htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
</div>
<?php endif; ?>
<?php if (isset($_SESSION['error'])): ?><div role="alert" style="background:#fff1f0;border:1px solid #ffd5d1;color:#a23326;padding:.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.875rem;"><?= htmlspecialchars((string)$_SESSION['error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error']); ?></div><?php endif; ?>

<section class="discipline-summary-grid" aria-label="Discipline case summary">
    <article class="discipline-summary-card"><span>Total cases</span><strong><?= number_format((int)$summary['total_cases']) ?></strong></article>
    <article class="discipline-summary-card"><span>Students involved</span><strong><?= number_format((int)$summary['students']) ?></strong></article>
    <article class="discipline-summary-card reported"><span>Reported</span><strong><?= number_format((int)$summary['reported']) ?></strong></article>
    <article class="discipline-summary-card review"><span>Under review</span><strong><?= number_format((int)$summary['under_review']) ?></strong></article>
    <article class="discipline-summary-card resolved"><span>Resolved</span><strong><?= number_format((int)$summary['resolved']) ?></strong></article>
    <article class="discipline-summary-card closed"><span>Closed</span><strong><?= number_format((int)$summary['closed']) ?></strong></article>
</section>

<div class="discipline-head" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;flex-wrap:wrap;gap:.75rem;">
    <div>
        <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;">Discipline</h1>
        <p style="font-size:.8rem;color:#666;">Student discipline case management</p>
    </div>
    <?php if (!empty($canManage)): ?><a href="/discipline/create" style="background:#087A48;color:#fff;padding:.55rem 1.1rem;border-radius:7px;text-decoration:none;font-weight:600;font-size:.875rem;display:flex;align-items:center;gap:.4rem;">
        <svg style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        New Case
    </a><?php endif; ?>
    <a href="/discipline?print=1&amp;search=<?= urlencode($search) ?>&amp;status=<?= urlencode($status) ?>" target="_blank" rel="noopener" style="background:#fff;color:#087A48;border:1px solid #087A48;padding:.55rem 1rem;border-radius:7px;text-decoration:none;font-weight:600;font-size:.85rem;">Print report</a>
</div>

<!-- Filters -->
<form method="GET" class="discipline-filter" style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:1rem;margin-bottom:1.25rem;display:flex;gap:.75rem;align-items:flex-end;flex-wrap:wrap;">
    <div style="flex:1;min-width:180px;">
        <label style="font-size:.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Search</label>
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Student name or ID..." style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.85rem;">
    </div>
    <div style="min-width:140px;">
        <label style="font-size:.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Status</label>
        <select name="status" style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.85rem;">
            <option value="">All</option>
            <?php foreach (['Reported','Under Review','Resolved','Closed'] as $s): ?>
            <option value="<?= $s ?>" <?= $status===$s?'selected':'' ?>><?= $s ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div style="display:flex;gap:.5rem;">
        <button type="submit" style="background:#087A48;color:#fff;padding:.5rem 1rem;border:none;border-radius:6px;font-weight:600;cursor:pointer;font-size:.85rem;">Filter</button>
        <a href="/discipline" style="background:#f3f4f6;color:#444;padding:.5rem 1rem;border-radius:6px;font-size:.85rem;text-decoration:none;">Clear</a>
    </div>
</form>

<!-- Table -->
<div style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;overflow:hidden;">
    <div class="discipline-live-toolbar"><input id="discipline-live-search" type="search" placeholder="Live search loaded cases by student, admission, incident, or class" aria-label="Search cases on this page"><span id="discipline-live-count" style="font-size:.75rem;color:#718078"><?= count($cases) ?> cases on this page</span></div>
    <div class="discipline-table-wrap">
    <table class="discipline-table">
        <thead>
            <tr style="background:#f0faf5;border-bottom:2px solid #d1e8dc;">
                <?php foreach (['Student','Class','Incident Type','Severity','Date','Action Taken','Status','Actions'] as $h): ?>
                <th style="padding:.65rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#087A48;text-transform:uppercase;"><?= $h ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($cases)): ?>
            <tr class="discipline-empty-row"><td colspan="8" style="padding:3rem;text-align:center;color:#888;">No discipline cases found.</td></tr>
        <?php else: foreach ($cases as $c): $severityClass=match(strtolower((string)($c['severity']??''))){'low'=>'low','moderate','medium'=>'medium','high','critical'=>'high',default=>'none'}; ?>
            <tr class="discipline-case-row" style="border-bottom:1px solid #f0f0f0;" onmouseover="this.style.background='#f9fffe'" onmouseout="this.style.background=''">
                <td data-label="Student" style="padding:.65rem 1rem;font-size:.85rem;font-weight:600;"><a href="/discipline/students/<?= (int)$c['student_id'] ?>" style="color:#087A48;text-decoration:none;font-weight:700"><?= htmlspecialchars($c['first_name'].' '.$c['last_name']) ?></a><span class="discipline-admission"><?= htmlspecialchars($c['admission_number'] ?? '') ?></span></td>
                <td data-label="Class" style="padding:.65rem 1rem;font-size:.82rem;color:#555;"><?= htmlspecialchars($c['class_name'] ?? '—') ?></td>
                <td data-label="Incident type" style="padding:.65rem 1rem;font-size:.82rem;"><?= htmlspecialchars($c['case_type'] ?? '—') ?></td>
                <td data-label="Severity" style="padding:.65rem 1rem;"><span class="severity-badge severity-<?= $severityClass ?>"><?= htmlspecialchars($c['severity'] ?: 'Not set') ?></span></td>
                <td data-label="Date" style="padding:.65rem 1rem;font-size:.82rem;color:#666;"><?= $c['case_date'] ? date('d M Y', strtotime($c['case_date'])) : '—' ?></td>
                <td data-label="Action taken" style="padding:.65rem 1rem;font-size:.82rem;color:#555;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($c['action_taken'] ?? '—') ?></td>
                <td data-label="Status" style="padding:.65rem 1rem;">
                    <?php $sc=['Reported'=>['#fee2e2','#991b1b'],'Under Review'=>['#fef3c7','#92400e'],'Resolved'=>['#d1fae5','#065f46'],'Closed'=>['#f3f4f6','#374151']];
                    [$bg,$fg]=$sc[$c['status']]??['#f3f4f6','#374151']; ?>
                    <span style="background:<?= $bg ?>;color:<?= $fg ?>;padding:3px 10px;border-radius:20px;font-size:.75rem;font-weight:600;"><?= htmlspecialchars($c['status']) ?></span>
                </td>
                <td data-label="Actions" style="padding:.65rem 1rem;"><div class="discipline-case-actions"><a href="/discipline/<?= (int)$c['id'] ?>" style="color:#087A48;font-weight:700">View</a><?php if (!empty($canManage)): ?><a href="/discipline/<?= (int)$c['id'] ?>/edit" style="color:#177b61;font-weight:700">Edit</a><?php endif; ?></div></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
    </div>
</div>

<?php if ($totalPages > 1): ?>
<div style="display:flex;justify-content:center;align-items:center;gap:.5rem;margin-top:1.25rem;">
    <?php if ($page > 1): ?><a href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>" style="background:#087A48;color:#fff;padding:.4rem .9rem;border-radius:6px;text-decoration:none;font-size:.85rem;">← Prev</a><?php endif; ?>
    <span style="font-size:.85rem;color:#666;">Page <?= $page ?> of <?= $totalPages ?> (<?= $total ?> cases)</span>
    <?php if ($page < $totalPages): ?><a href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>" style="background:#087A48;color:#fff;padding:.4rem .9rem;border-radius:6px;text-decoration:none;font-size:.85rem;">Next →</a><?php endif; ?>
</div>
<?php endif; ?>

<section class="discipline-print-report" style="<?= $printMode ? 'display:block' : '' ?>"><?php require BASE_PATH . '/views/shared/print-letterhead.php'; ?><div class="discipline-actions" style="display:flex;justify-content:flex-end"><button type="button" onclick="window.print()" style="padding:.5rem .85rem;border:0;border-radius:7px;background:#087A48;color:#fff;font-weight:700;cursor:pointer">Print this report</button></div><h1>Student Discipline Report</h1><p><strong>Printed:</strong> <?= htmlspecialchars(date('d M Y')) ?><?php if ($search !== ''): ?> · <strong>Student search:</strong> <?= htmlspecialchars($search) ?><?php endif; ?><?php if ($status !== ''): ?> · <strong>Status:</strong> <?= htmlspecialchars($status) ?><?php endif; ?></p><p><strong>Cases in report:</strong> <?= count($printCases) ?></p>
    <table><thead><tr><th>Student</th><th>Admission No.</th><th>Class</th><th>Incident</th><th>Severity</th><th>Date</th><th>Description</th><th>Action taken</th><th>Status</th></tr></thead><tbody>
    <?php if (!$printCases): ?><tr><td colspan="9">No matching cases.</td></tr><?php else: foreach ($printCases as $reportCase): ?><tr><td><?= htmlspecialchars($reportCase['first_name'].' '.$reportCase['last_name']) ?></td><td><?= htmlspecialchars($reportCase['admission_number']) ?></td><td><?= htmlspecialchars($reportCase['class_name'] ?? '—') ?></td><td><?= htmlspecialchars($reportCase['case_type']) ?></td><td><?= htmlspecialchars($reportCase['severity'] ?: 'Not set') ?></td><td><?= htmlspecialchars($reportCase['case_date']) ?></td><td><?= htmlspecialchars($reportCase['description']) ?></td><td><?= htmlspecialchars($reportCase['action_taken'] ?? '') ?></td><td><?= htmlspecialchars($reportCase['status']) ?></td></tr><?php endforeach; endif; ?>
    </tbody></table>
</section>
<script>
(()=>{const input=document.getElementById('discipline-live-search'),rows=[...document.querySelectorAll('.discipline-case-row')],count=document.getElementById('discipline-live-count');if(!input||!count)return;input.addEventListener('input',()=>{const q=input.value.trim().toLocaleLowerCase();let shown=0;rows.forEach(row=>{const match=row.textContent.toLocaleLowerCase().includes(q);row.hidden=!match;if(match)shown++});count.textContent=q?`${shown} of ${rows.length} cases on this page`:`${rows.length} cases on this page`})})();
</script>

</div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
