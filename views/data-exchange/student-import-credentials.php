<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
?>
<div class="page-wrap"><div class="page-content" style="max-width:900px;margin:0 auto;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;flex-wrap:wrap;gap:.75rem;">
        <div>
            <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;">One-time Student Credentials</h1>
            <p style="font-size:.82rem;color:#666;">Copy or distribute these credentials securely. This list is removed from the session when displayed.</p>
        </div>
        <a href="/data-exchange/students/import" style="color:#087A48;font-size:.85rem;font-weight:600;">Back to Student Import</a>
    </div>

    <?php if (!empty($credentials)): ?>
    <div style="overflow-x:auto;background:#fff;border:1px solid #d1e8dc;border-radius:8px;">
        <table style="width:100%;border-collapse:collapse;">
            <thead><tr style="background:#f0faf5;">
                <th style="padding:.7rem .85rem;text-align:left;font-size:.78rem;color:#087A48;">Admission number</th>
                <th style="padding:.7rem .85rem;text-align:left;font-size:.78rem;color:#087A48;">Temporary password</th>
            </tr></thead>
            <tbody>
                <?php foreach ($credentials as $credential): ?>
                <tr style="border-top:1px solid #eee;">
                    <td style="padding:.7rem .85rem;font-size:.82rem;"><?= htmlspecialchars((string)($credential['admission_number'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td style="padding:.7rem .85rem;font-size:.82rem;font-family:monospace;"><?= htmlspecialchars((string)($credential['temporary_password'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <p role="status" style="background:#f0faf5;border:1px solid #d1e8dc;color:#496354;padding:.9rem 1rem;border-radius:7px;">No one-time credentials are available. They may already have been viewed or the session may have expired.</p>
    <?php endif; ?>
</div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
