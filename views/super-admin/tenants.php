<?php
$platformDashboard = !empty($platformDashboard);
$h = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$formatDate = static function ($value): string {
    $timestamp = $value ? strtotime((string)$value) : false;
    return $timestamp ? date('M j, Y', $timestamp) : 'Not set';
};
$formatKes = static function ($amount): string {
    $value = (float)$amount;
    $decimals = abs($value - round($value)) < 0.00001 ? 0 : 2;
    return 'KES ' . number_format($value, $decimals);
};
$formatPlan = static function ($plan): string {
    $code = strtolower((string)$plan);
    $labels = [
        'trial' => 'Free Trial',
        'free_trial' => 'Free Trial',
        'basic' => 'Starter',
        'starter' => 'Starter',
        'standard' => 'Standard',
        'premium' => 'Premium',
        'enterprise' => 'Legacy Enterprise',
    ];
    return $labels[$code] ?? ucwords(str_replace(['_', '-'], ' ', $code));
};
$plans = array_values(array_unique(array_map(
    static fn(array $tenant): string => strtolower((string)($tenant['plan'] ?? 'standard')),
    $tenants
)));
sort($plans);
$planMix = [];
$enrollmentLeaders = [];
foreach ($tenants as $tenant) {
    $planCode = strtolower(trim((string)($tenant['plan'] ?? 'standard')));
    $planCode = $planCode !== '' ? $planCode : 'standard';
    $planMix[$planCode] = ($planMix[$planCode] ?? 0) + 1;
    $schoolMetrics = $tenant['school_metrics'] ?? [];
    if (!empty($schoolMetrics['students_available']) && (int)($schoolMetrics['students_active'] ?? 0) > 0) {
        $enrollmentLeaders[] = [
            'name' => (string)($tenant['name'] ?? ''),
            'active_students' => (int)($schoolMetrics['students_active'] ?? 0),
        ];
    }
}
arsort($planMix);
usort($enrollmentLeaders, static fn(array $a, array $b): int => $b['active_students'] <=> $a['active_students']);
$enrollmentLeaders = array_slice($enrollmentLeaders, 0, 5);
$maxPlanCount = $planMix !== [] ? max($planMix) : 1;
$maxActiveStudents = $enrollmentLeaders !== []
    ? max(array_column($enrollmentLeaders, 'active_students'))
    : 1;
$totalSchools = (int)($summary['total'] ?? 0);
$connectedDatabases = (int)($summary['connected_databases'] ?? 0);
$connectionRate = $totalSchools > 0 ? (int)round($connectedDatabases / $totalSchools * 100) : 0;
$feesBilled = (float)($summary['fees_billed'] ?? 0);
$feesCollected = (float)($summary['fees_collected'] ?? 0);
$feesOutstanding = (float)($summary['fees_outstanding'] ?? 0);
$collectionRate = $feesBilled > 0 ? (int)round($feesCollected / $feesBilled * 100) : null;
$collectionBarWidth = $collectionRate !== null ? min(100, max(0, $collectionRate)) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $h($title) ?></title>
    <style>
        :root {
            color-scheme: light;
            --green: #087a48;
            --green-dark: #075d39;
            --green-soft: #eaf5ee;
            --ink: #20342a;
            --muted: #718078;
            --line: #e4ebe6;
            --surface: #fff;
            --page: #f4f8f5;
            --danger: #b42318;
        }
        * { box-sizing: border-box; }
        button, input, select { font: inherit; }
        a { color: inherit; text-decoration: none; }
        .content { margin: 0 auto; max-width: 1500px; padding: 24px 34px 40px; }
        .page-heading { align-items: flex-end; display: flex; justify-content: space-between; gap: 16px; margin-bottom: 16px; }
        .eyebrow { color: var(--green); font-size: 10px; font-weight: 750; letter-spacing: .12em; text-transform: uppercase; }
        h1 { font-size: 23px; letter-spacing: -.025em; margin: 3px 0 2px; }
        .subtitle { color: var(--muted); font-size: 13px; margin: 0; }
        .button {
            align-items: center;
            border: 1px solid transparent;
            border-radius: 8px;
            cursor: pointer;
            display: inline-flex;
            font-size: 12px;
            font-weight: 700;
            gap: 7px;
            justify-content: center;
            min-height: 34px;
            padding: 0 12px;
            transition: background .15s ease, border-color .15s ease;
        }
        .button-primary { background: var(--green); color: #fff; }
        .button-primary:hover { background: var(--green-dark); }
        .button-light { background: #fff; border-color: var(--line); color: var(--ink); }
        .button-light:hover { background: #f8fbf9; border-color: #cbd9ce; }
        .notice { border-radius: 8px; margin: 0 0 18px; padding: 12px 15px; }
        .notice-success { background: #eaf6ed; border: 1px solid #cae8d2; color: #17653a; }
        .notice-error { background: #fff0ef; border: 1px solid #f4cfcc; color: #9c241b; }
        .credential-tools { align-items: center; display: flex; flex-wrap: wrap; gap: 9px; margin-top: 8px; }
        .credential-tools code { background: #fff; border: 1px solid #cae8d2; border-radius: 5px; font-size: 13px; padding: 4px 7px; }
        .credential-copy-status { font-size: 11px; }
        .reset-password-form { margin-top: 8px; }
        .metrics { display: grid; gap: 10px; grid-template-columns: repeat(6, minmax(0, 1fr)); margin-bottom: 16px; }
        .metric {
            background: var(--surface);
            border: 0;
            border-radius: 11px;
            min-height: 88px;
            padding: 12px 15px;
            box-shadow: 0 7px 20px rgba(32,52,42,.06);
        }
        .metric-label { color: var(--muted); font-size: 10px; font-weight: 650; }
        .metric-value { font-size: 21px; font-weight: 750; letter-spacing: -.03em; margin-top: 4px; }
        .metric-note { color: var(--muted); font-size: 9px; margin-top: 2px; }
        .metric-mark { background: var(--green-soft); border-radius: 7px; color: var(--green); float: right; font-size: 9px; font-weight: 800; padding: 4px 6px; }
        .metric:nth-child(1) { background: linear-gradient(180deg,#eff6ff 0,#fff 76%); }
        .metric:nth-child(1) .metric-mark { background-color: #dbeafe; color: #1d4ed8; }
        .metric:nth-child(1) .metric-value { color: #1d4ed8; }
        .metric:nth-child(2) { background: linear-gradient(180deg,#ecfdf5 0,#fff 76%); }
        .metric:nth-child(2) .metric-mark { background-color: #d1fae5; color: #047857; }
        .metric:nth-child(2) .metric-value { color: #047857; }
        .metric:nth-child(3) { background: linear-gradient(180deg,#f1f5f9 0,#fff 76%); }
        .metric:nth-child(3) .metric-mark { background-color: #e2e8f0; color: #475569; }
        .metric:nth-child(3) .metric-value { color: #475569; }
        .metric:nth-child(4) { background: linear-gradient(180deg,#fffbeb 0,#fff 76%); }
        .metric:nth-child(4) .metric-mark { background-color: #fef3c7; color: #b45309; }
        .metric:nth-child(4) .metric-value { color: #b45309; }
        .metric:nth-child(5) { background: linear-gradient(180deg,#f5f3ff 0,#fff 76%); }
        .metric:nth-child(5) .metric-mark { background-color: #ede9fe; color: #6d28d9; }
        .metric:nth-child(5) .metric-value { color: #6d28d9; }
        .metric:nth-child(6) { background: linear-gradient(180deg,#ecfeff 0,#fff 76%); }
        .metric:nth-child(6) .metric-mark { background-color: #cffafe; color: #0e7490; }
        .metric:nth-child(6) .metric-value { color: #0e7490; }
        .analytics-grid { display: grid; gap: 14px; grid-template-columns: repeat(2,minmax(0,1fr)); margin: 0 0 22px; }
        .analytics-card { background: #fff; border: 0; border-radius: 11px; min-width: 0; padding: 18px 20px; box-shadow: 0 7px 20px rgba(32,52,42,.06); }
        .analytics-card h2 { font-size: 14px; margin: 0; }
        .analytics-card-heading { align-items: flex-start; display: flex; justify-content: space-between; gap: 12px; margin-bottom: 15px; }
        .analytics-card-heading p { color: var(--muted); font-size: 10px; margin: 4px 0 0; }
        .analytics-tag { background: #f1f5f9; border-radius: 999px; color: #475569; font-size: 9px; font-weight: 750; padding: 5px 8px; white-space: nowrap; }
        .analytics-bar-row + .analytics-bar-row { margin-top: 12px; }
        .analytics-bar-label { align-items: center; color: var(--ink); display: flex; font-size: 11px; justify-content: space-between; margin-bottom: 5px; }
        .analytics-bar-label strong { font-size: 11px; }
        .analytics-track { background: #edf2ef; border-radius: 999px; height: 8px; overflow: hidden; }
        .analytics-track > span { background: linear-gradient(90deg,#7c3aed,#a78bfa); border-radius: inherit; display: block; height: 100%; min-width: 0; }
        .analytics-track--blue > span { background: linear-gradient(90deg,#2563eb,#60a5fa); }
        .analytics-track--green > span { background: linear-gradient(90deg,#059669,#34d399); }
        .analytics-track--amber > span { background: linear-gradient(90deg,#d97706,#fbbf24); }
        .analytics-legend { color: var(--muted); display: flex; flex-wrap: wrap; font-size: 10px; gap: 8px 18px; justify-content: space-between; margin-top: 10px; }
        .analytics-legend strong { color: var(--ink); }
        .analytics-value-row { display: grid; gap: 10px; grid-template-columns: repeat(3,minmax(0,1fr)); margin-top: 15px; }
        .analytics-value { background: #f8faf9; border-radius: 8px; min-width: 0; padding: 9px; }
        .analytics-value span { color: var(--muted); display: block; font-size: 9px; }
        .analytics-value strong { color: var(--ink); display: block; font-size: 11px; margin-top: 4px; overflow-wrap: anywhere; }
        .leader-list { display: grid; gap: 11px; }
        .leader-row { align-items: center; display: grid; gap: 10px; grid-template-columns: 25px minmax(0,1fr) auto; }
        .leader-rank { align-items: center; background: #fffbeb; border-radius: 7px; color: #b45309; display: inline-flex; font-size: 9px; font-weight: 800; height: 25px; justify-content: center; }
        .leader-name { font-size: 11px; font-weight: 700; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .leader-row .analytics-track { margin-top: 5px; }
        .leader-count { color: #92400e; font-size: 10px; font-weight: 750; white-space: nowrap; }
        .analytics-empty { color: var(--muted); font-size: 11px; padding: 12px 0; }
        .panel { background: var(--surface); border: 0; border-radius: 11px; box-shadow: 0 7px 20px rgba(32,52,42,.06); overflow: visible; }
        .panel-heading { align-items: center; border-bottom: 1px solid var(--line); display: flex; justify-content: space-between; gap: 16px; padding: 18px 20px; }
        .panel-heading h2 { font-size: 15px; margin: 0; }
        .panel-heading p { color: var(--muted); font-size: 11px; margin: 3px 0 0; }
        .filters { align-items: center; display: flex; flex-wrap: wrap; gap: 9px; padding: 16px 20px; }
        .search-wrap { flex: 1 1 250px; position: relative; }
        .search-mark { color: #8a9a91; left: 12px; position: absolute; top: 8px; }
        .control {
            background: #fff;
            border: 1px solid #dce5de;
            border-radius: 7px;
            color: var(--ink);
            height: 36px;
            outline: none;
            padding: 0 11px;
        }
        .control:focus { border-color: #70b58b; box-shadow: 0 0 0 3px rgba(8,122,72,.1); }
        .search-input { padding-left: 34px; width: 100%; }
        .filter-select { min-width: 130px; }
        .connection-select { min-width: 165px; }
        .result-count { color: var(--muted); font-size: 11px; margin-left: auto; white-space: nowrap; }
        .table-wrap { max-width: 100%; }
        table { border-collapse: collapse; table-layout: fixed; text-align: left; width: 100%; }
        th {
            background: #f8fbf9;
            color: #718078;
            font-size: 10px;
            font-weight: 750;
            letter-spacing: .06em;
            overflow-wrap: anywhere;
            padding: 11px 9px;
            text-transform: uppercase;
        }
        td { border-top: 1px solid #edf1ee; overflow-wrap: anywhere; padding: 13px 9px; vertical-align: middle; }
        tbody tr.tenant-row:hover { background: #fbfdfb; }
        .school-name { font-size: 12px; font-weight: 700; }
        .secondary { color: var(--muted); display: block; font-size: 10px; margin-top: 3px; }
        .school-metric { font-size: 12px; font-weight: 750; white-space: nowrap; }
        .unavailable { color: #9c241b; font-size: 11px; font-weight: 700; }
        .domain-text, .database-text { font-size: 11px; overflow-wrap: anywhere; }
        .plan-chip, .status-chip { border-radius: 20px; display: inline-flex; font-size: 10px; font-weight: 700; padding: 4px 9px; }
        .plan-chip { background: #f1f5f2; color: #4a5e51; text-transform: capitalize; }
        .status-active { background: #e9f6ed; color: #17653a; }
        .status-inactive { background: #f2f3f2; color: #66716a; }
        .row-actions { align-items: center; display: flex; flex-wrap: wrap; gap: 8px; }
        .action-link { color: var(--green-dark); cursor: pointer; font-size: 11px; font-weight: 700; }
        .action-link:hover { text-decoration: underline; }
        .action-danger { color: var(--danger); }
        .action-button {
            background: #fff;
            border: 1px solid #dce5de;
            border-radius: 7px;
            color: var(--green-dark);
            cursor: pointer;
            font-size: 11px;
            font-weight: 700;
            padding: 6px 9px;
        }
        .action-button:hover { background: #f8fbf9; }
        .action-button.action-danger { border-color: #f1cbc8; color: var(--danger); }
        .details-trigger { background: transparent !important; border: 0; padding: 0; }
        .tenant-details-dialog {
            border: 1px solid var(--line);
            border-radius: 14px;
            box-shadow: 0 24px 70px rgba(16, 44, 28, .28);
            color: var(--ink);
            max-height: min(86vh, 800px);
            max-width: none;
            overflow: auto;
            padding: 0;
            width: min(760px, calc(100vw - 32px));
        }
        .tenant-details-dialog::backdrop { background: rgba(15, 35, 23, .56); backdrop-filter: blur(2px); }
        .detail-dialog-header {
            align-items: flex-start;
            background: #fff;
            border-bottom: 1px solid var(--line);
            display: flex;
            justify-content: space-between;
            padding: 17px 20px;
            position: sticky;
            top: 0;
            z-index: 1;
        }
        .detail-dialog-header h2 { font-size: 17px; margin: 3px 0 0; }
        .detail-dialog-kicker { color: var(--green); font-size: 9px; font-weight: 750; letter-spacing: .1em; text-transform: uppercase; }
        .detail-dialog-close {
            align-items: center;
            background: #f7faf8 !important;
            border: 1px solid var(--line);
            border-radius: 8px;
            color: var(--ink) !important;
            cursor: pointer;
            display: inline-flex;
            font-size: 20px;
            height: 34px;
            justify-content: center;
            line-height: 1;
            padding: 0;
            width: 34px;
        }
        .detail-dialog-close:hover { background: #eaf5ee !important; }
        .detail-panel {
            background: #fff;
            display: grid;
            gap: 10px 18px;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            padding: 20px;
        }
        .detail-label { color: var(--muted); display: block; font-size: 9px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
        .detail-value { display: block; font-size: 11px; margin-top: 2px; overflow-wrap: anywhere; }
        .detail-section { border-top: 1px solid var(--line); grid-column: 1 / -1; padding-top: 8px; }
        .detail-section-title { color: var(--green-dark); font-size: 10px; font-weight: 750; }
        .toggle-form { display: inline; margin: 0; }
        .empty-row { color: var(--muted); padding: 36px 15px; text-align: center; }
        .page-footnote { color: var(--muted); font-size: 10px; margin-top: 14px; }
        @media (max-width: 1350px) {
            .metrics { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        @media (max-width: 1050px) {
            .content { padding-left: 22px; padding-right: 22px; }
            .metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .analytics-grid { grid-template-columns: minmax(0,1fr); }
            .table-wrap { overflow: visible; }
            table, tbody { display: block; min-width: 0; width: 100%; }
            thead { display: none; }
            tbody { display: grid; gap: 12px; padding: 12px; }
            tbody tr.tenant-row {
                background: #fff;
                border: 1px solid var(--line);
                border-radius: 10px;
                display: grid;
                grid-template-columns: minmax(0, 1fr);
                overflow: hidden;
            }
            tbody tr.tenant-row td {
                align-items: start;
                border-top: 1px solid #edf1ee;
                display: grid;
                gap: 10px;
                grid-template-columns: minmax(86px, 30%) minmax(0, 1fr);
                min-width: 0;
                padding: 9px 11px;
            }
            tbody tr.tenant-row td:first-child { border-top: 0; }
            tbody tr.tenant-row td::before {
                color: var(--muted);
                content: attr(data-label);
                font-size: 9px;
                font-weight: 750;
                letter-spacing: .05em;
                text-transform: uppercase;
            }
            tbody tr.tenant-row td:last-child { display: block; }
            tbody tr.tenant-row td:last-child::before { display: block; margin-bottom: 8px; }
            tbody tr.tenant-row .row-actions { align-items: flex-start; }
            tbody tr.empty-row { display: block; }
            tbody tr[hidden] { display: none; }
            tbody tr.empty-row td { display: block; padding: 20px 12px; text-align: center; }
            tbody tr.empty-row td::before { display: none; }
        }
        @media (max-width: 760px) {
            .content { padding: 23px 15px 36px; }
            .page-heading { align-items: flex-start; flex-direction: column; }
            .panel-heading { align-items: flex-start; flex-direction: column; }
            .filters { padding: 13px; }
            .filter-select { flex: 1 1 130px; }
            .result-count { flex-basis: 100%; margin-left: 0; }
        }
        @media (max-width: 460px) {
            .metrics { gap: 9px; }
            .metric { min-height: 82px; padding: 10px; }
            .metric-value { font-size: 20px; }
            .tenant-details-dialog { width: calc(100vw - 24px); }
            .detail-dialog-header { padding: 15px; }
            .detail-panel { grid-template-columns: 1fr; padding: 15px; }
            .panel-heading .button { width: 100%; }
        }
    </style>
    <?php require __DIR__ . '/partials/layout-styles.php'; ?>
    <style>
        .platform-content-area { max-width: none; }
        .platform-content-area > main.content { max-width: none; width: 100%; }
    </style>
</head>
<body>
<?php require __DIR__ . '/partials/layout-start.php'; ?>

<div class="platform-content-area">
    <main class="content">
        <section class="page-heading">
            <?php if ($platformDashboard): ?>
                <div>
                    <div class="eyebrow">Platform overview</div>
                    <h1>Dashboard</h1>
                    <p class="subtitle">A platform-wide view of schools, enrollment, databases, and fee collections.</p>
                </div>
                <a class="button button-primary" href="/super-admin/tenants">Manage schools</a>
            <?php else: ?>
                <div>
                    <div class="eyebrow">Tenant management</div>
                    <h1>Schools</h1>
                    <p class="subtitle">Browse and manage registered schools.</p>
                </div>
                <a class="button button-primary" href="/super-admin/tenants/create"><span aria-hidden="true">+</span> Add school</a>
            <?php endif; ?>
        </section>

        <?php if (!$platformDashboard): ?>
            <?php if (!empty($success)): ?>
                <div class="notice notice-success" role="status"><?= $h($success) ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="notice notice-error" role="alert"><?= $h($error) ?></div>
            <?php endif; ?>
            <?php if (!empty($credential)): ?>
                <div class="notice notice-success" role="status">
                    <strong><?= ($credential['action'] ?? '') === 'password_reset' ? 'Temporary password reset — copy and deliver securely.' : 'Temporary school administrator login — save this now.' ?></strong>
                    <div><?= $h($credential['school'] ?? '') ?> · <?= $h($credential['email'] ?? '') ?></div>
                    <div class="credential-tools">
                        <span>Temporary password:</span>
                        <code data-temp-password><?= $h($credential['password'] ?? '') ?></code>
                        <button class="action-button" type="button" data-copy-temp-password>Copy password</button>
                        <span class="credential-copy-status" data-copy-password-status aria-live="polite"></span>
                    </div>
                    <div>The password is shown once and must be changed on first login.</div>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($platformDashboard): ?>
        <section class="metrics" aria-label="Tenant summary">
            <article class="metric">
                <span class="metric-mark" aria-hidden="true">ALL</span>
                <div class="metric-label">Total schools</div>
                <div class="metric-value"><?= (int)$summary['total'] ?></div>
                <div class="metric-note">Registered tenants</div>
            </article>
            <article class="metric">
                <span class="metric-mark" aria-hidden="true">ON</span>
                <div class="metric-label">Active</div>
                <div class="metric-value"><?= (int)$summary['active'] ?></div>
                <div class="metric-note">Can access the platform</div>
            </article>
            <article class="metric">
                <span class="metric-mark" aria-hidden="true">OFF</span>
                <div class="metric-label">Inactive</div>
                <div class="metric-value"><?= (int)$summary['inactive'] ?></div>
                <div class="metric-note">Access currently disabled</div>
            </article>
            <article class="metric">
                <span class="metric-mark" aria-hidden="true">TRIAL</span>
                <div class="metric-label">Trial plan</div>
                <div class="metric-value"><?= (int)$summary['trial'] ?></div>
                <div class="metric-note">Tenants on a trial plan</div>
            </article>
            <article class="metric">
                <span class="metric-mark" aria-hidden="true">STUDENTS</span>
                <div class="metric-label">Active students</div>
                <div class="metric-value"><?= $summary['student_reports'] > 0 ? number_format((int)$summary['active_students']) : '—' ?></div>
                <div class="metric-note">Reported by <?= (int)$summary['student_reports'] ?> of <?= (int)$summary['total'] ?> schools</div>
            </article>
            <article class="metric">
                <span class="metric-mark" aria-hidden="true">FEES</span>
                <div class="metric-label">Fees collected</div>
                <div class="metric-value"><?= $summary['finance_reports'] > 0 ? $h($formatKes($summary['fees_collected'])) : '—' ?></div>
                <div class="metric-note">Approved payments; <?= (int)$summary['finance_reports'] ?> of <?= (int)$summary['total'] ?> schools reporting</div>
            </article>
        </section>

        <section class="analytics-grid" aria-label="Platform analytics">
            <article class="analytics-card">
                <header class="analytics-card-heading">
                    <div><h2>Plan mix</h2><p>Registered schools by subscription plan</p></div>
                    <span class="analytics-tag"><?= count($planMix) ?> plans</span>
                </header>
                <?php if ($planMix === []): ?>
                    <div class="analytics-empty">Plan data will appear when schools are added.</div>
                <?php else: foreach ($planMix as $planCode => $planCount): ?>
                    <?php $planWidth = (int)round($planCount / $maxPlanCount * 100); ?>
                    <div class="analytics-bar-row">
                        <div class="analytics-bar-label"><span><?= $h($formatPlan($planCode)) ?></span><strong><?= (int)$planCount ?></strong></div>
                        <div class="analytics-track" role="progressbar" aria-label="<?= $h($formatPlan($planCode)) ?> schools" aria-valuemin="0" aria-valuemax="<?= $totalSchools ?>" aria-valuenow="<?= (int)$planCount ?>"><span style="width:<?= $planWidth ?>%"></span></div>
                    </div>
                <?php endforeach; endif; ?>
            </article>

            <article class="analytics-card">
                <header class="analytics-card-heading">
                    <div><h2>Database health</h2><p>Live connection availability at page load</p></div>
                    <span class="analytics-tag"><?= $totalSchools > 0 ? $connectionRate . '%' : '—' ?> connected</span>
                </header>
                <div class="analytics-track analytics-track--blue" role="progressbar" aria-label="Connected tenant databases" aria-valuemin="0" aria-valuemax="<?= max(1, $totalSchools) ?>" aria-valuenow="<?= $connectedDatabases ?>"><span style="width:<?= $connectionRate ?>%"></span></div>
                <div class="analytics-legend">
                    <span><strong><?= number_format($connectedDatabases) ?></strong> connected</span>
                    <span><strong><?= number_format(max(0, $totalSchools - $connectedDatabases)) ?></strong> unavailable</span>
                    <span><strong><?= number_format((int)($summary['student_reports'] ?? 0)) ?></strong> reporting enrollment</span>
                </div>
            </article>

            <article class="analytics-card">
                <header class="analytics-card-heading">
                    <div><h2>Fee collection</h2><p>Approved collections compared with reported billing</p></div>
                    <span class="analytics-tag"><?= $collectionRate !== null ? $collectionRate . '%' : 'No billing data' ?></span>
                </header>
                <div class="analytics-track analytics-track--green" role="progressbar" aria-label="Fee collection rate" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $collectionRate !== null ? min(100, max(0, $collectionRate)) : 0 ?>"><span style="width:<?= $collectionBarWidth ?>%"></span></div>
                <div class="analytics-value-row">
                    <div class="analytics-value"><span>Billed</span><strong><?= (int)($summary['finance_reports'] ?? 0) > 0 ? $h($formatKes($feesBilled)) : '—' ?></strong></div>
                    <div class="analytics-value"><span>Collected</span><strong><?= (int)($summary['finance_reports'] ?? 0) > 0 ? $h($formatKes($feesCollected)) : '—' ?></strong></div>
                    <div class="analytics-value"><span>Outstanding</span><strong><?= (int)($summary['finance_reports'] ?? 0) > 0 ? $h($formatKes($feesOutstanding)) : '—' ?></strong></div>
                </div>
            </article>

            <article class="analytics-card">
                <header class="analytics-card-heading">
                    <div><h2>Enrollment leaders</h2><p>Top schools by active student records</p></div>
                    <span class="analytics-tag">Top <?= count($enrollmentLeaders) ?></span>
                </header>
                <?php if ($enrollmentLeaders === []): ?>
                    <div class="analytics-empty">No active student records were reported by connected schools.</div>
                <?php else: ?>
                    <div class="leader-list">
                        <?php foreach ($enrollmentLeaders as $index => $leader): ?>
                            <?php $leaderWidth = $maxActiveStudents > 0 ? (int)round($leader['active_students'] / $maxActiveStudents * 100) : 0; ?>
                            <div class="leader-row">
                                <span class="leader-rank"><?= str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                                <div>
                                    <div class="leader-name" title="<?= $h($leader['name']) ?>"><?= $h($leader['name']) ?></div>
                                    <div class="analytics-track analytics-track--amber"><span style="width:<?= $leaderWidth ?>%"></span></div>
                                </div>
                                <span class="leader-count"><?= number_format($leader['active_students']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </article>
        </section>
        <?php else: ?>
        <section class="panel" aria-labelledby="school-list-title">
            <div class="panel-heading">
                <div>
                    <h2 id="school-list-title">All schools</h2>
                    <p>Search, review, and manage registered schools.</p>
                </div>
                <button class="button button-light" id="export-csv" type="button">Export CSV</button>
            </div>
            <div class="filters">
                <label class="search-wrap">
                    <span class="search-mark" aria-hidden="true">&#9906;</span>
                    <input class="control search-input" id="tenant-search" type="search" placeholder="Search schools, domains, or databases" aria-label="Search schools">
                </label>
                <select class="control filter-select" id="status-filter" aria-label="Filter by status">
                    <option value="">All statuses</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
                <select class="control filter-select" id="plan-filter" aria-label="Filter by plan">
                    <option value="">All plans</option>
                    <?php foreach ($plans as $plan): ?>
                        <option value="<?= $h($plan) ?>"><?= $h($formatPlan($plan)) ?></option>
                    <?php endforeach; ?>
                </select>
                <select class="control filter-select connection-select" id="connection-filter" aria-label="Filter by database connection">
                    <option value="">All database connections</option>
                    <option value="connected">Connected</option>
                    <option value="unavailable">Unavailable</option>
                </select>
                <span class="result-count" id="result-count" aria-live="polite"><?= count($tenants) ?> <?= count($tenants) === 1 ? 'school' : 'schools' ?></span>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th scope="col">School</th>
                        <th scope="col">Domain</th>
                        <th scope="col">Plan</th>
                        <th scope="col">Status</th>
                        <th scope="col">Database</th>
                        <th scope="col">Students</th>
                        <th scope="col">Fees collected</th>
                        <th scope="col">Created</th>
                        <th scope="col">Actions</th>
                    </tr>
                    </thead>
                    <tbody id="tenant-table-body">
                    <?php foreach ($tenants as $tenant):
                        $active = (bool)$tenant['is_active'];
                        $tenantName = (string)($tenant['name'] ?? '');
                        $tenantSlug = (string)($tenant['slug'] ?? '');
                        $tenantPlan = strtolower((string)($tenant['plan'] ?? 'standard'));
                        $tenantPlanLabel = $formatPlan($tenantPlan);
                        $domainValue = !empty($tenant['domain'])
                            ? (string)$tenant['domain']
                            : (!empty($tenant['subdomain'])
                                ? (string)$tenant['subdomain'] . ($baseDomain !== '' ? '.' . $baseDomain : '')
                                : '');
                        $dbName = (string)($tenant['db_name'] ?? '');
                        $searchText = strtolower(implode(' ', [
                            $tenantName,
                            $tenantSlug,
                            $domainValue,
                            $dbName,
                            (string)($tenant['db_host'] ?? ''),
                            $tenantPlan,
                            (string)($tenant['school_email'] ?? ''),
                        ]));
                        $createdAt = $formatDate($tenant['created_at'] ?? null);
                        $status = $active ? 'active' : 'inactive';
                        $schoolEmail = trim((string)($tenant['school_email'] ?? ''));
                        $detailDialogId = 'tenant-details-' . (int)($tenant['id'] ?? 0);
                        $metrics = $tenant['school_metrics'] ?? [];
                        $connectionAvailable = (bool)($metrics['connection_available'] ?? false);
                        $studentsAvailable = (bool)($metrics['students_available'] ?? false);
                        $financeAvailable = (bool)($metrics['finance_available'] ?? false);
                    ?>
                        <tr class="tenant-row"
                            data-search="<?= $h($searchText) ?>"
                            data-status="<?= $status ?>"
                            data-plan="<?= $h($tenantPlan) ?>"
                            data-connection="<?= $connectionAvailable ? 'connected' : 'unavailable' ?>"
                            data-school="<?= $h($tenantName) ?>"
                            data-slug="<?= $h($tenantSlug) ?>"
                            data-domain="<?= $h($domainValue) ?>"
                            data-db="<?= $h($dbName) ?>"
                            data-created="<?= $h($createdAt) ?>"
                            data-students="<?= $studentsAvailable ? (int)$metrics['students_total'] : 'Unavailable' ?>"
                            data-active-students="<?= $studentsAvailable ? (int)$metrics['students_active'] : 'Unavailable' ?>"
                            data-male="<?= $studentsAvailable ? (int)$metrics['gender_male'] : 'Unavailable' ?>"
                            data-female="<?= $studentsAvailable ? (int)$metrics['gender_female'] : 'Unavailable' ?>"
                            data-other="<?= $studentsAvailable ? (int)$metrics['gender_other'] : 'Unavailable' ?>"
                            data-unspecified="<?= $studentsAvailable ? (int)$metrics['gender_unspecified'] : 'Unavailable' ?>"
                            data-fees-billed="<?= $financeAvailable ? number_format((float)$metrics['fees_billed'], 2, '.', '') : 'Unavailable' ?>"
                            data-fees-collected="<?= $financeAvailable ? number_format((float)$metrics['fees_collected'], 2, '.', '') : 'Unavailable' ?>"
                            data-fees-outstanding="<?= $financeAvailable ? number_format((float)$metrics['fees_outstanding'], 2, '.', '') : 'Unavailable' ?>"
                            data-invoices-paid="<?= $financeAvailable ? (int)$metrics['invoices_paid'] : 'Unavailable' ?>"
                            data-invoices-total="<?= $financeAvailable ? (int)$metrics['invoices_total'] : 'Unavailable' ?>"
                            data-payments-approved="<?= $financeAvailable ? (int)$metrics['payments_approved'] : 'Unavailable' ?>">
                            <td data-label="School">
                                <span class="school-name"><?= $h($tenantName) ?></span>
                                <span class="secondary"><?= $h($tenantSlug) ?></span>
                            </td>
                            <td data-label="Domain">
                                <?php if ($domainValue !== ''): ?>
                                    <span class="domain-text"><?= $h($domainValue) ?></span>
                                    <span class="secondary"><?= !empty($tenant['domain']) ? 'Custom domain' : 'Platform subdomain' ?></span>
                                <?php else: ?>
                                    <span class="secondary">No domain assigned</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Plan"><span class="plan-chip"><?= $h($tenantPlanLabel) ?></span></td>
                            <td data-label="Status">
                                <span class="status-chip <?= $active ? 'status-active' : 'status-inactive' ?>"><?= $active ? 'Active' : 'Inactive' ?></span>
                                <?php if (!empty($tenant['trial_ends_at'])): ?>
                                    <span class="secondary">Trial ends <?= $h($formatDate($tenant['trial_ends_at'])) ?></span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Database">
                                <span class="database-text"><?= $h($dbName ?: 'Not set') ?></span>
                                <span class="secondary"><?= $h($tenant['db_host'] ?? 'localhost') ?>:<?= $h($tenant['db_port'] ?? 3306) ?></span>
                            </td>
                            <td data-label="Students">
                                <?php if ($studentsAvailable): ?>
                                    <span class="school-metric"><?= number_format((int)$metrics['students_total']) ?></span>
                                    <span class="secondary"><?= number_format((int)$metrics['students_active']) ?> active</span>
                                <?php else: ?>
                                    <span class="unavailable">Unavailable</span>
                                    <span class="secondary"><?= $connectionAvailable ? 'Student data unavailable' : 'Database not connected' ?></span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Fees collected">
                                <?php if ($financeAvailable): ?>
                                    <span class="school-metric"><?= $h($formatKes($metrics['fees_collected'])) ?></span>
                                    <span class="secondary">Approved, all-time</span>
                                <?php else: ?>
                                    <span class="unavailable">Unavailable</span>
                                    <span class="secondary"><?= $connectionAvailable ? 'Finance data unavailable' : 'Database not connected' ?></span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Created"><span class="database-text"><?= $h($createdAt) ?></span></td>
                            <td data-label="Actions">
                                <div class="row-actions">
                                    <button class="action-link details-trigger" type="button" aria-haspopup="dialog" aria-controls="<?= $detailDialogId ?>" data-open-details="<?= $detailDialogId ?>">Details</button>
                                    <a class="action-link action-button" href="/super-admin/tenants/edit?id=<?= (int)$tenant['id'] ?>">Edit</a>
                                    <dialog class="tenant-details-dialog" id="<?= $detailDialogId ?>" aria-labelledby="<?= $detailDialogId ?>-title">
                                        <div class="detail-dialog-header">
                                            <div>
                                                <span class="detail-dialog-kicker">School details</span>
                                                <h2 id="<?= $detailDialogId ?>-title"><?= $h($tenantName) ?></h2>
                                            </div>
                                            <button class="detail-dialog-close" type="button" aria-label="Close details" data-close-details>&times;</button>
                                        </div>
                                        <div class="detail-panel">
                                            <div><span class="detail-label">Tenant ID</span><span class="detail-value"><?= $h($tenant['id'] ?? 'Not set') ?></span></div>
                                            <div><span class="detail-label">Slug</span><span class="detail-value"><?= $h($tenantSlug ?: 'Not set') ?></span></div>
                                            <div><span class="detail-label">Domain</span><span class="detail-value"><?= $h($domainValue ?: 'Not assigned') ?></span></div>
                                            <div><span class="detail-label">Plan</span><span class="detail-value"><?= $h($tenantPlanLabel) ?></span></div>
                                            <div><span class="detail-label">Database</span><span class="detail-value"><?= $h($dbName ?: 'Not set') ?></span></div>
                                            <div><span class="detail-label">Database host</span><span class="detail-value"><?= $h($tenant['db_host'] ?? 'localhost') ?>:<?= $h($tenant['db_port'] ?? 3306) ?></span></div>
                                            <div><span class="detail-label">School email</span><span class="detail-value"><?= $h($schoolEmail !== '' ? $schoolEmail : 'Not set') ?></span></div>
                                            <div><span class="detail-label">Passwords</span><span class="detail-value">Never displayed; use the secure temporary-password reset below.</span></div>
                                            <div><span class="detail-label">Trial ends</span><span class="detail-value"><?= $h($formatDate($tenant['trial_ends_at'] ?? null)) ?></span></div>
                                            <div><span class="detail-label">Last updated</span><span class="detail-value"><?= $h($formatDate($tenant['updated_at'] ?? null)) ?></span></div>
                                            <div class="detail-section"><span class="detail-section-title">Administrator password</span></div>
                                            <div class="detail-section">
                                                <?php if (filter_var($schoolEmail, FILTER_VALIDATE_EMAIL)): ?>
                                                    <span class="detail-label">Reset delivery email</span>
                                                    <span class="detail-value"><?= $h($schoolEmail) ?></span>
                                                    <form class="reset-password-form" method="post" action="/super-admin/tenants/reset-admin-password" onsubmit="return confirm('Reset this school administrator password and email the temporary password to the saved school email?');">
                                                        <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token'] ?? '') ?>">
                                                        <input type="hidden" name="tenant_id" value="<?= (int)$tenant['id'] ?>">
                                                        <button class="action-button action-danger" type="submit">Reset password and email</button>
                                                    </form>
                                                    <span class="secondary">A one-time temporary password will be emailed and shown once on this page.</span>
                                                <?php else: ?>
                                                    <span class="detail-value">Add a valid school email before resetting the administrator password.</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="detail-section"><span class="detail-section-title">Enrollment</span></div>
                                            <div><span class="detail-label">Student records</span><span class="detail-value"><?= $studentsAvailable ? number_format((int)$metrics['students_total']) : 'Unavailable' ?></span></div>
                                            <div><span class="detail-label">Active students</span><span class="detail-value"><?= $studentsAvailable ? number_format((int)$metrics['students_active']) : 'Unavailable' ?></span></div>
                                            <div><span class="detail-label">Male</span><span class="detail-value"><?= $studentsAvailable ? number_format((int)$metrics['gender_male']) : 'Unavailable' ?></span></div>
                                            <div><span class="detail-label">Female</span><span class="detail-value"><?= $studentsAvailable ? number_format((int)$metrics['gender_female']) : 'Unavailable' ?></span></div>
                                            <div><span class="detail-label">Other</span><span class="detail-value"><?= $studentsAvailable ? number_format((int)$metrics['gender_other']) : 'Unavailable' ?></span></div>
                                            <div><span class="detail-label">Unspecified</span><span class="detail-value"><?= $studentsAvailable ? number_format((int)$metrics['gender_unspecified']) : 'Unavailable' ?></span></div>
                                            <div class="detail-section"><span class="detail-section-title">Fee collection (all-time)</span></div>
                                            <div><span class="detail-label">Fees billed</span><span class="detail-value"><?= $financeAvailable ? $h($formatKes($metrics['fees_billed'])) : 'Unavailable' ?></span></div>
                                            <div><span class="detail-label">Approved collections</span><span class="detail-value"><?= $financeAvailable ? $h($formatKes($metrics['fees_collected'])) : 'Unavailable' ?></span></div>
                                            <div><span class="detail-label">Outstanding balance</span><span class="detail-value"><?= $financeAvailable ? $h($formatKes($metrics['fees_outstanding'])) : 'Unavailable' ?></span></div>
                                            <div><span class="detail-label">Paid invoices</span><span class="detail-value"><?= $financeAvailable ? number_format((int)$metrics['invoices_paid']) . ' of ' . number_format((int)$metrics['invoices_total']) : 'Unavailable' ?></span></div>
                                            <div><span class="detail-label">Approved payment records</span><span class="detail-value"><?= $financeAvailable ? number_format((int)$metrics['payments_approved']) : 'Unavailable' ?></span></div>
                                            <div class="detail-section"><span class="detail-section-title">Database status</span></div>
                                            <div><span class="detail-label">Connection</span><span class="detail-value"><?= $connectionAvailable ? 'Connected' : 'Unavailable' ?></span></div>
                                        </div>
                                    </dialog>
                                    <form class="toggle-form" method="POST" action="/super-admin/tenants/toggle" onsubmit="return confirm('<?= $active ? 'Deactivate this school? Access will be disabled, but its data will be preserved.' : 'Activate this school?' ?>');">
                                        <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token'] ?? '') ?>">
                                        <input type="hidden" name="id" value="<?= $h($tenant['id']) ?>">
                                        <input type="hidden" name="is_active" value="<?= $active ? '0' : '1' ?>">
                                        <button class="action-link action-button <?= $active ? 'action-danger' : '' ?>" type="submit"><?= $active ? 'Deactivate' : 'Activate' ?></button>
                                    </form>
                                    <form class="toggle-form" method="POST" action="/super-admin/tenants/delete" onsubmit="return confirm('Permanently remove this school from the platform registry? This disables its portal and deletes its billing and analytics records. Its school database and stored files will be preserved. Continue?');">
                                        <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token'] ?? '') ?>">
                                        <input type="hidden" name="tenant_id" value="<?= (int)$tenant['id'] ?>">
                                        <button class="action-link action-button action-danger" type="submit">Delete permanently</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="empty-row" id="empty-row" <?= $tenants ? 'hidden' : '' ?>>
                        <td colspan="9"><?= $tenants ? 'No schools match the selected search and filters.' : 'No schools have been added yet.' ?></td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </section>
        <p class="page-footnote">Collections include approved payment records only. Metrics refresh when this page loads; unavailable databases are shown explicitly. Tenant database credentials are never displayed.</p>
        <?php endif; ?>
    </main>
</div>

<?php if (!$platformDashboard): ?>
<script>
    (function () {
        const search = document.getElementById('tenant-search');
        const statusFilter = document.getElementById('status-filter');
        const planFilter = document.getElementById('plan-filter');
        const connectionFilter = document.getElementById('connection-filter');
        const resultCount = document.getElementById('result-count');
        const emptyRow = document.getElementById('empty-row');
        const tenantRows = Array.from(document.querySelectorAll('.tenant-row'));

        document.querySelectorAll('[data-open-details]').forEach(function (trigger) {
            const dialog = document.getElementById(trigger.dataset.openDetails);
            if (!dialog) return;
            trigger.addEventListener('click', function () { dialog.showModal(); });
            dialog.querySelector('[data-close-details]').addEventListener('click', function () { dialog.close(); });
            dialog.addEventListener('click', function (event) {
                if (event.target === dialog) dialog.close();
            });
        });

        const copyPasswordButton = document.querySelector('[data-copy-temp-password]');
        if (copyPasswordButton) {
            copyPasswordButton.addEventListener('click', function () {
                const password = document.querySelector('[data-temp-password]');
                const status = document.querySelector('[data-copy-password-status]');
                if (!password || !status) return;
                if (!navigator.clipboard || !navigator.clipboard.writeText) {
                    status.textContent = 'Clipboard unavailable; select the password and copy it manually.';
                    return;
                }
                navigator.clipboard.writeText(password.textContent.trim()).then(function () {
                    status.textContent = 'Password copied.';
                }).catch(function () {
                    status.textContent = 'Copy failed; select the password and copy it manually.';
                });
            });
        }

        function applyFilters() {
            const query = search.value.trim().toLowerCase();
            const status = statusFilter.value;
            const plan = planFilter.value;
            const connection = connectionFilter.value;
            let visible = 0;

            tenantRows.forEach(function (row) {
                const matches = (!query || row.dataset.search.includes(query))
                    && (!status || row.dataset.status === status)
                    && (!plan || row.dataset.plan === plan)
                    && (!connection || row.dataset.connection === connection);
                row.hidden = !matches;
                if (matches) visible++;
            });

            emptyRow.hidden = visible > 0;
            resultCount.textContent = visible + (visible === 1 ? ' school' : ' schools');
        }

        search.addEventListener('input', applyFilters);
        statusFilter.addEventListener('change', applyFilters);
        planFilter.addEventListener('change', applyFilters);
        connectionFilter.addEventListener('change', applyFilters);

        document.getElementById('export-csv').addEventListener('click', function () {
            const visibleRows = tenantRows.filter(function (row) { return !row.hidden; });
            const columns = [
                'School', 'Slug', 'Domain', 'Plan', 'Status', 'Database', 'Database Connection', 'Created',
                'Students', 'Active Students', 'Male', 'Female', 'Other', 'Unspecified',
                'Fees Billed (KES)', 'Fees Collected (KES)', 'Outstanding (KES)',
                'Paid Invoices', 'Total Invoices', 'Approved Payments'
            ];
            const csvEscape = function (value) {
                return '"' + String(value).replace(/"/g, '""') + '"';
            };
            const lines = [columns].concat(visibleRows.map(function (row) {
                return [
                    row.dataset.school,
                    row.dataset.slug,
                    row.dataset.domain,
                    row.dataset.plan,
                    row.dataset.status,
                    row.dataset.db,
                    row.dataset.connection,
                    row.dataset.created,
                    row.dataset.students,
                    row.dataset.activeStudents,
                    row.dataset.male,
                    row.dataset.female,
                    row.dataset.other,
                    row.dataset.unspecified,
                    row.dataset.feesBilled,
                    row.dataset.feesCollected,
                    row.dataset.feesOutstanding,
                    row.dataset.invoicesPaid,
                    row.dataset.invoicesTotal,
                    row.dataset.paymentsApproved
                ];
            })).map(function (line) {
                return line.map(csvEscape).join(',');
            });
            const url = URL.createObjectURL(new Blob([lines.join('\r\n')], {type: 'text/csv;charset=utf-8'}));
            const download = document.createElement('a');
            download.href = url;
            download.download = 'ebas-schools.csv';
            document.body.appendChild(download);
            download.click();
            download.remove();
            window.setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
        });
    }());
</script>
<?php endif; ?>
<?php require __DIR__ . '/partials/layout-end.php'; ?>
</body>
</html>
