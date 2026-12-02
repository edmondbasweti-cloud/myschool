<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$e = static fn(mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$roleName = strtolower((string)($user['role_name'] ?? ''));
$isAdmin  = !empty($is_assessment_admin);
$canLockAssessment = !empty($can_lock_assessment);
$isTeacher = str_contains($roleName, 'teacher') && !$isAdmin;
$pq = $period !== 'all' ? '&amp;period=' . rawurlencode($period) : '';
?>
<style>
.ap{max-width:1450px;margin:0 auto;color:#24372c}
.ap-head{display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;flex-wrap:wrap;margin-bottom:.9rem}
.ap-head h1{margin:0;color:#087a48;font-size:1.5rem}
.ap-head p{margin:.25rem 0 0;color:#718078;font-size:.83rem}
.ap-actions{display:flex;flex-wrap:wrap;gap:.45rem}
.btn{display:inline-flex;align-items:center;justify-content:center;min-height:36px;padding:.45rem .8rem;border:1px solid #d8e4dc;border-radius:7px;background:#fff;color:#315340;text-decoration:none;font-size:.79rem;font-weight:700;cursor:pointer}
.btn.primary{background:#087a48;border-color:#087a48;color:#fff}
.btn.active{background:#eef7f1;border-color:#9cc8ac;color:#17683d}
.btn.danger{color:#b42318;background:none;border:0;padding:0}
.ap-controls{display:flex;justify-content:space-between;align-items:center;gap:.75rem;flex-wrap:wrap;margin:0 0 .8rem}
.ap-filter{display:flex;align-items:center;gap:.5rem}
.ap-filter label{font-size:.77rem;font-weight:700;color:#506259}
.ap-filter select{padding:.55rem .65rem;border:1px solid #d6e2da;border-radius:7px;background:#fff;color:#25382e;font-size:.82rem;min-width:200px}
.ap-wrap{background:#fff;border:1px solid #e0e9e3;border-radius:10px;overflow:auto}
.ap-table{width:100%;min-width:700px;border-collapse:collapse}
.ap-table th{padding:.7rem .85rem;border-bottom:1px solid #dfe8e2;background:#f5faf7;text-align:left;color:#54705e;font-size:.68rem;font-weight:800;text-transform:uppercase;letter-spacing:.035em;white-space:nowrap}
.ap-table td{padding:.75rem .85rem;border-bottom:1px solid #e8eee9;color:#394c40;font-size:.83rem;vertical-align:middle}
.ap-table tbody tr:last-child td{border-bottom:0}
.ap-name{font-weight:750;color:#1d3829!important}
.ap-sub{display:block;margin-top:.15rem;color:#87938b;font-size:.69rem}
.badge-ok{display:inline-block;padding:.22rem .5rem;border-radius:20px;background:#e8f6ed;color:#17683d;font-size:.71rem;font-weight:750}
.badge-warn{display:inline-block;padding:.22rem .5rem;border-radius:20px;background:#fff4df;color:#94600a;font-size:.71rem;font-weight:750}
.ap-row-actions{display:flex;align-items:center;gap:.6rem;white-space:nowrap}
.ap-row-actions form{display:inline-flex;margin:0}
.ap-row-actions a{color:#087a48;text-decoration:none;font-size:.79rem;font-weight:750}
.ap-row-actions a.dim{color:#536a5c}
.lock-toggle{display:inline-flex;align-items:center;justify-content:center;gap:.3rem;min-height:32px;padding:.3rem .5rem;border:1px solid #d6e2da;border-radius:6px;background:#fff;color:#315340;font-size:.74rem;font-weight:750;cursor:pointer}
.lock-toggle.is-locked{border-color:#f0d5aa;background:#fff8eb;color:#9a5b05}
.ap-empty{padding:2.5rem 1rem;text-align:center;color:#7a887f;font-size:.85rem}
.ap-teacher-empty{margin:0 0 .9rem;padding:14px 16px;background:#f5faf7;border:1px solid #dcebe1;border-radius:10px;color:#52645a}
.ap-teacher-empty strong{display:block;color:#1d3829;font-size:.88rem;margin-bottom:4px}
.ap-chips{display:flex;flex-wrap:wrap;gap:6px;margin-top:10px}
.ap-chip{padding:5px 9px;border:1px solid #dce8df;background:#fff;border-radius:999px;color:#315340;font-size:.75rem;font-weight:650}
.missing-section{margin:0 0 1rem;padding:.9rem;background:#fff;border:1px solid #dce8df;border-radius:10px}
.missing-section h2{margin:0 0 .2rem;color:#1d3829;font-size:.97rem}
.missing-section p{margin:0 0 .7rem;color:#718078;font-size:.74rem}
.send-menu{position:relative}
.send-panel{position:absolute;z-index:30;right:0;top:calc(100% + 5px);width:min(360px,calc(100vw - 2rem));padding:.8rem;background:#fff;border:1px solid #d8e4dc;border-radius:9px;box-shadow:0 8px 22px rgba(20,50,30,.14);display:grid;gap:.55rem}
.send-panel[hidden]{display:none}
.send-panel label{display:grid;gap:.22rem;color:#506259;font-size:.71rem;font-weight:700}
.send-panel select,.send-panel textarea{width:100%;padding:.48rem .58rem;border:1px solid #d6e2da;border-radius:6px;background:#fff;color:#24372c;font:inherit;font-size:.77rem}
.send-panel textarea{resize:vertical}
@media(max-width:700px){
  .ap-head h1{font-size:1.3rem}.ap-actions{width:100%}.btn{flex:1}
  .ap-controls{align-items:stretch}.ap-filter{width:100%}.ap-filter select{flex:1;min-width:0}
  .ap-wrap{border:0;background:transparent;border-radius:0;overflow:visible}
  .ap-table{display:block;min-width:0}
  .ap-table thead{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0)}
  .ap-table tbody{display:grid;gap:.55rem}
  .ap-table tbody tr{display:grid;grid-template-columns:1fr 1fr;gap:.4rem .65rem;padding:.7rem;background:#fff;border:1px solid #e0e9e3;border-radius:10px}
  .ap-table td{padding:0;border:0;font-size:.77rem;overflow-wrap:anywhere}
  .ap-table td::before{content:attr(data-label);display:block;margin-bottom:.18rem;color:#849188;font-size:.61rem;font-weight:800;text-transform:uppercase}
  .ap-table td.ap-name{grid-column:1/-1;font-size:.88rem}
  .ap-table td:last-child{grid-column:1/-1;padding-top:.45rem;border-top:1px solid #edf1ee}
  .ap-row-actions{flex-wrap:wrap}
  .ap-row-actions a,.ap-row-actions .lock-toggle{flex:1;min-height:34px;padding:.4rem;border:1px solid #dbe8df;border-radius:7px;background:#f8fbf9;justify-content:center;display:inline-flex;align-items:center}
  .ap-row-actions a:first-child{background:#087a48;border-color:#087a48;color:#fff}
  .ap-row-actions form{flex:1}
}
@media print{
  @page{size:landscape;margin:14mm}
  .ap-head,.ap-controls,.ap-row-actions,.send-menu{display:none!important}
  .ap-table th,.ap-table td{border:1px solid #777;padding:6px;font-size:9pt;color:#111}
  .ap-table th{background:#eee!important}
  .ap-wrap{overflow:visible!important}
}
</style>
<div class="page-wrap"><div class="page-content"><main class="ap">

  <header class="ap-head">
    <div><h1>Assessments</h1><p>Manage exams, enter marks and review published results.</p></div>
    <nav class="ap-actions">
      <?php if ($isAdmin): ?>
        <a class="btn primary" href="/assessments/create<?= $period !== 'all' ? '?year='.rawurlencode(substr($period,0,4)) : '' ?>">+ Create</a>
        <div class="send-menu">
          <button type="button" class="btn" id="sendBtn" aria-expanded="false" onclick="toggleSend()">Send Results</button>
          <form class="send-panel" id="sendPanel" method="POST" action="/assessments/send-results" hidden onsubmit="return confirmSend()">
            <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token'] ?? '') ?>">
            <label>Send to<select name="scope" id="sendScope"><option value="all">Whole school</option><option value="stream">One stream</option><option value="grade">One grade</option><option value="level">School level</option></select></label>
            <label id="fStream" hidden>Stream<select name="stream_id"><option value="">Choose stream</option><?php foreach ($assessment_streams as $s): ?><option value="<?= (int)$s['id'] ?>"><?= $e($s['grade_name'].' · '.$s['name']) ?></option><?php endforeach; ?></select></label>
            <label id="fGrade" hidden>Grade<select name="grade_id"><option value="">Choose grade</option><?php foreach ($assessment_grades as $g): ?><option value="<?= (int)$g['id'] ?>"><?= $e($g['name']) ?></option><?php endforeach; ?></select></label>
            <label id="fLevel" hidden>Level<select name="level"><option value="">Choose level</option><option value="pre_primary">Pre-Primary</option><option value="lower_primary">Lower Primary</option><option value="upper_primary">Upper Primary</option><option value="junior_school">Junior School</option></select></label>
            <label>SMS message<textarea name="message" rows="3" maxlength="1000" required>Results are now available. Please log in to the parent portal to view them.</textarea></label>
            <button class="btn primary" type="submit">Send notice</button>
          </form>
        </div>
      <?php endif; ?>
      <?php if ($view_mode === 'missing'): ?><button type="button" class="btn" onclick="window.print()">Print</button><?php endif; ?>
      <a class="btn <?= $view_mode === 'missing' ? 'active' : '' ?>" href="/assessments?view=missing<?= $pq ?>">Missing Marks</a>
      <a class="btn <?= $view_mode === 'marks' ? 'active' : '' ?>" href="/assessments?view=marks<?= $pq ?>">Marks List</a>
    </nav>
  </header>

  <?php foreach (['sms_success'=>['#eaf7ef','#b9e2c7','#17683d'],'sms_error'=>['#fff1f0','#ffd5d1','#a23326']] as $k=>[$bg,$br,$fg]): if (!empty($_SESSION[$k])): ?>
    <div role="<?= $k==='sms_error'?'alert':'status' ?>" style="padding:.65rem .85rem;border-radius:8px;margin:0 0 .7rem;background:<?= $bg ?>;border:1px solid <?= $br ?>;color:<?= $fg ?>;font-size:.81rem"><?= $e($_SESSION[$k]); unset($_SESSION[$k]); ?></div>
  <?php endif; endforeach; ?>
  <?php foreach (['flash'=>['#eaf7ef','#b9e2c7','#17683d'],'error'=>['#fff1f0','#ffd5d1','#a23326']] as $k=>[$bg,$br,$fg]): if (!empty($_SESSION[$k])): ?>
    <div role="<?= $k==='error'?'alert':'status' ?>" style="padding:.65rem .85rem;border-radius:8px;margin:0 0 .7rem;background:<?= $bg ?>;border:1px solid <?= $br ?>;color:<?= $fg ?>;font-size:.81rem"><?= $e($_SESSION[$k]); unset($_SESSION[$k]); ?></div>
  <?php endif; endforeach; ?>

  <div class="ap-controls">
    <div class="ap-actions"><a class="btn" href="/assessments">All assessments</a></div>
    <form class="ap-filter" method="GET" action="/assessments">
      <input type="hidden" name="view" value="<?= $e($view_mode) ?>">
      <label for="apPeriod">Term</label>
      <select id="apPeriod" name="period" onchange="this.form.submit()">
        <option value="all" <?= $period==='all'?'selected':'' ?>>All Terms</option>
        <?php foreach ($periods as $opt): ?><option value="<?= $e($opt['value']) ?>" <?= $period===$opt['value']?'selected':'' ?>><?= $e($opt['year']) ?> – Term <?= (int)$opt['term'] ?></option><?php endforeach; ?>
      </select>
    </form>
  </div>

  <?php if ($view_mode === 'missing'): ?>
    <section class="missing-section">
      <h2>Teachers with marks not yet entered</h2>
      <p><?= $period==='all' ? 'All periods' : $e(substr($period,0,4).' Term '.(int)substr($period,5,1)) ?> — classes with fewer marks than active students.</p>
      <div class="ap-wrap"><table class="ap-table">
        <thead><tr><th>#</th><th>Teacher</th><th>Assessment</th><th>Class</th><th>Subject</th><th>Entered</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
        <?php if (empty($missing_teacher_entries)): ?>
          <tr><td colspan="8" class="ap-empty">No missing marks in this period.</td></tr>
        <?php else: foreach ($missing_teacher_entries as $i => $row):
          $entered = (int)$row['submitted_count']; $expected = (int)$row['total_students']; ?>
          <tr>
            <td data-label="#"><?= $i+1 ?></td>
            <td data-label="Teacher"><?= $e($row['first_name'].' '.$row['last_name']) ?></td>
            <td class="ap-name" data-label="Assessment"><?= $e($row['title']) ?><span class="ap-sub"><?= $e($row['academic_year']) ?> Term <?= (int)$row['term'] ?></span></td>
            <td data-label="Class"><?= $e($row['grade_name'].' · '.$row['stream_name']) ?></td>
            <td data-label="Subject"><?= $e($row['subject_name']) ?> <span class="ap-sub"><?= $e($row['subject_code']) ?></span></td>
            <td data-label="Entered"><?= $entered ?> / <?= $expected ?></td>
            <td data-label="Status"><span class="badge-warn"><?= $entered===0?'Not started':'In progress' ?></span></td>
            <td data-label="Action"><a href="/assessments/<?= (int)$row['assessment_id'] ?>/marks">Enter marks</a></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table></div>
    </section>
  <?php endif; ?>

  <?php if ($isTeacher && !$assessments): ?>
    <section class="ap-teacher-empty">
      <?php if (!empty($teacher_classes)): ?>
        <strong>No assessments assigned to you yet.</strong>
        When the Dean of Studies creates assessments for your classes, they will appear here.
        <div class="ap-chips"><?php foreach ($teacher_classes as $c): ?><span class="ap-chip"><?= $e($c['grade_name'].' '.$c['stream_name'].' · '.$c['subject_name']) ?></span><?php endforeach; ?></div>
      <?php else: ?>
        <strong>No teaching classes linked to this account.</strong>
        Ask an administrator to assign your teacher profile to a class and subject.
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <div class="ap-wrap"><table class="ap-table">
    <thead><tr><th>Name</th><th>Type</th><th>Term</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if (!$assessments): ?>
      <tr><td colspan="5" class="ap-empty"><?= $view_mode==='missing'?'No missing marks in this period.':'No assessments found for this period.' ?></td></tr>
    <?php else: foreach ($assessments as $a):
    $published = $a['sheets'] > 0 && $a['approved_sheets'] === $a['sheets'];
    $allLocked = $a['sheets'] > 0 && $a['locked_sheets'] === $a['sheets']; ?>
      <tr>
        <td class="ap-name"><?= $e($a['title']) ?><span class="ap-sub"><?= (int)$a['sheets'] ?> mark sheet<?= (int)$a['sheets']===1?'':'s' ?></span></td>
        <td data-label="Type"><?= $e($a['assessment_type_name']) ?></td>
        <td data-label="Term"><?= $e($a['academic_year']) ?> T<?= (int)$a['term'] ?></td>
        <td data-label="Status"><span class="<?= $published?'badge-ok':'badge-warn' ?>"><?= $published?'Published':'Missing marks' ?></span></td>
        <td data-label="Actions">
          <div class="ap-row-actions">
            <a href="/assessments/<?= (int)$a['id'] ?>/marks">Marks</a>
            <a class="dim" href="/assessments/<?= (int)$a['id'] ?>/results">Results</a>
            <?php if ($canLockAssessment): ?>
              <form method="POST" action="/assessments/lock-group" onsubmit="return confirm('<?= $allLocked ? 'Reopen' : 'Lock' ?> all mark sheets for this assessment?')">
                <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token'] ?? '') ?>">
                <input type="hidden" name="locked" value="<?= $allLocked ? '0' : '1' ?>">
                <?php foreach ($a['assessment_ids'] as $assessmentId): ?><input type="hidden" name="assessment_ids[]" value="<?= (int)$assessmentId ?>"><?php endforeach; ?>
                <button type="submit" class="lock-toggle <?= $allLocked ? 'is-locked' : '' ?>" aria-label="<?= $allLocked ? 'Unlock assessment' : 'Lock assessment' ?>" title="<?= $allLocked ? 'Unlock assessment' : 'Lock assessment' ?>">
                  <svg aria-hidden="true" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="4" y="10" width="16" height="11" rx="2"></rect>
                    <?php if ($allLocked): ?><path d="M8 10V7a4 4 0 0 1 7.8-1"></path><?php else: ?><path d="M8 10V7a4 4 0 0 1 8 0v3"></path><?php endif; ?>
                  </svg>
                  <span><?= $allLocked ? 'Unlock' : 'Lock' ?></span>
                </button>
              </form>
            <?php endif; ?>
            <?php if ($isAdmin): ?>
              <a class="dim" href="/assessments/<?= (int)$a['id'] ?>/edit">Edit</a>
              <form method="POST" action="/assessments/<?= (int)$a['id'] ?>/delete" onsubmit="return confirm('Delete this assessment and its recorded marks?')">
                <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token'] ?? '') ?>">
                <button type="submit" class="btn danger">Delete</button>
              </form>
            <?php endif; ?>
          </div>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table></div>

</main></div></div>
<script>
function toggleSend(){const p=document.getElementById('sendPanel'),b=document.getElementById('sendBtn');p.hidden=!p.hidden;b.setAttribute('aria-expanded',String(!p.hidden));if(!p.hidden)syncScope();}
function syncScope(){const s=document.getElementById('sendScope').value;[['stream','fStream'],['grade','fGrade'],['level','fLevel']].forEach(([k,id])=>{const f=document.getElementById(id),sel=f.querySelector('select');f.hidden=s!==k;sel.required=s===k;});}
function confirmSend(){const s=document.getElementById('sendScope').value;const n={all:'all active parents',stream:'parents in the selected stream',grade:'parents in the selected grade',level:'parents in the selected level'};return confirm('Send results notice to '+n[s]+'?');}
document.getElementById('sendScope')?.addEventListener('change',syncScope);syncScope();
</script>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
