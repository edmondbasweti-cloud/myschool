<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
?>
<style>
    .attendance-page{width:100%;max-width:none}
    .attendance-filter{box-sizing:border-box}
    .attendance-filter input,.attendance-filter select{box-sizing:border-box;min-height:44px}
    .attendance-table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch}
    .attendance-table{width:100%;border-collapse:collapse}
    .attendance-choice{display:inline-flex;min-width:28px;min-height:28px;align-items:center;justify-content:center;cursor:pointer}
    .attendance-choice input{width:20px;height:20px;accent-color:#087a48;cursor:pointer}
    .attendance-student-admission{display:none}
    .attendance-print-report{display:none}
    .attendance-live-search{width:100%;max-width:420px;min-height:42px;padding:.55rem .7rem;border:1px solid #d5e1d9;border-radius:7px;font-size:.85rem}
    .attendance-remarks{display:block;width:min(100%,320px);margin-top:.35rem;padding:.4rem .5rem;border:1px solid #e1e9e3;border-radius:6px;font:inherit;font-size:.75rem}
    .student-attendance-report{background:#fff;border:1px solid #d1e8dc;border-radius:9px;padding:1rem;margin:0 0 1.25rem}
    .student-report-summary{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:.6rem;margin:.8rem 0}
    .student-report-stat{padding:.7rem;border:1px solid #e5eee8;border-radius:8px;text-align:center}
    .student-report-stat strong{display:block;font-size:1.1rem;color:#087a48}.student-report-stat span{font-size:.68rem;color:#64736a}
    @media print{
        body *{visibility:hidden!important}
        .attendance-print-report,.attendance-print-report *{visibility:visible!important}
        .attendance-print-report{display:block!important;position:absolute;left:0;top:0;width:100%;padding:1rem;color:#111;background:#fff}
        .attendance-print-report table{width:100%;border-collapse:collapse;margin-top:1rem}
        .attendance-print-report th,.attendance-print-report td{border:1px solid #777;padding:.45rem;text-align:left}
        .attendance-print-report h1{font-size:20pt;margin:0 0 .4rem}
        .attendance-print-report button{display:none!important}
    }
    @media(max-width:650px){
        .page-wrap:has(.attendance-page) .page-content{padding:.75rem!important}
        .attendance-filter{padding:.75rem!important;gap:.65rem!important}
        .attendance-filter>div{flex:1 1 100%!important;min-width:0!important}
        .attendance-filter button,.attendance-save{width:100%;min-height:46px}
        .attendance-summary{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:.55rem!important}
        .attendance-summary>div{padding:.7rem!important}
        .attendance-summary>div p:first-child{font-size:1.35rem!important}
        .student-report-summary{grid-template-columns:repeat(2,minmax(0,1fr))}
        .attendance-table-wrap{overflow:visible}
        .attendance-table{display:block;width:100%;min-width:0}
        .attendance-table thead{display:none}
        .attendance-table tbody{display:grid;gap:.65rem;padding:.65rem}
        .attendance-table tbody tr{display:grid!important;grid-template-columns:repeat(4,minmax(0,1fr));grid-template-areas:"student student student student" "present absent late excused";gap:.45rem;border:1px solid #dce9e0;border-radius:10px;padding:.7rem;background:#fff}
        .attendance-table tbody tr:hover{background:#fff!important}
        .attendance-table td{display:block;padding:.15rem!important;border:0;min-width:0;text-align:center!important}
        .attendance-table td:nth-child(1){grid-area:student;text-align:left!important;font-size:.92rem!important;padding-bottom:.35rem!important;border-bottom:1px solid #edf2ee}
        .attendance-table td:nth-child(2){display:none}
        .attendance-student-admission{display:block;margin-top:.15rem;font-size:.7rem;color:#087a48;font-weight:500}
        .attendance-table td:nth-child(3){grid-area:present}
        .attendance-table td:nth-child(4){grid-area:absent}
        .attendance-table td:nth-child(5){grid-area:late}
        .attendance-table td:nth-child(6){grid-area:excused}
        .attendance-table td[data-status]::before{content:attr(data-status);display:block;margin-bottom:.3rem;font-size:.62rem;font-weight:700;color:#607268}
        .attendance-choice{width:100%;min-height:42px;border:1px solid #e2eae4;border-radius:8px;background:#f8faf8}
        .attendance-choice:has(input:checked){border-color:#087a48;background:#eaf6ee}
        .attendance-choice input{width:22px;height:22px}
        .attendance-save{margin-bottom:max(.8rem,env(safe-area-inset-bottom))}
        .attendance-remarks{width:100%;min-height:38px}
    }
</style>
<div class="page-wrap"><div class="page-content attendance-page" style="width:100%;">

<?php if (isset($_SESSION['success_message'])): ?>
<div style="background:#d1fae5;border:1px solid #6ee7b7;color:#065f46;padding:.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.875rem;">
    ✓ <?= htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
</div>
<?php endif; ?>

<?php if ($printMode): ?>
<section class="attendance-print-report" style="<?= $printMode ? 'display:block' : '' ?>">
    <?php require BASE_PATH . '/views/shared/print-letterhead.php'; ?>
    <h1>Attendance Register</h1>
    <p><strong>Class:</strong> <?= htmlspecialchars($classLabel) ?> &nbsp; <strong>Date:</strong> <?= htmlspecialchars($date) ?></p>
    <?php if ($printRows): ?>
    <table><thead><tr><th>#</th><th>Student</th><th>Admission No.</th><th>Status</th><th>Remarks</th></tr></thead><tbody>
    <?php foreach ($printRows as $index => $row): ?>
        <tr><td><?= $index + 1 ?></td><td><?= htmlspecialchars($row['first_name'].' '.$row['last_name']) ?></td><td><?= htmlspecialchars((string)$row['admission_number']) ?></td><td><?= htmlspecialchars($row['status']) ?></td><td><?= htmlspecialchars((string)($row['remarks'] ?? '')) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table>
    <?php else: ?><p>No attendance records were saved for this date.</p><?php endif; ?>
    <p style="margin-top:1rem">Students in class register: <?= count($printRows) ?></p>
    <button type="button" onclick="window.print()" style="padding:.5rem 1rem;cursor:pointer">Print attendance</button>
</section>
<?php else: ?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;flex-wrap:wrap;gap:.75rem;">
    <div>
        <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;">Attendance</h1>
        <p style="font-size:.8rem;color:#666;">Daily student attendance tracking</p>
    </div>
</div>

<!-- Filters -->
<form method="GET" class="attendance-filter" style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:1rem;margin-bottom:1.25rem;display:flex;gap:.75rem;align-items:flex-end;flex-wrap:wrap;">
    <div style="flex:1;min-width:160px;">
        <label style="font-size:.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Date</label>
        <input type="date" name="date" value="<?= htmlspecialchars($date) ?>" style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.85rem;">
    </div>
    <div style="flex:1;min-width:200px;">
        <label style="font-size:.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Class</label>
        <select name="class_id" style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.85rem;">
            <option value="">-- Select Class --</option>
            <?php foreach ($classes as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $classId==$c['id']?'selected':'' ?>><?= htmlspecialchars($c['label']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" style="background:#087A48;color:#fff;padding:.5rem 1rem;border:none;border-radius:6px;font-weight:600;cursor:pointer;font-size:.85rem;">Load</button>
</form>

<?php if ($classId && $attendanceDateStatus !== null): ?>
<div role="status" style="padding:.75rem 1rem;margin:-.5rem 0 1.25rem;border:1px solid <?= $attendanceDateStatus === 'Missed' ? '#fecaca' : '#d1e8dc' ?>;border-radius:8px;background:<?= $attendanceDateStatus === 'Missed' ? '#fef2f2' : '#f0faf5' ?>;color:<?= $attendanceDateStatus === 'Missed' ? '#991b1b' : '#24533b' ?>;font-size:.85rem">
    <strong><?= htmlspecialchars($attendanceDateStatus) ?></strong>
    <?php if ($attendanceDateStatus === 'Missed'): ?> — No attendance was saved for this weekday.
    <?php elseif ($attendanceDateStatus === 'Recorded'): ?> — Attendance has been saved for this date.
    <?php elseif ($attendanceDateStatus === 'Upcoming'): ?> — Attendance is expected on this weekday; the date has not arrived yet.
    <?php elseif ($attendanceDateStatus === 'Not scheduled'): ?> — This class had not been created on the selected date.
    <?php else: ?> — Attendance is not expected on weekends.
    <?php endif; ?>
</div>
<?php endif; ?>

<section class="student-attendance-report" aria-labelledby="attendance-student-search-title">
    <h2 id="attendance-student-search-title" style="font-size:1rem;color:#087A48;margin:0 0 .35rem">Individual student attendance report</h2>
    <p style="font-size:.78rem;color:#68776e;margin:0 0 .75rem">Search by student name or admission number, then review and print the student’s attendance history.</p>
    <form method="GET" action="/attendance" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;margin-bottom:.6rem">
        <input class="attendance-live-search" type="search" name="student_search" value="<?= htmlspecialchars($studentSearch ?? '') ?>" placeholder="Search student by name or admission number" required>
        <button type="submit" style="min-height:42px;padding:.55rem .9rem;border:0;border-radius:7px;background:#087A48;color:#fff;font-weight:700;cursor:pointer">Find student</button>
    </form>
    <?php if (!empty($studentSearch)): ?>
        <?php if ($studentMatches): ?><div style="display:grid;gap:.35rem;margin-bottom:.75rem"><?php foreach ($studentMatches as $match): ?><a href="/attendance?student_id=<?= (int)$match['id'] ?>&amp;student_search=<?= urlencode($studentSearch) ?>&amp;from_date=<?= urlencode($fromDate) ?>&amp;to_date=<?= urlencode($toDate) ?>" style="display:flex;justify-content:space-between;gap:.5rem;flex-wrap:wrap;padding:.6rem .7rem;border:1px solid #e3ece6;border-radius:7px;color:#244334;text-decoration:none;font-size:.8rem"><strong><?= htmlspecialchars($match['first_name'].' '.$match['last_name']) ?></strong><span><?= htmlspecialchars($match['admission_number']) ?> · <?= htmlspecialchars(trim(($match['grade_name'] ?? '').' '.($match['stream_name'] ?? ''))) ?></span></a><?php endforeach; ?></div>
        <?php else: ?><p style="color:#a33b32;font-size:.8rem">No matching active students found in your accessible classes.</p><?php endif; ?>
    <?php endif; ?>
    <?php if (!empty($studentReport)): ?>
        <?php if (!empty($reportDatesReversed)): ?><p role="status" style="font-size:.75rem;color:#8b5a12;background:#fff7e8;padding:.5rem .65rem;border-radius:6px">The selected dates were reversed, so this report uses <?= htmlspecialchars($fromDate) ?> to <?= htmlspecialchars($toDate) ?>.</p><?php endif; ?>
        <form method="GET" action="/attendance" style="display:flex;align-items:flex-end;gap:.55rem;flex-wrap:wrap;margin:.75rem 0">
            <input type="hidden" name="student_id" value="<?= (int)$studentReport['id'] ?>"><input type="hidden" name="student_search" value="<?= htmlspecialchars($studentSearch ?? '') ?>">
            <label style="font-size:.72rem;color:#526359">From<input type="date" name="from_date" value="<?= htmlspecialchars($fromDate) ?>" required style="display:block;min-height:38px;padding:.4rem;border:1px solid #d5e1d9;border-radius:6px"></label>
            <label style="font-size:.72rem;color:#526359">To<input type="date" name="to_date" value="<?= htmlspecialchars($toDate) ?>" required style="display:block;min-height:38px;padding:.4rem;border:1px solid #d5e1d9;border-radius:6px"></label>
            <button type="submit" style="min-height:38px;padding:.45rem .8rem;border:0;border-radius:7px;background:#eaf6ee;color:#087A48;font-weight:700;cursor:pointer">Update report</button>
            <a href="/attendance?student_id=<?= (int)$studentReport['id'] ?>&amp;from_date=<?= urlencode($fromDate) ?>&amp;to_date=<?= urlencode($toDate) ?>&amp;print=student" target="_blank" rel="noopener" style="min-height:38px;display:inline-flex;align-items:center;padding:.45rem .8rem;border-radius:7px;background:#087A48;color:#fff;text-decoration:none;font-weight:700">Print full report</a>
        </form>
        <section class="attendance-print-report" style="display:block!important;width:100%;padding:0">
            <?php require BASE_PATH . '/views/shared/print-letterhead.php'; ?>
            <h2 style="font-size:1.05rem;margin:0 0 .2rem">Student attendance report</h2>
            <p><strong>Student:</strong> <?= htmlspecialchars($studentReport['first_name'].' '.$studentReport['last_name']) ?> · <strong>Admission:</strong> <?= htmlspecialchars($studentReport['admission_number']) ?> · <strong>Class:</strong> <?= htmlspecialchars(trim(($studentReport['grade_name'] ?? '').' '.($studentReport['stream_name'] ?? ''))) ?></p>
            <p><strong>Period:</strong> <?= htmlspecialchars($fromDate) ?> to <?= htmlspecialchars($toDate) ?></p>
            <div class="student-report-summary"><?php foreach ([['Recorded',$reportSummary['total']],['Present',$reportSummary['Present']],['Absent',$reportSummary['Absent']],['Late',$reportSummary['Late']],['Excused',$reportSummary['Excused']],['Attendance rate',$reportSummary['rate'].'%']] as [$label,$value]): ?><div class="student-report-stat"><strong><?= htmlspecialchars((string)$value) ?></strong><span><?= htmlspecialchars($label) ?></span></div><?php endforeach; ?></div>
            <table><thead><tr><th>Date</th><th>Class</th><th>Status</th><th>Remarks</th></tr></thead><tbody>
                <?php if (!$studentReportRows): ?><tr><td colspan="4">No attendance records found in this date range.</td></tr><?php else: foreach ($studentReportRows as $record): ?><tr><td><?= htmlspecialchars($record['attendance_date']) ?></td><td><?= htmlspecialchars($record['class_label']) ?></td><td><?= htmlspecialchars($record['status']) ?></td><td><?= htmlspecialchars((string)($record['remarks'] ?? '')) ?></td></tr><?php endforeach; endif; ?>
            </tbody></table><p style="margin-top:.75rem;font-size:.75rem">Report generated <?= htmlspecialchars(date('d M Y')) ?></p><button class="no-print" type="button" onclick="window.print()" style="padding:.5rem .85rem;border:0;border-radius:7px;background:#087A48;color:#fff;font-weight:700;cursor:pointer">Print this report</button>
        </section>
    <?php endif; ?>
</section>

<?php if ($summary): ?>
<!-- Summary -->
<div class="attendance-summary" style="display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:1.25rem;">
    <?php foreach ([['Total',$summary['total'],'#087A48'],['Present',$summary['present'],'#059669'],['Absent',$summary['absent'],'#ef4444'],['Late',$summary['late'],'#d97706']] as [$l,$v,$c]): ?>
    <div style="background:#fff;border-radius:8px;padding:1rem;border:1px solid #d1e8dc;text-align:center;">
        <p style="font-size:1.75rem;font-weight:700;color:<?= $c ?>;"><?= (int)$v ?></p>
        <p style="font-size:.75rem;color:#666;"><?= $l ?></p>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($classId && !empty($students)): ?>
<form method="POST" action="/attendance/save">
    <input type="hidden" name="date" value="<?= htmlspecialchars($date) ?>">
    <input type="hidden" name="class_id" value="<?= $classId ?>">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
    <?php if (empty($canManageAttendance)): ?><p style="margin:0 0 .65rem;color:#718078;font-size:.78rem">Attendance is view-only for your account. Contact an administrator if you need permission to edit it.</p><?php endif; ?>
    <div style="display:flex;align-items:center;justify-content:space-between;gap:.65rem;flex-wrap:wrap;padding:.65rem .85rem;background:#fff;border:1px solid #d1e8dc;border-radius:8px 8px 0 0;border-bottom:0"><input class="attendance-live-search" id="attendance-roster-search" type="search" placeholder="Live search this class roster by name or admission number" aria-label="Search this class roster"><span id="attendance-roster-count" style="font-size:.75rem;color:#718078"><?= count($students) ?> students</span></div>
    <div style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;overflow:hidden;margin-bottom:1rem;">
        <div class="attendance-table-wrap">
        <table class="attendance-table">
            <thead>
                <tr style="background:#f0faf5;border-bottom:2px solid #d1e8dc;">
                    <th style="padding:.65rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#087A48;text-transform:uppercase;">Student</th>
                    <th style="padding:.65rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#087A48;text-transform:uppercase;">Adm. No.</th>
                    <?php foreach (['Present','Absent','Late','Excused'] as $s): ?>
                    <th style="padding:.65rem 1rem;text-align:center;font-size:.75rem;font-weight:700;color:#087A48;text-transform:uppercase;"><?= $s ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($students as $s): ?>
            <tr class="attendance-entry-row" style="border-bottom:1px solid #f0f0f0;" onmouseover="this.style.background='#f9fffe'" onmouseout="this.style.background=''">
                <td style="padding:.65rem 1rem;font-size:.85rem;font-weight:600;"><?= htmlspecialchars($s['first_name'].' '.$s['last_name']) ?><span class="attendance-student-admission"><?= htmlspecialchars($s['admission_number']) ?></span><textarea class="attendance-remarks" name="remarks[<?= (int)$s['id'] ?>]" maxlength="2000" rows="1" placeholder="Optional attendance note" <?= empty($canManageAttendance) ? 'disabled' : '' ?>><?= htmlspecialchars((string)($s['att_remarks'] ?? '')) ?></textarea></td>
                <td style="padding:.65rem 1rem;font-size:.82rem;color:#087A48;"><?= htmlspecialchars($s['admission_number']) ?></td>
                <?php foreach (['Present','Absent','Late','Excused'] as $opt):
                    $defaultStatus = !empty($canManageAttendance) ? 'Present' : '';
                    $checked = ($s['att_status'] ?? $defaultStatus) === $opt ? 'checked' : '';
                ?>
                <td data-status="<?= htmlspecialchars($opt) ?>" style="padding:.65rem 1rem;text-align:center;">
                    <label class="attendance-choice"><input aria-label="<?= htmlspecialchars($s['first_name'].' '.$s['last_name'].': '.$opt) ?>" type="radio" name="attendance[<?= $s['id'] ?>]" value="<?= $opt ?>" <?= $checked ?> <?= empty($canManageAttendance) ? 'disabled' : '' ?>></label>
                </td>
                <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
    <?php if (!empty($canManageAttendance)): ?><button class="attendance-save" type="submit" style="background:#087A48;color:#fff;padding:.6rem 1.5rem;border:none;border-radius:7px;font-weight:600;cursor:pointer;font-size:.9rem;">Save Attendance</button><?php endif; ?>
</form>
<script>
(()=>{const input=document.getElementById('attendance-roster-search'),rows=[...document.querySelectorAll('.attendance-entry-row')],count=document.getElementById('attendance-roster-count');if(!input||!count)return;input.addEventListener('keydown',event=>{if(event.key==='Enter')event.preventDefault()});input.addEventListener('input',()=>{const q=input.value.trim().toLocaleLowerCase();let shown=0;rows.forEach(row=>{const match=row.textContent.toLocaleLowerCase().includes(q);row.hidden=!match;if(match)shown++});count.textContent=q?`${shown} of ${rows.length} students`:`${rows.length} students`})})();
</script>
<?php elseif ($classId): ?>
<div style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:3rem;text-align:center;color:#888;">No active students in this class.</div>
<?php else: ?>
<div style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:3rem;text-align:center;color:#888;">Select a date and class to take attendance.</div>
<?php endif; ?>

<?php if ($classId): ?>
<section style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:1rem;margin-top:1.5rem;">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:.75rem;flex-wrap:wrap;margin-bottom:.75rem;">
        <div><h2 style="font-size:1rem;color:#087A48;margin:0">Weekday attendance</h2><p style="font-size:.78rem;color:#666;margin:.25rem 0 0">Daily attendance status for up to 60 weekdays · <?= htmlspecialchars($classLabel) ?></p></div>
    </div>
    <?php if ($history): ?>
    <div class="attendance-table-wrap"><table class="attendance-table"><thead><tr style="background:#f0faf5"><th style="padding:.6rem;text-align:left">Date</th><th style="padding:.6rem;text-align:center">Status</th><th style="padding:.6rem;text-align:center">Recorded</th><th style="padding:.6rem;text-align:center">Present</th><th style="padding:.6rem;text-align:center">Absent</th><th style="padding:.6rem;text-align:center">Late</th><th style="padding:.6rem;text-align:center">Actions</th></tr></thead><tbody>
    <?php foreach ($history as $day): ?>
        <tr style="border-bottom:1px solid #eee"><td style="padding:.6rem"><?= htmlspecialchars($day['attendance_date']) ?></td><td style="padding:.6rem;text-align:center;font-weight:700;color:<?= $day['day_status'] === 'Missed' ? '#b42318' : '#087A48' ?>"><?= htmlspecialchars($day['day_status']) ?></td><td style="padding:.6rem;text-align:center"><?= (int)$day['recorded'] ?></td><td style="padding:.6rem;text-align:center"><?= (int)$day['present'] ?></td><td style="padding:.6rem;text-align:center"><?= (int)$day['absent'] ?></td><td style="padding:.6rem;text-align:center"><?= (int)$day['late'] ?></td><td style="padding:.6rem;text-align:center;white-space:nowrap"><a href="/attendance?date=<?= urlencode($day['attendance_date']) ?>&amp;class_id=<?= $classId ?>" style="color:#087A48;font-weight:600;margin-right:.7rem">View</a><a href="/attendance?date=<?= urlencode($day['attendance_date']) ?>&amp;class_id=<?= $classId ?>&amp;print=1" style="color:#087A48;font-weight:600">Print</a></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <?php else: ?><p style="color:#777;font-size:.85rem;margin:0">No saved attendance for this class yet.</p><?php endif; ?>
</section>
<?php endif; ?>
<?php endif; ?>

</div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
