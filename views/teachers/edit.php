<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
?>
<div class="page-wrap">
<div class="page-content">
<div style="max-width:800px;margin:0 auto;">

<!-- Header -->
<div style="display:flex;justify-content:space-between;align-items:center;gap:.75rem;flex-wrap:wrap;margin-bottom:1.25rem;">
    <div>
        <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;margin-bottom:2px;">Edit Teacher</h1>
        <p style="font-size:0.8rem;color:#666;">
            <a href="/teachers" style="color:#087A48;text-decoration:none;">Teachers</a> /
            <a href="/teachers/<?= $teacher['id'] ?>" style="color:#087A48;text-decoration:none;"><?= htmlspecialchars($teacher['first_name'].' '.$teacher['last_name']) ?></a>
            / Edit
        </p>
    </div>
    <a href="/teachers/<?= (int)$teacher['id'] ?>" style="display:inline-flex;align-items:center;gap:.35rem;background:#fff;color:#087A48;border:1px solid #d1e8dc;padding:.5rem .75rem;border-radius:7px;text-decoration:none;font-size:.82rem;font-weight:700;white-space:nowrap;">← Back to Teacher</a>
</div>

<?php if (isset($_SESSION['error_message'])): ?>
<div style="background:#fee2e2;border:1px solid #fca5a5;color:#991b1b;padding:0.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:0.875rem;">
    ✗ <?= htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
</div>
<?php endif; ?>

<form method="POST" action="/teachers/<?= $teacher['id'] ?>/update" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:1.25rem;">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">

    <!-- Professional Details -->
    <div style="background:#fff;border-radius:8px;border:1px solid #d1e8dc;padding:1.25rem;">
        <h2 style="font-size:0.95rem;font-weight:700;color:#087A48;margin-bottom:1rem;padding-bottom:0.5rem;border-bottom:1px solid #f0f0f0;">Professional Details</h2>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
            <div>
                <label style="font-size:0.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Employee Number</label>
                <input type="text" name="employee_number" value="<?= htmlspecialchars($teacher['employee_number']) ?>"
                    style="width:100%;padding:0.55rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;background:#f9f9f9;" readonly/>
            </div>
            <div>
                <label style="font-size:0.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Date of Joining</label>
                <input type="date" name="date_of_joining" value="<?= htmlspecialchars($teacher['date_of_joining'] ?? '') ?>"
                    style="width:100%;padding:0.55rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;"/>
            </div>
            <div>
                <label style="font-size:0.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Department</label>
                <select name="department_id" style="width:100%;padding:0.55rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;">
                    <option value="">No department</option>
                    <?php foreach (($departments ?? []) as $department): ?><option value="<?= (int)$department['id'] ?>" <?= (int)($teacher['department_id'] ?? 0) === (int)$department['id'] ? 'selected' : '' ?>><?= htmlspecialchars($department['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
                </select>
            </div>
            <div>
                <label style="font-size:0.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Specialization</label>
                <input type="text" name="specialization" value="<?= htmlspecialchars($teacher['specialization'] ?? '') ?>"
                    style="width:100%;padding:0.55rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;"/>
            </div>
            <div>
                <label style="font-size:0.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Qualification</label>
                <input type="text" name="qualification" value="<?= htmlspecialchars($teacher['qualification'] ?? '') ?>"
                    style="width:100%;padding:0.55rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;"/>
            </div>
            <div>
                <label style="font-size:0.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Years of Experience</label>
                <input type="number" name="experience_years" min="0" value="<?= htmlspecialchars($teacher['experience_years'] ?? '0') ?>"
                    style="width:100%;padding:0.55rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;"/>
            </div>
            <div>
                <label style="font-size:0.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Phone Number</label>
                <input type="text" name="phone_number" value="<?= htmlspecialchars($teacher['phone_number'] ?? '') ?>"
                    style="width:100%;padding:0.55rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;"/>
            </div>
            <div>
                <label style="font-size:0.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Office Number</label>
                <input type="text" name="office_number" value="<?= htmlspecialchars($teacher['office_number'] ?? '') ?>"
                    style="width:100%;padding:0.55rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;"/>
            </div>
            <div>
                <label style="font-size:0.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Teacher photo</label>
                <?php if (!empty($teacher['photo_path'])): ?><img src="<?= htmlspecialchars($teacher['photo_path'], ENT_QUOTES, 'UTF-8') ?>" alt="Current teacher photo" style="display:block;width:64px;height:64px;object-fit:cover;border-radius:50%;margin-bottom:.45rem;border:2px solid #d1e8dc;"><?php endif; ?>
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" style="width:100%;padding:.45rem;border:1px solid #ccc;border-radius:6px;font-size:.8rem;"/>
                <small style="display:block;margin-top:4px;color:#718078;font-size:.7rem;">JPG, PNG, or WebP, up to 3 MB. Upload a new photo to replace the current one.</small>
            </div>
        </div>
    </div>

    <!-- Actions -->
    <div style="display:flex;gap:0.75rem;justify-content:flex-end;">
        <a href="/teachers/<?= $teacher['id'] ?>" style="background:#f3f4f6;color:#444;padding:0.6rem 1.25rem;border-radius:7px;text-decoration:none;font-weight:600;font-size:0.875rem;">Cancel</a>
        <button type="submit" style="background:#087A48;color:#fff;padding:0.6rem 1.25rem;border:none;border-radius:7px;font-weight:600;cursor:pointer;font-size:0.875rem;">Save Changes</button>
    </div>
</form>

</div>
</div>
</div>

<?php
$content = ob_get_clean();
require BASE_PATH . '/views/layout/app.php';
?>
