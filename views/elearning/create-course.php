<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$e=static fn(mixed $value):string=>htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');
?>
<style>
.el-form-page{max-width:820px;margin:0 auto;color:#19392c}.el-form-head{margin-bottom:1rem}.el-form-head h1{margin:0;color:#087a48;font-size:1.4rem}.el-form-head p{margin:.3rem 0 0;color:#718078;font-size:.8rem}.el-form-card{padding:clamp(1rem,3vw,1.5rem);background:#fff;border:1px solid #e1eae4;border-radius:11px}.el-form{display:grid;grid-template-columns:1fr 1fr;gap:.8rem}.el-form label{display:grid;gap:.35rem;color:#4d6255;font-size:.73rem;font-weight:750}.el-form input,.el-form select,.el-form textarea{width:100%;min-height:42px;padding:.6rem .7rem;border:1px solid #d8e4dc;border-radius:8px;background:#fff;color:#203b2e;font:inherit}.el-form textarea{min-height:110px;resize:vertical}.el-span{grid-column:1/-1}.el-form-actions{display:flex;gap:.5rem;align-items:center}.el-btn{display:inline-flex;align-items:center;justify-content:center;min-height:42px;padding:.6rem .9rem;border:1px solid #dce8e0;border-radius:8px;background:#fff;color:#315340;text-decoration:none;font-size:.78rem;font-weight:750;cursor:pointer}.el-btn.primary{background:#087a48;border-color:#087a48;color:#fff}.el-alert{margin-bottom:.8rem;padding:.7rem .85rem;border-radius:8px;font-size:.8rem}.el-alert.error{background:#fff0ef;color:#a12c23}@media(max-width:600px){.el-form-page{padding:0 .7rem}.el-form-head h1{font-size:1.2rem}.el-form{grid-template-columns:1fr}.el-span{grid-column:auto}.el-form-actions>*{flex:1}}
</style>
<div class="page-wrap"><div class="page-content"><main class="el-form-page">
    <header class="el-form-head"><h1>Create course</h1><p>Choose your class and give the course a title. Add strands and learning materials next.</p></header>
    <?php if (is_array($flash ?? null)): ?><div class="el-alert <?= $e($flash['type']) ?>" role="alert"><?= $e($flash['text']) ?></div><?php endif; ?>
    <section class="el-form-card">
        <?php if (!$classes): ?><p>No class assignments are available for your account. Ask an administrator to assign the class and subject first.</p>
        <?php else: ?><form class="el-form" method="post" action="/elearning/courses">
            <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token'] ?? '') ?>">
            <label class="el-span">Course title<input type="text" name="title" maxlength="180" required placeholder="e.g. Grade 7 Mathematics – Term 1"></label>
            <label>Class / subject<select name="class_id" required><option value="">Choose assigned class</option><?php foreach ($classes as $class): ?><option value="<?= (int)$class['id'] ?>"><?= $e($class['grade_name'].' '.$class['stream_name'].' · '.$class['subject_name'].' · '.$class['academic_year']) ?></option><?php endforeach; ?></select></label>
            <label>Curriculum<select name="curriculum"><option value="CBE">CBC / CBE</option><option value="8-4-4">8-4-4</option><option value="Other">Other</option></select></label>
            <div class="el-span el-form-actions"><button class="el-btn primary" type="submit">Create course</button><a class="el-btn" href="/elearning/courses">Cancel</a></div>
        </form><?php endif; ?>
    </section>
</main></div></div>
<?php $content=ob_get_clean();require BASE_PATH.'/views/layout/app.php'; ?>
