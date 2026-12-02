<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>
<style>
.tt-page{max-width:1500px;margin:0 auto;color:#193b2b}.tt-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:1rem}.tt-head h1{margin:0;color:#17432c;font-size:1.5rem}.tt-head p{margin:.35rem 0 0;color:#6f7e75;font-size:.82rem;line-height:1.5}.tt-panel{margin-bottom:1rem;background:#fff;border:1px solid #e1eae4;border-radius:13px;overflow:hidden;box-shadow:0 3px 12px #183d2908}.tt-filter{display:grid;grid-template-columns:minmax(190px,1fr) minmax(130px,190px) auto;align-items:end;gap:.75rem;padding:1rem}.tt-field{display:grid;gap:.32rem;color:#506259;font-size:.72rem;font-weight:750}.tt-field select,.tt-field input{width:100%;min-height:42px;padding:.6rem .7rem;border:1px solid #d7e2da;border-radius:8px;background:#fff;color:#263c30;font:inherit;font-size:.82rem}.tt-filter button,.tt-save,.tt-generate{min-height:42px;padding:.65rem 1rem;border:0;border-radius:8px;background:#087a48;color:#fff;font:inherit;font-size:.8rem;font-weight:750;cursor:pointer}.tt-generate{border:1px solid #cfe2d5;background:#f4faf6;color:#17683d}.tt-generate:disabled,.tt-save:disabled{opacity:.65;cursor:wait}.tt-notice{margin:0 0 1rem;padding:.75rem .9rem;border:1px solid #b9e2c7;border-radius:9px;background:#eaf7ef;color:#17683d;font-size:.8rem}.tt-notice.error{border-color:#ffd5d1;background:#fff1f0;color:#a23326}.tt-notice.warning{border-color:#f0dcaa;background:#fff8e7;color:#775610}.tt-summary{padding:.85rem 1rem;border-bottom:1px solid #e8eee9;background:#f8fbf9;color:#4f6256;font-size:.78rem}.tt-scroll{overflow:auto}.tt-table{width:100%;min-width:850px;border-collapse:separate;border-spacing:0;table-layout:fixed}.tt-table th{position:sticky;top:0;z-index:2;padding:.7rem .55rem;border-bottom:1px solid #dfe9e2;background:#f1f8f3;color:#42624d;text-align:center;font-size:.69rem;font-weight:800}.tt-table th:first-child{left:0;z-index:3;width:120px;text-align:left}.tt-table td{height:74px;padding:.4rem;border-right:1px solid #edf2ee;border-bottom:1px solid #edf2ee;vertical-align:middle}.tt-table td:first-child{position:sticky;left:0;z-index:1;width:120px;background:#fbfdfb}.tt-period{display:block;color:#274634;font-size:.76rem;font-weight:800}.tt-time{display:block;margin-top:.2rem;color:#748178;font-size:.67rem;white-space:nowrap}.tt-cell{display:grid;gap:.3rem;min-width:100px}.tt-select{width:100%;min-height:36px;padding:.4rem .45rem;border:1px solid #dce8e0;border-radius:7px;background:#fff;color:#294536;font:inherit;font-size:.72rem}.tt-room{width:100%;min-height:27px;padding:.28rem .45rem;border:1px solid #e3ebe5;border-radius:6px;color:#617067;font:inherit;font-size:.66rem}.tt-subject{display:block;color:#17633d;font-size:.76rem;font-weight:800}.tt-teacher{display:block;margin-top:3px;color:#748178;font-size:.66rem}.tt-room-label{display:inline-flex;margin-top:5px;padding:3px 6px;border-radius:5px;background:#f1f6f2;color:#5c7063;font-size:.63rem}.tt-empty-slot{color:#c3cdc6;font-size:.8rem}.tt-break-row td{height:38px;background:#f5f7f5!important;text-align:center;color:#758078;font-size:.7rem;font-weight:750}.tt-break-row td:first-child{color:#65736a}.tt-actions{display:flex;justify-content:space-between;align-items:center;gap:1rem;padding:.85rem 1rem;border-top:1px solid #e8eee9}.tt-actions-buttons{display:flex;gap:.55rem;flex-wrap:wrap}.tt-hint{color:#708077;font-size:.72rem;line-height:1.45}.tt-empty{padding:2rem 1rem;text-align:center;color:#687970;font-size:.84rem;line-height:1.6}.tt-empty strong{display:block;margin-bottom:.35rem;color:#214632;font-size:.95rem}.tt-view-grid .tt-table td{height:68px;text-align:center}.tt-view-grid .tt-table td:first-child{text-align:left}
@media(max-width:700px){.tt-filter{grid-template-columns:1fr 1fr;padding:.75rem;gap:.55rem}.tt-filter .tt-field:first-child{grid-column:1/-1}.tt-filter button{grid-column:1/-1;width:100%}.tt-head h1{font-size:1.3rem}.tt-actions{align-items:stretch;flex-direction:column}.tt-actions-buttons{width:100%}.tt-actions-buttons button{flex:1}.tt-save{width:100%}.tt-table{min-width:760px}.tt-table th:first-child,.tt-table td:first-child{width:100px}.tt-table th{padding:.6rem .35rem;font-size:.65rem}}
</style>
<div class="page-wrap"><div class="page-content"><main class="tt-page">
    <header class="tt-head"><div><h1>Timetable</h1><p>Build a full weekly schedule by choosing a subject for each lesson slot. Teacher and room clashes are checked before changes are saved.</p></div></header>

    <?php if ($flash): ?><div class="tt-notice<?= ($flash['type'] ?? '') === 'error' ? ' error' : '' ?>" role="<?= ($flash['type'] ?? '') === 'error' ? 'alert' : 'status' ?>"><?= $escape($flash['message'] ?? '') ?></div><?php endif; ?>

    <section class="tt-panel"><form class="tt-filter" method="get" action="/timetable">
        <label class="tt-field">Grade and stream<select name="stream_id" required><option value="">Choose a stream</option><?php foreach ($groups as $group): ?><option value="<?= (int)$group['stream_id'] ?>" <?= $stream && (int)$stream['stream_id'] === (int)$group['stream_id'] ? 'selected' : '' ?>><?= $escape($group['grade_name'].' · '.$group['stream_name']) ?></option><?php endforeach; ?></select></label>
        <label class="tt-field">Academic year<select name="academic_year" required><?php foreach ($yearValues as $year): ?><option value="<?= $escape($year) ?>" <?= $academicYear === $year ? 'selected' : '' ?>><?= $escape($year) ?></option><?php endforeach; ?></select></label>
        <button type="submit">Load timetable</button>
    </form></section>

    <?php if ($stream && $classes && $days && $periods): ?>
        <?php if ($canManage): ?>
        <form class="tt-panel" method="post" action="/timetable/save">
            <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>">
            <input type="hidden" name="stream_id" value="<?= (int)$stream['stream_id'] ?>">
            <input type="hidden" name="academic_year" value="<?= $escape($academicYear) ?>">
            <div class="tt-summary"><strong><?= $escape($stream['grade_name'].' · '.$stream['stream_name']) ?></strong> · <?= $escape($academicYear) ?> · Choose a subject in each slot. Leave free periods empty.</div>
            <div class="tt-notice" id="tt-generator-status" role="status" hidden></div>
            <div class="tt-scroll"><table class="tt-table"><thead><tr><th>Period</th><?php foreach ($days as $day): ?><th><?= $escape($day['day_name']) ?></th><?php endforeach; ?></tr></thead><tbody>
                <?php foreach ($periods as $period): $isBreak = !empty($period['break_type']); ?>
                    <tr<?= $isBreak ? ' class="tt-break-row"' : '' ?>><td><span class="tt-period">Period <?= (int)$period['period_number'] ?><?= $isBreak ? ' · '.$escape($period['break_type']) : '' ?></span><span class="tt-time"><?= $escape(substr($period['start_time'],0,5).'–'.substr($period['end_time'],0,5)) ?></span></td>
                    <?php foreach ($days as $day): $entry = $grid[(int)$day['day_of_week']][(int)$period['id']] ?? null; $entryClassIndex = $entry ? array_search((int)$entry['class_id'], array_map('intval', array_column($classes, 'id')), true) : false; $entryClass = $entryClassIndex !== false ? $classes[$entryClassIndex] : null; ?>
                        <td><?php if ($isBreak): ?><span class="tt-empty-slot">Break</span><?php else: ?><div class="tt-cell"><select class="tt-select" data-day="<?= (int)$day['day_of_week'] ?>" data-period="<?= (int)$period['id'] ?>" name="slots[<?= (int)$day['day_of_week'] ?>][<?= (int)$period['id'] ?>]" aria-label="<?= $escape($day['day_name'].' period '.$period['period_number']) ?>"><option value="">Free period</option><?php foreach ($classes as $class): ?><option value="<?= (int)$class['id'] ?>" data-room="<?= $escape($class['room_number'] ?? '') ?>" <?= $entry && (int)$entry['class_id'] === (int)$class['id'] ? 'selected' : '' ?>><?= $escape($class['subject_name'].(!empty($class['teacher_name']) ? ' · '.$class['teacher_name'] : '')) ?></option><?php endforeach; ?></select><input class="tt-room" maxlength="20" name="rooms[<?= (int)$day['day_of_week'] ?>][<?= (int)$period['id'] ?>]" value="<?= $escape($entry['room_number'] ?? ($entryClass['room_number'] ?? '')) ?>" placeholder="Room (optional)" aria-label="Room for <?= $escape($day['day_name'].' period '.$period['period_number']) ?>"></div><?php endif; ?></td>
                    <?php endforeach; ?></tr>
                <?php endforeach; ?>
            </tbody></table></div>
            <div class="tt-actions"><span class="tt-hint">Auto-generation balances subjects across the week and respects teacher availability, existing teaching times, and room bookings. Review or adjust the draft before saving.</span><div class="tt-actions-buttons"><button class="tt-generate" id="tt-auto-generate" type="button">Auto-generate draft</button><button class="tt-save" type="submit">Save weekly timetable</button></div></div>
        </form>
        <?php else: ?>
        <section class="tt-panel tt-view-grid"><div class="tt-summary"><strong><?= $escape($stream['grade_name'].' · '.$stream['stream_name']) ?></strong> · <?= $escape($academicYear) ?></div><div class="tt-scroll"><table class="tt-table"><thead><tr><th>Period</th><?php foreach ($days as $day): ?><th><?= $escape($day['day_name']) ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach ($periods as $period): ?><tr<?= !empty($period['break_type']) ? ' class="tt-break-row"' : '' ?>><td><span class="tt-period">Period <?= (int)$period['period_number'] ?><?= !empty($period['break_type']) ? ' · '.$escape($period['break_type']) : '' ?></span><span class="tt-time"><?= $escape(substr($period['start_time'],0,5).'–'.substr($period['end_time'],0,5)) ?></span></td><?php foreach ($days as $day): $entry=$grid[(int)$day['day_of_week']][(int)$period['id']] ?? null; ?><td><?php if ($entry): ?><span class="tt-subject"><?= $escape($entry['subject_name']) ?></span><?php if (!empty($entry['room_number'])): ?><span class="tt-room-label">Room <?= $escape($entry['room_number']) ?></span><?php endif; ?><?php else: ?><span class="tt-empty-slot">—</span><?php endif; ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div></section>
        <?php endif; ?>
    <?php elseif ($stream): ?>
        <section class="tt-panel tt-empty"><strong>No subject classes found for this stream and year.</strong>Choose another academic year or ask an administrator to set up the class subjects first.</section>
    <?php elseif (!$groups): ?>
        <section class="tt-panel tt-empty"><strong>No timetable classes are available.</strong>Class subjects need to be set up before a weekly timetable can be created.</section>
    <?php else: ?>
        <section class="tt-panel tt-empty"><strong>Select a grade and stream to get started.</strong>The weekly grid will show each school day and lesson period.</section>
    <?php endif; ?>
</main></div></div>
<script>
const autoGenerateButton=document.getElementById('tt-auto-generate');
autoGenerateButton?.addEventListener('click',async()=>{
    const form=autoGenerateButton.closest('form');
    const status=document.getElementById('tt-generator-status');
    const token=form?.querySelector('[name="csrf_token"]')?.value||'';
    const originalLabel=autoGenerateButton.textContent;
    autoGenerateButton.disabled=true;
    autoGenerateButton.textContent='Generating...';
    status.hidden=false;status.className='tt-notice';status.textContent='Balancing subjects and checking available teachers and rooms...';
    try{
        const data=new URLSearchParams({csrf_token:token,stream_id:form.querySelector('[name="stream_id"]').value,academic_year:form.querySelector('[name="academic_year"]').value});
        const response=await fetch('/timetable/generate',{method:'POST',headers:{'Accept':'application/json','Content-Type':'application/x-www-form-urlencoded;charset=UTF-8','X-CSRF-TOKEN':token},body:data.toString()});
        const result=await response.json();
        if(!response.ok||result.error)throw new Error(result.error||'Could not generate a timetable.');
        document.querySelectorAll('.tt-select').forEach(select=>{
            const day=select.dataset.day,period=select.dataset.period;
            select.value=result.slots?.[day]?.[period]||'';
            const room=select.closest('.tt-cell')?.querySelector('.tt-room');
            if(room)room.value=result.rooms?.[day]?.[period]||'';
        });
        status.className='tt-notice'+(result.unfilled>0?' warning':'');
        status.textContent=result.message||'Draft generated. Review it before saving.';
    }catch(error){status.className='tt-notice error';status.textContent=error.message||'Could not generate a timetable.';}
    finally{autoGenerateButton.disabled=false;autoGenerateButton.textContent=originalLabel;}
});
document.querySelectorAll('.tt-select').forEach(select=>select.addEventListener('change',()=>{
    const room=select.closest('.tt-cell')?.querySelector('.tt-room');
    if(!room)return;
    const option=select.selectedOptions[0];
    if(select.value)room.value=option?.dataset.room||'';
}));
</script>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
