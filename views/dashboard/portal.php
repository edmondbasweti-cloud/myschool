<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$name = htmlspecialchars($user['first_name'] ?? 'there', ENT_QUOTES, 'UTF-8');
$data = $portalData ?? [];
$day = date('l, j M Y');
$profileAvatarFallback = app_path('/assets/images/portal-profile-avatar.svg');
$teacherPhoto = trim((string)($data['teacher']['photo_path'] ?? ''));
if ($teacherPhoto === '') {
    $teacherPhoto = trim((string)($user['photo_path'] ?? ''));
}
$teacherAvatar = $teacherPhoto !== '' ? $teacherPhoto : $profileAvatarFallback;
$parentPhoto = trim((string)($user['photo_path'] ?? ''));
$parentAvatar = $parentPhoto !== '' ? app_path($parentPhoto) : $profileAvatarFallback;
$studentAvatarStudent = is_array($data['student'] ?? null) ? $data['student'] : [];
if ($studentAvatarStudent && empty($studentAvatarStudent['photo_path']) && !empty($user['photo_path'])) {
    $studentAvatarStudent['photo_path'] = (string)$user['photo_path'];
}
?>
<style>
.portal { --green:#087a48; --ink:#173b2b; --muted:#718078; --line:#e3ebe6; padding:22px clamp(14px,3vw,34px) 42px; max-width:1500px; margin:auto; }
.portal-welcome { background:linear-gradient(128deg,#075b39,#0c8c55 72%,#21a66a); color:#fff; border-radius:14px; padding:14px clamp(16px,2vw,24px); display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:12px; box-shadow:0 6px 18px rgba(8,122,72,.14); }
.portal-welcome--class-teacher{border:1px solid rgba(151,255,194,.72);animation:class-teacher-glow 2.8s ease-in-out infinite alternate}
@keyframes class-teacher-glow{from{box-shadow:0 0 0 1px rgba(111,237,162,.36),0 0 10px rgba(82,224,139,.3),0 8px 26px rgba(8,122,72,.16)}to{box-shadow:0 0 0 2px rgba(165,255,201,.82),0 0 24px rgba(82,224,139,.68),0 8px 28px rgba(8,122,72,.22)}}
.portal-eyebrow { font-size:.68rem; text-transform:uppercase; letter-spacing:.1em; opacity:.8; font-weight:700; }
.portal-welcome h1 { font-size:clamp(1.3rem,3vw,1.8rem); line-height:1.15; margin:4px 0; color:white; }
.portal-welcome p { margin:0; color:rgba(255,255,255,.83); font-size:.82rem; }
.portal-date { white-space:nowrap; background:rgba(255,255,255,.13); border:1px solid rgba(255,255,255,.22); border-radius:999px; padding:6px 9px; font-size:.7rem; }
.portal-welcome-meta{display:flex;flex-direction:row;align-items:center;justify-content:flex-end;gap:9px}.portal-welcome-details{display:flex;flex-direction:column;align-items:flex-end;gap:4px}.portal-role-tags{display:flex;justify-content:flex-end;flex-wrap:wrap;gap:5px}.portal-role-tag{padding:5px 9px;border:1px solid rgba(255,255,255,.44);border-radius:999px;background:rgba(255,255,255,.16);color:#fff;font-size:.68rem;font-weight:750;white-space:nowrap}.portal-teacher-photo{width:76px;height:76px;flex:0 0 76px;border:2px solid rgba(255,255,255,.82);border-radius:50%;object-fit:cover;box-shadow:0 3px 10px rgba(0,0,0,.16)}.portal-teacher-initials{width:76px;height:76px;flex:0 0 76px;display:grid;place-items:center;border:2px solid rgba(255,255,255,.82);border-radius:50%;background:rgba(255,255,255,.18);color:#fff;font-size:1.45rem;font-weight:800;box-shadow:0 3px 10px rgba(0,0,0,.16)}
.portal-account-avatar{width:76px;height:76px;flex:0 0 76px;border:2px solid rgba(255,255,255,.82);border-radius:50%;object-fit:cover;box-shadow:0 3px 10px rgba(0,0,0,.16)}
.student-profile-welcome .student-photo-avatar{width:72px;height:72px;flex:0 0 72px;border:2px solid rgba(255,255,255,.86);border-radius:50%;object-fit:cover;box-shadow:0 3px 10px rgba(0,0,0,.16)}
.portal-grid { display:grid; grid-template-columns:repeat(12,minmax(0,1fr)); gap:14px; }
.portal-card { min-width:0; background:#fff; border:1px solid var(--line); border-radius:14px; padding:17px; box-shadow:0 2px 8px rgba(24,55,39,.035); }
.portal-card--wide { grid-column:span 8; } .portal-card--side { grid-column:span 4; } .portal-card--full { grid-column:1/-1; }
.portal-card h2 { color:var(--ink); font-size:1rem; margin:0 0 13px; }
.portal-card-head { display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:12px; }
.portal-card-head h2 { margin:0; }
.portal-link { color:var(--green); font-size:.8rem; font-weight:700; text-decoration:none; }
.portal-link:hover { text-decoration:underline; }
.portal-metrics { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:10px; margin-bottom:14px; }
.portal-metric { background:#f5faf7; border:1px solid #e6f0e9; border-radius:11px; padding:13px; }
.portal-metric span { display:block; color:var(--muted); font-size:.74rem; line-height:1.3; }
.portal-metric strong { display:block; color:var(--ink); font-size:1.3rem; margin-top:5px; }
.portal-list { display:grid; gap:9px; }
.portal-row { display:flex; justify-content:space-between; align-items:center; gap:12px; border:1px solid #edf1ee; border-radius:10px; padding:11px 12px; min-width:0; }
.portal-row-main { min-width:0; }
.portal-row strong { display:block; color:#263b30; font-size:.86rem; }
.portal-row small { display:block; color:var(--muted); font-size:.75rem; margin-top:3px; }
.portal-badge { background:#e7f5ec; color:#16653d; padding:5px 9px; border-radius:999px; font-size:.72rem; font-weight:700; white-space:nowrap; }
.portal-badge--warn { background:#fff4df; color:#8a5a00; }
.portal-empty { border:1px dashed #d9e5dd; border-radius:10px; padding:18px; color:var(--muted); text-align:center; font-size:.85rem; line-height:1.5; }
.portal-table-wrap { overflow-x:auto; -webkit-overflow-scrolling:touch; }
.portal-table { width:100%; border-collapse:collapse; min-width:440px; }
.portal-table th { text-align:left; color:#718078; text-transform:uppercase; letter-spacing:.06em; font-size:.68rem; padding:9px 8px; border-bottom:1px solid var(--line); }
.portal-table td { color:#35483d; font-size:.8rem; padding:11px 8px; border-bottom:1px solid #edf1ee; }
.portal-table tr:last-child td { border-bottom:0; }
.portal-child { display:flex; align-items:center; gap:11px; }
.portal-avatar { width:38px; height:38px; flex:0 0 38px; border-radius:12px; background:#e8f5ed; color:var(--green); display:grid; place-items:center; font-weight:800; }
.portal-actions { display:flex; flex-wrap:wrap; gap:8px; margin-top:14px; }
.portal-action { display:inline-flex; justify-content:center; align-items:center; min-height:40px; background:#087a48; color:#fff; text-decoration:none; font-weight:700; border-radius:9px; padding:9px 13px; font-size:.8rem; }
.portal-action--soft { color:#087a48; background:#eef7f1; }
.portal-teacher-quick-actions{margin:0 0 14px}
.portal-teacher-quick-actions a.portal-action--results{background:#2875c7;color:#fff;border:1px solid #1f63aa}
.portal-teacher-quick-actions a.portal-action--fees{background:#d58b17;color:#fff;border:1px solid #b8760d}
.portal-exam-action{color:var(--green);font-size:.78rem;font-weight:750;text-decoration:none;white-space:nowrap}.portal-exam-action:hover{text-decoration:underline}.portal-exam-action--muted{color:var(--muted);font-size:.74rem;white-space:nowrap}
.portal--parent{background:linear-gradient(155deg,#effaf4 0%,#edf6ff 55%,#f7f1ff 100%);min-height:100vh;overflow-x:clip}
.portal--parent .portal-welcome{background:linear-gradient(125deg,#064e3b 0%,#07834f 55%,#0d7284 100%);box-shadow:0 8px 24px rgba(6,80,50,.2)}
.portal--parent .portal-card{border-color:#dcebe1;box-shadow:0 3px 12px rgba(24,55,39,.05)}
.portal--parent .portal-metric:nth-child(1){background:linear-gradient(135deg,#e8faf0,#d7f4e3);border-color:#b9e8ca}
.portal--parent .portal-metric:nth-child(1) strong{color:#087a48}
.portal--parent .portal-metric:nth-child(2){background:linear-gradient(135deg,#fff9e9,#fff0c7);border-color:#f4d98c}
.portal--parent .portal-metric:nth-child(2) strong{color:#98620a}
.portal--parent .portal-metric:nth-child(3){background:linear-gradient(135deg,#eef5ff,#dfeaff);border-color:#c4d8f5}
.portal--parent .portal-metric:nth-child(3) strong{color:#315ca8}
.portal--parent .portal-shortcut:nth-child(1){background:#edf5ff;border-color:#cfdef8;color:#315ca8}
.portal--parent .portal-shortcut:nth-child(2){background:#f4efff;border-color:#dfd3f7;color:#6744a0}
.portal--parent .portal-shortcut:nth-child(3){background:#fff6e6;border-color:#f2dfb6;color:#94620c}
.portal--parent .portal-shortcut:nth-child(4){background:#eaf8ef;border-color:#cae8d3;color:#237044}
.portal--parent .portal-shortcut:nth-child(5){background:#e9f8f8;border-color:#c5e8e7;color:#176d72}
.portal--parent .portal-shortcut:nth-child(6){background:#fff0f2;border-color:#f3d4da;color:#a34159}
.portal--parent .portal-shortcut:hover{filter:brightness(.97)}
@media(max-width:1024px){
  .portal--parent .portal-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
  .portal--parent .portal-card--wide,.portal--parent .portal-card--side{grid-column:span 1}
  .portal--parent .portal-card--full{grid-column:1/-1}
}
@media(max-width:768px){
  .portal--parent.portal{padding:12px 10px 90px}
  .portal--parent .portal-grid{grid-template-columns:minmax(0,1fr);gap:10px}
  .portal--parent .portal-card--wide,.portal--parent .portal-card--side,.portal--parent .portal-card--full{grid-column:1/-1;min-width:0;max-width:100%}
  .portal--parent .portal-card{padding:13px;border-radius:12px}
  .portal--parent .portal-card-head{align-items:flex-start;flex-wrap:wrap}
  .portal--parent .portal-metrics{grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;margin-bottom:10px}
  .portal--parent .portal-metric{min-width:0;padding:9px}
  .portal--parent .portal-metric span{font-size:.66rem}
  .portal--parent .portal-metric strong{font-size:clamp(.9rem,4vw,1.15rem);overflow-wrap:anywhere}
  .portal--parent .portal-shortcuts{grid-template-columns:repeat(2,minmax(0,1fr));gap:6px}
  .portal--parent .portal-shortcut{min-width:0;font-size:.7rem;overflow-wrap:anywhere}
  .portal--parent .portal-course-grid{grid-template-columns:1fr}
  .portal--parent .portal-child{min-width:0;flex:1}
  .portal--parent .portal-row{flex-wrap:wrap;align-items:flex-start;min-width:0}
  .portal--parent .portal-row-main{flex:1 1 150px;min-width:0;overflow-wrap:anywhere}
  .portal--parent .portal-table-wrap{max-width:100%;overflow-x:auto}
}
@media(max-width:480px){
  .portal--parent.portal{padding:10px 8px 90px}
  .portal--parent .portal-welcome{align-items:flex-start;padding:12px;gap:8px}
  .portal--parent .portal-welcome h1{font-size:1.15rem}
  .portal--parent .portal-welcome-meta{gap:6px;flex-wrap:wrap}
  .portal--parent .portal-account-avatar{width:52px;height:52px;flex-basis:52px}
  .portal--parent .portal-date{font-size:.62rem;white-space:normal;text-align:center}
  .portal--parent .portal-role-tag{font-size:.62rem}
  .portal--parent .portal-metrics{gap:5px}
  .portal--parent .portal-metric{padding:8px 7px}
}
.portal--teacher{background:linear-gradient(155deg,#effaf4 0%,#eef5ff 55%,#f8f2ff 100%);min-height:100vh;overflow-x:clip}
.portal--teacher .portal-welcome{background:linear-gradient(125deg,#063e2e 0%,#087a58 52%,#2563a6 100%);box-shadow:0 8px 24px rgba(8,76,73,.2)}
.portal--teacher .portal-card{border-color:#dbe8ed;box-shadow:0 3px 12px rgba(24,55,72,.05)}
.portal--teacher .portal-metric:nth-child(1){background:linear-gradient(135deg,#e7f8ef,#d4f1df);border-color:#b9e5ca}
.portal--teacher .portal-metric:nth-child(1) strong{color:#087a48}
.portal--teacher .portal-metric:nth-child(2){background:linear-gradient(135deg,#eaf4ff,#dceaff);border-color:#c3d8f6}
.portal--teacher .portal-metric:nth-child(2) strong{color:#285ca4}
.portal--teacher .portal-metric:nth-child(3){background:linear-gradient(135deg,#f3edff,#e8ddff);border-color:#d8c8f4}
.portal--teacher .portal-metric:nth-child(3) strong{color:#6941a5}
.portal--teacher .portal-mini-stat:nth-child(1){background:#e8f8ef;border-color:#c5e8d1}
.portal--teacher .portal-mini-stat:nth-child(2){background:#eaf3ff;border-color:#c8dcf6}
.portal--teacher .portal-mini-stat:nth-child(3){background:#fff3e5;border-color:#f1ddbd}
.portal--teacher .portal-mini-stat:nth-child(4){background:#f3edff;border-color:#ded2f6}
.portal--teacher .portal-shortcut:nth-child(1){background:#edf5ff;border-color:#cfdef8;color:#315ca8}
.portal--teacher .portal-shortcut:nth-child(2){background:#fff0f2;border-color:#f3d4da;color:#a34159}
.portal--teacher .portal-shortcut:nth-child(3){background:#eaf8ef;border-color:#cae8d3;color:#237044}
.portal--teacher .portal-shortcut:nth-child(4){background:#fff6e6;border-color:#f2dfb6;color:#94620c}
.portal--teacher .portal-shortcut:nth-child(5){background:#f4efff;border-color:#dfd3f7;color:#6744a0}
.portal--teacher .portal-shortcut:hover{filter:brightness(.97)}
@media(max-width:1024px){
  .portal--teacher .portal-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
  .portal--teacher .portal-card--wide,.portal--teacher .portal-card--side{grid-column:span 1}
  .portal--teacher .portal-card--full{grid-column:1/-1}
}
@media(max-width:768px){
  .portal--teacher.portal{padding:12px 10px 90px}
  .portal--teacher .portal-grid{grid-template-columns:minmax(0,1fr);gap:10px}
  .portal--teacher .portal-grid>.portal-card{grid-column:1/-1;min-width:0;max-width:100%}
  .portal--teacher .portal-card{padding:13px;border-radius:12px}
  .portal--teacher .portal-card-head{align-items:flex-start;flex-wrap:wrap}
  .portal--teacher .portal-metrics{grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;margin-bottom:10px}
  .portal--teacher .portal-metric{min-width:0;padding:9px}
  .portal--teacher .portal-metric span{font-size:.66rem}
  .portal--teacher .portal-metric strong{font-size:clamp(.9rem,4vw,1.15rem);overflow-wrap:anywhere}
  .portal--teacher .portal-teacher-quick-actions{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:7px}
  .portal--teacher .portal-teacher-quick-actions .portal-action{min-width:0;text-align:center}
  .portal--teacher .portal-shortcuts{grid-template-columns:repeat(2,minmax(0,1fr));gap:6px}
  .portal--teacher .portal-shortcut{min-width:0;font-size:.7rem;overflow-wrap:anywhere}
  .portal--teacher .portal-row{flex-wrap:wrap;align-items:flex-start;min-width:0}
  .portal--teacher .portal-row-main{flex:1 1 150px;min-width:0;overflow-wrap:anywhere}
}
@media(max-width:480px){
  .portal--teacher.portal{padding:10px 8px 90px}
  .portal--teacher .portal-welcome{align-items:flex-start;padding:12px;gap:8px}
  .portal--teacher .portal-welcome h1{font-size:1.15rem}
  .portal--teacher .portal-welcome-meta{gap:6px;flex-wrap:wrap}
  .portal--teacher .portal-account-avatar,.portal--teacher .portal-teacher-photo,.portal--teacher .portal-teacher-initials{width:52px;height:52px;flex-basis:52px}
  .portal--teacher .portal-date{font-size:.62rem;white-space:normal;text-align:center}
  .portal--teacher .portal-role-tag{font-size:.62rem}
  .portal--teacher .portal-metrics{gap:5px}
  .portal--teacher .portal-metric{padding:8px 7px}
}
@media(prefers-reduced-motion:reduce){.portal-welcome--class-teacher{animation:none;box-shadow:0 0 0 2px rgba(165,255,201,.72),0 0 14px rgba(82,224,139,.4)}}
.portal-mini-stats{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:7px}.portal-mini-stat{padding:9px;border-radius:9px;background:#f5faf7;border:1px solid #e5efe8}.portal-mini-stat span{display:block;color:var(--muted);font-size:.66rem}.portal-mini-stat strong{display:block;margin-top:3px;color:var(--ink);font-size:1.05rem}.portal-shortcuts{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:7px}.portal-shortcut{display:flex;align-items:center;justify-content:center;min-height:42px;padding:8px;border:1px solid #dfeae3;border-radius:9px;background:#f7faf8;color:#20613e;text-decoration:none;font-size:.74rem;font-weight:700;text-align:center}.portal-shortcut:hover{background:#eaf6ee}
.portal-course-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}.portal-course-card{min-width:0;padding:12px;border:1px solid #e7eee9;border-radius:10px;background:#fbfdfb}.portal-course-card strong{display:block;color:#263b30;font-size:.86rem}.portal-course-card small{display:block;color:var(--muted);font-size:.74rem;margin-top:4px}.portal-course-card p{margin:8px 0 0;color:#64736a;font-size:.76rem;line-height:1.5}.portal-course-meta{display:flex;gap:6px;flex-wrap:wrap;margin-top:9px}.portal-course-meta span{border-radius:999px;padding:4px 7px;background:#eef7f1;color:#42604e;font-size:.67rem;font-weight:700}.portal-announcement-body{display:block;margin-top:5px;color:#64736a;font-size:.76rem;line-height:1.5;white-space:pre-line}.portal-row--stack{align-items:flex-start}.portal-attendance-date{font-variant-numeric:tabular-nums}
.portal-class-row{align-items:flex-start}.portal-class-subjects{display:flex;flex-wrap:wrap;gap:5px;margin-top:7px}.portal-class-subjects span{display:inline-flex;padding:4px 8px;border:1px solid #dcebe1;border-radius:999px;background:#f4faf6;color:#315c41;font-size:.7rem;font-weight:650}.portal-class-subject-details{display:none}.portal-class-subject-details summary{list-style:none;display:inline-flex;align-items:center;gap:5px;min-height:36px;padding:6px 9px;border:1px solid #d7e9dd;border-radius:8px;background:#f4faf6;color:#087a48;font-size:.72rem;font-weight:750;cursor:pointer}.portal-class-subject-details summary::-webkit-details-marker{display:none}.portal-class-subject-details[open] summary{background:#eaf6ee}.portal-class-subject-details .portal-class-subjects{margin-top:7px}
/* ── Student portal large-screen redesign ── */
.portal--student{--s-green:#087a48;--s-ink:#173b2b;--s-muted:#5e7268;--s-line:#deeae2}
.portal--student .portal-grid{display:grid;grid-template-columns:290px minmax(0,1fr);grid-template-rows:auto;gap:12px;align-items:start}

/* Hero banner */
.s-hero{grid-column:1/-1;position:relative;overflow:hidden;border-radius:14px;background:linear-gradient(130deg,#054d30 0%,#087a48 55%,#0fa85f 100%);color:#fff;padding:20px 24px;display:flex;align-items:center;justify-content:space-between;gap:18px;box-shadow:0 6px 20px rgba(8,92,55,.18)}
.s-hero::before{content:'';position:absolute;inset:0;background:url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.04'%3E%3Ccircle cx='30' cy='30' r='28'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E") repeat;pointer-events:none}
.s-hero-left{position:relative;z-index:1;flex:1;min-width:0}
.s-hero-eyebrow{font-size:.66rem;font-weight:750;text-transform:uppercase;letter-spacing:.12em;color:rgba(255,255,255,.72);margin-bottom:4px}
.s-hero h1{font-size:clamp(1.3rem,2.5vw,1.9rem);font-weight:800;line-height:1.1;margin:0 0 5px;color:#fff}
.s-hero-sub{font-size:.8rem;color:rgba(255,255,255,.82);margin:0 0 12px}
.s-hero-chips{display:flex;flex-wrap:wrap;gap:6px}
.s-hero-chip{display:inline-flex;align-items:center;gap:5px;padding:5px 10px;border:1px solid rgba(255,255,255,.3);border-radius:999px;background:rgba(255,255,255,.12);color:#fff;font-size:.7rem;font-weight:700;backdrop-filter:blur(4px)}
.s-hero-chip svg{width:11px;height:11px;flex:none}
.s-hero-right{position:relative;z-index:1;flex:none;display:flex;flex-direction:column;align-items:center;gap:8px}
.s-hero-avatar{width:72px;height:72px;border-radius:50%;border:3px solid rgba(255,255,255,.85);object-fit:cover;box-shadow:0 4px 16px rgba(0,0,0,.2)}
.s-hero-avatar-initials{width:72px;height:72px;border-radius:50%;border:3px solid rgba(255,255,255,.85);background:rgba(255,255,255,.18);display:grid;place-items:center;font-size:1.6rem;font-weight:800;color:#fff;box-shadow:0 4px 16px rgba(0,0,0,.2)}
.s-hero-date{padding:4px 10px;border:1px solid rgba(255,255,255,.28);border-radius:999px;background:rgba(255,255,255,.12);color:rgba(255,255,255,.9);font-size:.67rem;font-weight:600;white-space:nowrap}

/* Left column: profile + shortcuts */
.s-col-left{grid-column:1;display:flex;flex-direction:column;gap:10px}

/* Right column: main content */
.s-col-right{grid-column:2;display:flex;flex-direction:column;gap:10px}

/* Stat cards row */
.s-stats{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:7px}
.s-stat{min-width:0;padding:10px 11px;border-radius:11px;border:1px solid var(--s-line);background:#fff;box-shadow:0 1px 4px rgba(24,55,39,.04);display:grid;grid-template-columns:30px minmax(0,1fr);grid-template-rows:auto auto auto;align-items:center;column-gap:9px;row-gap:2px}
.s-stat-icon{grid-column:1;grid-row:1 / span 3;width:30px;height:30px;flex:none;border-radius:8px;display:grid;place-items:center}
.s-stat-icon svg{width:15px;height:15px}
.s-stat-label{grid-column:2;grid-row:1;min-width:0;font-size:.64rem;color:var(--s-muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em;margin-bottom:2px;overflow-wrap:anywhere}
.s-stat-value{grid-column:2;grid-row:2;min-width:0;font-size:1.1rem;font-weight:800;color:var(--s-ink);line-height:1.1;overflow-wrap:anywhere}
.s-stat-sub{grid-column:2;grid-row:3;min-width:0;font-size:.62rem;color:var(--s-muted);margin-top:2px;overflow-wrap:anywhere}

/* Section cards */
.s-card{background:#fff;border:1px solid var(--s-line);border-radius:13px;padding:14px;box-shadow:0 2px 8px rgba(24,55,39,.035)}
.s-card-head{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:10px;padding-bottom:9px;border-bottom:1px solid #edf2ee}
.s-card-head h2{margin:0;font-size:.88rem;font-weight:750;color:var(--s-ink)}
.s-card-link{color:var(--s-green);font-size:.74rem;font-weight:700;text-decoration:none;white-space:nowrap}
.s-card-link:hover{text-decoration:underline}
.s-badge{display:inline-flex;align-items:center;padding:3px 8px;border-radius:999px;background:#e7f5ec;color:#16653d;font-size:.68rem;font-weight:700;white-space:nowrap}
.s-badge--warn{background:#fff4df;color:#8a5a00}
.s-badge--info{background:#e8f0fe;color:#1a56db}

/* Shortcuts grid */
.s-shortcuts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px}
.s-shortcut{display:flex;align-items:center;gap:7px;min-width:0;padding:8px 10px;border:1px solid #e0ebe3;border-radius:9px;background:#f8fbf9;color:#1a4a30;text-decoration:none;font-size:.73rem;font-weight:700;overflow-wrap:anywhere;transition:background .15s,border-color .15s,transform .15s}
.s-shortcut:hover{background:#eaf6ee;border-color:#a9d2b7;transform:translateY(-1px)}
.s-shortcut svg{width:14px;height:14px;flex:none;color:var(--s-green)}

/* Course cards */
.s-courses{display:flex;flex-direction:column;gap:7px}
.s-course{padding:10px 11px;border:1px solid #e4eee7;border-radius:10px;background:#fbfdfb;display:flex;align-items:center;gap:10px}
.s-course-icon{width:32px;height:32px;flex:none;border-radius:8px;background:#e7f5ec;display:grid;place-items:center}
.s-course-icon svg{width:16px;height:16px;color:var(--s-green)}
.s-course-body{flex:1;min-width:0}
.s-course-title{font-size:.82rem;font-weight:700;color:#1a3a28;margin:0 0 2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.s-course-meta{font-size:.69rem;color:var(--s-muted);margin:0 0 5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.s-course-chips{display:flex;gap:4px;flex-wrap:wrap}
.s-course-chip{padding:2px 6px;border-radius:999px;background:#eef7f1;color:#2d6b47;font-size:.63rem;font-weight:700}

/* Results list */
.s-results{display:flex;flex-direction:column;gap:5px;max-height:380px;overflow-y:auto;padding-right:3px;scrollbar-width:thin;scrollbar-color:#b9d6c3 #f3f8f4}
.s-result-row{display:flex;align-items:center;gap:8px;padding:8px 10px;border:1px solid #e6eee8;border-radius:9px;background:#fff}
.s-result-dot{width:8px;height:8px;flex:none;border-radius:50%;background:var(--s-green)}
.s-result-body{flex:1;min-width:0}
.s-result-subject{font-size:.78rem;font-weight:700;color:#1a3a28;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.s-result-meta{font-size:.67rem;color:var(--s-muted);margin-top:1px}

/* Attendance rows */
.s-att-rows{display:flex;flex-direction:column;gap:5px}
.s-att-row{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:7px 10px;border:1px solid #e9f0eb;border-radius:9px;background:#fff}
.s-att-date{font-size:.76rem;font-weight:600;color:#1a3a28}
.s-att-remark{font-size:.67rem;color:var(--s-muted);margin-top:1px}

/* Notices */
.s-notices{display:flex;flex-direction:column;gap:7px}
.s-notice{padding:10px 11px;border:1px solid #e8efe9;border-radius:10px;background:#fff}
.s-notice-title{font-size:.81rem;font-weight:700;color:#1a3a28;margin:0 0 3px}
.s-notice-meta{font-size:.68rem;color:var(--s-muted);margin:0 0 4px}
.s-notice-body{font-size:.74rem;color:#4a5e52;line-height:1.5;margin:0;white-space:pre-line}

/* Exams */
.s-exams{display:flex;flex-direction:column;gap:6px}
.s-exam-row{display:flex;align-items:center;gap:10px;padding:9px 11px;border:1px solid #e9f0eb;border-radius:10px;background:#fff}
.s-exam-icon{width:30px;height:30px;flex:none;border-radius:8px;background:#fff0f3;display:grid;place-items:center}
.s-exam-icon svg{width:15px;height:15px;color:#c24b62}
.s-exam-body{flex:1;min-width:0}
.s-exam-title{font-size:.81rem;font-weight:700;color:#1a3a28;margin:0 0 2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.s-exam-meta{font-size:.69rem;color:var(--s-muted)}
.s-exam-action{flex:none;padding:5px 10px;border-radius:7px;background:var(--s-green);color:#fff;font-size:.7rem;font-weight:700;text-decoration:none;white-space:nowrap}
.s-exam-action--soft{background:#eef7f1;color:var(--s-green)}
.s-exam-action--muted{color:var(--s-muted);font-size:.69rem;white-space:nowrap}

/* Empty state */
.s-empty{display:flex;align-items:center;gap:10px;padding:13px;border:1px dashed #d5e8db;border-radius:10px;background:#f8fbf9;color:var(--s-muted);font-size:.78rem;line-height:1.45}
.s-empty-icon{width:30px;height:30px;flex:none;border-radius:9px;background:#e7f5ec;display:grid;place-items:center}
.s-empty-icon svg{width:15px;height:15px;color:var(--s-green)}

/* Scroll anchor offset */
.portal--student [id^="student-"]{scroll-margin-top:72px}

/* ── Tablet (769–1024px) ── */
@media(max-width:1024px){
  .portal--student .portal-grid{grid-template-columns:240px minmax(0,1fr);gap:10px}
  .s-hero{padding:16px 18px}
  .s-hero h1{font-size:1.35rem}
  .s-hero-sub{margin-bottom:8px}
}

/* ── Mobile (≤768px): single column, right col first ── */
@media(max-width:768px){
  .portal--student{background:#f2f7f4;overflow-x:clip}
  .portal--student .portal-grid{grid-template-columns:1fr;gap:10px}
  .portal--student .s-hero,
  .portal--student .s-col-left,
  .portal--student .s-col-right,
  .portal--student .s-card{min-width:0;max-width:100%}
  /* reorder: hero → right col → left col */
  .s-hero{order:0;grid-column:1}
  .s-col-right{order:1;grid-column:1}
  .s-col-left{order:2;grid-column:1}
  /* hero compact */
  .s-hero{padding:14px 16px;border-radius:12px;gap:12px}
  .s-hero h1{font-size:1.2rem;margin-bottom:4px}
  .s-hero-sub{font-size:.74rem;margin-bottom:8px}
  .s-hero-eyebrow{font-size:.6rem}
  .s-hero-chips{gap:5px}
  .s-hero-chip{font-size:.65rem;padding:4px 8px}
  .s-hero-avatar,.s-hero-avatar-initials{width:56px;height:56px;border-width:2px}
  .s-hero-date{font-size:.62rem;padding:3px 8px}
  /* stats: 2×2 grid */
  .s-stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:7px}
  .s-stat{padding:9px 10px}
  .s-stat-value{font-size:1rem}
  /* shortcuts: 3 per row on mobile */
  .s-shortcuts{grid-template-columns:repeat(3,minmax(0,1fr));gap:5px}
  .s-shortcut{padding:7px 6px;font-size:.67rem;gap:5px}
  .s-shortcut svg{width:13px;height:13px}
  /* cards */
  .s-card{padding:12px;border-radius:12px}
  .s-card-head{flex-wrap:wrap;margin-bottom:8px;padding-bottom:7px}
  .s-card-head>div{min-width:0;flex-wrap:wrap}
  .s-card-head h2{font-size:.84rem}
  .s-hero-chip,.s-shortcut{min-width:0;overflow-wrap:anywhere}
  /* courses */
  .s-course{padding:9px 10px}
  .s-course-title{font-size:.78rem}
  .s-course-meta{font-size:.65rem}
  /* exam rows */
  .s-exam-row{padding:8px 10px;gap:8px}
  .s-exam-body,.s-course-body,.s-result-body,.s-att-row>div{min-width:0;overflow-wrap:anywhere}
  .s-exam-title{font-size:.77rem}
  .s-exam-action{max-width:42%;padding:4px 9px;font-size:.67rem;text-align:center;white-space:normal}
  /* result rows */
  .s-result-row{padding:7px 9px}
  .s-result-subject{font-size:.74rem}
  /* attendance */
  .s-att-row{padding:6px 9px}
  .s-att-date{font-size:.72rem}
  /* notices */
  .s-notice{padding:9px 10px}
  .s-notice-title{font-size:.77rem}
  .s-notice-body{font-size:.71rem}
  /* portal padding */
  .portal--student.portal{padding:10px 10px 100px}
  /* remove max-height scroll on mobile — let content flow */
  .s-results{max-height:none}
}

/* ── Small mobile (≤480px) ── */
@media(max-width:480px){
  .s-hero{align-items:flex-start;padding:12px 13px}
  .s-hero-right{display:flex;gap:4px}
  .s-hero-avatar,.s-hero-avatar-initials{width:48px;height:48px}
  .s-hero-date{font-size:.58rem;padding:3px 6px}
  .s-hero h1{font-size:1.1rem}
  .s-shortcuts{grid-template-columns:repeat(2,minmax(0,1fr))}
  .s-stats{grid-template-columns:repeat(2,minmax(0,1fr))}
  .s-card{padding:10px;border-radius:10px}
  .portal--student.portal{padding:8px 8px 90px}
}
/* Keep old portal-welcome hidden for student */
.portal--student .portal-welcome{display:none}

/* ── Student portal colour theme ── */
/* Page background */
.portal--student{background:linear-gradient(160deg,#f0faf4 0%,#eaf4f8 50%,#f5f0fc 100%);min-height:100vh}

/* Hero: richer multi-stop gradient + subtle mesh */
.s-hero{background:linear-gradient(125deg,#033d26 0%,#076b40 30%,#0a9458 60%,#0d7a8a 100%);box-shadow:0 8px 32px rgba(6,80,50,.28)}
.s-hero::after{content:'';position:absolute;inset:0;background:radial-gradient(ellipse at 80% 20%,rgba(255,255,255,.08) 0%,transparent 60%);pointer-events:none}

/* Stat cards: each one gets its own accent colour */
.s-stat:nth-child(1){background:linear-gradient(135deg,#e8faf1,#d1f5e3);border-color:#a7e8c5}
.s-stat:nth-child(1) .s-stat-value{color:#065f38}
.s-stat:nth-child(2){background:linear-gradient(135deg,#fffbeb,#fef3c7);border-color:#fcd34d}
.s-stat:nth-child(2) .s-stat-value{color:#92400e}
.s-stat:nth-child(3){background:linear-gradient(135deg,#f3f0ff,#ede9fe);border-color:#c4b5fd}
.s-stat:nth-child(3) .s-stat-value{color:#5b21b6}
.s-stat:nth-child(4){background:linear-gradient(135deg,#fff0f5,#ffe4ed);border-color:#fca5c0}
.s-stat:nth-child(4) .s-stat-value{color:#9d174d}

/* Section cards: coloured left border accent per section */
#student-learning{border-left:3px solid #7c3aed;background:linear-gradient(160deg,#fff 70%,#f8f5ff)}
#student-learning .s-card-head h2{color:#6d28d9}
#student-learning .s-course-icon{background:#ede9fe;color:#7c3aed}
#student-learning .s-course-icon svg{color:#7c3aed}
#student-learning .s-exam-action--soft{background:#ede9fe;color:#6d28d9}

#student-exams{border-left:3px solid #db2777;background:linear-gradient(160deg,#fff 70%,#fff0f6)}
#student-exams .s-card-head h2{color:#be185d}
#student-exams .s-exam-icon{background:#fce7f3}
#student-exams .s-exam-icon svg{color:#db2777}
#student-exams .s-exam-action{background:#db2777}
#student-exams .s-exam-action--soft{background:#fce7f3;color:#be185d}

#student-results{border-left:3px solid #2563eb;background:linear-gradient(160deg,#fff 70%,#eff6ff)}
#student-results .s-card-head h2{color:#1d4ed8}
#student-results .s-badge{background:#dbeafe;color:#1e40af}

#student-notices{border-left:3px solid #d97706;background:linear-gradient(160deg,#fff 70%,#fffbeb)}
#student-notices .s-card-head h2{color:#b45309}
#student-notices .s-notice-title{color:#92400e}
#student-notices .s-notice{border-color:#fde68a;background:#fffdf5}

#student-attendance{border-left:3px solid #0891b2;background:linear-gradient(160deg,#fff 70%,#ecfeff)}
#student-attendance .s-card-head h2{color:#0e7490}
#student-attendance .s-att-row{border-color:#cffafe}

/* Quick links card */
.s-col-left .s-card:not(#student-attendance){background:linear-gradient(160deg,#fff 60%,#f0fdf4);border-color:#bbf7d0}

/* Coloured shortcuts */
.s-shortcuts .s-shortcut:nth-child(1){background:#f0fdf4;border-color:#86efac;color:#166534}
.s-shortcuts .s-shortcut:nth-child(1) svg{color:#16a34a}
.s-shortcuts .s-shortcut:nth-child(2){background:#fff0f6;border-color:#fbcfe8;color:#9d174d}
.s-shortcuts .s-shortcut:nth-child(2) svg{color:#db2777}
.s-shortcuts .s-shortcut:nth-child(3){background:#eff6ff;border-color:#bfdbfe;color:#1e40af}
.s-shortcuts .s-shortcut:nth-child(3) svg{color:#2563eb}
.s-shortcuts .s-shortcut:nth-child(4){background:#ecfeff;border-color:#a5f3fc;color:#0e7490}
.s-shortcuts .s-shortcut:nth-child(4) svg{color:#0891b2}
.s-shortcuts .s-shortcut:nth-child(5){background:#fffbeb;border-color:#fde68a;color:#92400e}
.s-shortcuts .s-shortcut:nth-child(5) svg{color:#d97706}
.s-shortcuts .s-shortcut:nth-child(6){background:#f5f3ff;border-color:#ddd6fe;color:#5b21b6}
.s-shortcuts .s-shortcut:nth-child(6) svg{color:#7c3aed}
.s-shortcuts .s-shortcut:hover{filter:brightness(.96);transform:translateY(-1px)}

/* Course cards: alternating tints */
.s-courses .s-course:nth-child(odd){background:linear-gradient(135deg,#f8f5ff,#fff)}
.s-courses .s-course:nth-child(even){background:linear-gradient(135deg,#f0fdf4,#fff)}

/* Attendance badge colours */
.s-badge{background:#dcfce7;color:#166534}
.s-badge--warn{background:#fef3c7;color:#92400e}
.s-badge--info{background:#dbeafe;color:#1e40af}

/* Result dot colours already set inline; row hover */
.s-result-row:hover{background:#f8faff;border-color:#bfdbfe}
.s-exam-row:hover{background:#fff5f9;border-color:#fbcfe8}
.s-att-row:hover{background:#f0fdfe;border-color:#a5f3fc}
.s-course:hover{background:linear-gradient(135deg,#ede9fe,#f0fdf4)!important;border-color:#c4b5fd}

/* Transition on all interactive rows */
.s-result-row,.s-exam-row,.s-att-row,.s-course{transition:background .15s,border-color .15s}
@media(prefers-reduced-motion:reduce){.s-result-row,.s-exam-row,.s-att-row,.s-course{transition:none}}

/* ── Student portal buttons ── */
.s-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;font-weight:700;border-radius:8px;text-decoration:none;border:none;cursor:pointer;transition:filter .15s,transform .15s;white-space:nowrap;line-height:1}
.s-btn:hover{filter:brightness(.93);transform:translateY(-1px)}
.s-btn:active{transform:translateY(0)}
.s-btn svg{width:13px;height:13px;flex:none}
/* sizes */
.s-btn--sm{padding:5px 11px;font-size:.7rem}
.s-btn--md{padding:7px 14px;font-size:.76rem}
.s-btn--lg{padding:9px 18px;font-size:.82rem}
.s-btn--full{width:100%;justify-content:center}
/* variants */
.s-btn--green{background:#087a48;color:#fff;box-shadow:0 2px 8px rgba(8,122,72,.25)}
.s-btn--green-soft{background:#dcfce7;color:#166534;border:1px solid #86efac}
.s-btn--purple{background:#7c3aed;color:#fff;box-shadow:0 2px 8px rgba(124,58,237,.25)}
.s-btn--purple-soft{background:#ede9fe;color:#6d28d9;border:1px solid #c4b5fd}
.s-btn--pink{background:#db2777;color:#fff;box-shadow:0 2px 8px rgba(219,39,119,.25)}
.s-btn--pink-soft{background:#fce7f3;color:#be185d;border:1px solid #fbcfe8}
.s-btn--blue{background:#2563eb;color:#fff;box-shadow:0 2px 8px rgba(37,99,235,.25)}
.s-btn--blue-soft{background:#dbeafe;color:#1e40af;border:1px solid #bfdbfe}
.s-btn--amber{background:#d97706;color:#fff;box-shadow:0 2px 8px rgba(217,119,6,.25)}
.s-btn--amber-soft{background:#fef3c7;color:#92400e;border:1px solid #fcd34d}
.s-btn--cyan{background:#0891b2;color:#fff;box-shadow:0 2px 8px rgba(8,145,178,.25)}
.s-btn--cyan-soft{background:#cffafe;color:#0e7490;border:1px solid #a5f3fc}
.s-btn--ghost{background:rgba(255,255,255,.15);color:#fff;border:1px solid rgba(255,255,255,.35);backdrop-filter:blur(4px)}
.s-btn--ghost:hover{background:rgba(255,255,255,.25)}
/* card footer button row */
.s-card-footer{display:flex;gap:7px;flex-wrap:wrap;margin-top:12px;padding-top:10px;border-top:1px solid #edf2ee}
@media(max-width:768px){.s-btn--md{padding:6px 12px;font-size:.72rem}.s-btn--lg{padding:8px 14px;font-size:.76rem}.s-card-footer{gap:6px;margin-top:9px;padding-top:8px}}
</style>

<div class="page-wrap">
<main class="page-content portal<?= $portalRole === 'student' ? ' portal--student' : ($portalRole === 'parent' ? ' portal--parent' : ($portalRole === 'teacher' ? ' portal--teacher' : '')) ?>">
  <div class="mobile-search-slot"></div>
  <header class="portal-welcome <?= !empty($user['is_class_teacher']) ? 'portal-welcome--class-teacher' : '' ?>">
    <div><div class="portal-eyebrow"><?= ucfirst($portalRole) ?> portal</div><h1>Welcome, <?= $name ?></h1><p>Your school day, in one place.</p></div>
    <div class="portal-welcome-meta">
      <div class="portal-welcome-details"><div class="portal-date"><?= htmlspecialchars($day) ?></div><?php $accountRole = trim((string)($user['role_name'] ?? '')); $specificRole = $accountRole !== '' && strtolower($accountRole) !== 'teacher' ? $accountRole : ''; ?><?php if ($specificRole !== ''): ?><div class="portal-role-tags"><span class="portal-role-tag"><?= htmlspecialchars($specificRole) ?></span></div><?php endif; ?></div>
      <?php if ($portalRole === 'teacher'): ?>
        <img class="<?= $teacherPhoto !== '' ? 'portal-teacher-photo' : 'portal-account-avatar' ?>" src="<?= htmlspecialchars($teacherAvatar, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?> profile photo" onerror="this.onerror=null;this.src='<?= htmlspecialchars($profileAvatarFallback, ENT_QUOTES, 'UTF-8') ?>'">
      <?php elseif ($portalRole === 'parent'): ?>
        <img class="portal-account-avatar" src="<?= htmlspecialchars($parentAvatar, ENT_QUOTES, 'UTF-8') ?>" alt="Parent profile photo" onerror="this.onerror=null;this.src='<?= htmlspecialchars($profileAvatarFallback, ENT_QUOTES, 'UTF-8') ?>'">
      <?php elseif ($portalRole === 'student' && $studentAvatarStudent): ?>
        <?php $studentAvatarStyle = 'width:46px;height:46px;border-radius:14px;object-fit:cover;border:2px solid #dcebe1;'; require BASE_PATH . '/views/shared/student-avatar.php'; ?>
      <?php elseif ($portalRole === 'student'): ?>
        <img class="portal-account-avatar" src="<?= htmlspecialchars($parentPhoto !== '' ? app_path($parentPhoto) : $profileAvatarFallback, ENT_QUOTES, 'UTF-8') ?>" alt="Student profile photo" onerror="this.onerror=null;this.src='<?= htmlspecialchars($profileAvatarFallback, ENT_QUOTES, 'UTF-8') ?>'">
      <?php endif; ?>
    </div>
  </header>

  <?php if ($portalRole === 'teacher'): $teacher = $data['teacher'] ?? null; $classes = $data['classes'] ?? []; $schedule = $data['schedule'] ?? []; $upcomingAssessments = $data['upcoming_assessments'] ?? []; $attendanceToday = $data['attendance_today'] ?? []; $latestAssessmentId = max(array_map('intval', array_column($classes, 'latest_assessment_id')) ?: [0]); ?>
    <nav class="portal-actions portal-teacher-quick-actions" aria-label="Teaching shortcuts">
      <a class="portal-action" href="<?= $latestAssessmentId ? '/assessments/'.$latestAssessmentId.'/marks' : '/assessments' ?>">Enter marks</a>
      <a class="portal-action portal-action--results" href="<?= $latestAssessmentId ? '/assessments/'.$latestAssessmentId.'/results' : '/assessments' ?>">See results</a>
      <?php if (!empty($user['is_class_teacher'])): ?><a class="portal-action portal-action--fees" href="/finance/accounts">Check fees</a><?php endif; ?>
    </nav>
    <div class="portal-grid">
      <section class="portal-card portal-card--full">
        <div class="portal-card-head"><h2>Teaching overview</h2><span class="portal-badge"><?= htmlspecialchars($teacher['department'] ?? 'Teacher') ?></span></div>
        <?php if (!$teacher): ?><div class="portal-empty">Your teacher profile is not linked to this account yet. Ask the school administrator to connect it.</div>
        <?php else: $learners = array_sum(array_map(static fn($row) => (int)$row['student_count'], $classes)); $pending = array_sum(array_map(static fn($row) => (int)$row['pending_assessments'], $classes)); ?>
          <div class="portal-metrics"><div class="portal-metric"><span>Assigned classes</span><strong><?= count($classes) ?></strong></div><div class="portal-metric"><span>Class enrolments</span><strong><?= $learners ?></strong></div><div class="portal-metric"><span>Assessments in progress</span><strong><?= $pending ?></strong></div></div>
        <?php endif; ?>
      </section>
      <?php $classesBySection = []; foreach ($classes as $class): $sectionKey = (int)$class['grade_id'].':'.(int)$class['stream_id'].':'.(string)$class['academic_year']; if (!isset($classesBySection[$sectionKey])) { $classesBySection[$sectionKey] = ['grade_name'=>$class['grade_name'],'stream_name'=>$class['stream_name'],'subjects'=>[]]; } if (!in_array($class['subject_name'], $classesBySection[$sectionKey]['subjects'], true)) { $classesBySection[$sectionKey]['subjects'][] = $class['subject_name']; } endforeach; ?>
      <section class="portal-card portal-card--wide" id="my-classes"><div class="portal-card-head"><h2>My classes</h2></div>
        <?php if (empty($classesBySection)): ?><div class="portal-empty">No classes are assigned to your teacher profile yet.</div><?php else: ?><div class="portal-list"><?php foreach ($classesBySection as $section): ?>
          <div class="portal-row portal-class-row"><div class="portal-row-main"><strong><?= htmlspecialchars($section['grade_name'].' / '.$section['stream_name'], ENT_QUOTES, 'UTF-8') ?></strong><div class="portal-class-subjects portal-class-subjects--desktop"><?php foreach ($section['subjects'] as $subject): ?><span><?= htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') ?></span><?php endforeach; ?></div></div><details class="portal-class-subject-details"><summary><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg> View subjects</summary><div class="portal-class-subjects"><?php foreach ($section['subjects'] as $subject): ?><span><?= htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') ?></span><?php endforeach; ?></div></details></div>
        <?php endforeach; ?></div><?php endif; ?>
      </section>
      <section class="portal-card portal-card--side"><div class="portal-card-head"><h2>Upcoming assessments</h2><a class="portal-link" href="/assessments">All assessments</a></div>
        <?php if (!$upcomingAssessments): ?><div class="portal-empty">No upcoming assessments are scheduled for your assigned classes.</div><?php else: ?><div class="portal-list"><?php foreach ($upcomingAssessments as $assessment): ?>
          <div class="portal-row"><div class="portal-row-main"><strong><?= htmlspecialchars($assessment['title']) ?></strong><small><?= htmlspecialchars($assessment['subject_name'].' / '.$assessment['grade_name'].' '.$assessment['stream_name']) ?></small></div><span class="portal-badge"><?= htmlspecialchars(date('d M', strtotime($assessment['assessment_date']))) ?></span></div>
        <?php endforeach; ?></div><?php endif; ?>
      </section>
      <section class="portal-card portal-card--side"><div class="portal-card-head"><h2>Attendance today</h2><a class="portal-link" href="/attendance">Take attendance</a></div>
        <div class="portal-mini-stats"><div class="portal-mini-stat"><span>Marked</span><strong><?= (int)($attendanceToday['marked'] ?? 0) ?></strong></div><div class="portal-mini-stat"><span>Present</span><strong><?= (int)($attendanceToday['present'] ?? 0) ?></strong></div><div class="portal-mini-stat"><span>Absent</span><strong><?= (int)($attendanceToday['absent'] ?? 0) ?></strong></div><div class="portal-mini-stat"><span>Late</span><strong><?= (int)($attendanceToday['late'] ?? 0) ?></strong></div></div>
      </section>
      <section class="portal-card portal-card--wide"><div class="portal-card-head"><h2>Teaching tools</h2></div><div class="portal-shortcuts">
        <a class="portal-shortcut" href="/attendance">Class attendance</a><a class="portal-shortcut" href="/discipline">Student discipline</a><a class="portal-shortcut" href="/library/books">Library books</a>
        <?php if (!empty($user['is_class_teacher'])): ?><a class="portal-shortcut" href="/students">My students</a><a class="portal-shortcut" href="/finance/accounts">Class fee balances</a><?php endif; ?>
      </div></section>
    </div>

  <?php elseif ($portalRole === 'parent'): $children = $data['children'] ?? []; $marks = $data['marks'] ?? []; $attendanceHistory = $data['attendance_history'] ?? []; $attendanceSummary = $data['attendance_summary'] ?? []; $parentInvoices = $data['fee_invoices'] ?? []; $parentPayments = $data['fee_payments'] ?? []; $parentCourses = $data['elearning_courses'] ?? []; $parentExamResults = $data['online_exam_results'] ?? []; $parentNotices = $data['parent_announcements'] ?? []; $familyBalance = array_sum(array_map(static fn($child): float => (float)$child['fee_balance'], $children)); ?>
    <div class="portal-grid">
      <section class="portal-card portal-card--full"><div class="portal-card-head"><div><h2>Family overview</h2><p style="margin:.25rem 0 0;color:var(--muted);font-size:.76rem">School information for students linked to your account</p></div><span class="portal-badge"><?= count($children) ?> linked <?= count($children) === 1 ? 'child' : 'children' ?></span></div>
        <div class="portal-metrics"><div class="portal-metric"><span>Linked children</span><strong><?= count($children) ?></strong></div><div class="portal-metric"><span>Outstanding fees</span><strong style="font-size:1.05rem">KES <?= number_format($familyBalance, 2) ?></strong></div><div class="portal-metric"><span>Attendance · last 30 days</span><strong><?= number_format((float)($attendanceSummary['present_rate'] ?? 0), 1) ?>%</strong><span><?= (int)($attendanceSummary['present'] ?? 0) ?> present · <?= (int)($attendanceSummary['absent'] ?? 0) ?> absent · <?= (int)($attendanceSummary['late'] ?? 0) ?> late</span></div></div>
        <nav class="portal-shortcuts portal-parent-shortcuts" aria-label="Parent portal sections"><a class="portal-shortcut" href="#parent-attendance">Attendance</a><a class="portal-shortcut" href="#parent-results">Academic results</a><a class="portal-shortcut" href="#parent-fees">Fee statements</a><a class="portal-shortcut" href="#parent-learning">eLearning</a><a class="portal-shortcut" href="/messages/inbox">Message school</a><a class="portal-shortcut" href="/notifications">School notices<?= !empty($data['unread_notification_count']) ? ' · '.(int)$data['unread_notification_count'].' new' : '' ?></a></nav>
      </section>

      <section class="portal-card portal-card--full"><div class="portal-card-head"><h2>My children</h2></div>
        <?php if (!$children): ?><div class="portal-empty">No student records are linked to <?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?> yet. Ask the school to check that this email matches a parent or guardian email on the student record.</div>
        <?php else: ?><div class="portal-list"><?php foreach ($children as $child): $childName = trim($child['first_name'].' '.($child['middle_name'] ?? '').' '.$child['last_name']); ?>
          <article class="portal-row"><div class="portal-child"><?php $studentAvatarStudent = $child; $studentAvatarStyle = 'width:38px;height:38px;flex:0 0 38px;border-radius:12px;object-fit:cover;'; require BASE_PATH . '/views/shared/student-avatar.php'; ?><div class="portal-row-main"><strong><?= htmlspecialchars($childName, ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars($child['admission_number'].' · '.$child['grade_name'].' / '.$child['stream_name'], ENT_QUOTES, 'UTF-8') ?></small></div></div><span class="portal-badge<?= (int)$child['recent_absences'] > 0 ? ' portal-badge--warn' : '' ?>"><?= (int)$child['recent_absences'] ?> absent · 30d</span></article>
        <?php endforeach; ?></div><?php endif; ?>
      </section>

      <section class="portal-card portal-card--full" id="parent-results"><div class="portal-card-head"><h2>Academic results</h2></div>
        <?php if (!$marks): ?><div class="portal-empty">Published term results for your linked children will appear here.</div><?php else: ?><div class="portal-table-wrap"><table class="portal-table"><thead><tr><th>Student</th><th>Subject</th><th>Grade</th><th>Academic year / term</th></tr></thead><tbody><?php foreach ($marks as $mark): ?><tr><td><?= htmlspecialchars($mark['first_name'].' '.$mark['last_name'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($mark['subject_name'], ENT_QUOTES, 'UTF-8') ?></td><td><strong><?= htmlspecialchars($mark['grade_code'] ?: $mark['grade_name'] ?: '—', ENT_QUOTES, 'UTF-8') ?></strong></td><td><?= htmlspecialchars($mark['academic_year'].' / Term '.$mark['term'], ENT_QUOTES, 'UTF-8') ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
      </section>

      <section class="portal-card portal-card--wide" id="parent-attendance"><div class="portal-card-head"><h2>Attendance history</h2><span class="portal-badge"><?= count($attendanceHistory) ?> recent records</span></div>
        <?php if (!$attendanceHistory): ?><div class="portal-empty">Attendance records for your linked children will appear here.</div><?php else: ?><div class="portal-list"><?php foreach ($attendanceHistory as $record): ?><div class="portal-row"><div class="portal-row-main"><strong><?= htmlspecialchars($record['first_name'].' '.$record['last_name'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars(date('D, j M Y', strtotime($record['attendance_date'])), ENT_QUOTES, 'UTF-8') ?><?= !empty($record['remarks']) ? ' · '.htmlspecialchars($record['remarks'], ENT_QUOTES, 'UTF-8') : '' ?></small></div><span class="portal-badge<?= in_array($record['status'], ['Absent','Late'], true) ? ' portal-badge--warn' : '' ?>"><?= htmlspecialchars($record['status'], ENT_QUOTES, 'UTF-8') ?></span></div><?php endforeach; ?></div><?php endif; ?>
      </section>

      <section class="portal-card portal-card--side" id="parent-fees"><div class="portal-card-head"><h2>Fee statements</h2><a class="portal-link" href="/finance/invoices">All statements</a></div>
        <?php if (!$parentInvoices): ?><div class="portal-empty">No fee invoices are available for your linked children.</div><?php else: ?><div class="portal-list"><?php foreach ($parentInvoices as $invoice): ?><div class="portal-row"><div class="portal-row-main"><strong><?= htmlspecialchars($invoice['first_name'].' '.$invoice['last_name'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars($invoice['invoice_number'].' · Term '.$invoice['term'].' · '.$invoice['status'], ENT_QUOTES, 'UTF-8') ?></small><small>Paid KES <?= number_format((float)$invoice['paid_amount'], 2) ?> of KES <?= number_format((float)$invoice['total_amount'], 2) ?> · Balance KES <?= number_format((float)$invoice['balance'], 2) ?><?= $invoice['due_date'] ? ' · Due '.htmlspecialchars(date('j M Y', strtotime($invoice['due_date'])), ENT_QUOTES, 'UTF-8') : '' ?></small></div><div style="display:grid;gap:4px;text-align:right"><a class="portal-link" href="/finance/invoices/<?= (int)$invoice['id'] ?>">View</a><a class="portal-link" href="/finance/invoices/<?= (int)$invoice['id'] ?>/pdf">PDF</a></div></div><?php endforeach; ?></div><?php endif; ?>
      </section>

      <section class="portal-card portal-card--side"><div class="portal-card-head"><h2>Payment receipts</h2></div>
        <?php if (!$parentPayments): ?><div class="portal-empty">Approved payment receipts will appear here.</div><?php else: ?><div class="portal-list"><?php foreach ($parentPayments as $payment): ?><div class="portal-row"><div class="portal-row-main"><strong><?= htmlspecialchars($payment['first_name'].' '.$payment['last_name'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars($payment['receipt_number'].' · '.date('j M Y', strtotime($payment['payment_date'])).' · '.$payment['payment_method'], ENT_QUOTES, 'UTF-8') ?></small></div><a class="portal-link" href="/finance/payments/<?= (int)$payment['id'] ?>/receipt.pdf?invoice_id=<?= (int)$payment['invoice_id'] ?>">KES <?= number_format((float)$payment['amount'], 2) ?> · Receipt</a></div><?php endforeach; ?></div><?php endif; ?>
      </section>

      <section class="portal-card portal-card--wide" id="parent-learning"><div class="portal-card-head"><h2>eLearning</h2><a class="portal-link" href="/elearning">Learning space</a></div>
        <?php if (!$parentCourses): ?><div class="portal-empty">Published courses for your linked children will appear here.</div><?php else: ?><div class="portal-course-grid"><?php foreach ($parentCourses as $course): ?><article class="portal-course-card"><strong><?= htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars($course['child_names'].' · '.$course['grade_name'].' '.$course['stream_name'].' · '.$course['subject_name'].' · '.$course['teacher_name'], ENT_QUOTES, 'UTF-8') ?></small><div class="portal-course-meta"><span><?= (int)$course['lesson_count'] ?> lessons</span><span><?= (int)$course['material_count'] ?> resources</span></div><div class="portal-actions"><a class="portal-link" href="/elearning/courses/<?= (int)$course['id'] ?>">Open course ?</a></div></article><?php endforeach; ?></div><?php endif; ?>
      </section>

      <section class="portal-card portal-card--side"><div class="portal-card-head"><h2>eLearning exam results</h2></div>
        <?php if (!$parentExamResults): ?><div class="portal-empty">Submitted eLearning exam results will appear here.</div><?php else: ?><div class="portal-list"><?php foreach ($parentExamResults as $examResult): ?><div class="portal-row"><div class="portal-row-main"><strong><?= htmlspecialchars($examResult['first_name'].' '.$examResult['last_name'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars($examResult['title'].' · '.$examResult['subject_name'].' · '.$examResult['grade_name'].' '.$examResult['stream_name'], ENT_QUOTES, 'UTF-8') ?></small></div><?php if ($examResult['attempt_status'] === 'Submitted'): ?><a class="portal-badge" href="/elearning/exams/<?= (int)$examResult['exam_id'] ?>"><?= number_format((float)$examResult['percentage'], 1) ?>%</a><?php else: ?><a class="portal-badge" href="/elearning/exams/<?= (int)$examResult['exam_id'] ?>">In progress</a><?php endif; ?></div><?php endforeach; ?></div><?php endif; ?>
      </section>

      <section class="portal-card portal-card--full"><div class="portal-card-head"><h2>School notices</h2><a class="portal-link" href="/notifications">All notices</a></div>
        <?php if (!$parentNotices): ?><div class="portal-empty">There are no current parent notices.</div><?php else: ?><div class="portal-list"><?php foreach ($parentNotices as $notice): ?><article class="portal-row portal-row--stack"><div class="portal-row-main"><strong><?= htmlspecialchars($notice['title'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars(date('j M Y, H:i', strtotime($notice['published_at'])), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars(ucfirst($notice['priority']), ENT_QUOTES, 'UTF-8') ?><?= empty($notice['is_read']) ? ' · New' : '' ?></small><span class="portal-announcement-body"><?= htmlspecialchars($notice['body'], ENT_QUOTES, 'UTF-8') ?></span></div></article><?php endforeach; ?></div><?php endif; ?>
        <div class="portal-actions"><a class="portal-action" href="/messages/inbox">Message the school</a></div>
      </section>
    </div>

    <?php else: $student = $data['student'] ?? null; ?>
    <?php if (!$student): ?>
      <section class="portal-card s-card"><h2 style="color:var(--s-green)">Set up your student portal</h2><p style="color:#718078;line-height:1.6;margin:0;">This account is not linked to a student record yet. Ask the school administrator to connect your account.</p></section>
    <?php else:
      $attendance     = $data['attendance']      ?? [];
      $marks          = $data['marks']           ?? [];
      $courses        = $data['courses']         ?? [];
      $announcements  = $data['announcements']   ?? [];
      $recentAttendance = $data['recent_attendance'] ?? [];
      $onlineExams    = $data['online_exams']    ?? [];
      $assessmentMarks = $data['assessment_marks'] ?? [];
    ?>
    <div class="portal-grid">

      <!-- ── HERO ── -->
      <header class="s-hero" id="student-profile">
        <div class="s-hero-left">
          <div class="s-hero-eyebrow">Student portal</div>
          <h1>Welcome back, <?= $name ?>!</h1>
          <p class="s-hero-sub"><?= htmlspecialchars($day, ENT_QUOTES, 'UTF-8') ?></p>
          <div class="s-hero-chips">
            <span class="s-hero-chip">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1"/></svg>
              <?= htmlspecialchars($student['grade_name'].' '.$student['stream_name'], ENT_QUOTES, 'UTF-8') ?>
            </span>
            <span class="s-hero-chip">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0"/></svg>
              <?= htmlspecialchars($student['admission_number'], ENT_QUOTES, 'UTF-8') ?>
            </span>
            <span class="s-hero-chip">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
              <?= htmlspecialchars($student['status'], ENT_QUOTES, 'UTF-8') ?>
            </span>
          </div>
        </div>
        <div class="s-hero-right">
          <?php $studentAvatarStudent = $student; $studentAvatarStyle = 'width:96px;height:96px;border-radius:50%;object-fit:cover;border:3px solid rgba(255,255,255,.85);box-shadow:0 4px 16px rgba(0,0,0,.2);'; require BASE_PATH . '/views/shared/student-avatar.php'; ?>
          <span class="s-hero-date"><?= htmlspecialchars(date('D, j M', strtotime('today')), ENT_QUOTES, 'UTF-8') ?></span>
        </div>
      </header>

      <!-- ── LEFT COLUMN ── -->
      <div class="s-col-left">

        <!-- Stat cards -->
        <div class="s-stats">
          <div class="s-stat">
            <div class="s-stat-icon" style="background:#e6f4ee;color:#087a48;">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
            </div>
            <div class="s-stat-label">Attendance</div>
            <div class="s-stat-value"><?= number_format((float)($attendance['present_rate'] ?? 0), 1) ?>%</div>
            <div class="s-stat-sub"><?= (int)($attendance['present'] ?? 0) ?> present · <?= (int)($attendance['absent'] ?? 0) ?> absent</div>
          </div>
          <div class="s-stat">
            <div class="s-stat-icon" style="background:#fef3c7;color:#d97706;">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="s-stat-label">Fee balance</div>
            <div class="s-stat-value" style="font-size:1.05rem;">KES <?= number_format((float)($data['fee_balance'] ?? 0), 0) ?></div>
            <div class="s-stat-sub">Outstanding</div>
          </div>
          <div class="s-stat">
            <div class="s-stat-icon" style="background:#ede9fe;color:#7c3aed;">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5.5A2.5 2.5 0 016.5 3H20v17H6.5A2.5 2.5 0 014 17.5v-12zM4 17.5A2.5 2.5 0 016.5 15H20M8 7h8m-8 4h5"/></svg>
            </div>
            <div class="s-stat-label">Courses</div>
            <div class="s-stat-value"><?= count($courses) ?></div>
            <div class="s-stat-sub">Enrolled</div>
          </div>
          <div class="s-stat">
            <div class="s-stat-icon" style="background:#fff0f3;color:#c24b62;">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
            </div>
            <div class="s-stat-label">Exams</div>
            <div class="s-stat-value"><?= count($onlineExams) ?></div>
            <div class="s-stat-sub">Available</div>
          </div>
        </div>

        <!-- Quick shortcuts -->
        <div class="s-card">
          <div class="s-card-head"><h2>Quick links</h2></div>
          <div class="s-shortcuts">
            <a class="s-shortcut" href="#student-learning">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5.5A2.5 2.5 0 016.5 3H20v17H6.5A2.5 2.5 0 014 17.5v-12zM4 17.5A2.5 2.5 0 016.5 15H20M8 7h8m-8 4h5"/></svg>
              My courses
            </a>
            <a class="s-shortcut" href="#student-exams">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
              Exams
            </a>
            <a class="s-shortcut" href="#student-results">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
              Results
            </a>
            <a class="s-shortcut" href="#student-attendance">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 2v4m8-4v4M3 10h18M5 4h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2zm3 11l2 2 4-4"/></svg>
              Attendance
            </a>
            <a class="s-shortcut" href="#student-notices">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
              Notices<?= !empty($data['unread_notification_count']) ? ' <span class="s-badge s-badge--info">'.((int)$data['unread_notification_count']).'</span>' : '' ?>
            </a>
            <a class="s-shortcut" href="/account/security">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 11h14v10H5zM8 11V7a4 4 0 118 0v4m-4 4v2"/></svg>
              Account
            </a>
          </div>
        </div>

        <!-- Recent attendance -->
        <div class="s-card" id="student-attendance">
          <div class="s-card-head">
            <h2>Recent attendance</h2>
            <span class="s-badge"><?= number_format((float)($attendance['present_rate'] ?? 0), 1) ?>% · 30d</span>
          </div>
          <?php if (empty($recentAttendance)): ?>
            <div class="s-empty"><div class="s-empty-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 2v4m8-4v4M3 10h18M5 4h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2z"/></svg></div>Attendance records will appear here when teachers mark attendance.</div>
          <?php else: ?>
            <div class="s-att-rows">
              <?php foreach (array_slice($recentAttendance, 0, 8) as $record): $st = (string)$record['status']; ?>
              <div class="s-att-row">
                <div>
                  <div class="s-att-date"><?= htmlspecialchars(date('D, j M Y', strtotime($record['attendance_date'])), ENT_QUOTES, 'UTF-8') ?></div>
                  <?php if (!empty($record['remarks'])): ?><div class="s-att-remark"><?= htmlspecialchars($record['remarks'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                </div>
                <span class="s-badge<?= in_array($st, ['Absent','Late'], true) ? ' s-badge--warn' : '' ?>"><?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?></span>
              </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

      </div><!-- /s-col-left -->

      <!-- ── RIGHT COLUMN ── -->
      <div class="s-col-right">

        <!-- My courses -->
        <div class="s-card" id="student-learning">
          <div class="s-card-head">
            <h2>My courses</h2>
            <a class="s-card-link" href="/elearning">Open learning space →</a>
          </div>
          <?php if (!$courses): ?>
            <div class="s-empty"><div class="s-empty-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5.5A2.5 2.5 0 016.5 3H20v17H6.5A2.5 2.5 0 014 17.5v-12zM4 17.5A2.5 2.5 0 016.5 15H20M8 7h8m-8 4h5"/></svg></div>Published courses for your enrolled classes will appear here.</div>
          <?php else: ?>
            <div class="s-courses">
              <?php foreach ($courses as $course): ?>
              <div class="s-course">
                <div class="s-course-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5.5A2.5 2.5 0 016.5 3H20v17H6.5A2.5 2.5 0 014 17.5v-12zM4 17.5A2.5 2.5 0 016.5 15H20M8 7h8m-8 4h5"/></svg></div>
                <div class="s-course-body">
                  <div class="s-course-title"><?= htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8') ?></div>
                  <div class="s-course-meta"><?= htmlspecialchars($course['subject_name'].' · '.$course['teacher_name'], ENT_QUOTES, 'UTF-8') ?></div>
                  <div class="s-course-chips">
                    <span class="s-course-chip"><?= (int)$course['lesson_count'] ?> lessons</span>
                    <span class="s-course-chip"><?= (int)$course['material_count'] ?> resources</span>
                  </div>
                </div>
                <a class="s-exam-action s-exam-action--soft" href="/elearning/courses/<?= (int)$course['id'] ?>">Open →</a>
              </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <!-- Exams -->
        <div class="s-card" id="student-exams">
          <div class="s-card-head"><h2>Online exams</h2></div>
          <?php if (!$onlineExams): ?>
            <div class="s-empty"><div class="s-empty-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg></div>No open exams right now. Published exams for your class will appear here.</div>
          <?php else: ?>
            <div class="s-exams">
              <?php foreach ($onlineExams as $exam): ?>
              <div class="s-exam-row">
                <div class="s-exam-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg></div>
                <div class="s-exam-body">
                  <div class="s-exam-title"><?= htmlspecialchars($exam['title'], ENT_QUOTES, 'UTF-8') ?></div>
                  <div class="s-exam-meta"><?= htmlspecialchars($exam['subject_name'].' · '.(int)$exam['question_count'].' questions', ENT_QUOTES, 'UTF-8') ?><?php if ($exam['attempt_status'] === 'Submitted'): ?> · <?= number_format((float)$exam['percentage'], 1) ?>%<?php elseif ($exam['attempt_status'] === 'InProgress'): ?> · In progress<?php endif; ?></div>
                </div>
                <?php if ($exam['attempt_status'] === 'InProgress'): ?>
                  <a class="s-exam-action" href="/elearning/exams/<?= (int)$exam['id'] ?>">Continue</a>
                <?php elseif ($exam['attempt_status'] === 'Submitted'): ?>
                  <a class="s-exam-action s-exam-action--soft" href="/elearning/exams/<?= (int)$exam['id'] ?>">View result</a>
                <?php elseif ($exam['is_open']): ?>
                  <a class="s-exam-action" href="/elearning/exams/<?= (int)$exam['id'] ?>">Attempt</a>
                <?php elseif ($exam['opens_at']): ?>
                  <span class="s-exam-action--muted">Opens <?= htmlspecialchars(date('j M, H:i', strtotime($exam['opens_at'])), ENT_QUOTES, 'UTF-8') ?></span>
                <?php else: ?>
                  <span class="s-exam-action--muted">Not open</span>
                <?php endif; ?>
              </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <!-- Results -->
        <div class="s-card" id="student-results">
          <div class="s-card-head">
            <h2>My results</h2>
            <div style="display:flex;align-items:center;gap:8px;">
              <span class="s-badge"><?= count($assessmentMarks) + count($marks) ?> result(s)</span>
              <?php if (!empty($assessmentMarks) || !empty($marks)): ?>
              <a class="s-card-link" href="/report-cards" target="_blank" rel="noopener">Report card →</a>
              <?php endif; ?>
            </div>
          </div>
          <?php if (empty($assessmentMarks) && empty($marks)): ?>
            <div class="s-empty"><div class="s-empty-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg></div>Published results will appear here after the school releases them.</div>
          <?php else: ?>
            <div class="s-results">
              <?php foreach ($assessmentMarks as $mark):
                $maximum = (float)($mark['max_score'] ?? 0);
                $pct = $mark['score'] !== null && $maximum > 0 ? (float)$mark['score'] / $maximum * 100 : ($mark['percentage'] !== null ? (float)$mark['percentage'] : null);
                $scoreLabel = $pct !== null ? number_format($pct, 1).'%' : ($mark['special_code'] ?: ($mark['grade_code'] ?: 'Marked'));
              ?>
              <div class="s-result-row">
                <div class="s-result-dot" style="<?= $pct !== null && $pct >= 50 ? 'background:#087a48' : 'background:#ef4444' ?>"></div>
                <div class="s-result-body">
                  <div class="s-result-subject"><?= htmlspecialchars($mark['subject_name'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($mark['title'], ENT_QUOTES, 'UTF-8') ?></div>
                  <div class="s-result-meta"><?= htmlspecialchars($mark['academic_year'].' · Term '.$mark['term'], ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <span class="s-badge"><?= htmlspecialchars($scoreLabel, ENT_QUOTES, 'UTF-8') ?></span>
              </div>
              <?php endforeach; ?>
              <?php foreach ($marks as $mark): ?>
              <div class="s-result-row">
                <div class="s-result-dot"></div>
                <div class="s-result-body">
                  <div class="s-result-subject"><?= htmlspecialchars($mark['subject_name'], ENT_QUOTES, 'UTF-8') ?> · Term summary</div>
                  <div class="s-result-meta"><?= htmlspecialchars($mark['academic_year'].' · Term '.$mark['term'], ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <span class="s-badge"><?= htmlspecialchars($mark['grade_code'] ?: $mark['grade_name'] ?: '—', ENT_QUOTES, 'UTF-8') ?></span>
              </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <!-- School notices -->
        <div class="s-card" id="student-notices">
          <div class="s-card-head">
            <h2>School notices</h2>
            <a class="s-card-link" href="/notifications">All notices →</a>
          </div>
          <?php if (!$announcements): ?>
            <div class="s-empty"><div class="s-empty-icon"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg></div>No current school notices.</div>
          <?php else: ?>
            <div class="s-notices">
              <?php foreach ($announcements as $ann): ?>
              <div class="s-notice">
                <div class="s-notice-title"><?= htmlspecialchars($ann['title'], ENT_QUOTES, 'UTF-8') ?><?= empty($ann['is_read']) ? ' <span class="s-badge s-badge--info" style="margin-left:6px;font-size:.65rem;">New</span>' : '' ?></div>
                <div class="s-notice-meta"><?= htmlspecialchars(date('j M Y, H:i', strtotime($ann['published_at'])), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars(ucfirst($ann['priority']), ENT_QUOTES, 'UTF-8') ?></div>
                <p class="s-notice-body"><?= htmlspecialchars($ann['body'], ENT_QUOTES, 'UTF-8') ?></p>
              </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

      </div><!-- /s-col-right -->

    </div><!-- /portal-grid -->
    <?php endif; ?>
  <?php endif; ?>

</main>
</div>
<?php
$content = ob_get_clean();
require BASE_PATH . '/views/layout/app.php';

