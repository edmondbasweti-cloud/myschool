<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>
<style>
.fee-workspace{--fee-ink:#183629;--fee-muted:#75837a;--fee-line:#e3ebe5;--fee-green:#087a48;width:100%;max-width:none;margin:0;color:var(--fee-ink)}
.fee-workspace *{box-sizing:border-box}.fee-workspace .fee-head{display:flex;justify-content:space-between;align-items:flex-end;gap:1rem;flex-wrap:wrap;margin:0 0 1.25rem}
.fee-workspace h1{font-size:clamp(1.45rem,2vw,1.9rem);letter-spacing:-.035em;margin:0}.fee-workspace .fee-head p{font-size:.86rem;color:var(--fee-muted);margin:.35rem 0 0}
.fee-actions{display:flex;gap:.5rem;flex-wrap:wrap}.fee-link,.fee-submit{display:inline-flex;align-items:center;justify-content:center;min-height:40px;padding:.6rem .85rem;border:1px solid var(--fee-line);border-radius:8px;background:#fff;color:#315444;text-decoration:none;font-size:.78rem;font-weight:750;cursor:pointer}
.fee-submit{background:var(--fee-green);border-color:var(--fee-green);color:#fff}.fee-link:hover{background:#f7faf8}.fee-submit:hover{background:#06643b}
.fee-alert{padding:.8rem 1rem;border-radius:9px;margin-bottom:1rem;font-size:.84rem}.fee-alert.success{background:#e8f6ec;color:#17633b}.fee-alert.error{background:#fff1eb;color:#9a3e18}
.fee-panel{background:#fff;border:1px solid var(--fee-line);border-radius:12px;overflow:hidden;margin-bottom:1rem}.fee-panel-head{padding:1rem 1.2rem;border-bottom:1px solid var(--fee-line);display:flex;justify-content:space-between;align-items:center;gap:1rem}.fee-panel-head h2{font-size:1rem;margin:0}.fee-panel-head p{font-size:.76rem;color:var(--fee-muted);margin:.3rem 0 0}.fee-panel-body{padding:clamp(14px,2vw,24px)}
.fee-form{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:1rem;align-items:end}.fee-label{display:block;color:#52655a;font-size:.73rem;font-weight:750;min-width:0}.fee-input,.fee-select{display:block;width:100%;height:43px;margin-top:.38rem;padding:.62rem .72rem;border:1px solid #d8e3dc;border-radius:8px;background:#fff;color:#26392e;font:inherit;font-size:.83rem;min-width:0}.fee-input:focus,.fee-select:focus{outline:3px solid #d9f0e2;border-color:#55a879}.fee-form-note{grid-column:1/-1;margin:0;color:var(--fee-muted);font-size:.75rem;line-height:1.5}.fee-submit-cell{display:flex;align-items:end}
.fee-table-wrap{width:100%;overflow:auto}.fee-table{width:100%;border-collapse:collapse;min-width:850px}.fee-table th{padding:.78rem .9rem;background:#f6f9f7;text-align:left;font-size:.66rem;letter-spacing:.055em;text-transform:uppercase;color:#68786e;white-space:nowrap}.fee-table td{padding:.8rem .9rem;border-top:1px solid #edf1ee;font-size:.79rem;color:#43554a;white-space:nowrap}.fee-table tbody tr:hover{background:#fbfdfb}.fee-name{font-weight:750;color:#203d30!important}.fee-amount{font-weight:750;color:var(--fee-green)!important}.fee-status{display:inline-flex;border-radius:99px;padding:.25rem .55rem;background:#e9f6ed;color:#187545;font-size:.68rem;font-weight:750}.fee-empty{text-align:center!important;color:#829087!important;padding:2.5rem!important}
@media(max-width:1180px){.fee-form{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:720px){.fee-workspace .fee-head{align-items:flex-start}.fee-form{grid-template-columns:repeat(2,minmax(0,1fr));gap:.8rem}.fee-panel-head{align-items:flex-start;flex-direction:column}}
@media(max-width:440px){.fee-form{grid-template-columns:1fr}.fee-form-note{grid-column:auto}.fee-actions{width:100%}.fee-link{flex:1}.fee-panel-body{padding:14px}}
</style>
<div class="page-wrap"><div class="page-content" style="width:100%;padding:clamp(12px,2vw,28px)">
<main class="fee-workspace">
    <header class="fee-head">
        <div><h1>Fee structure setup</h1><p>Create and review school fee schedules by class, stream, category, academic year, and term.</p></div>
        <nav class="fee-actions" aria-label="Page navigation"><?php if (!empty($canViewFinance)): ?><a class="fee-link" href="/finance">Finance overview</a><a class="fee-link" href="/finance/invoices">Invoices</a><?php else: ?><a class="fee-link" href="/dashboard">Dashboard</a><?php endif; ?></nav>
    </header>
    <?php if ($flash): ?><div class="fee-alert <?= $escape($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= $escape($flash['message']) ?></div><?php endif; ?>

    <section class="fee-panel" id="add-fee-structure">
        <header class="fee-panel-head"><div><h2>Create a fee structure</h2><p>Matching active students are billed when you save. New students receive the current term's active fees.</p></div></header>
        <div class="fee-panel-body">
            <form method="POST" action="/finance/fees" class="fee-form">
                <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>">
                <label class="fee-label">Fee name<input class="fee-input" name="name" required maxlength="100" placeholder="Tuition fee"></label>
                <label class="fee-label">Class / grade<select class="fee-select" name="grade_id"><option value="">All grades</option><?php foreach ($grades as $grade): ?><option value="<?= (int)$grade['id'] ?>" <?= (int)$selectedGradeId === (int)$grade['id'] ? 'selected' : '' ?>><?= $escape($grade['name']) ?></option><?php endforeach; ?></select></label>
                <label class="fee-label">Stream<select class="fee-select" name="stream_id"><option value="">All streams</option><?php foreach ($streams as $stream): ?><option value="<?= (int)$stream['id'] ?>" <?= (int)$selectedStreamId === (int)$stream['id'] ? 'selected' : '' ?>><?= $escape($stream['grade_name'] . ' · ' . $stream['name']) ?></option><?php endforeach; ?></select></label>
                <label class="fee-label">Student category<select class="fee-select" name="category_id"><option value="">All categories</option><?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>"><?= $escape($category['name']) ?></option><?php endforeach; ?></select></label>
                <label class="fee-label">Amount (KES)<input class="fee-input" type="number" name="amount" required min="0.01" step="0.01" placeholder="0.00"></label>
                <label class="fee-label">Fee type<select class="fee-select" name="fee_type" required><?php foreach (['Tuition','Boarding','Lunch','Transport','Activity','Exam','Other'] as $type): ?><option value="<?= $escape($type) ?>"><?= $escape($type) ?></option><?php endforeach; ?></select></label>
                <label class="fee-label">Academic year<input class="fee-input" name="academic_year" required pattern="[0-9]{4}/[0-9]{4}" value="<?= date('Y') ?>/<?= date('Y') + 1 ?>"></label>
                <label class="fee-label">Term<select class="fee-select" name="term" required><?php for ($term = 1; $term <= 3; $term++): ?><option value="<?= $term ?>">Term <?= $term ?></option><?php endfor; ?></select></label>
                <label class="fee-label">Due date<input class="fee-input" type="date" name="due_date"></label>
                <div class="fee-submit-cell"><button class="fee-submit" type="submit">Save structure &amp; bill students</button></div>
                <p class="fee-form-note">Saving applies this schedule to matching students now. Existing billing is protected against duplicate charges.</p>
            </form>
        </div>
    </section>

    <section class="fee-panel" id="fee-structures">
        <header class="fee-panel-head"><div><h2>Configured fee structures</h2><p><?= number_format((int)($totals['cnt'] ?? 0)) ?> fee schedules configured</p></div></header>
        <div class="fee-table-wrap"><table class="fee-table"><thead><tr><th>Fee</th><th>Class / grade</th><th>Stream</th><th>Student category</th><th>Academic year</th><th>Term</th><th>Amount</th><th>Due date</th><th>Status</th></tr></thead><tbody>
        <?php if (!$structures): ?><tr><td class="fee-empty" colspan="9">No fee structures configured. Use the form above to create the first schedule.</td></tr><?php else: foreach ($structures as $fee): ?>
            <tr><td class="fee-name"><?= $escape($fee['name']) ?></td><td><?= $escape($fee['grade_name'] ?? 'All grades') ?></td><td><?= $escape($fee['stream_name'] ?? 'All streams') ?></td><td><?= $escape($fee['category_name'] ?? 'All categories') ?></td><td><?= $escape($fee['academic_year']) ?></td><td>Term <?= (int)$fee['term'] ?></td><td class="fee-amount">KES <?= number_format((float)$fee['amount'], 2) ?></td><td><?= $escape($fee['due_date'] ?? '—') ?></td><td><span class="fee-status"><?= (int)$fee['is_active'] === 1 ? 'Active' : 'Inactive' ?></span></td></tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>
</main></div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
