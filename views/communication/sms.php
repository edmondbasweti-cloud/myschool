<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$stats = $stats ?? [];
?>
<style>
    .single-results-card{margin-bottom:1.25rem;padding:1.1rem;background:#fff;border:1px solid #d1e8dc;border-radius:10px}
    .single-results-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.8rem;align-items:end}
    .single-results-field label{display:block;margin-bottom:.3rem;color:#444;font-size:.78rem;font-weight:650}
    .single-results-field input,.single-results-field select{width:100%;min-height:40px;padding:.5rem .65rem;border:1px solid #ccd9d0;border-radius:7px;background:#fff;font:inherit;font-size:.82rem}
    .single-results-options{display:none;max-height:210px;overflow:auto;margin-top:.35rem;border:1px solid #d1e8dc;border-radius:7px;background:#fff}
    .single-results-option{padding:.6rem .7rem;border-bottom:1px solid #edf2ee}
    .single-results-option:last-child{border-bottom:0}
    .single-results-option strong{display:block;margin-bottom:.35rem;color:#34483b;font-size:.78rem}
    .single-results-option button{margin:.15rem .25rem .1rem 0;padding:.35rem .5rem;border:1px solid #cfe4d5;border-radius:5px;background:#f0faf5;color:#087a48;cursor:pointer;font-size:.72rem}
    .single-results-status{min-height:1rem;margin:.35rem 0 0;color:#758178;font-size:.72rem}
    @media(max-width:850px){.single-results-grid{grid-template-columns:1fr 1fr}.single-results-submit{grid-column:1/-1}}
    @media(max-width:560px){.single-results-grid{grid-template-columns:1fr}.single-results-submit{grid-column:auto}}
</style>
<div class="page-wrap"><div class="page-content" style=width:100%;">

<div style="margin-bottom:1.25rem;">
    <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;">SMS Centre</h1>
    <p style="font-size:.8rem;color:#666;">Send exam results or compose a custom SMS for one person or a group.</p>
    <a href="#smsComposer" onclick="document.getElementById('groupSelect').value='single';toggleClass('single')" style="display:inline-flex;margin-top:.55rem;padding:.48rem .7rem;border:1px solid #087A48;border-radius:6px;color:#087A48;text-decoration:none;font-size:.78rem;font-weight:700;">Compose custom message to one person</a>
</div>

<?php if (!empty($_SESSION['sms_success'])): ?>
<div style="background:#d1fae5;border:1px solid #6ee7b7;color:#065f46;padding:.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.875rem;">
    ✓ <?= htmlspecialchars($_SESSION['sms_success']); unset($_SESSION['sms_success']); ?>
</div>
<?php endif; ?>
<?php if (!empty($_SESSION['sms_error'])): ?>
<div style="background:#fee2e2;border:1px solid #fca5a5;color:#991b1b;padding:.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:.875rem;">
    ✗ <?= htmlspecialchars($_SESSION['sms_error']); unset($_SESSION['sms_error']); ?>
</div>
<?php endif; ?>

<?php if (!empty($canSendResults)): ?>
<section class="single-results-card" aria-labelledby="single-results-title">
    <h2 id="single-results-title" style="font-size:1rem;font-weight:700;color:#087A48;margin:0 0 .35rem;">Send exam results to one parent or guardian</h2>
    <p style="font-size:.77rem;color:#68796f;margin:0 0 .9rem;">Select an exam, find a student, then choose the saved parent or guardian number. The SMS includes that student’s subject results and fee balance.</p>
    <?php if (empty($assessments)): ?>
        <p style="font-size:.8rem;color:#758178;margin:0;">No exam results are available to send.</p>
    <?php else: ?>
    <form method="POST" action="/assessments/send-exam-results" onsubmit="return confirm('Send this student’s exam results and fee balance to the selected parent or guardian?')">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="scope" value="student">
        <input type="hidden" name="scope_id" id="singleResultStudentId" value="">
        <input type="hidden" name="recipient_phone" id="singleResultPhone" value="">
        <input type="hidden" name="return_to" value="sms">
        <div class="single-results-grid">
            <div class="single-results-field">
                <label for="singleResultAssessment">Exam</label>
                <select id="singleResultAssessment" name="assessment_id" required>
                    <option value="">Select an exam</option>
                    <?php foreach ($assessments as $assessment): ?>
                    <?php $assessmentLabel = $assessment['title'] . ' · ' . $assessment['assessment_type'] . ' · ' . $assessment['academic_year'] . ' · Term ' . $assessment['term'] . ($assessment['assessment_date'] ? ' · ' . $assessment['assessment_date'] : ''); ?>
                    <option value="<?= (int)$assessment['id'] ?>"><?= htmlspecialchars($assessmentLabel, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="single-results-field">
                <label for="singleResultSearch">Student</label>
                <input id="singleResultSearch" type="search" autocomplete="off" placeholder="Search name or admission number">
                <div id="singleResultOptions" class="single-results-options" role="listbox" aria-label="Student and guardian contacts"></div>
                <p id="singleResultStatus" class="single-results-status" aria-live="polite">Search by student name or admission number.</p>
            </div>
            <div class="single-results-submit">
                <button id="singleResultSubmit" type="submit" disabled style="width:100%;background:#087A48;color:#fff;padding:.65rem 1rem;border:0;border-radius:7px;font-weight:700;cursor:pointer;">Send results SMS</button>
            </div>
        </div>
    </form>
    <?php endif; ?>
</section>
<?php endif; ?>

<!-- Stats -->
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:.75rem;margin-bottom:1.25rem;">
    <?php foreach ([
        ['Sent Today',   $stats['today']         ?? 0, '#087A48'],
        ['This Month',   $stats['this_month']     ?? 0, '#059669'],
        ['Delivery Rate',$stats['delivery_rate'] ? $stats['delivery_rate'].'%' : '—', '#1d4ed8'],
        ['Failed',       $stats['failed']         ?? 0, '#ef4444'],
    ] as [$label,$val,$color]): ?>
    <div style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:1rem;text-align:center;">
        <p style="font-size:1.5rem;font-weight:700;color:<?= $color ?>;"><?= $val ?></p>
        <p style="font-size:.75rem;color:#666;"><?= $label ?></p>
    </div>
    <?php endforeach; ?>
</div>

<div style="display:grid;grid-template-columns:1fr 1.4fr;gap:1.25rem;">

<!-- Compose -->
<div id="smsComposer" style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:1.25rem;">
    <h2 style="font-size:.95rem;font-weight:700;color:#087A48;margin-bottom:.3rem;">Compose a custom SMS</h2>
    <p style="font-size:.74rem;color:#758178;margin:0 0 1rem;">Choose “One person” to select an individual student’s parent or guardian, then enter your own message below.</p>
    <form method="POST" action="/sms/send" style="display:flex;flex-direction:column;gap:.75rem;">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">

        <div>
            <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Recipient Group</label>
            <select name="group" id="groupSelect" onchange="toggleClass(this.value)" style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.85rem;">
                <option value="all_parents">All Parents</option>
                <?php foreach ($classes as $c): ?>
                <option value="class_<?= $c['id'] ?>"><?= htmlspecialchars($c['label']) ?> — Parents</option>
                <?php endforeach; ?>
                <option value="single">One person — custom message</option>
                <option value="manual">Manual (enter numbers below)</option>
            </select>
        </div>

        <div id="singleRow" style="display:none;border:1px solid #d1e8dc;background:#f7fbf8;border-radius:7px;padding:.75rem;">
            <p style="font-size:.73rem;color:#68796f;margin:0 0 .65rem;">Select a saved parent/guardian contact or enter one phone number. Your custom message will be sent only to that recipient.</p>
            <label for="studentSearch" style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Find student</label>
            <input type="search" id="studentSearch" autocomplete="off" placeholder="Type a name or admission number" style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.85rem;">
            <div id="studentResults" role="listbox" aria-label="Student search results" style="display:none;max-height:180px;overflow-y:auto;background:#fff;border:1px solid #d1e8dc;border-radius:6px;margin-top:.35rem;"></div>
            <label for="singlePhone" style="font-size:.8rem;font-weight:600;color:#444;display:block;margin:.7rem 0 4px;">Recipient phone number</label>
            <input type="tel" name="single_phone" id="singlePhone" inputmode="tel" placeholder="Select a student's contact or type a number" style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.85rem;">
            <p id="studentSearchStatus" aria-live="polite" style="font-size:.72rem;color:#758178;margin:.35rem 0 0;">Choose a contact from student search, or enter any phone number.</p>
        </div>

        <div id="manualRow" style="display:none;">
            <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Phone Numbers <span style="font-weight:400;color:#888;">(comma-separated, e.g. 0712345678,0723456789)</span></label>
            <textarea name="phones" rows="2" style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.85rem;resize:vertical;" placeholder="0712345678, 0723456789"></textarea>
        </div>

        <div>
            <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Message</label>
            <textarea name="message" id="smsText" rows="5" maxlength="160" required
                placeholder="Type your message (max 160 characters)..."
                style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.85rem;resize:vertical;"
                oninput="document.getElementById('charCount').textContent=this.value.length"></textarea>
            <p style="font-size:.72rem;color:#888;text-align:right;margin-top:2px;"><span id="charCount">0</span>/160</p>
        </div>

        <button type="submit" style="background:#087A48;color:#fff;padding:.6rem 1.25rem;border:none;border-radius:6px;font-weight:600;cursor:pointer;font-size:.875rem;display:flex;align-items:center;justify-content:center;gap:.4rem;">
            <svg style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
            Send SMS
        </button>
        <p style="font-size:.72rem;color:#758178;margin:0;">Supports 2,000+ recipients; numbers are split into provider batches of up to 1,000.</p>
    </form>
</div>

<!-- History -->
<div style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:1.25rem;overflow:hidden;">
    <h2 style="font-size:.95rem;font-weight:700;color:#087A48;margin-bottom:1rem;">Recent SMS (last 50)</h2>
    <?php if (empty($history)): ?>
    <div style="text-align:center;padding:2rem;color:#aaa;font-size:.85rem;">No SMS sent yet.</div>
    <?php else: ?>
    <div style="overflow-x:auto;max-height:480px;overflow-y:auto;">
    <table style="width:100%;border-collapse:collapse;font-size:.8rem;">
        <thead style="position:sticky;top:0;background:#f0faf5;">
            <tr>
                <?php foreach (['Phone','Message','Status','Sent By','Date'] as $h): ?>
                <th style="padding:.5rem .75rem;text-align:left;font-weight:700;color:#087A48;border-bottom:2px solid #d1e8dc;white-space:nowrap;"><?= $h ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($history as $row): ?>
        <tr style="border-bottom:1px solid #f0f0f0;">
            <td style="padding:.5rem .75rem;white-space:nowrap;"><?= htmlspecialchars($row['phone']) ?></td>
            <td style="padding:.5rem .75rem;max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= htmlspecialchars($row['message']) ?>"><?= htmlspecialchars($row['message']) ?></td>
            <td style="padding:.5rem .75rem;">
                <?php $ok = $row['status']==='sent'; ?>
                <span style="background:<?= $ok?'#d1fae5':'#fee2e2' ?>;color:<?= $ok?'#065f46':'#991b1b' ?>;padding:2px 8px;border-radius:20px;font-size:.72rem;font-weight:600;"><?= $row['status'] ?></span>
            </td>
            <td style="padding:.5rem .75rem;white-space:nowrap;"><?= htmlspecialchars($row['sender_name'] ?? '—') ?></td>
            <td style="padding:.5rem .75rem;white-space:nowrap;color:#666;"><?= date('d M Y H:i', strtotime($row['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>

</div></div></div>

<script>
function toggleClass(val) {
    document.getElementById('manualRow').style.display = val === 'manual' ? 'block' : 'none';
    document.getElementById('singleRow').style.display = val === 'single' ? 'block' : 'none';
    // extract class_id into hidden input
    const form = document.querySelector('form[action="/sms/send"]');
    let ci = form.querySelector('input[name="class_id"]');
    if (!ci) { ci = document.createElement('input'); ci.type='hidden'; ci.name='class_id'; form.appendChild(ci); }
    ci.value = val.startsWith('class_') ? val.replace('class_','') : '';
}

(() => {
    const input = document.getElementById('studentSearch');
    const results = document.getElementById('studentResults');
    const phone = document.getElementById('singlePhone');
    const status = document.getElementById('studentSearchStatus');
    let timer;
    input.addEventListener('input', () => {
        clearTimeout(timer);
        const query = input.value.trim();
        results.replaceChildren();
        results.style.display = 'none';
        if (query.length < 2) { status.textContent = 'Type at least 2 characters, or enter a phone number directly.'; return; }
        status.textContent = 'Searching students…';
        timer = setTimeout(async () => {
            try {
                const response = await fetch('/sms/students/search?q=' + encodeURIComponent(query), {headers:{'Accept':'application/json'}});
                const data = await response.json();
                results.replaceChildren();
                for (const student of data.students || []) {
                    const item = document.createElement('div');
                    item.style.cssText = 'padding:.55rem .65rem;border-bottom:1px solid #edf2ee';
                    const title = document.createElement('strong');
                    title.textContent = student.name + ' · ' + student.admission_number;
                    title.style.cssText = 'display:block;font-size:.78rem;color:#34483b;margin-bottom:.35rem';
                    item.appendChild(title);
                    if (!student.contacts.length) {
                        const none = document.createElement('small'); none.textContent = 'No parent or guardian number saved'; item.appendChild(none);
                    }
                    for (const contact of student.contacts) {
                        const button = document.createElement('button');
                        button.type = 'button'; button.textContent = contact.label + ': ' + contact.phone;
                        button.style.cssText = 'margin:.15rem .25rem .1rem 0;padding:.3rem .45rem;border:1px solid #cfe4d5;border-radius:5px;background:#f0faf5;color:#087a48;cursor:pointer;font-size:.72rem';
                        button.addEventListener('click', () => { phone.value = contact.phone; status.textContent = 'Selected ' + student.name + ' · ' + contact.label; results.style.display = 'none'; });
                        item.appendChild(button);
                    }
                    results.appendChild(item);
                }
                results.style.display = 'block';
                status.textContent = data.students?.length ? 'Select a saved contact, or type a number in the field.' : 'No matching active students found. You can type a number directly.';
            } catch (_) { status.textContent = 'Student search is unavailable. You can still type a phone number.'; }
        }, 250);
    });
})();

(() => {
    const input = document.getElementById('singleResultSearch');
    const options = document.getElementById('singleResultOptions');
    const studentId = document.getElementById('singleResultStudentId');
    const phone = document.getElementById('singleResultPhone');
    const status = document.getElementById('singleResultStatus');
    const submit = document.getElementById('singleResultSubmit');
    if (!input || !options || !studentId || !phone || !status || !submit) return;

    let timer = 0;
    let controller = null;
    input.addEventListener('input', () => {
        studentId.value = '';
        phone.value = '';
        submit.disabled = true;
        window.clearTimeout(timer);
        const query = input.value.trim();
        options.replaceChildren();
        options.style.display = 'none';
        if (query.length < 2) {
            status.textContent = 'Type at least 2 characters to search for a student.';
            if (controller) controller.abort();
            return;
        }

        status.textContent = 'Searching students…';
        timer = window.setTimeout(async () => {
            if (controller) controller.abort();
            controller = new AbortController();
            const requestController = controller;
            try {
                const response = await fetch('/sms/students/search?q=' + encodeURIComponent(query), {
                    headers: {'Accept': 'application/json'},
                    signal: requestController.signal
                });
                const data = await response.json();
                if (!response.ok) throw new Error(data.error || 'Student search failed.');
                if (controller !== requestController) return;

                const students = data.students || [];
                students.forEach((student) => {
                    const item = document.createElement('div');
                    item.className = 'single-results-option';
                    item.setAttribute('role', 'option');
                    const title = document.createElement('strong');
                    title.textContent = student.name + ' · ' + student.admission_number;
                    item.appendChild(title);
                    (student.contacts || []).forEach((contact) => {
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.textContent = contact.label + ': ' + contact.phone;
                        button.addEventListener('click', () => {
                            studentId.value = String(student.id);
                            phone.value = contact.phone;
                            input.value = student.name + ' · ' + student.admission_number;
                            status.textContent = 'Selected ' + contact.label + ' contact for ' + student.name + '.';
                            options.style.display = 'none';
                            submit.disabled = false;
                        });
                        item.appendChild(button);
                    });
                    if (!(student.contacts || []).length) {
                        const noContact = document.createElement('span');
                        noContact.textContent = 'No parent or guardian phone number saved.';
                        noContact.style.fontSize = '.72rem';
                        noContact.style.color = '#9a3e18';
                        item.appendChild(noContact);
                    }
                    options.appendChild(item);
                });
                options.style.display = students.length ? 'block' : 'none';
                status.textContent = students.length
                    ? 'Choose the parent or guardian phone number for this student.'
                    : 'No matching active students found.';
            } catch (error) {
                if (!error || error.name !== 'AbortError') {
                    status.textContent = error instanceof Error ? error.message : 'Student search failed.';
                }
            }
        }, 250);
    });
})();
</script>

<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
