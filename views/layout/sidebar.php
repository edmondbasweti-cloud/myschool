<?php
$currentPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$userName = htmlspecialchars($user['first_name'] ?? 'User');
$financeRole = $user['role_name'] ?? '';
$portalRoleKey = strtolower(trim((string)$financeRole));
$canManageFinance = in_array(strtolower(trim((string)$financeRole)), ['accounts', 'bursar', 'superadmin', 'super admin'], true);
$canViewPlatformBilling = in_array(strtolower(trim((string)$financeRole)), ['superadmin', 'super admin', 'admin'], true);
$billingPaymentDue = (bool)($billingPaymentDue ?? false);
$isClassTeacher = (bool)($user['is_class_teacher'] ?? false);

function isActive(string $path, string $current): string {
    return str_starts_with($current, app_path($path)) ? ' nav-active' : '';
}
?>
<style>
:root {
    --primary: #087A48;
    --primary-dark: #065f38;
    --primary-light: #e6f4ee;
    --sidebar-w: 240px;
    --topnav-h: 56px;
}

* { box-sizing: border-box; margin: 0; padding: 0; }

body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #f4f7f5; color: #1a1a1a; }

/* ── Topnav ── */
.topnav {
    position: fixed; top: 0; left: 0; right: 0; height: var(--topnav-h);
    background: #fff; border-bottom: 1px solid #d1e8dc;
    display: flex; align-items: center; justify-content: space-between;
    padding: 0 1rem; z-index: 200; gap: 1rem;
}
.topnav-brand { display: flex; align-items: center; gap: 0.5rem; font-weight: 700; color: var(--primary); font-size: 1rem; text-decoration: none; }
.topnav-logo { display: block; width: 140px; max-height: 48px; object-fit: contain; }
.topnav-brand-icon svg { width: 18px; height: 18px; color: #fff; }
.topnav-right { display: flex; align-items: center; gap: 1rem; }
.global-search{position:relative;flex:1;max-width:560px;margin:0 auto}.global-search-form{display:flex;align-items:center;gap:.55rem;height:38px;padding:0 .75rem;border:1px solid #d7e5dc;border-radius:11px;background:#f8fbf9;color:#668074}.global-search-form:focus-within{border-color:#75b990;box-shadow:0 0 0 3px #087a4815;background:#fff}.global-search-form svg{width:17px;height:17px;flex:none}.global-search-input{width:100%;min-width:0;border:0;outline:0;background:transparent;font:inherit;font-size:.84rem;color:#173226}.global-search-input::placeholder{color:#819187}.global-search-shortcut{padding:.12rem .38rem;border:1px solid #dce7e0;border-radius:5px;color:#8a9990;font-size:.66rem;white-space:nowrap}.global-search-dropdown{position:absolute;top:calc(100% + 8px);left:0;right:0;display:none;max-height:min(70vh,500px);overflow:auto;padding:.4rem;background:#fff;border:1px solid #dce8e0;border-radius:13px;box-shadow:0 16px 40px #16392320;z-index:500}.global-search-dropdown.open{display:block}.global-search-status{padding:.7rem .75rem;color:#78887e;font-size:.79rem}.global-search-result{display:flex;align-items:center;gap:.75rem;padding:.65rem .7rem;border-radius:9px;text-decoration:none;color:#1d3427}.global-search-result:hover,.global-search-result.active{background:#eff7f1}.global-search-result-main{display:flex;flex:1;min-width:0;flex-direction:column;gap:.15rem}.global-search-result-main strong{font-size:.82rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.global-search-result-main small{font-size:.72rem;color:#75857b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.global-search-kind{flex:none;padding:.18rem .45rem;background:#edf6f0;color:#087a48;border-radius:20px;font-size:.64rem;font-weight:750}.global-search-footer{display:block;margin:.35rem 0 0;padding:.6rem .7rem;border-top:1px solid #edf1ee;color:#087a48;font-size:.75rem;font-weight:750;text-decoration:none}
.mobile-search-slot{display:none}
.mobile-search-slot .global-search{max-width:none;margin:0}
.mobile-search-slot .global-search-form{height:42px}
.topnav-user { font-size: 0.8rem; color: #555; }
.topnav-notification{position:relative;display:grid;place-items:center;width:36px;height:36px;border:1px solid #dce8e0;border-radius:10px;background:#fff;color:var(--primary);text-decoration:none}.topnav-notification svg{width:19px;height:19px}.topnav-notification-count{position:absolute;top:-5px;right:-5px;min-width:17px;height:17px;padding:0 4px;display:grid;place-items:center;border:2px solid #fff;border-radius:999px;background:#d83030;color:#fff;font-size:.58rem;font-weight:800;line-height:1}
.topnav-billing{display:inline-flex;min-height:36px;align-items:center;justify-content:center;gap:.38rem;padding:0 .7rem;border:1px solid #b91c1c;border-radius:9px;background:#dc2626;color:#fff;text-decoration:none;font-size:.78rem;font-weight:800;white-space:nowrap;box-shadow:0 2px 7px rgba(185,28,28,.2)}.topnav-billing:hover,.topnav-billing:focus-visible{background:#b91c1c;outline:2px solid #fca5a5;outline-offset:1px}.topnav-billing svg{width:16px;height:16px;flex:none}.topnav-billing-due{padding:.12rem .32rem;border-radius:5px;background:#fff;color:#b91c1c;font-size:.58rem;font-weight:900;letter-spacing:.03em;text-transform:uppercase}
.topnav-billing.is-due{animation:billing-twinkle 1.35s ease-in-out infinite}@keyframes billing-twinkle{0%,100%{box-shadow:0 2px 7px rgba(185,28,28,.2);filter:brightness(1)}50%{box-shadow:0 0 0 4px rgba(220,38,38,.2),0 0 16px rgba(220,38,38,.7);filter:brightness(1.13)}}
@media(prefers-reduced-motion:reduce){.topnav-billing.is-due{animation:none;outline:2px solid #fca5a5;outline-offset:2px}}
.topnav-logout { font-size: 0.8rem; color: var(--primary); font-weight: 600; text-decoration: none; padding: 5px 12px; border: 1px solid var(--primary); border-radius: 5px; }
.topnav-logout:hover { background: var(--primary); color: #fff; }
.topnav-back-button { display: inline-flex; min-height: 34px; align-items: center; justify-content: center; gap: .3rem; padding: 0 .65rem; border: 1px solid #b3261e; border-radius: 7px; background: #d93025; color: #fff !important; text-decoration: none; font-size: .75rem; font-weight: 750; white-space: nowrap; }
.topnav-back-button:hover,.topnav-back-button:focus-visible { background: #b3261e; outline: 2px solid #f3aaa5; outline-offset: 1px; }
.app-back-link { display: inline-flex !important; min-height: 38px; align-items: center; justify-content: center; padding: .48rem .75rem !important; border: 1px solid #b3261e !important; border-radius: 7px !important; background: #d93025 !important; color: #fff !important; text-decoration: none !important; font-weight: 700 !important; }
.app-back-link:hover,.app-back-link:focus-visible { background: #b3261e !important; outline: 2px solid #f3aaa5 !important; outline-offset: 1px; }
.menu-toggle { background: none; border: none; cursor: pointer; color: var(--primary); padding: 4px; display: none; }
.menu-toggle svg { width: 22px; height: 22px; }

/* ── Sidebar ── */
.sidebar {
    position: fixed; top: var(--topnav-h); left: 0; bottom: 0;
    width: var(--sidebar-w); background: var(--primary);
    overflow-y: auto; overflow-x: hidden; z-index: 150;
    transition: transform 0.25s ease;
    scrollbar-width: thin; scrollbar-color: rgba(255,255,255,0.2) transparent;
}
.sidebar::-webkit-scrollbar { width: 4px; }
.sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 2px; }

.nav-section { padding: 0.5rem 0; border-bottom: 1px solid rgba(255,255,255,0.1); }
.nav-section:not(:has(.nav-item)) { display: none; }
.nav-section:last-child { border-bottom: none; }
.nav-label {
    font-size: 0.65rem; font-weight: 700; text-transform: uppercase;
    letter-spacing: 0.08em; color: rgba(255,255,255,0.5);
    padding: 0.6rem 0.9rem 0.3rem;
}
.nav-sub-label { padding: .55rem .9rem .18rem 1.05rem; color: rgba(255,255,255,.48); font-size: .58rem; font-weight: 750; letter-spacing: .1em; text-transform: uppercase; }
.nav-item {
    display: flex; align-items: center; gap: 0.6rem;
    padding: 0.55rem 0.9rem; color: rgba(255,255,255,0.82);
    text-decoration: none; font-size: 0.82rem; font-weight: 500;
    border-left: 3px solid transparent; transition: all 0.15s;
    white-space: nowrap;
}
.nav-item:hover { background: rgba(255,255,255,0.12); color: #fff; border-left-color: rgba(255,255,255,0.5); }
.nav-item.nav-active { background: rgba(255,255,255,0.18); color: #fff; border-left-color: #fff; }
.nav-item svg { width: 16px; height: 16px; flex-shrink: 0; }
.finance-nav .nav-item svg { box-sizing: content-box; padding: 3px; border-radius: 6px; color: #fff; }
.finance-nav .nav-item[href$="/finance"] svg { background: #2563eb; }
.finance-nav .nav-item[href$="/finance/fees"] svg,
.finance-nav .nav-item[href$="/finance/notifications"] svg { background: #d97706; }
.finance-nav .nav-item[href$="/finance/payments"] svg,
.finance-nav .nav-item[href$="/finance/reports"] svg { background: #0284c7; }
.finance-nav .nav-item[href$="/finance/invoices"] svg,
.finance-nav .nav-item[href$="/finance/trial-balance"] svg { background: #7c3aed; }
.finance-nav .nav-item[href$="/finance/accounts"] svg,
.finance-nav .nav-item[href$="/finance/approvals"] svg { background: #059669; }
.finance-nav .nav-item[href$="/finance/credits"] svg,
.finance-nav .nav-item[href$="/finance/voteheads"] svg { background: #0e7490; }
.finance-nav .nav-item[href$="/finance/scholarships"] svg { background: #db2777; }
.finance-nav .nav-item[href$="/finance/expenses"] svg { background: #dc2626; }
.finance-nav .nav-item[href$="/finance/budgets"] svg { background: #ea580c; }
.finance-nav .nav-item[href$="/finance/audit"] svg { background: #475569; }
.library-nav .nav-item svg { box-sizing: content-box; padding: 3px; border-radius: 6px; color: #fff; }
.library-nav .nav-item[href$="/library"] svg { background: #2563eb; }
.library-nav .nav-item[href$="/library/books"] svg,
.library-nav .nav-item[href$="/library/reports"] svg { background: #7c3aed; }
.library-nav .nav-item[href$="/library/categories"] svg,
.library-nav .nav-item[href$="/library/inventory"] svg { background: #d97706; }
.library-nav .nav-item[href$="/library/loans"] svg { background: #059669; }
.library-nav .nav-item[href$="/library/overdue"] svg { background: #dc2626; }
.library-nav .nav-item[href$="/library/members"] svg { background: #0891b2; }
.dean-nav .nav-item svg { box-sizing: content-box; padding: 3px; border-radius: 6px; color: #fff; }
.dean-nav .nav-item[href$="/assessments"] svg { background: #7c3aed; }
.dean-nav .nav-item[href$="/grading"] svg { background: #2563eb; }
.dean-nav .nav-item[href$="/transcripts"] svg { background: #0891b2; }
.dean-nav .nav-item[href$="/classes"] svg { background: #d97706; }
.dean-nav .nav-item[href$="/students"] svg { background: #059669; }
.dean-nav .nav-item[href$="/attendance"] svg { background: #0e7490; }
.dean-nav .nav-item[href$="/reports/academic"] svg { background: #db2777; }

/* ── Content wrapper ── */
.page-wrap {
    margin-left: var(--sidebar-w);
    padding-top: var(--topnav-h);
    min-height: 100vh;
    width: calc(100% - var(--sidebar-w));
}
.page-content {
    padding: 1.5rem;
    width: 100%;
    max-width: 100%;
}

/* ── Overlay ── */
.sidebar-overlay {
    display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.4); z-index: 140;
}

/* ── Tablet (sidebar collapses to icons) ── */
@media (max-width: 1024px) and (min-width: 769px) {
    :root { --sidebar-w: 60px; }
    .nav-label, .nav-sub-label { display: none; }
    .nav-item { justify-content: center; padding: 0.65rem; }
    .nav-item span, .nav-item:not(:has(svg)) { display: none; }
    .nav-item svg { width: 20px; height: 20px; }
    /* hide text nodes inside nav-item */
    .nav-item { font-size: 0; }
    .nav-item svg { font-size: initial; }
}

/* ── Mobile ── */
@media (max-width: 768px) {
    :root { --sidebar-w: 240px; }
    .sidebar { transform: translateX(-100%); }
    .sidebar.open { transform: translateX(0); }
    .sidebar-overlay.open { display: block; }
    .page-wrap { margin-left: 0; width: 100%; }
    .menu-toggle { display: flex; }
    .topnav-user { display: none; }
    .global-search{max-width:none;margin:0 .5rem}.global-search-form{height:35px;padding:0 .55rem}.global-search-shortcut{display:none}.topnav{gap:.4rem;padding:0 .55rem}.topnav-brand{font-size:.78rem;gap:.35rem}.topnav-brand-icon{width:27px;height:27px}.topnav-right{gap:.45rem}.topnav-logout{padding:5px 8px;font-size:.72rem}.topnav-billing{min-height:32px;padding:0 .48rem;font-size:.68rem;gap:.25rem}.topnav-billing svg{width:14px;height:14px}.topnav-billing-due{display:none}
    .topnav-back-button{width:32px;min-width:32px;padding:0}.topnav-back-label{display:none}
    .mobile-search-slot{display:block;margin:0 0 12px}
    body.has-mobile-page-search .topnav > .global-search{display:none}
}
.teacher-bottom-nav{display:none}
.student-bottom-nav{display:none}
.portal-bottom-nav{display:none}
@media(max-width:768px){
    body.has-portal-bottom-nav .page-content{padding-bottom:calc(88px + env(safe-area-inset-bottom))!important}
    .portal-bottom-nav{position:fixed;left:0;right:0;bottom:0;z-index:300;display:grid;grid-template-columns:repeat(auto-fit,minmax(0,1fr));gap:3px;padding:6px 7px calc(6px + env(safe-area-inset-bottom));background:rgba(255,255,255,.98);border-top:1px solid #dce8e0;box-shadow:0 -5px 18px rgba(24,55,39,.11);backdrop-filter:blur(12px)}
    .portal-bottom-nav a{display:flex;min-width:0;min-height:54px;flex-direction:column;align-items:center;justify-content:center;gap:4px;border-radius:11px;color:#617268;text-decoration:none;font-size:.62rem;font-weight:750;line-height:1;white-space:nowrap}
    .portal-bottom-nav a svg{width:19px;height:19px;stroke:currentColor;fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
    .portal-bottom-nav a.nav-active{color:#087a48;background:#eaf6ee}
    .portal-bottom-nav a.home-link{color:#fff;background:#087a48;transform:translateY(-5px);box-shadow:0 4px 10px rgba(8,122,72,.22)}
    body.has-teacher-bottom-nav .page-content{padding-bottom:calc(86px + env(safe-area-inset-bottom))!important}
    .teacher-bottom-nav{position:fixed;left:0;right:0;bottom:0;z-index:300;display:grid;grid-template-columns:repeat(auto-fit,minmax(0,1fr));gap:2px;padding:6px 6px calc(6px + env(safe-area-inset-bottom));background:rgba(255,255,255,.98);border-top:1px solid #dce8e0;box-shadow:0 -5px 18px rgba(24,55,39,.1)}
    .teacher-bottom-nav a{display:flex;min-width:0;min-height:52px;flex-direction:column;align-items:center;justify-content:center;gap:3px;border-radius:10px;color:#617268;text-decoration:none;font-size:.61rem;font-weight:700;line-height:1;white-space:nowrap}
    .teacher-bottom-nav a svg{width:19px;height:19px;stroke:currentColor;fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
    .teacher-bottom-nav a.nav-active{color:#087a48;background:#eaf6ee}
    .teacher-bottom-nav a.home-link{color:#fff;background:#087a48;transform:translateY(-5px);box-shadow:0 4px 10px rgba(8,122,72,.22)}
    body.has-student-bottom-nav .page-content{padding-bottom:calc(88px + env(safe-area-inset-bottom))!important}
    .student-bottom-nav{position:fixed;left:0;right:0;bottom:0;z-index:300;display:grid;grid-template-columns:repeat(auto-fit,minmax(0,1fr));gap:3px;padding:6px 7px calc(6px + env(safe-area-inset-bottom));background:rgba(255,255,255,.98);border-top:1px solid #dce8e0;box-shadow:0 -5px 18px rgba(24,55,39,.11);backdrop-filter:blur(12px)}
    .student-bottom-nav a{display:flex;min-width:0;min-height:54px;flex-direction:column;align-items:center;justify-content:center;gap:4px;border-radius:11px;color:#617268;text-decoration:none;font-size:.62rem;font-weight:750;line-height:1;white-space:nowrap}
    .student-bottom-nav a svg{width:19px;height:19px;stroke:currentColor;fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
    .student-bottom-nav a.nav-active{color:#087a48;background:#eaf6ee}
    .student-bottom-nav a.home-link{color:#fff;background:#087a48;transform:translateY(-5px);box-shadow:0 4px 10px rgba(8,122,72,.22)}
}
</style>

<!-- Topnav -->
<nav class="topnav">
    <div style="display:flex;align-items:center;gap:0.75rem;">
        <button class="menu-toggle" onclick="toggleSidebar()" aria-label="Menu">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <a class="topnav-back-button" href="/dashboard" aria-label="Go back to the previous page" title="Go back"><span aria-hidden="true">←</span><span class="topnav-back-label">Back</span></a>
        <a href="/dashboard" class="topnav-brand">
            <img class="topnav-logo" src="<?= app_path('/assets/images/ebas-softwares-logo.png') ?>" alt="EBAS SOFTWARES">
        </a>
    </div>
    <div class="global-search" id="globalSearch">
        <form class="global-search-form" action="/search" method="get" role="search" autocomplete="off">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke-width="2"/><path d="m16 16 4 4" stroke-width="2" stroke-linecap="round"/></svg>
            <input class="global-search-input" id="globalSearchInput" name="q" type="search" minlength="2" placeholder="Search students, finance, library…" aria-label="Search the school system" aria-controls="globalSearchResults" aria-expanded="false">
            <span class="global-search-shortcut">Ctrl K</span>
        </form>
        <div class="global-search-dropdown" id="globalSearchResults" role="listbox" aria-label="Search suggestions"></div>
    </div>
    <div class="topnav-right">
        <span class="topnav-user"><?= $userName ?></span>
        <?php if ($canViewPlatformBilling): ?>
        <a class="topnav-billing<?= $billingPaymentDue ? ' is-due' : '' ?>" href="/subscription" aria-label="<?= $billingPaymentDue ? 'Billing, payment due' : 'Billing' ?>" title="<?= $billingPaymentDue ? 'Subscription payment due' : 'Billing' ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2" stroke-width="2"/><path d="M2 10h20M6 15h4" stroke-width="2" stroke-linecap="round"/></svg>
            <span>Billing</span>
            <?php if ($billingPaymentDue): ?><span class="topnav-billing-due">Due</span><?php endif; ?>
        </a>
        <?php endif; ?>
        <?php if (in_array(strtolower(trim((string)$financeRole)), ['teacher', 'parent', 'student', 'admin', 'accounts', 'bursar', 'dean', 'dean of studies', 'librarian'], true)): $notificationCount = (int)($_SESSION['portal_notification_counts'][(int)($user['id'] ?? 0)] ?? 0); ?>
        <a class="topnav-notification" href="/notifications" aria-label="Notifications<?= $notificationCount ? ', ' . $notificationCount . ' unread' : '' ?>" title="Notifications">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
            <?php if ($notificationCount > 0): ?><span class="topnav-notification-count"><?= $notificationCount > 99 ? '99+' : $notificationCount ?></span><?php endif; ?>
        </a>
        <?php endif; ?>
        <a href="/logout" class="topnav-logout">Logout</a>
    </div>
</nav>

<!-- Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">

    <div class="nav-section">
        <div class="nav-label">Main</div>
        <a href="/dashboard" class="nav-item<?= isActive('/dashboard', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            Dashboard
        </a>
    </div>

    <?php if (in_array($financeRole, ['Teacher', 'Parent', 'Student'], true)): ?>
        <?php if ($portalRoleKey === 'teacher'): ?>
        <div class="nav-section"><div class="nav-label">Teaching</div>
            <a href="/dashboard#my-classes" class="nav-item">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m7-10a4 4 0 100-8 4 4 0 000 8zm13 10v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
                My classes
            </a>
            <a href="/elearning" class="nav-item<?= isActive('/elearning', $currentPath) ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5.5A2.5 2.5 0 016.5 3H20v17H6.5A2.5 2.5 0 014 17.5v-12zM4 17.5A2.5 2.5 0 016.5 15H20M8 7h8m-8 4h5"/></svg>
                eLearning
            </a>
            <a href="/assessments" class="nav-item<?= isActive('/assessments', $currentPath) ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-7 9l2 2 4-4"/></svg>
                Assessments &amp; marks
            </a>
            <a href="/attendance" class="nav-item<?= isActive('/attendance', $currentPath) ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 2v4m8-4v4M3 10h18M5 4h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2zm3 11l2 2 4-4"/></svg>
                Class attendance
            </a>
            <a href="/discipline" class="nav-item<?= isActive('/discipline', $currentPath) ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11zM12 8v4m0 4h.01"/></svg>
                Student discipline
            </a>
            <a href="/library/books" class="nav-item<?= isActive('/library/books', $currentPath) ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 19.5A2.5 2.5 0 016.5 17H20M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2zM8 6h8m-8 4h8"/></svg>
                Record library books
            </a>
            <?php if ($isClassTeacher): ?>
            <a href="/students" class="nav-item<?= isActive('/students', $currentPath) ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m7-10a4 4 0 100-8 4 4 0 000 8zm13 10v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
                My students
            </a>
            <a href="/finance/accounts" class="nav-item<?= isActive('/finance/accounts', $currentPath) ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5zm0 4h18m-5 5h2"/></svg>
                Class fee balances
            </a>
            <?php endif; ?>
            <a href="/account/security" class="nav-item<?= isActive('/account/security', $currentPath) ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 11h14v10H5zM8 11V7a4 4 0 118 0v4m-4 4v2"/></svg>
                My profile
            </a>
            <a href="/notifications" class="nav-item<?= isActive('/notifications', $currentPath) ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 8a6 6 0 00-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                Notifications
            </a>
        </div>
        <?php elseif ($financeRole === 'Parent'): ?>
        <div class="nav-section"><div class="nav-label">Family</div>
            <a href="/dashboard#parent-results" class="nav-item">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 19V5m0 14h16M8 16v-4m4 4V8m4 8v-6"/></svg>
                Academic results
            </a>
            <a href="/dashboard#parent-attendance" class="nav-item">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 3v3m8-3v3M4 8h16M5 5h14a2 2 0 012 2v12a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2zm3 8 2 2 4-4"/></svg>
                Attendance history
            </a>
            <a href="/finance/invoices" class="nav-item<?= isActive('/finance/invoices', $currentPath) ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Fee statements
            </a>
            <a href="/elearning" class="nav-item<?= isActive('/elearning', $currentPath) ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5.5A2.5 2.5 0 016.5 3H20v17H6.5A2.5 2.5 0 014 17.5v-12zM4 17.5A2.5 2.5 0 016.5 15H20M8 7h8m-8 4h5"/></svg>
                Learning
            </a>
            <a href="/messages/inbox" class="nav-item<?= isActive('/messages', $currentPath) ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                Message the school
            </a>
            <a href="/notifications" class="nav-item<?= isActive('/notifications', $currentPath) ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 8a6 6 0 00-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                Notifications
            </a>
            <a href="/account/security" class="nav-item<?= isActive('/account/security', $currentPath) ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 11h14v10H5zM8 11V7a4 4 0 118 0v4m-4 4v2"/></svg>
                My profile
            </a>
        </div>
        <?php else: ?>
        <div class="nav-section"><div class="nav-label">My student portal</div>
            <a href="/dashboard#student-profile" class="nav-item">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2 7-7 7 7M5 10v10h14V10M9 20v-6h6v6"/></svg>
                My overview
            </a>
            <a href="/dashboard#student-learning" class="nav-item">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5.5A2.5 2.5 0 016.5 3H20v17H6.5A2.5 2.5 0 014 17.5v-12zM4 17.5A2.5 2.5 0 016.5 15H20M8 7h8m-8 4h5"/></svg>
                My courses
            </a>
            <a href="/elearning" class="nav-item<?= isActive('/elearning', $currentPath) ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                Open learning space
            </a>
            <a href="/dashboard#student-exams" class="nav-item">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                Online exams
            </a>
            <a href="/dashboard#student-attendance" class="nav-item">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 2v4m8-4v4M3 10h18M5 4h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2zm3 11l2 2 4-4"/></svg>
                My attendance
            </a>
            <a href="/dashboard#student-results" class="nav-item">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                My results
            </a>
            <a href="/dashboard#student-notices" class="nav-item">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                School notices
            </a>
            <a href="/notifications" class="nav-item<?= isActive('/notifications', $currentPath) ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 8a6 6 0 00-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                Notifications
            </a>
            <a href="/account/security" class="nav-item<?= isActive('/account/security', $currentPath) ?>">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 11h14v10H5zM8 11V7a4 4 0 118 0v4m-4 4v2"/></svg>
                My profile
            </a>
        </div>
        <?php endif; ?>
    <?php elseif (in_array(strtolower(trim((string)$financeRole)), ['accounts','bursar','dean','dean of studies','librarian'], true)): ?>
    <?php $roleKey = strtolower(trim((string)$financeRole)); ?>
    <?php if (in_array($roleKey, ['accounts','bursar'], true)): ?>
    <div class="nav-section finance-nav">
        <div class="nav-label">Finance</div>
        <a href="/finance" class="nav-item<?= $currentPath === '/finance' ? ' nav-active' : '' ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2 4 4 8-8 4 4M5 19h14"/></svg>
            Finance overview
        </a>
        <div class="nav-sub-label">Fees &amp; collections</div>
        <a href="/finance/fees" class="nav-item<?= isActive('/finance/fees', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Fee setup
        </a>
        <a href="/finance/payments" class="nav-item<?= isActive('/finance/payments', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            All fee payments
        </a>
        <a href="/finance/invoices" class="nav-item<?= isActive('/finance/invoices', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Invoices
        </a>
        <a href="/finance/accounts" class="nav-item<?= isActive('/finance/accounts', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m7-10a4 4 0 100-8 4 4 0 000 8zm13 10v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
            Student Accounts
        </a>
        <a href="/finance/credits" class="nav-item<?= isActive('/finance/credits', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Students with Credits
        </a>
        <a href="/finance/scholarships" class="nav-item<?= isActive('/finance/scholarships', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3l2.2 4.5 5 .7-3.6 3.5.9 5-4.5-2.4-4.5 2.4.9-5-3.6-3.5 5-.7L12 3zM8 16.7 7 22l5-2.7 5 2.7-1-5.3"/></svg>
            Scholarships &amp; bursaries
        </a>
        <div class="nav-sub-label">Spending &amp; budgets</div>
        <a href="/finance/expenses" class="nav-item<?= isActive('/finance/expenses', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 3h12v18l-3-2-3 2-3-2-3 2V3zM9 8h6M9 12h6M9 16h3"/></svg>
            Expenses
        </a>
        <a href="/finance/budgets" class="nav-item<?= isActive('/finance/budgets', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 19V5m0 14h17M8 16v-4m4 4V8m4 8v-6m4 6V5"/></svg>
            Budgets
        </a>
        <a href="/finance/voteheads" class="nav-item<?= isActive('/finance/voteheads', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13 11 22l-9-9V4h9l9 9zM7 8h.01"/></svg>
            Expense categories
        </a>
        <div class="nav-sub-label">Reports &amp; controls</div>
        <a href="/finance/reports" class="nav-item<?= isActive('/finance/reports', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 19V5m0 14h17M8 16v-4m4 4V8m4 8v-6m4 6V5"/></svg>
            Financial Reports
        </a>
        <a href="/finance/trial-balance" class="nav-item<?= isActive('/finance/trial-balance', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5h16M4 12h16M4 19h16M8 5v14m8-14v14"/></svg>
            Trial Balance
        </a>
        <a href="/finance/approvals" class="nav-item<?= isActive('/finance/approvals', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5 2a8 8 0 11-16 0 8 8 0 0116 0z"/></svg>
            Finance Approvals
        </a>
        <a href="/finance/notifications" class="nav-item<?= isActive('/finance/notifications', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m2 0v1a2 2 0 004 0v-1"/></svg>
            Parent Notifications
        </a>
        <a href="/finance/audit" class="nav-item<?= isActive('/finance/audit', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Finance Audit Trail
        </a>
    </div>
    <?php elseif (in_array($roleKey, ['dean','dean of studies'], true)): ?>
    <div class="nav-section dean-nav"><div class="nav-label">Academic leadership</div>
        <a href="/assessments" class="nav-item<?= isActive('/assessments', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-7 9l2 2 4-4"/></svg>
            Assessments &amp; approvals
        </a>
        <a href="/grading" class="nav-item<?= isActive('/grading', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 19V5m0 14h17M8 16v-4m4 4V8m4 8v-6m4 6V5"/></svg>
            Grading &amp; marks
        </a>
        <a href="/transcripts" class="nav-item<?= isActive('/transcripts', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Transcripts
        </a>
        <a href="/classes" class="nav-item<?= isActive('/classes', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1"/></svg>
            Classes &amp; subjects
        </a>
        <a href="/students" class="nav-item<?= isActive('/students', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m7-10a4 4 0 100-8 4 4 0 000 8zm13 10v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
            Students
        </a>
        <a href="/attendance" class="nav-item<?= isActive('/attendance', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 2v4m8-4v4M3 10h18M5 4h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2zm3 11l2 2 4-4"/></svg>
            Attendance
        </a>
        <a href="/reports/academic" class="nav-item<?= isActive('/reports/academic', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 19V5m0 14h17M8 16v-4m4 4V8m4 8v-6m4 6V5"/></svg>
            Academic reports
        </a>
        <a href="/elearning" class="nav-item<?= isActive('/elearning', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5.5A2.5 2.5 0 016.5 3H20v17H6.5A2.5 2.5 0 014 17.5v-12zM4 17.5A2.5 2.5 0 016.5 15H20M8 7h8m-8 4h5"/></svg>
            eLearning
        </a>
    </div>
    <?php else: ?>
    <div class="nav-section library-nav"><div class="nav-label">Library</div>
        <a href="/library" class="nav-item<?= isActive('/library', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2 7-7 7 7M5 10v10h14V10M9 20v-6h6v6"/></svg>
            Library dashboard
        </a>
        <a href="/library/books" class="nav-item<?= isActive('/library/books', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 19.5A2.5 2.5 0 016.5 17H20M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2zM8 6h8m-8 4h8"/></svg>
            Book catalogue
        </a>
        <a href="/library/categories" class="nav-item<?= isActive('/library/categories', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13 11 22l-9-9V4h9l9 9zM7 8h.01"/></svg>
            Categories
        </a>
        <a href="/library/loans" class="nav-item<?= isActive('/library/loans', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v6h6M20 20v-6h-6M5.6 15a7 7 0 0012.8 2M18.4 9A7 7 0 005.6 7"/></svg>
            Issue &amp; return
        </a>
        <a href="/library/overdue" class="nav-item<?= isActive('/library/overdue', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Overdue books
        </a>
        <a href="/library/members" class="nav-item<?= isActive('/library/members', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m7-10a4 4 0 100-8 4 4 0 000 8zm13 10v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
            Members
        </a>
        <a href="/library/inventory" class="nav-item<?= isActive('/library/inventory', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h12a2 2 0 012 2v12a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm0 4h16M8 4v16m8-16v16"/></svg>
            Inventory
        </a>
        <a href="/library/reports" class="nav-item<?= isActive('/library/reports', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 19V5m0 14h17M8 16v-4m4 4V8m4 8v-6m4 6V5"/></svg>
            Library reports
        </a>
    </div>
    <?php endif; ?>
    <div class="nav-section"><div class="nav-label">My account</div>
        <a href="/notifications" class="nav-item<?= isActive('/notifications', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 8a6 6 0 00-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
            Notifications
        </a>
        <a href="/account/security" class="nav-item<?= isActive('/account/security', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 11h14v10H5zM8 11V7a4 4 0 118 0v4m-4 4v2"/></svg>
            My profile
        </a>
    </div>
    <?php else: ?>
    <?php if (strtolower(trim((string)$financeRole)) === 'admin'): ?>
    <div class="nav-section"><div class="nav-label">Deputy Headteacher</div>
        <a href="/students" class="nav-item<?= isActive('/students', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m7-10a4 4 0 100-8 4 4 0 000 8zm13 10v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
            Students
        </a>
        <a href="/students/promotions" class="nav-item<?= isActive('/students/promotions', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 4v12m0 0l-4-4m4 4l4-4"/></svg>
            Promotions &amp; exits
        </a>
        <a href="/teachers" class="nav-item<?= isActive('/teachers', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m7-10a4 4 0 100-8 4 4 0 000 8zm5-5h6m-3-3v6"/></svg>
            Teachers
        </a>
        <a href="/classes" class="nav-item<?= isActive('/classes', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1"/></svg>
            Classes
        </a>
        <a href="/subjects" class="nav-item<?= isActive('/subjects', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            Subjects
        </a>
        <a href="/departments" class="nav-item<?= isActive('/departments', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M5 21V7l8-4v18m6 0V11l-6-4M9 9v.01M9 12v.01M9 15v.01M9 18v.01"/></svg>
            Departments
        </a>
        <a href="/assessments" class="nav-item<?= isActive('/assessments', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Assessments
        </a>
        <a href="/grading" class="nav-item<?= isActive('/grading', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            Grading &amp; marks
        </a>
        <a href="/transcripts" class="nav-item<?= isActive('/transcripts', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2zM9 13h6m-6 4h6"/></svg>
            Transcripts
        </a>
        <a href="/elearning" class="nav-item<?= isActive('/elearning', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5.5A2.5 2.5 0 016.5 3H20v17H6.5A2.5 2.5 0 014 17.5v-12zM4 17.5A2.5 2.5 0 016.5 15H20M8 7h8m-8 4h5"/></svg>
            eLearning
        </a>
    </div>
    <div class="nav-section"><div class="nav-label">School operations</div>
        <a href="/finance/fees" class="nav-item<?= isActive('/finance/fees', $currentPath) ?>">Fee structures</a>
        <a href="/attendance" class="nav-item<?= isActive('/attendance', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 2v4m8-4v4M3 10h18M5 4h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2zm3 10l2 2 4-4"/></svg>
            Attendance
        </a>
        <a href="/discipline" class="nav-item<?= isActive('/discipline', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11zM12 8v4m0 4h.01"/></svg>
            Discipline
        </a>
        <a href="/transport" class="nav-item<?= isActive('/transport', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 13l2-2h14l2 2v6h-3m-12 0H3v-6zm3 0a2 2 0 104 0m4 0a2 2 0 104 0M5 11l2-6h10l2 6M8 15h.01M16 15h.01"/></svg>
            Transport
        </a>
        <a href="/library/books" class="nav-item<?= isActive('/library/books', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 19.5A2.5 2.5 0 016.5 17H20M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2zM8 6h8m-8 4h8"/></svg>
            Library catalogue
        </a>
        <a href="/resources" class="nav-item<?= isActive('/resources', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Resources
        </a>
        <a href="/hr/staff" class="nav-item<?= isActive('/hr/staff', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m7-10a4 4 0 100-8 4 4 0 000 8zm5 3h6m-3-3v6"/></svg>
            Staff directory
        </a>
        <a href="/hr/leave" class="nav-item<?= isActive('/hr/leave', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 2v4m8-4v4M3 10h18M5 4h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2zm4 10h6m-6 3h4"/></svg>
            Leave
        </a>
    </div>
    <div class="nav-section"><div class="nav-label">Fee payments · view only</div>
        <a href="/finance" class="nav-item<?= $currentPath === '/finance' ? ' nav-active' : '' ?>">Fee overview</a>
        <a href="/finance/payments" class="nav-item<?= isActive('/finance/payments', $currentPath) ?>">All fee payments</a>
        <a href="/finance/invoices" class="nav-item<?= isActive('/finance/invoices', $currentPath) ?>">Student invoices</a>
        <a href="/finance/accounts" class="nav-item<?= isActive('/finance/accounts', $currentPath) ?>">Student fee accounts</a>
    </div>
    <div class="nav-section"><div class="nav-label">Communication</div>
        <a href="/messages" class="nav-item<?= isActive('/messages', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            Messages
        </a>
        <a href="/sms" class="nav-item<?= isActive('/sms', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8A8.5 8.5 0 018.7 3.9a8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/></svg>
            SMS
        </a>
        <a href="/notifications" class="nav-item<?= isActive('/notifications', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 8a6 6 0 00-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
            Notifications
        </a>
    </div>
    <div class="nav-section"><div class="nav-label">Reports &amp; account</div>
        <a href="/reports/academic" class="nav-item<?= isActive('/reports/academic', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293L19 9v10a2 2 0 01-2 2z"/></svg>
            Academic reports
        </a>
        <a href="/reports/analytics" class="nav-item<?= isActive('/reports/analytics', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 19V5m0 14h17M8 16v-4m4 4V8m4 8v-6m4 6V5"/></svg>
            Analytics
        </a>
        <a href="/data-exchange" class="nav-item<?= isActive('/data-exchange', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h11m0 0l-3-3m3 3l-3 3M17 17H6m0 0l3 3m-3-3l3-3"/></svg>
            Data exchange
        </a>
        <a href="/account/security" class="nav-item<?= isActive('/account/security', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 11h14v10H5zM8 11V7a4 4 0 118 0v4m-4 4v2"/></svg>
            My profile
        </a>
    </div>
    <?php else: ?>

    <div class="nav-section">
        <div class="nav-label">Academic</div>
        <a href="/students" class="nav-item<?= isActive('/students', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            Students
        </a>
        <a href="/teachers" class="nav-item<?= isActive('/teachers', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            Teachers
        </a>
        <a href="/classes" class="nav-item<?= isActive('/classes', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            Classes
        </a>
        <a href="/subjects" class="nav-item<?= isActive('/subjects', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            Subjects
        </a>
        <a href="/departments" class="nav-item<?= isActive('/departments', $currentPath) ?>">Departments</a>
        <a href="/grading" class="nav-item<?= isActive('/grading', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            Grading & Marks
        </a>
        <a href="/assessments" class="nav-item<?= isActive('/assessments', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Assessments
        </a>
        <?php if (in_array($portalRoleKey, ['superadmin', 'super admin', 'admin', 'dean', 'dean of studies'], true)): ?>
        <a href="/elearning" class="nav-item<?= isActive('/elearning', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5.5A2.5 2.5 0 016.5 3H20v17H6.5A2.5 2.5 0 014 17.5v-12zM4 17.5A2.5 2.5 0 016.5 15H20M8 7h8m-8 4h5"/></svg>
            eLearning
        </a>
        <?php endif; ?>
        <a href="/transcripts" class="nav-item<?= isActive('/transcripts', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
            Transcripts
        </a>
    </div>

    <div class="nav-section">
        <div class="nav-label">School Operations</div>
        <a href="/transport" class="nav-item<?= isActive('/transport', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17h8m-8 0a2 2 0 11-4 0m4 0a2 2 0 10-4 0m12 0a2 2 0 11-4 0m4 0a2 2 0 10-4 0M5 17H3V6h12v11m0-7h4l2 3v4h-2m-4-7v7"/></svg>
            Transport
        </a>
        <div class="nav-label">Library Management</div>
        <a href="/library" class="nav-item<?= isActive('/library', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            Library Dashboard
        </a>
        <a href="/library/books" class="nav-item<?= isActive('/library/books', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 19.5A2.5 2.5 0 016.5 17H20M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/></svg>
            Book Catalogue
        </a>
        <a href="/library/categories" class="nav-item<?= isActive('/library/categories', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5l9 9-9 9-9-9V7a4 4 0 014-4z"/></svg>
            Book Categories
        </a>
        <a href="/library/loans" class="nav-item<?= isActive('/library/loans', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4M16 17H4m0 0l4 4m-4-4l4-4"/></svg>
            Borrow &amp; Return
        </a>
        <a href="/library/members" class="nav-item<?= isActive('/library/members', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            Library Members
        </a>
        <a href="/library/overdue" class="nav-item<?= isActive('/library/overdue', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Overdue Books
        </a>
        <a href="/library/inventory" class="nav-item<?= isActive('/library/inventory', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            Book Inventory
        </a>
        <a href="/library/reports" class="nav-item<?= isActive('/library/reports', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293L19 9v10a2 2 0 01-2 2z"/></svg>
            Library Reports
        </a>
        <a href="/resources" class="nav-item<?= isActive('/resources', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Resources
        </a>
    </div>

    <div class="nav-section">
        <div class="nav-label">Attendance</div>
        <a href="/attendance" class="nav-item<?= isActive('/attendance', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
            Attendance
        </a>
        <a href="/discipline" class="nav-item<?= isActive('/discipline', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            Discipline
        </a>
    </div>

    <?php if ($canManageFinance || $financeRole === 'Parent'): ?>
    <div class="nav-section">
        <div class="nav-label">Finance</div>
        <?php if ($canManageFinance): ?>
        <a href="/finance" class="nav-item<?= $currentPath === '/finance' ? ' nav-active' : '' ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2 4 4 8-8 4 4M5 19h14"/></svg>
            Finance overview
        </a>
        <div class="nav-sub-label">Fees &amp; collections</div>
        <a href="/finance/fees" class="nav-item<?= isActive('/finance/fees', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Fee setup
        </a>
        <?php endif; ?>
        <a href="/finance/invoices" class="nav-item<?= isActive('/finance/invoices', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Invoices
        </a>
        <?php if ($canManageFinance): ?><a href="/finance/accounts" class="nav-item<?= isActive('/finance/accounts', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16M8 6v12"/></svg>
            Student Accounts
        </a><?php endif; ?>
        <?php if ($canManageFinance): ?><a href="/finance/credits" class="nav-item<?= isActive('/finance/credits', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Students with Credits
        </a><?php endif; ?>
        <?php if ($canManageFinance): ?>
        <a href="/finance/scholarships" class="nav-item<?= isActive('/finance/scholarships', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3l2.2 4.5 5 .7-3.6 3.5.9 5-4.5-2.4-4.5 2.4.9-5-3.6-3.5 5-.7L12 3zM8 16.7 7 22l5-2.7 5 2.7-1-5.3"/></svg>
            Scholarships &amp; bursaries
        </a>
        <div class="nav-sub-label">Spending &amp; budgets</div>
        <a href="/finance/expenses" class="nav-item<?= isActive('/finance/expenses', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 3h12v18l-3-2-3 2-3-2-3 2V3zM9 8h6M9 12h6M9 16h3"/></svg>
            Expenses
        </a>
        <a href="/finance/budgets" class="nav-item<?= isActive('/finance/budgets', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 19V5m0 14h17M8 16v-4m4 4V8m4 8v-6m4 6V5"/></svg>
            Budgets
        </a>
        <a href="/finance/voteheads" class="nav-item<?= isActive('/finance/voteheads', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13 11 22l-9-9V4h9l9 9zM7 8h.01"/></svg>
            Expense categories
        </a>
        <div class="nav-sub-label">Reports &amp; controls</div>
        <a href="/finance/reports" class="nav-item<?= isActive('/finance/reports', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 8v8m-4-5v5m-4-2v2m-2 4h16a2 2 0 002-2V6a2 2 0 00-2-2H4a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            Financial Reports
        </a>
        <a href="/finance/trial-balance" class="nav-item<?= isActive('/finance/trial-balance', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5h16M4 12h16M4 19h16M8 5v14m8-14v14"/></svg>
            Trial Balance
        </a>
        <a href="/finance/approvals" class="nav-item<?= isActive('/finance/approvals', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5 2a8 8 0 11-16 0 8 8 0 0116 0z"/></svg>
            Finance Approvals
        </a>
        <a href="/finance/notifications" class="nav-item<?= isActive('/finance/notifications', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m2 0v1a2 2 0 004 0v-1"/></svg>
            Parent Notifications
        </a>
        <?php endif; ?>
        <?php if (in_array($financeRole, ['Superadmin', 'Super Admin'], true)): ?>
        <a href="/finance/audit" class="nav-item<?= isActive('/finance/audit', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Finance Audit Trail
        </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="nav-section">
        <div class="nav-label">Communication</div>
        <a href="/messages" class="nav-item<?= isActive('/messages', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            Messages
        </a>
        <a href="/sms" class="nav-item<?= isActive('/sms', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
            SMS
        </a>
    </div>

    <div class="nav-section">
        <div class="nav-label">Reports</div>
        <?php if (in_array($financeRole, ['Superadmin', 'Super Admin'], true)): ?>
        <a href="/finance/reports" class="nav-item<?= isActive('/finance/reports', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 19V5m0 14h16M8 16v-4m4 4V8m4 8v-6m4 6V5"/></svg>
            Financial Reports
        </a>
        <div class="nav-sub-label">School governance</div>
        <a href="/governance?group=bom" class="nav-item<?= $currentPath === '/governance' && strtolower((string)($_GET['group'] ?? 'bom')) !== 'pta' ? ' nav-active' : '' ?>">BOM Members</a>
        <a href="/governance?group=pta" class="nav-item<?= $currentPath === '/governance' && strtolower((string)($_GET['group'] ?? 'bom')) === 'pta' ? ' nav-active' : '' ?>">PTA Members</a>
        <?php endif; ?>
        <a href="/reports/academic" class="nav-item<?= isActive('/reports/academic', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Academic Reports
        </a>
        <a href="/reports/analytics" class="nav-item<?= isActive('/reports/analytics', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            Analytics
        </a>
        <a href="/data-exchange" class="nav-item<?= isActive('/data-exchange', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1M7 10l5-5m0 0l5 5m-5-5v12"/></svg>
            Data Exchange
        </a>
    </div>

    <div class="nav-section">
        <div class="nav-label">HR & Payroll</div>
        <a href="/hr/staff" class="nav-item<?= isActive('/hr/staff', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            Staff
        </a>
        <a href="/hr/payroll" class="nav-item<?= isActive('/hr/payroll', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            Payroll
        </a>
        <a href="/hr/leave" class="nav-item<?= isActive('/hr/leave', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            Leave
        </a>
    </div>

    <div class="nav-section">
        <div class="nav-label">System</div>
        <a href="/system/users" class="nav-item<?= isActive('/system/users', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Users
        </a>
        <a href="<?= htmlspecialchars(app_path('/system/roles'), ENT_QUOTES, 'UTF-8') ?>" class="nav-item<?= isActive('/system/roles', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3l2.2 2.2 3.1-.2.9 3 2.6 1.7-1.2 2.9 1.2 2.9-2.6 1.7-.9 3-3.1-.2L12 22l-2.2-2.2-3.1.2-.9-3-2.6-1.7 1.2-2.9-1.2-2.9 2.6-1.7.9-3 3.1.2L12 3z"/><circle cx="12" cy="12" r="3" stroke-width="2"/></svg>
            Roles &amp; Permissions
        </a>
        <a href="/system/audit-logs" class="nav-item<?= isActive('/system/audit-logs', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Audit Logs
        </a>
        <?php if ($canViewPlatformBilling): ?>
        <a href="/subscription" class="nav-item<?= isActive('/subscription', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6h18M5 6V4h14v2m-1 0v14H6V6m3 4h6m-6 4h6"/></svg>
            Billing
        </a>
        <?php endif; ?>
        <a href="/system/settings" class="nav-item<?= isActive('/system/settings', $currentPath) ?>">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/></svg>
            Settings
        </a>
    </div>

    <?php endif; ?>
    <?php endif; ?>
</aside>

<?php if ($financeRole === 'Teacher'): ?>
<nav class="teacher-bottom-nav" aria-label="Teacher portal footer menu">
    <a class="portal-nav-link<?= $currentPath === '/dashboard' ? ' nav-active' : '' ?>" href="/dashboard#my-classes"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg><span>Classes</span></a>
    <a class="portal-nav-link<?= isActive('/assessments', $currentPath) ?>" href="/assessments"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg><span>Marks</span></a>
    <a class="portal-nav-link home-link" href="/dashboard" aria-current="page"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg><span>Home</span></a>
    <a class="portal-nav-link<?= isActive('/attendance', $currentPath) ?>" href="/attendance"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18M8 15l2 2 5-5"/></svg><span>Attendance</span></a>
    <a class="portal-nav-link<?= isActive('/library/books', $currentPath) ?>" href="/library/books"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4.5A2.5 2.5 0 0 1 6.5 2H20v18H6.5A2.5 2.5 0 0 0 4 22zM4 4.5v17M8 6h8M8 10h8"/></svg><span>Library</span></a>
</nav>
<script>document.body.classList.add('has-teacher-bottom-nav');</script>
<?php endif; ?>

<?php if ($portalRoleKey === 'student'): ?>
<nav class="student-bottom-nav" aria-label="Student footer menu">
    <a class="portal-nav-link" href="/dashboard#student-learning"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v17H6.5A2.5 2.5 0 0 0 4 22zM4 5.5v14M8 7h8m-8 4h6"/></svg><span>Learn</span></a>
    <a class="portal-nav-link" href="/dashboard#student-results"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h10a2 2 0 0 1 2 2v16H5V5a2 2 0 0 1 2-2zm3 5h6m-6 4h6m-6 4h4"/></svg><span>Results</span></a>
    <a class="portal-nav-link home-link" href="/dashboard"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg><span>Home</span></a>
    <a class="portal-nav-link" href="/dashboard#student-attendance"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18M8 15l2 2 5-5"/></svg><span>Attendance</span></a>
    <a class="portal-nav-link" href="/notifications"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg><span>Notices</span></a>
</nav>
<script>
document.body.classList.add('has-student-bottom-nav');
(()=>{const nav=document.querySelector('.student-bottom-nav');if(!nav)return;const sync=()=>{nav.querySelectorAll('a').forEach(link=>link.classList.toggle('nav-active',link.hash!==''&&link.hash===location.hash));};sync();window.addEventListener('hashchange',sync);})();
</script>
<?php endif; ?>

<?php
$footerRoleKey = $portalRoleKey;
$footerSvg = [
    'home' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg>',
    'book' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v17H6.5A2.5 2.5 0 0 0 4 22zM4 5.5v14M8 7h8m-8 4h6"/></svg>',
    'checklist' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>',
    'users' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m7-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm13 10v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
    'calendar' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18M8 15l2 2 5-5"/></svg>',
    'chart' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V5m0 14h16M8 16v-4m4 4V8m4 8v-6"/></svg>',
    'fees' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h18v14H3zM3 10h18m-13 5h4"/></svg>',
    'messages' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 8 7.89 5.26a2 2 0 0 0 2.22 0L21 8M5 19h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2z"/></svg>',
    'bell' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>',
    'arrows' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 7h12m0 0-4-4m4 4-4 4M16 17H4m0 0 4 4m-4-4 4-4"/></svg>',
    'clock' => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
    'profile' => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>',
];

if ($footerRoleKey === 'parent') {
    $portalFooterMenu = [
        ['/dashboard#parent-results', 'Results', 'chart'],
        ['/elearning', 'Learning', 'book'],
        ['/dashboard', 'Home', 'home'],
        ['/finance/invoices', 'Fees', 'fees'],
        ['/messages/inbox', 'Messages', 'messages'],
        ['/notifications', 'Notices', 'bell'],
    ];
} elseif (in_array($footerRoleKey, ['accounts', 'bursar'], true)) {
    $portalFooterMenu = [
        ['/finance/payments', 'Payments', 'fees'],
        ['/finance/fees', 'Fee setup', 'fees'],
        ['/dashboard', 'Home', 'home'],
        ['/finance/accounts', 'Accounts', 'users'],
        ['/finance/reports', 'Reports', 'chart'],
    ];
} elseif (in_array($footerRoleKey, ['dean', 'dean of studies'], true)) {
    $portalFooterMenu = [
        ['/assessments', 'Assessments', 'checklist'],
        ['/elearning', 'Learning', 'book'],
        ['/students', 'Students', 'users'],
        ['/dashboard', 'Home', 'home'],
        ['/attendance', 'Attendance', 'calendar'],
        ['/reports/academic', 'Reports', 'chart'],
    ];
} elseif ($footerRoleKey === 'librarian') {
    $portalFooterMenu = [
        ['/library/books', 'Books', 'book'],
        ['/library/loans', 'Loans', 'arrows'],
        ['/library', 'Home', 'home'],
        ['/library/overdue', 'Overdue', 'clock'],
        ['/library/members', 'Members', 'users'],
    ];
} elseif (!in_array($footerRoleKey, ['teacher', 'student'], true)) {
    $portalFooterMenu = [
        ['/students', 'Students', 'users'],
        ['/teachers', 'Teachers', 'users'],
        ['/dashboard', 'Home', 'home'],
        ['/assessments', 'Assessments', 'checklist'],
        ['/account/security', 'Profile', 'profile'],
    ];
} else {
    $portalFooterMenu = [];
}
?>
<?php if ($portalFooterMenu): ?>
<nav class="portal-bottom-nav" aria-label="Portal footer menu">
    <?php foreach ($portalFooterMenu as [$href, $label, $icon]): ?>
        <a class="portal-nav-link<?= $href === '/dashboard' ? ' home-link' : '' ?>" href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>">
            <?= $footerSvg[$icon] ?><span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
        </a>
    <?php endforeach; ?>
</nav>
<script>
document.body.classList.add('has-portal-bottom-nav');
(()=>{const nav=document.querySelector('.portal-bottom-nav');if(!nav)return;const sync=()=>{nav.querySelectorAll('a').forEach(link=>{const target=new URL(link.href,location.href);link.classList.toggle('nav-active',target.pathname===location.pathname&&(target.hash?target.hash===location.hash:!location.hash));});};sync();window.addEventListener('hashchange',sync);})();
</script>
<?php endif; ?>

<script>
document.querySelectorAll('.teacher-bottom-nav,.student-bottom-nav,.portal-bottom-nav').forEach(nav=>{
    if(nav.querySelector('a'))return;
    nav.remove();
    document.body.classList.remove('has-teacher-bottom-nav','has-student-bottom-nav','has-portal-bottom-nav');
});

function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (!sidebar || !overlay) return;
    const isOpen = sidebar.classList.toggle('open');
    overlay.classList.toggle('open', isOpen);
}

function closeSidebar() {
    document.getElementById('sidebar')?.classList.remove('open');
    document.getElementById('sidebarOverlay')?.classList.remove('open');
}

const sidebarScrollKey = 'myschool.sidebar.scroll.v1.' + <?= (int)($user['id'] ?? 0) ?>;

(() => {
    const sidebar = document.getElementById('sidebar');
    if (!sidebar) return;

    const savedScroll = sessionStorage.getItem(sidebarScrollKey);
    if (savedScroll !== null) {
        const scrollTop = Number(savedScroll);
        if (Number.isFinite(scrollTop) && scrollTop >= 0) sidebar.scrollTop = scrollTop;
    }

    const saveScroll = () => sessionStorage.setItem(sidebarScrollKey, String(sidebar.scrollTop));
    sidebar.addEventListener('scroll', saveScroll, {passive: true});
    window.addEventListener('pagehide', saveScroll);
})();

document.querySelectorAll('#sidebar a.nav-item').forEach((link) => {
    link.addEventListener('click', () => {
        const sidebar = document.getElementById('sidebar');
        if (sidebar) {
            sessionStorage.setItem(sidebarScrollKey, String(sidebar.scrollTop));
        }
        if (window.matchMedia('(max-width: 768px)').matches) closeSidebar();
    });
});

document.getElementById('sidebarOverlay')?.addEventListener('click', closeSidebar);
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') closeSidebar();
});

document.querySelector('.topnav-back-button')?.addEventListener('click', (event) => {
    const referrer = document.referrer;
    if (referrer && referrer.startsWith(window.location.origin + '/')
        && !referrer.startsWith(window.location.origin + '/login')
        && !referrer.startsWith(window.location.origin + '/logout')
        && referrer !== window.location.href) {
        event.preventDefault();
        window.history.back();
    }
});

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('a, button').forEach((control) => {
        if (control.classList.contains('topnav-back-button')) return;
        const label = (control.textContent || '').replace(/^\s*(?:←|&larr;)\s*/i, '').trim();
        if (/^(?:back\b|go back\b)/i.test(label)) control.classList.add('app-back-link');
    });
});

(() => {
    const input = document.getElementById('globalSearchInput');
    const panel = document.getElementById('globalSearchResults');
    const form = input?.closest('form');
    if (!input || !panel || !form) return;
    let timer = 0, controller = null, activeIndex = -1, requestId = 0;
    const close = () => { panel.classList.remove('open'); input.setAttribute('aria-expanded','false'); activeIndex=-1; };
    const showStatus = (message) => { panel.replaceChildren(); const row=document.createElement('div'); row.className='global-search-status'; row.textContent=message; panel.append(row); panel.classList.add('open'); input.setAttribute('aria-expanded','true'); };
    const render = (results, query) => {
        panel.replaceChildren(); activeIndex=-1;
        if (!results.length) { showStatus('No close matches. Try a shorter word or module name.'); return; }
        results.forEach((result,index) => {
            const link=document.createElement('a'); link.className='global-search-result'; link.href=result.url; link.setAttribute('role','option'); link.dataset.index=String(index);
            const kind=document.createElement('span'); kind.className='global-search-kind'; kind.textContent=result.type;
            const main=document.createElement('span'); main.className='global-search-result-main';
            const title=document.createElement('strong'); title.textContent=result.label;
            const detail=document.createElement('small'); detail.textContent=result.detail || '';
            main.append(title,detail); link.append(kind,main); panel.append(link);
        });
        const more=document.createElement('a'); more.className='global-search-footer'; more.href='/search?q='+encodeURIComponent(query); more.textContent='See all results for “'+query+'”'; panel.append(more);
        panel.classList.add('open'); input.setAttribute('aria-expanded','true');
    };
    input.addEventListener('input', () => {
        window.clearTimeout(timer); controller?.abort(); controller=null; const query=input.value.trim(); requestId++;
        if(query.length<2){close();return;}
        timer=window.setTimeout(async()=>{
            const currentRequest=++requestId; controller=new AbortController(); const requestController=controller; showStatus('Searching school records...');
            try { const response=await fetch('/search/suggestions?q='+encodeURIComponent(query),{headers:{'Accept':'application/json'},signal:requestController.signal}); if(!response.ok)throw new Error('Search request failed'); const data=await response.json(); if(currentRequest===requestId&&input.value.trim()===query)render(data.results||[],query); }
            catch(error){if(error.name!=='AbortError'&&currentRequest===requestId)showStatus('Search is temporarily unavailable. Press Enter to view results.');}
        },160);
    });
    input.addEventListener('keydown',event=>{
        const rows=[...panel.querySelectorAll('.global-search-result,.global-search-footer')];
        if(event.key==='ArrowDown'&&panel.classList.contains('open')){event.preventDefault();activeIndex=Math.min(rows.length-1,activeIndex+1);rows.forEach((row,i)=>row.classList.toggle('active',i===activeIndex));rows[activeIndex]?.scrollIntoView({block:'nearest'});}
        else if(event.key==='ArrowUp'&&panel.classList.contains('open')){event.preventDefault();activeIndex=Math.max(0,activeIndex-1);rows.forEach((row,i)=>row.classList.toggle('active',i===activeIndex));rows[activeIndex]?.scrollIntoView({block:'nearest'});}
        else if(event.key==='Enter'&&activeIndex>=0&&rows[activeIndex]){event.preventDefault();window.location.href=rows[activeIndex].href;}
        else if(event.key==='Escape')close();
    });
    document.addEventListener('click',event=>{if(!document.getElementById('globalSearch')?.contains(event.target))close();});
    document.addEventListener('keydown',event=>{if((event.ctrlKey||event.metaKey)&&event.key.toLowerCase()==='k'){event.preventDefault();input.focus();input.select();}});
    form.addEventListener('submit',event=>{if(input.value.trim().length<2){event.preventDefault();input.focus();}});
})();

(() => {
    const search = document.getElementById('globalSearch');
    const topnav = search ? search.parentElement : null;
    const topnavNextSibling = search ? search.nextElementSibling : null;
    if (!search || !topnav) return;

    const syncSearchPlacement = () => {
        const mobileSlot = document.querySelector('.mobile-search-slot');
        if (!mobileSlot) return;
        if (window.matchMedia('(max-width: 768px)').matches) {
            document.body.classList.add('has-mobile-page-search');
            if (search.parentElement !== mobileSlot) mobileSlot.append(search);
        } else {
            document.body.classList.remove('has-mobile-page-search');
            if (search.parentElement !== topnav) topnav.insertBefore(search, topnavNextSibling);
        }
    };

    document.addEventListener('DOMContentLoaded', () => {
        syncSearchPlacement();
        window.addEventListener('resize', syncSearchPlacement, { passive: true });
    }, { once: true });
})();
</script>
