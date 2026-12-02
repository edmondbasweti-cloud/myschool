<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$e = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>
<style>
.online-exam-page{max-width:1100px;margin:0 auto;color:#19392c}.exam-header{display:flex;justify-content:space-between;align-items:flex-start;gap:.8rem;flex-wrap:wrap;margin-bottom:1rem;padding:1rem;background:linear-gradient(120deg,#f0f8f3,#fff);border:1px solid #dfebe3;border-radius:12px}.exam-header h1{margin:0;color:#087a48;font-size:1.35rem}.exam-header p{margin:.35rem 0 0;color:#718078;font-size:.78rem}.exam-meta{display:flex;gap:.35rem;flex-wrap:wrap;margin-top:.6rem}.exam-chip{padding:.2rem .5rem;border-radius:999px;background:#e9f3ed;color:#42604e;font-size:.66rem;font-weight:750}.exam-btn{display:inline-flex;align-items:center;justify-content:center;min-height:39px;padding:.5rem .75rem;border:1px solid #dce8e0;border-radius:8px;background:#fff;color:#315340;text-decoration:none;font-size:.75rem;font-weight:750;cursor:pointer}.exam-btn.primary{background:#087a48;border-color:#087a48;color:#fff}.exam-card{padding:1rem;background:#fff;border:1px solid #e1eae4;border-radius:11px;margin-bottom:.8rem}.exam-card h2{margin:0 0 .65rem;color:#223c30;font-size:.95rem}.exam-alert{margin-bottom:.8rem;padding:.7rem .85rem;border-radius:8px;font-size:.8rem}.exam-alert.error{background:#fff0ef;color:#a12c23}.exam-alert.success{background:#eaf7ef;color:#17683d}.exam-instructions{margin:0 0 .8rem;color:#54645b;font-size:.8rem;line-height:1.6;white-space:pre-wrap}.exam-question{padding:.8rem 0;border-top:1px solid #edf2ee}.exam-question:first-of-type{border-top:0;padding-top:0}.exam-question h3{margin:0;color:#263d30;font-size:.84rem;line-height:1.5}.exam-question small{display:block;margin-top:.2rem;color:#77847b;font-size:.68rem}.exam-choices{display:grid;gap:.4rem;margin-top:.55rem}.exam-choice{display:flex;align-items:flex-start;gap:.45rem;padding:.55rem .65rem;border:1px solid #e5eee8;border-radius:7px;color:#405449;font-size:.78rem}.exam-choice input{margin:.12rem 0 0;accent-color:#087a48}.exam-choice.correct{background:#eaf7ef;border-color:#cce7d4;color:#17683d}.exam-submit-row{display:flex;justify-content:flex-end;margin-top:.8rem}.exam-score{display:flex;align-items:center;justify-content:space-between;gap:.7rem;padding:.85rem 1rem;border-radius:9px;background:#f0f8f3}.exam-score span{color:#5d7164;font-size:.75rem}.exam-score strong{color:#17683d;font-size:1.15rem}.exam-table-wrap{overflow:auto}.exam-table{width:100%;border-collapse:collapse;min-width:600px}.exam-table th,.exam-table td{padding:.6rem .7rem;border-bottom:1px solid #edf2ee;text-align:left;font-size:.75rem}.exam-table th{color:#718078;font-size:.66rem;text-transform:uppercase;letter-spacing:.04em}
@media(max-width:600px){.online-exam-page{padding:0 .65rem}.exam-card{padding:.75rem}.exam-score{align-items:flex-start;flex-direction:column}}
</style>
<div class="page-wrap"><div class="page-content"><main class="online-exam-page">
    <?php if (is_array($flash ?? null)): ?><div class="exam-alert <?= $e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= $e($flash['text']) ?></div><?php endif; ?>
    <header class="exam-header"><div><h1><?= $e($exam['title']) ?></h1><p><?= $e($exam['subject_name']) ?> · <?= $e($exam['grade_name'] . ' ' . $exam['stream_name']) ?> · <?= $e($exam['academic_year']) ?> · Term <?= (int)$exam['term'] ?></p><div class="exam-meta"><span class="exam-chip"><?= (int)$exam['exam_max_points'] ?> points</span><span class="exam-chip"><?= $e($exam['status']) ?></span><?php if ($exam['opens_at']): ?><span class="exam-chip">Opens <?= $e(date('M j, Y H:i', strtotime($exam['opens_at']))) ?></span><?php endif; ?><?php if ($exam['closes_at']): ?><span class="exam-chip">Closes <?= $e(date('M j, Y H:i', strtotime($exam['closes_at']))) ?></span><?php endif; ?></div></div><a class="exam-btn" href="/elearning/courses/<?= (int)$exam['course_id'] ?>">Back to course</a></header>
    <section class="exam-card">
        <?php if (!empty($exam['instructions'])): ?><p class="exam-instructions"><?= $e($exam['instructions']) ?></p><?php endif; ?>
        <?php if ($manager): ?>
            <h2>Answer key</h2>
            <?php foreach ($questions as $index => $question): ?><article class="exam-question"><h3><?= $index + 1 ?>. <?= $e($question['prompt']) ?></h3><small><?= (int)$question['points'] ?> point<?= (int)$question['points'] === 1 ? '' : 's' ?> · <?= $question['type'] === 'true_false' ? 'True / False' : 'Multiple choice' ?></small><div class="exam-choices">
                <?php foreach ($question['options'] as $option): ?><div class="exam-choice<?= $option['is_correct'] ? ' correct' : '' ?>"><?= $e($option['text']) ?><?= $option['is_correct'] ? ' · Correct answer' : '' ?></div><?php endforeach; ?>
            </div></article><?php endforeach; ?>
        <?php elseif ($attempt && $attempt['status'] === 'Submitted'): ?>
            <h2>eLearning exam result</h2><div class="exam-score"><span>Your result is saved in eLearning and kept separate from academic assessment marks.</span><strong><?= number_format((float)$attempt['percentage'], 1) ?>%</strong></div>
            <p class="exam-instructions" style="margin:.75rem 0 0">Submitted <?= $e(date('M j, Y H:i', strtotime($attempt['submitted_at']))) ?>.</p>
        <?php elseif ($attempt && $attempt['status'] === 'InProgress'): ?>
            <h2>Answer the questions</h2><form method="post" action="/elearning/exams/<?= (int)$exam['id'] ?>/submit" onsubmit="return confirm('Submit your exam now? You will not be able to change your answers afterwards.');">
                <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token'] ?? '') ?>"><input type="hidden" name="attempt_id" value="<?= (int)$attempt['id'] ?>">
                <?php foreach ($questions as $index => $question): ?><fieldset class="exam-question" style="border-left:0;border-right:0;border-bottom:0;padding-left:0;padding-right:0"><legend><h3><?= $index + 1 ?>. <?= $e($question['prompt']) ?></h3><small><?= (int)$question['points'] ?> point<?= (int)$question['points'] === 1 ? '' : 's' ?></small></legend><div class="exam-choices">
                    <?php foreach ($question['options'] as $option): ?><label class="exam-choice"><input type="radio" name="answers[<?= (int)$question['id'] ?>]" value="<?= (int)$option['id'] ?>"> <?= $e($option['text']) ?></label><?php endforeach; ?>
                </div></fieldset><?php endforeach; ?>
                <div class="exam-submit-row"><button class="exam-btn primary" type="submit">Submit and auto-mark exam</button></div>
            </form>
        <?php elseif ($isOpen): ?>
            <h2>Ready to begin?</h2><p class="exam-instructions">This exam allows one attempt. Your answers will be auto-marked and saved to the eLearning exam results when you submit.</p>
            <form method="post" action="/elearning/exams/<?= (int)$exam['id'] ?>/start" onsubmit="return confirm('Start your one allowed attempt now?');"><input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token'] ?? '') ?>"><button class="exam-btn primary" type="submit">Start exam</button></form>
        <?php else: ?>
            <h2>Exam not open</h2><p class="exam-instructions">This exam is not currently accepting new attempts. Check the opening and closing times with your teacher.</p>
        <?php endif; ?>
    </section>
    <?php if ($manager): ?><section class="exam-card"><h2>Student results · <?= count($results) ?> enrolled attempt<?= count($results) === 1 ? '' : 's' ?></h2>
        <?php if (!$results): ?><p class="exam-instructions">No students have started this exam yet.</p><?php else: ?><div class="exam-table-wrap"><table class="exam-table"><thead><tr><th>Student</th><th>Admission number</th><th>Status</th><th>Percentage</th><th>Submitted</th></tr></thead><tbody>
            <?php foreach ($results as $result): ?><tr><td><?= $e($result['first_name'] . ' ' . $result['last_name']) ?></td><td><?= $e($result['admission_number']) ?></td><td><?= $e($result['status']) ?></td><td><?= $result['score_points'] === null ? '—' : number_format((float)$result['percentage'], 1) . '%' ?></td><td><?= $result['submitted_at'] ? $e(date('M j, Y H:i', strtotime($result['submitted_at']))) : '—' ?></td></tr><?php endforeach; ?>
        </tbody></table></div><?php endif; ?>
    </section><?php endif; ?>
</main></div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
