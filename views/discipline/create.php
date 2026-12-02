<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
?>
<div class="page-wrap"><div class="page-content" style="max-width:700px;margin:0 auto;">

<div style="margin-bottom:1.25rem;">
    <a href="/discipline" style="font-size:.82rem;color:#087A48;text-decoration:none;">← Back to Discipline</a>
    <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;margin-top:.4rem;">New Discipline Case</h1>
</div>

<form method="POST" action="/discipline" style="background:#fff;border:1px solid #d1e8dc;border-radius:8px;padding:1.5rem;display:flex;flex-direction:column;gap:1rem;">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">

    <div>
        <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Student *</label>
        <input id="discipline-student-search" type="search" autocomplete="off" placeholder="Search by student name or admission number" aria-label="Search students" style="width:100%;box-sizing:border-box;margin-bottom:.4rem;padding:.55rem .7rem;border:1px solid #d5e1d9;border-radius:6px;font-size:.85rem;">
        <div id="discipline-student-results" role="listbox" aria-label="Matching students" style="display:none;max-height:220px;overflow-y:auto;margin-bottom:.5rem;border:1px solid #dce8e0;border-radius:6px;background:#fff;"></div>
        <div id="discipline-student-selected" role="status" style="display:none;margin-bottom:.45rem;padding:.5rem .65rem;border-radius:6px;background:#eaf6ee;color:#17683d;font-size:.8rem;font-weight:600;"></div>
        <select id="discipline-student-select" name="student_id" required style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.85rem;">
            <option value="">-- Select Student --</option>
            <?php foreach ($students as $s): ?>
            <option value="<?= (int)$s['id'] ?>" data-search="<?= htmlspecialchars($s['label'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($s['label'], ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
        </select>
        <small id="discipline-student-count" role="status" style="display:block;margin-top:.35rem;color:#718078;font-size:.72rem;"><?= count($students) ?> students</small>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
        <div>
            <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Incident Date *</label>
            <input type="date" name="case_date" value="<?= date('Y-m-d') ?>" required style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.85rem;">
        </div>
        <div>
            <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Case Type *</label>
            <select name="case_type" required style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.85rem;">
                <?php foreach (['Bullying','Cyberbullying','Fighting or physical aggression','Threats or intimidation','Harassment or discrimination','Disrespect or defiance','Classroom disruption','Truancy or skipping class','Repeated lateness','Cheating or academic dishonesty','Theft or possession of another student’s property','Vandalism or property damage','Unsafe behavior','Possession of prohibited items','Inappropriate language or behavior','Uniform or dress code violation','Misuse of school technology','Other'] as $t): ?>
                <option value="<?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Case Severity *</label>
            <select name="severity" required style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.85rem;">
                <option value="Low">Low — minor, first-time concern</option>
                <option value="Moderate" selected>Moderate — repeated or disruptive concern</option>
                <option value="High">High — serious harm or significant disruption</option>
                <option value="Critical">Critical — immediate safety risk</option>
            </select>
        </div>
    </div>

    <div>
        <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Description</label>
        <textarea name="description" rows="3" maxlength="10000" required style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.85rem;resize:vertical;" placeholder="Describe the incident..."></textarea>
    </div>

    <div>
        <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Action Taken</label>
        <textarea name="action_taken" rows="2" maxlength="100" style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.85rem;resize:vertical;" placeholder="Describe action taken..."></textarea>
    </div>

    <div>
        <label style="font-size:.8rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Status</label>
        <select name="status" style="width:100%;padding:.5rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.85rem;">
            <?php foreach (['Reported','Under Review','Resolved','Closed'] as $s): ?>
            <option value="<?= $s ?>"><?= $s ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div style="display:flex;gap:.75rem;">
        <button type="submit" style="background:#087A48;color:#fff;padding:.6rem 1.5rem;border:none;border-radius:7px;font-weight:600;cursor:pointer;font-size:.9rem;">Save Case</button>
        <a href="/discipline" style="background:#f3f4f6;color:#444;padding:.6rem 1.5rem;border-radius:7px;text-decoration:none;font-size:.9rem;">Cancel</a>
    </div>
</form>

<script>
(()=>{
    const search=document.getElementById('discipline-student-search');
    const select=document.getElementById('discipline-student-select');
    const count=document.getElementById('discipline-student-count');
    const results=document.getElementById('discipline-student-results');
    const selected=document.getElementById('discipline-student-selected');
    if(!search||!select||!count||!results||!selected)return;
    const options=[...select.options].slice(1);
    const renderResults=()=>{
        const query=search.value.trim().toLocaleLowerCase();
        const matches=options.filter(option=>option.dataset.search.toLocaleLowerCase().includes(query));
        results.replaceChildren();
        results.style.display=matches.length?'block':'none';
        matches.slice(0,50).forEach(option=>{
            const button=document.createElement('button');
            button.type='button';
            button.setAttribute('role','option');
            button.textContent=option.dataset.search;
            button.style.cssText='display:block;width:100%;padding:.6rem .7rem;border:0;border-bottom:1px solid #edf2ee;background:#fff;text-align:left;color:#294638;font:inherit;font-size:.82rem;cursor:pointer';
            button.addEventListener('click',()=>{
                select.value=option.value;
                selected.textContent=`Selected student: ${option.dataset.search}`;
                selected.style.display='block';
                results.style.display='none';
                search.value=option.dataset.search;
                count.textContent='1 student selected';
            });
            results.append(button);
        });
        if(query&&matches.length===0){
            const empty=document.createElement('div');
            empty.textContent='No students found. Try another name or admission number.';
            empty.style.cssText='padding:.65rem .7rem;color:#718078;font-size:.8rem';
            results.append(empty);
            results.style.display='block';
        }
        count.textContent=query?`${matches.length} matching students`:`${options.length} students`;
    };
    search.addEventListener('input',()=>{
        if(select.value){select.value='';selected.style.display='none';}
        renderResults();
    });
    select.addEventListener('change',()=>{
        const option=select.selectedOptions[0];
        if(!option?.value){selected.style.display='none';return;}
        selected.textContent=`Selected student: ${option.dataset.search||option.textContent}`;
        selected.style.display='block';
    });
})();
</script>

</div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
