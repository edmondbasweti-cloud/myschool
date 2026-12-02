<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
?>
<div class="page-wrap"><div class="page-content" style=width:100%;">

<?php if (isset($_SESSION['success_message'])): ?>
<div style="background:#d1fae5;border:1px solid #6ee7b7;color:#065f46;padding:.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.875rem;">
    ✓ <?= htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
</div>
<?php endif; ?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;flex-wrap:wrap;gap:.75rem;">
    <div>
        <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;">Staff</h1>
        <p style="font-size:.8rem;color:#666;">Employee accounts, salary setup and leave support</p>
    </div>
    <a href="/system/users" style="background:#087A48;color:#fff;padding:.55rem 1.1rem;border-radius:7px;text-decoration:none;font-weight:600;font-size:.875rem;display:flex;align-items:center;gap:.4rem;">
        <svg style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        Add User
    </a>
</div>

<nav aria-label="HR navigation" style="display:flex;gap:.45rem;flex-wrap:wrap;margin:-.6rem 0 1rem"><a href="/hr/staff" style="padding:.48rem .75rem;border-radius:7px;background:#087A48;color:#fff;text-decoration:none;font-size:.78rem;font-weight:700">Staff directory</a><a href="/hr/payroll" style="padding:.48rem .75rem;border:1px solid #d1e8dc;border-radius:7px;background:#fff;color:#315340;text-decoration:none;font-size:.78rem;font-weight:700">Payroll</a><a href="/hr/leave" style="padding:.48rem .75rem;border:1px solid #d1e8dc;border-radius:7px;background:#fff;color:#315340;text-decoration:none;font-size:.78rem;font-weight:700">Leave management</a></nav>

<!-- Stats -->
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:1.25rem;">
    <div style="background:#fff;border-radius:8px;padding:1rem 1.25rem;border:1px solid #d1e8dc;">
        <p style="font-size:.75rem;color:#666;margin-bottom:4px;">Total Staff</p>
        <p style="font-size:1.75rem;font-weight:700;color:#087A48;"><?= $total ?></p>
    </div>
    <div style="background:#fff;border-radius:8px;padding:1rem 1.25rem;border:1px solid #d1e8dc;">
        <p style="font-size:.75rem;color:#666;margin-bottom:4px;">Active</p>
        <p style="font-size:1.75rem;font-weight:700;color:#059669;"><?= (int)$activeTotal ?></p>
    </div>
    <div style="background:#fff;border-radius:8px;padding:1rem 1.25rem;border:1px solid #d1e8dc;">
        <p style="font-size:.75rem;color:#666;margin-bottom:4px;">Page</p>
        <p style="font-size:1.75rem;font-weight:700;color:#0891b2;"><?= $page ?> / <?= max(1,$totalPages) ?></p>
    </div>
</div>

<!-- Search -->
<form method="GET" style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:1rem;margin-bottom:1.25rem;display:flex;gap:.75rem;align-items:flex-end;flex-wrap:wrap;">
    <div style="flex:1;min-width:200px;">
        <label style="font-size:.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Search</label>
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Name or email..." style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.85rem;">
    </div>
    <div style="display:flex;gap:.5rem;">
        <button type="submit" style="background:#087A48;color:#fff;padding:.5rem 1rem;border:none;border-radius:6px;font-weight:600;cursor:pointer;font-size:.85rem;">Search</button>
        <a href="/hr/staff" style="background:#f3f4f6;color:#444;padding:.5rem 1rem;border-radius:6px;font-size:.85rem;text-decoration:none;">Clear</a>
    </div>
</form>

<!-- Table -->
<div style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;overflow:hidden;">
    <div style="overflow-x:auto;">
    <table style="width:100%;border-collapse:collapse;min-width:600px;">
        <thead>
            <tr style="background:#f0faf5;border-bottom:2px solid #d1e8dc;">
                <?php foreach (['Name','Email','Role','Status','Joined','Actions'] as $h): ?>
                <th style="padding:.65rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#087A48;text-transform:uppercase;"><?= $h ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($staff)): ?>
            <tr><td colspan="6" style="padding:3rem;text-align:center;color:#888;">No staff found.</td></tr>
        <?php else: foreach ($staff as $s): ?>
            <tr style="border-bottom:1px solid #f0f0f0;" onmouseover="this.style.background='#f9fffe'" onmouseout="this.style.background=''">
                <td style="padding:.65rem 1rem;">
                    <div style="display:flex;align-items:center;gap:.6rem;">
                        <div style="width:32px;height:32px;border-radius:50%;background:#e6f4ee;display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;color:#087A48;flex-shrink:0;">
                            <?= strtoupper(substr($s['first_name'],0,1).substr($s['last_name'],0,1)) ?>
                        </div>
                        <span style="font-size:.875rem;font-weight:600;color:#1a1a1a;"><?= htmlspecialchars($s['first_name'].' '.$s['last_name']) ?></span>
                    </div>
                </td>
                <td style="padding:.65rem 1rem;font-size:.82rem;color:#555;"><?= htmlspecialchars($s['email']) ?></td>
                <td style="padding:.65rem 1rem;">
                    <span style="background:#e6f4ee;color:#087A48;padding:3px 10px;border-radius:20px;font-size:.75rem;font-weight:600;"><?= htmlspecialchars($s['role_name']) ?></span>
                </td>
                <td style="padding:.65rem 1rem;">
                    <span style="background:<?= $s['is_active']?'#d1fae5':'#fee2e2' ?>;color:<?= $s['is_active']?'#065f46':'#991b1b' ?>;padding:3px 10px;border-radius:20px;font-size:.75rem;font-weight:600;"><?= $s['is_active']?'Active':'Inactive' ?></span>
                </td>
                <td style="padding:.65rem 1rem;font-size:.82rem;color:#888;"><?= date('d M Y', strtotime($s['created_at'])) ?></td>
                <td style="padding:.65rem 1rem;">
                    <a href="/system/users" style="color:#087A48;font-size:.8rem;font-weight:600;text-decoration:none;">Manage</a>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
    </div>
</div>

<?php if ($totalPages > 1): ?>
<div style="display:flex;justify-content:center;align-items:center;gap:.5rem;margin-top:1.25rem;">
    <?php if ($page > 1): ?><a href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>" style="background:#087A48;color:#fff;padding:.4rem .9rem;border-radius:6px;text-decoration:none;font-size:.85rem;">← Prev</a><?php endif; ?>
    <span style="font-size:.85rem;color:#666;">Page <?= $page ?> of <?= $totalPages ?> (<?= $total ?> staff)</span>
    <?php if ($page < $totalPages): ?><a href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>" style="background:#087A48;color:#fff;padding:.4rem .9rem;border-radius:6px;text-decoration:none;font-size:.85rem;">Next →</a><?php endif; ?>
</div>
<?php endif; ?>

</div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
