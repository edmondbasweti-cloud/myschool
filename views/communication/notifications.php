<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$e = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>
<style>
.notifications-page{max-width:900px;margin:0 auto;color:#20392b}.notifications-head{display:flex;align-items:center;justify-content:space-between;gap:.75rem;margin-bottom:1rem}.notifications-head h1{margin:0;color:#087a48;font-size:1.4rem}.notifications-head p{margin:.25rem 0 0;color:#718078;font-size:.8rem}.notifications-count{padding:.35rem .65rem;border-radius:999px;background:#e8f5ed;color:#17683d;font-size:.72rem;font-weight:800;white-space:nowrap}.notification-list{display:grid;gap:.65rem}.notification-item{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:.75rem;align-items:center;padding:.9rem 1rem;background:#fff;border:1px solid #e0e9e3;border-radius:10px}.notification-item.unread{border-left:4px solid #087a48;background:#fbfefc}.notification-item h2{margin:0;font-size:.9rem}.notification-item p{margin:.4rem 0;color:#526258;font-size:.82rem;line-height:1.5;white-space:pre-wrap}.notification-meta{color:#849087;font-size:.68rem}.notification-priority{display:inline-block;margin-left:.35rem;padding:.15rem .45rem;border-radius:999px;background:#edf5f0;color:#456151;font-size:.62rem;font-weight:750;text-transform:capitalize}.notification-priority.high{background:#fff5df;color:#95610c}.notification-priority.urgent{background:#fff0ef;color:#a12c23}.notification-read{min-height:36px;padding:.4rem .65rem;border:1px solid #d7e5dc;border-radius:7px;background:#fff;color:#087a48;font-size:.72rem;font-weight:750}.notifications-empty{padding:2rem 1rem;text-align:center;background:#fff;border:1px solid #e0e9e3;border-radius:10px;color:#718078;font-size:.85rem}@media(max-width:600px){.notifications-page{padding:0 .7rem}.notifications-head h1{font-size:1.2rem}.notification-item{grid-template-columns:1fr;padding:.8rem}.notification-read{width:100%}}
</style>
<div class="page-wrap"><div class="page-content"><main class="notifications-page">
    <header class="notifications-head"><div><h1>Notifications</h1><p>School announcements for your portal.</p></div><span class="notifications-count"><?= (int)$unreadCount ?> unread</span></header>
    <div class="notification-list">
        <?php if (empty($notifications)): ?><div class="notifications-empty">You’re all caught up. New announcements will appear here.</div><?php else: foreach ($notifications as $item): $unread = empty($item['is_read']); ?>
            <article class="notification-item <?= $unread ? 'unread' : '' ?>"><div><h2><?= $e($item['title']) ?><span class="notification-priority <?= $e($item['priority']) ?>"><?= $e($item['priority']) ?></span></h2>
                <p><?= $e($item['body']) ?></p><div class="notification-meta"><?= $e(date('D, j M Y · H:i', strtotime((string)$item['published_at']))) ?> · <?= $e($item['sender_name'] ?? 'School') ?></div></div>
                <?php if ($unread): ?><form method="post" action="/notifications/<?= (int)$item['id'] ?>/read"><input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token'] ?? '') ?>"><button class="notification-read" type="submit">Mark as read</button></form><?php else: ?><span class="notification-count">Read</span><?php endif; ?>
            </article>
        <?php endforeach; endif; ?>
    </div>
</main></div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
