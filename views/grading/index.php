<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$scaleCount = count($scales ?? []);
$activeScaleCount = count(array_filter(
    $scales ?? [],
    static fn(array $scale): bool => !empty($scale['is_active'] ?? true)
));
$gradingTools = [
    ['/grading/term-grades', 'Term grades', 'Final grades by class and term.', '#087a48', '#e8f5ed', 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
    ['/grading/performance', 'Performance', 'Track student progress.', '#087a67', '#e5f6f1', 'M13 7h8m0 0v8m0-8l-8 8-4-4-6 6'],
    ['/assessments', 'Assessments & marks', 'Create assessments and enter marks.', '#285ba8', '#eaf1fc', 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
    ['/transcripts', 'Transcripts', 'Prepare student report cards.', '#7047a3', '#f1ebfa', 'M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z'],
];
$achievementLevels = [
    ['EE1', 'Exceeding Expectation', '90–100%', 8, '#047857', '#ecfdf5'],
    ['EE2', 'Exceeding Expectation', '75–89.99%', 7, '#059669', '#d1fae5'],
    ['ME1', 'Meeting Expectation', '58–74.99%', 6, '#0f766e', '#ccfbf1'],
    ['ME2', 'Meeting Expectation', '41–57.99%', 5, '#0891b2', '#cffafe'],
    ['AE1', 'Approaching Expectation', '31–40.99%', 4, '#d97706', '#fef3c7'],
    ['AE2', 'Approaching Expectation', '21–30.99%', 3, '#ea580c', '#ffedd5'],
    ['BE1', 'Below Expectation', '11–20.99%', 2, '#dc2626', '#fee2e2'],
    ['BE2', 'Below Expectation', '0–10.99%', 1, '#991b1b', '#fef2f2'],
];
?>
<style>
    .grading-page{--grade-ink:#1f3328;--grade-muted:#718078;--grade-line:#e1ebe4;--grade-green:#087a48;width:100%;min-width:0;max-width:1480px;margin:0 auto;color:var(--grade-ink)}
    .page-content:has(.grading-page)>.page-export-toolbar{gap:.4rem;margin-bottom:.6rem}
    .page-content:has(.grading-page)>.page-export-toolbar .page-export-button{padding:.38rem .65rem;font-size:.74rem}
    .grading-hero{display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:.7rem;padding:.8rem 1rem;border:1px solid #dcebe1;border-radius:12px;background:linear-gradient(115deg,#f3faf5 0%,#fff 72%);box-shadow:0 2px 8px rgba(29,66,45,.025)}
    .grading-eyebrow{margin:0 0 .15rem;color:var(--grade-green);font-size:.6rem;font-weight:800;letter-spacing:.1em;text-transform:uppercase}
    .grading-hero h1{margin:0;color:#17382a;font-size:1.55rem;letter-spacing:-.04em}
    .grading-hero-copy{max-width:650px;margin:.2rem 0 0;color:var(--grade-muted);font-size:.78rem;line-height:1.4}
    .grading-summary{display:flex;gap:.4rem;flex:0 0 auto}
    .grading-summary-item{min-width:95px;padding:.4rem .6rem;border:1px solid var(--grade-line);border-radius:8px;background:#fff}
    .grading-summary-item strong{display:inline;color:#17382a;font-size:1rem;font-variant-numeric:tabular-nums}
    .grading-summary-item span{display:inline;margin-left:.3rem;color:var(--grade-muted);font-size:.64rem}
    .grading-section{margin:0 0 1.15rem;border:1px solid var(--grade-line);border-radius:13px;background:#fff;box-shadow:0 2px 9px rgba(29,66,45,.025);overflow:hidden}
    .grading-section-head{display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;padding:.65rem .85rem;border-bottom:1px solid var(--grade-line)}
    .grading-section-head h2{margin:0;color:#203d30;font-size:.9rem;letter-spacing:-.01em}
    .grading-section-head p{margin:.15rem 0 0;color:var(--grade-muted);font-size:.7rem;line-height:1.35}
    .grading-section-count{padding:.32rem .62rem;border-radius:99px;background:#edf6f0;color:#226141;font-size:.7rem;font-weight:750;white-space:nowrap}
    .grading-tool-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.55rem;padding:.65rem}
    .grading-tool-card{display:grid;grid-template-columns:32px minmax(0,1fr) 14px;align-items:center;column-gap:.6rem;min-width:0;min-height:70px;padding:.65rem;border:1px solid var(--grade-line);border-radius:10px;background:#fff;color:var(--grade-ink);text-decoration:none;transition:transform .16s ease,box-shadow .16s ease,border-color .16s ease}
    .grading-tool-card:hover,.grading-tool-card:focus-visible{transform:translateY(-2px);border-color:#b8d7c3;box-shadow:0 8px 18px rgba(28,78,49,.09);outline:none}
    .grading-tool-icon{display:grid;grid-column:1;grid-row:1 / span 2;width:32px;height:32px;place-items:center;border-radius:9px;background:var(--tool-bg);color:var(--tool-color)}
    .grading-tool-icon svg{width:17px;height:17px}
    .grading-tool-title{grid-column:2;grid-row:1;display:block;overflow:hidden;margin:0;color:#203d30;font-size:.78rem;font-weight:800;text-overflow:ellipsis;white-space:nowrap}
    .grading-tool-description{grid-column:2;grid-row:2;display:block;overflow:hidden;margin:.12rem 0 0;color:var(--grade-muted);font-size:.66rem;line-height:1.3;text-overflow:ellipsis;white-space:nowrap}
    .grading-tool-open{grid-column:3;grid-row:1 / span 2;display:grid;place-items:center;color:var(--tool-color)}
    .grading-tool-open svg{width:14px;height:14px}
    .grading-scale-wrap{width:100%;overflow:visible}
    .grading-scale-table{width:100%;min-width:0;table-layout:fixed;border-collapse:collapse}
    .grading-scale-table th{padding:.75rem .85rem;background:#f5faf6;color:#627369;text-align:left;font-size:.65rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase}
    .grading-scale-table td{padding:.8rem .85rem;border-top:1px solid #edf2ee;color:#42564a;font-size:.78rem;line-height:1.45;overflow-wrap:anywhere;vertical-align:middle}
    .grading-scale-table tbody tr:hover{background:#fbfdfb}
    .grading-scale-name{color:#203d30;font-weight:750}
    .grading-range-value{font-variant-numeric:tabular-nums;white-space:nowrap}
    .grading-status{display:inline-flex;padding:.28rem .6rem;border-radius:99px;font-size:.68rem;font-weight:800}
    .grading-status.active{background:#e8f6ec;color:#17633b}
    .grading-status.inactive{background:#f1f3f2;color:#65736b}
    .grading-row-actions{display:flex;align-items:center;gap:.65rem;flex-wrap:wrap}
    .grading-row-actions a,.grading-delete-button{padding:0;border:0;background:none;color:#087a48;font-size:.74rem;font-weight:750;text-decoration:none;cursor:pointer}
    .grading-row-actions a:hover,.grading-delete-button:hover{text-decoration:underline}
    .grading-delete-button{color:#a63b34}
    .grading-empty{padding:2.5rem 1rem;text-align:center;color:var(--grade-muted)}
    .grading-empty svg{width:38px;height:38px;margin:0 auto .65rem;color:#9ebcac}
    .grading-empty h3{margin:0;color:#30463a;font-size:.95rem}
    .grading-empty p{max-width:420px;margin:.4rem auto 0;font-size:.76rem;line-height:1.5}
    .junior-level-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.65rem;padding:1rem}
    .junior-level-card{min-width:0;padding:.85rem .65rem;border-radius:10px;background:var(--level-bg);text-align:center}
    .junior-level-grade{margin:0 0 .2rem;color:var(--level-color);font-size:1.3rem;font-weight:850;letter-spacing:-.03em}
    .junior-level-name{min-height:2rem;margin:0 0 .3rem;color:var(--level-color);font-size:.68rem;font-weight:750;line-height:1.4}
    .junior-level-range{margin:0;color:var(--level-color);font-size:.7rem;font-weight:650}
    @media(max-width:1000px){.grading-tool-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.grading-summary-item{min-width:88px}.grading-scale-table th,.grading-scale-table td{padding:.7rem}}
    @media(max-width:700px){.page-wrap:has(.grading-page) .page-content{width:100%;max-width:none;padding:.75rem!important}.grading-hero{flex-wrap:wrap;padding:.7rem}.grading-summary{gap:.35rem}.grading-summary-item{min-width:0;padding:.35rem .5rem}.grading-tool-grid{gap:.45rem;padding:.55rem}.grading-tool-card{min-height:62px;padding:.5rem}.grading-scale-table{display:block}.grading-scale-table thead{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}.grading-scale-table tbody{display:grid;gap:.6rem;padding:.65rem}.grading-scale-table tbody tr{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));overflow:hidden;border:1px solid #dce8e0;border-radius:10px;background:#fff}.grading-scale-table td{display:grid;grid-template-columns:minmax(5.5rem,38%) minmax(0,1fr);align-items:center;gap:.5rem;min-width:0;padding:.62rem!important;border:0;font-size:.76rem}.grading-scale-table td:before{content:attr(data-label);color:#718078;font-size:.59rem;font-weight:800;letter-spacing:.04em;text-transform:uppercase}.grading-scale-table td:first-child,.grading-scale-table td:last-child{grid-column:1/-1}.grading-scale-table td:first-child{background:#f2faf5}.grading-scale-table td:last-child{border-top:1px solid #edf2ee}.junior-level-grid{grid-template-columns:repeat(2,minmax(0,1fr));padding:.75rem}}
    @media(max-width:420px){.grading-tool-grid{grid-template-columns:1fr}.grading-scale-table tbody tr{grid-template-columns:1fr}.grading-scale-table td,.grading-scale-table td:first-child,.grading-scale-table td:last-child{grid-column:1/-1}.grading-scale-table td{grid-template-columns:6.25rem minmax(0,1fr)}}
    @media print{.grading-tool-grid{display:none}.grading-hero,.grading-section{box-shadow:none}.grading-section{break-inside:avoid}.grading-scale-wrap{overflow:visible}}
</style>
<div class="page-wrap"><div class="page-content" style="width:100%;"><main class="grading-page">
    <?php if (isset($_SESSION['flash'])): ?><div role="status" style="padding:.75rem 1rem;border:1px solid #b9e2c7;border-radius:8px;background:#eaf7ef;color:#17683d;margin-bottom:1rem;"><?= $escape($_SESSION['flash']); unset($_SESSION['flash']); ?></div><?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?><div role="alert" style="padding:.75rem 1rem;border:1px solid #ffd5d1;border-radius:8px;background:#fff1f0;color:#a23326;margin-bottom:1rem;"><?= $escape($_SESSION['error']); unset($_SESSION['error']); ?></div><?php endif; ?>

    <header class="grading-hero">
        <div>
            <p class="grading-eyebrow">Academic results</p>
            <h1>Grading &amp; Marks</h1>
            <p class="grading-hero-copy">Grades, assessments, reports, and CBC scales.</p>
        </div>
        <div class="grading-summary" aria-label="Grading scale summary">
            <div class="grading-summary-item"><strong><?= $scaleCount ?></strong><span>Configured scales</span></div>
            <div class="grading-summary-item"><strong><?= $activeScaleCount ?></strong><span>Active scales</span></div>
        </div>
    </header>

    <section class="grading-section" aria-labelledby="grading-tools-title">
        <header class="grading-section-head">
            <div><h2 id="grading-tools-title">Grading workspaces</h2></div>
        </header>
        <div class="grading-tool-grid">
            <?php foreach ($gradingTools as [$href,$toolTitle,$description,$color,$background,$icon]): ?>
                <a class="grading-tool-card" href="<?= $escape($href) ?>" style="--tool-color:<?= $escape($color) ?>;--tool-bg:<?= $escape($background) ?>">
                    <span class="grading-tool-icon" aria-hidden="true"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?= $escape($icon) ?>"/></svg></span>
                    <span class="grading-tool-title"><?= $escape($toolTitle) ?></span>
                    <span class="grading-tool-description"><?= $escape($description) ?></span>
                    <span class="grading-tool-open" aria-hidden="true"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6"/></svg></span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="grading-section" aria-labelledby="grading-scales-title">
        <header class="grading-section-head">
            <div><h2 id="grading-scales-title">CBC grading scales</h2><p>Score ranges and status for the grading scales configured in this school.</p></div>
            <span class="grading-section-count"><?= $scaleCount ?> <?= $scaleCount === 1 ? 'scale' : 'scales' ?></span>
        </header>
        <?php if (empty($scales)): ?>
            <div class="grading-empty">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                <h3>No grading scales configured</h3>
                <p>Default CBC grading scales appear here once the grading-scale migrations have been applied.</p>
            </div>
        <?php else: ?>
            <div class="grading-scale-wrap">
                <table class="grading-scale-table">
                    <thead><tr><th>Scale name</th><th>Type</th><th>Minimum score</th><th>Maximum score</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($scales as $scale): ?>
                        <?php $active = !empty($scale['is_active'] ?? true); ?>
                        <tr>
                            <td data-label="Scale name"><span class="grading-scale-name"><?= $escape($scale['name']) ?></span></td>
                            <td data-label="Type"><?= $escape($scale['scale_type'] ?? '—') ?></td>
                            <td data-label="Minimum score" class="grading-range-value"><?= $escape($scale['min_score'] ?? '0') ?></td>
                            <td data-label="Maximum score" class="grading-range-value"><?= $escape($scale['max_score'] ?? '100') ?></td>
                            <td data-label="Status"><span class="grading-status <?= $active ? 'active' : 'inactive' ?>"><?= $active ? 'Active' : 'Inactive' ?></span></td>
                            <td data-label="Actions">
                                <div class="grading-row-actions">
                                    <a href="/grading/scales/<?= (int)$scale['id'] ?>">View ranges</a>
                                    <?php if (!empty($canManageScales)): ?>
                                        <a href="/grading/scales/<?= (int)$scale['id'] ?>/edit">Edit</a>
                                        <form method="POST" action="/grading/scales/<?= (int)$scale['id'] ?>/delete" onsubmit="return confirm('Delete this grading scale from active use? Historical records will be preserved.')">
                                            <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>">
                                            <button class="grading-delete-button" type="submit">Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="grading-section" aria-labelledby="junior-levels-title">
        <header class="grading-section-head">
            <div><h2 id="junior-levels-title">Junior School achievement levels</h2><p>KJSEA reference · normalized assessment score and points per KNEC.</p></div>
            <span class="grading-section-count">8 achievement levels</span>
        </header>
        <div class="junior-level-grid">
            <?php foreach ($achievementLevels as [$grade,$label,$range,$points,$color,$background]): ?>
                <article class="junior-level-card" style="--level-color:<?= $escape($color) ?>;--level-bg:<?= $escape($background) ?>">
                    <h3 class="junior-level-grade"><?= $escape($grade) ?></h3>
                    <p class="junior-level-name"><?= $escape($label) ?></p>
                    <p class="junior-level-range"><?= $escape($range) ?> · <?= (int)$points ?> pts</p>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
</main></div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
