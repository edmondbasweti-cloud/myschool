<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$userName = htmlspecialchars($user['first_name'] ?? 'User');
$search = $_GET['search'] ?? '';
$page = (int)($_GET['page'] ?? 1);
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>
<style>
.system-users{--su-ink:#172a22;--su-muted:#718078;--su-line:#e2ebe5;--su-green:#087a48;--su-pale:#eef7f1;width:100%;max-width:none;margin:0;padding:10px 0 36px;color:var(--su-ink)}
.system-users *{box-sizing:border-box}
.system-users .su-header{display:flex;justify-content:space-between;align-items:center;gap:14px;margin:0}
.system-users .su-header h1{font-size:clamp(1.35rem,2.4vw,1.7rem)!important;font-weight:800!important;letter-spacing:-.04em;margin:0 0 3px!important;color:var(--su-ink)!important}
.system-users .su-header p{margin:0;color:var(--su-muted)!important;font-size:.9rem!important}
.system-users .su-print-heading{display:none}
.system-users .su-card{background:#fff;border:1px solid var(--su-line);border-radius:15px;box-shadow:0 5px 20px rgba(20,54,36,.045);margin-bottom:15px}
.system-users .su-controls{display:grid;gap:12px;padding:14px 16px}
.system-users .su-control-row{display:grid;grid-template-columns:minmax(260px,1fr) auto;gap:12px;align-items:end}
.system-users .su-search{min-width:0}
.system-users .su-search-form{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:9px;align-items:end}
.system-users .su-label{display:block;font-size:.78rem;font-weight:750;color:#35473d;margin-bottom:6px}
.system-users .su-input,.system-users input:not([type=hidden]),.system-users select{width:100%;min-height:41px;padding:9px 11px;border:1px solid #d5e1d9;border-radius:9px;background:#fff;color:var(--su-ink);font:inherit;font-size:.85rem;outline:none}
.system-users .su-input:focus,.system-users input:focus,.system-users select:focus{border-color:#47a373;box-shadow:0 0 0 3px rgba(8,122,72,.12)}
.system-users .su-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.system-users .su-btn{display:inline-flex;justify-content:center;align-items:center;min-height:39px;padding:9px 14px;border:1px solid var(--su-line);border-radius:9px;background:#fff;color:#405047;text-decoration:none;font:inherit;font-size:.82rem;font-weight:750;cursor:pointer;transition:background .15s,border-color .15s,transform .15s}
.system-users .su-btn:hover{background:#f6faf7;border-color:#b9cfc0;transform:translateY(-1px)}
.system-users .su-btn.primary{background:var(--su-green);border-color:var(--su-green);color:#fff}
.system-users .su-btn.primary:hover{background:#06673d}
.system-users .su-message{padding:11px 13px;border:1px solid #b9ddc7;border-radius:9px;background:#eff9f2;color:#17633f;font-size:.83rem}
.system-users .su-message.error{border-color:#f0c7c2;background:#fff4f2;color:#a33b32}
.system-users .su-create{min-width:145px}
.system-users .su-create summary,.system-users .su-row-actions summary{cursor:pointer;list-style:none;color:var(--su-green);font-size:.87rem;font-weight:800}
.system-users .su-create summary::-webkit-details-marker,.system-users .su-row-actions summary::-webkit-details-marker{display:none}
.system-users .su-create summary{display:flex;align-items:center;justify-content:center;min-height:39px;padding:8px 13px;border:1px solid #cfe3d5;border-radius:9px;background:#f2f8f4;white-space:nowrap}
.system-users .su-create summary:before{content:"+";margin-right:7px;font-size:1.05rem}
.system-users .su-create[open]{grid-column:1/-1;padding:12px;border:1px solid var(--su-line);border-radius:11px;background:#f8fbf9}
.system-users .su-create[open] summary{justify-content:flex-start;margin-bottom:12px}
.system-users .su-create-form{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:11px;align-items:end}
.system-users .su-create-form label,.system-users .su-row-form label{display:block;font-size:.75rem;font-weight:750;color:#405047}
.system-users .su-create-form input,.system-users .su-create-form select,.system-users .su-row-form input,.system-users .su-row-form select{display:block;margin-top:5px}
.system-users .su-help{width:100%;margin:0;color:var(--su-muted);font-size:.75rem;line-height:1.5}
.system-users .su-table-card{overflow:hidden}
.system-users .su-table-head{padding:17px 19px;border-bottom:1px solid var(--su-line);display:flex;justify-content:space-between;align-items:center;gap:10px}
.system-users .su-table-head h2{margin:0;color:var(--su-ink);font-size:1rem;font-weight:800}
.system-users .su-count{padding:5px 10px;border-radius:99px;background:var(--su-pale);color:var(--su-green);font-size:.75rem;font-weight:800}
.system-users .su-table-wrap{overflow-x:auto}
.system-users .su-table{width:100%;border-collapse:collapse;min-width:920px}
.system-users .su-table th{padding:11px 14px;background:#f7faf8;color:#637168;text-align:left;font-size:.68rem;font-weight:800;text-transform:uppercase;letter-spacing:.06em;white-space:nowrap}
.system-users .su-table td{padding:13px 14px;border-top:1px solid #edf2ee;font-size:.82rem;vertical-align:middle}
.system-users .su-table tbody tr:hover{background:#fbfdfb}
.system-users .su-name{font-weight:750;color:var(--su-ink)}
.system-users .su-secondary{display:block;margin-top:3px;color:var(--su-muted);font-size:.72rem}
.system-users .su-role,.system-users .su-status{display:inline-flex;padding:5px 9px;border-radius:99px;background:var(--su-pale);color:#17683f;font-size:.7rem;font-weight:800;white-space:nowrap}
.system-users .su-status.inactive{background:#f1f3f2;color:#66736b}
.system-users .su-row-actions{display:flex;gap:8px;align-items:flex-start;flex-wrap:wrap}
.system-users .su-row-actions details{position:relative}
.system-users .su-row-form{position:relative;z-index:5;right:0;top:0;width:min(330px,80vw);padding:14px;background:white;border:1px solid var(--su-line);border-radius:12px;box-shadow:0 14px 40px rgba(20,54,36,.12);text-align:left}
.system-users .su-row-form label+label{margin-top:9px}
.system-users .su-row-form .su-btn{margin-top:11px}
.system-users .su-deactivate{display:inline}
.system-users .su-pagination{padding:14px;display:flex;justify-content:center;gap:7px;flex-wrap:wrap}
.system-users .su-page{min-width:38px;min-height:37px;padding:8px 11px;border:1px solid var(--su-line);border-radius:8px;color:var(--su-green);text-decoration:none;font-size:.8rem;font-weight:750;text-align:center}
.system-users .su-page.active{background:var(--su-green);border-color:var(--su-green);color:#fff}
.system-users .su-empty{padding:38px!important;text-align:center;color:var(--su-muted)}
@media(max-width:680px){.system-users{padding-top:2px}.system-users .su-controls{gap:10px;padding:11px}.system-users .su-header{align-items:flex-start}.system-users .su-header p{font-size:.78rem!important}.system-users .su-control-row{grid-template-columns:1fr;gap:9px}.system-users .su-search-form{grid-template-columns:minmax(0,1fr) auto}.system-users .su-search-form .su-actions{display:flex}.system-users .su-create{min-width:0}.system-users .su-create summary{width:100%}.system-users .su-create-form{grid-template-columns:1fr}.system-users .su-table-head{padding:14px}.system-users .su-table td{padding:11px}.system-users .su-row-form{position:fixed;top:50%;left:50%;right:auto;transform:translate(-50%,-50%);width:min(92vw,390px);max-height:85vh;overflow:auto}}
@media print{
    @page{size:landscape;margin:12mm}
    .system-users{width:100%!important;max-width:none!important;margin:0!important;padding:0!important;color:#111!important}
    .system-users .su-controls,.system-users .su-pagination,.system-users .su-table-head,.system-users .su-row-actions{display:none!important}
    .system-users .su-print-heading{display:block!important;margin:0 0 10px;padding-bottom:8px;border-bottom:2px solid #087a48}
    .system-users .su-print-heading h1{margin:0;color:#111;font-size:16pt}
    .system-users .su-print-heading p{margin:4px 0 0;color:#444;font-size:8pt}
    .system-users .su-card,.system-users .su-table-card{margin:0;border:0;border-radius:0;box-shadow:none;overflow:visible}
    .system-users .su-table-wrap{overflow:visible}
    .system-users .su-table{width:100%;min-width:0!important;table-layout:auto}
    .system-users .su-table th,.system-users .su-table td{padding:5px 7px;border:1px solid #8a8a8a;color:#111;font-size:8pt}
    .system-users .su-table th{background:#e8e8e8!important;color:#111;letter-spacing:0;-webkit-print-color-adjust:exact;print-color-adjust:exact}
    .system-users .su-table th:last-child,.system-users .su-table td:last-child{display:none}
    .system-users .su-table thead{display:table-header-group}
    .system-users .su-table tr{break-inside:avoid}
    .system-users .su-name,.system-users .su-role,.system-users .su-status{color:#111!important}
    .system-users .su-role,.system-users .su-status{padding:0;background:transparent!important}
    .system-users .su-secondary{color:#444}
}
</style>
<div class="page-wrap">
<div class="page-content system-users" style="width:100%;">

<div class="su-card su-controls">
    <header class="su-header">
        <div>
            <h1>System Users</h1>
            <p>Manage system user accounts and permissions</p>
        </div>
        <button class="su-btn" type="button" onclick="window.print()">Print this page</button>
    </header>
    <?php if (!empty($userMessage)): ?>
        <div class="su-message<?= ($userMessage['type'] ?? '') === 'error' ? ' error' : '' ?>" role="<?= ($userMessage['type'] ?? '') === 'error' ? 'alert' : 'status' ?>"><?= $escape($userMessage['text'] ?? '') ?></div>
    <?php endif; ?>
    <div class="su-control-row">
        <div class="su-search">
            <form method="get" class="su-search-form">
                <div>
                    <label class="su-label" for="system-user-search">Search users</label>
                    <input class="su-input" id="system-user-search" type="text" name="search" placeholder="Name, email or admission number" value="<?= $escape($search) ?>">
                </div>
                <div class="su-actions">
                    <button class="su-btn primary" type="submit">Search</button>
                    <a class="su-btn" href="?page=1">Clear</a>
                </div>
            </form>
        </div>
        <?php if (!empty($canCreate)): ?>
        <details class="su-create">
            <summary>Add new user</summary>
            <form method="post" action="/system/users" class="su-create-form">
                <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>">
                <label>Role<select name="role_id" required data-new-user-role><?php foreach (($assignableRoles ?? []) as $role): ?><option value="<?= (int)$role['id'] ?>" data-role="<?= $escape(strtolower($role['name'])) ?>" <?= $role['name'] === 'Admin' ? 'selected' : '' ?>><?= $escape($role['name']) ?></option><?php endforeach; ?></select></label>
                <label data-standard-user-field>First name<input name="first_name" required maxlength="100" autocomplete="given-name"></label>
                <label data-standard-user-field>Last name<input name="last_name" required maxlength="100" autocomplete="family-name"></label>
                <label data-standard-user-field>Email<input type="email" name="email" required maxlength="255" autocomplete="email"></label>
                <label data-standard-user-field>Include in payroll<select name="include_in_payroll" required><option value="1" selected>Yes</option><option value="0">No</option></select></label>
                <label data-student-account-field hidden>Student record<select name="student_id" disabled><option value="">Select an active student</option><?php foreach (($availableStudents ?? []) as $student): ?><option value="<?= (int)$student['id'] ?>"><?= $escape($student['admission_number'].' · '.$student['first_name'].' '.$student['last_name']) ?></option><?php endforeach; ?></select></label>
                <label data-standard-user-field>Password (8–128 characters)<input type="password" name="password" required minlength="8" maxlength="128" autocomplete="new-password"></label>
                <label data-standard-user-field>Confirm password<input type="password" name="password_confirmation" required minlength="8" maxlength="128" autocomplete="new-password"></label>
                <button class="su-btn primary" type="submit">Create user</button>
            </form>
            <p class="su-help">New students receive a linked portal account automatically when admitted. Use the Student role here to link an existing student record; student accounts use the admission number and a unique one-time temporary password shown after creation or reset. Students must change it at first sign-in. Teachers receive a login account when their teacher profile is created. Other user roles use email and a password of 8 to 128 characters. The Admin role can manage Finance and approve another user’s transactions; self-approval remains blocked.</p>
            <?php if (empty($availableStudents)): ?><p class="su-help">There are no active student records without portal accounts available to link.</p><?php endif; ?>
        </details>
        <?php endif; ?>
    </div>
</div>

<!-- Users Table -->
<div class="su-card su-table-card">
    <div class="su-print-heading">
        <h1>System User Directory</h1>
        <p><?= count($users) ?> user(s) on page <?= (int)$page ?> · Printed <?= $escape(date('d M Y, H:i')) ?></p>
    </div>
    <div class="su-table-head">
        <h2>System users</h2>
        <span class="su-count"><?= (int)($total ?? 0) ?> total</span>
    </div>
    <div class="su-table-wrap">
        <table class="su-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email / student login</th>
                    <th>Role</th>
                    <th>Payroll</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!empty($users)): foreach ($users as $u): ?>
                <tr>
                    <td><span class="su-name"><?= $escape($u['first_name'].' '.$u['last_name']) ?></span></td>
                    <td><?php if (strtolower((string)($u['role_name'] ?? '')) === 'student' && !empty($u['linked_student_admission'])): ?><strong><?= $escape($u['linked_student_admission']) ?></strong><span class="su-secondary">Student admission-number login</span><?php else: ?><?= $escape($u['email']) ?><?php endif; ?></td>
                    <td><span class="su-role"><?= $escape($u['role_name'] ?? 'N/A') ?></span></td>
                    <td><?= !empty($u['include_in_payroll']) ? 'Yes' : 'No' ?></td>
                    <td><span class="su-status<?= $u['is_active'] ? '' : ' inactive' ?>"><?= $u['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                    <td><?= $escape(date('d M Y', strtotime($u['created_at']))) ?></td>
                    <td>
                        <div class="su-row-actions">
                        <?php if (!empty($canEditUsers)): ?>
                        <details><summary>Edit</summary>
                            <form method="post" action="/system/users/<?= (int)$u['id'] ?>/update" class="su-row-form">
                                <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>">
                                <label>First name<input name="first_name" value="<?= $escape($u['first_name']) ?>" required maxlength="100"></label>
                                <label>Last name<input name="last_name" value="<?= $escape($u['last_name']) ?>" required maxlength="100"></label>
                                <label>Email<input type="email" name="email" value="<?= $escape($u['email']) ?>" required maxlength="255"></label>
                                <label>Role<select name="role_id" required><?php foreach ($assignableRoles as $role): ?><option value="<?= (int)$role['id'] ?>" <?= (int)$role['id'] === (int)$u['role_id'] ? 'selected' : '' ?>><?= $escape($role['name']) ?></option><?php endforeach; ?></select></label>
                                <label>Include in payroll<select name="include_in_payroll" required><option value="1" <?= !empty($u['include_in_payroll']) ? 'selected' : '' ?>>Yes</option><option value="0" <?= empty($u['include_in_payroll']) ? 'selected' : '' ?>>No</option></select></label>
                                <label>Student record (required for Student role)<select name="student_id"><option value="">Not linked</option><?php foreach ($students as $student): ?><option value="<?= (int)$student['id'] ?>" <?= (int)($u['linked_student_id'] ?? 0) === (int)$student['id'] ? 'selected' : '' ?>><?= $escape($student['admission_number'].' · '.$student['first_name'].' '.$student['last_name']) ?></option><?php endforeach; ?></select></label>
                                <button class="su-btn primary" type="submit">Save user</button>
                            </form>
                        </details>
                        <?php endif; ?>
                        <?php if (!empty($canEditUsers) && (int)$u['id'] !== (int)($user['id'] ?? 0)
                            && (!in_array(strtolower((string)($u['role_name'] ?? '')), ['superadmin', 'super admin'], true) || !empty($canAssignSuperAdmin))): ?>
                        <?php if (strtolower((string)($u['role_name'] ?? '')) === 'student' && !empty($u['linked_student_admission'])): ?>
                        <form class="su-deactivate" method="post" action="/system/users/<?= (int)$u['id'] ?>/student-default-password" onsubmit="return confirm('Issue a new one-time temporary password? It will be shown once.');">
                            <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>"><button class="su-btn" type="submit">Issue temporary password</button>
                        </form>
                        <?php endif; ?>
                        <?php endif; ?>
                        <?php if (!empty($canDeactivateUsers) && (int)$u['is_active'] === 1): ?>
                        <form class="su-deactivate" method="post" action="/system/users/<?= (int)$u['id'] ?>/deactivate" onsubmit="return confirm('Deactivate this account?')">
                            <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>"><button class="su-btn" type="submit">Deactivate</button>
                        </form>
                        <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="7" class="su-empty">No users found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Pagination -->
<?php if (($totalPages ?? 0) > 1): ?>
<div class="su-card su-pagination">
    <?php 
    $p = $page ?? 1;
    $tp = $totalPages ?? 1;
    if ($p > 1): ?>
    <a class="su-page" href="?search=<?= urlencode($search) ?>&page=<?= $p - 1 ?>">← Previous</a>
    <?php endif;
    for ($i = max(1, $p - 1); $i <= min($tp, $p + 1); $i++):
        $active = $i == $p ? ' active' : '';
    ?>
    <a class="su-page<?= $active ?>" href="?search=<?= urlencode($search) ?>&page=<?= $i ?>"><?= $i ?></a>
    <?php endfor;
    if ($p < $tp): ?>
    <a class="su-page" href="?search=<?= urlencode($search) ?>&page=<?= $p + 1 ?>">Next →</a>
    <?php endif; ?>
</div>
<?php endif; ?>

</div>
</div>

<script>
(() => {
    const form = document.querySelector('.su-create-form');
    const roleSelect = form && form.querySelector('[data-new-user-role]');
    if (!form || !roleSelect) return;
    const updateStudentFields = () => {
        const studentRole = roleSelect.selectedOptions[0]?.dataset.role === 'student';
        form.querySelectorAll('[data-standard-user-field]').forEach(field => {
            field.hidden = studentRole;
            field.querySelectorAll('input, select').forEach(input => {
                input.disabled = studentRole;
                input.required = !studentRole;
            });
        });
        const studentField = form.querySelector('[data-student-account-field]');
        studentField.hidden = !studentRole;
        const studentSelect = studentField.querySelector('select');
        studentSelect.disabled = !studentRole;
        studentSelect.required = studentRole;
    };
    roleSelect.addEventListener('change', updateStudentFields);
    updateStudentFields();
})();
</script>

<?php
$content = ob_get_clean();
require BASE_PATH . '/views/layout/app.php';
?>
