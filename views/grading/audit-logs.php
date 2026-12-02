<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
?>
<div class="page-wrap">
<div class="page-content">

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:.75rem;">
    <div>
        <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;">Grading Audit Logs</h1>
        <p style="font-size:.8rem;color:#666;">Track all grading changes and modifications</p>
    </div>
</div>

<!-- Audit Logs Table -->
<div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;">
    <div style="overflow-x:auto;">
    <table style="width:100%;border-collapse:collapse;">
        <thead>
            <tr style="background:#f3f4f6;border-bottom:2px solid #e5e7eb;">
                <th style="padding:.75rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#374151;text-transform:uppercase;">Timestamp</th>
                <th style="padding:.75rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#374151;text-transform:uppercase;">Student</th>
                <th style="padding:.75rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#374151;text-transform:uppercase;">Action</th>
                <th style="padding:.75rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#374151;text-transform:uppercase;">Old Value</th>
                <th style="padding:.75rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#374151;text-transform:uppercase;">New Value</th>
                <th style="padding:.75rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#374151;text-transform:uppercase;">Changed By</th>
                <th style="padding:.75rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#374151;text-transform:uppercase;">IP Address</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($logs)): ?>
            <tr>
                <td colspan="7" style="padding:2rem;text-align:center;color:#999;font-size:.85rem;">
                    No audit logs found. Select an assessment to view changes.
                </td>
            </tr>
        <?php else: ?>
            <?php foreach ($logs as $log): ?>
            <tr style="border-bottom:1px solid #f0f0f0;" onmouseover="this.style.background='#f9fffe'" onmouseout="this.style.background=''">
                <td style="padding:.75rem 1rem;font-size:.8rem;color:#666;">
                    <?= date('M d, Y H:i', strtotime($log['created_at'])) ?>
                </td>
                <td style="padding:.75rem 1rem;font-size:.85rem;font-weight:600;">
                    <?= htmlspecialchars($log['admission_number'] . ' - ' . $log['first_name']) ?>
                </td>
                <td style="padding:.75rem 1rem;">
                    <span style="display:inline-block;background:#e0e7ff;color:#4f46e5;padding:.2rem .5rem;border-radius:3px;font-size:.75rem;font-weight:600;">
                        <?= ucfirst(str_replace('_', ' ', $log['action'])) ?>
                    </span>
                </td>
                <td style="padding:.75rem 1rem;font-size:.8rem;color:#666;">
                    <?php 
                    $old = json_decode($log['old_value'], true);
                    if ($old) {
                        echo '<code style="background:#f3f4f6;padding:.2rem .4rem;border-radius:3px;font-size:.75rem;">';
                        echo 'Score: ' . ($old['score'] ?? '—') . ' | Grade: ' . ($old['grade'] ?? '—');
                        echo '</code>';
                    } else {
                        echo '—';
                    }
                    ?>
                </td>
                <td style="padding:.75rem 1rem;font-size:.8rem;color:#666;">
                    <?php 
                    $new = json_decode($log['new_value'], true);
                    if ($new) {
                        echo '<code style="background:#f0faf5;padding:.2rem .4rem;border-radius:3px;font-size:.75rem;color:#059669;font-weight:600;">';
                        echo 'Score: ' . ($new['score'] ?? '—') . ' | Grade: ' . ($new['grade'] ?? '—');
                        echo '</code>';
                    } else {
                        echo '—';
                    }
                    ?>
                </td>
                <td style="padding:.75rem 1rem;font-size:.85rem;">
                    <?= htmlspecialchars($log['changed_by_name'] ?? 'System') ?>
                </td>
                <td style="padding:.75rem 1rem;font-size:.8rem;color:#999;">
                    <?= htmlspecialchars($log['ip_address'] ?? '—') ?>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<!-- Legend -->
<div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:1.25rem;margin-top:1.5rem;">
    <h3 style="font-size:.95rem;font-weight:700;color:#087A48;margin-bottom:1rem;">📋 Audit Trail Information</h3>
    <ul style="font-size:.85rem;color:#555;margin:0;padding-left:1.5rem;">
        <li style="margin-bottom:.5rem;"><strong>Timestamp:</strong> When the change was made</li>
        <li style="margin-bottom:.5rem;"><strong>Old Value:</strong> Previous mark and grade</li>
        <li style="margin-bottom:.5rem;"><strong>New Value:</strong> Updated mark and grade</li>
        <li style="margin-bottom:.5rem;"><strong>Changed By:</strong> Teacher who made the modification</li>
        <li><strong>IP Address:</strong> Network location where change occurred</li>
    </ul>
</div>

</div></div>

<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
