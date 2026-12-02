<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$firstName = $escape($user['first_name'] ?? 'there');
$profileAvatarFallback = app_path('/assets/images/portal-profile-avatar.svg');
$profileAvatar = !empty($user['photo_path'])
    ? app_path((string)$user['photo_path'])
    : $profileAvatarFallback;
$isFinancePortal = ($portalTitle ?? '') === 'Bursar & Accounts';
$isLibraryPortal = ($portalTitle ?? '') === 'Library';
$isDeanPortal = ($portalTitle ?? '') === 'Dean of Studies';
?>
<style>
.role-portal{--green:#087a48;--ink:#183c2c;--muted:#708078;--line:#e3ebe6;max-width:1500px;margin:auto;padding:22px clamp(14px,3vw,34px) 42px;color:var(--ink)}
.role-portal-head{display:flex;justify-content:space-between;align-items:center;gap:14px;padding:20px 22px;margin-bottom:15px;border-radius:15px;background:linear-gradient(125deg,#075b39,#0c8c55 72%,#21a66a);color:#fff;box-shadow:0 7px 22px #087a4824}
.role-portal-avatar{width:68px;height:68px;flex:0 0 68px;border:2px solid #ffffffd9;border-radius:50%;object-fit:cover;box-shadow:0 3px 10px #0003}
.role-portal-head h1{margin:4px 0;font-size:clamp(1.35rem,3vw,1.85rem);color:#fff}.role-portal-head p{margin:0;color:#ffffffd9;font-size:.82rem}.role-portal-eyebrow{font-size:.67rem;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:#ffffffbf}.role-portal-date{padding:8px 11px;border:1px solid #ffffff42;border-radius:999px;background:#ffffff1d;font-size:.72rem;white-space:nowrap}
.role-portal-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:14px}.role-portal-stat{min-width:0;padding:14px;border:1px solid #e3ebe6;border-radius:11px;background:#fff;box-shadow:0 2px 8px #18372709}.role-portal-stat span,.role-portal-stat small{display:block;color:var(--muted);font-size:.71rem}.role-portal-stat strong{display:block;margin:5px 0;color:var(--green);font-size:clamp(1rem,2vw,1.35rem);overflow-wrap:anywhere}.role-portal-actions{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:8px;margin-bottom:14px}.role-portal-action{display:flex;align-items:center;justify-content:center;min-height:42px;padding:8px;border:1px solid #dce9e1;border-radius:9px;background:#f6faf7;color:#20613e;text-decoration:none;text-align:center;font-size:.74rem;font-weight:750}.role-portal-action:hover{background:#e9f5ed}.role-portal-sections{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.role-portal-section{min-width:0;padding:16px;border:1px solid var(--line);border-radius:12px;background:#fff;box-shadow:0 2px 8px #18372708}.role-portal-section:only-child{grid-column:1/-1}.role-portal-section h2{margin:0;color:var(--ink);font-size:.96rem}.role-portal-section-head{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:12px}.role-portal-section-head small{color:var(--muted);font-size:.7rem;text-align:right}.role-portal-list{display:grid;gap:7px}.role-portal-row{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px;border:1px solid #edf1ee;border-radius:9px;text-decoration:none;color:inherit}.role-portal-row:hover{border-color:#c8dfd0;background:#f9fcfa}.role-portal-row-main{min-width:0}.role-portal-row strong{display:block;font-size:.79rem;overflow-wrap:anywhere}.role-portal-row span{display:block;margin-top:3px;color:var(--muted);font-size:.7rem;overflow-wrap:anywhere}.role-portal-badge{flex:0 0 auto;padding:5px 8px;border-radius:999px;background:#eaf5ee;color:#24613d;font-size:.66rem;font-weight:750;white-space:nowrap}.role-portal-empty{padding:20px;border:1px dashed #d9e5dd;border-radius:9px;color:var(--muted);text-align:center;font-size:.79rem}
.role-portal--finance .role-portal-stat:nth-child(1){border-top:3px solid #2563eb;background:linear-gradient(180deg,#eff6ff,#fff 62%)}.role-portal--finance .role-portal-stat:nth-child(1) strong{color:#2563eb}
.role-portal--finance .role-portal-stat:nth-child(2){border-top:3px solid #059669;background:linear-gradient(180deg,#ecfdf5,#fff 62%)}.role-portal--finance .role-portal-stat:nth-child(2) strong{color:#059669}
.role-portal--finance .role-portal-stat:nth-child(3){border-top:3px solid #d97706;background:linear-gradient(180deg,#fffbeb,#fff 62%)}.role-portal--finance .role-portal-stat:nth-child(3) strong{color:#d97706}
.role-portal--finance .role-portal-stat:nth-child(4){border-top:3px solid #0891b2;background:linear-gradient(180deg,#ecfeff,#fff 62%)}.role-portal--finance .role-portal-stat:nth-child(4) strong{color:#0891b2}
.role-portal--finance .role-portal-action:nth-child(1){border-color:#fecaca;background:#fef2f2;color:#b91c1c}
.role-portal--finance .role-portal-action:nth-child(2){border-color:#bfdbfe;background:#eff6ff;color:#1d4ed8}
.role-portal--finance .role-portal-action:nth-child(3){border-color:#ddd6fe;background:#f5f3ff;color:#6d28d9}
.role-portal--finance .role-portal-action:nth-child(4){border-color:#fde68a;background:#fffbeb;color:#b45309}
.role-portal--finance .role-portal-action:nth-child(5){border-color:#fed7aa;background:#fff7ed;color:#c2410c}
.role-portal--finance .role-portal-action:nth-child(6){border-color:#a7f3d0;background:#ecfdf5;color:#047857}
.role-portal--finance .role-portal-action:hover{filter:brightness(.97)}
.role-portal--finance .role-portal-section-head{padding:9px 10px;border-radius:8px;background:linear-gradient(90deg,#eff6ff,#ecfdf5)}
.role-portal--finance .role-portal-section-head h2{color:#1d4ed8}
.role-portal--library .role-portal-stats{grid-template-columns:repeat(5,minmax(0,1fr))}
.role-portal--library .role-portal-stat:nth-child(1){border-top:3px solid #7c3aed;background:linear-gradient(180deg,#f5f3ff,#fff 62%)}.role-portal--library .role-portal-stat:nth-child(1) strong{color:#7c3aed}
.role-portal--library .role-portal-stat:nth-child(2){border-top:3px solid #059669;background:linear-gradient(180deg,#ecfdf5,#fff 62%)}.role-portal--library .role-portal-stat:nth-child(2) strong{color:#059669}
.role-portal--library .role-portal-stat:nth-child(3){border-top:3px solid #2563eb;background:linear-gradient(180deg,#eff6ff,#fff 62%)}.role-portal--library .role-portal-stat:nth-child(3) strong{color:#2563eb}
.role-portal--library .role-portal-stat:nth-child(4){border-top:3px solid #dc2626;background:linear-gradient(180deg,#fef2f2,#fff 62%)}.role-portal--library .role-portal-stat:nth-child(4) strong{color:#dc2626}
.role-portal--library .role-portal-stat:nth-child(5){border-top:3px solid #d97706;background:linear-gradient(180deg,#fffbeb,#fff 62%)}.role-portal--library .role-portal-stat:nth-child(5) strong{color:#d97706}
.role-portal--library .role-portal-actions{grid-template-columns:repeat(4,minmax(0,1fr))}
.role-portal--library .role-portal-action:nth-child(1){border-color:#bfdbfe;background:#eff6ff;color:#1d4ed8}
.role-portal--library .role-portal-action:nth-child(2){border-color:#ddd6fe;background:#f5f3ff;color:#6d28d9}
.role-portal--library .role-portal-action:nth-child(3){border-color:#99f6e4;background:#f0fdfa;color:#0f766e}
.role-portal--library .role-portal-action:nth-child(4){border-color:#a7f3d0;background:#ecfdf5;color:#047857}
.role-portal--library .role-portal-action:nth-child(5){border-color:#ddd6fe;background:#f5f3ff;color:#6d28d9}
.role-portal--library .role-portal-action:nth-child(6){border-color:#fde68a;background:#fffbeb;color:#b45309}
.role-portal--library .role-portal-action:nth-child(7){border-color:#fecaca;background:#fef2f2;color:#b91c1c}
.role-portal--library .role-portal-action:nth-child(8){border-color:#bae6fd;background:#f0f9ff;color:#0369a1}
.role-portal--library .role-portal-action:hover{filter:brightness(.97)}
.role-portal--library .role-portal-section-head{padding:9px 10px;border-radius:8px;background:linear-gradient(90deg,#f5f3ff,#eff6ff)}
.role-portal--library .role-portal-section-head h2{color:#6d28d9}
.role-portal--dean .role-portal-stat:nth-child(1){border-top:3px solid #2563eb;background:linear-gradient(180deg,#eff6ff,#fff 62%)}.role-portal--dean .role-portal-stat:nth-child(1) strong{color:#2563eb}
.role-portal--dean .role-portal-stat:nth-child(2){border-top:3px solid #7c3aed;background:linear-gradient(180deg,#f5f3ff,#fff 62%)}.role-portal--dean .role-portal-stat:nth-child(2) strong{color:#7c3aed}
.role-portal--dean .role-portal-stat:nth-child(3){border-top:3px solid #d97706;background:linear-gradient(180deg,#fffbeb,#fff 62%)}.role-portal--dean .role-portal-stat:nth-child(3) strong{color:#d97706}
.role-portal--dean .role-portal-stat:nth-child(4){border-top:3px solid #0891b2;background:linear-gradient(180deg,#ecfeff,#fff 62%)}.role-portal--dean .role-portal-stat:nth-child(4) strong{color:#0891b2}
.role-portal--dean .role-portal-actions{grid-template-columns:repeat(4,minmax(0,1fr))}
.role-portal--dean .role-portal-action:nth-child(1){border-color:#ddd6fe;background:#f5f3ff;color:#6d28d9}
.role-portal--dean .role-portal-action:nth-child(2){border-color:#bfdbfe;background:#eff6ff;color:#1d4ed8}
.role-portal--dean .role-portal-action:nth-child(3){border-color:#99f6e4;background:#f0fdfa;color:#0f766e}
.role-portal--dean .role-portal-action:nth-child(4){border-color:#fde68a;background:#fffbeb;color:#b45309}
.role-portal--dean .role-portal-action:nth-child(5){border-color:#a7f3d0;background:#ecfdf5;color:#047857}
.role-portal--dean .role-portal-action:nth-child(6){border-color:#fecaca;background:#fef2f2;color:#b91c1c}
.role-portal--dean .role-portal-action:nth-child(7){border-color:#bae6fd;background:#f0f9ff;color:#0369a1}
.role-portal--dean .role-portal-action:hover{filter:brightness(.97)}
.role-portal--dean .role-portal-section:nth-child(1){border-top:3px solid #7c3aed}
.role-portal--dean .role-portal-section:nth-child(2){border-top:3px solid #0284c7}
.role-portal--dean .role-portal-section-head{padding:9px 10px;border-radius:8px;background:linear-gradient(90deg,#f5f3ff,#eff6ff)}
.role-portal--dean .role-portal-section-head h2{color:#5b21b6}
@media(max-width:950px){.role-portal-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.role-portal-actions{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:950px){.role-portal--library .role-portal-stats{grid-template-columns:repeat(3,minmax(0,1fr))}.role-portal--library .role-portal-actions{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:950px){.role-portal--dean .role-portal-actions{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:620px){.role-portal{padding:14px 12px 30px}.role-portal-head{align-items:flex-start;padding:15px;border-radius:12px}.role-portal-date{font-size:.64rem;padding:6px 8px}.role-portal-stats{gap:7px}.role-portal-stat{padding:10px}.role-portal-stat strong{font-size:1.05rem}.role-portal-actions{grid-template-columns:repeat(2,minmax(0,1fr))}.role-portal-sections{grid-template-columns:minmax(0,1fr);gap:9px}.role-portal-section{padding:13px}.role-portal-row{align-items:flex-start}.role-portal-badge{font-size:.61rem}}
@media(max-width:620px){.role-portal--library .role-portal-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.role-portal--library .role-portal-actions{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:620px){.role-portal--dean .role-portal-actions{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:620px){.role-portal--dean .role-portal-head{flex-wrap:wrap}.role-portal--dean .role-portal-head>div{flex:1 1 100%;min-width:0}.role-portal--dean .role-portal-head h1{font-size:clamp(1.25rem,6vw,1.65rem)}}
</style>
<div class="page-wrap">
<main class="page-content role-portal<?= $isFinancePortal ? ' role-portal--finance' : '' ?><?= $isLibraryPortal ? ' role-portal--library' : '' ?><?= $isDeanPortal ? ' role-portal--dean' : '' ?>">
    <div class="mobile-search-slot"></div>
    <header class="role-portal-head"><div><div class="role-portal-eyebrow"><?= $isDeanPortal ? 'Academic leadership' : $escape($portalTitle) . ' portal' ?></div><h1><?= $isDeanPortal ? 'Dean of Studies Portal' : 'Hello, ' . $firstName ?></h1><p><?= $isDeanPortal ? 'Hello, ' . $firstName . ' · ' . $escape($portalDescription) : $escape($portalDescription) ?></p></div><img class="role-portal-avatar" src="<?= $escape($profileAvatar) ?>" alt="Profile avatar" onerror="this.onerror=null;this.src='<?= $escape($profileAvatarFallback) ?>'"><time class="role-portal-date"><?= date('D, j M Y') ?></time></header>
    <section class="role-portal-stats" aria-label="Portal overview">
        <?php foreach ($portalStats as [$label, $value, $detail]): ?><article class="role-portal-stat"><span><?= $escape($label) ?></span><strong><?= $escape($value) ?></strong><small><?= $escape($detail) ?></small></article><?php endforeach; ?>
    </section>
    <nav class="role-portal-actions" aria-label="Quick actions">
        <?php foreach ($portalActions as [$label, $url]): ?><a class="role-portal-action" href="<?= $escape($url) ?>"><?= $escape($label) ?></a><?php endforeach; ?>
    </nav>
    <div class="role-portal-sections">
        <?php foreach ($portalSections as $section): ?>
        <section class="role-portal-section">
            <header class="role-portal-section-head"><h2><?= $escape($section['title']) ?></h2><?php if (!empty($section['summary'])): ?><small><?= $escape($section['summary']) ?></small><?php endif; ?></header>
            <?php if (empty($section['rows'])): ?><div class="role-portal-empty"><?= $escape($section['empty'] ?? 'Nothing to show yet.') ?></div>
            <?php else: ?><div class="role-portal-list">
                <?php foreach ($section['rows'] as $row): ?><a class="role-portal-row" href="<?= $escape($row['href'] ?? '/dashboard') ?>"><span class="role-portal-row-main"><strong><?= $escape($row['title']) ?></strong><span><?= $escape($row['detail'] ?? '') ?></span></span><?php if (!empty($row['badge'])): ?><span class="role-portal-badge"><?= $escape($row['badge']) ?></span><?php endif; ?></a><?php endforeach; ?>
            </div><?php endif; ?>
        </section>
        <?php endforeach; ?>
    </div>
</main>
</div>
<?php
$content = ob_get_clean();
require BASE_PATH . '/views/layout/app.php';
