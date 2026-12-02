<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$subjectGroups = [];
foreach ($subjects as $subject) {
    $level = trim((string)($subject['department'] ?? '')) ?: 'Other subjects';
    $subjectGroups[$level][] = $subject;
}
$levelOrder = ['Pre-Primary', 'Lower Primary', 'Upper Primary', 'Junior School', 'Other subjects'];
uksort($subjectGroups, static function ($a, $b) use ($levelOrder) {
    $aOrder = array_search($a, $levelOrder, true);
    $bOrder = array_search($b, $levelOrder, true);
    return ($aOrder === false ? 99 : $aOrder) <=> ($bOrder === false ? 99 : $bOrder) ?: strcasecmp($a, $b);
});
?>
<style>
    .subjects-page{width:100%;min-width:0;max-width:none;margin:0;color:#1e3429}
    .subjects-header{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;margin-bottom:1.2rem;flex-wrap:wrap}
    .subjects-eyebrow{font-size:.72rem;letter-spacing:.12em;text-transform:uppercase;font-weight:800;color:#087a48;margin:0 0 .4rem}
    .subjects-header h1{font-size:1.65rem;letter-spacing:-.03em;margin:0;color:#18392a}
    .subjects-header p{margin:.4rem 0 0;color:#718078;font-size:.88rem}
    .subjects-add{display:inline-flex;align-items:center;gap:.5rem;background:#087a48;color:#fff;border-radius:9px;padding:.68rem .95rem;text-decoration:none;font-size:.84rem;font-weight:700;box-shadow:0 5px 12px #087a4828}
    .subjects-add svg{width:16px;height:16px}
    .subjects-flash{background:#eaf7ef;border:1px solid #b9e2c7;color:#17683d;padding:.75rem 1rem;border-radius:9px;margin-bottom:1rem;font-size:.85rem}
    .subject-bulk-toolbar{display:flex;align-items:center;gap:.8rem;flex-wrap:wrap;margin:0 0 1rem;padding:.7rem .85rem;background:#fff;border:1px solid #e1ebe4;border-radius:10px}
    .subject-bulk-select-all{display:inline-flex;align-items:center;gap:.45rem;color:#40584a;font-size:.78rem;font-weight:700;cursor:pointer}
    .subject-bulk-toolbar input[type=checkbox],.subject-select-cell input{width:16px;height:16px;accent-color:#087a48;cursor:pointer}
    .subject-selected-count{color:#718078;font-size:.76rem}
    .subject-bulk-delete{margin-left:auto;padding:.45rem .75rem;border:1px solid #efcaca;border-radius:7px;background:#fff5f5;color:#b42323;font-size:.76rem;font-weight:750;cursor:pointer}
    .subject-bulk-delete:disabled{opacity:.5;cursor:not-allowed}
    .subject-level{background:#fff;border:1px solid #e1ebe4;border-radius:13px;overflow:hidden;margin-bottom:1rem}
    .subject-level-head{display:flex;justify-content:space-between;align-items:center;gap:.8rem;padding:.9rem 1.1rem;background:#f7faf8;border-bottom:1px solid #e8eee9}
    .subject-level-head h2{font-size:.95rem;margin:0;color:#224333}
    .subject-count{font-size:.7rem;font-weight:700;color:#50715f;background:#e8f3ec;padding:.25rem .55rem;border-radius:99px;white-space:nowrap}
    .subject-table-wrap{overflow-x:auto}
    .subject-table{width:100%;border-collapse:collapse;min-width:650px}
    .subject-table th{padding:.65rem .9rem;text-align:left;font-size:.67rem;letter-spacing:.05em;text-transform:uppercase;color:#718078;background:#fff;font-weight:800}
    .subject-table td{padding:.7rem .9rem;border-top:1px solid #edf2ee;font-size:.8rem;color:#506057;vertical-align:middle}
    .subject-table tbody tr:hover{background:#fbfdfb}
    .subject-code{font-weight:800;color:#087a48!important;white-space:nowrap}
    .subject-name{font-weight:700;color:#273f32!important}
    .subject-type{display:inline-block;border-radius:99px;padding:.25rem .55rem;font-size:.68rem;font-weight:700;background:#eaf6ee;color:#277346}
    .subject-type.elective{background:#f1f3f2;color:#66736b}
    .subject-actions{display:flex;gap:.65rem;align-items:center;justify-content:flex-end;white-space:nowrap}
    .subject-actions a{font-size:.75rem;font-weight:700;text-decoration:none;color:#087a48}
    .subject-actions a.edit{color:#177b61}
    .subject-actions button{background:none;border:0;padding:0;color:#c43e3e;font-size:.75rem;font-weight:700;cursor:pointer}
    .subjects-empty{padding:2.5rem 1rem;text-align:center;color:#7c8981;background:#fff;border:1px dashed #cddbd1;border-radius:12px;font-size:.87rem}
    @media(max-width:650px){.page-wrap:has(.subjects-page) .page-content{width:100%;max-width:none;padding:.75rem!important}.subjects-page{width:100%;max-width:none;margin:0;padding:0}.subjects-header h1{font-size:1.4rem}.subjects-header>div{min-width:0;max-width:100%}.subjects-header p{line-height:1.45}.subjects-add{width:100%;justify-content:center}.subject-level{width:100%;margin-bottom:.75rem}.subject-level-head{padding:.75rem .85rem}.subject-table-wrap{width:100%;overflow:visible;padding:.5rem}.subject-table{display:block;width:100%;min-width:0;max-width:100%}.subject-table thead{display:none}.subject-table tbody{display:grid;width:100%;gap:.6rem}.subject-table tbody tr{display:grid;width:100%;min-width:0;grid-template-columns:1fr 1fr;border:1px solid #dce8e0;border-radius:9px;overflow:hidden;background:#fff}.subject-table td{display:flex;flex-direction:column;align-items:flex-start;gap:.25rem;min-width:0;padding:.58rem .65rem!important;font-size:.78rem!important;overflow-wrap:anywhere;word-break:break-word}.subject-table td::before{content:attr(data-label);font-size:.61rem;font-weight:750;letter-spacing:.04em;text-transform:uppercase;color:#718078}.subject-table td:nth-child(1),.subject-table td:nth-child(2),.subject-table td:nth-child(4),.subject-table td:last-child{grid-column:1/-1}.subject-table td:nth-child(2){background:#f2faf5;border-bottom:1px solid #e4eee7;font-size:.9rem!important}.subject-table td:last-child{border-top:1px solid #edf2ee}.subject-actions{justify-content:flex-start;flex-wrap:wrap;gap:.45rem;white-space:normal}.subject-actions a,.subject-actions button{display:inline-flex;padding:.42rem .55rem;border:1px solid #dce8e0;border-radius:6px;background:#fff;font-size:.73rem!important}.subject-actions form{display:inline-flex}.subject-actions button{color:#c43e3e}}
</style>
<style>
    @media(min-width:651px){.subject-table{min-width:720px}}
    .subject-select-cell{width:48px;text-align:center}
    @media(max-width:650px){
        .subject-bulk-toolbar{gap:.5rem}
        .subject-bulk-delete{margin-left:0}
        .subject-table tbody tr{position:relative}
        .subject-table td:first-child{position:absolute;top:.25rem;right:.4rem;z-index:1;display:block;padding:.25rem!important;border:0!important}
        .subject-table td:first-child::before{content:none}
        .subject-table td:nth-child(2){padding-right:2.5rem!important;background:#fff;border-bottom:0;font-size:.78rem!important}
        .subject-table td:nth-child(3){grid-column:1/-1;background:#f2faf5;border-bottom:1px solid #e4eee7;font-size:.9rem!important}
        .subject-table td:nth-child(4){grid-column:auto}
        .subject-table td:nth-child(5){grid-column:1/-1}
        .subject-table td:nth-child(6){grid-column:auto}
    }
</style>
<div class="page-wrap"><div class="page-content" style="width:100%;">
    <main class="subjects-page">
        <?php if (isset($_SESSION['flash'])): ?><div class="subjects-flash" role="status"><?= htmlspecialchars((string)$_SESSION['flash'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['flash']); ?></div><?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?><div class="subjects-flash" role="alert" style="background:#fff1f0;border-color:#ffd5d1;color:#a23326;"><?= htmlspecialchars((string)$_SESSION['error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error']); ?></div><?php endif; ?>
        <header class="subjects-header">
            <div><p class="subjects-eyebrow">CBC curriculum</p><h1>Learning areas</h1><p>Subjects organised by Pre-Primary, Lower Primary, Upper Primary and Junior School.</p></div>
            <a class="subjects-add" href="/subjects/create"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>Add Subject</a>
        </header>

        <?php if (empty($subjectGroups)): ?>
            <div class="subjects-empty">No subjects yet. <a href="/subjects/create" style="color:#087a48;font-weight:700">Add a learning area</a> to get started.</div>
        <?php else: ?>
            <form class="subject-bulk-toolbar" id="subject-bulk-form" method="POST" action="/subjects/bulk-delete" onsubmit="return confirmBulkSubjectDelete()">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <label class="subject-bulk-select-all"><input type="checkbox" id="select-all-subjects">Select all subjects</label>
                <span class="subject-selected-count" id="subject-selected-count" aria-live="polite">0 selected</span>
                <button class="subject-bulk-delete" id="delete-selected-subjects" type="submit" disabled>Delete selected</button>
            </form>
            <?php foreach ($subjectGroups as $level => $group): ?>
            <section class="subject-level">
                <header class="subject-level-head"><h2><?= htmlspecialchars($level, ENT_QUOTES, 'UTF-8') ?></h2><span class="subject-count"><?= count($group) ?> <?= count($group) === 1 ? 'learning area' : 'learning areas' ?></span></header>
                <div class="subject-table-wrap"><table class="subject-table">
                    <thead><tr><th scope="col" style="width:48px">Select</th><th scope="col">Code</th><th scope="col">Learning area</th><th scope="col">Category</th><th scope="col">Description</th><th scope="col">Type</th><th scope="col" style="text-align:right">Actions</th></tr></thead>
                    <tbody><?php foreach ($group as $s): ?>
                        <tr>
                            <td class="subject-select-cell" data-label="Select"><input class="subject-select" type="checkbox" name="subject_ids[]" value="<?= (int)$s['id'] ?>" form="subject-bulk-form" aria-label="Select <?= htmlspecialchars((string)$s['name'], ENT_QUOTES, 'UTF-8') ?>"></td>
                            <td class="subject-code" data-label="Code"><?= htmlspecialchars((string)$s['code'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="subject-name" data-label="Learning area"><?= htmlspecialchars((string)$s['name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td data-label="Category"><?= htmlspecialchars((string)($s['category'] ?: '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td data-label="Description"><?= htmlspecialchars((string)($s['description'] ?: '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td data-label="Type"><span class="subject-type <?= !empty($s['is_compulsory']) ? '' : 'elective' ?>"><?= !empty($s['is_compulsory']) ? 'Core' : 'Optional' ?></span></td>
                            <td data-label="Actions"><div class="subject-actions">
                                <a href="/subjects/<?= (int)$s['id'] ?>">View</a><a class="edit" href="/subjects/<?= (int)$s['id'] ?>/edit">Edit</a>
                                <form method="POST" action="/subjects/<?= (int)$s['id'] ?>/delete" style="display:inline" onsubmit="return confirm('Delete this subject?')"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>"><button type="submit">Delete</button></form>
                            </div></td>
                        </tr>
                    <?php endforeach; ?></tbody>
                </table></div>
            </section>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>
</div></div>
<script>
(() => {
    const selectionForm = document.getElementById('subject-bulk-form');
    if (!selectionForm) return;

    const subjectCheckboxes = Array.from(document.querySelectorAll('.subject-select'));
    const selectAll = document.getElementById('select-all-subjects');
    const selectedCount = document.getElementById('subject-selected-count');
    const deleteButton = document.getElementById('delete-selected-subjects');

    const updateSelection = () => {
        const selected = subjectCheckboxes.filter((checkbox) => checkbox.checked).length;
        selectedCount.textContent = `${selected} selected`;
        deleteButton.disabled = selected === 0;
        selectAll.checked = subjectCheckboxes.length > 0 && selected === subjectCheckboxes.length;
        selectAll.indeterminate = selected > 0 && selected < subjectCheckboxes.length;
    };

    selectAll.addEventListener('change', () => {
        subjectCheckboxes.forEach((checkbox) => {
            checkbox.checked = selectAll.checked;
        });
        updateSelection();
    });
    subjectCheckboxes.forEach((checkbox) => checkbox.addEventListener('change', updateSelection));

    window.confirmBulkSubjectDelete = () => {
        const selected = subjectCheckboxes.filter((checkbox) => checkbox.checked).length;
        return selected > 0 && window.confirm(`Remove ${selected} selected subject(s) from active use? Existing classes and assessment history will be preserved.`);
    };
})();
</script>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
