<?php
$h = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$kes = static fn($v): string => 'KES ' . number_format((float)$v, abs((float)$v - round((float)$v)) < 0.00001 ? 0 : 2);
$pct = static fn($n, $d): int => $d > 0 ? (int)round($n / $d * 100) : 0;
$planLabel = static function(string $code): string {
    $map = ['free_trial'=>'Free Trial','trial'=>'Free Trial','starter'=>'Starter','standard'=>'Standard','premium'=>'Premium'];
    return $map[strtolower($code)] ?? ucwords(str_replace(['_','-'],' ',$code));
};
$collectionRate = $feesBilled > 0 ? (int)round($feesCollected / $feesBilled * 100) : null;
$dataAvailabilityRate = $totalSchools > 0 ? (int)round($schoolsWithData / $totalSchools * 100) : 0;
$maxPlan = $planMix ? max($planMix) : 1;
$maxEnroll = $enrollmentLeaders ? max(array_column($enrollmentLeaders,'students')) : 1;
$maxFee = $feeLeaders ? max(array_column($feeLeaders,'collected')) : 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $h($title ?? 'Dashboard') ?></title>
<?php require __DIR__ . '/partials/layout-styles.php'; ?>
<style>
:root{--g:#087a48;--gd:#075d39;--ink:#20342a;--mut:#718078;--line:#e4ebe6;--page:#f4f8f5}
*{box-sizing:border-box}
.dash{max-width:1400px;padding:26px 32px 48px}
.dash-head{align-items:flex-end;display:flex;justify-content:space-between;gap:16px;margin-bottom:20px}
.eyebrow{color:var(--g);font-size:10px;font-weight:800;letter-spacing:.12em;text-transform:uppercase}
.dash-head h1{font-size:24px;letter-spacing:-.025em;margin:4px 0 2px}
.dash-head p{color:var(--mut);font-size:12px;margin:0}
.dash-head-actions{display:flex;gap:8px;flex-shrink:0}
.btn{align-items:center;border-radius:8px;cursor:pointer;display:inline-flex;font-size:12px;font-weight:700;gap:6px;min-height:34px;padding:0 13px;text-decoration:none;border:1px solid transparent}
.btn-primary{background:var(--g);color:#fff}.btn-primary:hover{background:var(--gd)}
.btn-light{background:#fff;border-color:var(--line);color:var(--ink)}.btn-light:hover{background:#f8fbf9}
.kpi-grid{display:grid;gap:10px;grid-template-columns:repeat(4,minmax(0,1fr));margin-bottom:18px}
.kpi{background:#fff;border-radius:12px;box-shadow:0 4px 16px rgba(20,52,36,.07);padding:16px 18px;position:relative;overflow:hidden}
.kpi-label{color:var(--mut);font-size:10px;font-weight:700;letter-spacing:.06em;text-transform:uppercase}
.kpi-value{font-size:26px;font-weight:750;letter-spacing:-.03em;margin:5px 0 2px}
.kpi-sub{color:var(--mut);font-size:10px}
.kpi-badge{border-radius:6px;font-size:9px;font-weight:800;padding:3px 7px;position:absolute;right:14px;top:14px}
.kpi:nth-child(1){background:linear-gradient(160deg,#eff6ff 0,#fff 60%)}.kpi:nth-child(1) .kpi-value{color:#1d4ed8}.kpi:nth-child(1) .kpi-badge{background:#dbeafe;color:#1d4ed8}
.kpi:nth-child(2){background:linear-gradient(160deg,#ecfdf5 0,#fff 60%)}.kpi:nth-child(2) .kpi-value{color:#047857}.kpi:nth-child(2) .kpi-badge{background:#d1fae5;color:#047857}
.kpi:nth-child(3){background:linear-gradient(160deg,#fffbeb 0,#fff 60%)}.kpi:nth-child(3) .kpi-value{color:#b45309}.kpi:nth-child(3) .kpi-badge{background:#fef3c7;color:#b45309}
.kpi:nth-child(4){background:linear-gradient(160deg,#f5f3ff 0,#fff 60%)}.kpi:nth-child(4) .kpi-value{color:#6d28d9}.kpi:nth-child(4) .kpi-badge{background:#ede9fe;color:#6d28d9}
.kpi:nth-child(5){background:linear-gradient(160deg,#ecfeff 0,#fff 60%)}.kpi:nth-child(5) .kpi-value{color:#0e7490}.kpi:nth-child(5) .kpi-badge{background:#cffafe;color:#0e7490}
.kpi:nth-child(6){background:linear-gradient(160deg,#fff0f3 0,#fff 60%)}.kpi:nth-child(6) .kpi-value{color:#be185d}.kpi:nth-child(6) .kpi-badge{background:#fce7f3;color:#be185d}
.kpi:nth-child(7){background:linear-gradient(160deg,#f0fdf4 0,#fff 60%)}.kpi:nth-child(7) .kpi-value{color:#15803d}.kpi:nth-child(7) .kpi-badge{background:#dcfce7;color:#15803d}
.kpi:nth-child(8){background:linear-gradient(160deg,#fff7ed 0,#fff 60%)}.kpi:nth-child(8) .kpi-value{color:#c2410c}.kpi:nth-child(8) .kpi-badge{background:#ffedd5;color:#c2410c}
.section-grid{display:grid;gap:14px;grid-template-columns:repeat(2,minmax(0,1fr));margin-bottom:14px}
.card{background:#fff;border-radius:12px;box-shadow:0 4px 16px rgba(20,52,36,.07);overflow:hidden}
.card-head{align-items:flex-start;border-bottom:1px solid var(--line);display:flex;justify-content:space-between;gap:12px;padding:16px 18px}
.card-head h2{font-size:14px;margin:0}
.card-head p{color:var(--mut);font-size:10px;margin:3px 0 0}
.card-tag{background:#f1f5f2;border-radius:999px;color:#4a5e51;font-size:9px;font-weight:750;padding:4px 9px;white-space:nowrap}
.card-body{padding:16px 18px}
.bar-row+.bar-row{margin-top:11px}
.bar-label{align-items:center;display:flex;font-size:11px;justify-content:space-between;margin-bottom:4px}
.bar-label strong{font-size:11px}
.bar-track{background:#edf2ef;border-radius:999px;height:7px;overflow:hidden}
.bar-track span{border-radius:inherit;display:block;height:100%}
.bar-blue span{background:linear-gradient(90deg,#2563eb,#60a5fa)}
.bar-green span{background:linear-gradient(90deg,#059669,#34d399)}
.bar-amber span{background:linear-gradient(90deg,#d97706,#fbbf24)}
.bar-purple span{background:linear-gradient(90deg,#7c3aed,#a78bfa)}
.bar-rose span{background:linear-gradient(90deg,#be185d,#f472b6)}
.legend{color:var(--mut);display:flex;flex-wrap:wrap;font-size:10px;gap:6px 16px;margin-top:10px}
.legend strong{color:var(--ink)}
.val-row{display:grid;gap:8px;grid-template-columns:repeat(3,minmax(0,1fr));margin-top:12px}
.val-box{background:#f8faf9;border-radius:8px;padding:9px 10px}
.val-box span{color:var(--mut);display:block;font-size:9px}
.val-box strong{color:var(--ink);display:block;font-size:11px;margin-top:3px;overflow-wrap:anywhere}
.leader-list{display:grid;gap:10px}
.leader-row{align-items:center;display:grid;gap:10px;grid-template-columns:24px minmax(0,1fr) auto}
.leader-rank{align-items:center;background:#fffbeb;border-radius:6px;color:#b45309;display:inline-flex;font-size:9px;font-weight:800;height:24px;justify-content:center}
.leader-name{font-size:11px;font-weight:700;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.leader-sub{color:var(--mut);font-size:9px}
.leader-count{color:#92400e;font-size:10px;font-weight:750;white-space:nowrap}
.leader-count-green{color:#065f46}
.table-wrap{overflow-x:auto}
table{border-collapse:collapse;width:100%}
th{background:#f8fbf9;color:var(--mut);font-size:10px;font-weight:750;letter-spacing:.06em;padding:10px 12px;text-align:left;text-transform:uppercase}
td{border-top:1px solid #edf1ee;font-size:11px;padding:11px 12px;vertical-align:middle}
.chip{border-radius:20px;display:inline-flex;font-size:9px;font-weight:700;padding:3px 8px}
.chip-active{background:#e9f6ed;color:#17653a}
.chip-inactive{background:#f2f3f2;color:#66716a}
.chip-plan{background:#f1f5f2;color:#4a5e51;text-transform:capitalize}
.chip-trial{background:#fef3c7;color:#92400e}
.empty-note{color:var(--mut);font-size:11px;padding:14px 0;text-align:center}
.alert-box{align-items:center;background:#fffbeb;border:1px solid #fde68a;border-radius:10px;display:flex;gap:12px;margin-bottom:14px;padding:13px 16px}
.alert-box-icon{color:#d97706;font-size:18px;flex-shrink:0}
.alert-box-text{font-size:12px}.alert-box-text strong{color:#92400e}
.alert-box a{color:#b45309;font-weight:700}
.full-card{grid-column:1/-1}
@media(max-width:1100px){.kpi-grid{grid-template-columns:repeat(4,minmax(0,1fr))}.section-grid{grid-template-columns:1fr}}
@media(max-width:700px){.kpi-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.dash{padding:18px 15px 36px}.dash-head{flex-direction:column;align-items:flex-start}}
</style>
</head>
<body>
<?php require __DIR__ . '/partials/layout-start.php'; ?>
<div class="platform-content-area">
<main class="dash">

<header class="dash-head">
    <div>
        <div class="eyebrow">Platform overview</div>
        <h1>Dashboard</h1>
        <p>Live snapshot of all schools, enrollment, billing, and platform health.</p>
    </div>
    <div class="dash-head-actions">
        <?php if ($pendingRegs > 0): ?>
            <a class="btn btn-light" href="/super-admin/registrations">&#9888; <?= (int)$pendingRegs ?> pending</a>
        <?php endif; ?>
        <a class="btn btn-primary" href="/super-admin/tenants/create">+ Add school</a>
    </div>
</header>

<?php if ($pendingRegs > 0): ?>
<div class="alert-box">
    <span class="alert-box-icon">&#9888;</span>
    <div class="alert-box-text"><strong><?= (int)$pendingRegs ?> school registration<?= $pendingRegs > 1 ? 's' : '' ?> pending review.</strong> <a href="/super-admin/registrations">Review now &rarr;</a></div>
</div>
<?php endif; ?>

<!-- KPI row 1 -->
<div class="kpi-grid">
    <div class="kpi">
        <span class="kpi-badge">SCHOOLS</span>
        <div class="kpi-label">Total schools</div>
        <div class="kpi-value"><?= number_format($totalSchools) ?></div>
        <div class="kpi-sub"><?= number_format($activeSchools) ?> active &middot; <?= number_format($inactiveSchools) ?> inactive</div>
    </div>
    <div class="kpi">
        <span class="kpi-badge">ACTIVE</span>
        <div class="kpi-label">Active schools</div>
        <div class="kpi-value"><?= number_format($activeSchools) ?></div>
        <div class="kpi-sub"><?= $totalSchools > 0 ? $pct($activeSchools, $totalSchools) : 0 ?>% of all schools</div>
    </div>
    <div class="kpi">
        <span class="kpi-badge">TRIAL</span>
        <div class="kpi-label">On trial plan</div>
        <div class="kpi-value"><?= number_format($trialSchools) ?></div>
        <div class="kpi-sub"><?= $totalSchools > 0 ? $pct($trialSchools, $totalSchools) : 0 ?>% of all schools</div>
    </div>
    <div class="kpi">
        <span class="kpi-badge">DATA</span>
        <div class="kpi-label">Schools with available data</div>
        <div class="kpi-value"><?= number_format($schoolsWithData) ?></div>
        <div class="kpi-sub"><?= $dataAvailabilityRate ?>% availability across schools</div>
    </div>
    <div class="kpi">
        <span class="kpi-badge">STUDENTS</span>
        <div class="kpi-label">Active students</div>
        <div class="kpi-value"><?= $activeStudents > 0 ? number_format($activeStudents) : '—' ?></div>
        <div class="kpi-sub"><?= number_format($totalStudents) ?> total records</div>
    </div>
    <div class="kpi">
        <span class="kpi-badge">BILLED</span>
        <div class="kpi-label">Fees billed</div>
        <div class="kpi-value" style="font-size:18px"><?= $feesBilled > 0 ? $h($kes($feesBilled)) : '—' ?></div>
        <div class="kpi-sub">Across all schools</div>
    </div>
    <div class="kpi">
        <span class="kpi-badge">COLLECTED</span>
        <div class="kpi-label">Fees collected</div>
        <div class="kpi-value" style="font-size:18px"><?= $feesCollected > 0 ? $h($kes($feesCollected)) : '—' ?></div>
        <div class="kpi-sub"><?= $collectionRate !== null ? $collectionRate . '% collection rate' : 'No billing data' ?></div>
    </div>
    <div class="kpi">
        <span class="kpi-badge">REQUESTS</span>
        <div class="kpi-label">Platform requests</div>
        <div class="kpi-value"><?= $totalRequests > 0 ? number_format($totalRequests) : '—' ?></div>
        <div class="kpi-sub"><?= number_format((float)$totalStorageMb, 1) ?> MB storage used</div>
    </div>
</div>

<!-- Analytics grid -->
<div class="section-grid">

    <!-- Plan mix -->
    <div class="card">
        <div class="card-head">
            <div><h2>Plan distribution</h2><p>Schools by subscription plan</p></div>
            <span class="card-tag"><?= count($planMix) ?> plans</span>
        </div>
        <div class="card-body">
            <?php if (empty($planMix)): ?>
                <div class="empty-note">No plan data yet.</div>
            <?php else: $colors = ['bar-blue','bar-green','bar-amber','bar-purple','bar-rose']; $ci = 0;
            foreach ($planMix as $code => $cnt): ?>
                <div class="bar-row">
                    <div class="bar-label"><span><?= $h($planLabel($code)) ?></span><strong><?= (int)$cnt ?> school<?= $cnt > 1 ? 's' : '' ?></strong></div>
                    <div class="bar-track <?= $colors[$ci % count($colors)] ?>"><span style="width:<?= (int)round($cnt/$maxPlan*100) ?>%"></span></div>
                </div>
            <?php $ci++; endforeach; endif; ?>
        </div>
    </div>

    <!-- Database health -->
    <div class="card">
        <div class="card-head">
            <div><h2>School data availability</h2><p>Tenant-scoped records available at page load</p></div>
            <span class="card-tag"><?= $dataAvailabilityRate ?>% available</span>
        </div>
        <div class="card-body">
            <div class="bar-track bar-blue"><span style="width:<?= $dataAvailabilityRate ?>%"></span></div>
            <div class="legend">
                <span><strong><?= number_format($schoolsWithData) ?></strong> available</span>
                <span><strong><?= number_format(max(0,$totalSchools-$schoolsWithData)) ?></strong> unavailable</span>
                <span><strong><?= number_format($totalSchools) ?></strong> total</span>
            </div>
            <div class="val-row">
                <div class="val-box"><span>Total schools</span><strong><?= number_format($totalSchools) ?></strong></div>
                <div class="val-box"><span>Available</span><strong><?= number_format($schoolsWithData) ?></strong></div>
                <div class="val-box"><span>Unavailable</span><strong><?= number_format(max(0,$totalSchools-$schoolsWithData)) ?></strong></div>
            </div>
        </div>
    </div>

    <!-- Fee collection -->
    <div class="card">
        <div class="card-head">
            <div><h2>Fee collection</h2><p>Approved collections vs billed amounts</p></div>
            <span class="card-tag"><?= $collectionRate !== null ? $collectionRate.'%' : 'No data' ?></span>
        </div>
        <div class="card-body">
            <div class="bar-track bar-green"><span style="width:<?= $collectionRate !== null ? min(100,max(0,$collectionRate)) : 0 ?>%"></span></div>
            <div class="val-row">
                <div class="val-box"><span>Billed</span><strong><?= $feesBilled > 0 ? $h($kes($feesBilled)) : '—' ?></strong></div>
                <div class="val-box"><span>Collected</span><strong><?= $feesCollected > 0 ? $h($kes($feesCollected)) : '—' ?></strong></div>
                <div class="val-box"><span>Outstanding</span><strong><?= $feesOutstanding > 0 ? $h($kes($feesOutstanding)) : '—' ?></strong></div>
            </div>
            <?php if (!empty($feeLeaders)): ?>
            <div style="margin-top:14px;border-top:1px solid var(--line);padding-top:12px">
                <div style="color:var(--mut);font-size:10px;font-weight:700;margin-bottom:8px;text-transform:uppercase;letter-spacing:.06em">Top collectors</div>
                <div class="leader-list">
                    <?php foreach ($feeLeaders as $i => $fl): ?>
                    <div class="leader-row">
                        <span class="leader-rank"><?= str_pad((string)($i+1),2,'0',STR_PAD_LEFT) ?></span>
                        <div>
                            <div class="leader-name"><?= $h($fl['name']) ?></div>
                            <div class="bar-track bar-green" style="margin-top:4px"><span style="width:<?= (int)round($fl['collected']/$maxFee*100) ?>%"></span></div>
                        </div>
                        <span class="leader-count leader-count-green"><?= $h($kes($fl['collected'])) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Enrollment leaders -->
    <div class="card">
        <div class="card-head">
            <div><h2>Enrollment leaders</h2><p>Top schools by active student count</p></div>
            <span class="card-tag">Top <?= count($enrollmentLeaders) ?></span>
        </div>
        <div class="card-body">
            <?php if (empty($enrollmentLeaders)): ?>
                <div class="empty-note">No student data reported yet.</div>
            <?php else: ?>
            <div class="leader-list">
                <?php foreach ($enrollmentLeaders as $i => $el): ?>
                <div class="leader-row">
                    <span class="leader-rank"><?= str_pad((string)($i+1),2,'0',STR_PAD_LEFT) ?></span>
                    <div>
                        <div class="leader-name"><?= $h($el['name']) ?></div>
                        <div class="bar-track bar-amber" style="margin-top:4px"><span style="width:<?= (int)round($el['students']/$maxEnroll*100) ?>%"></span></div>
                    </div>
                    <span class="leader-count"><?= number_format($el['students']) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Collection rates per school -->
    <?php if (!empty($collectionRates)): ?>
    <div class="card">
        <div class="card-head">
            <div><h2>Collection rates</h2><p>Fee collection % per school</p></div>
            <span class="card-tag">Top <?= count($collectionRates) ?></span>
        </div>
        <div class="card-body">
            <?php foreach ($collectionRates as $cr): ?>
            <div class="bar-row">
                <div class="bar-label"><span><?= $h($cr['name']) ?></span><strong><?= (int)$cr['rate'] ?>%</strong></div>
                <div class="bar-track bar-purple"><span style="width:<?= min(100,(int)$cr['rate']) ?>%"></span></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Platform usage -->
    <?php if (!empty($topByRequests)): ?>
    <div class="card">
        <div class="card-head">
            <div><h2>Platform usage</h2><p>Top schools by requests (last 30 days)</p></div>
            <span class="card-tag"><?= number_format($totalRequests) ?> total</span>
        </div>
        <div class="card-body">
            <?php $maxReq = max(array_column($topByRequests,'total_requests')) ?: 1; ?>
            <?php foreach ($topByRequests as $u): ?>
            <div class="bar-row">
                <div class="bar-label"><span><?= $h($u['name']) ?></span><strong><?= number_format((int)$u['total_requests']) ?></strong></div>
                <div class="bar-track bar-rose"><span style="width:<?= (int)round((int)$u['total_requests']/$maxReq*100) ?>%"></span></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Billing summary -->
    <div class="card">
        <div class="card-head">
            <div><h2>Billing summary</h2><p>Platform-level payment overview</p></div>
            <a class="card-tag" href="/super-admin/billing" style="text-decoration:none">View billing &rarr;</a>
        </div>
        <div class="card-body">
            <div class="val-row" style="grid-template-columns:repeat(2,minmax(0,1fr))">
                <div class="val-box"><span>Total payments</span><strong><?= number_format((int)($billingSummary['total_payments'] ?? 0)) ?></strong></div>
                <div class="val-box"><span>Completed</span><strong><?= number_format((int)($billingSummary['completed_payments'] ?? 0)) ?></strong></div>
                <div class="val-box"><span>Pending</span><strong><?= number_format((int)($billingSummary['pending_payments'] ?? 0)) ?></strong></div>
                <div class="val-box"><span>Amount collected</span><strong><?= $h($kes($billingSummary['collected_amount'] ?? 0)) ?></strong></div>
                <div class="val-box"><span>Active subscriptions</span><strong><?= number_format((int)($billingSummary['active_subscriptions'] ?? 0)) ?></strong></div>
                <div class="val-box"><span>Expired subscriptions</span><strong><?= number_format((int)($billingSummary['expired_subscriptions'] ?? 0)) ?></strong></div>
            </div>
        </div>
    </div>

    <!-- Recent schools -->
    <div class="card full-card">
        <div class="card-head">
            <div><h2>Recently registered schools</h2><p>Latest 8 schools by registration date</p></div>
            <a class="card-tag" href="/super-admin/tenants" style="text-decoration:none">All schools &rarr;</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>School</th><th>Plan</th><th>Status</th><th>Registered</th></tr></thead>
                <tbody>
                <?php if (empty($recentSchools)): ?>
                    <tr><td colspan="4" class="empty-note">No schools registered yet.</td></tr>
                <?php else: foreach ($recentSchools as $s):
                    $isActive = (bool)$s['is_active'];
                    $isTrial = in_array(strtolower($s['plan']),['trial','free_trial'],true);
                    $ts = $s['created_at'] ? strtotime((string)$s['created_at']) : false;
                ?>
                    <tr>
                        <td><strong><?= $h($s['name']) ?></strong><br><span style="color:var(--mut);font-size:10px"><?= $h($s['slug']) ?></span></td>
                        <td><span class="chip <?= $isTrial ? 'chip-trial' : 'chip-plan' ?>"><?= $h($planLabel($s['plan'])) ?></span></td>
                        <td><span class="chip <?= $isActive ? 'chip-active' : 'chip-inactive' ?>"><?= $isActive ? 'Active' : 'Inactive' ?></span></td>
                        <td><?= $ts ? date('M j, Y', $ts) : '—' ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div><!-- /section-grid -->
</main>
</div>
<?php require __DIR__ . '/partials/layout-end.php'; ?>
</body>
</html>
