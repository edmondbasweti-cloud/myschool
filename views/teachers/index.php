<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
?>
<style>
    @media screen{
        .page-wrap,.page-content{width:100%!important;max-width:none!important}
        .page-content{padding:.65rem .85rem!important}
        .teachers-table-card,.teachers-table-scroll,.teachers-table{width:100%!important;max-width:none!important}
        .teachers-table{min-width:0!important;table-layout:fixed}
        .teachers-table th,.teachers-table td{overflow-wrap:anywhere}
        .teachers-table th:first-child,.teachers-table td:first-child{width:46px;text-align:center}
        .teachers-table th:nth-child(2),.teachers-table td:nth-child(2){width:11%}
        .teachers-table th:nth-child(3),.teachers-table td:nth-child(3){width:20%}
        .teachers-table th:nth-child(9),.teachers-table td:nth-child(9){width:118px;text-align:center}
    }
    @media screen and (max-width:900px){
        .page-content{padding:.45rem!important}
        .teachers-table-scroll{overflow:visible!important}
        .teachers-table{display:block;min-width:0!important}
        .teachers-table thead{display:none}
        .teachers-table tbody{display:grid;gap:.55rem;padding:.5rem}
        .teachers-table tbody tr{display:grid;grid-template-columns:32px minmax(0,1fr) auto;gap:.35rem .55rem;padding:.55rem .65rem;border:1px solid #dce9e0;border-radius:8px;background:#fff}
        .teachers-table tbody tr td{display:block!important;width:auto!important;min-width:0;padding:.25rem!important;border:0!important;font-size:.76rem!important;white-space:normal!important}
        .teachers-table tbody tr td:first-child{grid-column:1;grid-row:1;align-self:center;padding:.1rem!important;font-weight:800;color:#087a48;text-align:center}
        .teachers-table tbody tr td:nth-child(2){display:none!important}
        .teachers-table tbody tr td:nth-child(3){grid-column:2/4;grid-row:1;padding:.1rem!important}
        .teachers-table tbody tr td:nth-child(4){grid-column:1/3}
        .teachers-table tbody tr td:nth-child(5){grid-column:3}
        .teachers-table tbody tr td:nth-child(6){grid-column:1/3}
        .teachers-table tbody tr td:nth-child(7),.teachers-table tbody tr td:nth-child(8){grid-column:auto}
        .teachers-table tbody tr td:nth-child(9){grid-column:1/4;text-align:right!important;border-top:1px solid #edf1ee!important;padding-top:.45rem!important}
        .teachers-table tbody tr td:nth-child(4)::before,.teachers-table tbody tr td:nth-child(5)::before,.teachers-table tbody tr td:nth-child(6)::before,.teachers-table tbody tr td:nth-child(7)::before,.teachers-table tbody tr td:nth-child(8)::before{content:attr(data-label);display:block;margin-bottom:.12rem;font-size:.59rem;font-weight:700;color:#78877e;text-transform:uppercase}
    }
    .teacher-row-actions{display:inline-block;text-align:left}
    .teacher-row-actions>summary{list-style:none;display:inline-flex;align-items:center;justify-content:center;min-height:30px;padding:.3rem .6rem;border:1px solid #d1e8dc;border-radius:6px;background:#f7faf8;color:#315340;font-size:.72rem;font-weight:700;cursor:pointer;white-space:nowrap}
    .teacher-row-actions>summary::-webkit-details-marker{display:none}
    .teacher-row-actions[open]>summary{background:#eaf6ee;color:#087a48}
    .teacher-row-actions-panel{position:fixed;top:0;left:0;z-index:1000;display:grid;gap:.5rem;width:260px;max-width:calc(100vw - 24px);max-height:calc(100vh - 24px);overflow-y:auto;box-sizing:border-box;padding:.65rem;background:#fff;border:1px solid #d1e8dc;border-radius:8px;box-shadow:0 4px 14px rgba(20,50,35,.08);visibility:hidden}
    .teacher-row-action-links{display:flex;gap:.75rem;padding-bottom:.45rem;border-bottom:1px solid #edf1ee}
    .teacher-row-action-links a{color:#087a48;font-size:.74rem;font-weight:700;text-decoration:none}
    .teacher-row-action-links a:hover{text-decoration:underline}
    .teacher-password-form{display:grid;gap:.4rem}
    .teacher-password-details{padding:.35rem 0;border-bottom:1px solid #edf1ee}
    .teacher-password-details>summary{color:#087a48;font-size:.74rem;font-weight:700;cursor:pointer;list-style:none}
    .teacher-password-details>summary::-webkit-details-marker{display:none}
    .teacher-password-details>summary:before{content:'+';display:inline-block;width:1.1rem;color:#6c7d72;font-size:.95rem}
    .teacher-password-details[open]>summary:before{content:'−'}
    .teacher-password-details .teacher-password-form{margin-top:.55rem}
    .teacher-password-form label{display:grid;gap:.2rem;color:#43564a;font-size:.68rem;font-weight:700}
    .teacher-password-form input{width:100%;min-height:32px;padding:.35rem .45rem;border:1px solid #ccd9d0;border-radius:5px;font:inherit}
    .teacher-password-form button{min-height:32px;padding:.35rem .55rem;border:0;border-radius:5px;background:#087a48;color:#fff;font-size:.72rem;font-weight:700;cursor:pointer}
    .teacher-delete-form{padding-top:.4rem;border-top:1px solid #edf1ee}
    .teacher-delete-form button{padding:0;border:0;background:none;color:#b42318;font-size:.72rem;font-weight:700;text-decoration:underline;cursor:pointer}
    @media print {
        .teachers-actions, .teacher-stats, .teacher-search, .teacher-action-column { display:none !important; }
        .teachers-heading { margin:0 0 10px !important; }
        .teachers-heading h1 { color:#111 !important; font-size:16pt !important; }
        .teachers-heading p { color:#333 !important; }
        .teachers-table-card { border:0 !important; overflow:visible !important; }
        .teachers-table-scroll { overflow:visible !important; }
        .teachers-table { min-width:0 !important; width:100% !important; }
        .teachers-table th,.teachers-table td { padding:6px !important; border:1px solid #777 !important; color:#111 !important; font-size:9pt !important; }
        .teachers-table thead tr { background:#eee !important; }
        .teachers-table tbody tr { break-inside:avoid; }
    }
</style>
<div class="page-wrap">
<div class="page-content">
<div style="width:100%;">

<?php if (isset($_SESSION['success_message'])): ?>
<div style="background:#d1fae5;border:1px solid #6ee7b7;color:#065f46;padding:0.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:0.875rem;">
    ✓ <?= htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
</div>
<?php endif; ?>
<?php if (isset($_SESSION['error_message'])): ?>
<div style="background:#fee2e2;border:1px solid #fca5a5;color:#991b1b;padding:0.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:0.875rem;">
    ✗ <?= htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
</div>
<?php endif; ?>

<!-- Header -->
<div class="teachers-heading" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;flex-wrap:wrap;gap:0.75rem;">
    <div>
        <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;margin-bottom:2px;">Teachers</h1>
        <p style="font-size:0.8rem;color:#666;">Manage all teaching staff</p>
    </div>
    <div class="teachers-actions" style="display:flex;gap:.5rem;flex-wrap:wrap;">
    <button type="button" onclick="window.print()" style="background:#fff;color:#087A48;padding:0.55rem 1.1rem;border:1px solid #087A48;border-radius:7px;font-weight:600;font-size:0.875rem;cursor:pointer;">Print Teacher List</button>
    <a href="/teachers/duty-roster" style="background:#e8f4ec;color:#087A48;padding:0.55rem 1.1rem;border:1px solid #cfe5d6;border-radius:7px;text-decoration:none;font-weight:700;font-size:0.875rem;display:flex;align-items:center;">Teachers Duty Roster</a>
    <a href="/teachers/create" style="background:#087A48;color:#fff;padding:0.55rem 1.1rem;border-radius:7px;text-decoration:none;font-weight:600;font-size:0.875rem;display:flex;align-items:center;gap:0.4rem;">
        <svg style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        Add Teacher
    </a>
    </div>
</div>

<!-- Stats -->
<div class="teacher-stats" style="display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:1.25rem;">
    <div style="background:#fff;border-radius:8px;padding:1rem 1.25rem;border:1px solid #d1e8dc;">
        <p style="font-size:0.75rem;color:#666;margin-bottom:4px;">Total Teachers</p>
        <p style="font-size:1.75rem;font-weight:700;color:#087A48;"><?= count(array_filter($teachers, fn($t) => !empty($t['is_active']))) ?></p>
    </div>
    <div style="background:#fff;border-radius:8px;padding:1rem 1.25rem;border:1px solid #d1e8dc;">
        <p style="font-size:0.75rem;color:#666;margin-bottom:4px;">Form Teachers</p>
        <p style="font-size:1.75rem;font-weight:700;color:#059669;"><?= count(array_filter($teachers, fn($t) => $t['is_form_teacher'])) ?></p>
    </div>
    <div style="background:#fff;border-radius:8px;padding:1rem 1.25rem;border:1px solid #d1e8dc;">
        <p style="font-size:0.75rem;color:#666;margin-bottom:4px;">Departments</p>
        <p style="font-size:1.75rem;font-weight:700;color:#1d4ed8;"><?= count(array_unique(array_filter(array_column($teachers, 'department')))) ?></p>
    </div>
</div>

<!-- Search and filters -->
<div class="teacher-search" style="background:#fff;border-radius:8px;padding:1rem;border:1px solid #d1e8dc;margin-bottom:1.25rem;">
    <div style="display:flex;flex-wrap:wrap;gap:0.75rem;align-items:flex-end;">
        <div style="flex:1;min-width:220px;">
            <label style="font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Search</label>
            <input id="teacherSearch" type="search" placeholder="Name, employee number, email, phone..." autocomplete="off"
                style="width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.85rem;"/>
        </div>
        <label style="min-width:160px;font-size:0.75rem;font-weight:600;color:#444;">Department
            <select id="teacherDepartmentFilter" style="display:block;width:100%;margin-top:4px;padding:0.52rem 0.65rem;border:1px solid #ccc;border-radius:6px;background:#fff;">
                <option value="">All departments</option>
                <?php foreach (array_unique(array_filter(array_map(static fn($t) => trim((string)($t['department'] ?? '')), $teachers))) as $department): ?>
                <option value="<?= htmlspecialchars(strtolower($department), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($department, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label style="min-width:140px;font-size:0.75rem;font-weight:600;color:#444;">Status
            <select id="teacherStatusFilter" style="display:block;width:100%;margin-top:4px;padding:0.52rem 0.65rem;border:1px solid #ccc;border-radius:6px;background:#fff;">
                <option value="">All statuses</option>
                <option value="1">Active</option>
                <option value="0">Inactive</option>
            </select>
        </label>
        <div>
            <button id="clearTeacherFilters" type="button" style="background:#f3f4f6;color:#444;padding:0.55rem 1rem;border:0;border-radius:6px;font-size:0.85rem;text-decoration:none;font-weight:600;cursor:pointer;">Clear filters</button>
        </div>
    </div>
    <p id="teacherResultCount" role="status" style="font-size:.75rem;color:#718078;margin:.65rem 0 0;"></p>
</div>

<!-- Table -->
<div class="teachers-table-card" style="background:#fff;border-radius:8px;border:1px solid #d1e8dc;overflow:hidden;">
    <div class="teachers-table-scroll" style="overflow-x:auto;">
    <table class="teachers-table" style="width:100%;border-collapse:collapse;min-width:600px;">
        <thead>
            <tr style="background:#f0faf5;border-bottom:2px solid #d1e8dc;">
                <th style="width:46px;padding:0.75rem .5rem;text-align:center;font-size:0.75rem;font-weight:700;color:#087A48;text-transform:uppercase;letter-spacing:0.04em;">#</th>
                <th style="padding:0.75rem 1rem;text-align:left;font-size:0.75rem;font-weight:700;color:#087A48;text-transform:uppercase;letter-spacing:0.04em;">Emp. No.</th>
                <th style="padding:0.75rem 1rem;text-align:left;font-size:0.75rem;font-weight:700;color:#087A48;text-transform:uppercase;letter-spacing:0.04em;">Teacher</th>
                <th style="padding:0.75rem 1rem;text-align:left;font-size:0.75rem;font-weight:700;color:#087A48;text-transform:uppercase;letter-spacing:0.04em;">Department</th>
                <th style="padding:0.75rem 1rem;text-align:left;font-size:0.75rem;font-weight:700;color:#087A48;text-transform:uppercase;letter-spacing:0.04em;">Specialization</th>
                <th style="padding:0.75rem 1rem;text-align:left;font-size:0.75rem;font-weight:700;color:#087A48;text-transform:uppercase;letter-spacing:0.04em;">Phone</th>
                <th style="padding:0.75rem 1rem;text-align:left;font-size:0.75rem;font-weight:700;color:#087A48;text-transform:uppercase;letter-spacing:0.04em;">Form Teacher</th>
                <th style="padding:0.75rem 1rem;text-align:left;font-size:0.75rem;font-weight:700;color:#087A48;text-transform:uppercase;letter-spacing:0.04em;">Status</th>
                <th class="teacher-action-column" style="padding:0.75rem 1rem;text-align:center;font-size:0.75rem;font-weight:700;color:#087A48;text-transform:uppercase;letter-spacing:0.04em;">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($teachers)): ?>
            <tr><td colspan="9" style="padding:3rem;text-align:center;color:#888;font-size:0.9rem;">
                No teachers found. <a href="/teachers/create" style="color:#087A48;font-weight:600;">Add one now →</a>
            </td></tr>
        <?php else: foreach ($teachers as $index => $t): ?>
            <?php $teacherSearchText = strtolower(implode(' ', array_map(static fn($value) => (string)($value ?? ''), [$t['employee_number'] ?? '', $t['first_name'] ?? '', $t['last_name'] ?? '', $t['email'] ?? '', $t['department'] ?? '', $t['specialization'] ?? '', $t['phone_number'] ?? '']))); ?>
            <tr data-teacher-row data-search="<?= htmlspecialchars($teacherSearchText, ENT_QUOTES, 'UTF-8') ?>"
                data-department="<?= htmlspecialchars(strtolower(trim((string)($t['department'] ?? ''))), ENT_QUOTES, 'UTF-8') ?>"
                data-status="<?= !empty($t['is_active']) ? '1' : '0' ?>"
                style="border-bottom:1px solid #f0f0f0;" onmouseover="this.style.background='#f9fffe'" onmouseout="this.style.background=''">
                <td style="padding:0.75rem .5rem;text-align:center;font-size:0.85rem;font-weight:700;color:#087A48;"><?= $index + 1 ?></td>
                <td style="padding:0.75rem 1rem;font-size:0.85rem;font-weight:600;color:#087A48;"><?= htmlspecialchars($t['employee_number']) ?></td>
                <td style="padding:0.75rem 1rem;">
                    <div style="display:flex;align-items:center;gap:0.6rem;">
                        <div style="width:32px;height:32px;border-radius:50%;background:#e6f4ee;display:flex;align-items:center;justify-content:center;font-size:0.75rem;font-weight:700;color:#087A48;flex-shrink:0;">
                            <?= strtoupper(substr($t['first_name'],0,1).substr($t['last_name'],0,1)) ?>
                        </div>
                        <div>
                            <div style="font-size:0.875rem;font-weight:600;color:#1a1a1a;"><?= htmlspecialchars($t['first_name'].' '.$t['last_name']) ?></div>
                            <div style="font-size:0.75rem;color:#888;"><?= htmlspecialchars($t['email']) ?></div>
                        </div>
                    </div>
                </td>
                <td data-label="Department" style="padding:0.75rem 1rem;font-size:0.85rem;color:#444;"><?= htmlspecialchars($t['department'] ?? '—') ?></td>
                <td data-label="Specialization" style="padding:0.75rem 1rem;font-size:0.85rem;color:#444;"><?= htmlspecialchars($t['specialization'] ?? '—') ?></td>
                <td data-label="Phone" style="padding:0.75rem 1rem;font-size:0.85rem;color:#666;"><?= htmlspecialchars($t['phone_number'] ?? '—') ?></td>
                <td data-label="Form Teacher" style="padding:0.75rem 1rem;">
                    <?php if ($t['is_form_teacher']): ?>
                    <span style="background:#d1fae5;color:#065f46;padding:3px 10px;border-radius:20px;font-size:0.75rem;font-weight:600;">Yes</span>
                    <?php else: ?>
                    <span style="background:#f3f4f6;color:#6b7280;padding:3px 10px;border-radius:20px;font-size:0.75rem;font-weight:600;">No</span>
                    <?php endif; ?>
                </td>
                <td data-label="Status" style="padding:0.75rem 1rem;">
                    <span style="background:<?= !empty($t['is_active']) ? '#d1fae5' : '#f3f4f6' ?>;color:<?= !empty($t['is_active']) ? '#065f46' : '#6b7280' ?>;padding:3px 10px;border-radius:20px;font-size:0.75rem;font-weight:600;">
                        <?= !empty($t['is_active']) ? 'Active' : 'Inactive' ?>
                    </span>
                </td>
                <td class="teacher-action-column" style="padding:0.75rem 1rem;text-align:center;">
                    <details class="teacher-row-actions">
                        <summary aria-label="Actions for <?= htmlspecialchars($t['first_name'].' '.$t['last_name'], ENT_QUOTES, 'UTF-8') ?>">Actions <span aria-hidden="true">▾</span></summary>
                        <div class="teacher-row-actions-panel">
                            <div class="teacher-row-action-links"><a href="/teachers/<?= (int)$t['id'] ?>">View teacher</a><a href="/teachers/<?= (int)$t['id'] ?>/edit">Edit teacher</a></div>
                            <?php if (!empty($canChangeTeacherPasswords)): ?>
                            <details class="teacher-password-details"><summary>Change password</summary>
                            <form method="POST" action="/teachers/<?= (int)$t['id'] ?>/password" class="teacher-password-form" onsubmit="return confirm('Change the login password for <?= htmlspecialchars($t['first_name'].' '.$t['last_name'], ENT_QUOTES, 'UTF-8') ?>?');">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                <label>New password (8–128 characters)<input type="password" name="password" required minlength="8" maxlength="128" autocomplete="new-password"></label>
                                <label>Confirm new password<input type="password" name="password_confirmation" required minlength="8" maxlength="128" autocomplete="new-password"></label>
                                <button type="submit">Save password</button>
                            </form>
                            </details>
                            <?php endif; ?>
                            <form method="POST" action="/teachers/<?= (int)$t['id'] ?>/delete" class="teacher-delete-form" onsubmit="return confirm('Remove <?= htmlspecialchars($t['first_name'].' '.$t['last_name'], ENT_QUOTES, 'UTF-8') ?>? This deactivates their account and preserves historical class records.');">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit">Delete teacher</button>
                            </form>
                        </div>
                    </details>
                </td>
            </tr>
        <?php endforeach; ?>
            <tr id="teacherNoMatches" hidden><td colspan="9" style="padding:2rem;text-align:center;color:#888;font-size:0.9rem;">No teachers match those search and filter choices.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

</div>
</div>
</div>

<script>
const teacherSearch = document.getElementById('teacherSearch');
const departmentFilter = document.getElementById('teacherDepartmentFilter');
const statusFilter = document.getElementById('teacherStatusFilter');
const teacherRows = [...document.querySelectorAll('[data-teacher-row]')];
const noTeacherMatches = document.getElementById('teacherNoMatches');
const teacherResultCount = document.getElementById('teacherResultCount');

function filterTeachers() {
    const query = teacherSearch.value.trim().toLowerCase();
    const department = departmentFilter.value;
    const status = statusFilter.value;
    let visible = 0;

    teacherRows.forEach(row => {
        const matches = row.dataset.search.includes(query)
            && (!department || row.dataset.department === department)
            && (!status || row.dataset.status === status);
        row.hidden = !matches;
        if (matches) visible++;
    });

    if (noTeacherMatches) noTeacherMatches.hidden = visible > 0;
    teacherResultCount.textContent = `Showing ${visible} of ${teacherRows.length} teachers`;
}

teacherSearch.addEventListener('input', filterTeachers);
departmentFilter.addEventListener('change', filterTeachers);
statusFilter.addEventListener('change', filterTeachers);
document.getElementById('clearTeacherFilters').addEventListener('click', () => {
    teacherSearch.value = '';
    departmentFilter.value = '';
    statusFilter.value = '';
    filterTeachers();
});
filterTeachers();

const teacherActionMenus = [...document.querySelectorAll('.teacher-row-actions')];
function positionTeacherActionMenu(menu) {
    const panel = menu.querySelector('.teacher-row-actions-panel');
    const trigger = menu.querySelector('summary');
    if (!panel || !trigger || !menu.open) return;

    const triggerRect = trigger.getBoundingClientRect();
    if (triggerRect.bottom < 0 || triggerRect.top > window.innerHeight) {
        menu.open = false;
        panel.style.removeProperty('visibility');
        return;
    }

    panel.style.visibility = 'hidden';
    panel.style.left = '0px';
    panel.style.top = '0px';
    const panelRect = panel.getBoundingClientRect();
    const left = Math.max(12, Math.min(
        triggerRect.right - panelRect.width,
        window.innerWidth - panelRect.width - 12
    ));
    const below = triggerRect.bottom + 6;
    const top = below + panelRect.height <= window.innerHeight - 12
        ? below
        : Math.max(12, triggerRect.top - panelRect.height - 6);

    panel.style.left = `${left}px`;
    panel.style.top = `${top}px`;
    panel.style.visibility = 'visible';
}

function positionOpenTeacherActionMenus() {
    teacherActionMenus.filter(menu => menu.open).forEach(positionTeacherActionMenu);
}

teacherActionMenus.forEach(menu => {
    menu.addEventListener('toggle', () => {
        if (menu.open) {
            requestAnimationFrame(() => positionTeacherActionMenu(menu));
        } else {
            menu.querySelector('.teacher-row-actions-panel')?.style.removeProperty('visibility');
        }
    });
    menu.querySelector('.teacher-password-details')?.addEventListener('toggle', () => {
        if (menu.open) requestAnimationFrame(() => positionTeacherActionMenu(menu));
    });
});
window.addEventListener('resize', positionOpenTeacherActionMenus);
window.addEventListener('scroll', positionOpenTeacherActionMenus, true);
document.querySelector('.teachers-table-scroll')?.addEventListener('scroll', positionOpenTeacherActionMenus, {passive:true});
</script>

<?php
$content = ob_get_clean();
require BASE_PATH . '/views/layout/app.php';
?>
