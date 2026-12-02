<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
?>
<style>
    .students-page{width:100%;max-width:none}
    @media screen{
        .page-wrap{width:100%!important}
        .page-content.students-page{padding:.65rem .85rem!important}
        .students-header,.students-stats,.students-filter-card,.students-table-wrap{width:100%!important}
        .students-table-wrap{overflow-x:hidden}
        .students-table{width:100%!important;min-width:0!important;table-layout:fixed}
        .students-table th,.students-table td{overflow-wrap:anywhere}
        .students-table th:first-child,.students-table td:first-child{width:46px;text-align:center}
        .students-table th:nth-child(2),.students-table td:nth-child(2){width:19%}
        .students-table th:nth-child(3),.students-table td:nth-child(3){width:52px}
        .students-table th:nth-child(4),.students-table td:nth-child(4){width:15%}
        .students-table th:nth-child(5),.students-table td:nth-child(5){width:18%}
        .students-table th:nth-child(6),.students-table td:nth-child(6){width:9%}
        .students-table th:nth-child(7),.students-table td:nth-child(7){width:10%}
        .students-table th:nth-child(8),.students-table td:nth-child(8){width:15%}
    }
    @media screen and (max-width:900px){
        .page-content.students-page{padding:.45rem!important}
        .students-table-wrap{overflow:visible}
        .students-table{min-width:0!important}
    }
    .students-header{display:flex;justify-content:space-between;align-items:center;gap:.7rem;flex-wrap:wrap;padding:.7rem .85rem;background:#fff;border:1px solid #dce9e0;border-radius:9px;margin-bottom:.7rem!important}
    .students-header h1{font-size:1.25rem!important;margin:0!important;line-height:1.2}
    .students-header p{font-size:.73rem!important;margin:.2rem 0 0!important;line-height:1.25}
    .students-header-actions{display:flex;align-items:center;justify-content:flex-end;gap:.4rem;flex-wrap:wrap}
    .students-header-action{display:inline-flex;align-items:center;justify-content:center;gap:.35rem;min-height:36px;padding:.42rem .65rem;border:1px solid #d7e5dc;border-radius:7px;background:#fff;color:#315340;text-decoration:none;font-size:.74rem;font-weight:700;white-space:nowrap}
    .students-header-action svg{width:15px;height:15px;flex:0 0 15px}
    .students-header-action--soft{background:#edf6f0;color:#16633c;border-color:#edf6f0}
    .students-header-action--primary{background:#087a48;color:#fff;border-color:#087a48}
    .students-action-short{display:none}
    .students-filters input,.students-filters select{box-sizing:border-box;min-height:40px}
    .students-table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch}
    .students-table{width:100%;border-collapse:collapse;min-width:700px}
    .student-admission-mobile{display:none}
    @media(max-width:650px){
        .students-page{padding:12px!important}
        .students-header{align-items:center!important;gap:.5rem!important;padding:.55rem .65rem!important;margin-bottom:.6rem!important}
        .students-header>div:first-child{width:auto;flex:1;min-width:130px}
        .students-header h1{font-size:1.12rem!important}
        .students-header p{font-size:.68rem!important}
        .students-header-actions{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr));gap:.35rem!important;width:100%}
        .students-header-action{min-width:0;min-height:36px;padding:.35rem .4rem;font-size:.69rem}
        .students-action-long{display:none}.students-action-short{display:inline}
        .students-stats{gap:.4rem!important;margin-bottom:.65rem!important}
        .students-stats>div{min-height:48px!important;padding:.45rem!important}
        .students-stats>div p:first-child{font-size:.66rem!important}
        .students-stats>div p:last-child{font-size:1.05rem!important}
        .students-filter-card{padding:.65rem!important;margin-bottom:.75rem!important}
        .students-filters{display:grid!important;grid-template-columns:1fr 1fr;gap:.5rem!important}
        .students-filters>div:first-child{grid-column:1/-1}
        .students-filters>div{min-width:0!important}
        .students-filters label{font-size:.68rem!important}
        .students-filters input,.students-filters select{padding:.45rem!important;font-size:16px!important}
        .students-filter-actions{grid-column:1/-1;width:100%}
        .students-filter-actions button,.students-filter-actions a{flex:1;display:inline-flex;justify-content:center;align-items:center;min-height:40px}
        .students-table-wrap{overflow:visible}
        .students-table{display:block;width:100%;min-width:0}
        .students-table thead{display:none}
        .students-table tbody{display:grid;gap:.55rem;padding:.5rem}
        .students-table tbody tr{display:grid!important;grid-template-columns:32px minmax(0,1fr) auto;grid-template-areas:"number name status" "class class gender" "actions actions actions";gap:.3rem .65rem;padding:.55rem .65rem;border:1px solid #dce9e0;border-radius:8px;background:#fff}
        .students-table tbody tr:hover{background:#fff!important}
        .students-table tbody tr td{display:block;padding:.1rem!important;min-width:0;border:0;font-size:.76rem!important;white-space:normal!important}
        .students-table tbody tr td:first-child{grid-area:number;align-self:center;font-size:.78rem!important;font-weight:800;color:#087a48;text-align:center}
        .students-table tbody tr td:nth-child(2){grid-area:name;font-size:.83rem!important;padding-bottom:.25rem!important;border-bottom:1px solid #edf2ee}
        .students-table tbody tr td:nth-child(3),.students-table tbody tr td:nth-child(4){display:none}
        .students-table tbody tr td:nth-child(5){grid-area:class}
        .students-table tbody tr td:nth-child(6){grid-area:gender}
        .students-table tbody tr td:nth-child(7){grid-area:status}
        .students-table tbody tr td:nth-child(8){grid-area:actions;display:flex;flex-wrap:wrap;gap:.35rem;align-items:center;justify-content:flex-end;border-top:1px solid #edf2ee;padding-top:.3rem!important}
        .students-table tbody tr td:nth-child(5)::before,.students-table tbody tr td:nth-child(6)::before,.students-table tbody tr td:nth-child(7)::before{content:attr(data-label);display:block;margin-bottom:.15rem;font-size:.59rem;font-weight:700;color:#78877e;text-transform:uppercase;letter-spacing:.03em}
        .student-admission-mobile{display:block;margin-top:.12rem;font-size:.68rem;color:#087a48;font-weight:600}
        .students-table tbody tr td:nth-child(8) a,.students-table tbody tr td:nth-child(8) button{display:inline-flex;align-items:center;justify-content:center;min-height:32px;padding:.25rem .45rem!important;margin:0!important;border:1px solid #e2ebe5!important;border-radius:6px;background:#fff!important;font-size:.68rem!important;text-decoration:none}
        .students-table tbody tr td:nth-child(8) button{color:#b42318!important}
        .students-table tbody tr.students-empty-row{display:block!important}
        .students-table tbody tr td[colspan]{grid-area:auto;text-align:center;padding:.8rem!important}
        .students-pagination{gap:.35rem!important;margin-top:.75rem!important}
        .students-pagination a{padding:.4rem .65rem!important}
    }
</style>
<div class="page-wrap">
<div class="page-content students-page" style="width:100%;">

<?php if (isset($_SESSION['success_message'])): ?>
<div style="background:#d1fae5;border:1px solid #6ee7b7;color:#065f46;padding:0.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:0.875rem;">
    âœ“ <?= htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
</div>
<?php endif; ?>
<?php if (isset($_SESSION['error_message'])): ?>
<div style="background:#fee2e2;border:1px solid #fca5a5;color:#991b1b;padding:0.75rem 1rem;border-radius:7px;margin-bottom:1rem;font-size:0.875rem;">
    âœ— <?= htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
</div>
<?php endif; ?>

<!-- Page Header -->
<div class="students-header">
    <div>
        <h1 style="font-weight:700;color:#087A48;">Students</h1>
        <p style="color:#666;">Manage all student records</p>
    </div>
    <div class="students-header-actions">
        <a class="students-header-action" href="/data-exchange/students/print" target="_blank" rel="noopener" title="Open the full student roster for printing with the school letterhead">
            <svg aria-hidden="true" style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v8H6z"/></svg>
            <span class="students-action-long">Print Student List</span><span class="students-action-short">Print list</span>
        </a>
        <a class="students-header-action students-header-action--soft" href="/students/promotions"><span class="students-action-long">Promotions &amp; Exits</span><span class="students-action-short">Promotions</span></a>
        <a class="students-header-action students-header-action--primary" href="/students/create">
            <svg style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            <span class="students-action-long">Add Student</span><span class="students-action-short">Add student</span>
        </a>
    </div>
</div>

<!-- Stats -->
<div class="students-stats" style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.6rem;margin-bottom:.9rem;">
    <?php foreach ([['Total','total','#087A48'],['Active','active','#059669'],['Inactive','inactive','#d97706']] as [$lbl,$key,$clr]): ?>
    <div style="background:#fff;border-radius:8px;padding:.65rem .9rem;border:1px solid #d1e8dc;display:flex;align-items:center;justify-content:space-between;gap:.5rem;min-height:58px;">
        <p style="font-size:0.75rem;color:#666;margin:0;"><?= $lbl ?> Students</p>
        <p style="font-size:1.25rem;line-height:1;font-weight:700;color:<?= $clr ?>;margin:0;"><?= $stats[$key] ?></p>
    </div>
    <?php endforeach; ?>
</div>

<!-- Filters -->
<div class="students-filter-card" style="background:#fff;border-radius:8px;padding:1rem;border:1px solid #d1e8dc;margin-bottom:1.25rem;">
    <form class="students-filters" id="studentFilters" method="GET" action="/students" style="display:flex;flex-wrap:wrap;gap:0.75rem;align-items:flex-end;">
        <div style="flex:1;min-width:160px;">
            <label style="font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Search</label>
            <input id="studentLiveSearch" type="search" name="search" placeholder="Name or admission no..." value="<?= htmlspecialchars($search) ?>" autocomplete="off"
                style="width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.85rem;"/>
        </div>
        <div style="flex:1;min-width:130px;">
            <label style="font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Grade</label>
            <select name="grade" id="filterGrade" style="width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.85rem;">
                <option value="">All Grades</option>
                <?php foreach ($grades as $g): ?>
                <option value="<?= $g['id'] ?>" <?= $gradeFilter == $g['id'] ? 'selected' : '' ?>><?= htmlspecialchars($g['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="flex:1;min-width:130px;">
            <label style="font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Stream</label>
            <select name="stream" id="filterStream" style="width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.85rem;">
                <option value="">All Streams</option>
                <?php if ($gradeFilter && isset($streamsMap[$gradeFilter])): foreach ($streamsMap[$gradeFilter] as $s): ?>
                <option value="<?= $s['id'] ?>" <?= $streamFilter == $s['id'] ? 'selected' : '' ?>><?= htmlspecialchars($s['name']) ?></option>
                <?php endforeach; endif; ?>
            </select>
        </div>
        <div style="flex:1;min-width:130px;">
            <label style="font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Status</label>
            <select name="status" style="width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.85rem;">
                <option value="">All statuses</option><?php foreach (['Active','Inactive','Suspended','Transferred','Graduated'] as $option): ?><option value="<?= $option ?>" <?= $statusFilter===$option?'selected':'' ?>><?= $option ?></option><?php endforeach; ?>
            </select>
        </div>
        <div style="flex:1;min-width:130px;">
            <label style="font-size:0.75rem;font-weight:600;color:#444;display:block;margin-bottom:4px;">Gender</label>
            <select name="gender" style="width:100%;padding:0.5rem 0.75rem;border:1px solid #ccc;border-radius:6px;font-size:0.85rem;">
                <option value="">All genders</option><option value="Female" <?= $genderFilter==='Female'?'selected':'' ?>>Female</option><option value="Male" <?= $genderFilter==='Male'?'selected':'' ?>>Male</option>
            </select>
        </div>
        <div class="students-filter-actions" style="display:flex;gap:0.5rem;">
            <button type="submit" style="background:#087A48;color:#fff;padding:0.5rem 1rem;border:none;border-radius:6px;font-weight:600;cursor:pointer;font-size:0.85rem;">Filter</button>
            <a href="/students" style="background:#f3f4f6;color:#444;padding:0.5rem 1rem;border-radius:6px;font-size:0.85rem;text-decoration:none;font-weight:500;">Clear</a>
        </div>
    </form>
</div>

<!-- Table -->
<div style="background:#fff;border-radius:8px;border:1px solid #d1e8dc;overflow:hidden;">
    <div class="students-table-wrap">
    <table class="students-table">
        <thead>
            <tr style="background:#f0faf5;border-bottom:2px solid #d1e8dc;">
                <th style="width:46px;padding:0.75rem .5rem;text-align:center;font-size:0.75rem;font-weight:700;color:#087A48;text-transform:uppercase;letter-spacing:0.04em;">#</th>
                <th style="padding:0.75rem 1rem;text-align:left;font-size:0.75rem;font-weight:700;color:#087A48;text-transform:uppercase;letter-spacing:0.04em;">Name</th>
                <th aria-label="Student photo" style="width:52px;padding:0.5rem;text-align:center;"></th>
                <th style="padding:0.75rem 1rem;text-align:left;font-size:0.75rem;font-weight:700;color:#087A48;text-transform:uppercase;letter-spacing:0.04em;">Admission No.</th>
                <th style="padding:0.75rem 1rem;text-align:left;font-size:0.75rem;font-weight:700;color:#087A48;text-transform:uppercase;letter-spacing:0.04em;">Class/Stream</th>
                <th style="padding:0.75rem 1rem;text-align:left;font-size:0.75rem;font-weight:700;color:#087A48;text-transform:uppercase;letter-spacing:0.04em;">Gender</th>
                <th style="padding:0.75rem 1rem;text-align:left;font-size:0.75rem;font-weight:700;color:#087A48;text-transform:uppercase;letter-spacing:0.04em;">Status</th>
                <th style="padding:0.75rem 1rem;text-align:center;font-size:0.75rem;font-weight:700;color:#087A48;text-transform:uppercase;letter-spacing:0.04em;">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($students)): ?>
            <tr class="students-empty-row"><td colspan="8" style="padding:3rem;text-align:center;color:#888;font-size:0.9rem;">
                No students found. <a href="/students/create" style="color:#087A48;font-weight:600;">Add one now â†’</a>
            </td></tr>
        <?php else: foreach ($students as $index => $s): ?>
            <tr style="border-bottom:1px solid #f0f0f0;" onmouseover="this.style.background='#f9fffe'" onmouseout="this.style.background=''">
                <td style="padding:0.75rem .5rem;text-align:center;font-size:0.85rem;font-weight:700;color:#087A48;"><?= ((int)$page - 1) * (int)$perPage + $index + 1 ?></td>
                <td style="padding:0.75rem 1rem;font-size:0.875rem;font-weight:600;color:#1a1a1a;"><?= htmlspecialchars($s['first_name'].' '.($s['middle_name'] ? $s['middle_name'].' ' : '').$s['last_name']) ?><span class="student-admission-mobile"><?= htmlspecialchars($s['admission_number']) ?></span></td>
                <td style="padding:0.75rem 1rem;">
                    <div style="display:flex;align-items:center;gap:0.6rem;">
                        <?php $studentAvatarStudent = $s; $studentAvatarStyle = 'width:32px;height:32px;border-radius:50%;object-fit:cover;border:2px solid #d1e8dc;flex-shrink:0;'; require BASE_PATH . '/views/shared/student-avatar.php'; ?>
                    </div>
                </td>
                <td style="padding:0.75rem 1rem;font-size:0.85rem;font-weight:600;color:#087A48;"><?= htmlspecialchars($s['admission_number']) ?></td>
                <td data-label="Class / stream" style="padding:0.75rem 1rem;font-size:0.85rem;color:#444;">
                    <?= htmlspecialchars($s['grade_name'] ?? 'N/A') ?> &bull; <?= htmlspecialchars($s['stream_name'] ?? 'N/A') ?>
                </td>
                <td data-label="Gender" style="padding:0.75rem 1rem;font-size:0.85rem;color:#444;"><?= htmlspecialchars($s['gender'] ?? '—') ?></td>
                <td data-label="Status" style="padding:0.75rem 1rem;">
                    <?php
                    $sc = ['Active'=>['#d1fae5','#065f46'],'Inactive'=>['#fee2e2','#991b1b'],'Suspended'=>['#fef3c7','#92400e'],'Transferred'=>['#dbeafe','#1e40af'],'Graduated'=>['#ede9fe','#5b21b6']];
                    [$bg,$fg] = $sc[$s['status']] ?? ['#f3f4f6','#374151'];
                    ?>
                    <span style="background:<?= $bg ?>;color:<?= $fg ?>;padding:3px 10px;border-radius:20px;font-size:0.75rem;font-weight:600;"><?= htmlspecialchars($s['status']) ?></span>
                </td>
                <td style="padding:0.75rem 1rem;text-align:center;">
                    <a href="/students/<?= $s['id'] ?>" style="color:#087A48;font-size:0.8rem;font-weight:600;text-decoration:none;margin-right:0.75rem;">View</a>
                    <a href="/students/<?= $s['id'] ?>/edit" style="color:#059669;font-size:0.8rem;font-weight:600;text-decoration:none;margin-right:0.55rem;">Edit</a>
                    <form method="POST" action="/students/<?= (int)$s['id'] ?>/delete" style="display:inline;" onsubmit="return confirm('Delete this student? This cannot be undone.');">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" style="background:none;border:0;padding:0;color:#b42318;font-size:0.8rem;font-weight:600;cursor:pointer;">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
    </div>
</div>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
<div class="students-pagination" style="display:flex;justify-content:center;align-items:center;gap:0.5rem;margin-top:1.25rem;flex-wrap:wrap;">
    <?php
    $qs = http_build_query(array_filter(['search'=>$search,'grade'=>$gradeFilter,'stream'=>$streamFilter,'status'=>$statusFilter,'gender'=>$genderFilter]));
    if ($hasPreviousPage): ?>
    <a href="/students?page=<?= $page-1 ?>&<?= $qs ?>" style="background:#087A48;color:#fff;padding:0.4rem 0.9rem;border-radius:6px;text-decoration:none;font-size:0.85rem;">â† Prev</a>
    <?php endif; ?>
    <span style="font-size:0.85rem;color:#666;">Page <?= $page ?> of <?= $totalPages ?> &nbsp;(<?= $total ?> students)</span>
    <?php if ($hasNextPage): ?>
    <a href="/students?page=<?= $page+1 ?>&<?= $qs ?>" style="background:#087A48;color:#fff;padding:0.4rem 0.9rem;border-radius:6px;text-decoration:none;font-size:0.85rem;">Next â†’</a>
    <?php endif; ?>
</div>
<?php endif; ?>

</div>
</div>
</div>

<script>
const streamsMap = <?= json_encode($streamsMap) ?>;
document.getElementById('filterGrade').addEventListener('change', function() {
    const sel = document.getElementById('filterStream');
    sel.innerHTML = '<option value="">All Streams</option>';
    (streamsMap[this.value] || []).forEach(s => {
        sel.innerHTML += `<option value="${s.id}">${s.name}</option>`;
    });
});
const studentFilterForm = document.getElementById('studentFilters');
const liveStudentSearch = document.getElementById('studentLiveSearch');
let studentSearchTimer;
liveStudentSearch.addEventListener('input', function() {
    clearTimeout(studentSearchTimer);
    studentSearchTimer = setTimeout(() => studentFilterForm.requestSubmit(), 350);
});
studentFilterForm.querySelector('[name="stream"]').addEventListener('change', () => studentFilterForm.requestSubmit());
studentFilterForm.querySelector('[name="status"]').addEventListener('change', () => studentFilterForm.requestSubmit());
studentFilterForm.querySelector('[name="gender"]').addEventListener('change', () => studentFilterForm.requestSubmit());
</script>

<?php
$content = ob_get_clean();
require BASE_PATH . '/views/layout/app.php';
?>
