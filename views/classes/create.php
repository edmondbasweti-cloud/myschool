<?php ob_start(); require BASE_PATH . '/views/layout/sidebar.php'; ?>
<div class="page-wrap"><div class="page-content">

<div style="margin-bottom:1.25rem;">
    <a href="/classes" style="color:#087A48;font-size:.85rem;text-decoration:none;">← Back to Classes</a>
    <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;margin-top:.5rem;">Create Grade or Teaching Class</h1>
    <p style="font-size:.82rem;color:#66756c;margin-top:.3rem;">Set up a grade and its first stream below. Subject and teacher are only needed for a teaching class assignment.</p>
</div>

<?php if (!empty($_SESSION['error'])): ?>
<div style="background:#fee2e2;border:1px solid #fca5a5;color:#991b1b;padding:.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.875rem;">
    ✗ <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
</div>
<?php endif; ?>

<?php if (!empty($_SESSION['success'])): ?>
<div role="status" style="background:#dcfce7;border:1px solid #86efac;color:#166534;padding:.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.875rem;">
    <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
</div>
<?php endif; ?>

<section style="background:#fff;border-radius:10px;border:1px solid #d1e8dc;padding:1.25rem;max-width:800px;margin-bottom:1rem;">
    <h2 style="font-size:1.05rem;color:#087A48;margin:0 0 .35rem;">Create a grade and first stream</h2>
    <p style="font-size:.78rem;color:#66756c;margin:0 0 1rem;">You can add more streams later under Manage Streams.</p>
    <?php if (empty($gradeOptions)): ?>
        <p role="status" style="font-size:.82rem;color:#66756c;margin:0;">All standard CBC grades are already configured. <a href="/classes/streams" style="color:#087A48;font-weight:650;text-decoration:none;">Manage existing grades and streams</a>.</p>
    <?php else: ?>
        <form method="POST" action="/classes/grades" style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.8rem;align-items:end;">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <label style="display:grid;gap:.3rem;font-size:.78rem;font-weight:650;color:#444;">Grade name
                <select name="name" id="newGradeName" required style="width:100%;padding:.6rem .75rem;border:1px solid #ccdacf;border-radius:6px;font-size:.875rem;">
                    <option value="">Choose a grade</option>
                    <?php foreach ($gradeOptions as $option): ?>
                    <option value="<?= htmlspecialchars($option['name'], ENT_QUOTES, 'UTF-8') ?>" data-level="<?= (int)$option['level'] ?>"><?= htmlspecialchars($option['name'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label style="display:grid;gap:.3rem;font-size:.78rem;font-weight:650;color:#444;">Grade level
                <select name="level" id="newGradeLevel" required style="width:100%;padding:.6rem .75rem;border:1px solid #ccdacf;border-radius:6px;font-size:.875rem;">
                    <option value="">Choose a grade level</option>
                    <?php foreach ($gradeOptions as $option): ?>
                    <option value="<?= (int)$option['level'] ?>" data-grade="<?= htmlspecialchars($option['name'], ENT_QUOTES, 'UTF-8') ?>">Level <?= (int)$option['level'] ?> — <?= htmlspecialchars($option['name'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label style="display:grid;gap:.3rem;font-size:.78rem;font-weight:650;color:#444;">First stream<input name="stream_name" maxlength="50" required value="A" placeholder="e.g. A" style="width:100%;padding:.6rem .75rem;border:1px solid #ccdacf;border-radius:6px;font-size:.875rem;"></label>
            <label style="display:grid;gap:.3rem;font-size:.78rem;font-weight:650;color:#444;">Stream capacity<input name="capacity" type="number" min="1" max="200" required value="50" style="width:100%;padding:.6rem .75rem;border:1px solid #ccdacf;border-radius:6px;font-size:.875rem;"></label>
            <div style="grid-column:1/-1;display:flex;gap:.6rem;flex-wrap:wrap;"><button type="submit" style="background:#087A48;color:#fff;padding:.6rem 1rem;border:0;border-radius:7px;font-weight:700;cursor:pointer;">Create Grade</button><a href="/classes/streams" style="align-self:center;color:#087A48;font-size:.8rem;font-weight:650;text-decoration:none;">Manage existing grades and streams</a></div>
        </form>
    <?php endif; ?>
</section>

<details style="max-width:800px;background:#fff;border:1px solid #d1e8dc;border-radius:10px;overflow:hidden;">
<summary style="padding:1rem 1.2rem;color:#315340;font-size:.9rem;font-weight:700;cursor:pointer;">Create a teaching class (subject and teacher assignment)</summary>
<div style="padding:1.25rem;border-top:1px solid #e6eee9;">
<form method="POST" action="/classes" onsubmit="return validateForm()">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem;">
        <div>
            <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Subject *</label>
            <select name="subject_id" required style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.875rem;">
                <option value="">Select Subject</option>
                <?php foreach ($subjects as $s): ?>
                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name'].' ('.$s['code'].')') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Teacher *</label>
            <select name="teacher_id" required style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.875rem;">
                <option value="">Select Teacher</option>
                <?php foreach ($teachers as $t): ?>
                <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['first_name'].' '.$t['last_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem;">
        <div>
            <label for="gradeSelect" style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Grade *</label>
            <select name="grade_id" id="gradeSelect" required onchange="filterStreams(this.value)" style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.875rem;">
                <option value="">Select Grade</option>
                <?php foreach ($grades as $g): ?>
                <option value="<?= $g['id'] ?>" <?= (int)$selectedGradeId === (int)$g['id'] ? 'selected' : '' ?>><?= htmlspecialchars($g['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="streamSelect" style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Stream * <a href="/classes/streams" style="color:#087A48;font-size:.75rem;">Manage streams</a></label>
            <select name="stream_id" id="streamSelect" required style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.875rem;">
                <option value="0">Select Grade first</option>
            </select>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1rem;margin-bottom:1.25rem;">
        <div>
            <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Academic Year</label>
            <input type="number" name="academic_year" value="<?= date('Y') ?>" min="2020" max="2030"
                style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.875rem;">
        </div>
        <div>
            <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Class Code</label>
            <input type="text" name="class_code" placeholder="e.g. MATH-G7A"
                style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.875rem;">
        </div>
        <div>
            <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Room Number</label>
            <input type="text" name="room_number" placeholder="e.g. Room 12"
                style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.875rem;">
        </div>
    </div>

    <div style="margin-bottom:1.25rem;">
        <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Capacity</label>
        <input type="number" name="capacity" value="50" min="1" max="200"
            style="width:120px;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.875rem;">
    </div>

    <div style="display:flex;gap:.75rem;">
        <button type="submit" style="background:#087A48;color:#fff;padding:.6rem 1.5rem;border:none;border-radius:7px;font-weight:600;cursor:pointer;font-size:.875rem;">Create Class</button>
        <a href="/classes" style="background:#f3f4f6;color:#444;padding:.6rem 1.25rem;border-radius:7px;text-decoration:none;font-size:.875rem;font-weight:500;">Cancel</a>
    </div>
</form>
</div>
</details>

</div></div>

<script>
const allStreams = <?= json_encode($streams) ?>;
const initialGradeId = <?= json_encode((string)$selectedGradeId) ?>;
const newGradeName = document.getElementById('newGradeName');
const newGradeLevel = document.getElementById('newGradeLevel');

if (newGradeName && newGradeLevel) {
    newGradeName.addEventListener('change', () => {
        newGradeLevel.value = newGradeName.selectedOptions[0].dataset.level || '';
    });
    newGradeLevel.addEventListener('change', () => {
        const matchingGrade = Array.from(newGradeName.options).find(option => option.value === newGradeLevel.selectedOptions[0].dataset.grade);
        newGradeName.value = matchingGrade ? matchingGrade.value : '';
    });
}

function filterStreams(gradeId) {
    const sel = document.getElementById('streamSelect');
    sel.innerHTML = '<option value="0">Select Stream</option>';
    allStreams
        .filter(s => s.grade_id == gradeId)
        .forEach(s => {
            const opt = document.createElement('option');
            opt.value = s.id;
            opt.textContent = s.name;
            sel.appendChild(opt);
        });
    if (sel.options.length === 2) sel.selectedIndex = 1;
}

if (initialGradeId) filterStreams(initialGradeId);

function validateForm() {
    const gradeId  = document.getElementById('gradeSelect').value;
    const streamId = document.getElementById('streamSelect').value;
    if (!gradeId || gradeId == '0') { alert('Please select a Grade.'); return false; }
    if (!streamId || streamId == '0') { alert('Please select a Stream.'); return false; }
    return true;
}
</script>

<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
