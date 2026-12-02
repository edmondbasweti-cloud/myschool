<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$reportCardParams = ['student_id' => (int)$student['id']];
if (!empty($reportCardPeriod)) {
    $reportCardParams['academic_year'] = (string)$reportCardPeriod['academic_year'];
    $reportCardParams['term'] = (int)$reportCardPeriod['term'];
}
$studentReportCardUrl = '/report-cards?' . http_build_query($reportCardParams, '', '&', PHP_QUERY_RFC3986);
?>
<style>
    .student-profile-page{width:100%;max-width:none}
    .student-profile-section{background:#fff;border-radius:9px;border:1px solid #d1e8dc;padding:.75rem .9rem;margin-bottom:.55rem}
    .student-info-grid{display:grid;gap:.45rem .8rem}
    .student-info-grid--two{grid-template-columns:repeat(2,minmax(0,1fr))}
    .student-info-grid--three{grid-template-columns:repeat(4,minmax(0,1fr))}
    .student-performance-summary{display:grid;grid-template-columns:repeat(auto-fit,minmax(135px,1fr));gap:.5rem;margin-bottom:.8rem}
    .student-performance-stat{padding:.65rem .75rem;border:1px solid #dcebe1;border-radius:8px;background:#f5faf7}
    .student-performance-stat span{display:block;color:#718078;font-size:.67rem;font-weight:700;text-transform:uppercase;letter-spacing:.03em}
    .student-performance-stat strong{display:block;margin-top:.2rem;color:#087A48;font-size:1.05rem}
    .student-profile-head{display:flex;align-items:center;gap:1rem;flex-wrap:wrap}
    .student-profile-quick{display:flex;flex-wrap:wrap;gap:.4rem}
    @media(max-width:650px){
        .student-profile-page{padding:12px!important}
        .student-profile-actions{margin-bottom:.75rem!important;gap:.5rem!important}
        .student-profile-actions>div{width:100%;display:grid!important;grid-template-columns:1fr 1fr;gap:.4rem!important}
        .student-profile-actions>div a,.student-profile-actions>div button{display:flex;align-items:center;justify-content:center;min-height:40px;padding:.4rem!important}
        .student-profile-card{padding:.75rem!important;margin-bottom:.55rem!important}
        .student-profile-head{display:grid;grid-template-columns:52px minmax(0,1fr);gap:.65rem;align-items:center}
        .student-profile-head>img,.student-profile-head>.student-avatar{width:52px!important;height:52px!important;border-width:2px!important;border-radius:9px!important}
        .student-profile-head>div:nth-child(2){min-width:0!important;width:auto!important}
        .student-profile-head h1{font-size:1rem!important;line-height:1.2}
        .student-profile-head p{font-size:.72rem!important;margin:.25rem 0!important}
        .student-profile-head .student-avatar span{font-size:1.2rem!important}
        .student-profile-quick{grid-column:1/-1;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.35rem}
        .student-profile-quick>div{min-width:0!important;padding:.35rem .45rem!important}
        .student-profile-quick>div div:last-child{font-size:.74rem!important;overflow-wrap:anywhere}
        .student-profile-section{padding:.75rem;margin-bottom:.65rem}
        .student-profile-section h2{font-size:.82rem!important;margin-bottom:.65rem!important;padding-bottom:.4rem!important}
        .student-info-grid--two,.student-info-grid--three{grid-template-columns:repeat(2,minmax(0,1fr));gap:.55rem .65rem}
        .student-info-grid p:last-child{font-size:.78rem!important;overflow-wrap:anywhere}
        .student-parent-grid{grid-template-columns:1fr!important;gap:.75rem!important}
        .student-parent-grid>div{padding:.6rem;background:#f8faf8;border-radius:8px}
        .student-parent-grid>div>div{display:grid!important;grid-template-columns:1fr 1fr;gap:.45rem!important}
        .student-documents a{min-height:40px;padding:.5rem .7rem!important;font-size:.78rem!important}
    }
</style>
<div class="page-wrap">
<div class="page-content student-profile-page" style="width:100%;">

<?php if (isset($_SESSION['success_message'])): ?>
<div style="background:#d1fae5;border:1px solid #6ee7b7;color:#065f46;padding:0.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:0.875rem;">
    ✓ <?= htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
</div>
<?php endif; ?>

<!-- Back + Actions -->
<div class="student-profile-actions" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;flex-wrap:wrap;gap:0.75rem;">
    <a href="/students" style="font-size:0.8rem;color:#087A48;text-decoration:none;font-weight:600;">← Back to Students</a>
    <div style="display:flex;gap:0.5rem;">
        <a href="<?= htmlspecialchars($studentReportCardUrl, ENT_QUOTES, 'UTF-8') ?>" style="background:#087A48;color:#fff;padding:0.5rem 0.75rem;border-radius:6px;text-decoration:none;font-weight:600;font-size:0.8rem;">View Report Card</a>
        <a href="<?= htmlspecialchars($studentReportCardUrl . '&download=pdf', ENT_QUOTES, 'UTF-8') ?>" style="background:#fff;color:#087A48;padding:0.5rem 0.75rem;border:1px solid #087A48;border-radius:6px;text-decoration:none;font-weight:600;font-size:0.8rem;">Download Report Card</a>
        <?php if (!empty($canResetStudentPassword) && !empty($student['portal_user_id'])): ?>
        <form method="POST" action="/system/users/<?= (int)$student['portal_user_id'] ?>/student-default-password" style="display:inline;" onsubmit="return confirm('Issue a new one-time temporary password? It will be shown once.');">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
            <input type="hidden" name="return_to_student_id" value="<?= (int)$student['id'] ?>">
            <button type="submit" style="background:#fff7e6;color:#8a5a00;padding:0.5rem 0.75rem;border:1px solid #f2d59a;border-radius:6px;font-weight:600;cursor:pointer;font-size:0.8rem;">Issue temporary password</button>
        </form>
        <?php endif; ?>
        <a href="/students/<?= $student['id'] ?>/edit" style="background:#087A48;color:#fff;padding:0.5rem 1rem;border-radius:6px;text-decoration:none;font-weight:600;font-size:0.85rem;">Edit</a>
        <form method="POST" action="/students/<?= $student['id'] ?>/delete" style="display:inline;" onsubmit="return confirm('Delete this student? This cannot be undone.');">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
            <button type="submit" style="background:#fee2e2;color:#991b1b;padding:0.5rem 1rem;border:1px solid #fca5a5;border-radius:6px;font-weight:600;cursor:pointer;font-size:0.85rem;">Delete</button>
        </form>
    </div>
</div>

<?php if (!empty($canResetStudentPassword) && empty($student['portal_user_id'])): ?>
<p style="margin:-0.5rem 0 1rem;color:#718078;font-size:0.8rem;">No student portal account is linked. Create a Student account under <a href="/system/users" style="color:#087A48;">System → Users</a> before resetting a password.</p>
<?php endif; ?>

<!-- Profile Card -->
<div class="student-profile-card" style="background:#fff;border-radius:10px;border:1px solid #d1e8dc;padding:1rem;margin-bottom:.7rem;">
    <div class="student-profile-head" style="display:flex;align-items:center;gap:.85rem;flex-wrap:wrap;">
        <?php $studentAvatarStudent = $student; $studentAvatarStyle = 'width:68px;height:68px;border-radius:9px;object-fit:cover;border:2px solid #087A48;flex-shrink:0;'; require BASE_PATH . '/views/shared/student-avatar.php'; ?>
        <div style="flex:1;min-width:200px;">
            <h1 style="font-size:1.2rem;font-weight:700;color:#1a1a1a;margin-bottom:4px;">
                <?= htmlspecialchars($student['first_name'].' '.($student['middle_name'] ? $student['middle_name'].' ' : '').$student['last_name']) ?>
            </h1>
            <p style="font-size:0.85rem;color:#666;margin-bottom:0.5rem;">Admission No: <strong style="color:#087A48;"><?= htmlspecialchars($student['admission_number']) ?></strong></p>
            <?php
            $sc = ['Active'=>['#d1fae5','#065f46'],'Inactive'=>['#fee2e2','#991b1b'],'Suspended'=>['#fef3c7','#92400e'],'Transferred'=>['#dbeafe','#1e40af'],'Graduated'=>['#ede9fe','#5b21b6']];
            [$bg,$fg] = $sc[$student['status']] ?? ['#f3f4f6','#374151'];
            ?>
            <span style="background:<?= $bg ?>;color:<?= $fg ?>;padding:3px 12px;border-radius:20px;font-size:0.75rem;font-weight:700;"><?= htmlspecialchars($student['status']) ?></span>
        </div>
        <!-- Quick info pills -->
        <div class="student-profile-quick" style="display:flex;flex-wrap:wrap;gap:0.5rem;">
            <?php foreach ([
                ['Grade', $student['grade_name'] ?? 'N/A'],
                ['Stream', $student['stream_name'] ?? 'N/A'],
                ['Gender', $student['gender'] ?? 'N/A'],
                ['Admitted', $student['admission_date'] ? date('d/m/Y', strtotime($student['admission_date'])) : 'N/A'],
            ] as [$lbl,$val]): ?>
            <div style="background:#f0faf5;border:1px solid #d1e8dc;border-radius:7px;padding:0.4rem 0.75rem;text-align:center;min-width:80px;">
                <div style="font-size:0.65rem;color:#666;font-weight:600;text-transform:uppercase;"><?= $lbl ?></div>
                <div style="font-size:0.85rem;font-weight:700;color:#087A48;"><?= htmlspecialchars($val) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php
$section = function(string $title) {
    echo "<div class='student-profile-section'>
        <h2 style='font-size:0.9rem;font-weight:700;color:#087A48;margin-bottom:.55rem;padding-bottom:.35rem;border-bottom:1px solid #f0f0f0;'>{$title}</h2>";
};
$sectionEnd = function() { echo "</div>"; };
$field = function(string $label, ?string $value) {
    $v = $value ? htmlspecialchars($value) : '<span style="color:#bbb;">—</span>';
    echo "<div><p style='font-size:0.7rem;font-weight:600;color:#888;text-transform:uppercase;letter-spacing:0.04em;margin-bottom:3px;'>{$label}</p>
        <p style='font-size:0.875rem;color:#1a1a1a;'>{$v}</p></div>";
};
$grid2 = 'student-info-grid student-info-grid--two';
$grid3 = 'student-info-grid student-info-grid--three';
$performancePercentages = [];
foreach ($assessmentScores as $score) {
    $maxScore = (float)$score['max_score'];
    if ($score['percentage'] !== null) {
        $performancePercentages[] = (float)$score['percentage'];
    } elseif ($score['score'] !== null && $maxScore > 0) {
        $performancePercentages[] = round((float)$score['score'] / $maxScore * 100, 2);
    }
}
foreach ($onlineExamScores as $score) {
    if ($score['percentage'] !== null) {
        $performancePercentages[] = (float)$score['percentage'];
    } elseif ($score['score_points'] !== null && (float)$score['max_points'] > 0) {
        $performancePercentages[] = round((float)$score['score_points'] / (float)$score['max_points'] * 100, 2);
    }
}
$recordedResultCount = count($assessmentScores) + count($onlineExamScores);
$averagePerformance = $performancePercentages
    ? array_sum($performancePercentages) / count($performancePercentages)
    : null;
?>

<!-- Exam Scores -->
<?php $section('Exam Performance'); ?>
<div class="student-performance-summary">
    <div class="student-performance-stat"><span>Recorded results</span><strong><?= $recordedResultCount ?></strong></div>
    <div class="student-performance-stat"><span>Average score</span><strong><?= $averagePerformance === null ? '—' : number_format($averagePerformance, 2) . '%' ?></strong></div>
</div>
<?php if (empty($assessmentScores) && empty($onlineExamScores)): ?>
    <p style="font-size:.82rem;color:#718078;">No exam marks have been recorded for this student yet. Scores will appear here after marks are entered and released.</p>
<?php else: ?>
    <?php if (!empty($assessmentScores)): ?>
    <h3 style="font-size:.78rem;font-weight:700;color:#315340;margin:0 0 .45rem;">Assessment Marks</h3>
    <div style="overflow-x:auto;margin-bottom:1rem;">
        <table style="width:100%;border-collapse:collapse;min-width:620px;">
            <thead><tr style="background:#f5faf7;">
                <th style="padding:.55rem;text-align:left;font-size:.7rem;color:#54705e;">Assessment</th>
                <th style="padding:.55rem;text-align:left;font-size:.7rem;color:#54705e;">Subject</th>
                <th style="padding:.55rem;text-align:left;font-size:.7rem;color:#54705e;">Term</th>
                <th style="padding:.55rem;text-align:center;font-size:.7rem;color:#54705e;">Score</th>
                <th style="padding:.55rem;text-align:center;font-size:.7rem;color:#54705e;">Percentage</th>
                <th style="padding:.55rem;text-align:center;font-size:.7rem;color:#54705e;">Grade</th>
            </tr></thead>
            <tbody>
            <?php foreach ($assessmentScores as $score): ?>
                <?php
                $maxScore = (float)$score['max_score'];
                $percentage = $score['percentage'] !== null
                    ? (float)$score['percentage']
                    : ($score['score'] !== null && $maxScore > 0 ? round((float)$score['score'] / $maxScore * 100, 2) : null);
                $specialCode = (string)($score['special_code'] ?? '');
                ?>
                <tr style="border-top:1px solid #e8eee9;">
                    <td style="padding:.6rem;font-size:.8rem;color:#24372c;"><?= htmlspecialchars($score['title']) ?><span style="display:block;color:#87938b;font-size:.68rem;"><?= htmlspecialchars($score['assessment_type']) ?> · <?= htmlspecialchars((string)$score['academic_year']) ?></span></td>
                    <td style="padding:.6rem;font-size:.8rem;color:#24372c;"><?= htmlspecialchars($score['subject_name']) ?><span style="display:block;color:#87938b;font-size:.68rem;"><?= htmlspecialchars($score['subject_code']) ?></span></td>
                    <td style="padding:.6rem;font-size:.8rem;color:#24372c;">Term <?= (int)$score['term'] ?></td>
                    <td style="padding:.6rem;text-align:center;font-size:.8rem;color:#24372c;"><?= $specialCode !== '' ? htmlspecialchars($specialCode) : htmlspecialchars((string)$score['score']) . ' / ' . htmlspecialchars((string)$score['max_score']) ?></td>
                    <td style="padding:.6rem;text-align:center;font-size:.8rem;color:#24372c;"><?= $percentage === null ? '—' : number_format($percentage, 2) . '%' ?></td>
                    <td style="padding:.6rem;text-align:center;font-size:.8rem;color:#24372c;"><?= htmlspecialchars((string)($score['grade_code'] ?? '—')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
    <?php if (!empty($onlineExamScores)): ?>
    <h3 style="font-size:.78rem;font-weight:700;color:#315340;margin:0 0 .45rem;">Online Exam Scores</h3>
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;min-width:520px;">
            <thead><tr style="background:#f5faf7;">
                <th style="padding:.55rem;text-align:left;font-size:.7rem;color:#54705e;">Exam</th>
                <th style="padding:.55rem;text-align:left;font-size:.7rem;color:#54705e;">Subject</th>
                <th style="padding:.55rem;text-align:left;font-size:.7rem;color:#54705e;">Year</th>
                <th style="padding:.55rem;text-align:center;font-size:.7rem;color:#54705e;">Score</th>
                <th style="padding:.55rem;text-align:center;font-size:.7rem;color:#54705e;">Percentage</th>
            </tr></thead>
            <tbody>
            <?php foreach ($onlineExamScores as $score): ?>
                <tr style="border-top:1px solid #e8eee9;">
                    <td style="padding:.6rem;font-size:.8rem;color:#24372c;"><?= htmlspecialchars($score['title']) ?><span style="display:block;color:#87938b;font-size:.68rem;">Submitted <?= htmlspecialchars((string)$score['submitted_at']) ?></span></td>
                    <td style="padding:.6rem;font-size:.8rem;color:#24372c;"><?= htmlspecialchars($score['subject_name']) ?><span style="display:block;color:#87938b;font-size:.68rem;"><?= htmlspecialchars($score['subject_code']) ?></span></td>
                    <td style="padding:.6rem;font-size:.8rem;color:#24372c;"><?= htmlspecialchars((string)$score['academic_year']) ?></td>
                    <td style="padding:.6rem;text-align:center;font-size:.8rem;color:#24372c;"><?= htmlspecialchars((string)$score['score_points']) ?> / <?= htmlspecialchars((string)$score['max_points']) ?></td>
                    <td style="padding:.6rem;text-align:center;font-size:.8rem;color:#24372c;"><?= $score['percentage'] === null ? '—' : number_format((float)$score['percentage'], 2) . '%' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
<?php endif; ?>
<?php $sectionEnd(); ?>

<!-- Personal Info -->
<?php $section('Personal Information'); ?>
<div class="<?= $grid3 ?>">
    <?php $field('Date of Birth', $student['date_of_birth'] ? date('d/m/Y', strtotime($student['date_of_birth'])) : null); ?>
    <?php $field('Place of Birth', $student['place_of_birth']); ?>
    <?php $field('Nationality', $student['nationality']); ?>
    <?php $field('National ID / Birth Cert', $student['national_id_number']); ?>
    <?php $field('Gender', $student['gender']); ?>
</div>
<?php $sectionEnd(); ?>

<!-- Home Address -->
<?php $section('Home Address'); ?>
<div class="<?= $grid2 ?>">
    <?php $field('Street / Village', $student['home_address']); ?>
    <?php $field('City / Town', $student['city']); ?>
    <?php $field('County', $student['county']); ?>
    <?php $field('Postal Code', $student['postal_code']); ?>
</div>
<?php $sectionEnd(); ?>

<!-- Parents -->
<?php $section("Parents' Information"); ?>
<div class="student-parent-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;">
    <div>
        <p style="font-size:0.75rem;font-weight:700;color:#087A48;margin-bottom:0.75rem;text-transform:uppercase;">Father</p>
        <div style="display:flex;flex-direction:column;gap:0.6rem;">
            <?php $field('Name', $student['father_name']); ?>
            <?php $field('Phone', $student['father_phone']); ?>
            <?php $field('Email', $student['father_email']); ?>
        </div>
    </div>
    <div>
        <p style="font-size:0.75rem;font-weight:700;color:#087A48;margin-bottom:0.75rem;text-transform:uppercase;">Mother</p>
        <div style="display:flex;flex-direction:column;gap:0.6rem;">
            <?php $field('Name', $student['mother_name']); ?>
            <?php $field('Phone', $student['mother_phone']); ?>
            <?php $field('Email', $student['mother_email']); ?>
        </div>
    </div>
</div>
<?php $sectionEnd(); ?>

<!-- Guardian -->
<?php if ($student['guardian_name']): $section('Guardian Information'); ?>
<div class="<?= $grid3 ?>">
    <?php $field('Name', $student['guardian_name']); ?>
    <?php $field('Relationship', $student['guardian_relationship']); ?>
    <?php $field('Phone', $student['guardian_phone']); ?>
    <?php $field('Email', $student['guardian_email']); ?>
    <?php $field('Address', $student['guardian_address']); ?>
</div>
<?php $sectionEnd(); endif; ?>

<!-- Health -->
<?php $section('Health Information'); ?>
<div class="<?= $grid3 ?>">
    <?php $field('Blood Group', $student['blood_group']); ?>
    <?php $field('Emergency Contact', $student['emergency_contact_name']); ?>
    <?php $field('Emergency Phone', $student['emergency_contact_phone']); ?>
</div>
<?php if ($student['allergies'] || $student['medical_conditions']): ?>
<div class="<?= $grid2 ?>" style="margin-top:1rem;">
    <?php if ($student['allergies']): $field('Allergies', $student['allergies']); endif; ?>
    <?php if ($student['medical_conditions']): $field('Medical Conditions', $student['medical_conditions']); endif; ?>
</div>
<?php endif; ?>
<?php $sectionEnd(); ?>

<!-- Documents -->
<?php if ($student['birth_certificate_path'] || $student['photo_path']): $section('Documents & Files'); ?>
<div class="student-documents" style="display:flex;flex-wrap:wrap;gap:0.75rem;">
    <?php if ($student['birth_certificate_path']): ?>
    <a href="<?= htmlspecialchars($student['birth_certificate_path']) ?>" target="_blank"
        style="display:flex;align-items:center;gap:0.5rem;background:#f0faf5;border:1px solid #d1e8dc;border-radius:7px;padding:0.6rem 1rem;text-decoration:none;color:#087A48;font-size:0.85rem;font-weight:600;">
        <svg style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
        Birth Certificate
    </a>
    <?php endif; ?>
</div>
<?php $sectionEnd(); endif; ?>

</div>
</div>
</div>

<?php
$content = ob_get_clean();
require BASE_PATH . '/views/layout/app.php';
?>
