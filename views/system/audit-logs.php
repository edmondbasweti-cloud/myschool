<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$userName = htmlspecialchars($user['first_name'] ?? 'User');
$search = (string)($search ?? '');
$action = (string)($action ?? '');
$page = (int)($page ?? 1);
?>
<div class="page-wrap">
<div class="page-content" style=width:100%;">

<!-- Page Header -->
<div style="margin-bottom:1.5rem;">
    <h1 style="font-size:1.8rem;font-weight:700;color:#087A48;margin-bottom:0.3rem;">Audit Logs</h1>
    <p style="color:#666;font-size:0.9rem;">Monitor system activity and user actions</p>
</div>

<!-- Filter Section -->
<div style="background:#fff;border-radius:10px;border:1px solid #e5e7eb;padding:1.25rem;margin-bottom:1.5rem;">
    <form method="get" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:1rem;align-items:flex-end;">
        <div>
            <label style="display:block;font-size:0.85rem;font-weight:600;color:#1a1a1a;margin-bottom:0.4rem;">Search</label>
            <input type="search" id="audit-live-search" name="search" placeholder="Live search users, actions, descriptions..." value="<?= htmlspecialchars($search) ?>" style="width:100%;padding:0.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:0.9rem;">
        </div>
        <div>
            <label style="display:block;font-size:0.85rem;font-weight:600;color:#1a1a1a;margin-bottom:0.4rem;">Action Type</label>
            <select id="audit-action-filter" name="action" style="width:100%;padding:0.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:0.9rem;background:#fff;cursor:pointer;">
                <option value="">All Actions</option>
                <option value="CREATE" <?= $action == 'CREATE' ? 'selected' : '' ?>>Create</option>
                <option value="UPDATE" <?= $action == 'UPDATE' ? 'selected' : '' ?>>Update</option>
                <option value="DELETE" <?= $action == 'DELETE' ? 'selected' : '' ?>>Delete</option>
                <option value="LOGIN" <?= $action == 'LOGIN' ? 'selected' : '' ?>>Login</option>
                <option value="LOGOUT" <?= $action == 'LOGOUT' ? 'selected' : '' ?>>Logout</option>
            </select>
        </div>
        <div style="display:flex;gap:0.5rem;">
            <button type="submit" style="background:#087A48;color:#fff;border:none;padding:0.6rem 1.5rem;border-radius:6px;font-weight:600;cursor:pointer;font-size:0.9rem;">Filter</button>
            <a href="?page=1" style="background:#fff;border:1px solid #e5e7eb;color:#555;padding:0.6rem 1rem;border-radius:6px;font-weight:600;text-decoration:none;font-size:0.9rem;">Reset</a>
        </div>
    </form>
</div>

<!-- Logs Table -->
<div style="background:#fff;border-radius:10px;border:1px solid #e5e7eb;overflow:hidden;">
    <div style="padding:1.25rem;border-bottom:1px solid #e5e7eb;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:.75rem;flex-wrap:wrap;">
            <h2 style="font-size:0.95rem;font-weight:700;color:#087A48;">System Activity Log</h2>
            <span id="audit-live-count" aria-live="polite" style="font-size:.78rem;color:#718078;">Showing <?= count($logs) ?> logs on this page</span>
        </div>
    </div>
    <div style="overflow-x:auto;">
        <table id="audit-log-table" style="width:100%;border-collapse:collapse;">
            <thead>
                <tr style="border-bottom:2px solid #e5e7eb;background:#f9fafb;">
                    <th style="padding:0.75rem;text-align:left;font-size:0.8rem;font-weight:700;color:#555;">Timestamp</th>
                    <th style="padding:0.75rem;text-align:left;font-size:0.8rem;font-weight:700;color:#555;">User</th>
                    <th style="padding:0.75rem;text-align:left;font-size:0.8rem;font-weight:700;color:#555;">Action</th>
                    <th style="padding:0.75rem;text-align:left;font-size:0.8rem;font-weight:700;color:#555;">Description</th>
                    <th style="padding:0.75rem;text-align:center;font-size:0.8rem;font-weight:700;color:#555;">IP</th>
                </tr>
            </thead>
            <tbody>
            <?php
            if (!empty($logs)) {
                foreach ($logs as $log) {
                    $liveSearchText = implode(' ', [
                        $log['created_at'] ?? '',
                        $log['user_name'] ?? '',
                        $log['action'] ?? '',
                        $log['description'] ?? '',
                        $log['ip_address'] ?? '',
                    ]);
                    $actionColor = match($log['action']) {
                        'CREATE','LOGIN' => '#059669',
                        'UPDATE'        => '#0891b2',
                        'DELETE'        => '#dc2626',
                        default         => '#d97706'
                    };
                    echo '<tr class="audit-log-row" data-search="' . htmlspecialchars($liveSearchText, ENT_QUOTES, 'UTF-8') . '" data-action="' . htmlspecialchars($log['action'] ?? '', ENT_QUOTES, 'UTF-8') . '" style="border-bottom:1px solid #e5e7eb;">';
                    echo '<td style="padding:0.75rem;font-size:0.8rem;color:#888;white-space:nowrap;">' . date('d M Y, H:i', strtotime($log['created_at'])) . '</td>';
                    echo '<td style="padding:0.75rem;font-size:0.85rem;font-weight:600;color:#1a1a1a;">' . htmlspecialchars($log['user_name'] ?? 'System') . '</td>';
                    echo '<td style="padding:0.75rem;"><span style="background:' . $actionColor . '20;color:' . $actionColor . ';padding:0.3rem 0.6rem;border-radius:4px;font-size:0.75rem;font-weight:700;">' . htmlspecialchars($log['action']) . '</span></td>';
                    echo '<td style="padding:0.75rem;font-size:0.8rem;color:#888;max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">' . htmlspecialchars(substr($log['description'] ?? '—', 0, 80)) . '</td>';
                    echo '<td style="padding:0.75rem;text-align:center;font-size:0.78rem;color:#aaa;">' . htmlspecialchars($log['ip_address'] ?? '—') . '</td>';
                    echo '</tr>';
                }
            } else {
                echo '<tr><td colspan="5" style="padding:2rem;text-align:center;color:#888;font-size:0.85rem;">No audit logs found</td></tr>';
            }
            ?>
            <?php if (!empty($logs)): ?>
                <tr id="audit-no-live-results" hidden><td colspan="5" style="padding:2rem;text-align:center;color:#888;font-size:0.85rem;">No logs match your live search.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Pagination -->
<?php if (($totalPages ?? 0) > 1): ?>
<div id="audit-pagination" style="background:#fff;border-radius:10px;border:1px solid #e5e7eb;padding:1rem;margin-top:1rem;display:flex;justify-content:center;gap:0.5rem;flex-wrap:wrap;">
    <?php 
    $p = $page ?? 1;
    $tp = $totalPages ?? 1;
    if ($p > 1): ?>
    <a href="?search=<?= urlencode($search) ?>&action=<?= urlencode($action) ?>&page=<?= $p - 1 ?>" style="padding:0.5rem 0.75rem;border:1px solid #e5e7eb;border-radius:4px;text-decoration:none;color:#087A48;font-weight:600;">← Previous</a>
    <?php endif;
    for ($i = max(1, $p - 1); $i <= min($tp, $p + 1); $i++):
        $active = $i == $p ? ' style="background:#087A48;color:#fff;border-color:#087A48;"' : ' style="border:1px solid #e5e7eb;color:#087A48;"';
    ?>
    <a href="?search=<?= urlencode($search) ?>&action=<?= urlencode($action) ?>&page=<?= $i ?>" <?= $active ?> style="padding:0.5rem 0.75rem;border-radius:4px;text-decoration:none;font-weight:600;"><?= $i ?></a>
    <?php endfor;
    if ($p < $tp): ?>
    <a href="?search=<?= urlencode($search) ?>&action=<?= urlencode($action) ?>&page=<?= $p + 1 ?>" style="padding:0.5rem 0.75rem;border:1px solid #e5e7eb;border-radius:4px;text-decoration:none;color:#087A48;font-weight:600;">Next →</a>
    <?php endif; ?>
</div>
<?php endif; ?>

</div>
</div>

<script>
(() => {
    const search = document.getElementById('audit-live-search');
    const actionFilter = document.getElementById('audit-action-filter');
    const rows = Array.from(document.querySelectorAll('.audit-log-row'));
    const noResults = document.getElementById('audit-no-live-results');
    const count = document.getElementById('audit-live-count');
    if (!search || !actionFilter || !rows.length || !count) return;

    const actionTokens = { CREATE: 'CREAT', UPDATE: 'UPDAT', DELETE: 'DELET', LOGIN: 'LOGIN', LOGOUT: 'LOGOUT' };

    function syncPagination() {
        document.querySelectorAll('#audit-pagination a[href*="page="]').forEach((link) => {
            const url = new URL(link.href, window.location.href);
            if (search.value.trim()) url.searchParams.set('search', search.value.trim());
            else url.searchParams.delete('search');
            if (actionFilter.value) url.searchParams.set('action', actionFilter.value);
            else url.searchParams.delete('action');
            link.href = url.pathname + url.search;
        });
    }

    function filterRows() {
        const query = search.value.trim().toLocaleLowerCase();
        const actionToken = actionTokens[actionFilter.value] || '';
        let visible = 0;
        rows.forEach((row) => {
            const matchesText = (row.dataset.search || row.textContent).toLocaleLowerCase().includes(query);
            const matchesAction = !actionToken || (row.dataset.action || '').toUpperCase().includes(actionToken);
            row.hidden = !matchesText || !matchesAction;
            if (!row.hidden) visible++;
        });
        noResults.hidden = visible > 0;
        count.textContent = `Showing ${visible} of ${rows.length} logs on this page`;
        syncPagination();
    }

    search.addEventListener('input', filterRows);
    actionFilter.addEventListener('change', filterRows);
    filterRows();
})();
</script>

<?php
$content = ob_get_clean();
require BASE_PATH . '/views/layout/app.php';
?>
