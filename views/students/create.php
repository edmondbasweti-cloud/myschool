<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
?>
<div class="page-wrap">
<div class="page-content">
<div style="max-width:960px;margin:0 auto;">

<!-- Header -->
<div style="margin-bottom:1.25rem;">
    <a href="/students" style="font-size:0.8rem;color:#087A48;text-decoration:none;font-weight:600;">← Back to Students</a>
    <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;margin-top:0.4rem;">Add New Student</h1>
</div>

<?php if (isset($_SESSION['error_message'])): ?>
<div style="background:#fee2e2;border:1px solid #fca5a5;color:#991b1b;padding:0.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:0.875rem;">
    ✗ <?= htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
</div>
<?php endif; ?>

<form method="POST" action="/students" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
<?php
$sec = fn(string $title) => "<div style='background:#f0faf5;border-radius:8px;padding:1rem 1.25rem;margin-bottom:1.25rem;'><h2 style='font-size:0.95rem;font-weight:700;color:#087A48;margin-bottom:1rem;padding-bottom:0.5rem;border-bottom:1px solid #d1e8dc;'>{$title}</h2>";
$secEnd = "</div>";
$inp = fn(string $name, string $label, string $type='text', string $extra='', string $val='') =>
    "<div><label style='font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;'>{$label}</label>
    <input type='{$type}' name='{$name}' value='{$val}' {$extra} style='width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;box-sizing:border-box;'/></div>";
$grid2 = "display:grid;grid-template-columns:repeat(2,1fr);gap:1rem;margin-bottom:1rem;";
$grid3 = "display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:1rem;";
?>

<!-- Personal Information -->
<?= $sec('Personal Information') ?>
<div style="<?= $grid2 ?>">
    <div>
        <label style="font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Admission Number</label>
        <input type="text" name="admission_number" value="<?= htmlspecialchars($nextAdmissionNumber) ?>" readonly
            style="width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;background:#f9f9f9;color:#666;"/>
        <small style="font-size:0.7rem;color:#888;">Auto-generated</small>
    </div>
    <div>
        <label style="font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Gender</label>
        <select name="gender" style="width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;">
            <option value="">Select Gender</option>
            <option value="Male">Male</option>
            <option value="Female">Female</option>
        </select>
    </div>
</div>
<div style="<?= $grid3 ?>">
    <?= $inp('first_name','First Name *','text','required') ?>
    <?= $inp('middle_name','Middle Name') ?>
    <?= $inp('last_name','Last Name *','text','required') ?>
</div>
<div style="<?= $grid3 ?>">
    <?= $inp('date_of_birth','Date of Birth','date') ?>
    <?= $inp('place_of_birth','Place of Birth') ?>
    <?= $inp('national_id_number','National ID / Birth Cert No.') ?>
</div>
<div style="<?= $grid2 ?>">
    <?= $inp('nationality','Nationality','text','','Kenyan') ?>
    <div>
        <label style="font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Student Photo</label>
        <input type="file" name="photo" accept="image/*" style="width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;"/>
    </div>
</div>
<?= $secEnd ?>

<!-- Enrollment -->
<?= $sec('Enrollment Details') ?>
<div style="<?= $grid3 ?>">
    <div>
        <label style="font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Grade *</label>
        <select name="grade_id" id="grade_id" required style="width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;">
            <option value="">Select Grade</option>
            <?php foreach ($grades as $g): ?>
            <option value="<?= $g['id'] ?>"><?= htmlspecialchars($g['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label style="font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Stream *</label>
        <select name="stream_id" id="stream_id" required style="width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;">
            <option value="">Select Stream</option>
        </select>
    </div>
    <?= $inp('admission_date','Admission Date *','date','required value="'.date('Y-m-d').'"') ?>
</div>
<div style="<?= $grid2 ?>">
    <div>
        <label style="font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Status</label>
        <select name="status" style="width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;">
            <option value="Active" selected>Active</option>
            <option value="Inactive">Inactive</option>
            <option value="Suspended">Suspended</option>
        </select>
    </div>
</div>
<?= $secEnd ?>

<!-- Home Address -->
<?= $sec('Home Address') ?>
<div style="margin-bottom:1rem;">
    <label style="font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Street / Village Address</label>
    <textarea name="home_address" rows="2" style="width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;resize:vertical;"></textarea>
</div>
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;">
    <?= $inp('city','City / Town') ?>
    <?= $inp('county','County') ?>
    <?= $inp('postal_code','Postal Code') ?>
</div>
<?= $secEnd ?>

<!-- Father -->
<?= $sec("Father's Information") ?>
<div style="<?= $grid3 ?>">
    <?= $inp('father_name',"Father's Full Name") ?>
    <?= $inp('father_phone','Phone Number','tel') ?>
    <?= $inp('father_email','Email Address','email') ?>
</div>
<?= $secEnd ?>

<!-- Mother -->
<?= $sec("Mother's Information") ?>
<div style="<?= $grid3 ?>">
    <?= $inp('mother_name',"Mother's Full Name") ?>
    <?= $inp('mother_phone','Phone Number','tel') ?>
    <?= $inp('mother_email','Email Address','email') ?>
</div>
<?= $secEnd ?>

<!-- Guardian -->
<?= $sec('Guardian Information (Optional)') ?>
<div style="<?= $grid3 ?>">
    <?= $inp('guardian_name','Guardian Name') ?>
    <?= $inp('guardian_relationship','Relationship','text','placeholder="e.g. Uncle, Grandparent"') ?>
    <?= $inp('guardian_phone','Phone Number','tel') ?>
</div>
<div style="<?= $grid2 ?>">
    <?= $inp('guardian_email','Email Address','email') ?>
    <?= $inp('guardian_address','Guardian Address') ?>
</div>
<?= $secEnd ?>

<!-- Health -->
<?= $sec('Health Information (Optional)') ?>
<div style="<?= $grid3 ?>">
    <div>
        <label style="font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Blood Group</label>
        <select name="blood_group" style="width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;">
            <option value="">Select</option>
            <?php foreach (['O+','O-','A+','A-','B+','B-','AB+','AB-'] as $bg): ?>
            <option value="<?= $bg ?>"><?= $bg ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?= $inp('emergency_contact_name','Emergency Contact Name') ?>
    <?= $inp('emergency_contact_phone','Emergency Contact Phone','tel') ?>
</div>
<div style="<?= $grid2 ?>;margin-top:0;">
    <?= $inp('emergency_contact_relationship','Emergency Contact Relationship') ?>
    <div>
        <label style="font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Birth Certificate (PDF/Image)</label>
        <input type="file" name="birth_certificate" accept=".pdf,.doc,.docx,image/*" style="width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;"/>
    </div>
</div>
<div style="margin-bottom:1rem;">
    <label style="font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Known Allergies</label>
    <textarea name="allergies" rows="2" placeholder="List any known allergies..." style="width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;resize:vertical;"></textarea>
</div>
<div>
    <label style="font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Medical Conditions</label>
    <textarea name="medical_conditions" rows="2" placeholder="Any medical conditions to be aware of..." style="width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;resize:vertical;"></textarea>
</div>
<?= $secEnd ?>

<!-- Actions -->
<div style="display:flex;gap:0.75rem;margin-bottom:2rem;flex-wrap:wrap;">
    <button type="submit" style="background:#087A48;color:#fff;padding:0.65rem 1.5rem;border:none;border-radius:7px;font-weight:700;cursor:pointer;font-size:0.9rem;">
        Save Student
    </button>
    <a href="/students" style="background:#f3f4f6;color:#444;padding:0.65rem 1.5rem;border-radius:7px;text-decoration:none;font-weight:600;font-size:0.9rem;">
        Cancel
    </a>
</div>

</form>
</div>
</div>
</div>

<script>
const streamsMap = <?= json_encode($streamsMap) ?>;
document.getElementById('grade_id').addEventListener('change', function() {
    const sel = document.getElementById('stream_id');
    sel.innerHTML = '<option value="">Select Stream</option>';
    (streamsMap[this.value] || []).forEach(s => {
        sel.innerHTML += `<option value="${s.id}">${s.name}</option>`;
    });
});
</script>

<?php
$content = ob_get_clean();
require BASE_PATH . '/views/layout/app.php';
?>
