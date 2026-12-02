<?php ob_start(); require BASE_PATH . '/views/layout/sidebar.php'; ?>
<style>
    .assessment-create{max-width:1040px;margin:auto;color:#1d3528}
    .assessment-create h1{font-size:1.55rem;color:#173c2a;margin:.35rem 0}
    .assessment-create p{font-size:.86rem;color:#748178;margin:.25rem 0}
    .assessment-card{background:#fff;border:1px solid #e0eae3;border-radius:13px;padding:1.25rem;margin-bottom:1rem}
    .assessment-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.9rem}
    .assessment-field label{display:block;font-size:.77rem;font-weight:700;color:#4e6155;margin-bottom:.35rem}
    .assessment-field input,.assessment-field select,.assessment-field textarea{width:100%;padding:.65rem .75rem;border:1px solid #d6e1d9;border-radius:8px;background:#fff;color:#26392e;font-size:.85rem}
    .assessment-field select[multiple]{min-height:200px}
    .assessment-field small{display:block;color:#839087;font-size:.72rem;margin-top:.3rem;line-height:1.4}
    .assessment-alert{background:#eff8f2;border:1px solid #d2e9da;border-radius:9px;padding:.8rem .9rem;color:#356349;font-size:.8rem;line-height:1.5;margin-bottom:1rem}
    .assessment-error{background:#fff1f0;border:1px solid #ffd5d1;border-radius:8px;color:#a23326;padding:.75rem 1rem;margin-bottom:1rem;font-size:.84rem}
    @media(max-width:650px){.assessment-grid{grid-template-columns:1fr}}
</style>
<div class="page-wrap"><div class="page-content" style="width:100%;"><main class="assessment-create">
    <div style="margin-bottom:1rem"><a href="/assessments" style="font-size:.82rem;color:#087a48;text-decoration:none">&larr; Assessments</a><h1>Create assessment</h1><p>Set up an assessment for selected classes and subjects. Maximum marks are set later on each subject mark sheet.</p></div>
    <?php if (!empty($_SESSION['error'])): ?><div class="assessment-error" role="alert"><?= htmlspecialchars((string)$_SESSION['error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error']); ?></div><?php endif; ?>
    <div class="assessment-alert"><strong>Maximum marks are not set here.</strong> Each teacher configures the maximum for their subject when recording marks, so one assessment can use different maximums for different subjects.</div>
    <form method="POST" action="/assessments">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        <section class="assessment-card">
            <h2 style="font-size:.95rem;color:#1e4931;margin:0 0 1rem">Assessment details</h2>
            <div class="assessment-grid">
                <div class="assessment-field" style="grid-column:1/-1"><label for="title">Assessment name *</label><input id="title" name="title" required maxlength="255" placeholder="e.g. Term 2 Mid-Term Assessment"></div>
                <div class="assessment-field"><label for="academic_year">Academic year *</label><input id="academic_year" type="number" min="2020" max="2100" name="academic_year" value="<?= htmlspecialchars($academic_year, ENT_QUOTES, 'UTF-8') ?>" required></div>
                <div class="assessment-field"><label for="term">Term *</label><select id="term" name="term" required><option value="1">Term 1</option><option value="2">Term 2</option><option value="3">Term 3</option></select></div>
                <div class="assessment-field"><label for="assessment_type_id">Assessment type *</label><select id="assessment_type_id" name="assessment_type_id" required><option value="">Select type</option><?php foreach ($assessment_types as $type): ?><option value="<?= (int)$type['id'] ?>"><?= htmlspecialchars($type['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
                <div class="assessment-field"><label for="assessment_date">Assessment date</label><input id="assessment_date" type="date" name="assessment_date" value="<?= date('Y-m-d') ?>"></div>
                <div class="assessment-field"><label for="due_date">Due date</label><input id="due_date" type="date" name="due_date"></div>
                <div class="assessment-field"><label for="grading_scale_id">Grading scale</label><select id="grading_scale_id" name="grading_scale_id"><option value="0">Choose automatically by grade</option><?php foreach ($grading_scales as $scale): ?><option value="<?= (int)$scale['id'] ?>"><?= htmlspecialchars($scale['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select><small>Automatic selection uses the configured scale for each grade where available.</small></div>
                <div class="assessment-field" style="grid-column:1/-1"><label for="description">Instructions or notes</label><textarea id="description" name="description" rows="3" placeholder="Optional instructions for teachers"></textarea></div>
            </div>
        </section>
        <?php foreach ($sections as $section): ?><input type="hidden" name="stream_ids[]" value="<?= (int)$section['stream_id'] ?>"><?php endforeach; ?>

        <section class="assessment-card">
            <h2 style="font-size:.95rem;color:#1e4931;margin:0 0 .35rem">Subjects *</h2>
            <div style="display:flex;gap:1.1rem;flex-wrap:wrap;margin:.5rem 0 .8rem;font-size:.82rem;color:#42574a">
                <label><input type="radio" name="subject_mode" value="all" checked onchange="toggleSubjects()"> All available subjects</label>
                <label><input type="radio" name="subject_mode" value="selected" onchange="toggleSubjects()"> Select subjects</label>
            </div>
            <div class="assessment-field" id="subjectPicker" style="display:none"><label for="subject_ids">Choose subjects</label>
                <select id="subject_ids" name="subject_ids[]" multiple><?php foreach ($subjects as $subject): ?><option value="<?= (int)$subject['id'] ?>"><?= htmlspecialchars(($subject['department'] ? $subject['department'].' · ' : '').$subject['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select>
                <small>Use Ctrl (Windows) or Command (Mac) to select more than one.</small>
            </div>
            <p style="margin-top:.7rem"><?= count($subjects) ?> active subjects are available.</p>
        </section>

        <div style="display:flex;justify-content:flex-end;gap:.6rem;flex-wrap:wrap"><a href="/assessments" style="padding:.65rem 1rem;border:1px solid #d5e1d9;border-radius:8px;color:#506257;font-size:.84rem">Cancel</a><button type="submit" style="background:#087a48;border:0;border-radius:8px;color:white;padding:.68rem 1rem;font-weight:700;font-size:.84rem;cursor:pointer">Create assessment</button></div>
    </form>
</main></div></div>
<script>
function toggleSubjects() {
    const allSubjects = document.querySelector('input[name="subject_mode"]:checked').value === 'all';
    const picker = document.getElementById('subjectPicker');
    const select = document.getElementById('subject_ids');
    picker.style.display = allSubjects ? 'none' : 'block';
    select.required = !allSubjects;
}
toggleSubjects();
</script>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
