<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
?>
<div class="page-wrap">
<div class="page-content">

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:.75rem;">
    <div>
        <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;">Class Performance Analysis</h1>
        <p style="font-size:.8rem;color:#666;">Grade distribution and performance metrics</p>
    </div>
</div>

<!-- Filters -->
<div style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:1.25rem;margin-bottom:1.5rem;">
    <form method="GET" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:1rem;align-items:end;">
        <div>
            <label style="font-size:.8rem;font-weight:600;color:#374151;display:block;margin-bottom:.25rem;">Class</label>
            <select name="class_id" style="width:100%;padding:.5rem;border:1px solid #d1d5db;border-radius:5px;font-size:.85rem;">
                <option value="">Select Class</option>
                <?php foreach ($classes as $c): ?>
                <option value="<?= $c['id'] ?>" <?= ($class_id == $c['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['class_code'] ?? $c['name'] ?? '') ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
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
        <button type="submit" style="background:#087A48;color:#fff;border:none;padding:.5rem 1rem;border-radius:5px;font-weight:600;cursor:pointer;width:100%;">Analyze</button>
    </form>
</div>

<?php if ($class_id && !empty($performance)): ?>
<!-- Performance Summary -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;margin-bottom:1.5rem;">
    <?php
    $avgScore = 0;
    $totalStudents = count($performance);
    foreach ($performance as $p) {
        $avgScore += $p['average_score'] ?? 0;
    }
    $avgScore = $totalStudents > 0 ? $avgScore / $totalStudents : 0;
    ?>
    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:1.25rem;text-align:center;">
        <p style="font-size:.8rem;color:#666;margin-bottom:.75rem;">Total Students</p>
        <p style="font-size:2rem;font-weight:700;color:#087A48;"><?= $totalStudents ?></p>
    </div>
    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:1.25rem;text-align:center;">
        <p style="font-size:.8rem;color:#666;margin-bottom:.75rem;">Class Average</p>
        <p style="font-size:2rem;font-weight:700;color:#0891b2;"><?= round($avgScore, 1) ?>%</p>
    </div>
    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:1.25rem;text-align:center;">
        <p style="font-size:.8rem;color:#666;margin-bottom:.75rem;">Highest Score</p>
        <p style="font-size:2rem;font-weight:700;color:#059669;">
            <?php 
            $maxScore = max(array_column($performance, 'average_score'));
            echo round($maxScore, 1) . '%';
            ?>
        </p>
    </div>
    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:1.25rem;text-align:center;">
        <p style="font-size:.8rem;color:#666;margin-bottom:.75rem;">Lowest Score</p>
        <p style="font-size:2rem;font-weight:700;color:#ef4444;">
            <?php 
            $minScore = min(array_column($performance, 'average_score'));
            echo round($minScore, 1) . '%';
            ?>
        </p>
    </div>
</div>

<!-- Performance Table -->
<div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;">
    <div style="overflow-x:auto;">
    <table style="width:100%;border-collapse:collapse;">
        <thead>
            <tr style="background:#f3f4f6;border-bottom:2px solid #e5e7eb;">
                <th style="padding:.75rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#374151;text-transform:uppercase;">Rank</th>
                <th style="padding:.75rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#374151;text-transform:uppercase;">Admission #</th>
                <th style="padding:.75rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#374151;text-transform:uppercase;">Learner Name</th>
                <th style="padding:.75rem 1rem;text-align:center;font-size:.75rem;font-weight:700;color:#374151;text-transform:uppercase;">Average Percentage</th>
                <th style="padding:.75rem 1rem;text-align:center;font-size:.75rem;font-weight:700;color:#374151;text-transform:uppercase;">Grades</th>
                <th style="padding:.75rem 1rem;text-align:center;font-size:.75rem;font-weight:700;color:#374151;text-transform:uppercase;">Status</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($performance as $idx => $p): ?>
            <?php 
            $score = $p['average_score'] ?? 0;
            $status = $score >= 75 ? 'Excellent' : ($score >= 65 ? 'Good' : ($score >= 50 ? 'Fair' : 'Needs Support'));
            $statusColor = $score >= 75 ? '#059669' : ($score >= 65 ? '#0891b2' : ($score >= 50 ? '#d97706' : '#ef4444'));
            ?>
            <tr style="border-bottom:1px solid #f0f0f0;" onmouseover="this.style.background='#f9fffe'" onmouseout="this.style.background=''">
                <td style="padding:.75rem 1rem;font-size:.85rem;font-weight:700;color:#087A48;"><?= $idx + 1 ?></td>
                <td style="padding:.75rem 1rem;font-size:.85rem;font-weight:600;"><?= htmlspecialchars($p['admission_number']) ?></td>
                <td style="padding:.75rem 1rem;font-size:.85rem;"><?= htmlspecialchars($p['first_name'] . ' ' . ($p['last_name'] ?? '')) ?></td>
                <td style="padding:.75rem 1rem;text-align:center;">
                    <div style="display:inline-block;padding:.5rem 1rem;background:#f0faf5;border-radius:5px;font-weight:600;color:#087A48;">
                        <?= round($score, 1) ?>%
                    </div>
                </td>
                <td style="padding:.75rem 1rem;text-align:center;font-size:.85rem;">
                    <?php 
                    $grades = explode(',', $p['grades'] ?? '');
                    foreach ($grades as $g) {
                        if ($g) echo '<span style="display:inline-block;background:#e5e7eb;padding:.2rem .5rem;border-radius:3px;margin:0 2px;font-size:.75rem;font-weight:600;">' . trim($g) . '</span>';
                    }
                    ?>
                </td>
                <td style="padding:.75rem 1rem;text-align:center;">
                    <span style="display:inline-block;background:<?= $statusColor ?>;color:#fff;padding:.25rem .75rem;border-radius:20px;font-size:.75rem;font-weight:600;">
                        <?= $status ?>
                    </span>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>

<?php elseif ($class_id): ?>
<div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:3rem;text-align:center;">
    <svg style="width:48px;height:48px;color:#d1d5db;margin:0 auto 1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
    </svg>
    <p style="font-size:1rem;color:#374151;">No performance data available</p>
    <p style="font-size:.85rem;color:#999;">Select a class, year and term to view analysis</p>
</div>
<?php else: ?>
<div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:3rem;text-align:center;">
    <svg style="width:48px;height:48px;color:#d1d5db;margin:0 auto 1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m0 0v2m0-6h6m-6 0h-6"/>
    </svg>
    <p style="font-size:1rem;color:#374151;">Select a class to analyze</p>
    <p style="font-size:.85rem;color:#999;">Use the filters above</p>
</div>
<?php endif; ?>

</div></div>

<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
