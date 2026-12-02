<?php
ob_start();
$user = $user ?? ['first_name' => $_SESSION['first_name'] ?? 'User'];
require BASE_PATH . '/views/layout/sidebar.php';
$isAssessmentAdmin = !empty($is_assessment_admin);
$canLockAssessment = !empty($can_lock_assessment);
$isAssessmentLocked = !empty($assessment['is_locked']) || ($submission['status'] ?? '') === 'Locked';
$statusColors = [
    'Scheduled' => ['#dbeafe', '#1e40af'],
    'Active' => ['#d1fae5', '#065f46'],
    'Completed' => ['#f3f4f6', '#374151'],
    'Cancelled' => ['#fee2e2', '#991b1b'],
];
[$statusBackground, $statusForeground] = $statusColors[$assessment['status']] ?? ['#f3f4f6', '#374151'];
?>
<div class="page-wrap"><div class="page-content" style="max-width:1200px;margin:0 auto;">
    <?php if (!empty($_SESSION['flash'])): ?><div role="status" style="background:#eaf7ef;color:#17683d;padding:.7rem .9rem;border-radius:8px;margin-bottom:1rem;font-size:.82rem"><?= htmlspecialchars((string)$_SESSION['flash'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['flash']); ?></div><?php endif; ?>
    <?php if (!empty($_SESSION['error'])): ?><div role="alert" style="background:#fff1f0;color:#a23326;padding:.7rem .9rem;border-radius:8px;margin-bottom:1rem;font-size:.82rem"><?= htmlspecialchars((string)$_SESSION['error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error']); ?></div><?php endif; ?>
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:1.25rem;">
        <div>
            <a href="/assessments" style="color:#087A48;font-size:.85rem;">&larr; Back to Assessments</a>
            <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;margin-top:.5rem;">
                <?= htmlspecialchars($assessment['title']) ?>
            </h1>
            <p style="font-size:.85rem;color:#666;margin-top:.25rem;">
                <?= htmlspecialchars($assessment['subject_name']) ?> &middot;
                <?= htmlspecialchars(($assessment['grade_name'] ?? '') . ' ' . ($assessment['stream_name'] ?? '')) ?>
            </p>
        </div>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
            <a href="/assessments/<?= (int)$assessment['id'] ?>/marks"
               style="background:#087A48;color:#fff;padding:.55rem .9rem;border-radius:6px;font-size:.82rem;font-weight:600;"><?= $isAssessmentLocked ? 'View Marks' : 'Enter Marks' ?></a>
            <?php if ($isAssessmentAdmin): ?>
            <a href="/assessments/<?= (int)$assessment['id'] ?>/edit"
               style="background:#fff;color:#087A48;border:1px solid #087A48;padding:.55rem .9rem;border-radius:6px;font-size:.82rem;font-weight:600;">Edit Assessment</a>
            <?php endif; ?>
            <?php if ($isAssessmentAdmin && ($submission['status'] ?? '') === 'Submitted'): ?>
            <form method="POST" action="/assessments/<?= (int)$assessment['id'] ?>/approve"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>"><button style="background:#eaf7ef;color:#17683d;padding:.55rem .9rem;border:0;border-radius:6px;font-size:.82rem;font-weight:700;cursor:pointer">Approve results</button></form>
            <?php endif; ?>
            <?php if ($canLockAssessment && $isAssessmentLocked): ?>
            <form method="POST" action="/assessments/<?= (int)$assessment['id'] ?>/unlock"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>"><button style="background:#fff7ed;color:#9a3412;padding:.55rem .9rem;border:0;border-radius:6px;font-size:.82rem;font-weight:700;cursor:pointer">Unlock for correction</button></form>
            <?php elseif ($canLockAssessment): ?>
            <form method="POST" action="/assessments/<?= (int)$assessment['id'] ?>/lock"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>"><button style="background:#273b30;color:#fff;padding:.55rem .9rem;border:0;border-radius:6px;font-size:.82rem;font-weight:700;cursor:pointer">Lock results</button></form>
            <?php endif; ?>
        </div>
    </div>

    <section style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:.75rem;margin-bottom:1rem;">
        <?php foreach ([
            ['Assessment Type', $assessment['assessment_type_name'] ?? '—'],
            ['Academic Year', $assessment['academic_year'] ?? '—'],
            ['Term', 'Term ' . (int)($assessment['term'] ?? 0)],
            ['Assessment Date', !empty($assessment['assessment_date']) ? date('d M Y', strtotime($assessment['assessment_date'])) : '—'],
            ['Due Date', !empty($assessment['due_date']) ? date('d M Y', strtotime($assessment['due_date'])) : '—'],
            ['Maximum Marks', !empty($assessment['max_score']) ? (string)(int)$assessment['max_score'] : 'Set by teacher during marks entry'],
        ] as [$label, $value]): ?>
        <div style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:.9rem 1rem;">
            <p style="font-size:.7rem;color:#777;text-transform:uppercase;font-weight:700;"><?= htmlspecialchars($label) ?></p>
            <p style="font-size:.95rem;color:#24352b;font-weight:600;margin-top:.3rem;"><?= htmlspecialchars($value) ?></p>
        </div>
        <?php endforeach; ?>
        <div style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:.9rem 1rem;">
            <p style="font-size:.7rem;color:#777;text-transform:uppercase;font-weight:700;">Status</p>
            <p style="margin-top:.3rem;">
                <span style="display:inline-block;background:<?= $statusBackground ?>;color:<?= $statusForeground ?>;padding:3px 9px;border-radius:20px;font-size:.78rem;font-weight:700;">
                    <?= htmlspecialchars($assessment['status']) ?>
                </span>
            </p>
        </div>
        <div style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:.9rem 1rem;">
            <p style="font-size:.7rem;color:#777;text-transform:uppercase;font-weight:700;">Marked Students</p>
            <p style="font-size:.95rem;color:#24352b;font-weight:600;margin-top:.3rem;"><?= (int)$marked_count ?></p>
        </div>
        <div style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:.9rem 1rem;">
            <p style="font-size:.7rem;color:#777;text-transform:uppercase;font-weight:700;">Average Percentage</p>
            <p style="font-size:.95rem;color:#24352b;font-weight:600;margin-top:.3rem;">
                <?= $average_score !== null ? number_format((float)$average_score, 1) . '%' : 'No numeric marks yet' ?>
            </p>
        </div>
        <div style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:.9rem 1rem;"><p style="font-size:.7rem;color:#777;text-transform:uppercase;font-weight:700;">Missing (X)</p><p style="font-size:.95rem;color:#b45309;font-weight:700;margin-top:.3rem;"><?= (int)($missing_count ?? 0) ?></p></div>
        <div style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:.9rem 1rem;"><p style="font-size:.7rem;color:#777;text-transform:uppercase;font-weight:700;">Irregularities (Y)</p><p style="font-size:.95rem;color:#b42318;font-weight:700;margin-top:.3rem;"><?= (int)($irregularity_count ?? 0) ?></p></div>
    </section>

    <?php if (!empty($assessment['description'])): ?>
    <section style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:1rem;margin-bottom:1rem;">
        <h2 style="font-size:.9rem;color:#087A48;font-weight:700;margin-bottom:.4rem;">Description</h2>
        <p style="font-size:.85rem;color:#444;white-space:pre-wrap;"><?= htmlspecialchars($assessment['description']) ?></p>
    </section>
    <?php endif; ?>

    <section style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;overflow:hidden;">
        <div style="padding:1rem 1.1rem;border-bottom:1px solid #d1e8dc;">
            <h2 style="font-size:.95rem;color:#087A48;font-weight:700;">Student Marks</h2>
            <p style="font-size:.78rem;color:#666;margin-top:.25rem;">Recorded results for this assessment.</p>
        </div>
        <?php if (empty($marks)): ?>
        <p style="padding:1.5rem;color:#777;font-size:.85rem;">No student marks have been recorded yet.</p>
        <?php else: ?>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;min-width:600px;">
                <thead><tr style="background:#f0faf5;">
                    <th style="padding:.7rem 1rem;text-align:left;font-size:.75rem;color:#087A48;">Admission No.</th>
                    <th style="padding:.7rem 1rem;text-align:left;font-size:.75rem;color:#087A48;">Student</th>
                    <th style="padding:.7rem 1rem;text-align:right;font-size:.75rem;color:#087A48;">Percentage / Code</th>
                    <th style="padding:.7rem 1rem;text-align:left;font-size:.75rem;color:#087A48;">Grade</th>
                    <th style="padding:.7rem 1rem;text-align:left;font-size:.75rem;color:#087A48;">Date Marked</th>
                </tr></thead>
                <tbody>
                    <?php foreach ($marks as $mark):
                        if (empty($mark['is_marked'])) {
                            continue;
                        }
                        $score = $mark['score'] === null ? null : (float)$mark['score'];
                        $maximum = (float)($assessment['max_score'] ?? 0);
                        $percentage = $score !== null && $maximum > 0 ? $score / $maximum * 100 : ($mark['percentage'] !== null ? (float)$mark['percentage'] : null);
                    ?>
                    <tr style="border-top:1px solid #edf2ef;">
                        <td style="padding:.7rem 1rem;font-size:.82rem;"><?= htmlspecialchars($mark['admission_number'] ?? '') ?></td>
                        <td style="padding:.7rem 1rem;font-size:.82rem;"><?= htmlspecialchars(trim(($mark['first_name'] ?? '') . ' ' . ($mark['last_name'] ?? ''))) ?></td>
                        <td style="padding:.7rem 1rem;text-align:right;font-size:.82rem;"><?= !empty($mark['special_code']) ? htmlspecialchars($mark['special_code']) : ($percentage !== null ? number_format($percentage, 1) . '%' : '—') ?></td>
                        <td style="padding:.7rem 1rem;font-size:.82rem;"><?= htmlspecialchars($mark['grade_code'] ?? '—') ?></td>
                        <td style="padding:.7rem 1rem;font-size:.82rem;"><?= !empty($mark['marked_at']) ? htmlspecialchars(date('d M Y', strtotime($mark['marked_at']))) : '—' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </section>
</div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
