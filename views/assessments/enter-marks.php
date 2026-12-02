<?php
ob_start();
$user = $user ?? ['first_name' => $_SESSION['first_name'] ?? 'User'];
require BASE_PATH . '/views/layout/sidebar.php';
$submitted = in_array(($submission['status'] ?? ''), ['Submitted','Approved','Locked'], true);
$readOnly = $read_only ?? (!empty($assessment['is_locked']) || ($submission['status'] ?? '') === 'Locked');
$numericCount = count(array_filter($marks, static fn($m) => !empty($m['is_marked']) && empty($m['special_code'])));
$missingCount = count(array_filter($marks, static fn($m) => ($m['special_code'] ?? '') === 'X'));
$irregularityCount = count(array_filter($marks, static fn($m) => ($m['special_code'] ?? '') === 'Y'));
$maxScore = max(1, (float)($assessment['effective_max_score'] ?? $assessment['max_score'] ?? 100));
?>
<style>
    .marks-workspace{width:100%;max-width:none;margin:0;padding:clamp(12px,2vw,24px);color:#1d3528}
    .marks-head{display:flex;justify-content:space-between;gap:1rem;align-items:flex-start;flex-wrap:wrap;margin-bottom:1rem}
    .marks-head h1{font-size:1.5rem;color:#173c2a;margin:.35rem 0}
    .marks-head p{font-size:.83rem;color:#738078;margin:.25rem 0}
    .marks-panel{background:#fff;border:1px solid #e0eae3;border-radius:12px;overflow:hidden;margin-bottom:1rem}
    .marks-panel-head{padding:.9rem 1rem;background:#f7faf8;border-bottom:1px solid #e6eee8;display:flex;justify-content:space-between;gap:.8rem;align-items:center;flex-wrap:wrap}
    .marks-table{width:100%;border-collapse:collapse;min-width:780px}
    .marks-table th{padding:.7rem .85rem;background:#fbfdfb;text-align:left;font-size:.68rem;text-transform:uppercase;letter-spacing:.04em;color:#6d7e74;white-space:nowrap}
    .marks-table td{padding:.52rem .85rem;border-top:1px solid #edf2ee;font-size:.8rem;color:#405348}
    .marks-table tbody tr:hover{background:#fbfdfb}
    .mark-entry,.comment-entry{width:100%;padding:.52rem .6rem;border:1px solid #d7e2da;border-radius:7px;font-size:.82rem}
    .mark-entry,.comment-entry{box-sizing:border-box;display:block}
    .mark-entry{max-width:125px;text-align:center;font-weight:700}
    .comment-entry{min-width:150px}
    .mark-badge{display:inline-block;min-width:42px;padding:.27rem .48rem;border-radius:99px;text-align:center;font-weight:800;font-size:.72rem;background:#edf3ef;color:#5c6d62}
    .marks-summary{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:.65rem;margin-bottom:1rem}
    .marks-stat{background:#fff;border:1px solid #e3ebe5;border-radius:10px;padding:.75rem .9rem}
    .marks-stat span{display:block;color:#748178;font-size:.7rem;margin-bottom:.3rem}.marks-stat strong{font-size:1.15rem;color:#1d4930}
    .marks-actions{display:flex;gap:.55rem;align-items:center;padding:.9rem 1rem;border-top:1px solid #e8eee9;flex-wrap:wrap}
    .admin-marking-picker{display:flex;align-items:end;gap:.6rem;flex-wrap:wrap;background:#f4faf6;border:1px solid #deebe2;border-radius:10px;padding:.8rem;margin:0 0 1rem}
    .admin-marking-picker label{display:grid;gap:.3rem;color:#53665a;font-size:.72rem;font-weight:700}
    .admin-marking-picker select{min-width:190px;padding:.55rem .65rem;border:1px solid #d6e1d9;border-radius:7px;background:#fff;color:#26392e;font-size:.82rem}
    .marks-button{border:0;border-radius:8px;padding:.62rem .9rem;font-size:.8rem;font-weight:700;cursor:pointer}
    .marks-button.secondary{background:#eef3ef;color:#385346}.marks-button.primary{background:#087a48;color:#fff}
    @media(max-width:650px){
        .marks-workspace{padding:12px}
        .marks-head{gap:.65rem;margin-bottom:.7rem}
        .marks-head h1{font-size:1.25rem}
        .marks-head>div:last-child{width:100%;justify-content:space-between!important}
        .marks-panel{border-radius:10px}
        .marks-panel-head{padding:.75rem;align-items:flex-start}
        .marks-panel-head>label{display:flex;align-items:center;justify-content:space-between;gap:.5rem;width:100%}
        .marks-panel-head>label input{width:90px!important;margin:0!important}
        .marks-panel form>div.marks-table-scroll{overflow-x:auto!important;overflow-y:visible!important;width:100%;-webkit-overflow-scrolling:touch}
        .marks-table{min-width:500px;width:100%;display:table;table-layout:fixed}
        .marks-table thead{display:table-header-group}
        .marks-table tbody{display:table-row-group;padding:0}
        .marks-table tbody tr{display:table-row;border:0;padding:0;background:#fff}
        .marks-table tbody tr.empty-roster-row{display:table-row;text-align:center;padding:0}
        .marks-table tbody tr.empty-roster-row td{padding:.75rem!important}
        .marks-table tbody tr:hover{background:#fbfdfb}
        .marks-table th{padding:.55rem .45rem;font-size:.62rem;white-space:normal}
        .marks-table td{display:table-cell;border-top:1px solid #edf2ee;padding:.5rem .45rem;min-width:0;font-size:.74rem}
        .marks-table th:nth-child(2),.marks-table td:nth-child(2){display:none}
        .marks-table td:nth-child(3){font-size:.78rem;font-weight:700;color:#203b2d;min-width:125px}
        .marks-table td:nth-child(3) .student-admission{display:block;margin-top:.18rem;color:#708076;font-size:.67rem;font-weight:500}
        .marks-table th:nth-child(1),.marks-table td:nth-child(1){width:28px}
        .marks-table th:nth-child(3),.marks-table td:nth-child(3){width:125px}
        .marks-table th:nth-child(4),.marks-table td:nth-child(4),.marks-table th:nth-child(6),.marks-table td:nth-child(6){width:58px;min-width:58px;text-align:center!important}
        .marks-table th:nth-child(5),.marks-table td:nth-child(5){width:82px;min-width:82px;text-align:center}
        .marks-table th:nth-child(7),.marks-table td:nth-child(7){width:180px;min-width:180px}
        .mark-badge{box-sizing:border-box;min-width:44px;max-width:100%;display:inline-flex;align-items:center;justify-content:center;white-space:nowrap;padding:.25rem .3rem}
        .mark-entry,.comment-entry{box-sizing:border-box;max-width:100%;min-width:0;width:100%;min-height:40px;font-size:16px;padding:.45rem}
        .mark-entry{width:58px;max-width:100%;margin:0 auto;text-align:center}
        .marks-actions{padding:.75rem;align-items:stretch}
        .marks-actions span{width:100%;margin:0!important;line-height:1.45}
        .marks-actions button,.marks-button{min-height:42px}
        .marks-summary{grid-template-columns:repeat(2,minmax(0,1fr));gap:.5rem}
        .marks-stat{padding:.65rem}
        .admin-marking-picker{display:grid;grid-template-columns:1fr;padding:.7rem}
        .admin-marking-picker label,.admin-marking-picker select,.admin-marking-picker button{width:100%;min-width:0}
    }
    @media print{
        @page{size:landscape;margin:12mm}
        body{background:#fff!important;color:#111!important}
        .sidebar,#sidebarOverlay,.topnav,.menu-toggle,.marks-print-button,.marks-summary,.marks-actions,#markSaveMessage,.marks-head a,.marks-panel-head label{display:none!important}
        .page-wrap,.page-content,.marks-workspace{width:100%!important;max-width:none!important;margin:0!important;padding:0!important}
        .marks-head{margin:0 0 10px!important}.marks-head h1{font-size:18pt!important;color:#111!important}
        .marks-head p{font-size:10pt!important;color:#333!important}
        .admin-marking-picker{display:none!important}
        .marks-panel{border:0!important;border-radius:0!important;overflow:visible!important}
        .marks-panel-head{padding:5px 0!important;background:#fff!important;border-bottom:1px solid #777!important}
        .marks-panel form>div{overflow:visible!important}
        .marks-table{width:100%!important;min-width:0!important;border-collapse:collapse!important}
        .marks-table th,.marks-table td{border:1px solid #777!important;padding:5px!important;color:#111!important;font-size:9pt!important}
        .marks-table th{background:#eee!important;white-space:normal!important}
        .mark-entry,.comment-entry{max-width:none!important;min-width:0!important;width:100%!important;padding:0!important;border:0!important;border-radius:0!important;background:transparent!important;color:#111!important;font-size:9pt!important}
        .mark-badge{background:transparent!important;color:#111!important}
    }
</style>
<div class="page-wrap"><div class="page-content" style="width:100%;max-width:none;padding:0;"><main class="marks-workspace">
    <header class="marks-head">
        <div><a href="/assessments/<?= (int)$assessment['id'] ?>" style="color:#087a48;text-decoration:none;font-size:.8rem">&larr; Assessment details</a>
            <h1>Record subject marks</h1><p><?= htmlspecialchars($assessment['title'], ENT_QUOTES, 'UTF-8') ?> &middot; <?= htmlspecialchars(trim(($class['grade_name'] ?? '').' '.($class['stream_name'] ?? '')), ENT_QUOTES, 'UTF-8') ?> &middot; <?= htmlspecialchars($assessment['subject_name'] ?? '', ENT_QUOTES, 'UTF-8') ?> &middot; Term <?= (int)$assessment['term'] ?>, <?= htmlspecialchars($assessment['academic_year'], ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div style="display:flex;align-items:center;gap:.55rem;flex-wrap:wrap">
            <span style="background:<?= $readOnly?'#fff1f0':'#eef8f1' ?>;color:<?= $readOnly?'#a23326':'#1c7041' ?>;padding:.45rem .7rem;border-radius:99px;font-size:.75rem;font-weight:700"><?= $readOnly ? 'Locked' : (($submission['status'] ?? '') === 'Approved' ? 'Approved | editable' : 'Auto-save on | direct approval') ?></span>
            <button type="button" class="marks-button secondary marks-print-button" onclick="window.print()">Print Marks</button>
        </div>
    </header>
    <?php if (!empty($_SESSION['error'])): ?><div role="alert" style="background:#fff1f0;border:1px solid #ffd5d1;color:#a23326;padding:.7rem .9rem;border-radius:8px;margin-bottom:1rem;font-size:.82rem"><?= htmlspecialchars((string)$_SESSION['error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error']); ?></div><?php endif; ?>
    <div id="markSaveMessage" role="status" aria-live="polite" style="display:none;padding:.75rem .9rem;border-radius:8px;margin-bottom:1rem;font-size:.82rem"></div>
    <?php if (count($marking_sheets ?? []) > 1): ?>
    <form class="admin-marking-picker" method="GET" action="/assessments/<?= (int)$assessment['id'] ?>/marks">
        <label><?= !empty($is_administrator) ? 'Class / stream and subject' : 'Choose subject' ?>
            <select name="sheet_id" required onchange="this.form.requestSubmit()">
                <?php foreach ($marking_sheets as $sheet): ?><option value="<?= (int)$sheet['assessment_id'] ?>" <?= (int)$assessment['id'] === (int)$sheet['assessment_id'] ? 'selected' : '' ?>><?= htmlspecialchars($sheet['grade_name'] . ' / ' . $sheet['stream_name'] . ' - ' . $sheet['subject_name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
            </select>
        </label>
        <button class="marks-button primary" type="submit">Open selected sheet</button>
        <span style="font-size:.72rem;color:#6d7e74"><?= !empty($is_administrator) ? 'Choose the exact class and subject sheet to open.' : 'Choose the subject marks sheet you want to enter.' ?></span>
    </form>
    <?php endif; ?>
    <section class="marks-panel">
        <div class="marks-panel-head">
            <div><strong style="font-size:.86rem;color:#244632">Subject marks sheet</strong><p style="margin:.25rem 0 0;font-size:.73rem;color:#728078">Paste a column from Excel into a marks cell. Special codes: X = Missing, Y = Irregularity.</p></div>
            <label style="font-size:.75rem;color:#42584b;font-weight:700">Maximum marks for this subject
                <input id="maxScore" name="max_score" form="assessmentMarksForm" type="number" min="1" max="10000" step="1" value="<?= (int)($assessment['effective_max_score'] ?? $assessment['max_score'] ?? 100) ?>" <?= $readOnly?'disabled':'' ?> aria-label="Maximum marks for this subject" style="width:120px;margin-left:.4rem;padding:.48rem .55rem;border:1px solid #d6e1d9;border-radius:7px">
            </label>
        </div>
        <form id="assessmentMarksForm">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="assessment_id" value="<?= (int)$assessment['id'] ?>">
            <div class="marks-table-scroll" style="overflow-x:auto"><table class="marks-table" id="marksTable"><thead><tr><th>#</th><th>Admission No.</th><th>Student</th><th>Grade</th><th>Marks / Code</th><th>%</th><th>Comment or irregularity reason</th></tr></thead><tbody>
                <?php foreach ($enrollments as $index => $enrollment): $mark = $marks[$enrollment['student_id']] ?? null; ?>
                <tr>
                    <td><?= $index + 1 ?></td>
                    <td style="font-weight:700;color:#31553e"><?= htmlspecialchars($enrollment['admission_number'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars(trim(($enrollment['first_name'] ?? '').' '.($enrollment['middle_name'] ?? '').' '.($enrollment['last_name'] ?? '')), ENT_QUOTES, 'UTF-8') ?><span class="student-admission"><?= htmlspecialchars($enrollment['admission_number'] ?? '', ENT_QUOTES, 'UTF-8') ?></span></td>
                    <td style="text-align:center"><span class="mark-badge"><?= htmlspecialchars($mark["special_code"] ?? $mark["grade_code"] ?? "-", ENT_QUOTES, "UTF-8") ?></span></td>
                    <td><input class="mark-entry" type="text" name="marks[<?= (int)$enrollment['student_id'] ?>]" data-student-id="<?= (int)$enrollment['student_id'] ?>" value="<?= htmlspecialchars((string)(($mark['special_code'] ?? '') ?: ($mark['score'] ?? '')), ENT_QUOTES, 'UTF-8') ?>" placeholder="Score, X or Y" <?= $readOnly?'disabled':'' ?>></td>
                    <td class="mark-percentage" style="text-align:center;font-weight:700;color:#087a48"><?php if ($mark && empty($mark['special_code']) && $mark['score'] !== null): ?><?= number_format((float)$mark['score'] / $maxScore * 100, 1) ?>%<?php else: ?>—<?php endif; ?></td>
                    <td><input class="comment-entry" type="text" name="comments[<?= (int)$enrollment['student_id'] ?>]" value="<?= htmlspecialchars($mark['teacher_comment'] ?? '', ENT_QUOTES, 'UTF-8') ?>" data-auto-fill="true" placeholder="Auto comment from score; you can edit" <?= $readOnly?'disabled':'' ?>></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$enrollments): ?><tr class="empty-roster-row"><td colspan="7" style="text-align:center;padding:2rem;color:#7b8980">No active students are enrolled in this section.</td></tr><?php endif; ?>
            </tbody></table></div>
            <?php if (!$readOnly && $enrollments): ?><div class="marks-actions"><span style="font-size:.73rem;color:#748178;margin-right:auto">Scores auto-save as approved. You can submit this sheet even when no marks or codes have been entered.</span><button class="marks-button primary" type="submit">Submit Marks</button></div><?php endif; ?>
        </form>
    </section>
    <section class="marks-summary">
        <div class="marks-stat"><span>Numeric marks</span><strong id="numericCount"><?= $numericCount ?></strong></div>
        <div class="marks-stat"><span>Missing (X)</span><strong id="missingCount"><?= $missingCount ?></strong></div>
        <div class="marks-stat"><span>Irregularities (Y)</span><strong id="irregularityCount"><?= $irregularityCount ?></strong></div>
        <div class="marks-stat"><span>Enrolled students</span><strong><?= count($enrollments) ?></strong></div>
    </section>
</main></div></div>
<?php if (!$readOnly && $enrollments): ?>
<script>
const gradingRanges = <?= json_encode($grading_ranges ?? [], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>;
const form = document.getElementById('assessmentMarksForm');
const table = document.getElementById('marksTable');
const maxInput = document.getElementById('maxScore');
let saveTimer = null;
let saveInFlight = false;
let saveAgain = false;
function rangeFor(input) {
    const score = Number(input.value.trim());
    const max = Number(maxInput.value);
    if (!Number.isFinite(score) || max <= 0 || score < 0 || score > max) return null;
    const percentage = score / max * 100;
    return gradingRanges.find(range => percentage >= Number(range.min_score) && percentage <= Number(range.max_score)) || null;
}
function refreshCounts(updateComments = false) {
    let numeric=0, missing=0, irregular=0;
    form.querySelectorAll('.mark-entry').forEach(input => {
        const code=input.value.trim().toUpperCase();
        const row=input.closest('tr');
        const badge=row.querySelector('.mark-badge');
        const percentageCell=row.querySelector('.mark-percentage');
        const comment=row.querySelector('.comment-entry');
        let generatedComment='';
        if(code==='X') { missing++; badge.textContent='X'; generatedComment='Absent from assessment.'; }
        else if(code==='Y') { irregular++; badge.textContent='Y'; }
        else if(code!=='' && Number.isFinite(Number(code))) {
            numeric++;
            const range=rangeFor(input);
            badge.textContent=range ? range.grade_code : '-';
            if(range) generatedComment=(range.description || range.grade_name || `Performance level ${range.grade_code}.`).trim();
        } else badge.textContent='-';
        if(percentageCell) {
            const max=Number(maxInput.value), score=Number(code);
            percentageCell.textContent=code!==''&&code!=='X'&&code!=='Y'&&Number.isFinite(score)&&max>0&&score>=0&&score<=max ? (score/max*100).toFixed(1)+'%' : '—';
        }
        if(updateComments && comment && !comment.dataset.userEdited) comment.value=generatedComment;
    });
    document.getElementById('numericCount').textContent=numeric;
    document.getElementById('missingCount').textContent=missing;
    document.getElementById('irregularityCount').textContent=irregular;
}
function showMessage(message, type='success') {
    const el=document.getElementById('markSaveMessage');
    el.textContent=message;
    el.style.display='block';
    el.style.background=type==='error'?'#fff1f0':'#eaf7ef';
    el.style.color=type==='error'?'#a23326':'#17683d';
    el.style.border='1px solid '+(type==='error'?'#ffd5d1':'#b9e2c7');
}
function queueSave() {
    clearTimeout(saveTimer);
    if(saveInFlight) saveAgain=true;
    saveTimer=setTimeout(saveMarks,350);
}
function findOverLimitMark() {
    const max=Number(maxInput.value);
    return [...form.querySelectorAll('.mark-entry')].find(input => {
        const value=input.value.trim();
        return value!=='' && Number.isFinite(Number(value)) && Number(value)>max;
    }) || null;
}
async function saveMarks() {
    const max=Number(maxInput.value);
    if(!Number.isInteger(max)||max<1) { showMessage('The maximum marks setting is invalid.','error'); return; }
    for(const input of form.querySelectorAll('.mark-entry')) {
        const value=input.value.trim().toUpperCase();
        if(value===''||value==='X'||value==='Y') continue;
        if(!Number.isFinite(Number(value))||Number(value)<0||Number(value)>max) {
            showMessage(`No. ${value} is above the maximum of ${max}.`,'error');
            input.focus();
            return;
        }
    }
    if(saveInFlight) { saveAgain=true; return; }
    saveInFlight=true;
    saveAgain=false;
    showMessage('Saving and approving marks...');
    const data=new FormData(form);
    data.set('max_score',String(max));
    data.set('action','approve');
    try {
        const response=await fetch('/api/assessments/marks',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},body:new URLSearchParams(data).toString()});
        const result=await response.json();
        if(!response.ok||result.error) throw new Error(result.error||'Unable to save marks.');
        const counts=result.results||{};
        showMessage(`Saved and approved | ${counts.numeric||0} numeric | ${counts.missing||0} missing | ${counts.irregularities||0} irregularities.`);
    } catch(error) {
        showMessage(error.message||'Unable to save marks.','error');
    } finally {
        saveInFlight=false;
        if(saveAgain) { saveAgain=false; saveTimer=setTimeout(saveMarks,100); }
    }
}
table.addEventListener('input', event => {
    if(event.target.classList.contains('mark-entry')) {
        refreshCounts(true);
        const value=event.target.value.trim();
        const max=Number(maxInput.value);
        if(value!=='' && Number.isFinite(Number(value)) && Number(value)>max) {
            clearTimeout(saveTimer);
            showMessage(`No. ${value} is above the maximum of ${max}.`,'error');
            event.target.setAttribute('aria-invalid','true');
            return;
        }
        event.target.removeAttribute('aria-invalid');
        queueSave();
    }
    if(event.target.classList.contains('comment-entry')) { event.target.dataset.userEdited='true'; queueSave(); }
});
table.addEventListener('paste', event => {
    if(!event.target.classList.contains('mark-entry')) return;
    const text=(event.clipboardData||window.clipboardData).getData('text');
    if(!text.includes('\n')&&!text.includes('\t')) return;
    event.preventDefault();
    const inputs=[...form.querySelectorAll('.mark-entry')];
    const start=inputs.indexOf(event.target);
    const values=text.trimEnd().split(/\r?\n/).flatMap(row=>row.split('\t'));
    values.forEach((value,index)=>{if(inputs[start+index])inputs[start+index].value=value.trim();});
    refreshCounts(true);
    const invalid=findOverLimitMark();
    if(invalid) {
        clearTimeout(saveTimer);
        showMessage(`No. ${invalid.value.trim()} is above the maximum of ${maxInput.value}.`,'error');
        invalid.setAttribute('aria-invalid','true');
        invalid.focus();
        return;
    }
    inputs.forEach(input=>input.removeAttribute('aria-invalid'));
    queueSave();
});
maxInput.addEventListener('input',()=>{refreshCounts(true);queueSave();});
form.addEventListener('submit',event=>{event.preventDefault();clearTimeout(saveTimer);saveMarks();});
refreshCounts(false);
</script>
<?php endif; ?>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
