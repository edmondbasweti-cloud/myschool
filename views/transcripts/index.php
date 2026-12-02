<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$gradeById = [];
foreach ($grades as $grade) $gradeById[(int)$grade['id']] = $grade['name'];
$streamById = [];
foreach ($streams as $stream) $streamById[(int)$stream['id']] = $stream['name'];
$studentById = [];
foreach ($students as $student) $studentById[(int)$student['id']] = $student;
$typeById = [];
foreach ($types as $type) $typeById[(int)$type['id']] = $type['name'];
$showReport = $selectedEvent !== null && $columns && $students;
$markPercentage = static function (?array $mark, ?array $column = null): ?float {
    if (!$mark || !empty($mark['special_code'])) return null;
    $maximum = (float)($mark['max_score'] ?? $column['max_score'] ?? 0);
    if ($mark['score'] !== null && $maximum > 0) return (float)$mark['score'] / $maximum * 100;
    return $mark['percentage'] !== null ? (float)$mark['percentage'] : null;
};
$subjectAbbreviation = static fn(array $column): string => trim((string)($column['subject_code'] ?? '')) ?: '—';
$selectedScopeLabel = $gradeById[$selectedGradeId] ?? '';
if ($selectedGradeId) {
    $selectedScopeLabel .= $selectedStreamId > 0
        ? ' · ' . ($streamById[$selectedStreamId] ?? 'Selected stream')
        : ' · All streams';
}
?>
<style>
    .assessment-reports{--green:#087a48;--ink:#19392c;--muted:#718078;--line:#e2ebe5;max-width:1480px;margin:0 auto;color:var(--ink)}
    .assessment-reports *{box-sizing:border-box}
    .report-head{display:flex;justify-content:space-between;align-items:flex-start;gap:.6rem;flex-wrap:wrap;margin-bottom:.55rem}.report-head h1{margin:0;color:#17382a;font-size:1.25rem}.report-head p{margin:.12rem 0 0;color:var(--muted);font-size:.76rem}.report-kicker{display:block;margin-bottom:.12rem;color:var(--green);font-size:.61rem;font-weight:800;letter-spacing:.1em;text-transform:uppercase}
    .report-actions{display:flex;gap:.45rem;flex-wrap:wrap}.report-button{display:inline-flex;align-items:center;justify-content:center;padding:.58rem .85rem;border:1px solid #dce8e0;border-radius:8px;background:#fff;color:#315340;text-decoration:none;font-size:.78rem;font-weight:700;cursor:pointer}.report-button.primary{background:var(--green);border-color:var(--green);color:#fff}
    .report-card{margin:0 0 1rem;background:#fff;border:1px solid var(--line);border-radius:12px;overflow:hidden}.report-card-head{display:flex;justify-content:space-between;align-items:center;gap:1rem;padding:.65rem .85rem;border-bottom:1px solid var(--line);background:#f8fbf9}.report-card-head h2{margin:0;font-size:.9rem;color:#1e3b2e}.report-card-head p{margin:.15rem 0 0;font-size:.7rem;color:var(--muted)}.report-clear{flex:0 0 auto;color:var(--green);font-size:.73rem;font-weight:750;text-decoration:none}.report-clear:hover{text-decoration:underline}
    .report-filter-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.6rem .7rem;padding:.8rem}.report-filter label{display:block;margin-bottom:.22rem;color:#506259;font-size:.69rem;font-weight:750}.report-filter select,.report-filter input{width:100%;min-height:38px;padding:.48rem .58rem;border:1px solid #d7e2da;border-radius:7px;background:#fff;color:#25382e;font-size:.76rem}.report-filter select:focus,.report-filter input:focus{outline:2px solid #a6d7b7;outline-offset:1px;border-color:var(--green)}.report-filter select:disabled{background:#f5f8f6;color:#8b9690}.report-filter-actions{grid-column:1/-1;display:flex;align-items:center;gap:.55rem;flex-wrap:wrap;padding-top:.1rem}.report-filter-actions .report-button{padding:.48rem .75rem}.report-auto-note{color:var(--muted);font-size:.69rem}.report-filter-status{padding:0 .85rem .7rem;color:var(--muted);font-size:.71rem}
    .report-meta{display:flex;justify-content:space-between;align-items:flex-start;gap:.5rem;flex-wrap:wrap;padding:.55rem .7rem;border-bottom:1px solid var(--line)}.report-meta h2{margin:0;color:#173c2a;font-size:.92rem}.report-meta p{margin:.12rem 0 0;color:var(--muted);font-size:.7rem;line-height:1.3}.report-legend{color:#68796f;font-size:.66rem}
    .report-table-wrap{width:100%;overflow-x:auto}.report-table{width:100%;min-width:0;table-layout:fixed;border-collapse:collapse}.report-table th{padding:.42rem .28rem;background:#f6faf7;color:#64766b;text-align:left;font-size:.62rem;text-transform:uppercase;letter-spacing:.02em;white-space:normal;overflow-wrap:anywhere;border-bottom:1px solid #e7eee9}.report-table td{padding:.4rem .28rem;border-top:1px solid #edf2ee;color:#3c5145;font-size:.7rem;vertical-align:middle;overflow-wrap:anywhere}.report-table tbody tr:nth-child(even){background:#fbfdfb}.report-table th:nth-child(1),.report-number{text-align:center;width:3.5%;color:#78867e!important}.report-table th:nth-child(2){width:10%}.report-table th:nth-child(3){width:17%}.report-table th:last-child,.report-average{width:7%;font-weight:800;color:#1c7041!important}.report-admission{font-weight:700;color:#31553e!important;white-space:normal}.report-student{font-weight:700;color:#253f31!important}.report-subject{text-align:center}.report-grade{display:inline-flex;margin-left:.15rem;padding:.12rem .22rem;border-radius:4px;background:#edf6f0;color:#217349;font-size:.62rem;font-weight:800}.report-empty{padding:2rem;text-align:center;color:#77867d;font-size:.83rem}
    @media(max-width:900px){.report-filter-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
    @media(max-width:620px){.report-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.report-head h1{font-size:1.35rem}.report-actions{width:100%}.report-button{flex:1}.report-table{min-width:760px}}
    @media(max-width:420px){.report-filter-grid{grid-template-columns:1fr}.report-card-head{align-items:flex-start}}
    @media print{
        @page{size:landscape;margin:14mm 11mm}
        .print-letterhead{margin:0 0 4px!important;padding-bottom:3px!important;border-bottom-width:1px!important}.print-letterhead-name{font-size:12pt!important}.print-letterhead-detail{display:inline-block!important;margin:1px 8px 0 0!important;font-size:6.2pt!important;line-height:1.05!important}
        .report-head .report-actions,.report-filters,.report-legend,.report-print-control{display:none!important}
        .page-wrap,.page-content,.assessment-reports{width:100%!important;max-width:none!important;margin:0!important;padding:0!important}
        .report-head{margin:0 0 4px!important}.report-head h1{font-size:11pt!important;color:#111!important}.report-head p{display:none!important}.report-kicker{font-size:5.5pt!important;margin-bottom:0!important}
        .report-card{border:0!important;border-radius:0!important;overflow:visible!important}.report-meta{padding:4px 0!important}.report-meta h2{font-size:9pt!important}.report-meta p{font-size:6.5pt!important;margin-top:1px!important}.report-table{width:100%!important;min-width:0!important;table-layout:fixed!important;border-collapse:collapse!important}.report-table th,.report-table td{padding:3px!important;border:1px solid #777!important;color:#111!important;font-size:7pt!important;overflow-wrap:anywhere!important}.report-table th{background:#eee!important;white-space:normal!important}.report-table tbody tr{break-inside:avoid}
    }
</style>
<div class="page-wrap"><div class="page-content" style="width:100%;"><main class="assessment-reports">
    <header class="report-head">
        <div><span class="report-kicker">Academic reporting</span><h1>Assessment Reports</h1><p>Build a score sheet for a whole grade, stream, or individual student.</p></div>
        <nav class="report-actions"><a class="report-button" href="/assessments">Manage assessments</a><a class="report-button" href="/report-cards">Report cards</a></nav>
    </header>

    <section class="report-card report-filters">
        <div class="report-card-head"><div><h2>Report filters</h2><p>Select an assessment and class; optionally narrow the report to one student.</p></div><a class="report-clear" href="/transcripts">Clear filters</a></div>
        <form method="GET" action="/transcripts" class="report-filter-grid" id="assessmentReportFilters">
            <div class="report-filter"><label for="reportType">Assessment type</label><select id="reportType" name="assessment_type_id"><option value="">Choose type</option><?php foreach ($types as $type): ?><option value="<?= (int)$type['id'] ?>" <?= $selectedTypeId === (int)$type['id'] ? 'selected' : '' ?>><?= $escape($type['name']) ?></option><?php endforeach; ?></select></div>
            <div class="report-filter"><label for="reportYear">Academic year</label><input id="reportYear" type="number" name="academic_year" min="2020" max="2100" value="<?= $escape($academicYear) ?>" required></div>
            <div class="report-filter"><label for="reportTerm">Term</label><select id="reportTerm" name="term"><?php for ($term = 1; $term <= 3; $term++): ?><option value="<?= $term ?>" <?= $selectedTerm === $term ? 'selected' : '' ?>>Term <?= $term ?></option><?php endfor; ?></select></div>
            <div class="report-filter"><label for="reportGrade">Grade</label><select id="reportGrade" name="grade_id"><option value="">Choose grade</option><?php foreach ($grades as $grade): ?><option value="<?= (int)$grade['id'] ?>" <?= $selectedGradeId === (int)$grade['id'] ? 'selected' : '' ?>><?= $escape($grade['name']) ?></option><?php endforeach; ?></select></div>
            <div class="report-filter"><label for="reportStream">Stream</label><select id="reportStream" name="stream_id" <?= !$selectedGradeId ? 'disabled' : '' ?>><option value="0" <?= !$selectedStreamId ? 'selected' : '' ?>>All streams in grade</option><?php foreach ($streams as $stream): ?><option value="<?= (int)$stream['id'] ?>" <?= $selectedStreamId === (int)$stream['id'] ? 'selected' : '' ?>><?= $escape($stream['name']) ?></option><?php endforeach; ?></select></div>
            <div class="report-filter"><label for="reportEvent">Assessment</label><select id="reportEvent" name="event_id" <?= !$events ? 'disabled' : '' ?>><option value="">Choose assessment</option><?php foreach ($events as $event): ?><option value="<?= (int)$event['event_id'] ?>" <?= $selectedEventId === (int)$event['event_id'] ? 'selected' : '' ?>><?= $escape($event['title']) ?> · <?= date('d M Y', strtotime($event['assessment_date'])) ?> · <?= (int)$event['subject_count'] ?> subjects</option><?php endforeach; ?></select></div>
            <div class="report-filter"><label for="reportStudent">Student <span style="font-weight:500;color:var(--muted)">(optional)</span></label><select id="reportStudent" name="student_id" <?= !$students ? 'disabled' : '' ?>><option value="0">Whole class / stream</option><?php foreach ($students as $student): ?><option value="<?= (int)$student['id'] ?>" <?= $selectedStudentId === (int)$student['id'] ? 'selected' : '' ?>><?= $escape($student['first_name'].' '.($student['middle_name'] ?? '').' '.$student['last_name']) ?></option><?php endforeach; ?></select></div>
            <div class="report-filter-actions"><button class="report-button primary" type="submit"><?= $selectedEvent ? 'View report' : 'Find assessments' ?></button></div>
        </form>
        <?php if (!$selectedTypeId || !$selectedGradeId): ?><div class="report-filter-status">Choose an assessment type and grade to load assessments.</div><?php elseif ($events && !$selectedEvent): ?><div class="report-filter-status"><?= count($events) ?> assessment<?= count($events) === 1 ? '' : 's' ?> available. Select one to view results.</div><?php endif; ?>
    </section>

    <?php if ($showReport): ?>
    <section class="report-card" id="assessmentReport">
        <div class="report-meta">
            <div>
                <h2><?= $escape($selectedEvent['title']) ?><?= $selectedStudentId ? ' | Student report' : ' | Class score sheet' ?></h2>
                <p><?= $escape($types[array_search($selectedTypeId, array_map('intval', array_column($types, 'id')), true)]['name'] ?? 'Assessment') ?> · <?= $escape($academicYear) ?> · Term <?= $selectedTerm ?> · <?= $escape($selectedScopeLabel) ?> · <?= date('d M Y', strtotime($selectedEvent['assessment_date'])) ?></p>
                <p><?= $selectedStudentId ? 'Individual student' : count($students) . ' students' ?> · <?= count($columns) ?> subjects</p>
                <?php if ($selectedStudentId && isset($studentById[$selectedStudentId])): ?><p><strong><?= $escape($studentById[$selectedStudentId]['first_name'].' '.($studentById[$selectedStudentId]['middle_name'] ?? '').' '.$studentById[$selectedStudentId]['last_name']) ?></strong> · Admission No. <?= $escape($studentById[$selectedStudentId]['admission_number']) ?></p><?php endif; ?>
            </div>
            <div class="report-actions report-print-control"><button class="report-button primary" type="button" onclick="window.print()">Print <?= $selectedStudentId ? 'student report' : 'class score sheet' ?></button></div>
            <span class="report-legend">Marks are shown as percentages of the maximum available; grade codes follow the configured grading scale.</span>
        </div>
            <div class="report-table-wrap"><table class="report-table"><thead><tr><th>#</th><th>Admission No.</th><th>Student</th><?php foreach ($columns as $column): ?><th class="report-subject"><?= $escape($subjectAbbreviation($column)) ?></th><?php endforeach; ?><th>Average %</th></tr></thead><tbody>
            <?php $reportIndex=0; foreach ($students as $student): if ($selectedStudentId && (int)$student['id'] !== $selectedStudentId) continue; $reportIndex++; $sum=0; $count=0; foreach ($columns as $column) { $mark=$marks[(int)$student['id']][(int)$column['subject_id']] ?? null; $percent=$markPercentage($mark,$column); if ($percent !== null) { $sum+=$percent; $count++; } } ?>
                <tr><td class="report-number"><?= $reportIndex ?></td><td class="report-admission"><?= $escape($student['admission_number']) ?></td><td class="report-student"><?= $escape(trim($student['first_name'].' '.($student['middle_name'] ?? '').' '.$student['last_name'])) ?></td>
                <?php foreach ($columns as $column): $mark=$marks[(int)$student['id']][(int)$column['subject_id']] ?? null; $percent=$markPercentage($mark,$column); ?><td class="report-subject"><?php if (!$mark): ?>—<?php elseif (!empty($mark['special_code'])): ?><?= $escape($mark['special_code']) ?><?php else: ?><?= $percent !== null ? number_format($percent, 1).'%' : '—' ?><?php if ($mark['grade_code']): ?><span class="report-grade"><?= $escape($mark['grade_code']) ?></span><?php endif; ?><?php endif; ?></td><?php endforeach; ?>
                <td class="report-average"><?= $count ? number_format($sum/$count, 1).'%' : '—' ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$reportIndex): ?><tr><td class="report-empty" colspan="<?= count($columns)+4 ?>">No active student matches this report.</td></tr><?php endif; ?>
        </tbody></table></div>
    </section>
    <?php elseif ($selectedEvent): ?><section class="report-card report-empty">No assessment subject sheets were found for this selection.</section>
    <?php elseif ($selectedTypeId && $selectedGradeId && !$events): ?><section class="report-card report-empty">No assessment events match these filters. Try another year, term, or assessment type.</section><?php elseif ($selectedEvent): ?><section class="report-card report-empty">This assessment has no subject sheets or active students for the selected class.</section><?php endif; ?>
</main></div></div>
<script>(function(){const form=document.getElementById("assessmentReportFilters");if(!form)return;const eventSelect=document.getElementById("reportEvent");const streamSelect=document.getElementById("reportStream");const gradeSelect=document.getElementById("reportGrade");["reportType","reportYear","reportTerm","reportGrade","reportStream"].forEach(function(id){const field=document.getElementById(id);if(!field)return;field.addEventListener("change",function(){if(eventSelect)eventSelect.value="";if(id==="reportGrade"&&streamSelect)streamSelect.value="0";form.submit();});});["reportEvent","reportStudent"].forEach(function(id){const field=document.getElementById(id);if(field)field.addEventListener("change",function(){form.submit();});});})();</script><?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
