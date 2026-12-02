<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
?>
<div class="page-wrap"><div class="page-content" style="max-width:1200px;margin:0 auto;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;flex-wrap:wrap;gap:.75rem;">
        <div>
            <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;">Term Grades</h1>
            <p style="font-size:.8rem;color:#666;">View student grades by class, academic year, and term.</p>
        </div>
        <a href="/grading" style="color:#087A48;font-size:.85rem;font-weight:600;">Back to Grading</a>
    </div>

    <form method="GET" action="/grading/term-grades" style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:1rem;margin-bottom:1.25rem;display:flex;gap:.75rem;align-items:flex-end;flex-wrap:wrap;">
        <div style="min-width:170px;">
            <label for="academic_year" style="font-size:.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Academic Year</label>
            <input id="academic_year" type="number" name="academic_year" value="<?= htmlspecialchars((string)$academic_year) ?>" min="2020" max="2100" style="width:100%;padding:.55rem .75rem;border:1px solid #ccc;border-radius:6px;">
        </div>
        <div style="flex:1;min-width:220px;">
            <label for="class_id" style="font-size:.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Class</label>
            <select id="class_id" name="class_id" style="width:100%;padding:.55rem .75rem;border:1px solid #ccc;border-radius:6px;">
                <option value="">Select a class</option>
                <?php foreach ($classes as $availableClass): ?>
                <option value="<?= (int)$availableClass['id'] ?>" <?= $class_id === (int)$availableClass['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars(($availableClass['class_code'] ?: $availableClass['subject_name']) . ' - ' . $availableClass['grade_name'] . ' ' . $availableClass['stream_name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="term" style="font-size:.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Term</label>
            <select id="term" name="term" style="padding:.55rem .75rem;border:1px solid #ccc;border-radius:6px;">
                <?php for ($termNumber = 1; $termNumber <= 3; $termNumber++): ?>
                <option value="<?= $termNumber ?>" <?= $term === $termNumber ? 'selected' : '' ?>>Term <?= $termNumber ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <button type="submit" style="background:#087A48;color:#fff;padding:.6rem 1rem;border:0;border-radius:6px;font-weight:600;cursor:pointer;">View Grades</button>
    </form>

    <?php if (!$class): ?>
    <div style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:2.5rem;text-align:center;color:#777;">
        <?php if (empty($classes)): ?>
        No classes found for <?= htmlspecialchars((string)$academic_year) ?>. <a href="/classes" style="color:#087A48;font-weight:600;">Manage classes</a>.
        <?php else: ?>
        Select a class above to view its term grades.
        <?php endif; ?>
    </div>
    <?php else: ?>
    <div style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;overflow:hidden;">
        <div style="padding:1rem 1.25rem;border-bottom:1px solid #d1e8dc;">
            <h2 style="font-size:.95rem;font-weight:700;color:#087A48;">
                <?= htmlspecialchars($class['subject_name']) ?> &mdash; <?= htmlspecialchars($class['grade_name'] . ' ' . $class['stream_name']) ?>
            </h2>
            <p style="font-size:.78rem;color:#777;margin-top:.25rem;">Academic year <?= htmlspecialchars((string)$academic_year) ?>, Term <?= (int)$term ?></p>
        </div>
        <?php if (empty($enrollments)): ?>
        <div style="padding:2rem;text-align:center;color:#888;">No students are enrolled in this class.</div>
        <?php else: ?>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;">
                <thead>
                    <tr style="background:#f0faf5;">
                        <th style="padding:.7rem 1rem;text-align:left;font-size:.75rem;color:#087A48;">Admission No.</th>
                        <th style="padding:.7rem 1rem;text-align:left;font-size:.75rem;color:#087A48;">Student</th>
                        <th style="padding:.7rem 1rem;text-align:left;font-size:.75rem;color:#087A48;">Score</th>
                        <th style="padding:.7rem 1rem;text-align:left;font-size:.75rem;color:#087A48;">Grade</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($enrollments as $enrollment): ?>
                    <?php $grade = $grades_by_student[(int)$enrollment['student_id']] ?? null; ?>
                    <tr style="border-top:1px solid #f0f0f0;">
                        <td style="padding:.7rem 1rem;font-size:.85rem;"><?= htmlspecialchars($enrollment['admission_number']) ?></td>
                        <td style="padding:.7rem 1rem;font-size:.85rem;"><?= htmlspecialchars(trim($enrollment['first_name'] . ' ' . $enrollment['last_name'])) ?></td>
                        <td style="padding:.7rem 1rem;font-size:.85rem;"><?= $grade && $grade['total_score'] !== null ? number_format((float)$grade['total_score'], 2) . '%' : '—' ?></td>
                        <td style="padding:.7rem 1rem;font-size:.85rem;"><?= $grade ? htmlspecialchars(($grade['grade_code'] ?? '') . ($grade['grade_name'] ? ' - ' . $grade['grade_name'] : '')) : 'Not graded' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
