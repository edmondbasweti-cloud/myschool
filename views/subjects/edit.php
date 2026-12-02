<?php ob_start(); require BASE_PATH . '/views/layout/sidebar.php'; ?>
<div class="page-wrap"><div class="page-content"><div style="max-width:700px;margin:0 auto;">

<div style="margin-bottom:1.25rem;">
    <a href="/subjects" style="color:#087A48;font-size:.85rem;text-decoration:none;">← Back to Subjects</a>
    <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;margin-top:.5rem;">Edit Subject</h1>
</div>

<div style="background:#fff;border-radius:8px;border:1px solid #d1e8dc;padding:1.5rem;">
<form method="POST" action="/subjects/<?= $subject['id'] ?>">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">

    <div style="display:grid;grid-template-columns:1fr 2fr;gap:1rem;margin-bottom:1rem;">
        <div>
            <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Subject Code *</label>
            <input type="text" name="code" value="<?= htmlspecialchars($subject['code']) ?>" required
                style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.875rem;">
        </div>
        <div>
            <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Subject Name *</label>
            <input type="text" name="name" value="<?= htmlspecialchars($subject['name']) ?>" required
                style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.875rem;">
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem;">
        <div>
            <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Category</label>
            <select name="category" style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.875rem;">
                <?php foreach (['','Core','Sciences','Humanities','Languages','Technical','Arts','Physical Education'] as $cat): ?>
                <option value="<?= $cat ?>" <?= ($subject['category'] ?? '') === $cat ? 'selected' : '' ?>><?= $cat ?: 'Select Category' ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Curriculum Level</label>
            <select name="department" style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.875rem;">
                <?php $levels = ['Pre-Primary','Lower Primary','Upper Primary','Junior School','Other subjects']; $currentLevel = $subject['department'] ?? ''; if ($currentLevel !== '' && !in_array($currentLevel, $levels, true)): $levels[] = $currentLevel; endif; ?>
                <option value="">Select Curriculum Level</option>
                <?php foreach ($levels as $level): ?><option value="<?= htmlspecialchars($level, ENT_QUOTES, 'UTF-8') ?>" <?= $currentLevel === $level ? 'selected' : '' ?>><?= htmlspecialchars($level, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
            </select>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem;">
        <div>
            <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Credit Hours</label>
            <input type="number" name="credit_hours" value="<?= (int)($subject['credit_hours'] ?? 1) ?>" min="1" max="10"
                style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.875rem;">
        </div>
        <div style="display:flex;align-items:center;padding-top:1.5rem;">
            <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;font-size:.875rem;font-weight:500;">
                <input type="checkbox" name="is_compulsory" <?= $subject['is_compulsory'] ? 'checked' : '' ?> style="width:16px;height:16px;accent-color:#087A48;">
                Compulsory Subject
            </label>
        </div>
    </div>

    <div style="margin-bottom:1.25rem;">
        <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Description</label>
        <textarea name="description" rows="3" style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.875rem;resize:vertical;"><?= htmlspecialchars($subject['description'] ?? '') ?></textarea>
    </div>

    <div style="display:flex;gap:.75rem;">
        <button type="submit" style="background:#087A48;color:#fff;padding:.6rem 1.5rem;border:none;border-radius:7px;font-weight:600;cursor:pointer;font-size:.875rem;">Update Subject</button>
        <a href="/subjects/<?= $subject['id'] ?>" style="background:#f3f4f6;color:#444;padding:.6rem 1.25rem;border-radius:7px;text-decoration:none;font-size:.875rem;font-weight:500;">Cancel</a>
    </div>
</form>
</div>

</div></div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
