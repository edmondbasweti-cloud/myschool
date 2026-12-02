<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$classCount = array_sum(array_map(static fn(array $teacher): int => count($teacher['classes']), $teachers));
?>
<style>
.tc-page{max-width:1200px;margin:0 auto;color:#19392c}.tc-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:1rem}.tc-head h1{margin:0;font-size:1.45rem;color:#17382a}.tc-head p{margin:.3rem 0 0;color:#718078;font-size:.82rem}.tc-actions{display:flex;gap:.5rem;flex-wrap:wrap}.tc-button{display:inline-flex;align-items:center;justify-content:center;min-height:38px;padding:.55rem .85rem;border:1px solid #dce8e0;border-radius:8px;background:#fff;color:#315340;text-decoration:none;font-size:.78rem;font-weight:700;cursor:pointer}.tc-button.primary{background:#087a48;border-color:#087a48;color:#fff}.tc-filter{display:flex;align-items:end;gap:.55rem;flex-wrap:wrap;margin-bottom:.9rem;padding:.8rem;border:1px solid #e1ebe4;border-radius:10px;background:#fff}.tc-filter label{display:grid;gap:.25rem;color:#64766b;font-size:.7rem;font-weight:700}.tc-filter input{width:105px;padding:.52rem .65rem;border:1px solid #d6e3da;border-radius:7px;font:inherit}.tc-summary{margin-left:auto;color:#748178;font-size:.75rem}.tc-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.75rem}.tc-card{min-width:0;border:1px solid #e1ebe4;border-radius:11px;background:#fff;overflow:hidden}.tc-card-head{display:flex;justify-content:space-between;align-items:flex-start;gap:.6rem;padding:.85rem 1rem;background:#f4faf6;border-bottom:1px solid #e6eee8}.tc-card-head h2{margin:0;color:#1d4930;font-size:.93rem}.tc-card-head a{color:#087a48;font-size:.7rem;font-weight:700;text-decoration:none}.tc-card-head small{display:block;margin-top:.25rem;color:#758178;font-size:.69rem;overflow-wrap:anywhere}.tc-assignments{display:grid;gap:0}.tc-assignment{display:grid;grid-template-columns:minmax(100px,.75fr) minmax(0,1.5fr);gap:.65rem;padding:.7rem 1rem;border-top:1px solid #eef2ef}.tc-assignment:first-child{border-top:0}.tc-class{font-size:.76rem;font-weight:750;color:#344f3d}.tc-subjects{display:flex;gap:.35rem;flex-wrap:wrap}.tc-subject{display:inline-flex;align-items:center;gap:.25rem;padding:.25rem .45rem;border-radius:6px;background:#edf6f0;color:#285b3d;font-size:.68rem;font-weight:700}.tc-subject small{color:#73877a;font-size:.6rem}.tc-empty{padding:2.3rem 1rem;text-align:center;border:1px dashed #cddbd1;border-radius:11px;background:#fff;color:#718078;font-size:.85rem}.tc-empty a{color:#087a48;font-weight:700;text-decoration:none}
@media(max-width:700px){.tc-list{grid-template-columns:1fr}.tc-summary{width:100%;margin:0}.tc-head h1{font-size:1.3rem}.tc-actions{width:100%}.tc-actions .tc-button{flex:1}.tc-assignment{grid-template-columns:1fr;gap:.4rem;padding:.65rem .8rem}}
@media print{@page{margin:12mm}.page-wrap,.page-content,.tc-page{max-width:none!important;width:100%!important;margin:0!important;padding:0!important}.tc-head,.tc-filter,.tc-card-head a{display:none!important}.tc-list{grid-template-columns:repeat(2,minmax(0,1fr));gap:6px}.tc-card{break-inside:avoid;border-color:#aaa}.tc-card-head{padding:7px;background:#eee!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}.tc-assignment{padding:5px 7px}.tc-subject{padding:2px 4px}}
</style>
<div class="page-wrap"><div class="page-content"><main class="tc-page">
    <header class="tc-head">
        <div><h1>Teachers &amp; classes</h1><p>See which classes and subjects each teacher is assigned to teach.</p></div>
        <nav class="tc-actions" aria-label="Teacher and class actions">
            <a class="tc-button" href="/classes">Back to classes</a>
            <button class="tc-button" type="button" onclick="window.print()">Print overview</button>
        </nav>
    </header>
    <form class="tc-filter" method="GET" action="/classes/teachers">
        <label>Academic year<input type="number" name="year" min="2000" max="2100" value="<?= $escape($academicYear) ?>"></label>
        <button class="tc-button primary" type="submit">View year</button>
        <span class="tc-summary"><?= number_format(count($teachers)) ?> teacher(s) · <?= number_format($classCount) ?> class assignment(s) · <?= $escape($academicYear) ?></span>
    </form>
    <?php if (!$teachers): ?>
        <section class="tc-empty">No subject classes are assigned to teachers for <?= $escape($academicYear) ?>. <a href="/classes/create">Create a class assignment</a>.</section>
    <?php else: ?>
        <section class="tc-list" aria-label="Teacher class assignments">
            <?php foreach ($teachers as $teacher): ?>
                <article class="tc-card">
                    <header class="tc-card-head">
                        <div><h2><?= $escape($teacher['name']) ?></h2><small><?= $escape($teacher['email']) ?></small></div>
                        <a href="/teachers/<?= (int)$teacher['id'] ?>">Teacher profile</a>
                    </header>
                    <div class="tc-assignments">
                        <?php foreach ($teacher['classes'] as $class): ?>
                            <div class="tc-assignment">
                                <div class="tc-class"><?= $escape($class['grade_name']) ?> · <?= $escape($class['stream_name']) ?></div>
                                <div class="tc-subjects">
                                    <?php foreach ($class['subjects'] as $subject): ?>
                                        <span class="tc-subject"><?= $escape($subject['name']) ?><?php if ($subject['code']): ?><small><?= $escape($subject['code']) ?></small><?php endif; ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</main></div></div>
<?php if (($_GET['print'] ?? '') === '1'): ?><script>window.addEventListener('load',()=>window.print());</script><?php endif; ?>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
