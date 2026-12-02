<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$userName = htmlspecialchars($user['first_name'] ?? 'User');
$classId = (int)($_GET['class_id'] ?? 0);
?>
<div class="page-wrap">
<div class="page-content" style=width:100%;">

<!-- Page Header -->
<div style="margin-bottom:1.5rem;">
    <h1 style="font-size:1.8rem;font-weight:700;color:#087A48;margin-bottom:0.3rem;">Academic Reports</h1>
    <p style="color:#666;font-size:0.9rem;">View detailed academic performance reports by class</p>
</div>

<!-- Filters Section -->
<div style="background:#fff;border-radius:10px;border:1px solid #e5e7eb;padding:1.25rem;margin-bottom:1.5rem;">
    <form method="get" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;align-items:flex-end;">
        <div>
            <label style="display:block;font-size:0.85rem;font-weight:600;color:#1a1a1a;margin-bottom:0.4rem;">Select Class</label>
            <select name="class_id" style="width:100%;padding:0.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:0.9rem;background:#fff;cursor:pointer;">
                <option value="">All Classes</option>
                <?php
                if (!empty($classes)) {
                    foreach ($classes as $cls) {
                        $sel = $cls['id'] == $classId ? 'selected' : '';
                        echo '<option value="' . $cls['id'] . '" ' . $sel . '>' . htmlspecialchars($cls['label']) . '</option>';
                    }
                }
                ?>
            </select>
        </div>
        <div>
            <label style="display:block;font-size:0.85rem;font-weight:600;color:#1a1a1a;margin-bottom:0.4rem;">Academic Year</label>
            <select name="year" style="width:100%;padding:0.6rem;border:1px solid #d1e8dc;border-radius:6px;font-size:0.9rem;background:#fff;cursor:pointer;">
                <?php for ($y = date('Y'); $y >= 2020; $y--): $sel = $y == ($year ?? date('Y')) ? 'selected' : ''; ?>
                <option value="<?= $y ?>" <?= $sel ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div>
            <button type="submit" style="background:#087A48;color:#fff;border:none;padding:0.6rem 1.5rem;border-radius:6px;font-weight:600;cursor:pointer;font-size:0.9rem;">Generate Report</button>
        </div>
    </form>
</div>

<!-- Results Section -->
<?php if ($classId): ?>

<!-- Class Performance Summary -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:1rem;margin-bottom:1.5rem;">
    <?php
    $stats = [];
    if (!empty($results)) {
        $stats['total'] = count($results);
        $stats['avg_pct'] = round(array_sum(array_column($results, 'avg_pct')) / count($results), 1);
        $stats['top'] = (float)($results[0]['avg_pct'] ?? 0);
        $stats['assessments'] = (int)($results[0]['assessments'] ?? 0);
    }
    
    $summaryCards = [
        ['Total Students', $stats['total'] ?? 0, '#087A48'],
        ['Avg Performance', ($stats['avg_pct'] ?? 0) . '%', '#059669'],
        ['Top Score', ($stats['top'] ?? 0) . '%', '#0891b2'],
        ['Assessments', $stats['assessments'] ?? 0, '#d97706'],
    ];
    
    foreach ($summaryCards as [$label, $val, $color]): ?>
    <div style="background:#fff;border-radius:10px;border:1px solid #e5e7eb;padding:1rem;text-align:center;">
        <p style="font-size:0.8rem;color:#888;margin-bottom:0.5rem;"><?= $label ?></p>
        <p style="font-size:1.8rem;font-weight:800;color:<?= $color ?>"><?= $val ?></p>
    </div>
    <?php endforeach; ?>
</div>

<!-- Results Table -->
<div style="background:#fff;border-radius:10px;border:1px solid #e5e7eb;overflow:hidden;">
    <div style="padding:1.25rem;border-bottom:1px solid #e5e7eb;display:flex;justify-content:space-between;align-items:center;">
        <h2 style="font-size:0.95rem;font-weight:700;color:#087A48;">Student Performance</h2>
        <span style="font-size:0.8rem;color:#888;"><?= count($results) ?> Students</span>
    </div>
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;">
            <thead>
                <tr style="border-bottom:2px solid #e5e7eb;background:#f9fafb;">
                    <th style="padding:0.75rem;text-align:left;font-size:0.8rem;font-weight:700;color:#555;">Admission No.</th>
                    <th style="padding:0.75rem;text-align:left;font-size:0.8rem;font-weight:700;color:#555;">Student Name</th>
                    <th style="padding:0.75rem;text-align:center;font-size:0.8rem;font-weight:700;color:#555;">Avg. %</th>
                    <th style="padding:0.75rem;text-align:center;font-size:0.8rem;font-weight:700;color:#555;">Grade</th>
                    <th style="padding:0.75rem;text-align:center;font-size:0.8rem;font-weight:700;color:#555;">Assessments</th>
                    <th style="padding:0.75rem;text-align:center;font-size:0.8rem;font-weight:700;color:#555;">Trend</th>
                </tr>
            </thead>
            <tbody>
            <?php
            if (!empty($results)) {
                foreach ($results as $student) {
                    $pct = (float)($student['avg_pct'] ?? 0);
                    $grade = $pct >= 90 ? 'A' : ($pct >= 80 ? 'B' : ($pct >= 70 ? 'C' : ($pct >= 60 ? 'D' : 'E')));
                    $gradeColor = $grade == 'A' ? '#059669' : ($grade == 'B' ? '#0891b2' : ($grade == 'C' ? '#d97706' : ($grade == 'D' ? '#ea580c' : '#dc2626')));
                    echo '<tr style="border-bottom:1px solid #e5e7eb;">';
                    echo '<td style="padding:0.75rem;font-size:0.8rem;font-weight:600;color:#1a1a1a;">' . htmlspecialchars($student['admission_number']) . '</td>';
                    echo '<td style="padding:0.75rem;font-size:0.85rem;color:#1a1a1a;"><strong>' . htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) . '</strong></td>';
                    echo '<td style="padding:0.75rem;text-align:center;font-size:0.85rem;font-weight:700;color:#087A48;">' . number_format($pct, 1) . '%</td>';
                    echo '<td style="padding:0.75rem;text-align:center;"><span style="background:' . $gradeColor . ';color:#fff;padding:0.3rem 0.6rem;border-radius:4px;font-weight:700;font-size:0.8rem;">' . $grade . '</span></td>';
                    echo '<td style="padding:0.75rem;text-align:center;font-size:0.85rem;color:#555;">' . (int)($student['assessments'] ?? 0) . '</td>';
                    echo '<td style="padding:0.75rem;text-align:center;font-size:1.2rem;">📈</td>';
                    echo '</tr>';
                }
            } else {
                echo '<tr><td colspan="6" style="padding:1.5rem;text-align:center;color:#888;font-size:0.85rem;">No student data available for this class</td></tr>';
            }
            ?>
            </tbody>
        </table>
    </div>
</div>

<?php else: ?>
<div style="background:#fff;border-radius:10px;border:1px solid #e5e7eb;padding:2rem;text-align:center;">
    <svg style="width:48px;height:48px;color:#d1e8dc;margin:0 auto 1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
    <p style="color:#888;font-size:0.95rem;margin-bottom:0.5rem;">Select a class to view academic reports</p>
    <p style="color:#bbb;font-size:0.85rem;">Choose a class from the filter above to generate detailed performance reports</p>
</div>
<?php endif; ?>

</div>
</div>

<?php
$content = ob_get_clean();
require BASE_PATH . '/views/layout/app.php';
?>
