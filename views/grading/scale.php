<?php ob_start(); require BASE_PATH . '/views/layout/sidebar.php'; ?>
<div class="page-wrap"><div class="page-content">

<div style="margin-bottom:1.25rem;">
    <a href="/grading" style="color:#087A48;font-size:.85rem;text-decoration:none;">← Back to Grading</a>
    <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;margin-top:.5rem;"><?= htmlspecialchars($scale['name']) ?></h1>
    <p style="font-size:.8rem;color:#666;"><?= htmlspecialchars($scale['scale_type'] ?? '') ?> grading scale</p>
</div>

<div style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;overflow:hidden;">
    <div style="padding:1rem 1.25rem;border-bottom:1px solid #d1e8dc;display:flex;justify-content:space-between;align-items:center;">
        <h2 style="font-size:.95rem;font-weight:700;color:#087A48;">Grade Ranges</h2>
        <?php $active = $scale['is_active'] ?? 1; ?>
        <span style="background:<?= $active?'#d1fae5':'#fee2e2' ?>;color:<?= $active?'#065f46':'#991b1b' ?>;padding:3px 10px;border-radius:20px;font-size:.75rem;font-weight:600;"><?= $active?'Active':'Inactive' ?></span>
    </div>

    <?php if (empty($ranges)): ?>
    <div style="padding:3rem;text-align:center;color:#888;">No grade ranges defined for this scale.</div>
    <?php else: ?>
    <div style="overflow-x:auto;">
    <table style="width:100%;border-collapse:collapse;">
        <thead>
            <tr style="background:#f0faf5;border-bottom:2px solid #d1e8dc;">
                <?php foreach (['Grade','Name','Min Score','Max Score','Points','Color'] as $h): ?>
                <th style="padding:.65rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#087A48;text-transform:uppercase;"><?= $h ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($ranges as $r): ?>
        <tr style="border-bottom:1px solid #f0f0f0;">
            <td style="padding:.65rem 1rem;">
                <span style="background:<?= htmlspecialchars($r['color_code'] ?? '#e5e7eb') ?>;color:#fff;padding:3px 12px;border-radius:20px;font-size:.85rem;font-weight:700;"><?= htmlspecialchars($r['grade_code']) ?></span>
            </td>
            <td style="padding:.65rem 1rem;font-size:.85rem;font-weight:600;"><?= htmlspecialchars($r['grade_name']) ?></td>
            <td style="padding:.65rem 1rem;font-size:.85rem;"><?= number_format((float)$r['min_score'], 1) ?>%</td>
            <td style="padding:.65rem 1rem;font-size:.85rem;"><?= number_format((float)$r['max_score'], 1) ?>%</td>
            <td style="padding:.65rem 1rem;font-size:.85rem;"><?= $r['points'] ?? '—' ?></td>
            <td style="padding:.65rem 1rem;">
                <div style="width:24px;height:24px;border-radius:4px;background:<?= htmlspecialchars($r['color_code'] ?? '#e5e7eb') ?>;border:1px solid rgba(0,0,0,.1);"></div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>

</div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
