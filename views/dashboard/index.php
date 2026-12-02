<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$firstName = htmlspecialchars($user['first_name'] ?? 'User');
$today     = date('l, d F Y');
$profileAvatarFallback = app_path('/assets/images/portal-profile-avatar.svg');
$profileAvatar = !empty($user['photo_path'])
    ? app_path((string)$user['photo_path'])
    : $profileAvatarFallback;

// Prepare chart data
$gradeLabels  = json_encode(array_column($byGrade ?? [], 'name'));
$gradeCounts  = json_encode(array_map('intval', array_column($byGrade ?? [], 'total')));

$feeStatusMap = [];
foreach ($feePaymentStatus ?? [] as $row) {
    $feeStatusMap[$row['payment_status']] = (int)$row['total'];
}
$feeStatusOrder = ['Paid in full', 'Partial', 'Not paid'];
$feeStatusLabels = json_encode($feeStatusOrder);
$feeStatusCounts = json_encode(array_map(
    static fn(string $status): int => $feeStatusMap[$status] ?? 0,
    $feeStatusOrder
));

$monthLabels  = json_encode(array_column($monthly ?? [], 'month'));
$monthCounts  = json_encode(array_map('intval', array_column($monthly ?? [], 'total')));

$genderData   = json_encode([$maleStudents ?? 0, $femaleStudents ?? 0]);

// Finance chart data
$pmLabels     = json_encode(array_column($paymentMethods ?? [], 'payment_method'));
$pmAmounts    = json_encode(array_map('floatval', array_column($paymentMethods ?? [], 'total')));
$mcLabels     = json_encode(array_column($monthlyCollections ?? [], 'month'));
$mcAmounts    = json_encode(array_map('floatval', array_column($monthlyCollections ?? [], 'total')));

$netRevenue   = ($totalCollected ?? 0) - ($totalExpenses ?? 0);
$collectionRate = ($totalBilled ?? 0) > 0 ? round(($totalCollected / $totalBilled) * 100, 1) : 0;
?>
<div class="page-wrap">
<div class="page-content" style="width:100%;">
<div class="mobile-search-slot"></div>

<!-- Welcome Banner -->
<div class="dashboard-welcome-compact">
    <div class="dashboard-welcome-copy">
        <h1>Welcome back, <?= $firstName ?>! 👋</h1>
        <p><?= $today ?></p>
    </div>
    <img class="dashboard-welcome-avatar" src="<?= htmlspecialchars($profileAvatar, ENT_QUOTES, 'UTF-8') ?>" alt="Profile avatar" onerror="this.onerror=null;this.src='<?= htmlspecialchars($profileAvatarFallback, ENT_QUOTES, 'UTF-8') ?>'">
    <a class="dashboard-welcome-action" href="/students/create">
        + Enrol Student
    </a>
</div>

<!-- School KPI Cards -->
<style>
    .dashboard-welcome-compact{background:linear-gradient(135deg,#087A48 0%,#059669 100%);border-radius:10px;padding:.65rem 1rem;margin-bottom:.75rem;color:#fff;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.7rem}
    .dashboard-welcome-copy h1{font-size:1.08rem;font-weight:700;margin:0 0 2px}
    .dashboard-welcome-copy p{opacity:.85;font-size:.73rem;margin:0}
    .dashboard-welcome-avatar{width:38px;height:38px;flex:0 0 38px;border:2px solid rgba(255,255,255,.8);border-radius:50%;object-fit:cover;box-shadow:0 2px 6px rgba(0,0,0,.14)}
    .dashboard-welcome-action{background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.4);padding:.38rem .75rem;border-radius:7px;text-decoration:none;font-weight:600;font-size:.76rem;backdrop-filter:blur(4px)}
    .dashboard-kpi-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.55rem;margin-bottom:1rem}
    .dashboard-kpi{min-width:0;background:#fff;border:1px solid #e5e7eb;border-radius:9px;padding:.65rem .7rem;text-decoration:none;display:flex;align-items:center;gap:.6rem;transition:box-shadow .15s ease,transform .15s ease}
    .dashboard-kpi:hover{box-shadow:0 3px 12px rgba(0,0,0,.07);transform:translateY(-1px)}
    .dashboard-kpi-icon{width:30px;height:30px;flex:0 0 30px;border-radius:7px;display:grid;place-items:center}
    .dashboard-kpi-icon svg{width:15px;height:15px}
    .dashboard-kpi-copy{min-width:0}
    .dashboard-kpi-value{font-size:.91rem;font-weight:800;line-height:1.2;margin:0 0 .12rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .dashboard-kpi2-label{font-size:.68rem;color:#66736a;font-weight:600;line-height:1.2;margin:0}
    .dashboard-chart-grid.dashboard-chart-grid--single{grid-template-columns:minmax(0,1fr)}
    .dashboard-finance-section{margin-top:1.5rem}
    .dashboard-finance-heading{margin:0 0 .75rem}
    .dashboard-finance-heading h2{margin:0;color:#087A48;font-size:1.05rem}
    .dashboard-finance-heading p{margin:.25rem 0 0;color:#66736a;font-size:.78rem}
    .dashboard-chart-grid.dashboard-finance-chart-grid{grid-template-columns:repeat(3,minmax(0,1fr))}
    @media(max-width:1100px){.dashboard-kpi-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
    @media(max-width:850px){.dashboard-kpi-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:580px){.dashboard-kpi-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:.45rem}.dashboard-kpi{padding:.6rem}}
    @media(max-width:360px){.dashboard-kpi-grid{grid-template-columns:1fr}}
    @media(max-width:760px){.dashboard-chart-grid.dashboard-finance-chart-grid{grid-template-columns:minmax(0,1fr)}}
</style>
<div class="dashboard-kpi-grid">
<?php
$schoolKpis = [
    ['Total Students',  number_format($totalStudents),              '#087A48', '#e6f4ee', 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z', '/students'],
    ['Active Students', number_format($activeStudents),             '#059669', '#d1fae5', 'M5 13l4 4L19 7', '/students'],
    ['Male',            number_format($maleStudents),               '#1d4ed8', '#dbeafe', 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z', '/students'],
    ['Female',          number_format($femaleStudents),             '#7c3aed', '#ede9fe', 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z', '/students'],
    ['Active Teachers', number_format($activeTeachers),             '#0891b2', '#cffafe', 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z', '/teachers'],
    ['Grades',          number_format($totalGrades),                '#d97706', '#fef3c7', 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4', '/classes'],
    ['Streams',         number_format($totalStreams),                '#0891b2', '#cffafe', 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z', '/classes'],
    ['Current Classes', number_format($currentClasses),            '#4f46e5', '#e0e7ff', 'M4 6h16M4 12h16M4 18h16', '/classes'],
    ['Subjects',        number_format($totalSubjects),              '#7c3aed', '#ede9fe', 'M4 5.5A2.5 2.5 0 016.5 3H20v16H6.5A2.5 2.5 0 014 16.5v-11zM4 16h16', '/subjects'],
    ['Parents / Guardians', number_format($parentGuardians),        '#ca8a04', '#fef9c3', 'M16 11a4 4 0 10-8 0 4 4 0 008 0zM12 15a7 7 0 00-7 7h14a7 7 0 00-7-7zM5 8a3 3 0 013-3', '/students'],
    ['Non-teaching Staff', number_format($nonTeachingStaff),        '#be185d', '#fce7f3', 'M12 14a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0M19 8h3m-1.5-1.5v3', '/hr/staff'],
    ['System Users',    number_format($totalUsers),                 '#be185d', '#fce7f3', 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z', '/system/users'],
];
foreach ($schoolKpis as [$label, $val, $color, $bg, $icon, $link]): ?>
<a href="<?= $link ?>" class="dashboard-kpi">
    <span class="dashboard-kpi-icon" style="background:<?= $bg ?>;color:<?= $color ?>;">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?= $icon ?>"/></svg>
    </span>
    <span class="dashboard-kpi-copy">
        <span class="dashboard-kpi-value" style="color:<?= $color ?>;"><?= $val ?></span>
        <span class="dashboard-kpi-label"><?= $label ?></span>
    </span>
</a>
<?php endforeach; ?>
</div>

<style>
    .dashboard-chart-grid{display:grid;grid-template-columns:minmax(0,1.8fr) minmax(280px,1fr);gap:.75rem;margin-bottom:.75rem;align-items:stretch}
    .dashboard-chart-card{min-width:0;background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:.9rem}
    .dashboard-chart-card h2{margin:0;font-size:.88rem!important}
    .dashboard-chart-head{display:flex;justify-content:space-between;align-items:center;gap:.5rem;margin-bottom:.55rem}
    .dashboard-chart-plot{position:relative;width:100%;height:145px}
    .dashboard-chart-plot canvas{display:block;width:100%!important;height:100%!important}
    .dashboard-chart-legend{margin-top:.45rem!important;font-size:.72rem!important}
    .dashboard-chart-list{margin-top:.45rem!important;gap:.2rem!important}
    .dashboard-financial-summary{padding:.9rem!important;margin-bottom:1rem!important}
    .dashboard-financial-summary .dashboard-chart-head{margin-bottom:.55rem!important}
    .dashboard-financial-summary .dashboard-financial-row{margin-bottom:.5rem!important}
    @media(max-width:760px){.dashboard-chart-grid{grid-template-columns:minmax(0,1fr);gap:.65rem;margin-bottom:.65rem}}
    @media(max-width:480px){.dashboard-chart-card{padding:.75rem}.dashboard-chart-plot{height:135px}}
</style>

<!-- Charts Row 1: Bar + Pie -->
<div class="dashboard-chart-grid">

    <!-- Students by Grade (Bar) -->
    <div class="dashboard-chart-card">
        <div class="dashboard-chart-head">
            <h2 style="font-size:0.95rem;font-weight:700;color:#087A48;">Students by Grade</h2>
            <span style="font-size:0.75rem;color:#888;">All grades</span>
        </div>
        <div class="dashboard-chart-plot"><canvas id="gradeChart"></canvas></div>
    </div>

    <!-- Gender Distribution (Doughnut) -->
    <div class="dashboard-chart-card">
        <div class="dashboard-chart-head">
            <h2 style="font-size:0.95rem;font-weight:700;color:#087A48;">Gender Split</h2>
        </div>
        <div class="dashboard-chart-plot" style="height:125px;"><canvas id="genderChart"></canvas></div>
        <div class="dashboard-chart-legend" style="display:flex;justify-content:center;gap:1.5rem;">
            <div style="display:flex;align-items:center;gap:0.4rem;font-size:0.78rem;color:#1d4ed8;font-weight:650;">
                <span style="width:12px;height:12px;border-radius:50%;background:#2563eb;display:inline-block;"></span>
                Male (<?= $maleStudents ?>)
            </div>
            <div style="display:flex;align-items:center;gap:0.4rem;font-size:0.78rem;color:#be123c;font-weight:650;">
                <span style="width:12px;height:12px;border-radius:50%;background:#e11d48;display:inline-block;"></span>
                Female (<?= $femaleStudents ?>)
            </div>
        </div>
    </div>
</div>

<!-- Monthly admissions -->
<div class="dashboard-chart-grid dashboard-chart-grid--single">

    <!-- Monthly Admissions (Line) -->
    <div class="dashboard-chart-card">
        <div class="dashboard-chart-head">
            <h2 style="font-size:0.95rem;font-weight:700;color:#087A48;">Monthly Admissions</h2>
            <span style="font-size:0.75rem;color:#888;">Last 6 months</span>
        </div>
        <div class="dashboard-chart-plot" style="height:135px;"><canvas id="monthlyChart"></canvas></div>
    </div>

</div>

<section class="dashboard-finance-section" aria-labelledby="dashboard-finance-title">
    <div class="dashboard-finance-heading">
        <h2 id="dashboard-finance-title">Finance overview</h2>
        <p>Scroll down to review billing, collections, and expenses.</p>
    </div>
    <div class="dashboard-kpi-grid">
    <?php
    $financeKpis = [
        ['Total Billed',    'KES '.number_format($totalBilled,2),       '#087A48', '#e6f4ee', 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5', '/finance/invoices'],
        ['Collected',       'KES '.number_format($totalCollected,2),    '#059669', '#d1fae5', 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z', '/finance/invoices'],
        ['Outstanding',     'KES '.number_format($totalBalance,2),      '#d97706', '#fef3c7', 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z', '/finance/invoices'],
        ['Expenses',        'KES '.number_format($totalExpenses,2),     '#ef4444', '#fee2e2', 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z', '/finance/fees'],
        ['Net Revenue',     'KES '.number_format($netRevenue,2),        $netRevenue>=0?'#0891b2':'#dc2626', $netRevenue>=0?'#cffafe':'#fee2e2', 'M13 7h8m0 0v8m0-8l-8 8-4-4-6 6', '/finance/reports'],
        ['Collection Rate', $collectionRate.'%',                        '#7c3aed', '#ede9fe', 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z', '/finance/reports'],
        ['Paid Scholarships', 'KES '.number_format($paidScholarships,2), '#0891b2', '#cffafe', 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z', '/finance/scholarships'],
        ['Free Scholarships', 'KES '.number_format($freeScholarships,2), '#7c3aed', '#ede9fe', 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z', '/finance/scholarships'],
    ];
    foreach ($financeKpis as [$label, $val, $color, $bg, $icon, $link]): ?>
    <a href="<?= $link ?>" class="dashboard-kpi">
        <span class="dashboard-kpi-icon" style="background:<?= $bg ?>;color:<?= $color ?>;">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?= $icon ?>"/></svg>
        </span>
        <span class="dashboard-kpi-copy">
            <span class="dashboard-kpi-value" style="color:<?= $color ?>;"><?= $val ?></span>
            <span class="dashboard-kpi-label"><?= $label ?></span>
        </span>
    </a>
    <?php endforeach; ?>
    </div>

<!-- Finance charts -->
<div class="dashboard-chart-grid dashboard-finance-chart-grid">

    <!-- Monthly Collections Bar -->
    <div class="dashboard-chart-card">
        <div class="dashboard-chart-head">
            <h2 style="font-size:0.95rem;font-weight:700;color:#087A48;">Monthly Collections</h2>
            <span style="font-size:0.75rem;color:#888;">Last 6 months (KES)</span>
        </div>
        <div class="dashboard-chart-plot" style="height:140px;"><canvas id="collectionsChart"></canvas></div>
    </div>

    <!-- Payment Methods Doughnut -->
    <div class="dashboard-chart-card">
        <div class="dashboard-chart-head">
            <h2 style="font-size:0.95rem;font-weight:700;color:#087A48;">Payment Methods</h2>
        </div>
        <div class="dashboard-chart-plot" style="height:120px;"><canvas id="paymentMethodChart"></canvas></div>
        <div class="dashboard-chart-list" style="display:flex;flex-direction:column;">
            <?php
            $pmColors = ['#087A48','#059669','#1d4ed8','#d97706','#7c3aed','#ef4444'];
            foreach ($paymentMethods ?? [] as $i => $pm):
                $clr = $pmColors[$i % count($pmColors)];
            ?>
            <div style="display:flex;align-items:center;justify-content:space-between;font-size:0.75rem;">
                <div style="display:flex;align-items:center;gap:0.4rem;">
                    <span style="width:10px;height:10px;border-radius:2px;background:<?= $clr ?>;display:inline-block;"></span>
                    <span style="color:#555;"><?= htmlspecialchars($pm['payment_method']) ?></span>
                </div>
                <span style="font-weight:700;color:#1a1a1a;">KES <?= number_format((float)$pm['total'],0) ?></span>
            </div>
            <?php endforeach; ?>
            <?php if (empty($paymentMethods)): ?>
            <p style="font-size:0.75rem;color:#aaa;text-align:center;padding:0.5rem 0;">No payments yet</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Fee Payment Status -->
    <div class="dashboard-chart-card">
        <div class="dashboard-chart-head">
            <h2 style="font-size:0.95rem;font-weight:700;color:#087A48;">Fee Payment Status</h2>
            <span style="font-size:0.75rem;color:#888;">Active students</span>
        </div>
        <div class="dashboard-chart-plot" style="height:110px;"><canvas id="statusChart"></canvas></div>
        <div class="dashboard-chart-list" style="display:flex;flex-direction:column;">
            <?php
            $feeStatusColors = ['Paid in full'=>'#059669','Partial'=>'#f59e0b','Not paid'=>'#ef4444'];
            foreach ($feeStatusOrder as $st):
                $cnt = $feeStatusMap[$st] ?? 0;
                $clr = $feeStatusColors[$st];
            ?>
            <div style="display:flex;align-items:center;justify-content:space-between;font-size:0.75rem;">
                <div style="display:flex;align-items:center;gap:0.4rem;">
                    <span style="width:10px;height:10px;border-radius:2px;background:<?= $clr ?>;display:inline-block;"></span>
                    <span style="color:#555;"><?= $st ?></span>
                </div>
                <span style="font-weight:700;color:#1a1a1a;"><?= $cnt ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Billed vs Collected vs Expenses Summary Bar -->
<div class="dashboard-chart-card dashboard-financial-summary">
    <div class="dashboard-chart-head">
        <h2 style="font-size:0.95rem;font-weight:700;color:#087A48;">Financial Summary</h2>
        <a href="/financial-reports" style="font-size:0.8rem;color:#087A48;font-weight:600;text-decoration:none;">Full report →</a>
    </div>
    <!-- Progress bars -->
    <?php
    $maxVal = max($totalBilled, $totalCollected, $totalExpenses, 1);
    $bars = [
        ['Total Billed',   $totalBilled,    '#087A48'],
        ['Collected',      $totalCollected, '#059669'],
        ['Outstanding',    $totalBalance,   '#d97706'],
        ['Expenses',       $totalExpenses,  '#ef4444'],
    ];
    foreach ($bars as [$lbl,$amt,$clr]):
        $pct = min(100, round(($amt / $maxVal) * 100));
    ?>
    <div class="dashboard-financial-row" style="margin-bottom:0.75rem;">
        <div style="display:flex;justify-content:space-between;margin-bottom:4px;">
            <span style="font-size:0.78rem;color:#555;font-weight:600;"><?= $lbl ?></span>
            <span style="font-size:0.78rem;font-weight:700;color:<?= $clr ?>;">KES <?= number_format($amt,0) ?></span>
        </div>
        <div style="background:#f3f4f6;border-radius:20px;height:8px;overflow:hidden;">
            <div style="width:<?= $pct ?>%;background:<?= $clr ?>;height:100%;border-radius:20px;transition:width 0.6s ease;"></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Recent Payments Table -->
<div style="background:#fff;border-radius:10px;border:1px solid #e5e7eb;padding:1.25rem;margin-bottom:1.5rem;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
        <h2 style="font-size:0.95rem;font-weight:700;color:#087A48;">Recent Payments</h2>
        <a href="/invoices" style="font-size:0.8rem;color:#087A48;font-weight:600;text-decoration:none;">View all →</a>
    </div>
    <?php if (empty($recentPayments)): ?>
    <div style="text-align:center;padding:1.5rem;color:#aaa;font-size:0.875rem;">No payments recorded yet.</div>
    <?php else: ?>
    <div style="overflow-x:auto;">
    <table style="width:100%;border-collapse:collapse;min-width:450px;">
        <thead>
            <tr style="border-bottom:2px solid #f0f0f0;">
                <th style="padding:0.55rem 0.75rem;text-align:left;font-size:0.72rem;font-weight:700;color:#087A48;text-transform:uppercase;">Receipt</th>
                <th style="padding:0.55rem 0.75rem;text-align:left;font-size:0.72rem;font-weight:700;color:#087A48;text-transform:uppercase;">Student</th>
                <th style="padding:0.55rem 0.75rem;text-align:left;font-size:0.72rem;font-weight:700;color:#087A48;text-transform:uppercase;">Method</th>
                <th style="padding:0.55rem 0.75rem;text-align:right;font-size:0.72rem;font-weight:700;color:#087A48;text-transform:uppercase;">Amount</th>
                <th style="padding:0.55rem 0.75rem;text-align:left;font-size:0.72rem;font-weight:700;color:#087A48;text-transform:uppercase;">Date</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($recentPayments as $p): ?>
        <tr style="border-bottom:1px solid #f9f9f9;" onmouseover="this.style.background='#f9fffe'" onmouseout="this.style.background=''">
            <td style="padding:0.6rem 0.75rem;font-size:0.82rem;font-weight:600;color:#087A48;"><?= htmlspecialchars($p['receipt_number']) ?></td>
            <td style="padding:0.6rem 0.75rem;font-size:0.82rem;color:#1a1a1a;"><?= htmlspecialchars($p['first_name'].' '.$p['last_name']) ?></td>
            <td style="padding:0.6rem 0.75rem;">
                <?php
                $mc = ['Cash'=>['#d1fae5','#065f46'],'M-Pesa'=>['#dbeafe','#1e40af'],'Bank Transfer'=>['#ede9fe','#5b21b6'],'Cheque'=>['#fef3c7','#92400e'],'Card'=>['#cffafe','#0e7490'],'Other'=>['#f3f4f6','#374151']];
                [$mbg,$mfg] = $mc[$p['payment_method']] ?? ['#f3f4f6','#374151'];
                ?>
                <span style="background:<?= $mbg ?>;color:<?= $mfg ?>;padding:2px 8px;border-radius:20px;font-size:0.72rem;font-weight:600;"><?= htmlspecialchars($p['payment_method']) ?></span>
            </td>
            <td style="padding:0.6rem 0.75rem;font-size:0.85rem;font-weight:700;color:#059669;text-align:right;">KES <?= number_format((float)$p['amount'],2) ?></td>
            <td style="padding:0.6rem 0.75rem;font-size:0.82rem;color:#888;"><?= date('d M Y', strtotime($p['payment_date'])) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>

<!-- ═══════════════════════════════════════════════════════════
     END FINANCE SECTION
════════════════════════════════════════════════════════════ -->
</section>

<!-- Recent Admissions Table -->
<div style="background:#fff;border-radius:10px;border:1px solid #e5e7eb;padding:1.25rem;margin-bottom:1.5rem;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
        <h2 style="font-size:0.95rem;font-weight:700;color:#087A48;">Recent Admissions</h2>
        <a href="/students" style="font-size:0.8rem;color:#087A48;font-weight:600;text-decoration:none;">View all →</a>
    </div>
    <?php if (empty($recentStudents)): ?>
    <div style="text-align:center;padding:2rem;color:#aaa;font-size:0.875rem;">
        No students yet. <a href="/students/create" style="color:#087A48;font-weight:600;">Add the first one →</a>
    </div>
    <?php else: ?>
    <div style="overflow-x:auto;">
    <table style="width:100%;border-collapse:collapse;min-width:500px;">
        <thead>
            <tr style="border-bottom:2px solid #f0f0f0;">
                <th style="padding:0.6rem 0.75rem;text-align:left;font-size:0.72rem;font-weight:700;color:#087A48;text-transform:uppercase;letter-spacing:0.04em;">Student</th>
                <th style="padding:0.6rem 0.75rem;text-align:left;font-size:0.72rem;font-weight:700;color:#087A48;text-transform:uppercase;letter-spacing:0.04em;">Adm. No.</th>
                <th style="padding:0.6rem 0.75rem;text-align:left;font-size:0.72rem;font-weight:700;color:#087A48;text-transform:uppercase;letter-spacing:0.04em;">Grade / Stream</th>
                <th style="padding:0.6rem 0.75rem;text-align:left;font-size:0.72rem;font-weight:700;color:#087A48;text-transform:uppercase;letter-spacing:0.04em;">Admitted</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($recentStudents as $s): ?>
        <tr style="border-bottom:1px solid #f9f9f9;" onmouseover="this.style.background='#f9fffe'" onmouseout="this.style.background=''">
            <td style="padding:0.65rem 0.75rem;">
                <div style="display:flex;align-items:center;gap:0.6rem;">
                    <?php $studentAvatarStudent = $s; $studentAvatarStyle = 'width:30px;height:30px;border-radius:50%;object-fit:cover;border:2px solid #d1e8dc;flex-shrink:0;'; require BASE_PATH . '/views/shared/student-avatar.php'; ?>
                    <span style="font-size:0.85rem;font-weight:600;color:#1a1a1a;"><?= htmlspecialchars($s['first_name'].' '.$s['last_name']) ?></span>
                </div>
            </td>
            <td style="padding:0.65rem 0.75rem;font-size:0.82rem;color:#087A48;font-weight:600;"><?= htmlspecialchars($s['admission_number']) ?></td>
            <td style="padding:0.65rem 0.75rem;font-size:0.82rem;color:#555;"><?= htmlspecialchars(($s['grade_name'] ?? '—').' · '.($s['stream_name'] ?? '—')) ?></td>
            <td style="padding:0.65rem 0.75rem;font-size:0.82rem;color:#888;"><?= $s['admission_date'] ? date('d M Y', strtotime($s['admission_date'])) : '—' ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>

<!-- Quick Actions -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:0.75rem;margin-bottom:1.5rem;">
<?php
$actions = [
    ['/students/create','Add Student','M12 4v16m8-8H4','#087A48','#e6f4ee'],
    ['/students','View Students','M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z','#1d4ed8','#dbeafe'],
    ['/attendance','Attendance','M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4','#d97706','#fef3c7'],
    ['/fees-management','Fees','M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z','#059669','#d1fae5'],
    ['/academic-reports','Reports','M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z','#7c3aed','#ede9fe'],
    ['/school-settings','Settings','M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z','#be185d','#fce7f3'],
];
foreach ($actions as [$href,$label,$icon,$color,$bg]): ?>
<a href="<?= $href ?>" style="background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:1rem;text-decoration:none;display:flex;flex-direction:column;align-items:center;gap:0.5rem;text-align:center;transition:box-shadow 0.2s;" onmouseover="this.style.boxShadow='0 4px 12px rgba(0,0,0,0.08)'" onmouseout="this.style.boxShadow=''">
    <div style="background:<?= $bg ?>;border-radius:8px;padding:0.6rem;">
        <svg style="width:20px;height:20px;color:<?= $color ?>;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?= $icon ?>"/></svg>
    </div>
    <span style="font-size:0.78rem;font-weight:600;color:#444;"><?= $label ?></span>
</a>
<?php endforeach; ?>
</div>

</div><!-- /page-content -->
</div><!-- /page-wrap -->

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js" integrity="sha384-e6nUZLBkQ86NJ6TVVKAeSaK8jWa3NhkYWZFomE39AvDbQWeie9PlQqM3pmYW5d1g" crossorigin="anonymous"></script>
<script>
Chart.defaults.font.family = "-apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif";
Chart.defaults.font.size   = 11;
Chart.defaults.color       = '#666';
Chart.defaults.maintainAspectRatio = false;

const green  = '#087A48';
const greens = ['#087A48','#059669','#10b981','#34d399','#6ee7b7','#a7f3d0','#d1fae5','#ecfdf5','#065f38','#047857'];

// ── Bar: Students by Grade ──────────────────────────────────────
new Chart(document.getElementById('gradeChart'), {
    type: 'bar',
    data: {
        labels: <?= $gradeLabels ?>,
        datasets: [{
            label: 'Students',
            data: <?= $gradeCounts ?>,
            backgroundColor: greens,
            borderRadius: 5,
            borderSkipped: false,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: '#f0f0f0' } },
            x: { grid: { display: false } }
        }
    }
});

// ── Doughnut: Gender ────────────────────────────────────────────
new Chart(document.getElementById('genderChart'), {
    type: 'doughnut',
    data: {
        labels: ['Male', 'Female'],
        datasets: [{
            data: <?= $genderData ?>,
            backgroundColor: ['#2563eb', '#e11d48'],
            borderWidth: 2,
            borderColor: '#fff',
            hoverOffset: 6,
        }]
    },
    options: {
        responsive: true,
        cutout: '65%',
        plugins: {
            legend: { display: false },
            tooltip: { callbacks: { label: ctx => ` ${ctx.label}: ${ctx.parsed}` } }
        }
    }
});

// ── Line: Monthly Admissions ────────────────────────────────────
new Chart(document.getElementById('monthlyChart'), {
    type: 'line',
    data: {
        labels: <?= $monthLabels ?>,
        datasets: [{
            label: 'Admissions',
            data: <?= $monthCounts ?>,
            borderColor: green,
            backgroundColor: 'rgba(8,122,72,0.08)',
            borderWidth: 2.5,
            pointBackgroundColor: green,
            pointRadius: 4,
            fill: true,
            tension: 0.4,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: '#f0f0f0' } },
            x: { grid: { display: false } }
        }
    }
});

// ── Bar: Monthly Collections ──────────────────────────────────
new Chart(document.getElementById('collectionsChart'), {
    type: 'bar',
    data: {
        labels: <?= $mcLabels ?>,
        datasets: [{
            label: 'KES Collected',
            data: <?= $mcAmounts ?>,
            backgroundColor: 'rgba(8,122,72,0.8)',
            borderRadius: 5,
            borderSkipped: false,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, grid: { color: '#f0f0f0' }, ticks: { callback: v => 'KES '+v.toLocaleString() } },
            x: { grid: { display: false } }
        }
    }
});

// ── Doughnut: Payment Methods ───────────────────────────────────
new Chart(document.getElementById('paymentMethodChart'), {
    type: 'doughnut',
    data: {
        labels: <?= $pmLabels ?>,
        datasets: [{
            data: <?= $pmAmounts ?>,
            backgroundColor: ['#087A48','#059669','#1d4ed8','#d97706','#7c3aed','#ef4444'],
            borderWidth: 2,
            borderColor: '#fff',
            hoverOffset: 6,
        }]
    },
    options: {
        responsive: true,
        cutout: '60%',
        plugins: {
            legend: { display: false },
            tooltip: { callbacks: { label: ctx => ` ${ctx.label}: KES ${ctx.parsed.toLocaleString()}` } }
        }
    }
});

// ── Doughnut: Fee payment status ────────────────────────────────
new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
        labels: <?= $feeStatusLabels ?>,
        datasets: [{
            data: <?= $feeStatusCounts ?>,
            backgroundColor: ['#059669','#f59e0b','#ef4444'],
            borderWidth: 2,
            borderColor: '#fff',
            hoverOffset: 6,
        }]
    },
    options: {
        responsive: true,
        cutout: '60%',
        plugins: {
            legend: { display: false },
            tooltip: { callbacks: { label: ctx => ` ${ctx.label}: ${ctx.parsed}` } }
        }
    }
});
</script>

<?php
$content = ob_get_clean();
require BASE_PATH . '/views/layout/app.php';
?>
