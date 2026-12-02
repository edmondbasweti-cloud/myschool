<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
?>
<div class="page-wrap">
<div class="page-content">
<div style="max-width:1000px;margin:0 auto;">

<!-- Header -->
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;flex-wrap:wrap;gap:0.75rem;">
    <div>
        <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;margin-bottom:2px;">
            <?= htmlspecialchars($teacher['first_name'].' '.$teacher['last_name']) ?>
        </h1>
        <p style="font-size:0.8rem;color:#666;"><a href="/teachers" style="color:#087A48;text-decoration:none;">Teachers</a> / Profile</p>
    </div>
    <div style="display:flex;gap:0.5rem;">
        <a href="/teachers/<?= $teacher['id'] ?>/edit" style="background:#087A48;color:#fff;padding:0.5rem 1rem;border-radius:7px;text-decoration:none;font-weight:600;font-size:0.875rem;">Edit</a>
        <form method="POST" action="/teachers/<?= $teacher['id'] ?>/delete" onsubmit="return confirm('Delete this teacher?');" style="display:inline;">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            <button type="submit" style="background:#fee2e2;color:#991b1b;padding:0.5rem 1rem;border:none;border-radius:7px;font-weight:600;cursor:pointer;font-size:0.875rem;">Delete</button>
        </form>
    </div>
</div>

<?php if (!empty($_SESSION['success'])): ?><div role="status" style="background:#eaf7ef;color:#17683d;padding:.7rem .9rem;border-radius:8px;margin-bottom:1rem;font-size:.83rem;"><?= htmlspecialchars((string)$_SESSION['success'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['success']); ?></div><?php endif; ?>
<?php if (!empty($_SESSION['error'])): ?><div role="alert" style="background:#fff1f0;color:#a23326;padding:.7rem .9rem;border-radius:8px;margin-bottom:1rem;font-size:.83rem;"><?= htmlspecialchars((string)$_SESSION['error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error']); ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 2fr;gap:1.25rem;">

    <!-- Left: Profile Card -->
    <div style="display:flex;flex-direction:column;gap:1.25rem;">
        <div style="background:#fff;border-radius:8px;border:1px solid #d1e8dc;padding:1.5rem;text-align:center;">
            <div style="width:72px;height:72px;border-radius:50%;background:#e6f4ee;display:flex;align-items:center;justify-content:center;font-size:1.5rem;font-weight:700;color:#087A48;margin:0 auto 1rem;">
                <?= strtoupper(substr($teacher['first_name'],0,1).substr($teacher['last_name'],0,1)) ?>
            </div>
            <h2 style="font-size:1rem;font-weight:700;color:#1a1a1a;margin-bottom:4px;"><?= htmlspecialchars($teacher['first_name'].' '.$teacher['last_name']) ?></h2>
            <p style="font-size:0.8rem;color:#666;margin-bottom:0.75rem;"><?= htmlspecialchars($teacher['email']) ?></p>
            <span style="background:#d1fae5;color:#065f46;padding:4px 12px;border-radius:20px;font-size:0.75rem;font-weight:600;">
                <?= $teacher['is_active'] ? 'Active' : 'Inactive' ?>
            </span>
        </div>

        <div style="background:#fff;border-radius:8px;border:1px solid #d1e8dc;padding:1.25rem;">
            <h3 style="font-size:0.85rem;font-weight:700;color:#087A48;margin-bottom:0.75rem;">Details</h3>
            <?php
            $details = [
                ['Employee No.', $teacher['employee_number']],
                ['Department',   $teacher['department']],
                ['Specialization',$teacher['specialization']],
                ['Qualification', $teacher['qualification']],
                ['Experience',    ($teacher['experience_years'] ?? 0).' years'],
                ['Phone',         $teacher['phone_number']],
                ['Office',        $teacher['office_number']],
                ['Joined',        $teacher['date_of_joining'] ? date('d M Y', strtotime($teacher['date_of_joining'])) : null],
            ];
            foreach ($details as [$label, $val]):
                if (!$val) continue;
            ?>
            <div style="display:flex;justify-content:space-between;padding:0.4rem 0;border-bottom:1px solid #f5f5f5;font-size:0.82rem;">
                <span style="color:#888;"><?= $label ?></span>
                <span style="font-weight:600;color:#1a1a1a;text-align:right;max-width:60%;"><?= htmlspecialchars($val) ?></span>
            </div>
            <?php endforeach; ?>
            <?php if ($teacher['is_form_teacher']): ?>
            <div style="margin-top:0.75rem;">
                <span style="background:#dbeafe;color:#1e40af;padding:4px 10px;border-radius:20px;font-size:0.75rem;font-weight:600;">Class Teacher<?= !empty($class_teacher_stream) ? ' · '.htmlspecialchars($class_teacher_stream['grade_name'].' '.$class_teacher_stream['name'], ENT_QUOTES, 'UTF-8') : '' ?></span>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right: Classes & Subjects -->
    <div style="display:flex;flex-direction:column;gap:1.25rem;">

        <div style="background:#fff;border-radius:8px;border:1px solid #bcdcc8;padding:1.25rem;">
            <h3 style="font-size:.9rem;font-weight:700;color:#087A48;margin-bottom:.25rem;">Class teacher assignment</h3>
            <p style="font-size:.75rem;color:#718078;margin-bottom:.8rem;">Assign this teacher to lead one grade stream. Leave the stream blank to remove the assignment.</p>
            <form method="POST" action="/teachers/<?= (int)$teacher['id'] ?>/assign-class-teacher" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:.65rem;align-items:end;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <label style="font-size:.73rem;font-weight:700;color:#53645a;">Grade
                    <select id="classTeacherGrade" style="display:block;width:100%;margin-top:.3rem;padding:.55rem .6rem;border:1px solid #d5e1d8;border-radius:6px;background:#fff;">
                        <option value="">Choose grade</option><?php foreach ($grades as $grade): ?><option value="<?= (int)$grade['id'] ?>"><?= htmlspecialchars($grade['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
                    </select>
                </label>
                <label style="font-size:.73rem;font-weight:700;color:#53645a;">Stream
                    <select name="stream_id" id="classTeacherStream" style="display:block;width:100%;margin-top:.3rem;padding:.55rem .6rem;border:1px solid #d5e1d8;border-radius:6px;background:#fff;">
                        <option value="">No class teacher assignment</option>
                    </select>
                </label>
                <label style="display:flex;gap:.4rem;align-items:flex-start;font-size:.72rem;color:#59675e;grid-column:1/-1;">
                    <input type="checkbox" name="allow_reassign" value="1" style="margin-top:.1rem;">
                    <span>Transfer this stream from its current class teacher, if assigned.</span>
                </label>
                <button type="submit" style="justify-self:start;background:#087A48;color:#fff;padding:.58rem .95rem;border:0;border-radius:7px;font-size:.8rem;font-weight:700;cursor:pointer;">Save class teacher</button>
            </form>
        </div>

        <!-- Subjects Taught -->
        <div style="background:#fff;border-radius:8px;border:1px solid #d1e8dc;padding:1.25rem;">
            <h3 style="font-size:0.9rem;font-weight:700;color:#087A48;margin-bottom:0.75rem;">Subjects Taught</h3>
            <p style="font-size:.75rem;color:#718078;margin:-.35rem 0 .8rem;">To remove a subject from this teacher, transfer its grade and stream class assignment below. Student and class records are preserved.</p>
            <?php if (empty($subjects_taught)): ?>
            <p style="font-size:0.85rem;color:#aaa;text-align:center;padding:1rem 0;">No subjects assigned yet.</p>
            <?php else: ?>
            <div style="display:flex;flex-wrap:wrap;gap:0.5rem;">
                <?php foreach ($subjects_taught as $s): ?>
                <span style="background:#e6f4ee;color:#087A48;padding:4px 12px;border-radius:20px;font-size:0.8rem;font-weight:600;">
                    <?= htmlspecialchars($s['code']) ?> — <?= htmlspecialchars($s['name']) ?>
                </span>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Assign classes directly from the teacher profile -->
        <div style="background:#fff;border-radius:8px;border:1px solid #d1e8dc;padding:1.25rem;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:.75rem;flex-wrap:wrap;margin-bottom:.85rem;">
                <div><h3 style="font-size:.9rem;font-weight:700;color:#087A48;">Assign subject classes</h3><p style="font-size:.75rem;color:#718078;margin-top:.2rem;">Choose a grade and stream, then assign one or more subjects.</p></div>
            </div>
            <form method="POST" action="/teachers/<?= (int)$teacher['id'] ?>/assign-classes" style="display:grid;gap:.8rem;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:.65rem;">
                    <label style="font-size:.73rem;font-weight:700;color:#53645a;">Academic year
                        <input type="number" name="academic_year" value="<?= date('Y') ?>" min="2020" max="2100" required style="display:block;width:100%;box-sizing:border-box;margin-top:.3rem;padding:.5rem .6rem;border:1px solid #d5e1d8;border-radius:6px;">
                    </label>
                    <label style="font-size:.73rem;font-weight:700;color:#53645a;">Grade
                        <select name="grade_id" id="assignGrade" required style="display:block;width:100%;margin-top:.3rem;padding:.55rem .6rem;border:1px solid #d5e1d8;border-radius:6px;background:#fff;">
                            <option value="">Choose grade</option><?php foreach ($grades as $grade): ?><option value="<?= (int)$grade['id'] ?>" data-subject-group="<?= htmlspecialchars(\E2060\Support\SubjectCurriculum::groupForGrade((string)$grade['name'], (int)$grade['level']) ?? '', ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($grade['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
                        </select>
                    </label>
                    <label style="font-size:.73rem;font-weight:700;color:#53645a;">Stream
                        <select name="stream_id" id="assignStream" required style="display:block;width:100%;margin-top:.3rem;padding:.55rem .6rem;border:1px solid #d5e1d8;border-radius:6px;background:#fff;">
                            <option value="">Choose grade first</option>
                        </select>
                    </label>
                </div>
                <div>
                    <label for="subjectSearch" style="font-size:.73rem;font-weight:700;color:#53645a;">Subjects</label>
                    <input id="subjectSearch" type="search" placeholder="Search subjects" style="display:block;width:100%;box-sizing:border-box;margin:.3rem 0 .45rem;padding:.5rem .6rem;border:1px solid #d5e1d8;border-radius:6px;">
                    <p id="assignSubjectHint" style="font-size:.75rem;color:#718078;margin:0 0 .4rem;">Choose a grade to see subjects for its curriculum level.</p>
                    <style>#assignSubjectList label[hidden]{display:none!important}</style>
                    <div id="assignSubjectList" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:.4rem;max-height:190px;overflow:auto;padding:.55rem;border:1px solid #e5eee8;border-radius:7px;">
                        <?php foreach ($subjects as $subject): ?>
                        <?php
                            $subjectGroup = \E2060\Support\SubjectCurriculum::groupForDepartment($subject['department'] ?? null) ?? '';
                        ?>
                        <label data-subject-group="<?= $subjectGroup ?>" data-subject-search="<?= htmlspecialchars(strtolower($subject['name'].' '.$subject['code']), ENT_QUOTES, 'UTF-8') ?>" style="display:flex;align-items:center;gap:.45rem;padding:.35rem;font-size:.78rem;color:#394b40;">
                            <input type="checkbox" name="subject_ids[]" value="<?= (int)$subject['id'] ?>">
                            <span><?= htmlspecialchars($subject['name'], ENT_QUOTES, 'UTF-8') ?><?= !empty($subject['code']) ? ' · '.htmlspecialchars($subject['code'], ENT_QUOTES, 'UTF-8') : '' ?></span>
                        </label>
                        <?php endforeach; ?>
                        <?php if (!$subjects): ?><span style="font-size:.78rem;color:#8a958e;">Add subjects before assigning classes.</span><?php endif; ?>
                    </div>
                </div>
                <label style="display:flex;gap:.5rem;align-items:flex-start;font-size:.75rem;color:#59675e;">
                    <input type="checkbox" name="allow_reassign" value="1" style="margin-top:.15rem;">
                    <span>Reassign existing classes from another teacher. Leave unchecked to prevent accidental transfers.</span>
                </label>
                <div><button type="submit" style="background:#087A48;color:#fff;padding:.58rem .95rem;border:0;border-radius:7px;font-size:.8rem;font-weight:700;cursor:pointer;">Assign selected subjects</button></div>
            </form>
        </div>

        <!-- Classes -->
        <div style="background:#fff;border-radius:8px;border:1px solid #d1e8dc;padding:1.25rem;">
            <h3 style="font-size:0.9rem;font-weight:700;color:#087A48;margin-bottom:0.75rem;">Classes</h3>
            <?php if (empty($classes)): ?>
            <p style="font-size:0.85rem;color:#aaa;text-align:center;padding:1rem 0;">No classes assigned yet.</p>
            <?php else: ?>
            <table style="width:100%;border-collapse:collapse;">
                <thead>
                    <tr style="background:#f0faf5;">
                        <th style="padding:0.5rem 0.75rem;text-align:left;font-size:0.75rem;font-weight:700;color:#087A48;text-transform:uppercase;">Subject</th>
                        <th style="padding:0.5rem 0.75rem;text-align:left;font-size:0.75rem;font-weight:700;color:#087A48;text-transform:uppercase;">Grade</th>
                        <th style="padding:0.5rem 0.75rem;text-align:left;font-size:0.75rem;font-weight:700;color:#087A48;text-transform:uppercase;">Stream</th>
                        <?php if (!empty($can_manage_teacher_assignments)): ?><th style="padding:0.5rem 0.75rem;text-align:left;font-size:0.75rem;font-weight:700;color:#087A48;text-transform:uppercase;">Transfer assignment</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($classes as $c): ?>
                <tr style="border-bottom:1px solid #f5f5f5;">
                    <td style="padding:0.5rem 0.75rem;font-size:0.85rem;font-weight:600;color:#1a1a1a;"><?= htmlspecialchars($c['subject_name']) ?></td>
                    <td style="padding:0.5rem 0.75rem;font-size:0.85rem;color:#444;"><?= htmlspecialchars($c['grade_name']) ?></td>
                    <td style="padding:0.5rem 0.75rem;font-size:0.85rem;color:#444;"><?= htmlspecialchars($c['stream_name']) ?></td>
                    <?php if (!empty($can_manage_teacher_assignments)): ?><td style="padding:0.5rem 0.75rem;">
                        <?php if (!empty($other_teachers)): ?>
                        <form method="POST" action="/teachers/<?= (int)$teacher['id'] ?>/transfer-class" onsubmit="return confirm('Transfer this class assignment to the selected teacher?');" style="display:flex;align-items:center;gap:.4rem;min-width:220px;">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="class_id" value="<?= (int)$c['id'] ?>">
                            <label style="display:flex;align-items:center;gap:.3rem;font-size:.7rem;color:#59675e;">To
                                <select name="target_teacher_id" aria-label="Transfer <?= htmlspecialchars($c['subject_name'].' · '.$c['grade_name'].' '.$c['stream_name'], ENT_QUOTES, 'UTF-8') ?> to" required style="min-width:145px;padding:.4rem;border:1px solid #d5e1d8;border-radius:6px;background:#fff;">
                                    <option value="">Choose teacher</option>
                                    <?php foreach ($other_teachers as $otherTeacher): ?>
                                    <option value="<?= (int)$otherTeacher['id'] ?>"><?= htmlspecialchars($otherTeacher['first_name'].' '.$otherTeacher['last_name'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <button type="submit" style="background:#f0faf5;color:#087A48;padding:.42rem .65rem;border:1px solid #bcdcc8;border-radius:6px;font-size:.75rem;font-weight:700;cursor:pointer;">Transfer</button>
                        </form>
                        <?php else: ?>
                        <span style="font-size:.75rem;color:#718078;">No other active teachers available.</span>
                        <?php endif; ?>
                    </td><?php endif; ?>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

    </div>
</div>

</div>
</div>
</div>

<script>
const assignmentStreams = <?= json_encode($streams, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>;
const classTeacherStreams = <?= json_encode($class_teacher_streams, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>;
const currentClassTeacherStreamId = <?= (int)($class_teacher_stream['id'] ?? 0) ?>;
const classTeacherGradePicker = document.getElementById('classTeacherGrade');
const classTeacherStreamPicker = document.getElementById('classTeacherStream');
function populateClassTeacherStreams(selectedId = '') {
    classTeacherStreamPicker.innerHTML = '<option value="">No class teacher assignment</option>';
    classTeacherStreams.filter(stream => String(stream.grade_id) === classTeacherGradePicker.value).forEach(stream => {
        const option = document.createElement('option');
        option.value = stream.id;
        option.textContent = `${stream.grade_name} · ${stream.name}`;
        option.selected = String(stream.id) === String(selectedId);
        classTeacherStreamPicker.appendChild(option);
    });
}
classTeacherGradePicker.addEventListener('change', () => populateClassTeacherStreams());
if (currentClassTeacherStreamId) {
    const currentStream = classTeacherStreams.find(stream => Number(stream.id) === currentClassTeacherStreamId);
    if (currentStream) {
        classTeacherGradePicker.value = currentStream.grade_id;
        populateClassTeacherStreams(currentClassTeacherStreamId);
    }
}
const gradePicker = document.getElementById('assignGrade');
const streamPicker = document.getElementById('assignStream');
const subjectSearch = document.getElementById('subjectSearch');
const subjectHint = document.getElementById('assignSubjectHint');
const subjectLabels = [...document.querySelectorAll('#assignSubjectList label')];
function filterSubjects() {
    const group = gradePicker.selectedOptions[0]?.dataset.subjectGroup || '';
    const query = subjectSearch.value.trim().toLowerCase();
    let visibleCount = 0;
    subjectLabels.forEach(label => {
        const matchesGrade = Boolean(group) && label.dataset.subjectGroup === group;
        const matchesSearch = label.dataset.subjectSearch.includes(query);
        label.hidden = !(matchesGrade && matchesSearch);
        if (matchesGrade && matchesSearch) visibleCount++;
        if (!matchesGrade) label.querySelector('input').checked = false;
    });
    subjectHint.hidden = visibleCount > 0;
    if (!gradePicker.value) {
        subjectHint.textContent = 'Choose a grade to see subjects for its curriculum level.';
    } else if (visibleCount === 0) {
        subjectHint.textContent = query
            ? 'No subjects match your search for this grade.'
            : 'No subjects are classified for this grade. Check the department on the Subjects page.';
    }
}
gradePicker.addEventListener('change', () => {
    streamPicker.innerHTML = '<option value="">Choose stream</option>';
    assignmentStreams.filter(stream => String(stream.grade_id) === gradePicker.value).forEach(stream => {
        const option = document.createElement('option'); option.value = stream.id; option.textContent = stream.name; streamPicker.appendChild(option);
    });
    filterSubjects();
});
subjectSearch.addEventListener('input', filterSubjects);
filterSubjects();
</script>

<?php
$content = ob_get_clean();
require BASE_PATH . '/views/layout/app.php';
?>
