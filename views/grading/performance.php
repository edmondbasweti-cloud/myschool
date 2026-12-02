<?php ob_start(); require BASE_PATH . '/views/layout/sidebar.php'; ?>
<div class="page-wrap"><div class="page-content">

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;flex-wrap:wrap;gap:.75rem;">
    <div>
        <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;">Student Performance</h1>
        <p style="font-size:.8rem;color:#666;">Track individual student performance across subjects and terms</p>
    </div>
    <a href="/grading" style="color:#087A48;font-size:.85rem;font-weight:600;text-decoration:none;">← Back to Grading</a>
</div>

<!-- Filters -->
<form method="GET" style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:1rem;margin-bottom:1.25rem;display:flex;gap:.75rem;align-items:flex-end;flex-wrap:wrap;">
    <div style="flex:1;min-width:200px;">
        <label style="font-size:.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Student ID</label>
        <input type="number" name="student_id" value="<?= (int)($student_id ?? 0) ?: '' ?>" placeholder="Enter student ID"
            style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.85rem;">
    </div>
    <div style="min-width:120px;">
        <label style="font-size:.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Academic Year</label>
        <input type="number" name="academic_year" value="<?= htmlspecialchars($academic_year ?? date('Y')) ?>" min="2020" max="2100"
            style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.85rem;">
    </div>
    <div style="min-width:100px;">
        <label style="font-size:.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Term</label>
        <select name="term" style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.85rem;">
            <?php for ($t = 1; $t <= 3; $t++): ?>
            <option value="<?= $t ?>" <?= ($term??1)==$t?'selected':'' ?>>Term <?= $t ?></option>
            <?php endfor; ?>
        </select>
    </div>
    <button type="submit" style="background:#087A48;color:#fff;padding:.55rem 1.1rem;border:none;border-radius:6px;font-weight:600;cursor:pointer;font-size:.85rem;">View</button>
</form>

<?php if (empty($student_id)): ?>
<div style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:3rem;text-align:center;color:#888;">
    Enter a Student ID above to view their performance.
</div>
<?php else: ?>
<div style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:3rem;text-align:center;color:#888;">
    <svg style="width:40px;height:40px;color:#d1e8dc;margin:0 auto .75rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
    <p>No performance data found for student #<?= (int)$student_id ?> in <?= htmlspecialchars($academic_year ?? date('Y')) ?> Term <?= (int)($term??1) ?>.</p>
    <p style="font-size:.8rem;margin-top:.5rem;">Ensure assessments have been marked for this student.</p>
</div>
<?php endif; ?>

</div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
