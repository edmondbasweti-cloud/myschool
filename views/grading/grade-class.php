<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
?>
<div class="page-wrap">
<div class="page-content">

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:.75rem;">
    <div>
        <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;">Grade Students</h1>
        <p style="font-size:.8rem;color:#666;">Professional Zeraki-inspired grading interface</p>
    </div>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
        <a href="/grading/bulk-import" style="background:#fff;color:#087A48;border:1px solid #087A48;padding:.5rem 1rem;border-radius:7px;text-decoration:none;font-weight:600;font-size:.85rem;">Bulk Import</a>
        <?php if ($assessment && $assessment['is_locked']): ?>
            <span style="background:#fee2e2;color:#991b1b;padding:.5rem 1rem;border-radius:7px;font-weight:600;font-size:.85rem;">🔒 Locked</span>
        <?php else: ?>
            <button onclick="saveAsDraft()" style="background:#f3f4f6;color:#374151;border:1px solid #d1d5db;padding:.5rem 1rem;border-radius:7px;font-weight:600;font-size:.85rem;cursor:pointer;">💾 Save Draft</button>
            <button onclick="submitMarks()" style="background:#087A48;color:#fff;padding:.5rem 1rem;border-radius:7px;border:none;font-weight:600;font-size:.85rem;cursor:pointer;">✓ Submit</button>
        <?php endif; ?>
    </div>
</div>

<!-- Filters Section -->
<div style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:1.25rem;margin-bottom:1.5rem;">
    <h3 style="font-size:.95rem;font-weight:700;color:#087A48;margin-bottom:1rem;">Select Assessment</h3>
    <form method="GET" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:1rem;align-items:end;">
        <div>
            <label style="font-size:.8rem;font-weight:600;color:#374151;display:block;margin-bottom:.25rem;">Academic Year</label>
            <select name="academic_year" style="width:100%;padding:.5rem;border:1px solid #d1d5db;border-radius:5px;font-size:.85rem;">
                <?php for ($y = 2024; $y <= 2030; $y++): ?>
                <option value="<?= $y ?>" <?= ($academic_year == $y) ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div>
            <label style="font-size:.8rem;font-weight:600;color:#374151;display:block;margin-bottom:.25rem;">Term</label>
            <select name="term" style="width:100%;padding:.5rem;border:1px solid #d1d5db;border-radius:5px;font-size:.85rem;">
                <option value="1" <?= ($term == 1) ? 'selected' : '' ?>>Term 1</option>
                <option value="2" <?= ($term == 2) ? 'selected' : '' ?>>Term 2</option>
                <option value="3" <?= ($term == 3) ? 'selected' : '' ?>>Term 3</option>
            </select>
        </div>
        <div>
            <label style="font-size:.8rem;font-weight:600;color:#374151;display:block;margin-bottom:.25rem;">Grade</label>
            <select name="grade" style="width:100%;padding:.5rem;border:1px solid #d1d5db;border-radius:5px;font-size:.85rem;">
                <option value="">Select Grade</option>
                <?php for ($g = 1; $g <= 12; $g++): ?>
                <option value="<?= $g ?>" <?= ($grade == $g) ? 'selected' : '' ?>>Grade <?= $g ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div>
            <button type="submit" style="background:#087A48;color:#fff;border:none;padding:.5rem 1rem;border-radius:5px;font-weight:600;cursor:pointer;width:100%;">Filter</button>
        </div>
    </form>
</div>

<?php if ($assessment): ?>
<!-- Assessment Info -->
<div style="background:#f0faf5;border-left:4px solid #087A48;padding:1rem;border-radius:5px;margin-bottom:1.5rem;">
    <div style="display:flex;justify-content:space-between;align-items:start;">
        <div>
            <h2 style="font-size:1rem;font-weight:700;color:#087A48;margin-bottom:.25rem;"><?= htmlspecialchars($assessment['title']) ?></h2>
            <p style="font-size:.85rem;color:#555;">Subject: <?= htmlspecialchars($assessment['subject_name'] ?? 'N/A') ?> | Max Marks: <?= $assessment['max_score'] ?></p>
        </div>
        <span style="background:<?= $submission && $submission['status'] === 'Submitted' ? '#d1fae5' : '#fef3c7' ?>;color:<?= $submission && $submission['status'] === 'Submitted' ? '#065f46' : '#92400e' ?>;padding:.25rem .75rem;border-radius:20px;font-size:.75rem;font-weight:600;">
            <?= $submission['status'] ?? 'Draft' ?>
        </span>
    </div>
</div>

<!-- Grading Table -->
<div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;margin-bottom:1.5rem;">
    <div style="overflow-x:auto;">
    <table style="width:100%;border-collapse:collapse;">
        <thead>
            <tr style="background:#f3f4f6;border-bottom:2px solid #e5e7eb;">
                <th style="padding:.75rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#374151;text-transform:uppercase;">Admission #</th>
                <th style="padding:.75rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#374151;text-transform:uppercase;">Learner Name</th>
                <th style="padding:.75rem 1rem;text-align:center;font-size:.75rem;font-weight:700;color:#374151;text-transform:uppercase;">Marks (<?= $assessment['max_score'] ?>)</th>
                <th style="padding:.75rem 1rem;text-align:center;font-size:.75rem;font-weight:700;color:#374151;text-transform:uppercase;">%</th>
                <th style="padding:.75rem 1rem;text-align:center;font-size:.75rem;font-weight:700;color:#374151;text-transform:uppercase;">Grade</th>
                <th style="padding:.75rem 1rem;text-align:center;font-size:.75rem;font-weight:700;color:#374151;text-transform:uppercase;">Comment</th>
            </tr>
        </thead>
        <tbody id="marks-table-body">
        <?php foreach ($enrollments as $enrollment): ?>
            <?php $mark = $marks[array_search($enrollment['student_id'], array_column($marks, 'student_id'))] ?? null; ?>
            <tr style="border-bottom:1px solid #f0f0f0;" onmouseover="this.style.background='#f9fce4'" onmouseout="this.style.background=''">
                <td style="padding:.75rem 1rem;font-size:.85rem;font-weight:600;"><?= htmlspecialchars($enrollment['admission_number']) ?></td>
                <td style="padding:.75rem 1rem;font-size:.85rem;"><?= htmlspecialchars($enrollment['first_name'] . ' ' . ($enrollment['last_name'] ?? '')) ?></td>
                <td style="padding:.75rem 1rem;">
                    <input type="number" 
                        class="mark-input" 
                        data-student-id="<?= $enrollment['student_id'] ?>"
                        value="<?= $mark['score'] ?? '' ?>" 
                        min="0" 
                        max="<?= $assessment['max_score'] ?>" 
                        step="0.5"
                        <?= $assessment['is_locked'] ? 'disabled' : '' ?>
                        onchange="calculatePercentage(this)"
                        style="width:80px;padding:.5rem;border:1px solid #d1d5db;border-radius:4px;text-align:center;font-size:.85rem;"/>
                </td>
                <td style="padding:.75rem 1rem;text-align:center;font-size:.85rem;">
                    <span class="percentage" style="font-weight:600;color:#087A48;">
                        <?= $mark && $mark['percentage'] !== null ? round((float)$mark['percentage'], 1) . '%' : '—' ?>
                    </span>
                </td>
                <td style="padding:.75rem 1rem;text-align:center;">
                    <span class="grade-badge" style="display:inline-block;padding:.25rem .75rem;border-radius:20px;font-size:.75rem;font-weight:700;background:<?= getGradeColor($mark['grade_code'] ?? '') ?>;color:#fff;">
                        <?= $mark['grade_code'] ?? '—' ?>
                    </span>
                </td>
                <td style="padding:.75rem 1rem;">
                    <input type="text" 
                        class="comment-input"
                        data-student-id="<?= $enrollment['student_id'] ?>"
                        value="<?= htmlspecialchars($mark['teacher_comment'] ?? '') ?>"
                        placeholder="Add comment..."
                        <?= $assessment['is_locked'] ? 'disabled' : '' ?>
                        style="width:100%;max-width:150px;padding:.4rem;border:1px solid #d1d5db;border-radius:4px;font-size:.8rem;"/>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    
    <!-- Summary Stats -->
    <div style="background:#f9fce4;padding:1rem;border-top:1px solid #e5e7eb;display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:1rem;">
        <div style="text-align:center;">
            <p style="font-size:.75rem;color:#666;margin-bottom:.25rem;">Average</p>
            <p style="font-size:1.25rem;font-weight:700;color:#087A48;" id="avg-score">—</p>
        </div>
        <div style="text-align:center;">
            <p style="font-size:.75rem;color:#666;margin-bottom:.25rem;">Marked</p>
            <p style="font-size:1.25rem;font-weight:700;color:#087A48;" id="marked-count">0</p>
        </div>
        <div style="text-align:center;">
            <p style="font-size:.75rem;color:#666;margin-bottom:.25rem;">Unmarked</p>
            <p style="font-size:1.25rem;font-weight:700;color:#ef4444;" id="unmarked-count"><?= count($enrollments) ?></p>
        </div>
        <div style="text-align:center;">
            <p style="font-size:.75rem;color:#666;margin-bottom:.25rem;">Highest</p>
            <p style="font-size:1.25rem;font-weight:700;color:#059669;" id="highest-score">—</p>
        </div>
    </div>
</div>

<?php else: ?>
<div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:3rem;text-align:center;">
    <svg style="width:48px;height:48px;color:#d1d5db;margin:0 auto 1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
    </svg>
    <p style="font-size:1rem;color:#374151;margin-bottom:.5rem;">No Assessment Selected</p>
    <p style="font-size:.85rem;color:#999;">Use the filters above to select an assessment to grade</p>
</div>
<?php endif; ?>

</div></div>

<script>
function calculatePercentage(input) {
    const row = input.closest('tr');
    const marks = parseFloat(input.value) || 0;
    const maxMarks = <?= $assessment['max_score'] ?? 100 ?>;
    const percentage = (marks / maxMarks * 100).toFixed(1);
    
    row.querySelector('.percentage').textContent = percentage > 0 ? percentage + '%' : '—';
    
    // Update grade based on percentage
    updateGradeDisplay();
}

function updateGradeDisplay() {
    let totalMarked = 0, totalScore = 0, maxScore = 0, minScore = 100;
    const inputs = document.querySelectorAll('.mark-input');
    
    inputs.forEach(input => {
        const score = parseFloat(input.value);
        if (!isNaN(score)) {
            totalMarked++;
            totalScore += score;
            maxScore = Math.max(maxScore, score);
            minScore = Math.min(minScore, score);
        }
    });
    
    document.getElementById('marked-count').textContent = totalMarked;
    document.getElementById('unmarked-count').textContent = inputs.length - totalMarked;
    document.getElementById('avg-score').textContent = totalMarked > 0 ? (totalScore / totalMarked).toFixed(1) : '—';
    document.getElementById('highest-score').textContent = maxScore > 0 ? maxScore : '—';
}

function saveAsDraft() {
    const marks = collectMarks();
    
    fetch('/api/grading/save-draft', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            assessment_id: <?= $assessment_id ?>,
            class_id: <?= $assessment['class_id'] ?? 0 ?>,
            marks: marks
        })
    })
    .then(r => r.json())
    .then(d => {
        alert('✓ Saved as draft');
        updateGradeDisplay();
    })
    .catch(e => alert('Error: ' + e.message));
}

function submitMarks() {
    if (confirm('Submit marks for approval? This cannot be undone.')) {
        fetch('/api/grading/submit', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                assessment_id: <?= $assessment_id ?>,
                class_id: <?= $assessment['class_id'] ?? 0 ?>
            })
        })
        .then(r => r.json())
        .then(d => {
            alert('✓ Marks submitted');
            location.reload();
        })
        .catch(e => alert('Error: ' + e.message));
    }
}

function collectMarks() {
    const marks = {};
    document.querySelectorAll('.mark-input').forEach(input => {
        const studentId = input.dataset.studentId;
        const score = input.value;
        if (score) marks[studentId] = parseFloat(score);
    });
    return marks;
}

// Initialize stats
updateGradeDisplay();
</script>

<?php
function getGradeColor($grade) {
    $colors = ['A' => '#059669', 'B' => '#0891b2', 'C' => '#d97706', 'D' => '#ef4444', 'E' => '#dc2626',
               'EE' => '#059669', 'ME' => '#0891b2', 'AE' => '#d97706', 'BE' => '#ef4444'];
    return $colors[$grade] ?? '#9ca3af';
}
?>

<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
