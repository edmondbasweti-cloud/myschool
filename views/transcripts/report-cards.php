<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>
<style>
.rc-report-card-list>.page-content{width:100%;max-width:none;padding:8px!important}.rc-page{width:100%;max-width:none;margin:0;color:#20372a}.rc-head{display:flex;justify-content:space-between;gap:1rem;align-items:center;flex-wrap:wrap;margin-bottom:1rem}.rc-head h1{font-size:1.5rem;margin:0}.rc-head p{margin:.3rem 0;color:#718078;font-size:.86rem}.rc-card{background:#fff;border:1px solid #e0e9e3;border-radius:12px;margin-bottom:1rem;overflow:hidden}.rc-card h2{font-size:1rem;margin:0;padding:.9rem 1rem;background:#f7faf8;border-bottom:1px solid #e6eee8}.rc-form{display:grid;grid-template-columns:repeat(4,minmax(140px,1fr));gap:.8rem;padding:1rem;align-items:end}.rc-form label{display:block;font-size:.75rem;font-weight:700;margin-bottom:.3rem;color:#58685e}.rc-form select,.rc-form input{width:100%;padding:.65rem;border:1px solid #d6e2da;border-radius:7px;background:white}.rc-button{display:inline-block;border:0;border-radius:7px;background:#087a48;color:white;padding:.68rem .95rem;font-weight:700;text-decoration:none;cursor:pointer}.rc-button.secondary{background:#eef5f0;color:#315340}.rc-table-wrap{width:100%;overflow:hidden}.rc-table{width:100%;min-width:0;table-layout:fixed;border-collapse:collapse}.rc-table th,.rc-table td{padding:.55rem .35rem;border-bottom:1px solid #edf1ee;text-align:left;font-size:.78rem;vertical-align:top;overflow-wrap:anywhere}.rc-table th{background:#fafcfa;color:#64746a;text-transform:uppercase;font-size:.66rem}.rc-student-name{width:17%}.rc-admission{width:14%}.rc-col-subject{width:<?= $allSubjects ? number_format(36 / count($allSubjects), 3, '.', '') : '0' ?>%}.rc-col-grade{width:6%}.rc-col-average{width:15%}.rc-col-actions{width:12%}.rc-subject-heading,.rc-subject-cell{text-align:center!important}.rc-subject-cell{line-height:1.25;font-size:.76rem!important}.rc-subject-cell small{display:block;margin-top:.12rem;color:#68776d;font-size:.7rem;font-weight:700}.rc-subject-score-compact,.rc-action-compact{display:none}.rc-overall-cell{white-space:nowrap}.rc-empty{padding:2rem;text-align:center;color:#77867d}@media(max-width:900px){.rc-table th,.rc-table td{padding:.3rem .12rem;font-size:.67rem}.rc-student-name{width:17%}.rc-admission{width:14%}.rc-col-subject{width:<?= $allSubjects ? number_format(34 / count($allSubjects), 3, '.', '') : '0' ?>%}.rc-col-grade{width:8%;white-space:nowrap}.rc-col-average{width:17%}.rc-col-actions{width:10%}.rc-subject-heading{font-size:.58rem!important;line-height:1.1}.rc-subject-cell{font-size:.65rem!important;white-space:nowrap}.rc-subject-cell small{font-size:.58rem;white-space:nowrap}.rc-subject-score-full,.rc-action-full{display:none}.rc-subject-score-compact,.rc-action-compact{display:inline}.rc-action{width:100%;padding:.22rem .1rem;font-size:.6rem;white-space:nowrap;text-align:center}}@media(max-width:460px){.rc-form{grid-template-columns:1fr}.rc-student-name{width:17%}.rc-admission{width:14%}.rc-col-subject{width:<?= $allSubjects ? number_format(31 / count($allSubjects), 3, '.', '') : '0' ?>%}.rc-col-grade{width:8%;white-space:nowrap}.rc-col-average{width:17%}.rc-col-actions{width:13%}}
</style>
<div class="page-wrap rc-report-card-list"><div class="page-content"><main class="rc-page">
    <header class="rc-head"><div><h1>Student Report Cards</h1><p>Choose a grade and stream to find a student report card.</p></div><a class="rc-button secondary" href="/transcripts">Assessment reports</a></header>
    <section class="rc-card"><h2>Find students</h2><form class="rc-form" method="GET" action="/report-cards">
        <div><label for="rcYear">Academic year</label><input id="rcYear" type="number" name="academic_year" min="2020" max="2100" value="<?= $escape($academicYear) ?>"></div>
        <div><label for="rcTerm">Term</label><select id="rcTerm" name="term"><?php for ($i=1;$i<=3;$i++): ?><option value="<?= $i ?>" <?= $term===$i?'selected':'' ?>>Term <?= $i ?></option><?php endfor; ?></select></div>
        <div><label for="rcGrade">Grade</label><select id="rcGrade" name="grade_id" required><option value="">Choose grade</option><?php foreach ($grades as $grade): ?><option value="<?= (int)$grade['id'] ?>" <?= $gradeId===(int)$grade['id']?'selected':'' ?>><?= $escape($grade['name']) ?></option><?php endforeach; ?></select></div>
        <div><label for="rcStream">Stream</label><select id="rcStream" name="stream_id"><option value="0" <?= !$streamId?'selected':'' ?>>All streams</option><?php foreach ($streams as $stream): ?><option value="<?= (int)$stream['id'] ?>" <?= $streamId===(int)$stream['id']?'selected':'' ?>><?= $escape($stream['name']) ?></option><?php endforeach; ?></select></div>
        <div><button class="rc-button" type="submit">Show students</button></div>
    </form></section>
    <?php if ($gradeId): ?>
        <section class="rc-card">
            <h2 style="display:flex;justify-content:space-between;align-items:center;gap:.8rem;flex-wrap:wrap">
                Students <span style="font-weight:400;color:#718078">(<?= count($students) ?>)</span>
                <?php if ($students): ?><a class="rc-button" href="/report-cards?academic_year=<?= $escape($academicYear) ?>&amp;term=<?= $term ?>&amp;grade_id=<?= $gradeId ?>&amp;stream_id=<?= $streamId ?>&amp;print_all=1" target="_blank" rel="noopener">Print all report cards</a><?php endif; ?>
            </h2>
            <?php if ($students): ?>
                <div class="rc-table-wrap">
                    <table class="rc-table">
                        <colgroup>
                            <col class="rc-student-name"><col class="rc-admission">
                            <?php foreach ($allSubjects as $subject): ?><col class="rc-col-subject"><?php endforeach; ?>
                            <col class="rc-col-grade"><col class="rc-col-average"><col class="rc-col-actions">
                        </colgroup>
                        <thead>
                            <tr>
                                <th class="rc-student-name">Name</th>
                                <th class="rc-admission">Admission</th>
                                <?php foreach ($allSubjects as $subject):
                                    $subjectCode = trim((string)($subject['code'] ?? ''));
                                    $subjectCodeLabel = $subjectCode !== '' ? $subjectCode : '—';
                                ?><th class="rc-subject-heading" title="<?= $escape($subjectCodeLabel) ?>" aria-label="<?= $escape($subjectCodeLabel) ?>"><?= $escape($subjectCodeLabel) ?></th><?php endforeach; ?>
                                <th class="rc-col-grade">Grade</th><th class="rc-col-average">Average</th><th class="rc-col-actions">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student):
                                $studentId = (int)$student['id'];
                                $studentSubjects = $subjectsByStudent[$studentId] ?? [];
                                $studentSubjectsById = [];
                                foreach ($studentSubjects as $subject) {
                                    $studentSubjectsById[(int)($subject['subject_id'] ?? 0)] = $subject;
                                }
                                $overallScore = $overallScores[$studentId] ?? null;
                            ?>
                                <tr>
                                    <td><?= $escape(trim($student['first_name'].' '.($student['middle_name'] ?? '').' '.$student['last_name'])) ?></td>
                                    <td><?= $escape($student['admission_number']) ?></td>
                                    <?php foreach ($allSubjects as $subject):
                                        $subjectResult = $studentSubjectsById[(int)$subject['id']] ?? null;
                                    ?>
                                        <td class="rc-subject-cell" title="<?= $escape($subjectResult['remarks'] ?? $subjectResult['teacher_remarks'] ?? '') ?>">
                                            <?php if ($subjectResult && ($subjectResult['score'] ?? null) !== null): ?>
                                                <span class="rc-subject-score-full"><?= number_format((float)$subjectResult['score'], 2) ?>%</span>
                                                <span class="rc-subject-score-compact"><?= number_format((float)$subjectResult['score'], 0) ?>%</span>
                                            <?php else: ?>—<?php endif; ?>
                                            <?php if (!empty($subjectResult['grade'])): ?><small><?= $escape($subjectResult['grade']) ?></small><?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                    <td class="rc-overall-cell rc-col-grade"><?= $escape($overallGrades[$studentId] ?? '—') ?></td>
                                    <td class="rc-overall-cell rc-col-average"><?= $overallScore !== null ? number_format($overallScore, 2).'%' : '—' ?></td>
                                    <td class="rc-col-actions"><a class="rc-button rc-action" href="/report-cards?student_id=<?= $studentId ?>&amp;academic_year=<?= $escape($academicYear) ?>&amp;term=<?= $term ?>"><span class="rc-action-full">Open report card</span><span class="rc-action-compact">Open</span></a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="rc-empty">No active students found for this grade and stream.</div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main></div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
