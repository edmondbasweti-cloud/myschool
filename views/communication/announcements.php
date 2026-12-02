<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$e = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>
<style>
.announce-page{max-width:1100px;margin:0 auto;color:#20392b}.announce-head{display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;margin-bottom:1rem}.announce-head h1{margin:0;color:#087a48;font-size:1.4rem}.announce-head p{margin:.25rem 0 0;color:#718078;font-size:.82rem}.announce-grid{display:grid;grid-template-columns:minmax(260px,.8fr) minmax(0,1.5fr);gap:1rem;align-items:start}.announce-card{background:#fff;border:1px solid #dfe9e2;border-radius:11px;padding:1rem}.announce-card h2{font-size:.95rem;margin:0 0 .85rem}.announce-form{display:grid;gap:.7rem}.announce-form label{display:grid;gap:.3rem;color:#4e6256;font-size:.73rem;font-weight:700}.announce-form input,.announce-form textarea,.announce-form select{width:100%;min-height:40px;padding:.55rem .65rem;border:1px solid #d7e3db;border-radius:7px;background:#fff;color:#263b30;font:inherit}.announce-form textarea{min-height:110px;resize:vertical}.announce-form button{min-height:42px;border:0;border-radius:7px;background:#087a48;color:#fff;font-weight:750}.announce-list{display:grid;gap:.65rem}.announce-item{padding:.85rem;border:1px solid #e5ede8;border-radius:9px}.announce-item-head{display:flex;justify-content:space-between;align-items:flex-start;gap:.5rem;flex-wrap:wrap}.announce-item h3{margin:0;font-size:.9rem}.announce-item p{margin:.5rem 0;color:#526258;font-size:.82rem;line-height:1.5;white-space:pre-wrap}.announce-meta{color:#869188;font-size:.68rem}.announce-pill{padding:.2rem .5rem;border-radius:999px;background:#edf5f0;color:#456151;font-size:.66rem;font-weight:750;text-transform:capitalize}.announce-pill.high{background:#fff5df;color:#95610c}.announce-pill.urgent{background:#fff0ef;color:#a12c23}.announce-alert{margin-bottom:.8rem;padding:.7rem .85rem;border-radius:8px;font-size:.82rem}.announce-alert.success{background:#eaf7ef;color:#17683d}.announce-alert.error{background:#fff0ef;color:#a12c23}.announce-empty{padding:1.5rem;text-align:center;color:#758279;font-size:.82rem}@media(max-width:760px){.announce-grid{grid-template-columns:1fr}.announce-page{padding:0 .75rem}.announce-head h1{font-size:1.2rem}}
</style>
<div class="page-wrap"><div class="page-content"><main class="announce-page">
    <header class="announce-head"><div><h1>Announcements</h1><p>Publish messages to teacher, parent, and student portals.</p></div><a class="announce-pill" href="/notifications">Open notifications</a></header>
    <?php if (is_array($announcementMessage ?? null)): ?><div class="announce-alert <?= ($announcementMessage['type'] ?? '') === 'success' ? 'success' : 'error' ?>" role="status"><?= $e($announcementMessage['text'] ?? '') ?></div><?php endif; ?>
    <div class="announce-grid">
        <?php if ($canPublish): ?><section class="announce-card"><h2>New announcement</h2><form class="announce-form" method="post" action="/announcements">
            <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token'] ?? '') ?>">
            <label>Title<input type="text" name="title" maxlength="180" required></label>
            <label>Message<textarea name="body" maxlength="10000" required></textarea></label>
            <label>Audience<select name="audience"><option value="all">All portals</option><option value="teacher">Teachers</option><option value="parent">Parents</option><option value="student">Students</option></select></label>
            <label>Priority<select name="priority"><option value="normal">Normal</option><option value="high">High</option><option value="urgent">Urgent</option></select></label>
            <button type="submit">Publish announcement</button>
        </form></section><?php endif; ?>
        <section class="announce-card"><h2>Recent announcements</h2><div class="announce-list">
            <?php if (empty($announcements)): ?><div class="announce-empty">No announcements have been published yet.</div><?php else: foreach ($announcements as $item): ?>
                <article class="announce-item"><div class="announce-item-head"><h3><?= $e($item['title']) ?></h3><div><span class="announce-pill <?= $e($item['priority']) ?>"><?= $e($item['priority']) ?></span> <span class="announce-pill"><?= $e($item['audience'] === 'all' ? 'All portals' : ucfirst($item['audience'])) ?></span></div></div>
                    <p><?= $e($item['body']) ?></p><div class="announce-meta"><?= $e(date('D, j M Y · H:i', strtotime((string)$item['published_at']))) ?><?= !empty($item['sender_name']) ? ' · ' . $e($item['sender_name']) : '' ?></div>
                </article>
            <?php endforeach; endif; ?>
        </div></section>
    </div>
</main></div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
