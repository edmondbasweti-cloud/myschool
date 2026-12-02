<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
?>
<div class="page-wrap">
<div class="page-content">
<div style="max-width:800px;margin:0 auto;">

<!-- Header -->
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;">
    <div>
        <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;margin-bottom:2px;">Add Teacher</h1>
        <p style="font-size:0.8rem;color:#666;"><a href="/teachers" style="color:#087A48;text-decoration:none;">Teachers</a> / Add New</p>
    </div>
</div>

<?php if (isset($_SESSION['error_message'])): ?>
<div style="background:#fee2e2;border:1px solid #fca5a5;color:#991b1b;padding:0.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:0.875rem;">
    ✗ <?= htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
</div>
<?php endif; ?>

<form method="POST" action="/teachers" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:1.25rem;">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">

    <!-- Account Details -->
    <div style="background:#fff;border-radius:8px;border:1px solid #d1e8dc;padding:1.25rem;">
        <h2 style="font-size:0.95rem;font-weight:700;color:#087A48;margin-bottom:1rem;padding-bottom:0.5rem;border-bottom:1px solid #f0f0f0;">Account Details</h2>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
            <div>
                <label style="font-size:0.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">First Name *</label>
                <input type="text" name="first_name" required value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>"
                    style="width:100%;padding:0.55rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;"/>
            </div>
            <div>
                <label style="font-size:0.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Last Name *</label>
                <input type="text" name="last_name" required value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>"
                    style="width:100%;padding:0.55rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;"/>
            </div>
            <div>
                <label style="font-size:0.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Email *</label>
                <input type="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                    style="width:100%;padding:0.55rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;"/>
            </div>
            <div>
                <label style="font-size:0.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Password (8–128 characters) *</label>
                <input type="password" name="password" required minlength="8" maxlength="128"
                    style="width:100%;padding:0.55rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;"/>
            </div>
            <div>
                <label style="font-size:0.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Include in payroll *</label>
                <select name="include_in_payroll" required style="width:100%;padding:0.55rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;">
                    <option value="1" <?= ($_POST['include_in_payroll'] ?? '1') === '1' ? 'selected' : '' ?>>Yes</option>
                    <option value="0" <?= ($_POST['include_in_payroll'] ?? '1') === '0' ? 'selected' : '' ?>>No</option>
                </select>
            </div>
            <div>
                <label style="font-size:0.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Teacher photo</label>
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" style="width:100%;padding:.45rem;border:1px solid #ccc;border-radius:6px;font-size:.8rem;"/>
                <small style="display:block;margin-top:4px;color:#718078;font-size:.7rem;">JPG, PNG, or WebP, up to 3 MB.</small>
            </div>
        </div>
    </div>

    <!-- Professional Details -->
    <div style="background:#fff;border-radius:8px;border:1px solid #d1e8dc;padding:1.25rem;">
        <h2 style="font-size:0.95rem;font-weight:700;color:#087A48;margin-bottom:1rem;padding-bottom:0.5rem;border-bottom:1px solid #f0f0f0;">Professional Details</h2>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
            <div>
                <label style="font-size:0.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Employee Number *</label>
                <input type="text" name="employee_number" required value="<?= htmlspecialchars($_POST['employee_number'] ?? '') ?>"
                    style="width:100%;padding:0.55rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;"/>
            </div>
            <div>
                <label style="font-size:0.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Date of Joining</label>
                <input type="date" name="date_of_joining" value="<?= htmlspecialchars($_POST['date_of_joining'] ?? '') ?>"
                    style="width:100%;padding:0.55rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;"/>
            </div>
            <div>
                <label style="font-size:0.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Department</label>
                <select name="department_id" style="width:100%;padding:0.55rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;">
                    <option value="">Select department</option>
                    <?php foreach (($departments ?? []) as $department): ?><option value="<?= (int)$department['id'] ?>" <?= (int)($_POST['department_id'] ?? 0) === (int)$department['id'] ? 'selected' : '' ?>><?= htmlspecialchars($department['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
                </select>
            </div>
            <div>
                <label style="font-size:0.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Specialization</label>
                <input type="text" name="specialization" value="<?= htmlspecialchars($_POST['specialization'] ?? '') ?>"
                    style="width:100%;padding:0.55rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;"/>
            </div>
            <div>
                <label style="font-size:0.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Qualification</label>
                <input type="text" name="qualification" value="<?= htmlspecialchars($_POST['qualification'] ?? '') ?>"
                    style="width:100%;padding:0.55rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;"/>
            </div>
            <div>
                <label style="font-size:0.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Years of Experience</label>
                <input type="number" name="experience_years" min="0" value="<?= htmlspecialchars($_POST['experience_years'] ?? '0') ?>"
                    style="width:100%;padding:0.55rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;"/>
            </div>
            <div>
                <label style="font-size:0.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Phone Number</label>
                <input type="text" name="phone_number" value="<?= htmlspecialchars($_POST['phone_number'] ?? '') ?>"
                    style="width:100%;padding:0.55rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;"/>
            </div>
            <div>
                <label style="font-size:0.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Office Number</label>
                <input type="text" name="office_number" value="<?= htmlspecialchars($_POST['office_number'] ?? '') ?>"
                    style="width:100%;padding:0.55rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;"/>
            </div>
        </div>
    </div>

    <!-- Actions -->
    <div style="display:flex;gap:0.75rem;justify-content:flex-end;">
        <a href="/teachers" style="background:#f3f4f6;color:#444;padding:0.6rem 1.25rem;border-radius:7px;text-decoration:none;font-weight:600;font-size:0.875rem;">Cancel</a>
        <button type="submit" style="background:#087A48;color:#fff;padding:0.6rem 1.25rem;border:none;border-radius:7px;font-weight:600;cursor:pointer;font-size:0.875rem;">Save Teacher</button>
    </div>
</form>

</div>
</div>
</div>

<?php
$content = ob_get_clean();
require BASE_PATH . '/views/layout/app.php';
?>
