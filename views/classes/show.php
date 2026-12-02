<?php ob_start(); require BASE_PATH . '/views/layout/sidebar.php'; ?>
<div class="page-wrap"><div class="page-content"><div style=width:100%;">

<div style="margin-bottom:1.25rem;">
    <a href="/classes" style="color:#087A48;font-size:.85rem;text-decoration:none;">← Back to Classes</a>
</div>

<div style="background:#fff;border-radius:8px;border:1px solid #d1e8dc;padding:1.5rem;margin-bottom:1rem;">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem;">
        <div>
            <div style="font-size:.75rem;color:#087A48;font-weight:700;text-transform:uppercase;letter-spacing:.05em;margin-bottom:.25rem;"><?= htmlspecialchars($class['class_code'] ?? 'CLASS') ?></div>
            <h1 style="font-size:1.4rem;font-weight:700;color:#1a1a1a;margin-bottom:.25rem;"><?= htmlspecialchars($class['subject_name']) ?> — <?= htmlspecialchars($class['grade_name']) ?> <?= htmlspecialchars($class['stream_name']) ?></h1>
            <p style="font-size:.875rem;color:#666;">Teacher: <?= htmlspecialchars($class['first_name'].' '.$class['last_name']) ?> &bull; Room: <?= htmlspecialchars($class['room_number'] ?? 'N/A') ?></p>
        </div>
        <div style="display:flex;gap:.5rem;">
            <a href="/classes/<?= $class['id'] ?>/enroll" style="background:#059669;color:#fff;padding:.5rem 1rem;border-radius:6px;text-decoration:none;font-size:.85rem;font-weight:600;">Enroll Students</a>
            <a href="/classes/<?= $class['id'] ?>/edit" style="background:#087A48;color:#fff;padding:.5rem 1rem;border-radius:6px;text-decoration:none;font-size:.85rem;font-weight:600;">Edit</a>
            <a href="/assessments/create?class_id=<?= $class['id'] ?>" style="background:#6366f1;color:#fff;padding:.5rem 1rem;border-radius:6px;text-decoration:none;font-size:.85rem;font-weight:600;">Add Assessment</a>
        </div>
    </div>
</div>

<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:1rem;">
    <?php foreach ([
        ['Enrolled', count($enrollments).' / '.(int)($class['capacity'] ?? 50), '#087A48'],
        ['Academic Year', $class['academic_year'], '#059669'],
        ['Subject Code', $class['subject_code'], '#6366f1'],
    ] as [$lbl,$val,$clr]): ?>
    <div style="background:#fff;border-radius:8px;border:1px solid #d1e8dc;padding:1rem;">
        <p style="font-size:.75rem;color:#666;margin-bottom:4px;"><?= $lbl ?></p>
        <p style="font-size:1.1rem;font-weight:700;color:<?= $clr ?>;"><?= htmlspecialchars((string)$val) ?></p>
    </div>
    <?php endforeach; ?>
</div>

<div style="background:#fff;border-radius:8px;border:1px solid #d1e8dc;overflow:hidden;">
    <div style="padding:.75rem 1rem;border-bottom:1px solid #d1e8dc;font-weight:700;font-size:.9rem;color:#087A48;">Enrolled Students</div>
    <div style="overflow-x:auto;">
    <table style="width:100%;border-collapse:collapse;">
        <thead>
            <tr style="background:#f0faf5;">
                <th style="padding:.65rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#087A48;text-transform:uppercase;">Adm. No.</th>
                <th style="padding:.65rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#087A48;text-transform:uppercase;">Student Name</th>
                <th style="padding:.65rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#087A48;text-transform:uppercase;">Enrolled On</th>
                <th style="padding:.65rem 1rem;text-align:center;font-size:.75rem;font-weight:700;color:#087A48;text-transform:uppercase;">Action</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($enrollments)): ?>
            <tr><td colspan="4" style="padding:2rem;text-align:center;color:#888;font-size:.875rem;">No students enrolled yet.</td></tr>
        <?php else: foreach ($enrollments as $e): ?>
            <tr style="border-bottom:1px solid #f0f0f0;">
                <td style="padding:.65rem 1rem;font-size:.85rem;font-weight:600;color:#087A48;"><?= htmlspecialchars($e['admission_number']) ?></td>
                <td style="padding:.65rem 1rem;font-size:.875rem;"><?= htmlspecialchars($e['first_name'].' '.$e['last_name']) ?></td>
                <td style="padding:.65rem 1rem;font-size:.85rem;color:#666;"><?= $e['enrollment_date'] ? date('d/m/Y', strtotime($e['enrollment_date'])) : '—' ?></td>
                <td style="padding:.65rem 1rem;text-align:center;">
                    <button onclick="dropStudent(<?= $class['id'] ?>,<?= $e['student_id'] ?>)" style="background:none;border:none;color:#dc2626;font-size:.8rem;font-weight:600;cursor:pointer;">Drop</button>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
    </div>
</div>

</div></div></div>
<script>
function dropStudent(classId, studentId) {
    if (!confirm('Remove this student from the class?')) return;
    fetch('/api/classes/drop', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `class_id=${classId}&student_id=${studentId}&csrf_token=${window.csrfToken}`
    }).then(r => r.json()).then(d => { if (d.status === 'success') location.reload(); else alert(d.error); });
}
</script>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
