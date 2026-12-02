<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
?>
<div class="page-wrap">
<div class="page-content">
<div style="max-width:960px;margin:0 auto;">

<!-- Header -->
<div style="margin-bottom:1.25rem;">
    <a href="/students/<?= $student['id'] ?>" style="font-size:0.8rem;color:#087A48;text-decoration:none;font-weight:600;">← Back to Profile</a>
    <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;margin-top:0.4rem;">
        Edit: <?= htmlspecialchars($student['first_name'].' '.$student['last_name']) ?>
    </h1>
    <p style="font-size:0.8rem;color:#666;">Adm. No: <?= htmlspecialchars($student['admission_number']) ?></p>
</div>

<?php if (isset($_SESSION['error_message'])): ?>
<div style="background:#fee2e2;border:1px solid #fca5a5;color:#991b1b;padding:0.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:0.875rem;">
    ✗ <?= htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
</div>
<?php endif; ?>

<?php if (!empty($canResetStudentPassword) && !empty($student['portal_user_id'])): ?>
<form method="POST" action="/system/users/<?= (int)$student['portal_user_id'] ?>/student-default-password" style="margin-bottom:1rem;" onsubmit="return confirm('Issue a new one-time temporary password? It will be shown once.');">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
    <input type="hidden" name="return_to_student_id" value="<?= (int)$student['id'] ?>">
    <button type="submit" style="background:#fff7e6;color:#8a5a00;padding:0.55rem 0.85rem;border:1px solid #f2d59a;border-radius:6px;font-weight:600;cursor:pointer;font-size:0.82rem;">Issue student temporary password</button>
</form>
<?php elseif (!empty($canResetStudentPassword)): ?>
<p style="margin:0 0 1rem;color:#718078;font-size:0.8rem;">No student portal account is linked. Create a Student account under System → Users before resetting a password.</p>
<?php endif; ?>

<?php
$v = fn(?string $key) => htmlspecialchars($student[$key] ?? '');
$sec = fn(string $title) => "<div style='background:#fff;border-radius:8px;padding:1rem 1.25rem;margin-bottom:1.25rem;'><h2 style='font-size:0.95rem;font-weight:700;color:#087A48;margin-bottom:1rem;padding-bottom:0.5rem;border-bottom:1px solid #d1e8dc;'>{$title}</h2>";
$secEnd = "</div>";
$grid2 = "display:grid;grid-template-columns:repeat(2,1fr);gap:1rem;margin-bottom:1rem;";
$grid3 = "display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:1rem;";
$inp = fn(string $name, string $label, string $type='text', string $extra='') =>
    "<div><label style='font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;'>{$label}</label>
    <input type='{$type}' name='{$name}' value='".$v($name)."' {$extra} style='width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;box-sizing:border-box;'/></div>";
?>

<form method="POST" action="/students/<?= $student['id'] ?>" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">

<!-- Personal Information -->
<?= $sec('Personal Information') ?>
<div style="<?= $grid2 ?>">
    <div>
        <label style="font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Admission Number</label>
        <input type="text" value="<?= $v('admission_number') ?>" readonly
            style="width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;background:#f9f9f9;color:#666;"/>
    </div>
    <div>
        <label style="font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Gender</label>
        <select name="gender" style="width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;">
            <option value="">Select Gender</option>
            <?php foreach (['Male','Female'] as $g): ?>
            <option value="<?= $g ?>" <?= $student['gender'] === $g ? 'selected' : '' ?>><?= $g ?></option>
            <?php endforeach; ?>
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
    <?= $inp('nationality','Nationality') ?>
    <div>
        <label style="font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">New Photo (leave blank to keep current)</label>
        <div style="margin-bottom:6px;"><?php $studentAvatarStudent = $student; $studentAvatarStyle = 'width:50px;height:50px;border-radius:7px;object-fit:cover;border:1px solid #d1e8dc;'; require BASE_PATH . '/views/shared/student-avatar.php'; ?></div>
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
            <option value="<?= $g['id'] ?>" <?= $student['grade_id'] == $g['id'] ? 'selected' : '' ?>><?= htmlspecialchars($g['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label style="font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Stream *</label>
        <select name="stream_id" id="stream_id" required style="width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;">
            <option value="">Select Stream</option>
            <?php if (isset($streamsMap[$student['grade_id']])): foreach ($streamsMap[$student['grade_id']] as $s): ?>
            <option value="<?= $s['id'] ?>" <?= $student['stream_id'] == $s['id'] ? 'selected' : '' ?>><?= htmlspecialchars($s['name']) ?></option>
            <?php endforeach; endif; ?>
        </select>
    </div>
    <div>
        <label style="font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Status</label>
        <select name="status" style="width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;">
            <?php foreach (['Active','Inactive','Suspended','Transferred','Graduated'] as $st): ?>
            <option value="<?= $st ?>" <?= $student['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</div>
<?= $secEnd ?>

<!-- Home Address -->
<?= $sec('Home Address') ?>
<div style="margin-bottom:1rem;">
    <label style="font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Street / Village Address</label>
    <textarea name="home_address" rows="2" style="width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;resize:vertical;"><?= $v('home_address') ?></textarea>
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
    <?= $inp('guardian_relationship','Relationship') ?>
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
            <option value="<?= $bg ?>" <?= $student['blood_group'] === $bg ? 'selected' : '' ?>><?= $bg ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?= $inp('emergency_contact_name','Emergency Contact Name') ?>
    <?= $inp('emergency_contact_phone','Emergency Contact Phone','tel') ?>
</div>
<div style="<?= $grid2 ?>;margin-top:0;">
    <?= $inp('emergency_contact_relationship','Emergency Contact Relationship') ?>
    <div>
        <label style="font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">New Birth Certificate (leave blank to keep current)</label>
        <?php if ($student['birth_certificate_path']): ?>
        <div style="margin-bottom:6px;font-size:0.75rem;color:#087A48;">
            <a href="<?= $v('birth_certificate_path') ?>" target="_blank">View current document</a>
        </div>
        <?php endif; ?>
        <input type="file" name="birth_certificate" accept=".pdf,.doc,.docx,image/*" style="width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;"/>
    </div>
</div>
<div style="margin-bottom:1rem;">
    <label style="font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Known Allergies</label>
    <textarea name="allergies" rows="2" style="width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;resize:vertical;"><?= $v('allergies') ?></textarea>
</div>
<div>
    <label style="font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Medical Conditions</label>
    <textarea name="medical_conditions" rows="2" style="width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.875rem;resize:vertical;"><?= $v('medical_conditions') ?></textarea>
</div>
<?= $secEnd ?>

<!-- Actions -->
<div style="display:flex;gap:0.75rem;margin-bottom:2rem;flex-wrap:wrap;">
    <button type="submit" style="background:#087A48;color:#fff;padding:0.65rem 1.5rem;border:none;border-radius:7px;font-weight:700;cursor:pointer;font-size:0.9rem;">
        Update Student
    </button>
    <a href="/students/<?= $student['id'] ?>" style="background:#f3f4f6;color:#444;padding:0.65rem 1.5rem;border-radius:7px;text-decoration:none;font-weight:600;font-size:0.9rem;">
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
    const current = <?= (int)$student['stream_id'] ?>;
    sel.innerHTML = '<option value="">Select Stream</option>';
    (streamsMap[this.value] || []).forEach(s => {
        sel.innerHTML += `<option value="${s.id}" ${s.id == current ? 'selected' : ''}>${s.name}</option>`;
    });
});
</script>

<?php
$content = ob_get_clean();
require BASE_PATH . '/views/layout/app.php';
?>
