<?php
$pageTitle = $pageTitle ?? 'Library';
$pageDescription = $pageDescription ?? '';
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/library', PHP_URL_PATH);
$activeTab = static fn(string $path): string => $currentPath === $path ? ' is-active' : '';
?>
<style>
    .library-page{--lib-green:#087a48;--lib-ink:#17382a;--lib-muted:#708078;--lib-line:#e2ebe5;max-width:1480px;margin:auto;color:var(--lib-ink)}
    .library-page *{box-sizing:border-box}
    .library-header{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;margin-bottom:1rem;flex-wrap:wrap}
    .library-kicker{font-size:.7rem;letter-spacing:.12em;text-transform:uppercase;font-weight:800;color:var(--lib-green);margin:0 0 .4rem}
    .library-header h1{font-size:1.65rem;line-height:1.2;margin:0;color:var(--lib-ink);letter-spacing:-.03em}
    .library-description{margin:.4rem 0 0;color:var(--lib-muted);font-size:.88rem}
    .library-tabs{display:flex;gap:.2rem;overflow-x:auto;background:#fff;border:1px solid var(--lib-line);border-radius:11px;padding:.35rem;margin:0 0 1.1rem}
    .library-tabs a{flex:0 0 auto;padding:.58rem .75rem;border-radius:8px;color:#51665a;text-decoration:none;font-size:.76rem;font-weight:700;white-space:nowrap}
    .library-tabs a:hover,.library-tabs a.is-active{background:#e8f5ed;color:#087a48}
    .library-alert{padding:.75rem .9rem;border-radius:9px;margin:0 0 .9rem;font-size:.83rem}
    .library-alert.success{background:#e9f6ed;color:#187545}.library-alert.error{background:#fff0ed;color:#a33d2d}
    .library-card{background:#fff;border:1px solid var(--lib-line);border-radius:12px;overflow:hidden;margin-bottom:1rem}
    .library-card-head{display:flex;justify-content:space-between;align-items:center;gap:.7rem;padding:.9rem 1rem;border-bottom:1px solid var(--lib-line);flex-wrap:wrap}
    .library-card-head h2{font-size:.95rem;margin:0;color:#234536}
    .library-card-head p{font-size:.76rem;color:var(--lib-muted);margin:.25rem 0 0}
    .library-card-body{padding:1rem}
    .library-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.8rem;margin-bottom:1rem}
    .library-stat{padding:1rem;background:#fff;border:1px solid var(--lib-line);border-radius:12px}
    .library-stat-label{margin:0 0 .35rem;color:var(--lib-muted);font-size:.75rem;font-weight:650}
    .library-stat-value{margin:0;color:#17382a;font-size:1.45rem;font-weight:800}
    .library-stat.overdue .library-stat-value{color:#c24132}
    .library-form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:.75rem;align-items:end}
    .library-field{display:block;color:#506259;font-size:.75rem;font-weight:700}
    .library-input,.library-select,.library-textarea{display:block;width:100%;margin-top:.35rem;padding:.62rem .68rem;border:1px solid #d5e1d9;border-radius:8px;background:#fff;color:#243b30;font:inherit;font-size:.82rem}
    .library-textarea{min-height:76px;resize:vertical}
    .library-button{display:inline-flex;align-items:center;justify-content:center;gap:.4rem;padding:.62rem .85rem;border:1px solid #d4e2d9;border-radius:8px;background:#fff;color:#345747;text-decoration:none;font-size:.78rem;font-weight:750;cursor:pointer}
    .library-button.primary{background:#087a48;border-color:#087a48;color:#fff}
    .library-button.danger{color:#a33d2d;border-color:#f0d7d2;background:#fff8f6}
    .library-button.small{padding:.42rem .6rem;font-size:.7rem}
    .library-table-wrap{overflow-x:auto}
    .library-table{width:100%;border-collapse:collapse;min-width:720px}
    .library-table th{padding:.68rem .8rem;background:#f7faf8;text-align:left;color:#6b7d73;font-size:.66rem;letter-spacing:.05em;text-transform:uppercase;white-space:nowrap}
    .library-table td{padding:.72rem .8rem;border-top:1px solid #edf2ee;color:#43564b;font-size:.78rem;vertical-align:middle}
    .library-table tr:hover td{background:#fbfdfb}
    .library-primary{font-weight:750;color:#254536!important}
    .library-muted{display:block;margin-top:.18rem;color:#809087;font-size:.7rem}
    .library-pill{display:inline-block;padding:.22rem .5rem;border-radius:99px;background:#e8f5ed;color:#187545;font-size:.67rem;font-weight:750;white-space:nowrap}
    .library-pill.warn{background:#fff2df;color:#9a5d00}.library-pill.danger{background:#ffebe8;color:#ad3e30}.library-pill.neutral{background:#eef1ef;color:#65736b}
    .library-actions{display:flex;align-items:center;gap:.4rem;flex-wrap:wrap}
    .library-empty{padding:1.6rem!important;text-align:center;color:#839087!important}
    .library-inline-form{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:.55rem;align-items:end;padding:.7rem;background:#f8fbf9;border-radius:8px;margin-top:.55rem}
    .library-inline-form .library-input,.library-inline-form .library-select{padding:.45rem .55rem;font-size:.74rem}
    .library-inline-form label{font-size:.68rem}
    .library-link-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.7rem;margin:0 0 1.2rem}
    .library-link-card{padding:.85rem;background:#fff;border:1px solid var(--lib-line);border-radius:10px;text-decoration:none;color:#254536;font-size:.8rem;font-weight:750}
    .library-link-card:hover{border-color:#a9cfb8;background:#fbfefc}
    .library-link-card span{display:block;margin-top:.28rem;color:var(--lib-muted);font-size:.7rem;font-weight:500;line-height:1.4}
    @media(max-width:900px){.library-grid,.library-link-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:560px){.library-header h1{font-size:1.4rem}.library-grid,.library-link-grid{grid-template-columns:1fr 1fr}.library-card-body{padding:.8rem}}
</style>
<div class="page-wrap">
<main class="page-content">
<div class="library-page">
    <header class="library-header">
        <div>
            <p class="library-kicker">Library Management</p>
            <h1><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="library-description"><?= htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </header>
    <nav class="library-tabs" aria-label="Library sections">
        <a class="<?= $activeTab('/library') ?>" href="/library">Dashboard</a>
        <a class="<?= $activeTab('/library/books') ?>" href="/library/books">Catalogue</a>
        <a class="<?= $activeTab('/library/categories') ?>" href="/library/categories">Categories</a>
        <a class="<?= $activeTab('/library/loans') ?>" href="/library/loans">Borrow &amp; Return</a>
        <a class="<?= $activeTab('/library/members') ?>" href="/library/members">Members</a>
        <a class="<?= $activeTab('/library/overdue') ?>" href="/library/overdue">Overdue</a>
        <a class="<?= $activeTab('/library/inventory') ?>" href="/library/inventory">Inventory</a>
        <a class="<?= $activeTab('/library/reports') ?>" href="/library/reports">Reports</a>
    </nav>
    <?php if (!empty($notice)): ?><p class="library-alert success" role="status"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <?php if (!empty($error)): ?><p class="library-alert error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
