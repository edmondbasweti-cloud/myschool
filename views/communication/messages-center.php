<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$stats = $stats ?? [];
?>
<style>
    .msg-page{max-width:1380px;margin:0 auto;color:#20372a}
    .msg-page [hidden]{display:none!important}
    .msg-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:1rem}
    .msg-head h1{margin:.25rem 0;color:#173d2a;font-size:1.5rem}
    .msg-head p{margin:.25rem 0;color:#728078;font-size:.82rem}
    .msg-grid{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(340px,.9fr);gap:1rem;align-items:start}
    .msg-card{background:#fff;border:1px solid #e0e9e3;border-radius:12px;padding:1rem 1.1rem}
    .msg-card h2{margin:0 0 .85rem;color:#234a33;font-size:.94rem}
    .msg-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.55rem;margin-bottom:1rem}
    .msg-stat{background:#fff;border:1px solid #e3ebe5;border-radius:9px;padding:.65rem .75rem}
    .msg-stat strong{display:block;color:#087a48;font-size:1.05rem}.msg-stat span{font-size:.68rem;color:#728078}
    .msg-field{display:block;margin-bottom:.75rem}.msg-field>span{display:block;margin-bottom:.3rem;color:#52645a;font-size:.73rem;font-weight:700}
    .msg-input{box-sizing:border-box;width:100%;padding:.6rem .68rem;border:1px solid #d4e0d8;border-radius:7px;background:#fff;color:#263c30;font:inherit;font-size:.82rem}
    .msg-audience{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.45rem}
    .msg-audience label{display:flex;gap:.45rem;align-items:center;padding:.57rem .65rem;border:1px solid #e1eae4;border-radius:8px;color:#3c5145;font-size:.77rem;cursor:pointer}
    .msg-audience label:has(input:checked){border-color:#78b891;background:#f2faf5;color:#14633b}
    .msg-note{padding:.65rem .75rem;border-radius:8px;background:#f3f8f4;color:#587064;font-size:.74rem;line-height:1.45;margin-bottom:.8rem}
    .msg-send{background:#087a48;color:white;border:0;border-radius:8px;padding:.68rem 1rem;font-size:.82rem;font-weight:700;cursor:pointer}
    .msg-send:hover{background:#06683d}
    .msg-results-send{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:end;gap:.65rem}
    .msg-send:disabled{opacity:.55;cursor:not-allowed}
    .msg-history{max-height:630px;overflow:auto}
    .msg-history-row{padding:.7rem 0;border-bottom:1px solid #edf2ee}
    .msg-history-row:last-child{border-bottom:0}
    @media(max-width:900px){.msg-grid{grid-template-columns:1fr}}
    @media(max-width:600px){.msg-stats{grid-template-columns:repeat(2,1fr)}.msg-audience{grid-template-columns:repeat(2,1fr)}.msg-card{padding:.85rem}.msg-results-send{grid-template-columns:1fr}.msg-results-send .msg-send{width:100%}}
</style>
<div class="page-wrap"><div class="page-content" style="width:100%;"><main class="msg-page">
    <?php if (!empty($_SESSION['sms_success'])): ?><div role="status" style="background:#eaf7ef;border:1px solid #b9e2c7;color:#17683d;padding:.75rem .9rem;border-radius:8px;margin-bottom:1rem;font-size:.83rem;"><?= htmlspecialchars((string)$_SESSION['sms_success'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['sms_success']); ?></div><?php endif; ?>
    <?php if (!empty($_SESSION['sms_error'])): ?><div role="alert" style="background:#fff1f0;border:1px solid #ffd5d1;color:#a23326;padding:.75rem .9rem;border-radius:8px;margin-bottom:1rem;font-size:.83rem;"><?= htmlspecialchars((string)$_SESSION['sms_error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['sms_error']); ?></div><?php endif; ?>

    <header class="msg-head">
        <div><div style="font-size:.68rem;letter-spacing:.11em;text-transform:uppercase;font-weight:800;color:#087a48;">School communication</div><h1>Messages</h1><p>Send results notices, fee reminders, and announcements to selected school groups.</p></div>
        <a href="/messages/inbox" style="display:inline-flex;align-items:center;gap:.4rem;padding:.55rem .8rem;border:1px solid #d6e4da;border-radius:8px;color:#23603d;background:white;text-decoration:none;font-size:.78rem;font-weight:700;">Open staff inbox</a>
    </header>

    <?php if (!empty($canSendSchoolResults)): ?>
    <section class="msg-card" style="margin-bottom:1rem;border-color:#cfe4d5;background:linear-gradient(135deg,#f3faf5,#fff 72%);">
        <h2>Send exam performance and fee balance to all school students</h2>
        <p style="font-size:.76rem;color:#68796f;line-height:1.5;margin:-.35rem 0 .8rem;">Each parent or guardian gets a personalized SMS with the student’s subject marks, average, and current outstanding fee balance. Students without recorded results or a valid contact number are skipped.</p>
        <form class="msg-results-send" method="POST" action="/messages/send-exam-results" onsubmit="return confirm('Send personalized exam performance and fee balances to parent/guardian contacts across the whole school?')">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="scope" value="all"><input type="hidden" name="scope_id" value="0"><input type="hidden" name="return_to" value="messages">
            <label class="msg-field" style="margin:0;"><span>Exam results</span><select class="msg-input" name="assessment_id" required><option value="">Choose an exam</option><?php foreach ($schoolResultAssessments as $exam): ?><option value="<?= (int)$exam['id'] ?>"><?= htmlspecialchars($exam['title'].' · '.$exam['assessment_type_name'].' · '.$exam['academic_year'].' Term '.$exam['term'].($exam['assessment_date'] ? ' · '.date('j M Y', strtotime($exam['assessment_date'])) : ''), ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label>
            <button class="msg-send" type="submit" <?= empty($schoolResultAssessments) ? 'disabled' : '' ?>>Send results + fee balance</button>
        </form>
        <?php if (empty($schoolResultAssessments)): ?><p style="font-size:.72rem;color:#859188;margin:.6rem 0 0;">No assessments are available to send yet.</p><?php endif; ?>
    </section>
    <?php endif; ?>

    <section class="msg-stats">
        <?php foreach ([['Sent today',$stats['today'] ?? 0],['This month',$stats['this_month'] ?? 0],['Delivery rate',isset($stats['delivery_rate']) ? $stats['delivery_rate'].'%' : '—'],['Failed',$stats['failed'] ?? 0]] as [$label,$value]): ?>
        <div class="msg-stat"><strong><?= htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8') ?></strong><span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span></div>
        <?php endforeach; ?>
    </section>

    <div class="msg-grid">
        <section class="msg-card">
            <h2>Compose a bulk message</h2>
            <form method="POST" action="/messages/send-bulk" id="bulkMessageForm">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <label class="msg-field"><span>Message purpose</span>
                    <select name="purpose" id="messagePurpose" class="msg-input">
                        <option value="general" <?= $defaultPurpose === 'general' ? 'selected' : '' ?>>General announcement</option>
                        <option value="results" <?= $defaultPurpose === 'results' ? 'selected' : '' ?>>Results available notice</option>
                        <option value="fee_reminder" <?= $defaultPurpose === 'fee_reminder' ? 'selected' : '' ?>>Fee reminder</option>
                    </select>
                </label>
                <div id="purposeHint" class="msg-note">Choose who should receive this announcement.</div>

                <fieldset style="border:0;padding:0;margin:0 0 .8rem;">
                    <legend class="msg-field" style="margin-bottom:.4rem;"><span>Recipient group</span></legend>
                    <div class="msg-audience">
                        <?php foreach ([['parents','Parents'],['teachers','Teachers'],['bom','BOM'],['pta','PTA'],['manual','Manual contacts']] as [$key,$label]): ?>
                        <label><input type="radio" name="audience" value="<?= $key ?>" <?= $key === 'parents' ? 'checked' : '' ?>><?= $label ?></label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <div id="parentScopeFields">
                    <label class="msg-field"><span>Send to parents</span>
                        <select name="scope" id="parentScope" class="msg-input">
                            <option value="all" <?= $defaultScope === 'all' ? 'selected' : '' ?>>All active parents</option>
                            <option value="stream" <?= $defaultScope === 'stream' ? 'selected' : '' ?>>One stream</option>
                            <option value="grade" <?= $defaultScope === 'grade' ? 'selected' : '' ?>>One grade</option>
                            <option value="level" <?= $defaultScope === 'level' ? 'selected' : '' ?>>CBC school level</option>
                        </select>
                    </label>
                    <label class="msg-field" id="streamField" hidden><span>Stream</span>
                        <select name="stream_id" id="streamSelect" class="msg-input"><option value="">Choose stream</option><?php foreach ($streams as $stream): ?><option value="<?= (int)$stream['id'] ?>" <?= $defaultStreamId === (int)$stream['id'] ? 'selected' : '' ?>><?= htmlspecialchars($stream['grade_name'].' · '.$stream['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select>
                    </label>
                    <label class="msg-field" id="gradeField" hidden><span>Grade</span>
                        <select name="grade_id" id="gradeSelect" class="msg-input"><option value="">Choose grade</option><?php foreach ($grades as $grade): ?><option value="<?= (int)$grade['id'] ?>" <?= $defaultGradeId === (int)$grade['id'] ? 'selected' : '' ?>><?= htmlspecialchars($grade['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select>
                    </label>
                    <label class="msg-field" id="levelField" hidden><span>Level</span>
                        <select name="level" id="levelSelect" class="msg-input"><option value="">Choose level</option><option value="pre_primary">Pre-Primary</option><option value="lower_primary">Lower Primary</option><option value="upper_primary">Upper Primary</option><option value="junior_school">Junior School</option></select>
                    </label>
                </div>

                <label class="msg-field" id="manualPhonesField" hidden><span>Additional/manual phone numbers</span>
                    <textarea name="phones" id="manualPhones" class="msg-input" rows="2" placeholder="0712345678, 0723456789"></textarea>
                </label>

                <div id="resultInfo" class="msg-note" hidden>Parents receive a results-ready notification for the selected stream or level. No individual marks are included in the SMS.</div>
                <div id="feeInfo" class="msg-note" hidden>Only parents of active students with an outstanding invoice balance in the selected group will receive this reminder.</div>
                <label class="msg-field"><span>SMS message <small style="font-weight:400;color:#7b8981;">(up to 1,000 characters)</small></span>
                    <textarea name="message" id="messageText" class="msg-input" rows="5" maxlength="1000" required placeholder="Write your message..."></textarea>
                </label>
                <div style="display:flex;justify-content:space-between;align-items:center;gap:.75rem;flex-wrap:wrap;">
                    <span id="messageCount" style="font-size:.7rem;color:#7b8981;">0 / 1,000 characters</span>
                    <button type="submit" class="msg-send">Send to selected group</button>
                </div>
            </form>
            <p style="font-size:.7rem;color:#859188;margin:.75rem 0 0;">BOM/PTA groups use contacts with phone numbers configured in teacher profiles. Add extra numbers above when needed. Campaigns support 2,000+ recipients and are sent in AdvantaSMS batches of up to 1,000.</p>
        </section>

        <section class="msg-card">
            <h2>Recent SMS activity</h2>
            <div class="msg-history">
                <?php if (empty($history)): ?><div style="padding:2rem .5rem;text-align:center;color:#859188;font-size:.82rem;">No messages have been sent yet.</div>
                <?php else: foreach ($history as $row): ?>
                    <article class="msg-history-row">
                        <div style="display:flex;justify-content:space-between;gap:.6rem;align-items:center;margin-bottom:.3rem;">
                            <span style="font-size:.74rem;font-weight:700;color:#334d3c;"><?= htmlspecialchars($row['phone'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php $sent = $row['status'] === 'sent'; ?><span style="font-size:.65rem;font-weight:700;color:<?= $sent ? '#17683d' : '#a23326' ?>;background:<?= $sent ? '#eaf7ef' : '#fff1f0' ?>;padding:.2rem .45rem;border-radius:99px;"><?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <p style="font-size:.76rem;color:#59675e;line-height:1.4;margin:0;"><?= htmlspecialchars($row['message'], ENT_QUOTES, 'UTF-8') ?></p>
                        <small style="display:block;color:#929d95;font-size:.66rem;margin-top:.3rem;"><?= htmlspecialchars($row['sender_name'] ?? 'System', ENT_QUOTES, 'UTF-8') ?> · <?= date('d M Y, H:i', strtotime($row['created_at'])) ?></small>
                    </article>
                <?php endforeach; endif; ?>
            </div>
        </section>
    </div>
</main></div></div>
<script>
const purposePicker=document.getElementById('messagePurpose');
const scopePicker=document.getElementById('parentScope');
const messageInput=document.getElementById('messageText');
const audienceInputs=[...document.querySelectorAll('input[name="audience"]')];
function updateMessageComposer(){
    const purpose=purposePicker.value;
    let audience=audienceInputs.find(input=>input.checked)?.value||'parents';
    if(purpose==='results'||purpose==='fee_reminder'){
        audienceInputs.find(input=>input.value==='parents').checked=true; audience='parents';
    }
    document.getElementById('parentScopeFields').hidden=audience!=='parents';
    document.getElementById('streamField').hidden=audience!=='parents'||scopePicker.value!=='stream';
    document.getElementById('gradeField').hidden=audience!=='parents'||scopePicker.value!=='grade';
    document.getElementById('levelField').hidden=audience!=='parents'||scopePicker.value!=='level';
    document.getElementById('manualPhonesField').hidden=!(audience==='manual'||audience==='bom'||audience==='pta');
    document.getElementById('resultInfo').hidden=purpose!=='results';
    document.getElementById('feeInfo').hidden=purpose!=='fee_reminder';
    const messages={
        results:'Results for the selected class group are now available. Please contact the school office to receive your child report.',
        fee_reminder:'Fee reminder: our records show an outstanding school fee balance. Please contact the school office for your current statement. Thank you.',
        general:''
    };
    if(messageInput.dataset.lastTemplate!==purpose){messageInput.value=messages[purpose];messageInput.dataset.lastTemplate=purpose;}
    document.getElementById('messageCount').textContent=messageInput.value.length+' / 1,000 characters';
}
purposePicker.addEventListener('change',updateMessageComposer);
scopePicker.addEventListener('change',updateMessageComposer);
audienceInputs.forEach(input=>input.addEventListener('change',updateMessageComposer));
messageInput.addEventListener('input',()=>{document.getElementById('messageCount').textContent=messageInput.value.length+' / 1,000 characters';});
document.getElementById('bulkMessageForm').addEventListener('submit',event=>{
    const audience=audienceInputs.find(input=>input.checked)?.value;
    if(audience==='parents'&&scopePicker.value==='stream'&&!document.getElementById('streamSelect').value){event.preventDefault();alert('Choose a stream.');}
    if(audience==='parents'&&scopePicker.value==='grade'&&!document.getElementById('gradeSelect').value){event.preventDefault();alert('Choose a grade.');}
    if(audience==='parents'&&scopePicker.value==='level'&&!document.getElementById('levelSelect').value){event.preventDefault();alert('Choose a school level.');}
    if(audience==='manual'&&!document.getElementById('manualPhones').value.trim()){event.preventDefault();alert('Enter at least one phone number.');}
    if(!event.defaultPrevented&&!confirm('Send this SMS to the selected recipient group now?'))event.preventDefault();
});
updateMessageComposer();
</script>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
