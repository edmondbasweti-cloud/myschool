<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
?>
<div class="page-wrap"><div class="page-content" style="max-width:900px;margin:0 auto;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;flex-wrap:wrap;gap:.75rem;">
        <div>
            <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;">Generate Transcript</h1>
            <p style="font-size:.8rem;color:#666;">Select a student and academic term.</p>
        </div>
        <a href="/transcripts" style="color:#087A48;font-size:.85rem;font-weight:600;">Back to Transcripts</a>
    </div>

    <div style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:1.25rem;margin-bottom:1rem;">
        <form method="GET" action="/transcripts/generate" style="display:flex;gap:.75rem;align-items:flex-end;flex-wrap:wrap;">
            <div style="flex:1;min-width:220px;">
                <label for="student_id" style="font-size:.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Student ID</label>
                <input id="student_id" type="number" min="1" name="student_id" value="<?= $studentId ?: '' ?>" required style="width:100%;padding:.55rem .75rem;border:1px solid #ccc;border-radius:6px;">
            </div>
            <button type="submit" style="background:#087A48;color:#fff;padding:.55rem 1rem;border:0;border-radius:6px;font-weight:600;cursor:pointer;">Find Student</button>
        </form>
    </div>

    <?php if ($studentNotFound): ?>
    <div role="alert" style="background:#fff7ed;border:1px solid #fed7aa;border-radius:8px;padding:1rem;margin-bottom:1rem;color:#9a3412;">
        No student was found with ID <?= (int)$studentId ?>. Check the ID and try again.
    </div>
    <?php endif; ?>

    <?php if ($student): ?>
    <div style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:1.25rem;">
        <p style="font-size:1rem;font-weight:700;color:#1a1a1a;margin-bottom:.25rem;"><?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></p>
        <p style="font-size:.8rem;color:#666;margin-bottom:1.25rem;"><?= htmlspecialchars($student['admission_number']) ?><?= !empty($student['grade_name']) ? ' &bull; ' . htmlspecialchars($student['grade_name']) : '' ?></p>

        <form method="POST" action="/transcripts/generate" style="display:flex;gap:.75rem;align-items:flex-end;flex-wrap:wrap;">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
            <input type="hidden" name="student_id" value="<?= (int)$student['id'] ?>">
            <div>
                <label for="academic_year" style="font-size:.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Academic Year</label>
                <input id="academic_year" type="text" name="academic_year" value="<?= htmlspecialchars((string)$academic_year) ?>" required style="padding:.55rem .75rem;border:1px solid #ccc;border-radius:6px;">
            </div>
            <div>
                <label for="term" style="font-size:.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Term</label>
                <select id="term" name="term" style="padding:.55rem .75rem;border:1px solid #ccc;border-radius:6px;">
                    <?php for ($termNumber = 1; $termNumber <= 3; $termNumber++): ?>
                    <option value="<?= $termNumber ?>" <?= $term === $termNumber ? 'selected' : '' ?>>Term <?= $termNumber ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <button type="submit" style="background:#087A48;color:#fff;padding:.55rem 1rem;border:0;border-radius:6px;font-weight:600;cursor:pointer;">Generate Transcript</button>
        </form>
    </div>
    <?php endif; ?>
</div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
