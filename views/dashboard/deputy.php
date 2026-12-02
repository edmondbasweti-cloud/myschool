<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$name = htmlspecialchars(trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')), ENT_QUOTES, 'UTF-8');
$profileAvatarFallback = app_path('/assets/images/portal-profile-avatar.svg');
$profileAvatar = !empty($user['photo_path'])
    ? app_path((string)$user['photo_path'])
    : $profileAvatarFallback;
$overview = $overview ?? [];
$attendanceToday = $attendanceToday ?? [];
$upcomingAssessments = $upcomingAssessments ?? [];
$gradeSummary = $gradeSummary ?? [];
$recentAdmissions = $recentAdmissions ?? [];
$announcements = $announcements ?? [];
?>
<style>
.deputy{--green:#087a48;--ink:#183c2c;--muted:#718078;--line:#e3ebe6;max-width:1500px;margin:auto;padding:22px clamp(14px,3vw,34px) 42px;color:var(--ink)}
.deputy-head{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:10px 14px;margin-bottom:10px;border-radius:11px;background:linear-gradient(125deg,#075b39,#0c8c55 72%,#21a66a);color:#fff;box-shadow:0 4px 12px rgba(8,122,72,.1)}
.deputy-avatar{width:42px;height:42px;flex:0 0 42px;border:2px solid rgba(255,255,255,.82);border-radius:50%;object-fit:cover;box-shadow:0 2px 6px rgba(0,0,0,.14)}
.deputy-head h1{margin:2px 0;font-size:clamp(1.05rem,2vw,1.3rem);color:#fff}.deputy-head p{margin:0;color:rgba(255,255,255,.82);font-size:.72rem}.deputy-eyebrow{text-transform:uppercase;letter-spacing:.1em;font-size:.62rem;font-weight:800;color:rgba(255,255,255,.75)}.deputy-date{padding:6px 9px;border:1px solid rgba(255,255,255,.25);border-radius:999px;background:rgba(255,255,255,.13);font-size:.68rem;white-space:nowrap}
.deputy-grid{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:14px}.deputy-card{min-width:0;padding:17px;border:1px solid var(--line);border-radius:13px;background:#fff;box-shadow:0 2px 8px rgba(24,55,39,.035)}.deputy-span-12{grid-column:span 12}.deputy-span-7{grid-column:span 7}.deputy-span-5{grid-column:span 5}.deputy-card h2{margin:0;color:var(--ink);font-size:1rem}.deputy-card-head{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:13px}.deputy-muted{color:var(--muted);font-size:.75rem}.deputy-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:14px}.deputy-kpi{padding:13px;border:1px solid #e6f0e9;border-radius:10px;background:#f5faf7}.deputy-kpi span{display:block;color:var(--muted);font-size:.73rem}.deputy-kpi strong{display:block;margin-top:5px;color:var(--ink);font-size:1.35rem}.deputy-actions{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:8px}.deputy-action{display:flex;align-items:center;justify-content:center;min-height:42px;padding:8px;border:1px solid #dfeae3;border-radius:9px;background:#f7faf8;color:#20613e;text-decoration:none;text-align:center;font-size:.75rem;font-weight:750}.deputy-action:hover{background:#eaf6ee}.deputy-list{display:grid;gap:8px}.deputy-row{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:10px 11px;border:1px solid #edf1ee;border-radius:9px}.deputy-row-main{min-width:0}.deputy-row strong{display:block;color:#263b30;font-size:.83rem}.deputy-row small{display:block;margin-top:3px;color:var(--muted);font-size:.72rem;line-height:1.4}.deputy-badge{padding:5px 8px;border-radius:999px;background:#e7f5ec;color:#16653d;font-size:.68rem;font-weight:750;white-space:nowrap}.deputy-badge.warn{background:#fff4df;color:#8a5a00}.deputy-empty{padding:17px;border:1px dashed #d9e5dd;border-radius:9px;color:var(--muted);text-align:center;font-size:.8rem;line-height:1.5}.deputy-bar{height:7px;margin-top:6px;overflow:hidden;border-radius:99px;background:#edf2ee}.deputy-bar span{display:block;height:100%;border-radius:inherit;background:linear-gradient(90deg,#087a48,#47b477)}.deputy-grade-row{padding:8px 0;border-bottom:1px solid #edf1ee}.deputy-grade-row:last-child{border-bottom:0}.deputy-grade-head{display:flex;justify-content:space-between;gap:10px;color:#43564a;font-size:.77rem}.deputy-notice-body{display:block;margin-top:5px;color:#64736a;font-size:.76rem;line-height:1.5;white-space:pre-line}.deputy-link{color:var(--green);font-size:.75rem;font-weight:750;text-decoration:none;white-space:nowrap}.deputy-link:hover{text-decoration:underline}
.deputy-grid>.deputy-card:first-child{border-top:3px solid #087a48}
.deputy-grid>.deputy-card:first-child .deputy-kpi:nth-child(1){border-color:#bfdbfe;background:linear-gradient(145deg,#eff6ff,#fff 78%)}.deputy-grid>.deputy-card:first-child .deputy-kpi:nth-child(1) strong{color:#1d4ed8}
.deputy-grid>.deputy-card:first-child .deputy-kpi:nth-child(2){border-color:#ddd6fe;background:linear-gradient(145deg,#f5f3ff,#fff 78%)}.deputy-grid>.deputy-card:first-child .deputy-kpi:nth-child(2) strong{color:#7c3aed}
.deputy-grid>.deputy-card:first-child .deputy-kpi:nth-child(3){border-color:#a5f3fc;background:linear-gradient(145deg,#ecfeff,#fff 78%)}.deputy-grid>.deputy-card:first-child .deputy-kpi:nth-child(3) strong{color:#0891b2}
.deputy-grid>.deputy-card:first-child .deputy-kpi:nth-child(4){border-color:#fde68a;background:linear-gradient(145deg,#fffbeb,#fff 78%)}.deputy-grid>.deputy-card:first-child .deputy-kpi:nth-child(4) strong{color:#d97706}
.deputy-action:nth-child(1){border-color:#bfdbfe;background:#eff6ff;color:#1d4ed8}.deputy-action:nth-child(2){border-color:#ddd6fe;background:#f5f3ff;color:#6d28d9}.deputy-action:nth-child(3){border-color:#99f6e4;background:#f0fdfa;color:#0f766e}.deputy-action:nth-child(4){border-color:#fde68a;background:#fffbeb;color:#b45309}.deputy-action:nth-child(5){border-color:#a7f3d0;background:#ecfdf5;color:#047857}.deputy-action:nth-child(6){border-color:#fecdd3;background:#fff1f2;color:#be123c}.deputy-action:hover{filter:brightness(.97)}
.deputy-grid>.deputy-card:nth-child(2){border-top:3px solid #2563eb}.deputy-grid>.deputy-card:nth-child(2) h2{color:#1d4ed8}
.deputy-grid>.deputy-card:nth-child(2) .deputy-kpi:nth-child(1){border-color:#bfdbfe;background:#eff6ff}.deputy-grid>.deputy-card:nth-child(2) .deputy-kpi:nth-child(1) strong{color:#1d4ed8}
.deputy-grid>.deputy-card:nth-child(2) .deputy-kpi:nth-child(2){border-color:#a5f3fc;background:#ecfeff}.deputy-grid>.deputy-card:nth-child(2) .deputy-kpi:nth-child(2) strong{color:#0891b2}
.deputy-grid>.deputy-card:nth-child(2) .deputy-kpi:nth-child(3){border-color:#fecaca;background:#fef2f2}.deputy-grid>.deputy-card:nth-child(2) .deputy-kpi:nth-child(3) strong{color:#dc2626}
.deputy-grid>.deputy-card:nth-child(2) .deputy-kpi:nth-child(4){border-color:#fde68a;background:#fffbeb}.deputy-grid>.deputy-card:nth-child(2) .deputy-kpi:nth-child(4) strong{color:#d97706}
.deputy-grid>.deputy-card:nth-child(3){border-top:3px solid #7c3aed}.deputy-grid>.deputy-card:nth-child(3) h2{color:#6d28d9}.deputy-grid>.deputy-card:nth-child(3) .deputy-badge{background:#f3e8ff;color:#6b21a8}
.deputy-grid>.deputy-card:nth-child(4){border-top:3px solid #d97706}.deputy-grid>.deputy-card:nth-child(4) h2{color:#b45309}.deputy-grid>.deputy-card:nth-child(4) .deputy-bar span{background:linear-gradient(90deg,#d97706,#fbbf24)}
.deputy-grid>.deputy-card:nth-child(5){border-top:3px solid #0891b2}.deputy-grid>.deputy-card:nth-child(5) h2{color:#0e7490}.deputy-grid>.deputy-card:nth-child(5) .deputy-badge{background:#cffafe;color:#0e7490}
.deputy-grid>.deputy-card:nth-child(6){border-top:3px solid #db2777}.deputy-grid>.deputy-card:nth-child(6) h2{color:#be185d}.deputy-grid>.deputy-card:nth-child(6) .deputy-badge{background:#fce7f3;color:#9d174d}
.deputy-grid>.deputy-card:nth-child(6) .deputy-badge.warn{background:#fff4df;color:#8a5a00}
@media(max-width:900px){.deputy-span-7,.deputy-span-5{grid-column:span 12}.deputy-actions{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:560px){.deputy{padding:14px 12px 28px}.deputy-head{padding:9px 10px;align-items:center;gap:7px}.deputy-avatar{width:34px;height:34px;flex-basis:34px}.deputy-date{font-size:.6rem;padding:5px 7px}.deputy-grid{gap:10px}.deputy-card{padding:14px}.deputy-kpis{grid-template-columns:repeat(2,minmax(0,1fr));gap:7px}.deputy-kpi{padding:10px}.deputy-kpi strong{font-size:1.15rem}.deputy-actions{grid-template-columns:repeat(2,minmax(0,1fr))}.deputy-row{align-items:flex-start}}
</style>
<div class="page-wrap">
<main class="page-content deputy">
  <div class="mobile-search-slot"></div>
  <header class="deputy-head"><div><div class="deputy-eyebrow">Deputy Headteacher portal</div><h1>Good day, <?= $name ?></h1><p>School operations and academic oversight in one place.</p></div><img class="deputy-avatar" src="<?= htmlspecialchars($profileAvatar, ENT_QUOTES, 'UTF-8') ?>" alt="Profile avatar" onerror="this.onerror=null;this.src='<?= htmlspecialchars($profileAvatarFallback, ENT_QUOTES, 'UTF-8') ?>'"><time class="deputy-date"><?= htmlspecialchars(date('l, j F Y'), ENT_QUOTES, 'UTF-8') ?></time></header>
  <div class="deputy-grid">
    <section class="deputy-card deputy-span-12">
      <div class="deputy-card-head"><h2>School overview</h2><span class="deputy-muted">Current school records</span></div>
      <div class="deputy-kpis">
        <div class="deputy-kpi"><span>Active students</span><strong><?= number_format((int)($overview['students_active'] ?? 0)) ?></strong></div>
        <div class="deputy-kpi"><span>Total student records</span><strong><?= number_format((int)($overview['students_total'] ?? 0)) ?></strong></div>
        <div class="deputy-kpi"><span>Active teachers</span><strong><?= number_format((int)($overview['teachers_active'] ?? 0)) ?></strong></div>
        <div class="deputy-kpi"><span>Classes this year</span><strong><?= number_format((int)($overview['classes_current_year'] ?? 0)) ?></strong></div>
      </div>
      <div class="deputy-card-head"><h2>Quick access</h2><span class="deputy-muted">Deputy Headteacher permissions</span></div>
      <nav class="deputy-actions" aria-label="Deputy Headteacher shortcuts">
        <a class="deputy-action" href="/students">Students</a><a class="deputy-action" href="/teachers">Teachers</a><a class="deputy-action" href="/classes">Classes &amp; subjects</a><a class="deputy-action" href="/attendance">Attendance</a><a class="deputy-action" href="/assessments">Assessments</a><a class="deputy-action" href="/reports/academic">Academic reports</a>
      </nav>
    </section>
    <section class="deputy-card deputy-span-5"><div class="deputy-card-head"><h2>Attendance today</h2><a class="deputy-link" href="/attendance">Open attendance</a></div>
      <div class="deputy-kpis" style="grid-template-columns:repeat(2,minmax(0,1fr));"><div class="deputy-kpi"><span>Students marked</span><strong><?= number_format((int)($attendanceToday['marked'] ?? 0)) ?></strong></div><div class="deputy-kpi"><span>Present</span><strong><?= number_format((int)($attendanceToday['present'] ?? 0)) ?></strong></div><div class="deputy-kpi"><span>Absent</span><strong><?= number_format((int)($attendanceToday['absent'] ?? 0)) ?></strong></div><div class="deputy-kpi"><span>Late / excused</span><strong><?= number_format((int)($attendanceToday['late'] ?? 0) + (int)($attendanceToday['excused'] ?? 0)) ?></strong></div></div>
    </section>
    <section class="deputy-card deputy-span-7"><div class="deputy-card-head"><h2>Upcoming assessments</h2><a class="deputy-link" href="/assessments">View assessments</a></div>
      <?php if (!$upcomingAssessments): ?><div class="deputy-empty">No upcoming assessments are scheduled.</div><?php else: ?><div class="deputy-list"><?php foreach ($upcomingAssessments as $assessment): ?><div class="deputy-row"><div class="deputy-row-main"><strong><?= htmlspecialchars($assessment['title'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars($assessment['subject_name'].' · '.$assessment['grade_name'].' '.$assessment['stream_name'], ENT_QUOTES, 'UTF-8') ?></small></div><span class="deputy-badge"><?= htmlspecialchars(date('j M', strtotime($assessment['assessment_date'])), ENT_QUOTES, 'UTF-8') ?></span></div><?php endforeach; ?></div><?php endif; ?>
    </section>
    <section class="deputy-card deputy-span-5"><div class="deputy-card-head"><h2>Students by grade</h2><a class="deputy-link" href="/students">Directory</a></div>
      <?php if (!$gradeSummary): ?><div class="deputy-empty">No active grades are set up yet.</div><?php else: foreach ($gradeSummary as $grade): $gradeTotal=(int)$grade['total']; $gradeActive=(int)$grade['active']; $gradePercent=$gradeTotal>0?round($gradeActive/$gradeTotal*100):0; ?><div class="deputy-grade-row"><div class="deputy-grade-head"><strong><?= htmlspecialchars($grade['name'], ENT_QUOTES, 'UTF-8') ?></strong><span><?= number_format($gradeActive) ?> active / <?= number_format($gradeTotal) ?></span></div><div class="deputy-bar"><span style="width:<?= $gradePercent ?>%"></span></div></div><?php endforeach; endif; ?>
    </section>
    <section class="deputy-card deputy-span-7"><div class="deputy-card-head"><h2>Recent admissions</h2><a class="deputy-link" href="/students">All students</a></div>
      <?php if (!$recentAdmissions): ?><div class="deputy-empty">No student records are available.</div><?php else: ?><div class="deputy-list"><?php foreach ($recentAdmissions as $student): ?><a class="deputy-row" href="/students/<?= (int)$student['id'] ?>" style="text-decoration:none"><span class="deputy-row-main"><strong><?= htmlspecialchars($student['first_name'].' '.$student['last_name'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars($student['admission_number'].' · '.trim(($student['grade_name'] ?? '').' '.($student['stream_name'] ?? '')), ENT_QUOTES, 'UTF-8') ?></small></span><span class="deputy-badge"><?= htmlspecialchars(date('j M Y', strtotime($student['admission_date'])), ENT_QUOTES, 'UTF-8') ?></span></a><?php endforeach; ?></div><?php endif; ?>
    </section>
    <section class="deputy-card deputy-span-12"><div class="deputy-card-head"><h2>School notices</h2><a class="deputy-link" href="/notifications">All notices<?= $unreadNotices ? ' · '.(int)$unreadNotices.' unread' : '' ?></a></div>
      <?php if (!$announcements): ?><div class="deputy-empty">No current school notices.</div><?php else: ?><div class="deputy-list"><?php foreach ($announcements as $announcement): ?><article class="deputy-row"><div class="deputy-row-main"><strong><?= htmlspecialchars($announcement['title'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars(date('j M Y, H:i', strtotime($announcement['published_at'])).' · '.ucfirst($announcement['priority']).(empty($announcement['is_read']) ? ' · New' : ''), ENT_QUOTES, 'UTF-8') ?></small><span class="deputy-notice-body"><?= htmlspecialchars($announcement['body'], ENT_QUOTES, 'UTF-8') ?></span></div><span class="deputy-badge<?= $announcement['priority']==='urgent'?' warn':'' ?>"><?= htmlspecialchars(ucfirst($announcement['priority']), ENT_QUOTES, 'UTF-8') ?></span></article><?php endforeach; ?></div><?php endif; ?>
    </section>
  </div>
</main>
</div>
<?php
$content = ob_get_clean();
require BASE_PATH . '/views/layout/app.php';
