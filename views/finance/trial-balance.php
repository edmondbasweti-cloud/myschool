<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$difference = $debits - $credits;
$schoolDetails = (new \E2060\Services\SchoolInformationService())->get();
$schoolDetails += ['name' => $_ENV['SCHOOL_NAME'] ?? $_ENV['APP_NAME'] ?? 'School', 'code' => '', 'motto' => '', 'principal' => '', 'email' => '', 'phone' => '', 'address' => ''];
$schoolLogoPath = str_replace('\\', '/', trim((string)($_ENV['SCHOOL_LOGO_PATH'] ?? '')));
$schoolLogoUrl = str_starts_with($schoolLogoPath, 'public/') ? '/' . substr($schoolLogoPath, 7) : '';
?>
<style>
    .finance-page{--green:#087a48;--ink:#19392c;--muted:#718078;--line:#e4ece7;max-width:1320px;margin:auto;color:var(--ink)}
    .finance-page *{box-sizing:border-box}
    .fin-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;margin-bottom:1rem;flex-wrap:wrap}
    .fin-head h1{font-size:1.55rem;margin:0;color:#17382a}
    .fin-head p{margin:.35rem 0 0;color:var(--muted);font-size:.84rem}
    .fin-nav{display:flex;gap:.45rem;flex-wrap:wrap}
    .fin-btn{display:inline-flex;align-items:center;justify-content:center;min-height:38px;border:1px solid var(--line);border-radius:8px;padding:.54rem .76rem;background:#fff;color:#355448;text-decoration:none;font-size:.78rem;font-weight:700;cursor:pointer}
    .fin-btn:hover{background:#f4f8f5}
    .fin-btn.primary{background:var(--green);border-color:var(--green);color:#fff}
    .fin-card,.fin-summary-card{background:#fff;border:1px solid var(--line);border-radius:11px;overflow:hidden}
    .fin-filter-card{padding:1rem;margin-bottom:1rem}
    .fin-filter{display:flex;align-items:flex-end;gap:.7rem;flex-wrap:wrap}
    .fin-filter label{display:grid;gap:.35rem;color:#52675b;font-size:.76rem;font-weight:700}
    .fin-filter input{min-height:40px;padding:.48rem .65rem;border:1px solid #dce6df;border-radius:7px;background:#fff;color:var(--ink);font:inherit}
    .fin-summary{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.75rem;margin-bottom:1rem}
    .fin-summary-card{padding:.9rem 1rem}
    .fin-summary-card span{display:block;color:var(--muted);font-size:.74rem;margin-bottom:.35rem}
    .fin-summary-card strong{font-size:1.12rem;font-variant-numeric:tabular-nums;color:#193b2c}
    .fin-summary-card.difference.is-balanced strong{color:#17633b}
    .fin-summary-card.difference.is-unbalanced strong{color:#a33d2c}
    .fin-card-head{padding:.85rem 1rem;border-bottom:1px solid var(--line)}
    .fin-card-head h2{font-size:.94rem;margin:0;color:#1e3b2e}
    .fin-card-head p{font-size:.76rem;color:var(--muted);margin:.25rem 0 0}
    .fin-table-wrap{overflow:auto}
    .fin-table{width:100%;border-collapse:collapse;min-width:680px}
    .fin-table th{padding:.7rem .85rem;background:#f7faf8;text-align:left;font-size:.68rem;text-transform:uppercase;letter-spacing:.04em;color:#6d7e74;white-space:nowrap}
    .fin-table td{padding:.72rem .85rem;border-top:1px solid #edf2ee;font-size:.8rem;color:#43544a}
    .fin-table tbody tr:hover{background:#fbfdfb}
    .fin-table tfoot th{padding:.8rem .85rem;background:#f7faf8;border-top:2px solid #dce8df;font-size:.78rem}
    .text-end{text-align:right;font-variant-numeric:tabular-nums}
    .fin-status{margin:0;padding:.75rem 1rem;font-size:.8rem;font-weight:650}
    .fin-status.success{background:#e8f6ec;color:#17633b}
    .fin-status.error{background:#fff1eb;color:#9a3e18}
    .fin-empty{text-align:center;padding:2rem 1rem;color:var(--muted);font-size:.84rem}
    .print-letterhead{display:none}
    @media(max-width:700px){.fin-summary{grid-template-columns:1fr 1fr}.fin-summary-card:last-child{grid-column:1/-1}}
    @media(max-width:600px){.fin-head h1{font-size:1.3rem}.fin-nav{width:100%}.fin-btn{flex:1}.fin-filter{align-items:stretch}.fin-filter label,.fin-filter input,.fin-filter button{width:100%}.fin-card-head{padding:.75rem}}
    @media print{
        @page{size:landscape;margin:18mm}
        body{background:#fff!important}
        .topnav,.sidebar,.sidebar-overlay,.no-print{display:none!important}
        .page-wrap,.page-content{width:100%!important;max-width:none!important;min-height:0!important;margin:0!important;padding:0!important}
        .page-wrap .page-content{padding:10mm!important}
        .finance-page{max-width:none!important;margin:0!important;color:#111!important}
        .fin-head{margin-bottom:8mm}
        .fin-head h1,.fin-head p,.fin-card-head h2,.fin-card-head p{color:#111!important}
        .print-letterhead{display:flex!important;align-items:center;justify-content:center;gap:10px;padding:0 0 12px;margin:0 0 14px;border-bottom:3px double #087a48;color:#19392c}
        .print-letterhead-logo{width:74px;height:74px;object-fit:contain;flex:0 0 74px}
        .print-letterhead-details{flex:0 1 auto;text-align:left}
        .print-letterhead-details h1{font-size:19pt;line-height:1.15;letter-spacing:.04em;text-transform:uppercase;margin:0;color:#087a48!important}
        .print-letterhead-details p{font-size:8.5pt;line-height:1.35;margin:3px 0 0;color:#34483c!important}
        .print-letterhead-details .school-motto{font-style:italic}
        .fin-summary{display:flex;justify-content:space-between;gap:8mm;margin-bottom:6mm;padding:4mm 0;border-top:1px solid #888;border-bottom:1px solid #888}
        .fin-summary-card,.fin-card{border:0!important;border-radius:0!important;background:transparent!important;box-shadow:none!important;overflow:visible!important}
        .fin-summary-card{flex:1;padding:0;break-inside:avoid}
        .fin-card{break-inside:auto}
        .fin-summary-card span{color:#111!important;font-size:8pt;text-transform:uppercase;letter-spacing:.04em}
        .fin-summary-card strong{font-size:11pt}
        .fin-summary-card strong,.fin-summary-card.difference.is-balanced strong,.fin-summary-card.difference.is-unbalanced strong{color:#111!important}
        .fin-card-head{padding:0 0 3mm;border-bottom:1px solid #888;background:transparent!important}
        .fin-table-wrap{overflow:visible}
        .fin-table{width:100%;min-width:0}
        .fin-table thead{display:table-header-group}
        .fin-table th,.fin-table td{padding:2.5mm;border:1px solid #888;color:#111!important;font-size:9pt;white-space:normal}
        .fin-table th,.fin-table tfoot th{background:#eee!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}
        .fin-table tr{break-inside:avoid}
        .fin-status{margin-top:3mm;padding:2mm 0;border-top:1px solid #888;color:#111!important;background:transparent!important}
    }
</style>
<div class="page-wrap"><div class="page-content">
<main class="finance-page">
    <header class="print-letterhead">
        <?php if ($schoolLogoUrl !== ''): ?><img class="print-letterhead-logo" src="<?= $escape($schoolLogoUrl) ?>" alt="School logo"><?php endif; ?>
        <div class="print-letterhead-details">
            <h1><?= $escape($schoolDetails['name']) ?></h1>
            <?php if ($schoolDetails['motto'] !== ''): ?><p class="school-motto"><?= $escape($schoolDetails['motto']) ?></p><?php endif; ?>
            <?php $identityDetails = array_filter([($schoolDetails['code'] !== '' ? 'School Code: ' . $schoolDetails['code'] : ''), ($schoolDetails['principal'] !== '' ? 'Principal: ' . $schoolDetails['principal'] : '')]); if ($identityDetails): ?><p><?= $escape(implode('  |  ', $identityDetails)) ?></p><?php endif; ?>
            <?php if ($schoolDetails['address'] !== ''): ?><p><?= nl2br($escape($schoolDetails['address'])) ?></p><?php endif; ?>
            <?php $contactDetails = array_filter([($schoolDetails['phone'] !== '' ? 'Phone: ' . $schoolDetails['phone'] : ''), ($schoolDetails['email'] !== '' ? 'Email: ' . $schoolDetails['email'] : '')]); if ($contactDetails): ?><p><?= $escape(implode('  |  ', $contactDetails)) ?></p><?php endif; ?>
        </div>
    </header>
    <header class="fin-head">
        <div><h1>Trial balance</h1><p>General ledger balances through <?= $escape($throughDate) ?></p></div>
        <nav class="fin-nav no-print" aria-label="Finance navigation">
            <a class="fin-btn" href="/finance">Overview</a>
            <a class="fin-btn" href="/finance/accounts">Accounts</a>
            <a class="fin-btn" href="/finance/reports">Reports</a>
            <button class="fin-btn primary no-print" type="button" onclick="window.print()">Print report</button>
        </nav>
    </header>

    <form method="get" action="/finance/trial-balance" class="fin-card fin-filter-card no-print">
        <div class="fin-filter">
            <label for="through">Balances through
                <input id="through" name="through" type="date" value="<?= $escape($throughDate) ?>" required>
            </label>
            <button type="submit" class="fin-btn primary">View report</button>
        </div>
    </form>

    <section class="fin-summary" aria-label="Trial balance totals">
        <article class="fin-summary-card"><span>Total debits</span><strong>KES <?= number_format($debits, 2) ?></strong></article>
        <article class="fin-summary-card"><span>Total credits</span><strong>KES <?= number_format($credits, 2) ?></strong></article>
        <article class="fin-summary-card difference <?= $balanced ? 'is-balanced' : 'is-unbalanced' ?>"><span>Difference</span><strong>KES <?= number_format(abs($difference), 2) ?></strong></article>
    </section>

    <section class="fin-card" aria-labelledby="trial-balance-accounts">
        <header class="fin-card-head">
            <h2 id="trial-balance-accounts">Account balances</h2>
            <p>Active general ledger accounts, including balances from journal entries dated on or before <?= $escape($throughDate) ?>.</p>
        </header>
        <div class="fin-table-wrap">
            <table class="fin-table">
                <thead><tr><th>Code</th><th>Account</th><th>Type</th><th class="text-end">Debits (KES)</th><th class="text-end">Credits (KES)</th></tr></thead>
                <tbody>
                <?php if (!$rows): ?>
                    <tr><td class="fin-empty" colspan="5">No active general ledger accounts found.</td></tr>
                <?php else: foreach ($rows as $row): ?>
                    <tr>
                        <td><?= $escape($row['account_code']) ?></td>
                        <td><?= $escape($row['account_name']) ?></td>
                        <td><?= $escape($row['account_type']) ?></td>
                        <td class="text-end"><?= number_format((float)$row['debit_total'], 2) ?></td>
                        <td class="text-end"><?= number_format((float)$row['credit_total'], 2) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
                <tfoot><tr><th colspan="3">Totals</th><th class="text-end"><?= number_format($debits, 2) ?></th><th class="text-end"><?= number_format($credits, 2) ?></th></tr></tfoot>
            </table>
        </div>
        <?php if ($rows): ?>
            <p class="fin-status <?= $balanced ? 'success' : 'error' ?>" role="status">
                <?= $balanced ? 'Debits and credits balance.' : 'Debits and credits do not balance. Review the journal entries.' ?>
            </p>
        <?php endif; ?>
    </section>
</main>
</div></div>
