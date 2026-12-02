<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$e=static fn(mixed $value):string=>htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');
$formatBytes=static function(int $bytes):string{if($bytes>=1073741824)return number_format($bytes/1073741824,1).' GB';if($bytes>=1048576)return number_format($bytes/1048576,1).' MB';if($bytes>=1024)return number_format($bytes/1024,0).' KB';return $bytes.' B';};
$elearningBase=app_path('/elearning');
?>
<style>
.el-page{max-width:1500px;margin:0 auto;color:#19392c}.el-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:.75rem}.el-head h1{margin:0;color:#087a48;font-size:1.55rem}.el-head p{margin:.3rem 0 0;color:#718078;font-size:.84rem}.el-shortcuts{display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:1rem}.el-btn{display:inline-flex;align-items:center;justify-content:center;gap:.45rem;min-height:40px;padding:.55rem .85rem;border:1px solid #dce8e0;border-radius:8px;background:#fff;color:#315340;text-decoration:none;font-size:.78rem;font-weight:750}.el-btn svg{width:17px;height:17px;flex-shrink:0}.el-btn.primary{background:#087a48;border-color:#087a48;color:#fff}.el-stats{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:.75rem;margin-bottom:1rem}.el-stat,.el-panel{background:#fff;border:1px solid #e1eae4;border-radius:11px;box-shadow:0 2px 7px rgba(26,60,40,.035)}.el-stat{padding:1rem}.el-stat span{display:block;color:#718078;font-size:.73rem}.el-stat strong{display:block;margin-top:.35rem;color:#173b2b;font-size:1.5rem}.el-panel{padding:1rem}.el-panel h2{margin:0 0 .8rem;font-size:.95rem}.el-exam-panel{margin-bottom:1rem}.el-panel-head{display:flex;align-items:center;justify-content:space-between;gap:.7rem;flex-wrap:wrap}.el-panel-head h2{margin:0}.el-columns{display:grid;grid-template-columns:1.2fr .8fr;gap:.8rem}.el-list{display:grid;gap:.55rem}.el-row{display:flex;align-items:center;justify-content:space-between;gap:.7rem;padding:.7rem;border:1px solid #e9efeb;border-radius:8px}.el-row-main{min-width:0}.el-row strong{display:block;color:#263d30;font-size:.82rem}.el-row small{display:block;margin-top:3px;color:#77847b;font-size:.7rem}.el-row a{color:#087a48;text-decoration:none;font-size:.75rem;font-weight:750;white-space:nowrap}.el-empty{padding:1.2rem;text-align:center;color:#718078;font-size:.8rem;border:1px dashed #dce7e0;border-radius:8px}.el-status{display:inline-block;padding:.2rem .5rem;border-radius:999px;background:#e8f6ed;color:#17683d;font-size:.65rem;font-weight:750}.el-status.draft{background:#fff4df;color:#8a5a00}.el-start{display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:1rem;padding:1rem 1.1rem;border:1px solid #cfe5d6;border-radius:10px;background:#f2faf5}.el-start strong{display:block;margin-bottom:.25rem;color:#1b4a30;font-size:.86rem}.el-start p{margin:0;color:#617368;font-size:.76rem;line-height:1.5}.el-start .el-btn{flex:0 0 auto}@media(max-width:1000px){.el-stats{grid-template-columns:repeat(3,minmax(0,1fr))}}@media(max-width:800px){.el-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.el-columns{grid-template-columns:1fr}}@media(max-width:520px){.el-page{padding:0 .75rem}.el-head h1{font-size:1.25rem}.el-stats{gap:.5rem}.el-stat{padding:.7rem}.el-stat strong{font-size:1.25rem}.el-shortcuts{display:grid;grid-template-columns:1fr 1fr}.el-shortcuts .el-btn{width:100%;padding:.55rem .45rem}.el-start{align-items:stretch;flex-direction:column}.el-start .el-btn{width:100%}.el-panel-head{align-items:flex-start}.el-panel .el-row{align-items:flex-start}.el-panel .el-row>a{white-space:normal}}
.el-page{max-width:none;width:100%}.el-head{margin-bottom:.85rem}.el-head h1{font-size:1.7rem}.el-hero{display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:.85rem;padding:1.1rem 1.2rem;border:1px solid #cfe5d6;border-radius:12px;background:linear-gradient(115deg,#edf8f1,#fff 72%)}.el-hero-copy{min-width:0}.el-hero-copy strong{display:block;color:#1b4a30;font-size:1rem}.el-hero-copy p{margin:.25rem 0 0;color:#617368;font-size:.8rem;line-height:1.45}.el-quick-search{display:flex;align-items:center;flex:0 1 420px;gap:.55rem;flex-wrap:wrap}.el-quick-search input{width:100%;min-width:0;min-height:42px;padding:.6rem .75rem;border:1px solid #d5e3d9;border-radius:8px;background:#fff;font:inherit;font-size:.8rem}.el-quick-search span{color:#718078;font-size:.7rem;white-space:nowrap}.el-shortcuts{margin-bottom:.85rem}.el-course-picker{display:flex;align-items:center;gap:.4rem;min-height:40px;padding:0 .6rem;border:1px solid #dce8e0;border-radius:8px;background:#fff;color:#506258;font-size:.72rem;font-weight:750}.el-course-picker select{max-width:320px;min-width:120px;border:0;background:transparent;color:#315340;font:inherit;outline:none}.el-quick-grid{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(280px,.75fr);gap:.8rem;margin-bottom:.85rem;align-items:start}.el-quick-grid .el-panel{min-width:0;height:100%}.el-material-row{display:flex;align-items:center;gap:.7rem;padding:.65rem;border:1px solid #e9efeb;border-radius:9px}.el-material-icon{display:grid;place-items:center;flex:0 0 38px;width:38px;height:38px;border-radius:9px;background:#edf6f0;color:#087a48;font-size:.62rem;font-weight:800;text-transform:uppercase}.el-material-main{flex:1;min-width:0}.el-material-main strong{display:block;color:#263d30;font-size:.8rem;overflow-wrap:anywhere}.el-material-main small{display:block;margin-top:.18rem;color:#77847b;font-size:.68rem;line-height:1.4;overflow-wrap:anywhere}.el-material-actions{display:flex;align-items:center;gap:.4rem;flex:0 0 auto}.el-material-actions a{color:#087a48;text-decoration:none;font-size:.73rem;font-weight:750;white-space:nowrap}.el-panel-heading{display:flex;align-items:center;justify-content:space-between;gap:.6rem;margin-bottom:.65rem}.el-panel-heading h2{margin:0}.el-panel-heading>a{color:#087a48;text-decoration:none;font-size:.73rem;font-weight:750;white-space:nowrap}.el-course-row .el-row{background:#fff}.el-section-title{margin:1rem 0 .55rem;color:#203b2e;font-size:1rem}.el-search-empty{margin:.6rem 0;padding:.65rem .8rem;border:1px dashed #dce7e0;border-radius:8px;color:#718078;font-size:.76rem;text-align:center}.el-live-search-item[hidden]{display:none!important}@media(max-width:850px){.el-quick-grid{grid-template-columns:1fr}}@media(max-width:600px){.el-page{padding:0 .5rem}.el-head h1{font-size:1.35rem}.el-hero{align-items:stretch;flex-direction:column;padding:.85rem}.el-quick-search{flex:initial;width:100%}.el-quick-search span{width:100%}.el-course-picker{width:100%;justify-content:space-between}.el-course-picker select{max-width:none;flex:1;min-width:0}.el-shortcuts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.4rem}.el-shortcuts .el-btn{width:100%;padding:.5rem .35rem;font-size:.71rem}.el-material-row{align-items:flex-start;flex-wrap:wrap;padding:.55rem}.el-material-icon{flex-basis:34px;width:34px;height:34px}.el-material-main{flex-basis:calc(100% - 50px)}.el-material-actions{margin-left:42px}.el-panel{padding:.75rem}.el-panel .el-row{align-items:flex-start}.el-panel .el-row>a{white-space:normal}}
</style>
<div class="page-wrap"><div class="page-content"><main class="el-page">
    <header class="el-head"><div><h1>eLearning</h1><p>Courses and teacher-led lessons connected to your existing classes and subjects.</p></div></header>
    <section class="el-hero" aria-label="Find learning materials">
        <div class="el-hero-copy"><strong>Pick up where you left off</strong><p>Search recent materials, lessons, and courses, or choose an action below.</p></div>
        <div class="el-quick-search"><input type="search" id="elLiveSearch" aria-label="Search learning materials, lessons, and courses" placeholder="Start typing to search"><span id="elSearchCount" aria-live="polite"><?= count($recentMaterials)+count($recentLessons)+count($courses) ?> recent items</span></div>
    </section>
    <nav class="el-shortcuts" aria-label="Learning shortcuts">
        <a class="el-btn" href="/elearning/courses"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5.5A2.5 2.5 0 016.5 3H20v17H6.5A2.5 2.5 0 014 17.5v-12zM4 17.5A2.5 2.5 0 016.5 15H20M8 7h8m-8 4h5"/></svg>Browse courses</a>
        <?php if ($canManage): ?>
            <?php if ($actionCourses): ?>
                <label class="el-course-picker">Course
                    <select id="elActionCourse" aria-label="Choose a course for an action">
                        <?php foreach ($actionCourses as $index => $course): ?><option value="<?= (int)$course['id'] ?>" data-lesson-id="<?= (int)($course['first_lesson_id'] ?? 0) ?>" <?= $index === 0 ? 'selected' : '' ?>><?= $e($course['title'].' · '.$course['subject_name'].' · '.$course['grade_name'].' '.$course['stream_name']) ?></option><?php endforeach; ?>
                    </select>
                </label>
                <a class="el-btn primary" id="elUploadMaterialsAction" href="<?= $e($elearningBase.'/courses/'.(int)$actionCourses[0]['id']) ?><?= !empty($actionCourses[0]['first_lesson_id']) ? '#lesson-material-upload-'.(int)$actionCourses[0]['first_lesson_id'] : '' ?>">Upload reading materials</a>
                <a class="el-btn" id="elAddTestAction" href="<?= $e($elearningBase.'/courses/'.(int)$actionCourses[0]['id'].'/exams/create') ?>">Add online test</a>
            <?php else: ?>
                <a class="el-btn primary" href="/elearning/courses/create">Create your first course</a>
            <?php endif; ?>
        <?php elseif ($canTakeExams): ?>
            <a class="el-btn primary" href="#dashboard-online-exams">Online tests</a>
        <?php endif; ?>
        <a class="el-btn" href="/timetable"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 3v4m8-4v4M4 9h16M5 5h14a1 1 0 011 1v13a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1zM8 13h3m-3 4h3"/></svg>Timetable</a>
    </nav>
    <div class="el-quick-grid">
        <section class="el-panel" aria-labelledby="quick-materials-heading">
            <div class="el-panel-heading"><h2 id="quick-materials-heading">Recently shared materials</h2><a href="/elearning/courses">Browse courses</a></div>
            <div class="el-list">
                <?php if (!$recentMaterials): ?><div class="el-empty">No learning materials are available in your classes yet.</div><?php else: foreach ($recentMaterials as $material): ?>
                    <article class="el-material-row el-live-search-item" data-search="<?= $e(mb_strtolower(implode(' ', [(string)$material['display_name'],(string)$material['course_title'],(string)$material['lesson_title'],(string)$material['subject_name'],(string)$material['grade_name'],(string)$material['stream_name']]))) ?>">
                        <span class="el-material-icon" aria-hidden="true"><?= $e(strtoupper(substr((string)$material['media_type'], 0, 3))) ?></span>
                        <div class="el-material-main"><strong><?= $e($material['display_name']) ?></strong><small><?= $e($material['course_title']) ?> · <?= $e($material['lesson_title']) ?><br><?= $e($material['subject_name']) ?> · <?= $e($material['grade_name'].' '.$material['stream_name']) ?> · <?= $e($formatBytes((int)$material['file_size'])) ?></small></div>
                        <div class="el-material-actions"><a href="/elearning/materials/<?= (int)$material['id'] ?>" target="_blank" rel="noopener">Open</a><a href="/elearning/materials/<?= (int)$material['id'] ?>?download=1">Download</a></div>
                    </article>
                <?php endforeach; endif; ?>
            </div>
        </section>
        <section class="el-panel" aria-labelledby="continue-learning-heading">
            <div class="el-panel-heading"><h2 id="continue-learning-heading">Continue learning</h2><a href="/elearning/courses">All courses</a></div>
            <div class="el-list">
                <?php if (!$recentLessons): ?><div class="el-empty">No lessons are available in your learning scope yet.</div><?php else: foreach ($recentLessons as $lesson): ?>
                    <div class="el-row el-live-search-item" data-search="<?= $e(mb_strtolower(implode(' ', [(string)$lesson['title'],(string)$lesson['course_title'],(string)$lesson['subject_name'],(string)$lesson['grade_name'],(string)$lesson['stream_name']]))) ?>"><div class="el-row-main"><strong><?= $e($lesson['title']) ?></strong><small><?= $e($lesson['course_title']) ?> · <?= $e($lesson['subject_name']) ?> · <?= $e($lesson['grade_name'].' '.$lesson['stream_name']) ?></small></div><a href="/elearning/courses/<?= (int)$lesson['course_id'] ?>">Open</a></div>
                <?php endforeach; endif; ?>
            </div>
        </section>
    </div>
    <?php if ($canManage && (int)$stats['courses']===0): ?><section class="el-start"><div><strong>Start by creating a course for an existing class</strong><p>Add a section and lesson, upload documents, audio, or video beside the lesson, then publish both the course and lesson for learners. Upload controls appear after a lesson is added.</p></div><a class="el-btn primary" href="/elearning/courses/create">Create first course</a></section><?php endif; ?>
    <section class="el-stats" aria-label="eLearning summary">
        <article class="el-stat"><span>Courses</span><strong><?= number_format((int)$stats['courses']) ?></strong></article>
        <article class="el-stat"><span>Published courses</span><strong><?= number_format((int)$stats['published_courses']) ?></strong></article>
        <article class="el-stat"><span>Lessons</span><strong><?= number_format((int)$stats['lessons']) ?></strong></article>
        <article class="el-stat"><span>Enrolled learners</span><strong><?= number_format((int)$stats['learners']) ?></strong></article>
        <article class="el-stat"><span>Active teachers</span><strong><?= number_format((int)$stats['active_teachers']) ?></strong></article>
    </section>
    <?php if ($canManage || $canTakeExams): ?><section class="el-panel el-exam-panel" aria-labelledby="dashboard-online-exams">
        <div class="el-panel-head"><h2 id="dashboard-online-exams">Online exams</h2><?php if ($canManage && $courses): ?><a class="el-btn" href="/elearning/courses/<?= (int)$courses[0]['id'] ?>/exams/create">Create exam</a><?php endif; ?></div>
        <div class="el-list" style="margin-top:.65rem">
            <?php if (!$onlineExams): ?><div class="el-empty">No online exams are available yet. Open a course to create an auto-marked exam.</div><?php else: foreach ($onlineExams as $exam): ?>
                <div class="el-row"><div class="el-row-main"><strong><?= $e($exam['title']) ?></strong><small><?= $e($exam['course_title']) ?> · <?= (int)$exam['question_count'] ?> questions<?php if ($exam['attempt_status'] === 'Submitted'): ?> · <?= number_format((float)$exam['percentage'], 1) ?>%<?php elseif ($exam['attempt_status'] === 'InProgress'): ?> · In progress<?php endif; ?></small></div><a href="/elearning/exams/<?= (int)$exam['id'] ?>"><?= $canManage ? 'Results' : ($exam['attempt_status'] === 'Submitted' ? 'View result' : ($exam['attempt_status'] === 'InProgress' ? 'Continue attempt' : 'Attempt exam')) ?></a></div>
            <?php endforeach; endif; ?>
        </div>
    </section><?php endif; ?>
    <section class="el-panel">
        <div class="el-panel-heading"><h2>Your courses</h2><a href="/elearning/courses">See all courses</a></div>
        <div class="el-list el-course-row">
            <?php if (!$courses): ?><div class="el-empty">No courses in your scope yet.<?php if ($canManage): ?> <a href="/elearning/courses/create">Create the first course</a>.<?php endif; ?></div><?php else: foreach ($courses as $course): ?>
                <div class="el-row el-live-search-item" data-search="<?= $e(mb_strtolower(implode(' ', [(string)$course['title'],(string)$course['subject_name'],(string)$course['grade_name'],(string)$course['stream_name']]))) ?>"><div class="el-row-main"><strong><?= $e($course['title']) ?></strong><small><?= $e($course['subject_name']) ?> · <?= $e($course['grade_name'].' '.$course['stream_name']) ?></small></div><a href="/elearning/courses/<?= (int)$course['id'] ?>">Open</a></div>
            <?php endforeach; endif; ?>
        </div>
    </section>
    <p class="el-search-empty" id="elSearchEmpty" hidden>No recent materials, lessons, or courses match. <a href="/elearning/courses">Browse all courses</a>.</p>
</main></div></div>
<script>
(() => {
    const search = document.getElementById('elLiveSearch');
    const items = Array.from(document.querySelectorAll('.el-live-search-item'));
    const count = document.getElementById('elSearchCount');
    const empty = document.getElementById('elSearchEmpty');
    search?.addEventListener('input', () => {
        const query = search.value.trim().toLocaleLowerCase();
        let visible = 0;
        items.forEach(item => {
            const matches = (item.dataset.search || '').includes(query);
            item.hidden = !matches;
            if (matches) visible++;
        });
        count.textContent = `${visible} recent ${visible === 1 ? 'item' : 'items'}`;
        empty.hidden = query === '' || visible > 0;
    });

    const picker = document.getElementById('elActionCourse');
    const upload = document.getElementById('elUploadMaterialsAction');
    const test = document.getElementById('elAddTestAction');
    if (!picker || !upload || !test) return;
    const base = <?= json_encode($elearningBase, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const updateActions = () => {
        const option = picker.selectedOptions[0];
        const coursePath = `${base}/courses/${encodeURIComponent(picker.value)}`;
        const lessonId = option?.dataset.lessonId;
        upload.href = coursePath + (lessonId && lessonId !== '0' ? `#lesson-material-upload-${lessonId}` : '');
        test.href = `${coursePath}/exams/create`;
    };
    picker.addEventListener('change', updateActions);
})();
</script>
<?php $content=ob_get_clean();require BASE_PATH.'/views/layout/app.php'; ?>
