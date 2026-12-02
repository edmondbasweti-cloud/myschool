<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$groups = [];
foreach ($classDirectory as $entry) {
    $gradeKey = (int)$entry['grade_id'];
    if (!isset($groups[$gradeKey])) {
        $groups[$gradeKey] = [
            'name' => $entry['grade_name'],
            'streams' => [],
        ];
    }
    $groups[$gradeKey]['streams'][] = $entry;
}
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>
<style>
    .class-directory{max-width:1440px;margin:0 auto;color:#19392c}
    .class-directory-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:1rem}
    .class-directory-head h1{margin:0;color:#17382a;font-size:1.5rem}
    .class-directory-head p{margin:.35rem 0 0;color:#718078;font-size:.84rem}
    .class-directory-actions{display:flex;gap:.5rem;flex-wrap:wrap}
    .class-directory-button{display:inline-flex;align-items:center;justify-content:center;padding:.58rem .85rem;border:1px solid #dce8e0;border-radius:8px;background:#fff;color:#315340;text-decoration:none;font-size:.8rem;font-weight:700}
    .class-directory-button.primary{background:#087a48;border-color:#087a48;color:#fff}
    .grade-group{margin-bottom:.8rem;border:1px solid #e1ebe4;border-radius:11px;background:#fff;overflow:hidden}
    .grade-group-head{display:flex;justify-content:space-between;align-items:center;gap:.75rem;padding:.78rem 1rem;background:#f4faf6;border-bottom:1px solid #e5eee8}
    .grade-group-head h2{margin:0;color:#1d4930;font-size:.95rem}
    .grade-group-head span{color:#748178;font-size:.72rem}
    .stream-table-wrap{overflow-x:auto}
    .stream-table{width:100%;border-collapse:collapse;min-width:900px}
    .stream-table th{padding:.62rem .85rem;background:#fff;text-align:left;color:#708077;font-size:.66rem;text-transform:uppercase;letter-spacing:.04em}
    .stream-table td{padding:.68rem .85rem;border-top:1px solid #edf2ee;color:#42564a;font-size:.8rem}
    .stream-table td:last-child,.stream-table th:last-child{text-align:right}
    .stream-actions{display:flex;gap:.35rem;flex-wrap:wrap;justify-content:flex-end}
    .stream-action{display:inline-flex;align-items:center;justify-content:center;padding:.38rem .55rem;border:1px solid #dce8e0;border-radius:7px;background:#fff;color:#315340;text-decoration:none;font-size:.7rem;font-weight:700;white-space:nowrap}
    .stream-action:hover{background:#f1f8f3;border-color:#b8d5c2}
    .stream-action.primary{background:#087a48;border-color:#087a48;color:#fff}
    .stream-name{font-weight:700;color:#284b37!important}
    .class-teacher-empty{color:#8b978f!important;font-style:italic}
    .capacity-value{font-weight:700;color:#214a32!important;white-space:nowrap}
    .capacity-bar{width:100%;min-width:90px;height:6px;margin-top:.32rem;border-radius:9px;background:#eaf1ec;overflow:hidden}
    .capacity-bar span{display:block;height:100%;border-radius:inherit;background:#44a36a}
    .directory-empty{padding:2rem;text-align:center;color:#78867e;font-size:.85rem}
    @media(max-width:650px){.class-directory-head h1{font-size:1.3rem}.class-directory-actions{display:grid;grid-template-columns:1fr 1fr;width:100%}.class-directory-button{min-width:0;padding:.55rem .4rem;font-size:.72rem;text-align:center}.stream-table-wrap{overflow:visible;padding:.5rem}.stream-table{display:block;min-width:0}.stream-table thead{display:none}.stream-table tbody{display:grid;gap:.6rem}.stream-table tbody tr{display:grid;grid-template-columns:1fr 1fr;border:1px solid #dce8e0;border-radius:9px;overflow:hidden;background:#fff}.stream-table td{display:flex;flex-direction:column;gap:.2rem;min-width:0;padding:.6rem .65rem!important;font-size:.78rem!important;overflow-wrap:anywhere}.stream-table td::before{content:attr(data-label);font-size:.61rem;font-weight:750;letter-spacing:.04em;text-transform:uppercase;color:#718078}.stream-table td:first-child,.stream-table td:nth-child(2),.stream-table td:last-child{grid-column:1/-1}.stream-table td:first-child{background:#f2faf5;font-size:.87rem!important;border-bottom:1px solid #e4eee7}.stream-table td:last-child{border-top:1px solid #edf2ee}.stream-actions{display:grid;grid-template-columns:1fr 1fr;justify-content:stretch}.stream-action{white-space:normal;text-align:center;padding:.45rem .35rem}.capacity-bar{min-width:0}}
</style>
<div class="page-wrap"><div class="page-content" style="width:100%;">
    <main class="class-directory">
        <header class="class-directory-head">
            <div><h1>Grades and Streams</h1><p>Class teacher and student capacity by grade and stream.</p></div>
            <nav class="class-directory-actions" aria-label="Class actions">
                <a class="class-directory-button" href="/classes/teachers">Teachers &amp; classes</a>
                <a class="class-directory-button" href="/classes/teachers?print=1">Print teachers &amp; classes</a>
                <a class="class-directory-button" href="/classes/streams">Manage Streams</a>
                <a class="class-directory-button primary" href="/classes/create">Add Class</a>
            </nav>
        </header>

        <?php if (!$groups): ?>
            <section class="grade-group directory-empty">No active grades found. Add grades before creating streams.</section>
        <?php else: foreach ($groups as $group): ?>
            <section class="grade-group">
                <header class="grade-group-head"><h2><?= $escape($group['name']) ?></h2><span><?= count(array_filter($group['streams'], static fn(array $stream): bool => !empty($stream['stream_id']))) ?> stream(s)</span></header>
                <div class="stream-table-wrap"><table class="stream-table">
                    <thead><tr><th>Stream</th><th>Class teacher</th><th>Enrolled students</th><th>Capacity</th><th style="text-align:right">Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($group['streams'] as $stream):
                        $capacity = max(0, (int)($stream['capacity'] ?? 0));
                        $enrolled = (int)($stream['student_count'] ?? 0);
                        $fill = $capacity > 0 ? min(100, (int)round($enrolled / $capacity * 100)) : 0;
                        $teacherName = trim(($stream['teacher_first_name'] ?? '') . ' ' . ($stream['teacher_last_name'] ?? ''));
                    ?>
                        <tr>
                            <td class="stream-name" data-label="Stream"><?= $escape($stream['stream_name'] ?? 'No streams configured') ?></td>
                            <td data-label="Class teacher" class="<?= $teacherName === '' ? 'class-teacher-empty' : '' ?>"><?= $escape($teacherName !== '' ? $teacherName : 'Not assigned') ?></td>
                            <td data-label="Enrolled students"><?= number_format($enrolled) ?></td>
                            <td data-label="Capacity"><span class="capacity-value"><?= $capacity > 0 ? number_format($capacity) : '—' ?></span><?php if ($capacity > 0): ?><div class="capacity-bar" aria-label="<?= $fill ?>% capacity used"><span style="width:<?= $fill ?>%"></span></div><?php endif; ?></td>
                            <td data-label="Actions"><div class="stream-actions"><?php if (!empty($stream['stream_id'])): ?>
                                <a class="stream-action primary" href="/classes/streams/<?= (int)$stream['stream_id'] ?>/students">View students</a>
                                <a class="stream-action" href="/classes/streams/<?= (int)$stream['stream_id'] ?>/students?print=1">Print list</a>
                                <a class="stream-action" href="/finance/fees?grade_id=<?= (int)$stream['grade_id'] ?>&amp;stream_id=<?= (int)$stream['stream_id'] ?>#add-fee-structure">Manage fee</a>
                                <a class="stream-action" href="<?= !empty($stream['teacher_profile_id']) ? '/teachers/' . (int)$stream['teacher_profile_id'] : '/teachers' ?>"><?= !empty($stream['teacher_profile_id']) ? 'Teacher profile' : 'Assign teacher' ?></a>
                            <?php else: ?><a class="stream-action" href="/classes/streams">Create stream</a><?php endif; ?></div></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            </section>
        <?php endforeach; endif; ?>
    </main>
</div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
