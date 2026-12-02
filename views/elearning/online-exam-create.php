<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$e = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>
<style>
.online-exam-page{max-width:1100px;margin:0 auto;color:#19392c}.exam-header{display:flex;justify-content:space-between;align-items:flex-start;gap:.8rem;flex-wrap:wrap;margin-bottom:1rem}.exam-header h1{margin:0;color:#087a48;font-size:1.4rem}.exam-header p{margin:.3rem 0 0;color:#718078;font-size:.8rem}.exam-card{padding:1rem;background:#fff;border:1px solid #e1eae4;border-radius:11px;margin-bottom:.8rem}.exam-form{display:grid;gap:.8rem}.exam-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.75rem}.exam-form label{display:grid;gap:.3rem;color:#506258;font-size:.72rem;font-weight:750}.exam-form input,.exam-form select,.exam-form textarea{width:100%;min-height:40px;padding:.55rem .65rem;border:1px solid #d8e4dc;border-radius:7px;background:#fff;color:#203b2e;font:inherit}.exam-form textarea{min-height:76px;resize:vertical}.exam-field-wide{grid-column:1/-1}.exam-question{display:grid;gap:.7rem;padding:.9rem;border:1px solid #e4ece7;border-radius:9px;background:#fbfdfb}.exam-question-head{display:flex;justify-content:space-between;align-items:center;gap:.6rem}.exam-question-head strong{font-size:.82rem}.exam-options{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.55rem}.exam-options[hidden],[data-choice-group][hidden]{display:none!important}.exam-answer-choices{display:flex;gap:.85rem;flex-wrap:wrap}.exam-answer-choices label{display:flex;align-items:center;gap:.35rem}.exam-answer-choices input{width:16px;min-height:16px}.exam-actions{display:flex;gap:.5rem;flex-wrap:wrap}.exam-btn{display:inline-flex;align-items:center;justify-content:center;min-height:39px;padding:.5rem .75rem;border:1px solid #dce8e0;border-radius:8px;background:#fff;color:#315340;text-decoration:none;font-size:.75rem;font-weight:750;cursor:pointer}.exam-btn.primary{background:#087a48;border-color:#087a48;color:#fff}.exam-note{padding:.75rem .85rem;border-radius:8px;background:#f0f8f3;color:#4e6858;font-size:.76rem;line-height:1.5}.exam-alert{margin-bottom:.8rem;padding:.7rem .85rem;border-radius:8px;font-size:.8rem}.exam-alert.error{background:#fff0ef;color:#a12c23}.exam-alert.success{background:#eaf7ef;color:#17683d}
@media(max-width:600px){.online-exam-page{padding:0 .65rem}.exam-card{padding:.75rem}.exam-fields,.exam-options{grid-template-columns:1fr}.exam-field-wide{grid-column:auto}.exam-actions .exam-btn{flex:1}}
</style>
<div class="page-wrap"><div class="page-content"><main class="online-exam-page">
    <?php if (is_array($flash ?? null)): ?><div class="exam-alert <?= $e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= $e($flash['text']) ?></div><?php endif; ?>
    <header class="exam-header"><div><h1>Create an online exam</h1><p><?= $e($course['title']) ?> · <?= $e($course['grade_name'] . ' ' . $course['stream_name']) ?> · <?= $e($course['subject_name']) ?></p></div><a class="exam-btn" href="/elearning/courses/<?= (int)$course['id'] ?>">Back to course</a></header>
    <div class="exam-card">
        <form class="exam-form" method="post" action="/elearning/courses/<?= (int)$course['id'] ?>/exams" id="online-exam-form">
            <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token'] ?? '') ?>">
            <div class="exam-fields">
                <label>Exam title<input name="title" maxlength="180" required></label>
                <label>Term<select name="term" required><option value="1">Term 1</option><option value="2">Term 2</option><option value="3">Term 3</option></select></label>
                <label class="exam-field-wide">Instructions<textarea name="instructions" maxlength="4000" placeholder="Explain how students should complete this exam."></textarea></label>
                <label>Opens at (optional)<input type="datetime-local" name="opens_at"></label>
                <label>Closes at (optional)<input type="datetime-local" name="closes_at"></label>
            </div>
            <div class="exam-note">This exam is published when saved. Enrolled students can take it once it opens. Multiple-choice and True/False answers are marked automatically and stored with the eLearning exam results.</div>
            <div id="exam-questions" class="exam-form">
                <div class="exam-question">
                    <div class="exam-question-head"><strong>Question 1</strong></div>
                    <label>Question type<select data-question-type name="questions[0][type]"><option value="multiple_choice">Multiple choice</option><option value="true_false">True / False</option></select></label>
                    <label>Question<input name="questions[0][prompt]" maxlength="2000" required placeholder="Write the question"></label>
                    <label>Points<input type="number" name="questions[0][points]" min="1" max="999" value="1" required></label>
                    <div data-choice-group="multiple_choice" class="exam-options">
                        <?php foreach (['A','B','C','D'] as $index => $letter): ?>
                            <label>Option <?= $letter ?><input name="questions[0][options][]" maxlength="500" required></label>
                        <?php endforeach; ?>
                        <fieldset class="exam-field-wide" style="border:0;padding:0"><legend style="font-size:.72rem;font-weight:750;color:#506258;margin-bottom:.4rem">Correct answer</legend><div class="exam-answer-choices">
                            <?php foreach (['A','B','C','D'] as $index => $letter): ?><label><input type="radio" name="questions[0][correct_index]" value="<?= $index ?>" required> <?= $letter ?></label><?php endforeach; ?>
                        </div></fieldset>
                    </div>
                    <div data-choice-group="true_false" class="exam-answer-choices" hidden>
                        <label><input type="radio" name="questions[0][correct_index]" value="0" required> True</label>
                        <label><input type="radio" name="questions[0][correct_index]" value="1" required> False</label>
                    </div>
                    <button class="exam-btn" type="button" data-remove-question hidden>Remove question</button>
                </div>
            </div>
            <div class="exam-actions"><button class="exam-btn" type="button" id="add-exam-question">Add question</button><button class="exam-btn primary" type="submit">Create online exam</button></div>
        </form>
    </div>
</main></div></div>
<template id="exam-question-template">
    <div class="exam-question">
        <div class="exam-question-head"><strong></strong><button class="exam-btn" type="button" data-remove-question>Remove question</button></div>
        <label>Question type<select data-question-type name="questions[__INDEX__][type]"><option value="multiple_choice">Multiple choice</option><option value="true_false">True / False</option></select></label>
        <label>Question<input name="questions[__INDEX__][prompt]" maxlength="2000" required placeholder="Write the question"></label>
        <label>Points<input type="number" name="questions[__INDEX__][points]" min="1" max="999" value="1" required></label>
        <div data-choice-group="multiple_choice" class="exam-options">
            <label>Option A<input name="questions[__INDEX__][options][]" maxlength="500" required></label>
            <label>Option B<input name="questions[__INDEX__][options][]" maxlength="500" required></label>
            <label>Option C<input name="questions[__INDEX__][options][]" maxlength="500" required></label>
            <label>Option D<input name="questions[__INDEX__][options][]" maxlength="500" required></label>
            <fieldset class="exam-field-wide" style="border:0;padding:0"><legend style="font-size:.72rem;font-weight:750;color:#506258;margin-bottom:.4rem">Correct answer</legend><div class="exam-answer-choices">
                <label><input type="radio" name="questions[__INDEX__][correct_index]" value="0" required> A</label>
                <label><input type="radio" name="questions[__INDEX__][correct_index]" value="1" required> B</label>
                <label><input type="radio" name="questions[__INDEX__][correct_index]" value="2" required> C</label>
                <label><input type="radio" name="questions[__INDEX__][correct_index]" value="3" required> D</label>
            </div></fieldset>
        </div>
        <div data-choice-group="true_false" class="exam-answer-choices" hidden>
            <label><input type="radio" name="questions[__INDEX__][correct_index]" value="0" required> True</label>
            <label><input type="radio" name="questions[__INDEX__][correct_index]" value="1" required> False</label>
        </div>
    </div>
</template>
<script>
(() => {
    const list = document.getElementById('exam-questions');
    const template = document.getElementById('exam-question-template');
    const addButton = document.getElementById('add-exam-question');
    let nextIndex = 1;
    const refreshQuestions = () => {
        const questions = list.querySelectorAll('.exam-question');
        questions.forEach((question, index) => {
            question.querySelector('.exam-question-head strong').textContent = `Question ${index + 1}`;
        });
        addButton.disabled = questions.length >= 50;
    };
    const updateQuestion = (question) => {
        const type = question.querySelector('[data-question-type]').value;
        question.querySelectorAll('[data-choice-group]').forEach(group => {
            const active = group.dataset.choiceGroup === type;
            group.hidden = !active;
            group.querySelectorAll('input').forEach(input => { input.disabled = !active; });
        });
    };
    const bindQuestion = question => {
        question.querySelector('[data-question-type]').addEventListener('change', () => updateQuestion(question));
        const removeButton = question.querySelector('[data-remove-question]');
        if (removeButton) removeButton.addEventListener('click', () => {
            question.remove();
            refreshQuestions();
        });
        updateQuestion(question);
    };
    list.querySelectorAll('.exam-question').forEach(bindQuestion);
    refreshQuestions();
    addButton.addEventListener('click', () => {
        const questions = list.querySelectorAll('.exam-question');
        if (questions.length >= 50) return;
        const question = template.content.firstElementChild.cloneNode(true);
        const index = nextIndex++;
        question.querySelectorAll('[name]').forEach(input => {
            input.name = input.name.replaceAll('__INDEX__', String(index));
        });
        list.appendChild(question);
        bindQuestion(question);
        refreshQuestions();
    });
})();
</script>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
