<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$overview = $overview ?? [];
$finance = $finance ?? null;
$money = static fn(mixed $value): string => 'KES ' . number_format((float)$value, 2);
$percent = static fn(mixed $value): string => $value === null ? '—' : number_format((float)$value, 1) . '%';
$filtersForLinks = [
    'year' => $filters['year'],
    'term' => $filters['term'],
    'grade_id' => $filters['grade_id'],
    'stream_id' => $filters['stream_id'],
    'assessment_id' => $filters['assessment_id'],
    'subject_id' => $filters['subject_id'],
    'date_from' => $filters['date_from'],
    'date_to' => $filters['date_to'],
    'attendance_interval' => $filters['attendance_interval'],
];
$drillUrl = static function (array $overrides = []) use ($filtersForLinks): string {
    $query = array_merge($filtersForLinks, $overrides);
    return '/reports/analytics?' . http_build_query($query);
};
$renderBars = static function (
    array $rows,
    string $labelKey,
    string $valueKey,
    string $color,
    ?callable $link = null
) use ($escape): string {
    if ($rows === []) {
        return '<p class="empty-note">No records match these filters.</p>';
    }
    $maximum = max(1.0, ...array_map(static fn(array $row): float => (float)($row[$valueKey] ?? 0), $rows));
    $html = '<div class="bar-list">';
    foreach ($rows as $row) {
        $value = (float)($row[$valueKey] ?? 0);
        $width = min(100, max(0, $value / $maximum * 100));
        $label = $escape($row[$labelKey] ?? '—');
        $bar = '<span class="bar-track"><span class="bar-fill" style="width:' . number_format($width, 2, '.', '') . '%;background:' . $color . '"></span></span>';
        $line = '<div class="bar-row"><span class="bar-label">' . $label . '</span>' . $bar
            . '<strong class="bar-value">' . number_format($value, 1) . '</strong></div>';
        $html .= $link ? '<a class="bar-link" href="' . $escape($link($row)) . '">' . $line . '</a>' : $line;
    }
    return $html . '</div>';
};
$renderLine = static function (array $rows, string $valueKey, string $labelKey, string $color) use ($escape): string {
    if ($rows === []) {
        return '<p class="empty-note">No trend data for this selection.</p>';
    }
    $width = 680;
    $height = 210;
    $padX = 36;
    $padY = 24;
    $values = array_map(static fn(array $row): float => (float)($row[$valueKey] ?? 0), $rows);
    $minimum = min($values);
    $maximum = max($values);
    $spread = max(1, $maximum - $minimum);
    $last = max(1, count($rows) - 1);
    $points = [];
    foreach ($rows as $index => $row) {
        $x = $padX + ($width - $padX * 2) * ($index / $last);
        $y = $height - $padY - ($height - $padY * 2) * (((float)$row[$valueKey] - $minimum) / $spread);
        $points[] = number_format($x, 1, '.', '') . ',' . number_format($y, 1, '.', '');
    }
    $svg = '<div class="line-wrap"><svg viewBox="0 0 ' . $width . ' ' . $height . '" role="img" aria-label="Trend chart">'
        . '<line x1="' . $padX . '" y1="' . ($height - $padY) . '" x2="' . ($width - $padX) . '" y2="' . ($height - $padY) . '" class="chart-axis"/>'
        . '<polyline points="' . implode(' ', $points) . '" fill="none" stroke="' . $color . '" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>';
    foreach ($rows as $index => $row) {
        [$x, $y] = explode(',', $points[$index]);
        $label = (string)($row[$labelKey] ?? $row['period'] ?? $row['academic_year'] ?? '');
        if (isset($row['term'])) {
            $label .= ' T' . $row['term'];
        }
        $svg .= '<circle cx="' . $x . '" cy="' . $y . '" r="5" fill="' . $color . '"><title>'
            . $escape($label . ': ' . number_format((float)$row[$valueKey], 1)) . '</title></circle>';
        if (count($rows) <= 8 || $index === 0 || $index === count($rows) - 1 || $index % 2 === 0) {
            $svg .= '<text x="' . $x . '" y="' . ($height - 5) . '" text-anchor="middle" class="chart-label">'
                . $escape(mb_substr($label, 0, 12)) . '</text>';
        }
    }
    return $svg . '</svg></div>';
};
?>
<style>
    .analytics{--green:#087a48;--dark:#17382a;--muted:#718078;--line:#e4ece7;max-width:1500px;margin:auto;color:#203b2e}
    .analytics *{box-sizing:border-box}.ana-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:1rem}
    .ana-head h1{font-size:1.6rem;letter-spacing:-.03em;margin:0;color:var(--dark)}.ana-head p{margin:.35rem 0 0;color:var(--muted);font-size:.84rem}
    .ana-actions{display:flex;flex-wrap:wrap;gap:.45rem}.ana-btn{display:inline-flex;align-items:center;justify-content:center;text-decoration:none;border:1px solid var(--line);border-radius:8px;padding:.55rem .78rem;background:white;color:#355448;font-weight:700;font-size:.78rem;cursor:pointer}
    .ana-btn.primary{background:var(--green);border-color:var(--green);color:white}.ana-btn:hover{filter:brightness(.97)}
    .ana-card{background:#fff;border:1px solid var(--line);border-radius:12px;overflow:hidden;margin-bottom:1rem}.ana-card-head{display:flex;justify-content:space-between;align-items:flex-start;gap:.6rem;flex-wrap:wrap;padding:.9rem 1rem;border-bottom:1px solid var(--line)}
    .ana-card-head h2{font-size:.95rem;color:var(--dark);margin:0}.ana-card-head p{font-size:.75rem;color:var(--muted);margin:.3rem 0 0;line-height:1.45}.ana-card-body{padding:1rem}
    .ana-filters{display:grid;grid-template-columns:repeat(5,minmax(145px,1fr));gap:.7rem;align-items:end}.ana-label{display:block;font-size:.7rem;font-weight:750;color:#506259}
    .ana-control{display:block;width:100%;margin-top:.32rem;padding:.58rem .62rem;border:1px solid #dce6df;border-radius:7px;background:#fff;color:#25382e;font-size:.8rem}
    .ana-note{padding:.68rem .82rem;border-radius:8px;background:#f2f7f4;color:#53675b;font-size:.77rem;line-height:1.5;margin:0 0 .85rem}
    .ana-alert{padding:.7rem .85rem;background:#fff6e8;border:1px solid #f1dfbd;color:#875a10;border-radius:8px;margin:.7rem 0 1rem;font-size:.8rem}
    .ana-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.75rem;margin-bottom:1rem}.ana-kpi{background:#fff;border:1px solid var(--line);border-radius:11px;padding:.9rem 1rem;min-width:0}
    .ana-kpi span{display:block;font-size:.72rem;color:var(--muted);margin-bottom:.35rem}.ana-kpi strong{display:block;font-size:1.2rem;color:var(--dark);font-variant-numeric:tabular-nums;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .ana-kpi small{display:block;margin-top:.25rem;color:#809087;font-size:.68rem}.ana-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.85rem}.ana-grid.three{grid-template-columns:repeat(3,minmax(0,1fr))}
    .ana-table-wrap{overflow:auto}.ana-table{width:100%;border-collapse:collapse;min-width:650px}.ana-table th{padding:.64rem .75rem;background:#f7faf8;color:#6b7b72;text-align:left;font-size:.65rem;letter-spacing:.045em;text-transform:uppercase;white-space:nowrap;cursor:pointer}
    .ana-table td{padding:.68rem .75rem;border-top:1px solid #edf2ee;font-size:.77rem;color:#43554a;vertical-align:middle}.ana-table tr:hover td{background:#fbfdfb}
    .ana-table a{color:#087a48;text-decoration:none;font-weight:700}.ana-table a:hover{text-decoration:underline}.ana-table .empty-row td{text-align:center;color:#839087;padding:1.4rem}
    .table-tools{display:flex;justify-content:space-between;align-items:center;gap:.6rem;flex-wrap:wrap;padding:.7rem .85rem}.table-tools input{max-width:280px}.table-tools .pager{display:flex;align-items:center;gap:.35rem;color:var(--muted);font-size:.75rem}
    .bar-list{display:grid;gap:.65rem}.bar-row{display:grid;grid-template-columns:minmax(90px,1fr) minmax(100px,2fr) 55px;gap:.55rem;align-items:center}
    .bar-label{font-size:.74rem;color:#52655a;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.bar-track{display:block;height:9px;border-radius:99px;background:#edf2ee;overflow:hidden}
    .bar-fill{display:block;height:100%;border-radius:99px}.bar-value{font-size:.72rem;text-align:right;font-variant-numeric:tabular-nums;color:#344f41}.bar-link{display:block;text-decoration:none}.bar-link:hover .bar-label{color:var(--green)}
    .line-wrap{width:100%;overflow:auto}.line-wrap svg{display:block;width:100%;min-width:500px;height:auto}.chart-axis{stroke:#dbe5de;stroke-width:1}.chart-label{fill:#738178;font-size:10px}
    .donut-wrap{display:flex;align-items:center;justify-content:center;gap:1rem;flex-wrap:wrap}.donut{width:130px;height:130px;border-radius:50%;background:conic-gradient(#087a48 0 var(--male),#ea6b74 var(--male) var(--female),#e3ebe5 var(--female) 100%);position:relative}
    .donut:after{content:"";position:absolute;inset:23px;background:#fff;border-radius:50%}.donut-key{display:grid;gap:.45rem;font-size:.76rem;color:#53665b}.donut-key strong{color:var(--dark)}
    .empty-note{color:#829087;font-size:.8rem;padding:.75rem 0;text-align:center}.section-title{display:flex;align-items:center;gap:.55rem;margin:1.35rem 0 .7rem}.section-title h2{margin:0;font-size:1.03rem;color:var(--dark)}.section-title span{font-size:.7rem;color:#728177}
    .cbe-levels{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.55rem}.cbe-level{padding:.7rem;border-radius:8px;background:#f4f8f5;text-align:center}.cbe-level b{font-size:1.1rem;color:#087a48}.cbe-level span{display:block;font-size:.7rem;color:#718078;margin-top:.2rem}.cbe-level strong{font-size:.85rem}
    .muted{color:var(--muted);font-size:.75rem}.privacy-note{padding:.9rem;border:1px dashed #d6e3db;border-radius:9px;background:#f9fbfa;color:#63766b;font-size:.8rem;line-height:1.5}
    .ratio{font-variant-numeric:tabular-nums}.support-link{font-weight:750}
    @media(max-width:1100px){.ana-filters{grid-template-columns:repeat(3,minmax(145px,1fr))}.ana-grid.three{grid-template-columns:repeat(2,minmax(0,1fr))}.ana-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}}
    @media(max-width:720px){.ana-filters{grid-template-columns:repeat(2,minmax(130px,1fr))}.ana-grid,.ana-grid.three{grid-template-columns:1fr}.ana-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.ana-card-body{padding:.75rem}.ana-head h1{font-size:1.38rem}}
    @media(max-width:460px){.ana-filters{grid-template-columns:1fr 1fr}.ana-kpi{padding:.75rem}.ana-kpi strong{font-size:1.02rem}.ana-actions{width:100%}.ana-btn{flex:1}}
    .ana-print-head{display:none}
    .ana-module-nav{display:flex;flex-wrap:wrap;gap:.45rem;margin:.85rem 0 1.1rem;padding:.65rem;background:#f3f8f5;border:1px solid var(--line);border-radius:10px}
    .ana-module-nav a{display:inline-flex;align-items:center;justify-content:center;padding:.48rem .72rem;border:1px solid #dbe8df;border-radius:7px;background:#fff;color:#315340;text-decoration:none;font-size:.75rem;font-weight:750;transition:background .15s,color .15s,border-color .15s}
    .ana-module-nav a:hover,.ana-module-nav a:focus-visible{background:var(--green);border-color:var(--green);color:#fff;outline:none}
    html{scroll-behavior:smooth} [id^="analytics-"]{scroll-margin-top:1rem}
    @media print{.sidebar,.topnav,.sidebar-overlay,.ana-filters,.ana-actions,.ana-module-nav,.table-tools{display:none!important}.ana-print-head{display:block!important;margin-bottom:18px}.ana-print-head h2{text-align:center;margin:.2rem 0;color:#17382a}.ana-print-head p{text-align:center;margin:.2rem 0;font-size:9pt;color:#405348}.page-wrap{margin:0!important;padding:0!important;width:100%!important}.analytics{max-width:none}.ana-card,.ana-kpi{break-inside:avoid;box-shadow:none}.ana-card{border-color:#bbb}.ana-table{min-width:0}.ana-table thead{display:table-header-group}.ana-table tr{break-inside:avoid}.ana-table th{background:#eee!important;color:#111}.section-title{break-after:avoid}.ana-grid{break-inside:avoid}@page{size:A4 landscape;margin:12mm}}
</style>
<div class="page-wrap"><div class="page-content" style="width:100%;">
<main class="analytics">
    <div class="ana-print-head"><?php require BASE_PATH . '/views/shared/print-letterhead.php'; ?><h2>School-wide Management Analytics</h2><p>Academic year <?= $escape($filters['year']) ?><?= $filters['term'] > 0 ? ' · Term ' . (int)$filters['term'] : ' · All terms' ?> · Generated <?= date('d M Y') ?></p><p>Report period: <?= $escape($data['operational']['period']) ?></p></div>
    <header class="ana-head">
        <div><h1>School reports &amp; analytics</h1><p>One view of academics, attendance, enrolment, discipline, HR, library, eLearning, transport, governance and authorized Finance summaries.</p></div>
        <div class="ana-actions">
            <button type="button" class="ana-btn" onclick="window.print()">Print dashboard</button>
            <?php if ($canManageReports): ?><a class="ana-btn" href="/reports/analytics.pdf?<?= $escape(http_build_query($filtersForLinks)) ?>">Export PDF</a><a class="ana-btn primary" href="/reports/analytics.xlsx?<?= $escape(http_build_query($filtersForLinks)) ?>">Export Excel</a><?php endif; ?>
        </div>
    </header>
    <?php if ($filterWarning !== ''): ?><div class="ana-alert" role="status"><?= $escape($filterWarning) ?></div><?php endif; ?>
    <section class="ana-card" aria-label="Analytics filters">
        <div class="ana-card-head"><div><h2>Global filters</h2><p>Academic and fee data use year and term; attendance uses the selected dates because attendance records have no term field.</p></div></div>
        <div class="ana-card-body">
            <form method="GET" action="/reports/analytics" class="ana-filters">
                <label class="ana-label">Academic year<select class="ana-control" name="year"><?php foreach ($options['years'] as $yearOption): ?><option value="<?= $escape($yearOption['value']) ?>" <?= $filters['year'] === $yearOption['value'] ? 'selected' : '' ?>><?= $escape($yearOption['value']) ?></option><?php endforeach; ?><?php if ($options['years'] === []): ?><option value="<?= date('Y') ?>" selected><?= date('Y') ?></option><?php endif; ?></select></label>
                <label class="ana-label">Term<select class="ana-control" name="term"><option value="0">All terms</option><?php for ($term = 1; $term <= 3; $term++): ?><option value="<?= $term ?>" <?= $filters['term'] === $term ? 'selected' : '' ?>>Term <?= $term ?></option><?php endfor; ?></select></label>
                <label class="ana-label">Class / grade<select class="ana-control" name="grade_id"><option value="0">All classes</option><?php foreach ($options['grades'] as $grade): ?><option value="<?= (int)$grade['id'] ?>" <?= $filters['grade_id'] === (int)$grade['id'] ? 'selected' : '' ?>><?= $escape($grade['name']) ?></option><?php endforeach; ?></select></label>
                <label class="ana-label">Stream<select class="ana-control" name="stream_id"><option value="0">All streams</option><?php foreach ($options['streams'] as $stream): ?><option value="<?= (int)$stream['id'] ?>" <?= $filters['stream_id'] === (int)$stream['id'] ? 'selected' : '' ?>><?= $escape($stream['grade_name'] . ' · ' . $stream['name']) ?></option><?php endforeach; ?></select></label>
                <label class="ana-label">Assessment<select class="ana-control" name="assessment_id"><option value="0">All assessments</option><?php foreach ($assessmentOptions as $assessment): ?><option value="<?= (int)$assessment['id'] ?>" <?= $filters['assessment_id'] === (int)$assessment['id'] ? 'selected' : '' ?>><?= $escape($assessment['title'] . ' · ' . $assessment['subject_name'] . ' · T' . ($assessment['term'] ?? '—')) ?></option><?php endforeach; ?></select></label>
                <label class="ana-label">Subject<select class="ana-control" name="subject_id"><option value="0">All subjects</option><?php foreach ($options['subjects'] as $subject): ?><option value="<?= (int)$subject['id'] ?>" <?= $filters['subject_id'] === (int)$subject['id'] ? 'selected' : '' ?>><?= $escape($subject['name']) ?></option><?php endforeach; ?></select></label>
                <label class="ana-label">From date<input class="ana-control" type="date" name="date_from" value="<?= $escape($filters['date_from']) ?>"></label>
                <label class="ana-label">To date<input class="ana-control" type="date" name="date_to" value="<?= $escape($filters['date_to']) ?>"></label>
                <label class="ana-label">Attendance interval<select class="ana-control" name="attendance_interval"><?php foreach (['daily'=>'Daily','weekly'=>'Weekly','monthly'=>'Monthly'] as $value => $label): ?><option value="<?= $value ?>" <?= $filters['attendance_interval'] === $value ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></label>
                <button class="ana-btn primary" type="submit">Apply filters</button>
            </form>
        </div>
    </section>

    <nav class="ana-module-nav" aria-label="Jump to analytics module">
        <a href="#analytics-overview">Overview</a>
        <?php if ($canViewAcademic): ?><a href="#analytics-assessments">Assessments</a><?php endif; ?>
        <?php if ($canViewRoster): ?><a href="#analytics-attendance">Attendance</a><a href="#analytics-enrolment">Enrolment</a><?php endif; ?>
        <?php if ($canManageReports): ?><a href="#analytics-discipline">Discipline</a><a href="#analytics-hr">Staff leave</a><a href="#analytics-library">Library</a><a href="#analytics-elearning">eLearning</a><a href="#analytics-transport">Transport</a><a href="#analytics-governance">Governance</a><?php endif; ?>
        <?php if ($canViewFinance): ?><a href="#analytics-finance">Finance</a><?php endif; ?>
    </nav>

    <div class="section-title" id="analytics-overview"><h2>School overview</h2><span>Academic year <?= $escape($filters['year']) ?></span></div>
    <section class="ana-kpis" aria-label="School overview">
        <article class="ana-kpi"><span>Active learners</span><strong><?= number_format($overview['students']) ?></strong><small>Male <?= number_format($overview['male']) ?> · Female <?= number_format($overview['female']) ?> · Other / unspecified <?= number_format($overview['other_gender']) ?></small></article>
        <article class="ana-kpi"><span>Teachers</span><strong><?= number_format($overview['teachers']) ?></strong><small>Active staff in the selected assignment scope</small></article>
        <article class="ana-kpi"><span>Classes / streams</span><strong><?= number_format($overview['classes']) ?> / <?= number_format($overview['streams']) ?></strong><small>Active school structure</small></article>
        <?php if ($canViewRoster): ?>
        <article class="ana-kpi"><span>Attendance rate</span><strong><?= $percent($overview['attendance_percent']) ?></strong><small>Present + Late / recorded entries</small></article>
        <?php endif; ?>
        <?php if ($canViewAcademic): ?>
        <article class="ana-kpi"><span>Assessment completion</span><strong><?= $percent($overview['assessment_completion']) ?></strong><small><?= number_format($data['assessment_completion_count']['entered']) ?> / <?= number_format($data['assessment_completion_count']['expected']) ?> expected marks entered</small></article>
        <article class="ana-kpi"><span>Numeric academic mean</span><strong><?= $percent($overview['academic_average']) ?></strong><small>Equal-weight subject means; excludes CBE, X and Y</small></article>
        <?php endif; ?>
    </section>

    <?php if ($canManageReports): $ops=$data['operational']; ?>
    <div class="section-title"><h2>Whole-school operations</h2><span><?= $escape($ops['period']) ?> · period totals and current register counts</span></div>
    <section class="ana-grid three" aria-label="Whole-school operational summaries">
        <article class="ana-kpi" id="analytics-discipline"><span>Discipline cases</span><strong><?= number_format($ops['discipline']['total'] ?? 0) ?></strong><small><?= number_format($ops['discipline']['open_cases'] ?? 0) ?> open · <?= number_format($ops['discipline']['serious_cases'] ?? 0) ?> high / critical</small></article>
        <article class="ana-kpi" id="analytics-hr"><span>Staff leave</span><strong><?= number_format($ops['leave']['requests'] ?? 0) ?> requests</strong><small><?= number_format($ops['leave']['pending'] ?? 0) ?> pending · <?= number_format($ops['leave']['approved_days'] ?? 0) ?> approved days</small></article>
        <article class="ana-kpi" id="analytics-library"><span>Library circulation</span><strong><?= number_format($ops['library']['open_loans'] ?? 0) ?> active loans</strong><small><?= number_format($ops['library']['titles'] ?? 0) ?> titles · <?= number_format($ops['library']['available_copies'] ?? 0) ?> available copies · <?= number_format($ops['library']['overdue_loans'] ?? 0) ?> overdue</small></article>
        <article class="ana-kpi" id="analytics-elearning"><span>eLearning</span><strong><?= number_format($ops['elearning']['published_courses'] ?? 0) ?> published courses</strong><small><?= number_format($ops['elearning']['published_lessons'] ?? 0) ?> published lessons · <?= number_format($ops['elearning']['online_exams'] ?? 0) ?> exams · <?= number_format($ops['elearning']['submitted_attempts'] ?? 0) ?> submissions</small></article>
        <article class="ana-kpi" id="analytics-transport"><span>School transport</span><strong><?= number_format($ops['transport']['active_allocations'] ?? 0) ?> active allocations</strong><small><?= number_format($ops['transport']['completed'] ?? 0) ?> of <?= number_format($ops['transport']['trips'] ?? 0) ?> trips completed · <?= number_format($ops['transport']['incidents'] ?? 0) ?> incidents</small></article>
        <article class="ana-kpi" id="analytics-governance"><span>School governance</span><strong><?= number_format($ops['governance']['active_members'] ?? 0) ?> active members</strong><small><?= number_format($ops['governance']['bom_members'] ?? 0) ?> BOM · <?= number_format($ops['governance']['pta_members'] ?? 0) ?> PTA</small></article>
    </section>
    <?php endif; ?>

    <?php if ($canViewAcademic): ?>
    <div class="section-title" id="analytics-assessments"><h2>Academic performance &amp; assessments</h2><span>Numeric and CBE results reported separately</span></div>
    <div class="ana-grid">
        <section class="ana-card"><div class="ana-card-head"><div><h2>School performance trend</h2><p>Equal-weight mean of student-subject numeric averages by year and term.</p></div></div><div class="ana-card-body"><?= $renderLine($data['numeric_trend'], 'average_percent', 'academic_year', '#087a48') ?></div></section>
        <section class="ana-card"><div class="ana-card-head"><div><h2>Subject comparison</h2><p>Normalized numeric averages; each learner contributes one mean per subject.</p></div></div><div class="ana-card-body">
            <?= $renderBars($data['subject_performance'], 'name', 'average_percent', '#168454', static fn(array $row): string => $drillUrl(['subject_id' => (int)$row['id'], 'assessment_id' => 0])) ?>
        </div></section>
    </div>
    <div class="ana-grid">
        <section class="ana-card"><div class="ana-card-head"><div><h2>Class and stream comparison</h2><p>Numeric learner-subject means within each class grouping.</p></div></div><div class="ana-table-wrap">
            <table class="ana-table" id="class-performance-table"><thead><tr><th>Class</th><th>Stream</th><th>Mean</th><th>Learner-subject records</th></tr></thead><tbody>
                <?php if ($data['class_performance'] === []): ?><tr class="empty-row"><td colspan="4">No numeric marks match these filters.</td></tr><?php else: foreach ($data['class_performance'] as $row): ?><tr><td><a href="<?= $escape($drillUrl(['grade_id' => (int)$row['grade_id'], 'stream_id' => 0, 'assessment_id' => 0])) ?>"><?= $escape($row['grade_name']) ?></a></td><td><a href="<?= $escape($drillUrl(['grade_id' => (int)$row['grade_id'], 'stream_id' => (int)$row['stream_id'], 'assessment_id' => 0])) ?>"><?= $escape($row['stream_name']) ?></a></td><td><?= $percent($row['average_percent']) ?></td><td><?= number_format((int)$row['student_count']) ?></td></tr><?php endforeach; endif; ?>
            </tbody></table>
        </div></section>
        <section class="ana-card"><div class="ana-card-head"><div><h2>Assessment performance &amp; completion</h2><p>Completion denominator uses enrolled students; if a class has no enrollment records, the current active stream roster is used.</p></div></div>
            <div class="table-tools"><input class="ana-control" type="search" placeholder="Search assessments" data-table-search="assessment-table"><div class="pager"><button class="ana-btn" type="button" data-page-prev="assessment-table">Previous</button><span data-page-label="assessment-table"></span><button class="ana-btn" type="button" data-page-next="assessment-table">Next</button></div></div>
            <div class="ana-table-wrap"><table class="ana-table" id="assessment-table"><thead><tr><th>Assessment</th><th>Subject</th><th>Class / stream</th><th>Entered / expected</th><th>Complete</th><th>Numeric mean</th></tr></thead><tbody>
                <?php if ($data['assessments'] === []): ?><tr class="empty-row"><td colspan="6">No assessments match these filters.</td></tr><?php else: foreach ($data['assessments'] as $row): ?><tr><td><a href="<?= $escape($drillUrl(['assessment_id' => (int)$row['id']])) ?>"><?= $escape($row['title']) ?></a><br><span class="muted"><?= $escape($row['assessment_date']) ?></span></td><td><?= $escape($row['subject_name']) ?></td><td><?= $escape($row['grade_name'] . ' · ' . $row['stream_name']) ?></td><td><?= number_format($row['entered_count']) ?> / <?= number_format($row['expected_count']) ?></td><td><?= $percent($row['completion_percent']) ?></td><td><?= $percent($row['average_percent']) ?></td></tr><?php endforeach; endif; ?>
            </tbody></table></div>
        </section>
    </div>
    <div class="ana-grid">
        <section class="ana-card"><div class="ana-card-head"><div><h2>CBE achievement distribution</h2><p>Eight-level CBC achievement grades; these are not converted into numeric averages.</p></div></div><div class="ana-card-body"><div class="cbe-levels">
            <?php foreach (['EE1','EE2','ME1','ME2','AE1','AE2','BE1','BE2'] as $level): ?><div class="cbe-level"><b><?= $level ?></b><span><?= match (substr($level,0,2)) {'EE'=>'Exceeding','ME'=>'Meeting','AE'=>'Approaching',default=>'Below'} ?> expectation</span><strong><?= number_format((int)$data['cbe_distribution'][$level]) ?></strong></div><?php endforeach; ?>
        </div></div></section>
        <section class="ana-card"><div class="ana-card-head"><div><h2>Missing marks &amp; irregularities</h2><p>Special codes are counted as exceptions and excluded from numeric performance averages.</p></div></div><div class="ana-card-body ana-grid">
            <article class="ana-kpi"><span>Missing (X)</span><strong><?= number_format($data['exceptional_marks']['missing']) ?></strong></article>
            <article class="ana-kpi"><span>Irregular (Y)</span><strong><?= number_format($data['exceptional_marks']['irregular']) ?></strong></article>
            <div><h3 style="font-size:.8rem;margin:0 0 .5rem">Numeric / letter grades</h3><?= $data['numeric_grade_distribution'] ? $renderBars($data['numeric_grade_distribution'], 'code', 'total', '#328c66') : '<p class="empty-note">No numeric grade codes recorded.</p>' ?></div>
        </div></section>
    </div>
    <?php if ($canManageReports): ?>
        <section class="ana-card"><div class="ana-card-head"><div><h2>Learner analysis &amp; intervention</h2><p>Names and individual academic records are limited to users with report-management permission. Intervention flags come from the existing student performance register.</p></div></div>
            <div class="ana-grid">
                <div><h3 style="font-size:.84rem;padding:.8rem .85rem 0">Top-performing learners</h3><div class="ana-table-wrap"><table class="ana-table" id="top-students-table"><thead><tr><th>Learner</th><th>Class / stream</th><th>Numeric mean</th><th>Subjects</th></tr></thead><tbody>
                    <?php if ($data['top_students'] === []): ?><tr class="empty-row"><td colspan="4">No numeric learner results match these filters.</td></tr><?php else: foreach ($data['top_students'] as $row): ?><tr><td><a href="/students/<?= (int)$row['id'] ?>"><?= $escape($row['first_name'] . ' ' . $row['last_name']) ?></a><br><span class="muted"><?= $escape($row['admission_number']) ?></span></td><td><?= $escape($row['grade_name'] . ' · ' . $row['stream_name']) ?></td><td><?= $percent($row['average_percent']) ?></td><td><?= number_format((int)$row['subjects_count']) ?></td></tr><?php endforeach; endif; ?>
                </tbody></table></div></div>
                <div><h3 style="font-size:.84rem;padding:.8rem .85rem 0">Learners flagged for intervention</h3><div class="ana-table-wrap"><table class="ana-table" id="interventions-table"><thead><tr><th>Learner</th><th>Subject</th><th>Flag / trend</th><th>Average</th></tr></thead><tbody>
                    <?php if ($data['interventions'] === []): ?><tr class="empty-row"><td colspan="4">No learners are flagged for intervention in this selection.</td></tr><?php else: foreach ($data['interventions'] as $row): ?><tr><td><a href="/students/<?= (int)$row['id'] ?>"><?= $escape($row['first_name'] . ' ' . $row['last_name']) ?></a><br><span class="muted"><?= $escape($row['grade_name'] . ' · ' . $row['stream_name']) ?></span></td><td><?= $escape($row['subject_name']) ?></td><td><?= $escape($row['intervention_type'] ?? $row['progress_status'] ?? $row['trend'] ?? 'Flagged') ?></td><td><?= $row['average_score'] === null ? '—' : number_format((float)$row['average_score'], 1) ?></td></tr><?php endforeach; endif; ?>
                </tbody></table></div></div>
            </div>
            <?php if ($data['student_trends'] !== []): ?><div class="ana-card-body"><strong class="muted">Recorded progress trends:</strong> <?php foreach ($data['student_trends'] as $trend): ?><span class="ana-btn"><?= $escape($trend['trend'] ?? 'Unspecified') ?> · <?= number_format((int)$trend['total']) ?></span> <?php endforeach; ?></div><?php endif; ?>
        </section>
    <?php endif; ?>
    <?php else: ?>
        <section class="ana-card"><div class="ana-card-body privacy-note">Academic detail is hidden for this account. Contact an administrator if your role should have academic reporting access.</div></section>
    <?php endif; ?>

    <?php if ($canViewRoster): ?>
    <div class="section-title" id="analytics-attendance"><h2>Attendance analytics</h2><span><?= $escape($data['attendance_summary']['period']) ?></span></div>
    <section class="ana-kpis">
        <article class="ana-kpi"><span>Recorded student-days</span><strong><?= number_format($data['attendance_summary']['records']) ?></strong><small>Selected date range and class / stream scope</small></article>
        <article class="ana-kpi"><span>Attendance rate</span><strong><?= $percent($data['attendance_summary']['percent']) ?></strong><small>Present + Late divided by recorded entries</small></article>
        <article class="ana-kpi"><span>Absences</span><strong><?= number_format($data['attendance_summary']['absent']) ?></strong><small>Recorded Absent marks only</small></article>
        <article class="ana-kpi"><span>Late arrivals</span><strong><?= number_format($data['attendance_summary']['late']) ?></strong><small>Late counts as attended in the rate</small></article>
    </section>
    <div class="ana-grid">
        <section class="ana-card"><div class="ana-card-head"><div><h2><?= ucfirst($filters['attendance_interval']) ?> attendance trend</h2><p>Attendance by recorded student-day; date range defaults to the last 30 days.</p></div></div><div class="ana-card-body"><?= $renderLine($data['attendance_trend'], 'attendance_percent', 'period', '#2785a4') ?></div></section>
        <section class="ana-card"><div class="ana-card-head"><div><h2>Attendance by gender</h2><p>Rate calculated from recorded attendance entries.</p></div></div><div class="ana-table-wrap"><table class="ana-table"><thead><tr><th>Gender</th><th>Rate</th><th>Recorded entries</th></tr></thead><tbody><?php if ($data['attendance_by_gender'] === []): ?><tr class="empty-row"><td colspan="3">No attendance records in this range.</td></tr><?php else: foreach ($data['attendance_by_gender'] as $row): ?><tr><td><?= $escape($row['gender']) ?></td><td><?= $percent($row['attendance_percent']) ?></td><td><?= number_format((int)$row['records']) ?></td></tr><?php endforeach; endif; ?></tbody></table></div></section>
    </div>
    <section class="ana-card"><div class="ana-card-head"><div><h2>Attendance by class and stream</h2><p>Includes late arrivals in the attendance rate; shows recorded denominator and late count.</p></div></div>
        <div class="table-tools"><input class="ana-control" type="search" placeholder="Search classes" data-table-search="attendance-class-table"><div class="pager"><button class="ana-btn" type="button" data-page-prev="attendance-class-table">Previous</button><span data-page-label="attendance-class-table"></span><button class="ana-btn" type="button" data-page-next="attendance-class-table">Next</button></div></div>
        <div class="ana-table-wrap"><table class="ana-table" id="attendance-class-table"><thead><tr><th>Class</th><th>Stream</th><th>Attendance rate</th><th>Recorded entries</th><th>Late</th></tr></thead><tbody><?php if ($data['attendance_by_class'] === []): ?><tr class="empty-row"><td colspan="5">No attendance records in this range.</td></tr><?php else: foreach ($data['attendance_by_class'] as $row): ?><tr><td><a href="<?= $escape($drillUrl(['grade_id' => (int)$row['grade_id'], 'stream_id' => 0])) ?>"><?= $escape($row['grade_name']) ?></a></td><td><a href="<?= $escape($drillUrl(['grade_id' => (int)$row['grade_id'], 'stream_id' => (int)$row['stream_id']])) ?>"><?= $escape($row['stream_name']) ?></a></td><td><?= $percent($row['attendance_percent']) ?></td><td><?= number_format((int)$row['records']) ?></td><td><?= number_format((int)$row['late_count']) ?></td></tr><?php endforeach; endif; ?></tbody></table></div>
    </section>
    <?php if ($canManageReports): ?><section class="ana-card"><div class="ana-card-head"><div><h2>Frequent absentee follow-up</h2><p>Identifies learners with at least three recorded absences in the selected date range.</p></div></div><div class="ana-table-wrap"><table class="ana-table"><thead><tr><th>Learner</th><th>Class / stream</th><th>Recorded absences</th></tr></thead><tbody><?php if ($data['frequent_absentees'] === []): ?><tr class="empty-row"><td colspan="3">No learners meet the frequent-absence threshold.</td></tr><?php else: foreach ($data['frequent_absentees'] as $row): ?><tr><td><a href="/students/<?= (int)$row['id'] ?>"><?= $escape($row['first_name'] . ' ' . $row['last_name']) ?></a></td><td><?= $escape($row['grade_name'] . ' · ' . $row['stream_name']) ?></td><td><?= number_format((int)$row['absence_count']) ?></td></tr><?php endforeach; endif; ?></tbody></table></div></section><?php endif; ?>
    <?php endif; ?>

    <?php if ($canViewRoster): ?>
    <div class="section-title" id="analytics-enrolment"><h2>Enrolment analytics</h2><span>Admissions by date; active population by current roster</span></div>
    <section class="ana-kpis">
        <article class="ana-kpi"><span>New admissions in period</span><strong><?= number_format($overview['new_admissions']) ?></strong><small><?= $escape($filters['date_from'] ?: substr($filters['year'],0,4) . '-01-01') ?> — <?= $escape($filters['date_to'] ?: substr($filters['year'],0,4) . '-12-31') ?></small></article>
        <article class="ana-kpi"><span>Currently transferred</span><strong><?= number_format($overview['transferred']) ?></strong><small>Students with current Transferred status</small></article>
        <article class="ana-kpi"><span>Documented withdrawals</span><strong><?= number_format($overview['withdrawals']) ?></strong><small>Only explicitly tagged withdrawal records</small></article>
        <article class="ana-kpi"><span>Student-to-teacher ratio</span><strong class="ratio"><?= $overview['student_teacher_ratio'] === null ? '—' : '1 : ' . number_format((float)$overview['student_teacher_ratio'], 1) ?></strong><small>Selected active roster / active teachers</small></article>
    </section>
    <div class="ana-grid">
        <section class="ana-card"><div class="ana-card-head"><div><h2>Admissions trend</h2><p>Monthly admission records in the selected academic year or date range.</p></div></div><div class="ana-card-body">
            <?php if ($data['enrollment_trend'] === []): ?><p class="empty-note">No admissions match this period.</p><?php else: ?><?= $renderBars($data['enrollment_trend'], 'label', 'total', '#7b63c7') ?><?php endif; ?>
        </div></section>
        <section class="ana-card"><div class="ana-card-head"><div><h2>Population by class</h2><p>Current active learners in the selected class and stream scope.</p></div></div><div class="ana-card-body"><?= $renderBars($data['by_grade'], 'name', 'total', '#168454', static fn(array $row): string => $drillUrl(['grade_id' => (int)$row['id'], 'stream_id' => 0])) ?></div></section>
    </div>
    <section class="ana-card"><div class="ana-card-head"><div><h2>Gender distribution</h2><p>Current active learner population.</p></div></div><div class="ana-card-body donut-wrap">
        <?php $genderTotal = max(1, $overview['male'] + $overview['female'] + $overview['other_gender']); $maleShare = ($overview['male'] / $genderTotal) * 100; $femaleShare = (($overview['male'] + $overview['female']) / $genderTotal) * 100; ?>
        <div class="donut" role="img" aria-label="Gender distribution" style="--male:<?= number_format($maleShare,2,'.','') ?>%;--female:<?= number_format($femaleShare,2,'.','') ?>%"></div>
        <div class="donut-key"><span><strong>Male:</strong> <?= number_format($overview['male']) ?></span><span><strong>Female:</strong> <?= number_format($overview['female']) ?></span><span><strong>Other / unspecified:</strong> <?= number_format($overview['other_gender']) ?></span></div>
    </div></section>
        <?php endif; ?>

    <?php if ($canViewFinance && $finance !== null): ?>
    <div class="section-title" id="analytics-finance"><h2>Financial analytics</h2><span>Approved Finance ledger entries only</span></div>
    <section class="ana-kpis">
        <article class="ana-kpi"><span>Total fees billed</span><strong><?= $money($finance['billed']) ?></strong><small><?= number_format($finance['invoice_count']) ?> non-cancelled invoices</small></article>
        <article class="ana-kpi"><span>Approved payments collected</span><strong><?= $money($finance['collected']) ?></strong><small>Uses approved payment reviews; date range applies to payment date</small></article>
        <article class="ana-kpi"><span>Outstanding fees</span><strong><?= $money($finance['outstanding']) ?></strong><small>Current invoice balances</small></article>
        <article class="ana-kpi"><span>Collection percentage</span><strong><?= $percent($finance['collection_percent']) ?></strong><small>Approved payments / fees billed</small></article>
    </section>
    <div class="ana-grid">
        <section class="ana-card"><div class="ana-card-head"><div><h2>Collections by payment method</h2><p>Approved payments in the selected invoice and date scope.</p></div></div><div class="ana-card-body"><?= $renderBars($finance['payments_by_method'], 'payment_method', 'total', '#2785a4') ?></div></section>
        <section class="ana-card"><div class="ana-card-head"><div><h2>Fees by term</h2><p>Billed and outstanding values follow the same selected class and year scope.</p></div></div><div class="ana-table-wrap"><table class="ana-table"><thead><tr><th>Term</th><th>Billed</th><th>Collected</th><th>Outstanding</th></tr></thead><tbody><?php if ($finance['fees_by_term'] === []): ?><tr class="empty-row"><td colspan="4">No invoices match these filters.</td></tr><?php else: foreach ($finance['fees_by_term'] as $row): ?><tr><td>Term <?= (int)$row['term'] ?></td><td><?= $money($row['billed']) ?></td><td><?= $money($row['collected']) ?></td><td><?= $money($row['outstanding']) ?></td></tr><?php endforeach; endif; ?></tbody></table></div></section>
    </div>
    <section class="ana-card"><div class="ana-card-head"><div><h2>Fee collection by class and stream</h2><p>Collected amount is the sum of approved payments linked to invoices in each class grouping.</p></div></div><div class="ana-table-wrap"><table class="ana-table"><thead><tr><th>Class</th><th>Stream</th><th>Billed</th><th>Collected</th><th>Outstanding</th></tr></thead><tbody><?php if ($finance['fees_by_class'] === []): ?><tr class="empty-row"><td colspan="5">No invoices match these filters.</td></tr><?php else: foreach ($finance['fees_by_class'] as $row): ?><tr><td><?= $escape($row['grade_name'] ?? 'Unassigned') ?></td><td><?= $escape($row['stream_name'] ?? 'Unassigned') ?></td><td><?= $money($row['billed']) ?></td><td><?= $money($row['collected']) ?></td><td><?= $money($row['outstanding']) ?></td></tr><?php endforeach; endif; ?></tbody></table></div></section>
    <?php if ($canManageReports): ?><section class="ana-card"><div class="ana-card-head"><div><h2>Outstanding student accounts</h2><p>Individual student balances are available only to report managers with Finance access.</p></div></div><div class="table-tools"><input class="ana-control" type="search" placeholder="Search accounts" data-table-search="outstanding-table"><div class="pager"><button class="ana-btn" type="button" data-page-prev="outstanding-table">Previous</button><span data-page-label="outstanding-table"></span><button class="ana-btn" type="button" data-page-next="outstanding-table">Next</button></div></div><div class="ana-table-wrap"><table class="ana-table" id="outstanding-table"><thead><tr><th>Learner</th><th>Class / stream</th><th>Invoice</th><th>Year / term</th><th>Balance</th></tr></thead><tbody><?php if ($finance['outstanding_students'] === []): ?><tr class="empty-row"><td colspan="5">No outstanding student accounts match these filters.</td></tr><?php else: foreach ($finance['outstanding_students'] as $row): ?><tr><td><a href="/students/<?= (int)$row['id'] ?>"><?= $escape($row['first_name'] . ' ' . $row['last_name']) ?></a><br><span class="muted"><?= $escape($row['admission_number']) ?></span></td><td><?= $escape(($row['grade_name'] ?? 'Unassigned') . ' · ' . ($row['stream_name'] ?? 'Unassigned')) ?></td><td><?= $escape($row['invoice_number']) ?></td><td><?= $escape($row['academic_year']) ?> / T<?= (int)$row['term'] ?></td><td><?= $money($row['balance']) ?></td></tr><?php endforeach; endif; ?></tbody></table></div></section><?php endif; ?>
    <?php elseif (!$canViewFinance): ?>
        <div class="section-title"><h2>Financial analytics</h2></div><section class="ana-card"><div class="ana-card-body privacy-note">School-wide financial totals are hidden because this account does not have Finance management permission.</div></section>
    <?php endif; ?>

    <p class="muted" style="padding:.25rem 0 1rem">Definitions: numeric means normalize marks to percentages and weight subject means equally; CBC levels are shown separately. X (missing) and Y (irregular) marks are never included in numeric averages. Attendance is based on recorded student-day entries, with Present and Late counted as attended; it is not an unrecorded-day attendance estimate.</p>
</main>
</div></div>
<script>
(() => {
    document.querySelectorAll('[data-table-search]').forEach((input) => {
        const table = document.getElementById(input.dataset.tableSearch);
        if (!table) return;
        const body = table.tBodies[0];
        const rows = Array.from(body.rows).filter((row) => !row.classList.contains('empty-row'));
        const pageSize = 10;
        let currentPage = 0;
        let sortColumn = -1;
        let sortDirection = 1;
        const label = document.querySelector(`[data-page-label="${table.id}"]`);
        const previous = document.querySelector(`[data-page-prev="${table.id}"]`);
        const next = document.querySelector(`[data-page-next="${table.id}"]`);
        const filteredRows = () => rows.filter((row) => row.innerText.toLowerCase().includes(input.value.toLowerCase()));
        const render = () => {
            let visible = filteredRows();
            if (sortColumn >= 0) {
                visible.sort((left, right) => {
                    const a = left.cells[sortColumn]?.innerText.trim() ?? '';
                    const b = right.cells[sortColumn]?.innerText.trim() ?? '';
                    const numberA = Number(a.replace(/[^\d.-]/g, ''));
                    const numberB = Number(b.replace(/[^\d.-]/g, ''));
                    const comparison = Number.isFinite(numberA) && Number.isFinite(numberB)
                        ? numberA - numberB
                        : a.localeCompare(b);
                    return comparison * sortDirection;
                });
            }
            const pageCount = Math.max(1, Math.ceil(visible.length / pageSize));
            currentPage = Math.min(currentPage, pageCount - 1);
            body.replaceChildren(...visible.slice(currentPage * pageSize, (currentPage + 1) * pageSize));
            if (label) label.textContent = visible.length ? `${currentPage + 1} / ${pageCount} · ${visible.length} rows` : 'No matches';
            if (previous) previous.disabled = currentPage === 0;
            if (next) next.disabled = currentPage >= pageCount - 1;
        };
        input.addEventListener('input', () => { currentPage = 0; render(); });
        previous?.addEventListener('click', () => { currentPage = Math.max(0, currentPage - 1); render(); });
        next?.addEventListener('click', () => { currentPage++; render(); });
        table.querySelectorAll('thead th').forEach((header, index) => {
            header.addEventListener('click', () => {
                sortDirection = sortColumn === index ? -sortDirection : 1;
                sortColumn = index;
                render();
            });
        });
        render();
    });
})();
</script>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
