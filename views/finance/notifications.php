<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$statusColors = ['Sent' => ['#e5f6ec','#167445'], 'Failed' => ['#fee9e7','#9c3025'], 'Not Configured' => ['#fff6df','#8a5b08']];
?>
<style>
    .finance-page{--green:#087a48;--line:#e4ece7;width:100%;max-width:none;margin:0;color:#19392c}.finance-page *{box-sizing:border-box}.fin-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;margin-bottom:1rem;flex-wrap:wrap}.fin-head h1{font-size:1.5rem;margin:0;color:#17382a}.fin-head p{margin:.35rem 0 0;color:#718078;font-size:.84rem}.fin-nav{display:flex;gap:.45rem;flex-wrap:wrap}.fin-btn{display:inline-flex;align-items:center;justify-content:center;border:1px solid var(--line);border-radius:8px;padding:.52rem .75rem;background:#fff;color:#355448;text-decoration:none;font-size:.77rem;font-weight:700}.fin-card{background:#fff;border:1px solid var(--line);border-radius:11px;overflow:hidden}.fin-card-head{padding:.85rem 1rem;border-bottom:1px solid var(--line)}.fin-card-head h2{font-size:.94rem;margin:0}.fin-table-wrap{overflow:auto}.fin-table{width:100%;border-collapse:collapse;min-width:800px}.fin-table th{padding:.65rem .8rem;background:#f7faf8;text-align:left;font-size:.66rem;text-transform:uppercase;color:#6d7e74;white-space:nowrap}.fin-table td{padding:.7rem .8rem;border-top:1px solid #edf2ee;font-size:.78rem;vertical-align:top}.fin-pill{display:inline-block;border-radius:99px;padding:.23rem .52rem;font-size:.68rem;font-weight:700}.fin-muted{color:#718078;font-size:.75rem}.fin-alert{padding:.72rem .9rem;border-radius:8px;margin:.7rem 0 1rem;font-size:.83rem}.fin-alert.success{background:#e8f6ec;color:#17633b}.fin-alert.error{background:#fff1eb;color:#9a3e18}@media(max-width:600px){.fin-nav{width:100%}.fin-btn{flex:1}}
</style>
<style>
    .notification-search{display:flex;align-items:flex-end;gap:.6rem;flex-wrap:wrap;margin:0 0 .45rem}
    .notification-search label{display:grid;gap:.35rem;color:#52675b;font-size:.75rem;font-weight:700}
    .notification-search input{min-width:min(360px,75vw);min-height:38px;padding:.5rem .65rem;border:1px solid #dce6df;border-radius:8px;background:#fff;color:#19392c;font:inherit}
    .notification-search [hidden]{display:none}
    .notification-search .fin-btn.primary{background:#087a48;border-color:#087a48;color:#fff;cursor:pointer}
    .notification-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.75rem;margin:0 0 .75rem}
    .notification-stat{padding:.85rem 1rem;background:#fff;border:1px solid var(--line);border-left:4px solid #718078;border-radius:10px}
    .notification-stat.sent{border-left-color:#168454}.notification-stat.failed{border-left-color:#c44738}.notification-stat.unconfigured{border-left-color:#bd861d}
    .notification-stat span{display:block;color:#718078;font-size:.72rem;margin-bottom:.3rem}
    .notification-stat strong{font-size:1.15rem;color:#19392c;font-variant-numeric:tabular-nums}
    .notification-search-status{min-height:1.1rem;margin:0 0 .65rem;color:#718078;font-size:.74rem}
    @media(max-width:600px){.notification-search label,.notification-search input{width:100%;min-width:0}.notification-search .fin-btn{flex:1}}
    @media(max-width:800px){.notification-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
<div class="page-wrap"><div class="page-content" style="width:100%;"><main class="finance-page">
    <header class="fin-head"><div><h1>Parent notification log</h1><p>Delivery attempts for invoice and payment messages. Missing configuration and failed deliveries are recorded explicitly.</p></div><nav class="fin-nav"><a class="fin-btn" href="/finance">Overview</a><a class="fin-btn" href="/finance/audit">Audit trail</a></nav></header>
    <?php if ($flash): ?><div class="fin-alert <?= $escape($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= $escape($flash['message']) ?></div><?php endif; ?>
    <form class="notification-search" id="notification-search-form" method="get" action="/finance/notifications">
        <label for="notification-search">Search parent or student
            <input id="notification-search" type="search" name="search" value="<?= $escape($search) ?>" placeholder="Enter a parent or student name" autocomplete="off" aria-controls="notification-rows" aria-describedby="notification-search-status">
        </label>
        <button class="fin-btn primary" type="submit">Search</button>
        <button class="fin-btn" id="notification-search-clear" type="button" <?= $search === '' ? 'hidden' : '' ?>>Clear</button>
    </form>
    <p class="notification-search-status" id="notification-search-status" role="status" aria-live="polite"></p>
    <section class="notification-stats" aria-label="Notification delivery summary">
        <article class="notification-stat"><span>Attempts shown</span><strong id="notification-count-total"><?= number_format($summary['total']) ?></strong></article>
        <article class="notification-stat sent"><span>Sent successfully</span><strong id="notification-count-sent"><?= number_format($summary['sent']) ?></strong></article>
        <article class="notification-stat failed"><span>Failed</span><strong id="notification-count-failed"><?= number_format($summary['failed']) ?></strong></article>
        <article class="notification-stat unconfigured"><span>Not configured</span><strong id="notification-count-unconfigured"><?= number_format($summary['not_configured']) ?></strong></article>
    </section>
    <section class="fin-card" id="notification-results">
        <div class="fin-card-head"><h2 id="notification-results-heading"><?= $search !== '' ? 'Search results — latest 200 matches' : 'Latest 200 delivery attempts' ?></h2></div>
        <div class="fin-table-wrap"><table class="fin-table"><thead><tr><th>Date</th><th>Student</th><th>Parent / guardian</th><th>Channel</th><th>Recipient</th><th>Status</th><th>Invoice / receipt</th><th>Result</th><th>Sent by</th></tr></thead><tbody id="notification-rows">
    <?php if (!$logs): ?><tr><td class="fin-muted" colspan="9" style="padding:1.5rem;text-align:center"><?= $search !== '' ? 'No notification attempts match that parent or student name.' : 'No notifications have been attempted.' ?></td></tr><?php else: foreach ($logs as $log): [$bg,$fg]=$statusColors[$log['status']]??['#edf0ee','#5a6c61']; ?>
        <tr><td><?= $escape($log['created_at']) ?></td><td><?= $escape(trim(($log['first_name']??'').' '.($log['middle_name']??'').' '.($log['last_name']??'')) ?: '—') ?></td><td><?= $escape($log['parent_names'] ?: '—') ?></td><td><?= $escape($log['channel']) ?></td><td><?= $escape($log['recipient']) ?></td><td><span class="fin-pill" style="background:<?= $bg ?>;color:<?= $fg ?>"><?= $escape($log['status']) ?></span></td><td><?= $escape($log['invoice_number'] ?? $log['receipt_number'] ?? '—') ?></td><td><?= $escape($log['response'] ?? '—') ?></td><td><?= $escape($log['sent_by_name'] ?? '—') ?></td></tr>
    <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>
</main></div></div>
<script>
(() => {
    const form = document.getElementById('notification-search-form');
    const input = document.getElementById('notification-search');
    const clearButton = document.getElementById('notification-search-clear');
    const rows = document.getElementById('notification-rows');
    const results = document.getElementById('notification-results');
    const heading = document.getElementById('notification-results-heading');
    const status = document.getElementById('notification-search-status');
    const counters = {
        total: document.getElementById('notification-count-total'),
        sent: document.getElementById('notification-count-sent'),
        failed: document.getElementById('notification-count-failed'),
        not_configured: document.getElementById('notification-count-unconfigured')
    };
    if (!form || !input || !clearButton || !rows || !results || !heading || !status) return;

    const statusColors = {
        'Sent': ['#e5f6ec', '#167445'],
        'Failed': ['#fee9e7', '#9c3025'],
        'Not Configured': ['#fff6df', '#8a5b08']
    };
    let timer = 0;
    let requestController = null;

    const addCell = (row, value) => {
        const cell = document.createElement('td');
        cell.textContent = value === null || value === undefined || value === '' ? '—' : String(value);
        row.appendChild(cell);
        return cell;
    };

    const renderRows = (logs, query) => {
        rows.replaceChildren();
        if (!logs.length) {
            const row = document.createElement('tr');
            const cell = addCell(row, query ? 'No notification attempts match that parent or student name.' : 'No notifications have been attempted.');
            cell.colSpan = 9;
            cell.className = 'fin-muted';
            cell.style.textAlign = 'center';
            rows.appendChild(row);
            return;
        }

        logs.forEach((log) => {
            const row = document.createElement('tr');
            addCell(row, log.created_at);
            addCell(row, [log.first_name, log.middle_name, log.last_name].filter(Boolean).join(' '));
            addCell(row, log.parent_names);
            addCell(row, log.channel);
            addCell(row, log.recipient);
            const statusCell = document.createElement('td');
            const badge = document.createElement('span');
            badge.className = 'fin-pill';
            badge.textContent = log.status || 'Unknown';
            const colors = statusColors[log.status] || ['#edf0ee', '#5a6c61'];
            badge.style.backgroundColor = colors[0];
            badge.style.color = colors[1];
            statusCell.appendChild(badge);
            row.appendChild(statusCell);
            addCell(row, log.invoice_number || log.receipt_number);
            addCell(row, log.response);
            addCell(row, log.sent_by_name);
            rows.appendChild(row);
        });
    };

    const updateCounts = (summary) => {
        Object.keys(counters).forEach((key) => {
            counters[key].textContent = Number(summary[key] || 0).toLocaleString();
        });
    };

    const search = async () => {
        if (requestController) requestController.abort();
        requestController = new AbortController();
        const controller = requestController;
        const query = input.value.trim();
        status.textContent = 'Searching notifications…';
        results.setAttribute('aria-busy', 'true');

        const url = new URL('/finance/notifications/search', window.location.origin);
        url.searchParams.set('search', query);
        try {
            const response = await fetch(url, {
                headers: {'Accept': 'application/json'},
                signal: controller.signal
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.error || 'Unable to search notifications.');
            if (requestController !== controller) return;

            renderRows(data.logs || [], query);
            updateCounts(data.summary || {});
            heading.textContent = query ? 'Search results — latest 200 matches' : 'Latest 200 delivery attempts';
            status.textContent = `Showing ${(data.logs || []).length.toLocaleString()} matching attempts (maximum 200).`;

            const pageUrl = new URL(window.location.href);
            if (query) pageUrl.searchParams.set('search', query);
            else pageUrl.searchParams.delete('search');
            window.history.replaceState({}, '', pageUrl);
        } catch (error) {
            if (!error || error.name !== 'AbortError') {
                status.textContent = error instanceof Error ? error.message : 'Unable to search notifications.';
            }
        } finally {
            if (requestController === controller) {
                results.removeAttribute('aria-busy');
                requestController = null;
            }
        }
    };

    input.addEventListener('input', () => {
        clearButton.hidden = input.value.trim() === '';
        window.clearTimeout(timer);
        timer = window.setTimeout(search, 250);
    });
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        window.clearTimeout(timer);
        search();
    });
    clearButton.addEventListener('click', () => {
        input.value = '';
        clearButton.hidden = true;
        input.focus();
        search();
    });
})();
</script>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
