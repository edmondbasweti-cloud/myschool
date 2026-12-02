<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$renderAuditValue = static function (mixed $value) use ($escape): string {
    if ($value === null) {
        return '<span class="fin-data-empty">—</span>';
    }
    if (is_bool($value)) {
        return $value ? 'Yes' : 'No';
    }
    if (is_scalar($value)) {
        return $escape((string)$value);
    }

    $formatted = json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return '<pre class="fin-data-nested">' . $escape($formatted === false ? '' : $formatted) . '</pre>';
};
$renderAuditData = static function (mixed $value) use ($escape, $renderAuditValue): string {
    if ($value === null || $value === '') {
        return '<span class="fin-data-empty">—</span>';
    }

    $decoded = json_decode((string)$value);
    if (json_last_error() !== JSON_ERROR_NONE || !is_object($decoded)) {
        return '<div class="fin-data-raw">' . $escape($value) . '</div>';
    }
    if (get_object_vars($decoded) === []) {
        return '<span class="fin-data-empty">No details</span>';
    }

    $html = '<dl class="fin-data-list">';
    foreach ($decoded as $key => $item) {
        $label = ucwords(str_replace(['_', '-'], ' ', (string)$key));
        $html .= '<div class="fin-data-item"><dt>' . $escape($label) . '</dt><dd>' . $renderAuditValue($item) . '</dd></div>';
    }
    return $html . '</dl>';
};
$renderAuditSummary = static function (mixed $value) use ($escape): string {
    if ($value === null || $value === '') {
        return '<span class="fin-data-empty">—</span>';
    }

    $decoded = json_decode((string)$value);
    if (json_last_error() === JSON_ERROR_NONE && is_object($decoded)) {
        $fields = get_object_vars($decoded);
        if ($fields === []) {
            return '<span class="fin-data-empty">—</span>';
        }

        $parts = [];
        foreach (array_slice($fields, 0, 2, true) as $key => $item) {
            $label = ucwords(str_replace(['_', '-'], ' ', (string)$key));
            if ($item === null) {
                $display = '—';
            } elseif (is_bool($item)) {
                $display = $item ? 'Yes' : 'No';
            } elseif (is_scalar($item)) {
                $display = (string)$item;
            } else {
                $display = 'Details';
            }
            $parts[] = $label . ': ' . $display;
        }
        if (count($fields) > 2) {
            $parts[] = '+' . (count($fields) - 2) . ' more';
        }
        $summary = implode(' · ', $parts);
    } else {
        $summary = (string)$value;
    }

    return '<span class="fin-data-summary" title="' . $escape($summary) . '">' . $escape($summary) . '</span>';
};
?>
<style>
    .finance-audit-content{width:100%;padding:clamp(8px,1.25vw,18px)!important}
    .finance-page{--line:#e4ece7;width:100%;max-width:none;margin:0;color:#19392c}
    .finance-page *{box-sizing:border-box}
    .fin-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;margin-bottom:1rem;flex-wrap:wrap}
    .fin-head h1{font-size:1.5rem;margin:0;color:#17382a}
    .fin-head p{margin:.35rem 0 0;color:#718078;font-size:.84rem}
    .fin-nav{display:flex;gap:.45rem;flex-wrap:wrap}
    .fin-btn{display:inline-flex;align-items:center;justify-content:center;border:1px solid var(--line);border-radius:8px;padding:.52rem .75rem;background:#fff;color:#355448;text-decoration:none;font-size:.77rem;font-weight:700}
    .fin-card{width:100%;background:#fff;border:1px solid var(--line);border-radius:11px;overflow:hidden}
    .fin-card-head{display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;padding:.85rem 1rem;border-bottom:1px solid var(--line)}
    .fin-card-head h2{font-size:.94rem;margin:0}
    .fin-audit-search{width:min(100%,360px);min-height:40px;padding:.55rem .7rem;border:1px solid #dce6df;border-radius:7px;font:inherit;font-size:.82rem}
    .fin-audit-search:focus{outline:2px solid #087a4840;border-color:#087a48}
    .fin-audit-count{margin:0;color:#718078;font-size:.75rem}
    .fin-table-wrap{overflow:auto}
    .fin-table{width:100%;border-collapse:collapse;min-width:940px}
    .fin-table th{padding:.65rem .8rem;background:#f7faf8;text-align:left;font-size:.66rem;text-transform:uppercase;color:#6d7e74;white-space:nowrap}
    .fin-table td{padding:.7rem .8rem;border-top:1px solid #edf2ee;font-size:.77rem;vertical-align:top}
    .fin-data-list{display:grid;gap:.45rem;min-width:180px;margin:0}
    .fin-data-item{display:grid;grid-template-columns:minmax(90px,.8fr) minmax(100px,1.2fr);gap:.55rem;padding-bottom:.4rem;border-bottom:1px solid #edf2ee}
    .fin-data-item:last-child{padding-bottom:0;border-bottom:0}
    .fin-data-item dt{color:#718078;font-size:.67rem;font-weight:700}
    .fin-data-item dd{min-width:0;margin:0;color:#354b3f;font-size:.72rem;overflow-wrap:anywhere}
    .fin-data-raw{max-width:380px;white-space:pre-wrap;overflow-wrap:anywhere;color:#53645a;font-family:Consolas,monospace;font-size:.7rem}
    .fin-data-nested{margin:.25rem 0 0;white-space:pre-wrap;overflow-wrap:anywhere;color:#53645a;font-family:Consolas,monospace;font-size:.68rem}
    .fin-data-empty{color:#89958e;font-style:italic}
    .fin-data-summary{display:-webkit-box;max-width:260px;overflow:hidden;-webkit-box-orient:vertical;-webkit-line-clamp:2;overflow-wrap:anywhere;color:#53645a;font-size:.7rem;line-height:1.35}
    .fin-audit-view{border:1px solid #dce6df;border-radius:6px;padding:.35rem .5rem;background:#fff;color:#087a48;font:inherit;font-size:.68rem;font-weight:700;white-space:nowrap;cursor:pointer}
    .fin-audit-view:hover{background:#f1f8f3}
    .fin-audit-detail-cell{padding:.8rem!important;background:#f8fbf9}
    .fin-audit-detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem}
    .fin-audit-detail-grid h3{margin:0 0 .45rem;color:#355448;font-size:.72rem;text-transform:uppercase;letter-spacing:.03em}
    @media(max-width:600px){.fin-audit-detail-grid{grid-template-columns:1fr}}
    .fin-muted{color:#718078;font-size:.75rem}
    @media(max-width:600px){.fin-nav{width:100%}.fin-btn{flex:1}.fin-card-head{align-items:stretch}.fin-audit-search{width:100%}}
</style>
<div class="page-wrap"><div class="page-content finance-audit-content"><main class="finance-page">
    <header class="fin-head"><div><h1>Finance audit trail</h1><p>Append-only history for fee changes, billing, payments, approvals, adjustments, credits and reversals.</p></div><nav class="fin-nav"><a class="fin-btn" href="/finance">Overview</a><a class="fin-btn" href="/finance/approvals">Approvals</a><a class="fin-btn" href="/finance/notifications">Notifications</a></nav></header>
    <section class="fin-card">
        <div class="fin-card-head">
            <h2>Latest 300 finance events</h2>
            <label>
                <span class="fin-muted" style="display:block;margin-bottom:.3rem">Live search</span>
                <input class="fin-audit-search" id="finance-audit-search" type="search" placeholder="Search events, actors, actions..." autocomplete="off" aria-controls="finance-audit-table">
            </label>
            <p class="fin-audit-count" id="finance-audit-count" aria-live="polite"><?= count($logs) ?> events</p>
        </div>
        <div class="fin-table-wrap"><table class="fin-table" id="finance-audit-table"><thead><tr><th>Date</th><th>Actor</th><th>Entity</th><th>Record</th><th>Action</th><th>Before</th><th>After</th><th>Actions</th></tr></thead><tbody>
    <?php if ($logs): foreach ($logs as $log): ?>
        <?php $detailId = 'finance-audit-details-' . (int)$log['id']; ?>
        <tr class="finance-audit-row"><td><?= $escape($log['created_at']) ?></td><td><?= $escape($log['actor_name'] ?: $log['actor_email'] ?: 'System') ?></td><td><?= $escape($log['entity_type']) ?></td><td><?= (int)$log['entity_id'] ?></td><td><?= $escape($log['action']) ?></td><td><?= $renderAuditSummary($log['before_data'] ?? null) ?></td><td><?= $renderAuditSummary($log['after_data'] ?? null) ?></td><td><button class="fin-audit-view" type="button" aria-expanded="false" aria-controls="<?= $escape($detailId) ?>" data-detail-id="<?= $escape($detailId) ?>">View actions</button></td></tr>
        <tr class="finance-audit-detail-row" id="<?= $escape($detailId) ?>" hidden><td class="fin-audit-detail-cell" colspan="8"><div class="fin-audit-detail-grid"><section><h3>Before</h3><?= $renderAuditData($log['before_data'] ?? null) ?></section><section><h3>After</h3><?= $renderAuditData($log['after_data'] ?? null) ?></section></div></td></tr>
    <?php endforeach; endif; ?>
    <?php if (!$logs): ?><tr><td class="fin-muted" colspan="8" style="padding:1.5rem;text-align:center">No finance events have been recorded.</td></tr><?php endif; ?>
    <?php if ($logs): ?><tr id="finance-audit-no-results" hidden><td class="fin-muted" colspan="8" style="padding:1.5rem;text-align:center">No finance events match your search.</td></tr><?php endif; ?>
    </tbody></table></div></section>
</main></div></div>
<script>
(() => {
    const search = document.getElementById('finance-audit-search');
    const rows = Array.from(document.querySelectorAll('.finance-audit-row'));
    const count = document.getElementById('finance-audit-count');
    const noResults = document.getElementById('finance-audit-no-results');
    if (!search || !count || !rows.length) return;

    document.querySelectorAll('.fin-audit-view').forEach((button) => {
        button.addEventListener('click', () => {
            const detail = document.getElementById(button.dataset.detailId);
            if (!detail) return;
            const expanded = button.getAttribute('aria-expanded') === 'true';
            button.setAttribute('aria-expanded', String(!expanded));
            button.textContent = expanded ? 'View actions' : 'Hide actions';
            detail.hidden = expanded;
        });
    });

    function filterRows() {
        const query = search.value.trim().toLocaleLowerCase();
        let visible = 0;
        rows.forEach((row) => {
            const matches = row.textContent.toLocaleLowerCase().includes(query);
            row.hidden = !matches;
            const detail = row.nextElementSibling;
            if (detail && detail.classList.contains('finance-audit-detail-row') && !matches) {
                detail.hidden = true;
                const button = row.querySelector('.fin-audit-view');
                button.setAttribute('aria-expanded', 'false');
                button.textContent = 'View actions';
            }
            if (matches) visible++;
        });
        count.textContent = `${visible} of ${rows.length} events`;
        noResults.hidden = visible > 0;
    }

    search.addEventListener('input', filterRows);
})();
</script>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
