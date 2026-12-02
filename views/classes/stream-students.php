<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$className = trim($stream['grade_name'] . ' ' . $stream['stream_name']);
$teacherName = trim(($stream['teacher_first_name'] ?? '') . ' ' . ($stream['teacher_last_name'] ?? ''));
?>
<style>
    .stream-roster{max-width:1080px;margin:0 auto;color:#1f382b}
    .stream-roster-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:1rem}
    .stream-roster-head h1{font-size:1.45rem;color:#173c2a;margin:0}.stream-roster-head p{font-size:.82rem;color:#718078;margin:.35rem 0 0}
    .stream-roster-actions{display:flex;gap:.45rem;flex-wrap:wrap}.stream-roster-button{display:inline-flex;padding:.55rem .8rem;border:1px solid #dce8e0;border-radius:8px;background:#fff;color:#315340;text-decoration:none;font-size:.78rem;font-weight:700;cursor:pointer}.stream-roster-button.primary{background:#087a48;color:#fff;border-color:#087a48}
    .stream-roster-card{background:#fff;border:1px solid #e1ebe4;border-radius:11px;overflow:hidden}.stream-roster-meta{display:flex;gap:1.5rem;flex-wrap:wrap;padding:.85rem 1rem;background:#f5faf6;border-bottom:1px solid #e6eee8;font-size:.78rem;color:#52665a}.stream-roster-meta strong{color:#1d4930}
    .stream-roster-table{width:100%;border-collapse:collapse}.stream-roster-table th{background:#fff;padding:.68rem .85rem;text-align:left;color:#718078;font-size:.68rem;text-transform:uppercase;letter-spacing:.04em}.stream-roster-table td{padding:.68rem .85rem;border-top:1px solid #edf2ee;font-size:.82rem;color:#394e41}.stream-roster-table tbody tr:nth-child(even){background:#fbfdfb}.stream-roster-table th:first-child,.stream-roster-table td:first-child{width:52px;text-align:center}.roster-empty{text-align:center;padding:2rem;color:#79877f}
    @media print{@page{size:portrait;margin:16mm 14mm}.stream-roster{max-width:none;margin:0}.stream-roster-head>a,.stream-roster-actions{display:none!important}.stream-roster-head{margin:0 0 10px}.stream-roster-head h1{font-size:16pt;color:#111}.stream-roster-head p{color:#333}.stream-roster-card{border:0;border-radius:0}.stream-roster-meta{padding:6px 0;background:#fff;border-bottom:1px solid #777}.stream-roster-table{width:100%;border-collapse:collapse}.stream-roster-table th,.stream-roster-table td{border:1px solid #777;padding:6px;color:#111;font-size:9pt}.stream-roster-table th{background:#eee}}
</style>
<div class="page-wrap"><div class="page-content" style="width:100%;"><main class="stream-roster">
    <header class="stream-roster-head">
        <div><a href="/classes" style="display:inline-block;margin-bottom:.55rem;color:#087a48;text-decoration:none;font-size:.8rem;font-weight:700">&larr; Grades and streams</a><h1><?= $escape($className) ?> Class List</h1><p>Academic year <?= date('Y') ?></p></div>
        <nav class="stream-roster-actions"><a class="stream-roster-button" href="/students?grade=<?= (int)$stream['grade_id'] ?>&amp;stream=<?= (int)$stream['stream_id'] ?>">Open student records</a><button class="stream-roster-button primary" type="button" onclick="window.print()">Print class list</button></nav>
    </header>
    <section class="stream-roster-card">
        <div class="stream-roster-meta"><span>Class teacher: <strong><?= $escape($teacherName !== '' ? $teacherName : 'Not assigned') ?></strong></span><span>Students: <strong><?= count($students) ?></strong></span><span>Capacity: <strong><?= (int)($stream['capacity'] ?? 0) ?></strong></span></div>
        <table class="stream-roster-table"><thead><tr><th>#</th><th>Admission No.</th><th>Student name</th><th>Gender</th></tr></thead><tbody>
            <?php if (!$students): ?><tr><td colspan="4" class="roster-empty">No active students are enrolled in this stream.</td></tr><?php else: foreach ($students as $index => $student): ?>
                <tr><td><?= $index + 1 ?></td><td><?= $escape($student['admission_number']) ?></td><td><?= $escape(trim($student['first_name'] . ' ' . ($student['middle_name'] ?? '') . ' ' . $student['last_name'])) ?></td><td><?= $escape($student['gender'] ?? '—') ?></td></tr>
            <?php endforeach; endif; ?>
        </tbody></table>
    </section>
</main></div></div>
<?php if (($_GET['print'] ?? '') === '1'): ?><script>window.addEventListener('load', () => window.print());</script><?php endif; ?>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
