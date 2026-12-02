<?php
$usage = $usage ?? [];
$totalRequests = array_sum(array_map(static fn(array $row): int => (int)$row['total_requests'], $usage));
$totalStorage = array_sum(array_map(static fn(array $row): float => (float)$row['storage_mb'], $usage));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Platform Analytics') ?></title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #0f172a; color: #e2e8f0; font: 14px -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
        nav { display: flex; flex-wrap: wrap; gap: 22px; align-items: center; padding: 18px 30px; background: #1e293b; border-bottom: 1px solid #334155; }
        nav strong { color: #34d399; margin-right: auto; }
        a { color: #94a3b8; text-decoration: none; } a:hover { color: #fff; }
        main { max-width: 1200px; margin: auto; padding: 32px; }
        h1 { margin-top: 0; font-size: 24px; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin: 24px 0; }
        .card, table { background: #1e293b; border: 1px solid #334155; border-radius: 10px; }
        .stat { padding: 20px; } .stat span { display: block; color: #94a3b8; margin-bottom: 8px; } .stat strong { font-size: 22px; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; overflow: hidden; }
        th, td { padding: 13px 15px; text-align: left; border-bottom: 1px solid #334155; white-space: nowrap; }
        th { color: #94a3b8; font-size: 12px; text-transform: uppercase; }
        .notice { padding: 12px 16px; border-radius: 8px; margin: 16px 0; background: #052e16; color: #86efac; }
        .notice.error { background: #450a0a; color: #fca5a5; }
        .empty { color: #94a3b8; padding: 24px; text-align: center; }
    </style>
    <?php require __DIR__ . '/partials/layout-styles.php'; ?>
</head>
<body>
    <?php require __DIR__ . '/partials/layout-start.php'; ?>
    <div class="platform-content-area">
    <main>
        <h1>Platform Analytics <small style="color:#94a3b8;font-size:14px;font-weight:400">Last 30 days</small></h1>
        <?php if (!empty($success)): ?><div class="notice"><?= htmlspecialchars($success) ?></div><?php endif; ?>
        <?php if (!empty($error)): ?><div class="notice error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <div class="stats">
            <section class="card stat"><span>Active schools</span><strong><?= count($usage) ?></strong></section>
            <section class="card stat"><span>Requests</span><strong><?= number_format($totalRequests) ?></strong></section>
            <section class="card stat"><span>Reported storage</span><strong><?= number_format($totalStorage, 2) ?> MB</strong></section>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>School</th><th>Plan</th><th>Requests</th><th>Peak daily users</th><th>Upload storage</th><th>Database size</th></tr></thead>
                <tbody>
                <?php if ($usage === []): ?>
                    <tr><td class="empty" colspan="6">No tenant usage data is available yet.</td></tr>
                <?php else: foreach ($usage as $row): ?>
                    <?php $planLabel = ucwords(str_replace(['_', '-'], ' ', strtolower((string)$row['plan']))); ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($row['name']) ?></strong><br><small><?= htmlspecialchars($row['slug']) ?></small></td>
                        <td><?= htmlspecialchars($planLabel) ?></td>
                        <td><?= number_format((int)$row['total_requests']) ?></td>
                        <td><?= number_format((int)$row['max_daily_users']) ?></td>
                        <td><?= number_format((float)$row['storage_mb'], 2) ?> MB</td>
                        <td><?= number_format((float)$row['db_size_mb'], 2) ?> MB</td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </main>
    </div>
    <?php require __DIR__ . '/partials/layout-end.php'; ?>
</body>
</html>
