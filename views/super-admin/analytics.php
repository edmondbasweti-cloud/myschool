<?php
$h = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$usage = is_array($usage ?? null) ? $usage : [];
$moduleLabels = [
    'academics' => 'Academics & grading',
    'administration' => 'School administration',
    'attendance' => 'Attendance',
    'communication' => 'Communication',
    'dashboard' => 'Dashboard',
    'events' => 'Events',
    'finance' => 'Finance',
    'library' => 'Library',
    'learning' => 'Digital learning',
    'reports' => 'Reports & analytics',
    'staff' => 'Staff management',
    'student_support' => 'Student support',
    'students' => 'Student management',
    'timetables' => 'Timetables',
    'transport' => 'Transport',
];
$totalRequests = 0;
$moduleTotals = [];
$moduleSchools = [];
$schoolActivity = [];

foreach ($usage as $row) {
    $totalRequests += (int)($row['total_requests'] ?? 0);
    $schoolModules = is_array($row['module_usage'] ?? null) ? $row['module_usage'] : [];
    foreach ($schoolModules as $module => $count) {
        $count = (int)$count;
        if ($count <= 0) {
            continue;
        }
        $moduleTotals[$module] = ($moduleTotals[$module] ?? 0) + $count;
        $moduleSchools[$module] = ($moduleSchools[$module] ?? 0) + 1;
    }

    arsort($schoolModules);
    $topModule = $schoolModules !== [] ? (string)array_key_first($schoolModules) : null;
    $schoolActivity[] = [
        'name' => (string)($row['name'] ?? ''),
        'slug' => (string)($row['slug'] ?? ''),
        'module_requests' => array_sum(array_map('intval', $schoolModules)),
        'top_module' => $topModule,
    ];
}

arsort($moduleTotals);
$schoolActivity = array_values(array_filter(
    $schoolActivity,
    static fn(array $school): bool => $school['module_requests'] > 0
));
usort($schoolActivity, static fn(array $a, array $b): int => $b['module_requests'] <=> $a['module_requests']);
$rankedModules = array_slice($moduleTotals, 0, 6, true);
$rankedSchools = array_slice($schoolActivity, 0, 5);
$totalModuleRequests = array_sum($moduleTotals);
$maxModuleRequests = $rankedModules !== [] ? max($rankedModules) : 1;
$mostUsedModule = $moduleTotals !== [] ? (string)array_key_first($moduleTotals) : null;
$planLabel = static fn(string $plan): string => ucwords(str_replace(['_', '-'], ' ', strtolower($plan)));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $h($title ?? 'Platform Analytics') ?></title>
    <?php require __DIR__ . '/partials/layout-styles.php'; ?>
    <style>
        *{box-sizing:border-box}
        .analytics-page{margin:0 auto;max-width:1450px;padding:26px 32px 48px}
        .analytics-heading{align-items:flex-end;display:flex;gap:16px;justify-content:space-between;margin-bottom:18px}
        .eyebrow{color:var(--platform-green);font-size:10px;font-weight:800;letter-spacing:.12em;text-transform:uppercase}
        .analytics-heading h1{font-size:24px;letter-spacing:-.025em;margin:4px 0 3px}
        .analytics-heading p{color:var(--platform-muted);font-size:12px;margin:0}
        .period-chip{background:#fff;border:1px solid var(--platform-line);border-radius:8px;color:#52665a;font-size:11px;font-weight:750;padding:9px 12px;white-space:nowrap}
        .kpi-grid{display:grid;gap:10px;grid-template-columns:repeat(4,minmax(0,1fr));margin-bottom:14px}
        .kpi{background:#fff;border-radius:12px;box-shadow:0 4px 16px rgba(20,52,36,.07);min-width:0;padding:16px 18px}
        .kpi-label{color:var(--platform-muted);font-size:10px;font-weight:700;letter-spacing:.06em;text-transform:uppercase}
        .kpi-value{color:var(--platform-ink);font-size:24px;font-weight:750;letter-spacing:-.03em;margin:6px 0 3px;overflow-wrap:anywhere}
        .kpi-sub{color:var(--platform-muted);font-size:10px}
        .kpi:nth-child(1){background:linear-gradient(160deg,#eff6ff,#fff 68%)}.kpi:nth-child(1) .kpi-value{color:#1d4ed8}
        .kpi:nth-child(2){background:linear-gradient(160deg,#ecfdf5,#fff 68%)}.kpi:nth-child(2) .kpi-value{color:#047857}
        .kpi:nth-child(3){background:linear-gradient(160deg,#f5f3ff,#fff 68%)}.kpi:nth-child(3) .kpi-value{color:#6d28d9}
        .kpi:nth-child(4){background:linear-gradient(160deg,#fffbeb,#fff 68%)}.kpi:nth-child(4) .kpi-value{color:#b45309}
        .analytics-grid{display:grid;gap:14px;grid-template-columns:repeat(2,minmax(0,1fr));margin-bottom:14px}
        .analytics-card{background:#fff;border-radius:12px;box-shadow:0 4px 16px rgba(20,52,36,.07);min-width:0;overflow:hidden}
        .card-head{align-items:flex-start;border-bottom:1px solid var(--platform-line);display:flex;gap:12px;justify-content:space-between;padding:16px 18px}
        .card-head h2{font-size:14px;margin:0}
        .card-head p{color:var(--platform-muted);font-size:10px;line-height:1.5;margin:4px 0 0}
        .card-tag{background:#f1f5f2;border-radius:999px;color:#4a5e51;font-size:9px;font-weight:750;padding:5px 8px;white-space:nowrap}
        .rank-list{display:grid;gap:13px;padding:16px 18px}
        .rank-row{align-items:center;display:grid;gap:9px;grid-template-columns:24px minmax(0,1fr) auto}
        .rank-number{align-items:center;background:#f1f5f2;border-radius:6px;color:#52665a;display:inline-flex;font-size:9px;font-weight:800;height:24px;justify-content:center}
        .rank-main{min-width:0}
        .rank-label{align-items:center;display:flex;font-size:11px;gap:8px;justify-content:space-between;margin-bottom:5px}
        .rank-label strong{font-size:11px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .rank-meta{color:var(--platform-muted);font-size:9px;white-space:nowrap}
        .bar-track{background:#edf2ef;border-radius:999px;height:7px;overflow:hidden}
        .bar-track span{background:linear-gradient(90deg,#087a48,#34d399);border-radius:inherit;display:block;height:100%}
        .rank-count{color:#065f46;font-size:10px;font-weight:750;white-space:nowrap}
        .school-rank{align-items:center;display:grid;gap:9px;grid-template-columns:24px minmax(0,1fr) auto;padding:10px 18px}
        .school-rank+.school-rank{border-top:1px solid #edf1ee}
        .school-name{font-size:11px;font-weight:700;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .school-slug{color:var(--platform-muted);display:block;font-size:9px;margin-top:3px}
        .school-top-module{color:#52665a;font-size:9px;margin-top:4px}
        .empty-note{color:var(--platform-muted);font-size:11px;line-height:1.55;padding:18px;text-align:center}
        .table-card{margin-top:14px}
        .table-wrap{max-width:100%;overflow-x:auto}
        table{border-collapse:collapse;min-width:920px;text-align:left;width:100%}
        th{background:#f8fbf9;color:var(--platform-muted);font-size:9px;font-weight:750;letter-spacing:.06em;padding:11px 12px;text-transform:uppercase}
        td{border-top:1px solid #edf1ee;font-size:10px;padding:11px 12px;vertical-align:middle}
        .school-cell strong{display:block;font-size:11px}
        .school-cell span{color:var(--platform-muted);display:block;font-size:9px;margin-top:3px}
        .plan-chip,.module-chip{background:#f1f5f2;border-radius:999px;color:#4a5e51;display:inline-block;font-size:9px;font-weight:700;padding:4px 8px;white-space:nowrap}
        .module-chip{background:#eaf5ee;color:#17653a}
        .numeric{font-variant-numeric:tabular-nums;white-space:nowrap}
        .analytics-note{background:#f3f8f4;border:1px solid #dfebe2;border-radius:9px;color:#607267;font-size:10px;line-height:1.55;margin-top:14px;padding:11px 13px}
        @media(max-width:1000px){.kpi-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.analytics-grid{grid-template-columns:1fr}}
        @media(max-width:700px){.analytics-page{padding:18px 15px 34px}.analytics-heading{align-items:flex-start;flex-direction:column}.period-chip{padding:7px 10px}.kpi{padding:14px}.kpi-value{font-size:21px}}
    </style>
</head>
<body>
<?php require __DIR__ . '/partials/layout-start.php'; ?>
<div class="platform-content-area">
    <main class="analytics-page">
        <header class="analytics-heading">
            <div>
                <div class="eyebrow">Platform insights</div>
                <h1>School usage analytics</h1>
                <p>Compare school activity and see which areas of the system are used most.</p>
            </div>
            <span class="period-chip">Last 30 days</span>
        </header>

        <section class="kpi-grid" aria-label="Platform usage summary">
            <article class="kpi">
                <div class="kpi-label">Active schools</div>
                <div class="kpi-value"><?= number_format(count($usage)) ?></div>
                <div class="kpi-sub">Included in this report</div>
            </article>
            <article class="kpi">
                <div class="kpi-label">School requests</div>
                <div class="kpi-value"><?= number_format($totalRequests) ?></div>
                <div class="kpi-sub">All tracked requests in the period</div>
            </article>
            <article class="kpi">
                <div class="kpi-label">Module requests</div>
                <div class="kpi-value"><?= number_format($totalModuleRequests) ?></div>
                <div class="kpi-sub">Requests assigned to a school module</div>
            </article>
            <article class="kpi">
                <div class="kpi-label">Most requested module</div>
                <div class="kpi-value"><?= $mostUsedModule !== null ? $h($moduleLabels[$mostUsedModule] ?? ucwords(str_replace('_', ' ', $mostUsedModule))) : '—' ?></div>
                <div class="kpi-sub">Across tracked school activity</div>
            </article>
        </section>

        <section class="analytics-grid" aria-label="School activity rankings">
            <article class="analytics-card">
                <header class="card-head">
                    <div><h2>Most-used school modules</h2><p>Ranked by requests to each school area across active tenants.</p></div>
                    <span class="card-tag">TOP <?= count($rankedModules) ?></span>
                </header>
                <?php if ($rankedModules === []): ?>
                    <p class="empty-note">No categorized module activity has been collected yet. Module tracking starts with this release; earlier requests were not stored by area.</p>
                <?php else: ?>
                    <div class="rank-list">
                        <?php $rank = 0; foreach ($rankedModules as $module => $count): $rank++; ?>
                            <?php $share = $totalModuleRequests > 0 ? (int)round($count / $totalModuleRequests * 100) : 0; ?>
                            <div class="rank-row">
                                <span class="rank-number"><?= $rank ?></span>
                                <div class="rank-main">
                                    <div class="rank-label">
                                        <strong><?= $h($moduleLabels[$module] ?? ucwords(str_replace('_', ' ', (string)$module))) ?></strong>
                                        <span class="rank-meta"><?= (int)($moduleSchools[$module] ?? 0) ?> schools · <?= $share ?>%</span>
                                    </div>
                                    <div class="bar-track"><span style="width:<?= (int)round($count / $maxModuleRequests * 100) ?>%"></span></div>
                                </div>
                                <span class="rank-count"><?= number_format($count) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </article>

            <article class="analytics-card">
                <header class="card-head">
                    <div><h2>Schools by module activity</h2><p>Schools with the highest number of categorized requests.</p></div>
                    <span class="card-tag">TOP <?= count($rankedSchools) ?></span>
                </header>
                <?php if ($totalModuleRequests === 0): ?>
                    <p class="empty-note">School rankings will appear after module activity is recorded.</p>
                <?php else: ?>
                    <?php foreach ($rankedSchools as $index => $school): ?>
                        <div class="school-rank">
                            <span class="rank-number"><?= $index + 1 ?></span>
                            <div>
                                <div class="school-name"><?= $h($school['name']) ?></div>
                                <span class="school-slug"><?= $h($school['slug']) ?></span>
                                <div class="school-top-module">Most requested: <?= $h($school['top_module'] !== null ? ($moduleLabels[$school['top_module']] ?? ucwords(str_replace('_', ' ', $school['top_module']))) : 'No module data') ?></div>
                            </div>
                            <span class="rank-count"><?= number_format($school['module_requests']) ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </article>
        </section>

        <section class="analytics-card table-card">
            <header class="card-head">
                <div><h2>Usage by school</h2><p>Compare requests, module usage, peak daily users, and storage for each active school.</p></div>
                <span class="card-tag"><?= count($usage) ?> SCHOOLS</span>
            </header>
            <?php if ($usage === []): ?>
                <p class="empty-note">No tenant usage data is available yet.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>School</th><th>Plan</th><th>Requests</th><th>Most requested module</th><th>Module requests</th><th>Peak daily users</th><th>Upload storage</th><th>Database size</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($usage as $row): ?>
                            <?php
                            $schoolModules = is_array($row['module_usage'] ?? null) ? $row['module_usage'] : [];
                            arsort($schoolModules);
                            $topModule = $schoolModules !== [] ? (string)array_key_first($schoolModules) : null;
                            $schoolModuleRequests = array_sum(array_map('intval', $schoolModules));
                            ?>
                            <tr>
                                <td class="school-cell"><strong><?= $h($row['name'] ?? '') ?></strong><span><?= $h($row['slug'] ?? '') ?></span></td>
                                <td><span class="plan-chip"><?= $h($planLabel((string)($row['plan'] ?? ''))) ?></span></td>
                                <td class="numeric"><?= number_format((int)($row['total_requests'] ?? 0)) ?></td>
                                <td><?= $topModule !== null ? '<span class="module-chip">' . $h($moduleLabels[$topModule] ?? ucwords(str_replace('_', ' ', $topModule))) . '</span>' : '<span class="rank-meta">No module data</span>' ?></td>
                                <td class="numeric"><?= number_format($schoolModuleRequests) ?></td>
                                <td class="numeric"><?= number_format((int)($row['max_daily_users'] ?? 0)) ?></td>
                                <td class="numeric"><?= number_format((float)($row['storage_mb'] ?? 0), 2) ?> MB</td>
                                <td class="numeric"><?= number_format((float)($row['db_size_mb'] ?? 0), 2) ?> MB</td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <p class="analytics-note"><strong>How to read this:</strong> “Module requests” counts authenticated school-user requests to mapped areas, including page loads and form submissions. This shows product usage, not the number of records created. Module-level history starts with this release; existing platform-wide request totals retain their prior history.</p>
    </main>
</div>
<?php require __DIR__ . '/partials/layout-end.php'; ?>
</body>
</html>
