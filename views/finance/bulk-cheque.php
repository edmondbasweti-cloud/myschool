<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>
<style>
    .finance-page{--green:#087a48;--ink:#19392c;--muted:#718078;--line:#e4ece7;width:100%;max-width:1180px;margin:0 auto;color:var(--ink)}.finance-page *{box-sizing:border-box}
    .fin-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;margin-bottom:1rem;flex-wrap:wrap}.fin-head h1{font-size:1.45rem;margin:0;color:#17382a}.fin-head p{margin:.35rem 0 0;color:var(--muted);font-size:.84rem}
    .fin-nav{display:flex;gap:.45rem;flex-wrap:wrap}.fin-btn{display:inline-flex;min-height:44px;align-items:center;justify-content:center;border:1px solid var(--line);border-radius:8px;padding:.56rem .8rem;background:#fff;color:#355448;text-decoration:none;font-size:.79rem;font-weight:700;cursor:pointer}.fin-btn.primary{background:var(--green);border-color:var(--green);color:#fff}
    .fin-card{background:#fff;border:1px solid var(--line);border-radius:11px;overflow:hidden;margin-bottom:1rem}.fin-card-head{padding:.9rem 1rem;border-bottom:1px solid var(--line)}.fin-card-head h2{font-size:.94rem;margin:0;color:#1e3b2e}.fin-card-head p{font-size:.76rem;color:var(--muted);margin:.25rem 0 0}.fin-card-body{padding:1rem}
    .fin-alert{padding:.72rem .9rem;border-radius:8px;margin:.7rem 0 1rem;font-size:.83rem}.fin-alert.success{background:#e8f6ec;color:#17633b}.fin-alert.error{background:#fff1eb;color:#9a3e18}
    .fin-label{display:block;font-size:.72rem;font-weight:700;color:#506259}.fin-input{display:block;width:100%;margin-top:.3rem;padding:.62rem .68rem;border:1px solid #dce6df;border-radius:7px;background:#fff;color:#25382e;font-size:.82rem}
    .fin-table-wrap{overflow:auto}.fin-table{width:100%;border-collapse:collapse;min-width:780px}.fin-table th{padding:.68rem .8rem;background:#f7faf8;text-align:left;font-size:.66rem;text-transform:uppercase;letter-spacing:.04em;color:#6d7e74;white-space:nowrap}.fin-table td{padding:.72rem .8rem;border-top:1px solid #edf2ee;font-size:.79rem;color:#43544a;white-space:nowrap}.fin-empty{text-align:center;color:#829087!important;padding:2rem!important}.fin-strong{font-weight:750;color:#203d30!important}
    .bulk-cheque-card{border-color:#b8d8c4}.bulk-cheque-card>.fin-card-head{display:flex;justify-content:space-between;align-items:center;gap:1rem}.bulk-cheque-badge{flex:none;padding:.3rem .55rem;border-radius:20px;background:#e9f5ee;color:#087a48;font-size:.65rem;font-weight:850;letter-spacing:.06em}.bulk-cheque-hint{margin:.5rem 0;color:#728178;font-size:.76rem}.bulk-cheque-search-results{display:grid;gap:.35rem;margin:.45rem 0 1rem}.bulk-cheque-search-result{display:flex;align-items:center;justify-content:space-between;gap:.75rem;padding:.6rem .75rem;border:1px solid #e3ebe6;border-radius:9px;background:#fbfdfb}.bulk-cheque-search-result span{display:flex;min-width:0;flex-direction:column;gap:.12rem}.bulk-cheque-search-result strong{font-size:.83rem}.bulk-cheque-search-result small{color:#75847b;font-size:.72rem}.bulk-cheque-search-result button{flex:none}
    .bulk-cheque-selected-head{display:flex;align-items:center;justify-content:space-between;gap:.7rem;margin:.8rem 0 .45rem}.bulk-cheque-selected-head>div{display:flex;flex-direction:column;gap:.15rem}.bulk-cheque-selected-head strong{font-size:.88rem}.bulk-cheque-selected-head small{color:#76847b;font-size:.72rem}.bulk-cheque-selected-head>span{font-size:.75rem;font-weight:750;color:#087a48}.bulk-cheque-table-wrap{max-height:400px}.bulk-cheque-allocation{width:150px;min-width:120px;padding:.5rem;border:1px solid #cedbd2;border-radius:7px}.bulk-cheque-remove{min-height:40px;border:0;background:transparent;color:#a33d35;font-weight:750;cursor:pointer;padding:.4rem}
    .bulk-cheque-fields{display:grid;grid-template-columns:repeat(4,minmax(150px,1fr));gap:.7rem;margin-top:1rem}.bulk-cheque-total,.bulk-cheque-submit{display:flex;align-items:center;justify-content:space-between;gap:.75rem;padding:.75rem 0}.bulk-cheque-total{border-bottom:1px solid #e7eee9;font-size:.8rem}.bulk-cheque-total>span:first-child{display:flex;gap:.5rem}.bulk-cheque-total strong{font-size:.95rem}.bulk-cheque-total.is-invalid{color:#ab392f}.bulk-cheque-total.is-valid{color:#087a48}.bulk-cheque-submit>span{color:#75847b;font-size:.72rem}.bulk-cheque-submit button:disabled{opacity:.48;cursor:not-allowed}
    @media(max-width:800px){.bulk-cheque-fields{grid-template-columns:repeat(2,minmax(0,1fr))}.bulk-cheque-submit{align-items:stretch;flex-direction:column}}@media(max-width:600px){.fin-nav{width:100%}.fin-nav .fin-btn{flex:1}.fin-card-body{padding:.75rem}}@media(max-width:480px){.bulk-cheque-fields{grid-template-columns:1fr}.bulk-cheque-card>.fin-card-head{align-items:flex-start}}
</style>
<div class="page-wrap"><div class="page-content" style="width:100%;padding:clamp(12px,2vw,28px)">
<main class="finance-page">
    <header class="fin-head">
        <div><h1>Record one cheque for multiple students</h1><p>Search and select students, set each student’s share, then record this cheque as one traceable batch.</p></div>
        <nav class="fin-nav" aria-label="Finance navigation"><a class="fin-btn" href="/finance/invoices">Back to invoices</a><a class="fin-btn" href="/finance/scholarships">Scholarships</a><a class="fin-btn" href="/finance">Finance overview</a></nav>
    </header>
    <?php if ($flash): ?><div class="fin-alert <?= $escape($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= $escape($flash['message']) ?></div><?php endif; ?>
    <section class="fin-card bulk-cheque-card">
        <div class="fin-card-head"><div><h2>Cheque details and student allocations</h2><p>Payments apply to each student's oldest outstanding invoice(s) first.</p></div><span class="bulk-cheque-badge">BULK CHEQUE</span></div>
        <div class="fin-card-body">
            <label class="fin-label" for="bulkChequeStudentSearch">Find students with a balance</label>
            <input class="fin-input" id="bulkChequeStudentSearch" type="search" autocomplete="off" placeholder="Search by student name or admission number…" aria-controls="bulkChequeSearchResults">
            <div class="bulk-cheque-hint" id="bulkChequeSearchStatus" aria-live="polite">Type at least 2 characters. Choose Add to include a student.</div>
            <div class="bulk-cheque-search-results" id="bulkChequeSearchResults"></div>
            <form id="bulkChequeForm" method="POST" action="/finance/payments/bulk-cheque">
                <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>">
                <div class="bulk-cheque-selected-head"><div><strong>Selected students</strong><small>Each student receives a separate receipt linked to the same cheque reference.</small></div><span id="bulkChequeSelectedCount">0 selected</span></div>
                <div class="fin-table-wrap bulk-cheque-table-wrap"><table class="fin-table"><thead><tr><th>Student</th><th>Admission</th><th>Class</th><th>Outstanding</th><th>Cheque allocation (KES)</th><th></th></tr></thead><tbody id="bulkChequeSelectedRows"><tr><td class="fin-empty" colspan="6">Search above and add students to this cheque.</td></tr></tbody></table></div>
                <div class="bulk-cheque-fields">
                    <label class="fin-label">Cheque number / reference<input class="fin-input" name="reference_number" maxlength="100" required placeholder="e.g. CHQ-004821"></label>
                    <label class="fin-label">Payment date<input class="fin-input" type="date" name="payment_date" required value="<?= date('Y-m-d') ?>"></label>
                    <label class="fin-label">Cheque total (KES)<input class="fin-input" id="bulkChequeAmount" name="cheque_amount" type="number" min="0.01" step="0.01" required placeholder="0.00"></label>
                    <label class="fin-label">Batch notes<input class="fin-input" name="notes" maxlength="1000" placeholder="Optional details about this cheque"></label>
                </div>
                <div class="bulk-cheque-total"><span>Allocated total <strong id="bulkChequeAllocationTotal">KES 0.00</strong></span><span id="bulkChequeDifference">Cheque total must equal allocations.</span><button type="button" class="fin-btn" id="bulkChequeUseTotal">Use allocated total</button></div>
                <div class="bulk-cheque-submit"><span>Record the cheque total only when it matches the student allocations.</span><button class="fin-btn primary" type="submit" id="bulkChequeSubmit" disabled>Record cheque payments</button></div>
            </form>
        </div>
    </section>
</main>
</div></div>
<script>
(() => {
    const input=document.getElementById('bulkChequeStudentSearch'), results=document.getElementById('bulkChequeSearchResults'), status=document.getElementById('bulkChequeSearchStatus'), rows=document.getElementById('bulkChequeSelectedRows'), count=document.getElementById('bulkChequeSelectedCount'), totalInput=document.getElementById('bulkChequeAmount'), allocated=document.getElementById('bulkChequeAllocationTotal'), difference=document.getElementById('bulkChequeDifference'), totalBox=document.querySelector('.bulk-cheque-total'), submit=document.getElementById('bulkChequeSubmit'), form=document.getElementById('bulkChequeForm');
    const selected=new Map(); let timer=0, controller=null, lastAllocationTotal=0;
    const money=value=>Number(value||0).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2});
    const escapeHtml=value=>String(value??'').replace(/[&<>"']/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[ch]));
    const cents=value=>Math.round((Number(value)||0)*100);
    const renderSelected=()=>{
        rows.replaceChildren();
        if(!selected.size){rows.innerHTML='<tr><td class="fin-empty" colspan="6">Search above and add students to this cheque.</td></tr>';}
        selected.forEach(student=>{
            const tr=document.createElement('tr');
            tr.innerHTML='<td class="fin-strong">'+escapeHtml(student.name)+'</td><td>'+escapeHtml(student.admission_number)+'</td><td>'+escapeHtml(student.className)+'</td><td>KES '+money(student.outstanding)+'</td><td><input class="bulk-cheque-allocation" type="number" min="0.01" max="'+Number(student.outstanding).toFixed(2)+'" step="0.01" required value="'+Number(student.amount).toFixed(2)+'" name="allocations['+Number(student.id)+']" aria-label="Cheque allocation for '+escapeHtml(student.name)+'"></td><td><button type="button" class="bulk-cheque-remove" data-remove="'+Number(student.id)+'">Remove</button></td>';
            rows.append(tr);
        });
        count.textContent=selected.size+' selected';
        updateTotal();
    };
    const updateTotal=()=>{
        const allocationCents=[...selected.values()].reduce((sum,student)=>sum+cents(student.amount),0);
        allocated.textContent='KES '+money(allocationCents/100);
        const chequeCents=cents(totalInput.value);
        const valid=selected.size>0&&chequeCents>0&&chequeCents===allocationCents;
        difference.textContent=valid?'Cheque total matches selected allocations.':(chequeCents>0?'Difference: KES '+money(Math.abs(chequeCents-allocationCents)/100):'Enter the cheque total and match it to the allocations.');
        totalBox.classList.toggle('is-valid',valid); totalBox.classList.toggle('is-invalid',chequeCents>0&&!valid); submit.disabled=!valid;
        lastAllocationTotal=allocationCents;
    };
    const addStudent=student=>{
        if(selected.has(Number(student.id))||selected.size>=100)return;
        selected.set(Number(student.id),{id:Number(student.id),name:[student.first_name,student.middle_name,student.last_name].filter(Boolean).join(' '),admission_number:student.admission_number,className:[student.grade_name,student.stream_name].filter(Boolean).join(' · ')||'Class not assigned',outstanding:Number(student.outstanding),amount:Number(student.outstanding)});
        renderSelected(); results.replaceChildren(); status.textContent=selected.size>=100?'Maximum of 100 students selected.':'Student added. Search to add another.';
        if(cents(totalInput.value)===lastAllocationTotal-cents(student.outstanding))totalInput.value=money(lastAllocationTotal/100).replaceAll(',','');
    };
    input.addEventListener('input',()=>{
        clearTimeout(timer); controller?.abort(); results.replaceChildren(); const query=input.value.trim();
        if(query.length<2){status.textContent='Type at least 2 characters. Choose Add to include a student.';return;}
        status.textContent='Searching students…'; timer=setTimeout(async()=>{
            controller=new AbortController();
            try{const params=new URLSearchParams({q:query,balance:'balance'});const response=await fetch('/finance/payment-students/search?'+params,{headers:{Accept:'application/json'},signal:controller.signal});const data=await response.json();if(!response.ok)throw new Error(data.error||'Student search failed.');const students=(data.students||[]).filter(student=>!selected.has(Number(student.id)));status.textContent=students.length?students.length+' student(s) found with a balance.':'No unselected students with balances matched.';
                students.slice(0,25).forEach(student=>{const name=[student.first_name,student.middle_name,student.last_name].filter(Boolean).join(' '),className=[student.grade_name,student.stream_name].filter(Boolean).join(' · ')||'Class not assigned';const row=document.createElement('div');row.className='bulk-cheque-search-result';row.innerHTML='<span><strong>'+escapeHtml(name)+'</strong><small>'+escapeHtml(student.admission_number)+' · '+escapeHtml(className)+' · Balance KES '+money(student.outstanding)+'</small></span><button class="fin-btn primary" type="button">Add</button>';row.querySelector('button').addEventListener('click',()=>addStudent(student));results.append(row);});
            }catch(error){if(error.name!=='AbortError')status.textContent=error.message||'Student search failed.';}
        },220);
    });
    rows.addEventListener('input',event=>{const input=event.target.closest('.bulk-cheque-allocation');if(!input)return;const studentId=Number(input.name.match(/\d+/)?.[0]);if(selected.has(studentId))selected.get(studentId).amount=Number(input.value);updateTotal();});
    rows.addEventListener('click',event=>{const button=event.target.closest('[data-remove]');if(!button)return;selected.delete(Number(button.dataset.remove));renderSelected();});
    totalInput.addEventListener('input',updateTotal);
    document.getElementById('bulkChequeUseTotal').addEventListener('click',()=>{const sum=[...selected.values()].reduce((value,student)=>value+cents(student.amount),0);totalInput.value=(sum/100).toFixed(2);updateTotal();});
    form.addEventListener('submit',event=>{updateTotal();if(!selected.size||cents(totalInput.value)!==[...selected.values()].reduce((sum,student)=>sum+cents(student.amount),0)){event.preventDefault();status.textContent='Make sure the cheque total matches all student allocations.';}});
})();
</script>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
