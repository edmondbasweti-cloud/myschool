<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$e = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>
<style>
.scale-edit-page{width:100%;max-width:900px;margin:0 auto;color:#1f3328}.scale-edit-card{background:#fff;border:1px solid #dce8e0;border-radius:12px;overflow:hidden}.scale-edit-head{padding:1rem 1.2rem;border-bottom:1px solid #e6eee8}.scale-edit-head h1{margin:0;color:#087a48;font-size:1.35rem}.scale-edit-head p{margin:.35rem 0 0;color:#718078;font-size:.82rem}.scale-edit-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.9rem;padding:1.2rem}.scale-edit-field{display:flex;flex-direction:column;gap:.35rem;min-width:0}.scale-edit-field.wide{grid-column:1/-1}.scale-edit-field label{font-size:.76rem;font-weight:700;color:#46584d}.scale-edit-field input,.scale-edit-field select,.scale-edit-field textarea{width:100%;min-height:40px;padding:.58rem .68rem;border:1px solid #d6e2d9;border-radius:7px;font:inherit;font-size:.86rem}.scale-edit-field textarea{min-height:100px;resize:vertical}.scale-edit-check{display:flex;align-items:center;gap:.5rem;font-size:.82rem}.scale-edit-actions{grid-column:1/-1;display:flex;justify-content:flex-end;gap:.6rem;flex-wrap:wrap;margin-top:.2rem}.scale-edit-actions a,.scale-edit-actions button{display:inline-flex;align-items:center;justify-content:center;padding:.62rem .9rem;border:1px solid #d6e2d9;border-radius:7px;background:#fff;color:#355448;text-decoration:none;font-weight:700;cursor:pointer}.scale-edit-actions button{background:#087a48;border-color:#087a48;color:#fff}@media(max-width:600px){.page-wrap:has(.scale-edit-page) .page-content{padding:.75rem!important}.scale-edit-page{max-width:none}.scale-edit-form{grid-template-columns:1fr;padding:.9rem}.scale-edit-field.wide,.scale-edit-actions{grid-column:auto}.scale-edit-actions>*{flex:1}}
</style>
<div class="page-wrap"><div class="page-content" style="width:100%;">
    <main class="scale-edit-page">
        <section class="scale-edit-card">
            <header class="scale-edit-head"><h1>Edit grading scale</h1><p>Update the scale settings. Its grade ranges remain available from the scale detail page.</p></header>
            <form class="scale-edit-form" method="POST" action="/grading/scales/<?= (int)$scale['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token'] ?? '') ?>">
                <div class="scale-edit-field"><label for="scale-name">Scale name</label><input id="scale-name" name="name" maxlength="100" required value="<?= $e($scale['name']) ?>"></div>
                <div class="scale-edit-field"><label for="scale-type">Scale type</label><input id="scale-type" name="scale_type" maxlength="50" value="<?= $e($scale['scale_type'] ?? '') ?>" placeholder="CBC, Letter, Numeric"></div>
                <div class="scale-edit-field"><label for="grade-level">Grade level</label><input id="grade-level" name="grade_level" type="number" min="1" max="100" value="<?= $e($scale['grade_level'] ?? '') ?>" placeholder="Any level"></div>
                <div class="scale-edit-field"><label for="assessment-type">Assessment type</label><input id="assessment-type" name="assessment_type" maxlength="100" value="<?= $e($scale['assessment_type'] ?? '') ?>" placeholder="Overall, Exam, etc."></div>
                <div class="scale-edit-field"><label for="academic-year">Academic year</label><input id="academic-year" name="academic_year" maxlength="10" value="<?= $e($scale['academic_year'] ?? '') ?>" placeholder="e.g. 2026"></div>
                <div class="scale-edit-field wide"><label for="scale-description">Description</label><textarea id="scale-description" name="description" maxlength="5000"><?= $e($scale['description'] ?? '') ?></textarea></div>
                <div class="scale-edit-field wide"><label class="scale-edit-check"><input type="checkbox" name="is_active" value="1" <?= !empty($scale['is_active']) ? 'checked' : '' ?>> Active and available for grading</label></div>
                <div class="scale-edit-actions"><a href="/grading">Cancel</a><button type="submit">Save changes</button></div>
            </form>
        </section>
    </main>
</div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
