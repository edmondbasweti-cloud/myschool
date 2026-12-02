<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$e=static fn(mixed $value):string=>htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');
?>
<style>
.el-page{width:100%;max-width:1400px;margin:0 auto;color:#19392c}.el-head{display:flex;align-items:center;justify-content:space-between;gap:.8rem;flex-wrap:wrap;margin-bottom:1rem}.el-head h1{margin:0;color:#087a48;font-size:1.4rem}.el-head p{margin:.25rem 0 0;color:#718078;font-size:.8rem}.el-btn{display:inline-flex;align-items:center;justify-content:center;min-height:40px;padding:.55rem .8rem;border:1px solid #dce8e0;border-radius:8px;background:#fff;color:#315340;text-decoration:none;font-size:.76rem;font-weight:750}.el-btn.primary{background:#087a48;border-color:#087a48;color:#fff}.el-tools{display:flex;gap:.5rem;margin-bottom:.9rem}.el-search{flex:1;min-width:0;min-height:42px;padding:.6rem .7rem;border:1px solid #d9e5dd;border-radius:8px}.el-course-result{align-self:center;white-space:nowrap;color:#718078;font-size:.72rem}.el-cards{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.75rem}.el-course{display:flex;flex-direction:column;min-width:0;padding:1rem;background:#fff;border:1px solid #e1eae4;border-radius:11px}.el-course[hidden]{display:none!important}.el-course h2{margin:0;color:#203b2e;font-size:.95rem}.el-course p{margin:.4rem 0;color:#718078;font-size:.75rem;line-height:1.5}.el-course-meta{display:flex;gap:.35rem;flex-wrap:wrap;margin:.25rem 0 .8rem}.el-chip{padding:.2rem .5rem;border-radius:999px;background:#f0f6f2;color:#4c6657;font-size:.65rem;font-weight:700}.el-chip.published{background:#e8f6ed;color:#17683d}.el-chip.draft{background:#fff4df;color:#8a5a00}.el-course-foot{display:flex;align-items:center;justify-content:space-between;gap:.5rem;margin-top:auto;padding-top:.7rem;border-top:1px solid #edf2ee;color:#748178;font-size:.68rem}.el-empty{grid-column:1/-1;padding:2rem;text-align:center;color:#718078;background:#fff;border:1px dashed #dce7e0;border-radius:10px}@media(max-width:900px){.el-cards{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:600px){.el-page{padding:0 .7rem}.el-head h1{font-size:1.2rem}.el-head nav{display:flex;width:100%;gap:.4rem}.el-head nav .el-btn{flex:1}.el-cards{grid-template-columns:1fr}.el-tools{flex-wrap:wrap}.el-search{flex-basis:100%}.el-course-result{flex:1}.el-tools .el-btn{padding:.45rem .55rem}}
</style>
<div class="page-wrap"><div class="page-content"><main class="el-page">
    <header class="el-head"><div><h1>Courses</h1><p>Courses are scoped to existing class, stream, subject and academic-year assignments.</p></div><nav><a class="el-btn" href="/elearning">Dashboard</a><?php if ($canManage): ?><a class="el-btn primary" href="/elearning/courses/create">Create course</a><?php endif; ?></nav></header>
    <form class="el-tools" method="get" action="/elearning/courses"><input class="el-search" id="elCourseSearch" type="search" name="search" value="<?= $e($search) ?>" placeholder="Search course, subject or class" autocomplete="off" aria-label="Search courses"><span class="el-course-result" id="elCourseResultCount" aria-live="polite"><?= count($courses) ?> courses</span><button class="el-btn primary" type="submit">Search</button></form>
    <section class="el-cards">
        <?php if (!$courses): ?><div class="el-empty">No courses match your classes or search.</div><?php else: foreach ($courses as $course): ?>
            <article class="el-course" data-course-search="<?= $e(mb_strtolower(implode(' ', [(string)$course['title'],(string)$course['subject_name'],(string)$course['grade_name'],(string)$course['stream_name'],(string)$course['curriculum'],(string)$course['teacher_name']]))) ?>"><h2><?= $e($course['title']) ?></h2><p><?= $e($course['description'] ?: 'Structured lessons for this class and subject.') ?></p>
                <div class="el-course-meta"><span class="el-chip"><?= $e($course['curriculum']) ?></span><span class="el-chip"><?= $e($course['grade_name'].' '.$course['stream_name']) ?></span><span class="el-chip"><?= $e($course['subject_name']) ?></span><span class="el-chip <?= $course['is_published']?'published':'draft' ?>"><?= $course['is_published']?'Published':'Draft' ?></span></div>
                <div class="el-course-foot"><span><?= (int)$course['section_count'] ?> sections · <?= (int)$course['lesson_count'] ?> lessons · <?= (int)$course['learner_count'] ?> learners</span><a class="el-btn" href="/elearning/courses/<?= (int)$course['id'] ?>">Open course</a></div>
            </article>
        <?php endforeach; endif; ?>
    </section>
    <?php if ($courses): ?><p class="el-empty" id="elCourseNoResults" hidden>No courses match that search. Try another subject, class, or course name.</p><?php endif; ?>
</main></div></div>
<script>
(() => {
    const search = document.getElementById('elCourseSearch');
    const cards = Array.from(document.querySelectorAll('.el-course[data-course-search]'));
    const count = document.getElementById('elCourseResultCount');
    const empty = document.getElementById('elCourseNoResults');
    if (!search || cards.length === 0) return;
    search.addEventListener('input', () => {
        const query = search.value.trim().toLocaleLowerCase();
        let visible = 0;
        cards.forEach(card => {
            const matches = (card.dataset.courseSearch || '').includes(query);
            card.hidden = !matches;
            if (matches) visible++;
        });
        count.textContent = `${visible} ${visible === 1 ? 'course' : 'courses'}`;
        if (empty) empty.hidden = query === '' || visible > 0;
    });
})();
</script>
<?php $content=ob_get_clean();require BASE_PATH.'/views/layout/app.php'; ?>
