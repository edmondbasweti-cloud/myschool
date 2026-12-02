<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
?>
<style>
    .duty-page{max-width:1450px;margin:0 auto}
    .duty-layout{display:grid;grid-template-columns:minmax(260px,.8fr) minmax(0,1.2fr);gap:1rem}
    .duty-teachers{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.35rem;max-height:260px;overflow:auto;padding:.6rem;border:1px solid #dce8df;border-radius:7px}
    .duty-teachers label{display:flex;align-items:center;gap:.45rem;padding:.45rem;border-radius:5px;background:#f8fbf9;font-size:.78rem}
    .duty-filter{display:flex;align-items:flex-end;gap:.65rem;flex-wrap:wrap;margin-bottom:1rem;padding:.75rem;background:#f8fbf9;border:1px solid #e5eee8;border-radius:7px}
    .duty-filter label{display:grid;gap:.25rem;font-size:.72rem;font-weight:700;color:#43564a}
    .duty-filter input,.duty-filter select{min-height:40px;padding:.4rem .55rem;border:1px solid #ccd9d0;border-radius:6px}
    .duty-table-wrap{overflow:auto;border:1px solid #e5eee8;border-radius:7px}
    .duty-table{width:100%;border-collapse:collapse;min-width:420px;font-size:.78rem}
    .duty-table th,.duty-table td{padding:.6rem;text-align:left;border-bottom:1px solid #edf1ee}
    .duty-table th{background:#f0faf5;color:#087a48}
    @media(max-width:760px){.duty-layout{grid-template-columns:1fr}.duty-teachers{grid-template-columns:1fr}}
</style>
<div class="page-wrap"><div class="page-content"><main class="duty-page">
    <?php if (isset($_SESSION['success_message'])): ?>
    <div role="status" style="background:#d1fae5;border:1px solid #6ee7b7;color:#065f46;padding:.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.875rem;">
        ✓ <?= htmlspecialchars($_SESSION['success_message'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['success_message']); ?>
    </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error_message'])): ?>
    <div role="alert" style="background:#fee2e2;border:1px solid #fca5a5;color:#991b1b;padding:.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.875rem;">
        ✗ <?= htmlspecialchars($_SESSION['error_message'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error_message']); ?>
    </div>
    <?php endif; ?>

    <header style="display:flex;justify-content:space-between;align-items:flex-start;gap:.75rem;flex-wrap:wrap;margin-bottom:1rem;">
        <div><a href="/teachers" style="color:#087a48;font-size:.78rem;font-weight:700;text-decoration:none">← Teacher list</a><h1 style="font-size:1.45rem;color:#087A48;margin:.45rem 0 .2rem">Teachers duty roster</h1><p style="font-size:.82rem;color:#68776e;margin:0">Assign one or more active teachers to each Monday–Friday duty week within a term.</p></div>
        <span style="font-size:.76rem;color:#53685b;background:#f0faf5;padding:.45rem .65rem;border-radius:20px;">Week: <?= htmlspecialchars((new DateTimeImmutable($dutyWeekStart))->format('d M')) ?>–<?= htmlspecialchars((new DateTimeImmutable($dutyWeekEnd))->format('d M Y')) ?></span>
    </header>

    <p style="margin:0 0 1rem;padding:.7rem .85rem;border:1px solid #d1e8dc;border-radius:7px;background:#f8fbf9;color:#43564a;font-size:.78rem">
        Assigned teachers receive an email reminder two days before the week begins and a good-duty greeting on Monday. Messages are sent to the email address on each teacher’s account.
    </p>

    <form method="GET" action="/teachers/duty-roster#duty-roster" class="duty-filter">
        <label>Academic year
            <input type="text" name="academic_year" value="<?= htmlspecialchars($dutyAcademicYear, ENT_QUOTES, 'UTF-8') ?>" maxlength="9" pattern="\d{4}([-/]\d{4})?" required style="width:145px">
        </label>
        <label>Term
            <select name="term">
                <?php foreach ([1,2,3] as $termOption): ?><option value="<?= $termOption ?>" <?= $dutyTerm === $termOption ? 'selected' : '' ?>>Term <?= $termOption ?></option><?php endforeach; ?>
            </select>
        </label>
        <label>Week starting Monday
            <input type="date" name="week_start" value="<?= htmlspecialchars($dutyWeekStart, ENT_QUOTES, 'UTF-8') ?>" required>
        </label>
        <button type="submit" style="min-height:40px;padding:.45rem .8rem;border:0;border-radius:6px;background:#e8f4ec;color:#087A48;font-weight:700;cursor:pointer;">Load week</button>
    </form>

    <div class="duty-layout">
        <?php if (!empty($canManageDutyRoster)): ?>
        <form method="POST" action="/teachers/duty-roster" style="padding:.85rem;background:#fff;border:1px solid #d1e8dc;border-radius:8px;">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="academic_year" value="<?= htmlspecialchars($dutyAcademicYear, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="term" value="<?= (int)$dutyTerm ?>">
            <input type="hidden" name="week_start" value="<?= htmlspecialchars($dutyWeekStart, ENT_QUOTES, 'UTF-8') ?>">
            <h2 style="margin:0 0 .25rem;font-size:.95rem;color:#244334"><?= $selectedDutyTeacherIds ? 'Update' : 'Set' ?> this week’s duty team</h2>
            <p style="margin:0 0 .7rem;color:#68776e;font-size:.74rem">Select every teacher sharing duty. Saving replaces the assignments for this week.</p>
            <?php if ($dutyTeachers): ?>
            <div class="duty-teachers">
                <?php foreach ($dutyTeachers as $dutyTeacher): ?>
                <label><input type="checkbox" name="teacher_ids[]" value="<?= (int)$dutyTeacher['id'] ?>" <?= in_array((int)$dutyTeacher['id'], $selectedDutyTeacherIds, true) ? 'checked' : '' ?>>
                    <span><?= htmlspecialchars($dutyTeacher['first_name'].' '.$dutyTeacher['last_name'], ENT_QUOTES, 'UTF-8') ?> <small style="color:#718078">(<?= htmlspecialchars((string)$dutyTeacher['employee_number'], ENT_QUOTES, 'UTF-8') ?>)</small></span>
                </label>
                <?php endforeach; ?>
            </div>
            <button type="submit" style="margin-top:.7rem;min-height:40px;padding:.5rem .85rem;border:0;border-radius:6px;background:#087A48;color:#fff;font-weight:700;cursor:pointer;">Save duty roster</button>
            <?php else: ?><p style="margin:0;color:#8b5a12;font-size:.8rem">Add an active teacher before creating a duty roster.</p><?php endif; ?>
        </form>
        <?php else: ?>
        <div style="padding:.85rem;background:#fff;border:1px solid #d1e8dc;border-radius:8px;color:#68776e;font-size:.8rem">You can view the duty roster. A user with teacher-management access can make changes.</div>
        <?php endif; ?>

        <section style="min-width:0;padding:.85rem;background:#fff;border:1px solid #d1e8dc;border-radius:8px;">
            <h2 style="margin:0 0 .65rem;font-size:.95rem;color:#244334">Term <?= (int)$dutyTerm ?> · <?= htmlspecialchars($dutyAcademicYear, ENT_QUOTES, 'UTF-8') ?></h2>
            <?php if ($dutyWeeks): ?>
            <div class="duty-table-wrap">
                <table class="duty-table">
                    <thead><tr><th>Duty week</th><th>Teachers</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($dutyWeeks as $dutyWeek): ?>
                    <?php $weekStartDate = new DateTimeImmutable($dutyWeek['week_start']); $weekEndDate = $weekStartDate->modify('+4 days'); ?>
                    <tr>
                        <td style="white-space:nowrap"><?= htmlspecialchars($weekStartDate->format('d M')) ?>–<?= htmlspecialchars($weekEndDate->format('d M Y')) ?></td>
                        <td><?php foreach ($dutyWeek['teachers'] as $assignedTeacher): ?><?= htmlspecialchars($assignedTeacher['first_name'].' '.$assignedTeacher['last_name'], ENT_QUOTES, 'UTF-8') ?><?= empty($assignedTeacher['is_active']) ? ' (Inactive)' : '' ?><br><?php endforeach; ?></td>
                        <td style="white-space:nowrap"><a href="/teachers/duty-roster?academic_year=<?= urlencode($dutyAcademicYear) ?>&amp;term=<?= (int)$dutyTerm ?>&amp;week_start=<?= urlencode($dutyWeek['week_start']) ?>#duty-roster" style="color:#087A48;font-weight:700">Edit week</a></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?><p style="margin:0;color:#718078;font-size:.8rem">No duty weeks have been assigned for this term yet.</p><?php endif; ?>
        </section>
    </div>
</main></div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
