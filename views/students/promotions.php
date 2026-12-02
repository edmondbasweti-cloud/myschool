<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$isGradeNine = $source_class && preg_match('/^grade\s*9$/i', trim($source_class['grade_name'])) === 1;
?>
<style>
    .promotion-page{max-width:1180px;margin:0 auto;color:#21372a}
    .promotion-card{background:#fff;border:1px solid #dce9e0;border-radius:11px;padding:1rem 1.1rem;margin-bottom:1rem}
    .promotion-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(165px,1fr));gap:.75rem;align-items:end}
    .promotion-label{display:block;font-size:.73rem;font-weight:700;color:#52645a;margin-bottom:.3rem}
    .promotion-input{box-sizing:border-box;width:100%;padding:.58rem .65rem;border:1px solid #d3e1d8;border-radius:7px;background:white;color:#2d4235}
    .promotion-table{width:100%;border-collapse:collapse;min-width:650px}
    .promotion-table th{padding:.7rem .8rem;text-align:left;font-size:.68rem;text-transform:uppercase;color:#557363;background:#f4faf6}
    .promotion-table td{padding:.68rem .8rem;border-top:1px solid #edf2ee;font-size:.82rem}
    @media(max-width:600px){.promotion-card{padding:.8rem}.promotion-grid{grid-template-columns:1fr 1fr}}
</style>
<div class="page-wrap"><div class="page-content" style="width:100%;"><main class="promotion-page">
    <?php if (isset($_SESSION['success_message'])): ?><div role="status" style="background:#eaf7ef;color:#17683d;padding:.75rem .9rem;border-radius:8px;margin-bottom:1rem;font-size:.84rem;"><?= htmlspecialchars((string)$_SESSION['success_message'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['success_message']); ?></div><?php endif; ?>
    <?php if (isset($_SESSION['error_message'])): ?><div role="alert" style="background:#fff1f0;color:#a23326;padding:.75rem .9rem;border-radius:8px;margin-bottom:1rem;font-size:.84rem;"><?= htmlspecialchars((string)$_SESSION['error_message'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error_message']); ?></div><?php endif; ?>

    <header style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:1rem;">
        <div><a href="/students" style="font-size:.8rem;color:#087a48;text-decoration:none;">&larr; Students</a><h1 style="font-size:1.45rem;color:#173c2a;margin:.35rem 0;">Promotion and school exits</h1><p style="font-size:.82rem;color:#718078;margin:0;">Move a class into the next academic year or graduate Grade 9 leavers. Student records and past class history are retained.</p></div>
    </header>

    <section class="promotion-card">
        <h2 style="font-size:.9rem;color:#245039;margin:0 0 .8rem;">Choose the current class</h2>
        <form method="GET" action="/students/promotions" class="promotion-grid">
            <label><span class="promotion-label">Current academic year</span><input class="promotion-input" type="number" name="source_year" min="2000" max="2100" value="<?= htmlspecialchars($source_year, ENT_QUOTES, 'UTF-8') ?>" required></label>
            <label><span class="promotion-label">New academic year</span><input class="promotion-input" type="number" name="target_year" min="2001" max="2101" value="<?= htmlspecialchars($target_year, ENT_QUOTES, 'UTF-8') ?>" required></label>
            <label><span class="promotion-label">Current grade</span>
                <select class="promotion-input" name="grade_id" id="sourceGrade" required><option value="">Choose grade</option><?php foreach ($grades as $grade): ?><option value="<?= (int)$grade['id'] ?>" <?= $grade_id === (int)$grade['id'] ? 'selected' : '' ?>><?= htmlspecialchars($grade['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select>
            </label>
            <label><span class="promotion-label">Current stream</span>
                <select class="promotion-input" name="stream_id" id="sourceStream" required><option value="">Choose grade first</option></select>
            </label>
            <div><button type="submit" style="background:#087a48;color:white;border:0;border-radius:7px;padding:.62rem .9rem;font-weight:700;cursor:pointer;">Load class list</button></div>
        </form>
    </section>

    <?php if ($source_class): ?>
        <section class="promotion-card" style="display:flex;justify-content:space-between;align-items:center;gap:.8rem;flex-wrap:wrap;">
            <div><div style="font-size:.68rem;color:#75847b;text-transform:uppercase;font-weight:700;">Selected class</div><strong style="font-size:1rem;color:#234a33;"><?= htmlspecialchars($source_class['grade_name'].' · '.$source_class['stream_name'], ENT_QUOTES, 'UTF-8') ?></strong><span style="font-size:.8rem;color:#748178;"> · <?= count($students) ?> active students</span></div>
            <?php if (!$isGradeNine && $next_grade): ?><div style="font-size:.8rem;color:#245039;">Next grade: <strong><?= htmlspecialchars($next_grade['name'], ENT_QUOTES, 'UTF-8') ?></strong></div><?php endif; ?>
        </section>

        <?php if (!$students): ?>
            <div class="promotion-card" style="text-align:center;color:#748178;padding:1.6rem;">No active students are currently assigned to this grade and stream.</div>
        <?php elseif ($isGradeNine): ?>
            <form method="POST" action="/students/promotions/commit" class="promotion-card" onsubmit="return confirm('Exit the selected Grade 9 students as Graduated? Their records will remain available, but they will no longer be active students.');">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="grade_id" value="<?= $grade_id ?>"><input type="hidden" name="stream_id" value="<?= $stream_id ?>">
                <input type="hidden" name="source_year" value="<?= htmlspecialchars($source_year, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="target_year" value="<?= htmlspecialchars($target_year, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="graduate">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:.7rem;margin-bottom:.65rem;flex-wrap:wrap;"><div><h2 style="font-size:.9rem;color:#245039;margin:0;">Grade 9 school exit</h2><p style="font-size:.75rem;color:#718078;margin:.2rem 0 0;">Selected students will be marked Graduated and inactive. They will not be deleted.</p></div><label style="font-size:.75rem;color:#52645a;"><input type="checkbox" onchange="togglePromotionStudents(this)"> Select all</label></div>
                <div style="overflow-x:auto;"><table class="promotion-table"><thead><tr><th></th><th>Admission No.</th><th>Student</th><th>Status after exit</th></tr></thead><tbody>
                    <?php foreach ($students as $student): ?><tr><td><input class="promotion-student" type="checkbox" name="student_ids[]" value="<?= (int)$student['id'] ?>" checked></td><td><?= htmlspecialchars($student['admission_number'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars(trim($student['first_name'].' '.($student['middle_name'] ?? '').' '.$student['last_name']), ENT_QUOTES, 'UTF-8') ?></td><td><span style="color:#7653a5;font-weight:700;">Graduated · retained</span></td></tr><?php endforeach; ?>
                </tbody></table></div>
                <button type="submit" style="margin-top:.8rem;background:#7653a5;color:white;border:0;border-radius:7px;padding:.62rem .9rem;font-weight:700;cursor:pointer;">Exit selected Grade 9 students</button>
            </form>
        <?php elseif ($next_grade): ?>
            <form method="POST" action="/students/promotions/commit" class="promotion-card" onsubmit="return confirm('Promote the selected students into the new academic year?');">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="grade_id" value="<?= $grade_id ?>"><input type="hidden" name="stream_id" value="<?= $stream_id ?>">
                <input type="hidden" name="source_year" value="<?= htmlspecialchars($source_year, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="target_year" value="<?= htmlspecialchars($target_year, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="target_grade_id" value="<?= (int)$next_grade['id'] ?>"><input type="hidden" name="action" value="promote">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;align-items:end;margin-bottom:.8rem;">
                    <div><span class="promotion-label">Promote to</span><div style="font-weight:700;color:#245039;"><?= htmlspecialchars($next_grade['name'], ENT_QUOTES, 'UTF-8') ?></div></div>
                    <label><span class="promotion-label">Destination stream</span><select class="promotion-input" name="target_stream_id" required><option value="">Choose stream</option><?php foreach ($target_streams as $targetStream): ?><option value="<?= (int)$targetStream['id'] ?>" <?= $targetStream['name'] === $source_class['stream_name'] ? 'selected' : '' ?>><?= htmlspecialchars($targetStream['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label>
                </div>
                <?php if (!$target_streams): ?><p role="alert" style="background:#fff8e7;color:#8a5a00;padding:.65rem;border-radius:7px;font-size:.78rem;">Create an active stream in <?= htmlspecialchars($next_grade['name'], ENT_QUOTES, 'UTF-8') ?> before promoting.</p><?php endif; ?>
                <?php if ($target_streams && !$target_class_count): ?><p style="background:#fff8e7;color:#8a5a00;padding:.65rem;border-radius:7px;font-size:.78rem;">No subject classes are configured for <?= htmlspecialchars($next_grade['name'].' '.$target_year, ENT_QUOTES, 'UTF-8') ?>. Students can still be promoted, but subject class enrollments will need to be added later.</p><?php endif; ?>
                <div style="display:flex;justify-content:space-between;align-items:center;gap:.7rem;margin-bottom:.65rem;flex-wrap:wrap;"><div><h2 style="font-size:.9rem;color:#245039;margin:0;">Students to promote</h2><p style="font-size:.75rem;color:#718078;margin:.2rem 0 0;">Uncheck any student who should remain in this class.</p></div><label style="font-size:.75rem;color:#52645a;"><input type="checkbox" onchange="togglePromotionStudents(this)" checked> Select all</label></div>
                <div style="overflow-x:auto;"><table class="promotion-table"><thead><tr><th></th><th>Admission No.</th><th>Student</th><th>Current class</th></tr></thead><tbody>
                    <?php foreach ($students as $student): ?><tr><td><input class="promotion-student" type="checkbox" name="student_ids[]" value="<?= (int)$student['id'] ?>" checked></td><td><?= htmlspecialchars($student['admission_number'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars(trim($student['first_name'].' '.($student['middle_name'] ?? '').' '.$student['last_name']), ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($source_class['grade_name'].' '.$source_class['stream_name'], ENT_QUOTES, 'UTF-8') ?></td></tr><?php endforeach; ?>
                </tbody></table></div>
                <button type="submit" <?= !$target_streams ? 'disabled' : '' ?> style="margin-top:.8rem;background:#087a48;color:white;border:0;border-radius:7px;padding:.62rem .9rem;font-weight:700;cursor:pointer;<?= !$target_streams ? 'opacity:.5;cursor:not-allowed;' : '' ?>">Promote selected students</button>
            </form>
        <?php else: ?>
            <div class="promotion-card" role="alert" style="color:#8a5a00;background:#fff8e7;">No active next grade is configured. Add the next grade before promoting this class.</div>
        <?php endif; ?>
    <?php endif; ?>
</main></div></div>
<script>
const promotionStreams = <?= json_encode($streams_map, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>;
const sourceGradePicker = document.getElementById('sourceGrade');
const sourceStreamPicker = document.getElementById('sourceStream');
function loadSourceStreams(selectedId = '') {
    sourceStreamPicker.innerHTML = '<option value="">Choose stream</option>';
    (promotionStreams[sourceGradePicker.value] || []).forEach(stream => {
        const option = document.createElement('option'); option.value=stream.id; option.textContent=stream.name;
        option.selected=String(stream.id)===String(selectedId); sourceStreamPicker.appendChild(option);
    });
}
sourceGradePicker.addEventListener('change', () => loadSourceStreams());
if (sourceGradePicker.value) loadSourceStreams(<?= (int)$stream_id ?>);
function togglePromotionStudents(master) { document.querySelectorAll('.promotion-student').forEach(box => box.checked=master.checked); }
</script>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
