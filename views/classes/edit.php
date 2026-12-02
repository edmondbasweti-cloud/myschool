<?php ob_start(); require BASE_PATH . '/views/layout/sidebar.php'; ?>
<div class="page-wrap"><div class="page-content"><div style="max-width:700px;margin:0 auto;">

<div style="margin-bottom:1.25rem;">
    <a href="/classes/<?= $class['id'] ?>" style="color:#087A48;font-size:.85rem;text-decoration:none;">← Back to Class</a>
    <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;margin-top:.5rem;">Edit Class</h1>
</div>

<div style="background:#fff;border-radius:8px;border:1px solid #d1e8dc;padding:1.5rem;">
<form method="POST" action="/classes/<?= $class['id'] ?>">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">

    <div style="background:#f0faf5;border-radius:6px;padding:.75rem 1rem;margin-bottom:1rem;font-size:.875rem;color:#444;">
        <strong><?= htmlspecialchars($class['subject_name']) ?></strong> — <?= htmlspecialchars($class['grade_name']) ?> <?= htmlspecialchars($class['stream_name']) ?>
        <span style="color:#666;"> (Teacher: <?= htmlspecialchars($class['first_name'].' '.$class['last_name']) ?>)</span>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem;">
        <div>
            <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Room Number</label>
            <input type="text" name="room_number" value="<?= htmlspecialchars($class['room_number'] ?? '') ?>"
                style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.875rem;">
        </div>
        <div>
            <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Capacity</label>
            <input type="number" name="capacity" value="<?= (int)($class['capacity'] ?? 50) ?>" min="1" max="200"
                style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.875rem;">
        </div>
    </div>

    <div style="display:flex;gap:.75rem;">
        <button type="submit" style="background:#087A48;color:#fff;padding:.6rem 1.5rem;border:none;border-radius:7px;font-weight:600;cursor:pointer;font-size:.875rem;">Update Class</button>
        <a href="/classes/<?= $class['id'] ?>" style="background:#f3f4f6;color:#444;padding:.6rem 1.25rem;border-radius:7px;text-decoration:none;font-size:.875rem;font-weight:500;">Cancel</a>
    </div>
</form>
</div>

</div></div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
