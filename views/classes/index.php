<?php ob_start(); require BASE_PATH . '/views/layout/sidebar.php'; ?>
<style>
.classes-toolbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;flex-wrap:wrap;gap:.75rem}.classes-actions{display:flex;gap:.5rem;align-items:center;flex-wrap:wrap}.classes-year-filter{display:flex;gap:.5rem;flex-wrap:wrap}.classes-searchbar{display:flex;align-items:center;justify-content:space-between;gap:.75rem;flex-wrap:wrap;padding:.75rem 1rem;border-bottom:1px solid #e7eee9}.classes-search-label{display:flex;align-items:center;gap:.5rem;flex:1;min-width:min(100%,280px);max-width:520px}.classes-table-scroll{overflow-x:auto}
@media(max-width:700px){.classes-toolbar{align-items:stretch}.classes-actions{display:grid;grid-template-columns:1fr 1fr;width:100%}.classes-year-filter{grid-column:1/-1}.classes-year-filter input{flex:1!important;width:auto!important;min-width:0}.classes-actions>a{justify-content:center;text-align:center;padding:.65rem .5rem!important}.classes-searchbar{align-items:stretch}.classes-search-label{min-width:100%;max-width:none}.classes-searchbar #class-search-count{text-align:right}.classes-table-scroll{overflow:visible;padding:.55rem}#class-mobile-table{display:block;width:100%;min-width:0!important;border-collapse:separate!important}#class-mobile-table thead{display:none}#class-mobile-table tbody{display:grid;gap:.65rem}#class-mobile-table tr.class-search-row{display:grid;grid-template-columns:1fr 1fr;gap:0;border:1px solid #dce8e0!important;border-radius:9px;overflow:hidden;background:#fff}#class-mobile-table tr.class-search-row td{display:flex;flex-direction:column;gap:.2rem;min-width:0;padding:.65rem .7rem!important;text-align:left!important;font-size:.8rem!important;overflow-wrap:anywhere}#class-mobile-table tr.class-search-row td::before{content:attr(data-label);font-size:.62rem;font-weight:750;letter-spacing:.04em;text-transform:uppercase;color:#718078}#class-mobile-table tr.class-search-row td:first-child{grid-column:1/-1;background:#f2faf5;border-bottom:1px solid #e4eee7;font-size:.9rem!important}#class-mobile-table tr.class-search-row td:nth-child(2),#class-mobile-table tr.class-search-row td:nth-child(3),#class-mobile-table tr.class-search-row td:nth-child(4){grid-column:1/-1}#class-mobile-table tr.class-search-row td:last-child{grid-column:1/-1;border-top:1px solid #edf2ee;display:flex;flex-direction:row;align-items:center;justify-content:flex-start;flex-wrap:wrap;gap:.3rem}#class-mobile-table tr.class-search-row td:last-child::before{width:100%}#class-mobile-table tr.class-search-row td:last-child a,#class-mobile-table tr.class-search-row td:last-child button{padding:.4rem .5rem;border:1px solid #dce8e0;border-radius:6px;background:#fff;text-decoration:none!important;margin:0!important}#class-mobile-table tr.class-search-row td:last-child form{display:inline-flex}#class-mobile-table .class-empty-state{display:block}#class-mobile-table .class-empty-state td{display:block;padding:1.25rem!important}}
</style>
<div class="page-wrap"><div class="page-content"><div style="width:100%;">

<div class="classes-toolbar">
    <div>
        <a href="/dashboard" style="display:inline-flex;align-items:center;gap:.35rem;color:#087A48;font-size:.8rem;font-weight:600;text-decoration:none;margin-bottom:.45rem;">← Back to Dashboard</a>
        <h1 style="font-size:1.4rem;font-weight:700;color:#087A48;margin-bottom:2px;">Classes</h1>
        <p style="font-size:.8rem;color:#666;">Academic year: <?= htmlspecialchars($academic_year) ?></p>
    </div>
    <div class="classes-actions">
        <form method="GET" class="classes-year-filter">
            <input type="number" name="year" value="<?= htmlspecialchars($academic_year) ?>" min="2020" max="2030"
                style="padding:.45rem .75rem;border:1px solid #ccc;border-radius:6px;font-size:.85rem;width:90px;">
            <button type="submit" style="background:#f3f4f6;color:#444;padding:.45rem .9rem;border:1px solid #ccc;border-radius:6px;font-size:.85rem;cursor:pointer;">Filter</button>
        </form>
        <a href="/classes/streams" style="background:#fff;color:#087A48;padding:.55rem 1rem;border:1px solid #087A48;border-radius:7px;text-decoration:none;font-weight:600;font-size:.875rem;">
            Manage Streams
        </a>
        <a href="/classes/create" style="background:#087A48;color:#fff;padding:.55rem 1.1rem;border-radius:7px;text-decoration:none;font-weight:600;font-size:.875rem;display:flex;align-items:center;gap:.4rem;">
            <svg style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Add Class
        </a>
    </div>
</div>

<div style="background:#fff;border-radius:8px;border:1px solid #d1e8dc;overflow:hidden;">
    <div class="classes-searchbar">
        <label for="class-live-search" class="classes-search-label">
            <span aria-hidden="true" style="color:#648071;font-size:1rem;">⌕</span>
            <input id="class-live-search" type="search" placeholder="Search class, subject, grade, stream, or teacher" autocomplete="off" style="width:100%;min-height:40px;padding:.55rem .7rem;border:1px solid #d5e1d9;border-radius:7px;font-size:.82rem;">
        </label>
        <span id="class-search-count" aria-live="polite" style="color:#718078;font-size:.75rem;"><?= count($classes) ?> classes</span>
    </div>
    <div class="classes-table-scroll">
    <table id="class-mobile-table" style="width:100%;border-collapse:collapse;min-width:700px;">
        <thead>
            <tr style="background:#f0faf5;border-bottom:2px solid #d1e8dc;">
                <th style="padding:.75rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#087A48;text-transform:uppercase;">Class Code</th>
                <th style="padding:.75rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#087A48;text-transform:uppercase;">Subject</th>
                <th style="padding:.75rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#087A48;text-transform:uppercase;">Grade / Stream</th>
                <th style="padding:.75rem 1rem;text-align:left;font-size:.75rem;font-weight:700;color:#087A48;text-transform:uppercase;">Teacher</th>
                <th style="padding:.75rem 1rem;text-align:center;font-size:.75rem;font-weight:700;color:#087A48;text-transform:uppercase;">Enrolled</th>
                <th style="padding:.75rem 1rem;text-align:center;font-size:.75rem;font-weight:700;color:#087A48;text-transform:uppercase;">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($classes)): ?>
            <tr class="class-empty-state"><td colspan="6" style="padding:3rem;text-align:center;color:#888;font-size:.9rem;">
                No classes found. <a href="/classes/create" style="color:#087A48;font-weight:600;">Create one →</a>
            </td></tr>
        <?php else: foreach ($classes as $c): ?>
            <tr class="class-search-row" style="border-bottom:1px solid #f0f0f0;" onmouseover="this.style.background='#f9fffe'" onmouseout="this.style.background=''">
                <td data-label="Class code" style="padding:.75rem 1rem;font-size:.85rem;font-weight:700;color:#087A48;"><?= htmlspecialchars($c['class_code'] ?? '—') ?></td>
                <td data-label="Subject" style="padding:.75rem 1rem;">
                    <div style="font-size:.875rem;font-weight:600;"><?= htmlspecialchars($c['subject_name']) ?></div>
                    <div style="font-size:.75rem;color:#888;"><?= htmlspecialchars($c['subject_code']) ?></div>
                </td>
                <td data-label="Grade / stream" style="padding:.75rem 1rem;font-size:.85rem;color:#444;"><?= htmlspecialchars($c['grade_name']) ?> &bull; <?= htmlspecialchars($c['stream_name']) ?></td>
                <td data-label="Teacher" style="padding:.75rem 1rem;font-size:.85rem;color:#444;"><?= htmlspecialchars($c['first_name'].' '.$c['last_name']) ?></td>
                <td data-label="Enrolled / capacity" style="padding:.75rem 1rem;text-align:center;font-size:.875rem;font-weight:600;"><?= (int)($c['enrollment_count'] ?? 0) ?> / <?= (int)($c['capacity'] ?? 50) ?></td>
                <td data-label="Actions" style="padding:.75rem 1rem;text-align:center;">
                    <a href="/classes/<?= $c['id'] ?>" style="color:#087A48;font-size:.8rem;font-weight:600;text-decoration:none;margin-right:.5rem;">View</a>
                    <a href="/classes/<?= $c['id'] ?>/enroll" style="color:#059669;font-size:.8rem;font-weight:600;text-decoration:none;margin-right:.5rem;">Enroll</a>
                    <a href="/classes/<?= $c['id'] ?>/edit" style="color:#6366f1;font-size:.8rem;font-weight:600;text-decoration:none;margin-right:.5rem;">Edit</a>
                    <form method="POST" action="/classes/<?= $c['id'] ?>/delete" style="display:inline;" onsubmit="return confirm('Delete this class?')">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                        <button type="submit" style="background:none;border:none;color:#dc2626;font-size:.8rem;font-weight:600;cursor:pointer;">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
    </div>
    <div id="class-no-search-results" hidden style="padding:1.5rem;text-align:center;color:#718078;font-size:.85rem;">No classes match your search.</div>
</div>

<script>
(() => {
    const search = document.getElementById('class-live-search');
    const rows = Array.from(document.querySelectorAll('.class-search-row'));
    const emptyState = document.querySelector('.class-empty-state');
    const noResults = document.getElementById('class-no-search-results');
    const count = document.getElementById('class-search-count');
    if (!search || !count) return;

    search.addEventListener('input', () => {
        const query = search.value.trim().toLocaleLowerCase();
        let visible = 0;
        rows.forEach((row) => {
            const matches = row.textContent.toLocaleLowerCase().includes(query);
            row.hidden = !matches;
            if (matches) visible++;
        });
        if (emptyState) emptyState.hidden = query !== '';
        noResults.hidden = query === '' || visible > 0;
        count.textContent = query === ''
            ? `${rows.length} classes`
            : `${visible} of ${rows.length} classes`;
    });
})();
</script>

</div></div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
