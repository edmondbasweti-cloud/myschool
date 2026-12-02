<?php
$tenants = $tenants ?? [];
function backupSizeLabel(int $bytes): string
{
    return $bytes >= 1048576
        ? number_format($bytes / 1048576, 2) . ' MB'
        : number_format($bytes / 1024, 1) . ' KB';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'School Backups') ?></title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #0f172a; color: #e2e8f0; font: 14px -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
        nav { display: flex; flex-wrap: wrap; gap: 22px; align-items: center; padding: 18px 30px; background: #1e293b; border-bottom: 1px solid #334155; }
        nav strong { color: #34d399; margin-right: auto; } a { color: #94a3b8; text-decoration: none; } a:hover { color: #fff; }
        main { max-width: 1200px; margin: auto; padding: 32px; } h1 { margin-top: 0; font-size: 24px; }
        .notice { padding: 12px 16px; border-radius: 8px; margin: 16px 0; background: #052e16; color: #86efac; }
        .notice.error { background: #450a0a; color: #fca5a5; }
        .school { background: #1e293b; border: 1px solid #334155; border-radius: 10px; margin: 18px 0; overflow: hidden; }
        .school-head { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between; padding: 18px; border-bottom: 1px solid #334155; }
        .school-head h2 { margin: 0; font-size: 17px; }
        button { border: 0; border-radius: 7px; padding: 9px 14px; background: #087a48; color: white; font-weight: 600; cursor: pointer; }
        .table-wrap { overflow-x: auto; } table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px 18px; text-align: left; border-bottom: 1px solid #334155; }
        th { color: #94a3b8; font-size: 12px; text-transform: uppercase; }
        .empty { color: #94a3b8; padding: 18px; }
    </style>
    <?php require __DIR__ . '/partials/layout-styles.php'; ?>
</head>
<body>
    <?php require __DIR__ . '/partials/layout-start.php'; ?>
    <div class="platform-content-area">
    <main>
        <h1>School Backups</h1>
        <p style="color:#94a3b8">Backups are stored outside the public web root. Creating a backup may take several minutes.</p>
        <?php if (!empty($success)): ?><div class="notice"><?= htmlspecialchars($success) ?></div><?php endif; ?>
        <?php if (!empty($error)): ?><div class="notice error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php foreach ($tenants as $tenant): ?>
            <section class="school">
                <div class="school-head">
                    <h2><?= htmlspecialchars($tenant['name']) ?> <small style="color:#94a3b8;font-weight:400"><?= htmlspecialchars($tenant['slug']) ?></small></h2>
                    <form method="POST" action="/super-admin/backups/create">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\E2060\Middleware\CsrfMiddleware::token()) ?>">
                        <input type="hidden" name="tenant_id" value="<?= (int)$tenant['id'] ?>">
                        <button type="submit">Create full backup</button>
                    </form>
                </div>
                <?php if (empty($tenant['backups'])): ?>
                    <p class="empty">No backups found.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>File</th><th>Created</th><th>Size</th><th>Content</th></tr></thead>
                            <tbody>
                            <?php foreach ($tenant['backups'] as $backup): ?>
                                <tr>
                                    <td><code><?= htmlspecialchars($backup['filename']) ?></code></td>
                                    <td><?= htmlspecialchars($backup['date']) ?></td>
                                    <td><?= backupSizeLabel((int)$backup['size']) ?></td>
                                    <td><?= str_contains($backup['filename'], '_db_') ? 'Database' : 'Files' ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </main>
    </div>
    <?php require __DIR__ . '/partials/layout-end.php'; ?>
</body>
</html>
