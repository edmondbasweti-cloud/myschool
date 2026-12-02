<?php
$platformPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
$platformBasePath = rtrim((string)parse_url(app_path('/'), PHP_URL_PATH), '/');
if ($platformBasePath !== '' && str_starts_with($platformPath, $platformBasePath . '/')) {
    $platformPath = substr($platformPath, strlen($platformBasePath));
}
$platformPage = 'dashboard';
$platformLabel = 'Dashboard';

if ($platformPath === '/super-admin/dashboard') {
    $platformPage = 'dashboard';
    $platformLabel = 'Dashboard';
} elseif (str_starts_with($platformPath, '/super-admin/tenants/create')) {
    $platformPage = 'schools';
    $platformLabel = 'Add school';
} elseif (str_starts_with($platformPath, '/super-admin/tenants')) {
    $platformPage = 'schools';
    $platformLabel = 'Schools';
} elseif (str_starts_with($platformPath, '/super-admin/billing')) {
    $platformPage = 'billing';
    $platformLabel = 'Billing';
} elseif (str_starts_with($platformPath, '/super-admin/registrations')) {
    $platformPage = 'registrations';
    $platformLabel = 'School registrations';
} elseif (str_starts_with($platformPath, '/super-admin/plans')) {
    $platformPage = 'plans';
    $platformLabel = 'Plans';
} elseif (str_starts_with($platformPath, '/super-admin/analytics')) {
    $platformPage = 'analytics';
    $platformLabel = 'Analytics';
} elseif (str_starts_with($platformPath, '/super-admin/backups')) {
    $platformPage = 'backups';
    $platformLabel = 'Backups';
} elseif (str_starts_with($platformPath, '/super-admin/domains')) {
    $platformPage = 'domains';
    $platformLabel = 'Domains & SSL';
} elseif (str_starts_with($platformPath, '/super-admin/settings')) {
    $platformPage = 'settings';
    $platformLabel = 'Platform settings';
} elseif (str_starts_with($platformPath, '/super-admin/security')) {
    $platformPage = 'security';
    $platformLabel = 'Security monitor';
} elseif (str_ends_with($platformPath, '/super-admin/profile')) {
    $platformPage = 'profile';
    $platformLabel = 'My profile';
}
$platformAdminEmail = $_SESSION['super_admin_email'] ?? 'Platform administrator';
$platformEscape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>
<div class="platform-backdrop" id="sidebar-backdrop"></div>
<aside class="sidebar" id="platform-sidebar" aria-label="Platform navigation">
    <div class="sidebar-brand-row">
        <a class="brand" href="/super-admin/dashboard">
            <span class="brand-mark" aria-hidden="true">E</span>
            <span class="brand-name">EBAS SOFTWARES<span class="brand-subtitle">PLATFORM ADMIN</span></span>
        </a>
        <button class="sidebar-close" id="sidebar-close" type="button" aria-label="Close navigation">&times;</button>
    </div>
    <nav class="side-nav" aria-label="Platform pages">
        <a href="/super-admin/dashboard" class="<?= $platformPage === 'dashboard' ? 'active' : '' ?>" <?= $platformPage === 'dashboard' ? 'aria-current="page"' : '' ?>><span class="nav-symbol" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="8" height="8" rx="1"/><rect x="13" y="3" width="8" height="5" rx="1"/><rect x="13" y="10" width="8" height="11" rx="1"/><rect x="3" y="13" width="8" height="8" rx="1"/></svg></span>Dashboard</a>
        <a href="/super-admin/tenants" class="<?= $platformPage === 'schools' ? 'active' : '' ?>" <?= $platformPage === 'schools' ? 'aria-current="page"' : '' ?>><span class="nav-symbol" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-5h6v5M9 9h.01M15 9h.01M9 12h.01M15 12h.01"/></svg></span>Schools</a>
        <a href="/super-admin/registrations" class="<?= $platformPage === 'registrations' ? 'active' : '' ?>" <?= $platformPage === 'registrations' ? 'aria-current="page"' : '' ?>><span class="nav-symbol" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 4h8l3 3v13H5V4h3ZM8 10h8M8 14h8M8 18h5M14 4v4h5"/></svg></span>Registrations</a>
        <a href="/super-admin/billing" class="<?= $platformPage === 'billing' ? 'active' : '' ?>" <?= $platformPage === 'billing' ? 'aria-current="page"' : '' ?>><span class="nav-symbol" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/></svg></span>Billing</a>
        <a href="/super-admin/plans" class="<?= $platformPage === 'plans' ? 'active' : '' ?>" <?= $platformPage === 'plans' ? 'aria-current="page"' : '' ?>><span class="nav-symbol" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 2.7 5.5 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1-4.4-4.3 6.1-.9L12 3Z"/></svg></span>Plans</a>
        <a href="/super-admin/analytics" class="<?= $platformPage === 'analytics' ? 'active' : '' ?>" <?= $platformPage === 'analytics' ? 'aria-current="page"' : '' ?>><span class="nav-symbol" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg></span>Analytics</a>
        <a href="/super-admin/backups" class="<?= $platformPage === 'backups' ? 'active' : '' ?>" <?= $platformPage === 'backups' ? 'aria-current="page"' : '' ?>><span class="nav-symbol" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15V3m0 0L8 7m4-4 4 4M5 13v6h14v-6"/></svg></span>Backups</a>
        <a href="/super-admin/domains" class="<?= $platformPage === 'domains' ? 'active' : '' ?>" <?= $platformPage === 'domains' ? 'aria-current="page"' : '' ?>><span class="nav-symbol" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg></span>Domains &amp; SSL</a>
        <a href="/super-admin/settings" class="<?= $platformPage === 'settings' ? 'active' : '' ?>" <?= $platformPage === 'settings' ? 'aria-current="page"' : '' ?>><span class="nav-symbol" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7Z"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.7 1l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.7-1l-1.7.7-1.4-2.4 1.4-1.1a7 7 0 0 1 0-2l-1.4-1.1 1.4-2.4 1.7.7a8 8 0 0 1 1.7-1l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.7 1l1.7-.7 1.4 2.4-1.4 1.1a7 7 0 0 1-.1 2Z"/></svg></span>Settings</a>
        <a href="/super-admin/security" class="<?= $platformPage === 'security' ? 'active' : '' ?>" <?= $platformPage === 'security' ? 'aria-current="page"' : '' ?>><span class="nav-symbol" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/></svg></span>Security</a>
    </nav>
    <div class="side-bottom">
        <div class="admin-name"><?= $platformEscape($platformAdminEmail) ?></div>
        <div class="admin-role">Super administrator</div>
        <a class="profile-link" href="/super-admin/profile" <?= $platformPage === 'profile' ? 'aria-current="page"' : '' ?>>Edit profile</a>
        <a class="sign-out" href="/super-admin/logout">Sign out</a>
    </div>
</aside>
<div class="workspace">
    <header class="topbar">
        <div class="topbar-left">
            <button class="mobile-menu" id="menu-toggle" type="button" aria-label="Open navigation" aria-controls="platform-sidebar" aria-expanded="false">&#9776;</button>
            <div class="breadcrumb">Platform administration <span aria-hidden="true">/</span> <strong><?= $platformEscape($platformLabel) ?></strong></div>
        </div>
        <div class="top-admin"><span class="avatar" aria-hidden="true">SA</span><span><?= $platformEscape($platformAdminEmail) ?></span></div>
    </header>
    <nav class="platform-bottom-nav" aria-label="Platform footer menu">
        <a href="/super-admin/dashboard" class="<?= $platformPage === 'dashboard' ? 'active home-link' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="1"/><rect x="13" y="3" width="8" height="5" rx="1"/><rect x="13" y="10" width="8" height="11" rx="1"/><rect x="3" y="13" width="8" height="8" rx="1"/></svg>
            <span>Dashboard</span>
        </a>
        <a href="/super-admin/tenants" class="<?= $platformPage === 'schools' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-5h6v5M9 9h.01M15 9h.01"/></svg>
            <span>Schools</span>
        </a>
        <a href="/super-admin/registrations" class="<?= $platformPage === 'registrations' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 4h8l3 3v13H5V4h3ZM8 10h8M8 14h8M8 18h5"/></svg>
            <span>Requests</span>
        </a>
        <a href="/super-admin/billing" class="<?= $platformPage === 'billing' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/></svg>
            <span>Billing</span>
        </a>
        <a href="/super-admin/settings" class="<?= $platformPage === 'settings' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3.5"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.7 1l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.7-1l-1.7.7-1.4-2.4 1.4-1.1a7 7 0 0 1 0-2l-1.4-1.1 1.4-2.4 1.7.7a8 8 0 0 1 1.7-1l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.7 1l1.7-.7 1.4 2.4-1.4 1.1a7 7 0 0 1-.1 2Z"/></svg>
            <span>Settings</span>
        </a>
    </nav>
