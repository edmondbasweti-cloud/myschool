<style>
    :root {
        --platform-green: #087a48;
        --platform-green-dark: #075d39;
        --platform-green-soft: #eaf5ee;
        --platform-ink: #20342a;
        --platform-muted: #718078;
        --platform-line: #e4ebe6;
        --platform-page: #f4f8f5;
        --platform-sidebar-width: 228px;
    }
    body {
        background: var(--platform-page) !important;
        color: var(--platform-ink) !important;
        font-family: "Segoe UI", Arial, sans-serif !important;
        margin: 0 !important;
        min-height: 100vh;
    }
    .sidebar {
        box-sizing: border-box;
        background:
            radial-gradient(ellipse at 0 0, rgba(14,165,233,.2), transparent 36%),
            linear-gradient(160deg, #10243b 0%, #123b49 58%, #0a463a 100%);
        color: #fff;
        display: flex;
        flex-direction: column;
        height: 100vh;
        left: 0;
        overflow-y: auto;
        overscroll-behavior: contain;
        padding: 18px 12px 14px;
        position: fixed;
        top: 0;
        width: var(--platform-sidebar-width);
        z-index: 20;
    }
    .sidebar *, .sidebar *::before, .sidebar *::after { box-sizing: border-box; }
    .sidebar-brand-row { align-items: center; display: flex; justify-content: space-between; margin-bottom: 20px; }
    .sidebar .brand {
        align-items: center;
        color: #fff;
        display: flex;
        gap: 9px;
        margin: 0 6px;
        text-decoration: none;
    }
    .brand-mark {
        align-items: center;
        background: #fff;
        border-radius: 10px;
        color: var(--platform-green);
        display: inline-flex;
        flex: 0 0 34px;
        font-size: 17px;
        font-weight: 800;
        height: 34px;
        justify-content: center;
        width: 34px;
    }
    .brand-name { font-size: 13px; font-weight: 750; letter-spacing: .025em; }
    .brand-subtitle {
        color: #cbe8d6;
        display: block;
        font-size: 9px;
        font-weight: 600;
        letter-spacing: .13em;
        margin-top: 2px;
    }
    .sidebar nav.side-nav {
        align-items: stretch;
        background: transparent;
        border: 0;
        display: grid;
        flex: 0 0 auto;
        gap: 3px;
        height: auto;
        padding: 0;
        width: 100%;
    }
    .sidebar nav.side-nav a {
        align-items: center;
        border: 1px solid transparent;
        border-radius: 10px;
        color: #e2f2e8;
        display: flex;
        gap: 9px;
        font-size: 13px;
        min-height: 38px;
        padding: 6px 9px;
        text-decoration: none;
        transition: background .15s ease, border-color .15s ease, color .15s ease, transform .15s ease;
    }
    .sidebar nav.side-nav a:hover { background: rgba(255,255,255,.09); border-color: rgba(255,255,255,.1); color: #fff; transform: translateX(2px); }
    .sidebar nav.side-nav a.active { background: linear-gradient(90deg,rgba(255,255,255,.17),rgba(255,255,255,.08)); border-color: rgba(255,255,255,.16); box-shadow: inset 3px 0 #fbbf24; color: #fff; font-weight: 700; }
    .nav-symbol {
        align-items: center;
        background: rgba(255,255,255,.1);
        border: 1px solid rgba(255,255,255,.08);
        border-radius: 7px;
        display: inline-flex;
        flex: 0 0 23px;
        height: 23px;
        justify-content: center;
        width: 23px;
    }
    .nav-symbol svg { height: 14px; width: 14px; }
    .side-nav a:nth-child(1) .nav-symbol { background: #dbeafe; border-color: #bfdbfe; color: #1d4ed8; }
    .side-nav a:nth-child(2) .nav-symbol { background: #f3e8ff; border-color: #e9d5ff; color: #7e22ce; }
    .side-nav a:nth-child(3) .nav-symbol { background: #dcfce7; border-color: #bbf7d0; color: #15803d; }
    .side-nav a:nth-child(4) .nav-symbol { background: #fef3c7; border-color: #fde68a; color: #b45309; }
    .side-nav a:nth-child(5) .nav-symbol { background: #cffafe; border-color: #a5f3fc; color: #0e7490; }
    .side-nav a:nth-child(6) .nav-symbol { background: #ede9fe; border-color: #ddd6fe; color: #6d28d9; }
    .side-nav a:nth-child(7) .nav-symbol { background: #ffedd5; border-color: #fed7aa; color: #c2410c; }
    .side-nav a:nth-child(8) .nav-symbol { background: #e0e7ff; border-color: #c7d2fe; color: #4338ca; }
    .side-nav a:nth-child(9) .nav-symbol { background: #fee2e2; border-color: #fecaca; color: #b91c1c; }
    .side-nav a.active .nav-symbol { box-shadow: 0 2px 8px rgba(0,0,0,.18); }
    .sidebar-close {
        background: transparent;
        border: 1px solid rgba(255,255,255,.35);
        border-radius: 7px;
        color: #fff;
        cursor: pointer;
        display: none;
        font-size: 19px;
        height: 34px;
        line-height: 1;
        width: 34px;
    }
    .side-bottom { border-top: 1px solid rgba(255,255,255,.2); margin-top: auto; padding: 13px 4px 0; }
    .admin-name { color: #fff; font-size: 12px; font-weight: 650; overflow-wrap: anywhere; }
    .admin-role { color: #cbe8d6; font-size: 11px; margin-top: 2px; }
    .profile-link { color: #fff !important; display: inline-block; font-size: 12px; margin-top: 11px; opacity: .9; text-decoration: none; }
    .profile-link:hover { opacity: 1; text-decoration: underline; }
    .sign-out { color: #fff !important; display: inline-block; font-size: 12px; margin-top: 13px; opacity: .9; text-decoration: none; }
    .sign-out:hover { opacity: 1; text-decoration: underline; }
    .workspace { margin-left: var(--platform-sidebar-width); min-height: 100vh; }
    .topbar {
        align-items: center;
        background: rgba(255,255,255,.94);
        border-bottom: 1px solid var(--platform-line);
        display: flex;
        height: 66px;
        justify-content: space-between;
        padding: 0 34px;
    }
    .topbar-left { align-items: center; display: flex; gap: 10px; }
    .breadcrumb { color: var(--platform-muted); font-size: 12px; }
    .breadcrumb strong { color: var(--platform-ink); font-weight: 650; }
    .top-admin { align-items: center; color: var(--platform-muted); display: flex; font-size: 12px; gap: 9px; }
    .avatar {
        align-items: center;
        background: var(--platform-green-soft);
        border-radius: 50%;
        color: var(--platform-green-dark);
        display: inline-flex;
        font-size: 11px;
        font-weight: 750;
        height: 32px;
        justify-content: center;
        width: 32px;
    }
    .mobile-menu {
        background: #fff;
        border: 1px solid var(--platform-line);
        border-radius: 8px;
        color: var(--platform-green-dark);
        cursor: pointer;
        display: none;
        font-size: 18px;
        height: 36px;
        width: 40px;
    }
    .platform-content-area { margin: 0 auto; max-width: 1550px; padding: 28px 32px 48px; }
    .platform-content-area > main { margin: 0 auto; max-width: 1500px; padding: 0; }
    .container, main { color: var(--platform-ink); }
    .card, .school, .tenant, .info-box {
        background: #fff !important;
        border-color: var(--platform-line) !important;
        color: var(--platform-ink) !important;
    }
    .info-box { background: var(--platform-green-soft) !important; color: #315b40 !important; }
    .info-box strong { color: var(--platform-green-dark) !important; }
    table { background: #fff; color: var(--platform-ink); }
    th, td { border-color: var(--platform-line) !important; }
    th { color: var(--platform-muted) !important; }
    input, select, textarea {
        background: #fff !important;
        border-color: #d3dfd6 !important;
        color: var(--platform-ink) !important;
    }
    input:focus, select:focus, textarea:focus { border-color: #70b58b !important; }
    select option { background: #fff !important; color: var(--platform-ink) !important; }
    label { color: #4a5e51 !important; }
    button, .btn { background: var(--platform-green); color: #fff; }
    button:hover, .btn:hover { background: var(--platform-green-dark); color: #fff; }
    .notice { background: #eaf6ed !important; border-color: #cae8d2 !important; color: #17653a !important; }
    .notice.error { background: #fff0ef !important; border-color: #f4cfcc !important; color: #9c241b !important; }
    .badge-pending { background: #fff6dd !important; color: #8a5b00 !important; }
    .badge-completed { background: #e9f6ed !important; color: #17653a !important; }
    .status { color: #8a5b00 !important; }
    .status.valid { color: #17653a !important; }
    .status.expired, .status.invalid { color: #9c241b !important; }
    .platform-backdrop { background: rgba(19,38,27,.4); display: none; inset: 0; position: fixed; z-index: 15; }
    .platform-bottom-nav { display: none; }
    .notice.notice-success { background: #eaf6ed !important; border-color: #cae8d2 !important; color: #17653a !important; }
    .notice.notice-error { background: #fff0ef !important; border-color: #f4cfcc !important; color: #9c241b !important; }
    @media (max-width: 1050px) {
        .platform-content-area { padding-left: 22px; padding-right: 22px; }
        .topbar { padding-left: 22px; padding-right: 22px; }
    }
    @media (max-width: 760px) {
        .sidebar { box-shadow: 12px 0 28px rgba(16,44,28,.16); transform: translateX(-105%); transition: transform .2s ease; }
        body.sidebar-open .sidebar { transform: translateX(0); }
        body.sidebar-open .platform-backdrop { display: block; }
        .sidebar-close { align-items: center; display: inline-flex; justify-content: center; }
        .workspace { margin-left: 0; }
        .topbar { height: 58px; padding: 0 15px; }
        .mobile-menu { display: inline-block; }
        .top-admin span:last-child { display: none; }
        .platform-content-area { padding: 23px 15px 36px; }
        .platform-bottom-nav {
            align-items: stretch;
            background: rgba(255,255,255,.98);
            border-top: 1px solid var(--platform-line);
            bottom: 0;
            box-shadow: 0 -5px 18px rgba(24,55,39,.11);
            display: grid;
            gap: 3px;
            grid-template-columns: repeat(5,minmax(0,1fr));
            left: 0;
            padding: 6px 7px calc(6px + env(safe-area-inset-bottom));
            position: fixed;
            right: 0;
            z-index: 10;
        }
        .platform-bottom-nav a {
            align-items: center;
            border-radius: 10px;
            color: #617268;
            display: flex;
            flex-direction: column;
            font-size: .62rem;
            font-weight: 750;
            gap: 4px;
            justify-content: center;
            min-height: 52px;
            min-width: 0;
            text-decoration: none;
            white-space: nowrap;
        }
        .platform-bottom-nav a svg { height: 19px; width: 19px; }
        .platform-bottom-nav a.active { background: var(--platform-green-soft); color: var(--platform-green); }
        .platform-bottom-nav a.home-link { background: var(--platform-green); color: #fff; transform: translateY(-5px); }
        .platform-content-area { padding-bottom: calc(92px + env(safe-area-inset-bottom)); }
    }
</style>
