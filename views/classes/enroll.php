<?php ob_start(); require BASE_PATH . '/views/layout/sidebar.php'; ?>
<div class="page-wrap"><div class="page-content"><div style="max-width:1000px;margin:0 auto;">

<div style="margin-bottom:1.25rem;">
    <a href="/classes/<?= $class['id'] ?>" style="color:#087A48;font-size:.85rem;text-decoration:none;">← Back to Class</a>
    <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;margin-top:.5rem;">Enroll Students</h1>
    <p style="font-size:.85rem;color:#666;"><?= htmlspecialchars($class['subject_name']) ?> — <?= htmlspecialchars($class['grade_name']) ?> <?= htmlspecialchars($class['stream_name']) ?></p>
</div>

<div style="background:#fff;border-radius:8px;border:1px solid #d1e8dc;padding:1.5rem;">
    <div style="margin-bottom:1rem;">
        <input type="text" id="searchInput" placeholder="Search students..." oninput="filterStudents()"
            style="width:100%;max-width:350px;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.875rem;">
    </div>

    <div style="overflow-x:auto;">
    <table style="width:100%;border-collapse:collapse;">
        <thead>
            <tr style="background:#f0faf5;border-bottom:2px solid #d1e8dc;">
                <th style="padding:.65rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#087A48;text-transform:uppercase;width:40px;">
                    <input type="checkbox" id="selectAll" onchange="toggleAll(this)" style="accent-color:#087A48;">
                </th>
                <th style="padding:.65rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#087A48;text-transform:uppercase;">Adm. No.</th>
                <th style="padding:.65rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#087A48;text-transform:uppercase;">Student Name</th>
                <th style="padding:.65rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#087A48;text-transform:uppercase;">Grade / Stream</th>
            </tr>
        </thead>
        <tbody id="studentTable">
        <?php if (empty($available_students)): ?>
            <tr><td colspan="4" style="padding:2rem;text-align:center;color:#888;">All eligible students are already enrolled.</td></tr>
        <?php else: foreach ($available_students as $s): ?>
            <tr class="student-row" style="border-bottom:1px solid #f0f0f0;" data-name="<?= strtolower($s['first_name'].' '.$s['last_name']) ?>" data-adm="<?= strtolower($s['admission_number']) ?>">
                <td style="padding:.65rem 1rem;"><input type="checkbox" class="student-check" value="<?= $s['id'] ?>" style="accent-color:#087A48;"></td>
                <td style="padding:.65rem 1rem;font-size:.85rem;font-weight:600;color:#087A48;"><?= htmlspecialchars($s['admission_number']) ?></td>
                <td style="padding:.65rem 1rem;font-size:.875rem;"><?= htmlspecialchars($s['first_name'].' '.$s['last_name']) ?></td>
                <td style="padding:.65rem 1rem;font-size:.85rem;color:#666;"><?= htmlspecialchars($s['grade_name'] ?? '—') ?> / <?= htmlspecialchars($s['stream_name'] ?? '—') ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
    </div>

    <?php if (!empty($available_students)): ?>
    <div style="margin-top:1rem;display:flex;gap:.75rem;align-items:center;">
        <button onclick="enrollSelected()" style="background:#087A48;color:#fff;padding:.6rem 1.5rem;border:none;border-radius:7px;font-weight:600;cursor:pointer;font-size:.875rem;">Enroll Selected</button>
        <span id="selectedCount" style="font-size:.85rem;color:#666;">0 selected</span>
    </div>
    <?php endif; ?>
</div>

</div></div></div>
<script>
const classId = <?= $class['id'] ?>;

function filterStudents() {
    const q = document.getElementById('searchInput').value.toLowerCase();
    document.querySelectorAll('.student-row').forEach(row => {
        row.style.display = (row.dataset.name.includes(q) || row.dataset.adm.includes(q)) ? '' : 'none';
    });
}

function toggleAll(cb) {
    document.querySelectorAll('.student-check').forEach(c => c.checked = cb.checked);
    updateCount();
}

document.addEventListener('change', e => { if (e.target.classList.contains('student-check')) updateCount(); });

function updateCount() {
    const n = document.querySelectorAll('.student-check:checked').length;
    document.getElementById('selectedCount').textContent = n + ' selected';
}

function enrollSelected() {
    const ids = [...document.querySelectorAll('.student-check:checked')].map(c => c.value);
    if (!ids.length) { alert('Select at least one student.'); return; }
    const body = ids.map(id => `student_ids[]=${id}`).join('&') + `&class_id=${classId}&csrf_token=${window.csrfToken}`;
    fetch('/api/classes/enroll', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body
    }).then(r => r.json()).then(d => {
        const ok = d.results?.filter(r => r.status === 'enrolled').length ?? 0;
        alert(`${ok} student(s) enrolled successfully.`);
        location.href = '/classes/<?= $class['id'] ?>';
    }).catch(() => alert('Error enrolling students.'));
}
</script>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
