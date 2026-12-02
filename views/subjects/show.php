<?php ob_start(); require BASE_PATH . '/views/layout/sidebar.php'; ?>
<div class="page-wrap"><div class="page-content"><div style="max-width:800px;margin:0 auto;">

<div style="margin-bottom:1.25rem;">
    <a href="/subjects" style="color:#087A48;font-size:.85rem;text-decoration:none;">← Back to Subjects</a>
</div>

<div style="background:#fff;border-radius:8px;border:1px solid #d1e8dc;padding:1.5rem;margin-bottom:1rem;">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem;">
        <div>
            <div style="font-size:.75rem;color:#087A48;font-weight:700;text-transform:uppercase;letter-spacing:.05em;margin-bottom:.25rem;"><?= htmlspecialchars($subject['code']) ?></div>
            <h1 style="font-size:1.5rem;font-weight:700;color:#1a1a1a;margin-bottom:.25rem;"><?= htmlspecialchars($subject['name']) ?></h1>
            <p style="font-size:.875rem;color:#666;"><?= htmlspecialchars($subject['description'] ?? 'No description') ?></p>
        </div>
        <div style="display:flex;gap:.5rem;">
            <a href="/subjects/<?= $subject['id'] ?>/edit" style="background:#087A48;color:#fff;padding:.5rem 1rem;border-radius:6px;text-decoration:none;font-size:.85rem;font-weight:600;">Edit</a>
        </div>
    </div>
</div>

<div style="display:grid;grid-template-columns:repeat(2,1fr);gap:1rem;">
    <?php foreach ([
        ['Category', $subject['category'] ?? '—'],
        ['Department', $subject['department'] ?? '—'],
        ['Credit Hours', $subject['credit_hours'] ?? 1],
        ['Type', $subject['is_compulsory'] ? 'Compulsory' : 'Elective'],
    ] as [$label, $value]): ?>
    <div style="background:#fff;border-radius:8px;border:1px solid #d1e8dc;padding:1rem;">
        <p style="font-size:.75rem;color:#666;margin-bottom:4px;"><?= $label ?></p>
        <p style="font-size:1rem;font-weight:600;color:#1a1a1a;"><?= htmlspecialchars((string)$value) ?></p>
    </div>
    <?php endforeach; ?>
</div>

</div></div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
