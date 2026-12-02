<?php
ob_start();require BASE_PATH.'/views/layout/sidebar.php';
$e=static fn(mixed $v):string=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$money=static fn(mixed $v):string=>'KES '.number_format((float)$v,2);
?>
<style>
.payslip-page{width:100%;max-width:1100px;margin:0 auto;color:#203b2e}.payslip-toolbar{display:flex;justify-content:space-between;gap:.6rem;flex-wrap:wrap;margin:0 0 1rem}.payslip-toolbar a,.payslip-toolbar button{display:inline-flex;align-items:center;padding:.55rem .8rem;border:1px solid #d7e5dc;border-radius:7px;background:#fff;color:#315340;text-decoration:none;font-weight:700;cursor:pointer}.payslip-toolbar button{background:#087a48;border-color:#087a48;color:#fff}.payslip{margin:0 0 1rem;padding:1.3rem;background:#fff;border:1px solid #dce8e0;border-radius:10px;break-after:page}.payslip:last-child{break-after:auto}.payslip h2{text-align:center;margin:.3rem 0 .2rem;color:#17382a;font-size:1.12rem}.payslip-subtitle{text-align:center;margin:0 0 1rem;color:#718078;font-size:.78rem}.payslip-meta{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.6rem;margin-bottom:1rem}.payslip-meta div{padding:.6rem;border:1px solid #e7eee9;border-radius:7px}.payslip-meta small{display:block;color:#718078;font-size:.63rem;text-transform:uppercase;font-weight:750}.payslip-meta strong{display:block;margin-top:.18rem;color:#294638;font-size:.82rem}.payslip-table{width:100%;border-collapse:collapse}.payslip-table th,.payslip-table td{padding:.65rem;border-bottom:1px solid #e7eee9;text-align:left;font-size:.82rem}.payslip-table th{background:#f3f8f5;color:#53665b}.payslip-table td:last-child,.payslip-table th:last-child{text-align:right}.payslip-net{margin-top:.8rem;padding:.85rem;background:#eaf6ee;border-radius:8px;display:flex;justify-content:space-between;align-items:center;font-weight:800;color:#17683d}.payslip-signatures{display:grid;grid-template-columns:1fr 1fr;gap:2rem;margin-top:2rem}.payslip-signatures div{padding-top:.45rem;border-top:1px solid #718078;text-align:center;color:#718078;font-size:.7rem}
@media print{.sidebar,.topnav,.payslip-toolbar{display:none!important}.page-wrap{margin:0!important;padding:0!important;width:100%!important}.payslip-page{max-width:none}.payslip{margin:0;padding:0;border:0;border-radius:0;break-after:page}.payslip:last-child{break-after:auto}.payslip-table tr{break-inside:avoid}@page{size:A4 portrait;margin:14mm}}
@media(max-width:650px){.page-wrap:has(.payslip-page) .page-content{padding:.75rem!important}.payslip{padding:.8rem}.payslip-meta{grid-template-columns:1fr}}
</style>
<div class="page-wrap"><div class="page-content" style="width:100%"><main class="payslip-page">
    <nav class="payslip-toolbar no-print"><a href="/hr/payroll?month=<?= urlencode($run['period_month']) ?>">Back to payroll</a><button type="button" onclick="window.print()">Print payslips</button></nav>
    <?php if(!$run['items']): ?><section class="payslip"><p>No payslip entries were found for this payroll run.</p></section><?php else: foreach($run['items'] as $item): ?>
    <article class="payslip">
        <?php require BASE_PATH.'/views/shared/print-letterhead.php'; ?>
        <h2>STAFF PAYSLIP</h2><p class="payslip-subtitle">Payroll period <?= $e(date('F Y',strtotime($run['period_month'].'-01'))) ?> · <?= $e($run['status']) ?></p>
        <div class="payslip-meta"><div><small>Staff member</small><strong><?= $e($item['staff_name_snapshot']) ?></strong></div><div><small>Position / role</small><strong><?= $e($item['role_snapshot']) ?></strong></div><div><small>Payroll reference</small><strong><?= $e($run['period_month']) ?> · #<?= (int)$run['id'] ?></strong></div><div><small>Effective salary date</small><strong><?= $e($item['effective_from']) ?></strong></div></div>
        <table class="payslip-table"><thead><tr><th>Earnings and deductions</th><th>Amount</th></tr></thead><tbody>
            <tr><td>Basic salary</td><td><?= $money($item['basic_salary']) ?></td></tr>
            <tr><td>Monthly allowances</td><td><?= $money($item['allowances']) ?></td></tr>
            <tr><th>Gross pay</th><th><?= $money($item['gross_pay']) ?></th></tr>
            <tr><td>Configured deductions</td><td>− <?= $money($item['deductions']) ?></td></tr>
        </tbody></table>
        <div class="payslip-net"><span>Net pay</span><span><?= $money($item['net_pay']) ?></span></div>
        <?php if(!empty($item['notes_snapshot'])): ?><p style="margin:.8rem 0 0;color:#718078;font-size:.72rem">Payroll note: <?= $e($item['notes_snapshot']) ?></p><?php endif; ?>
        <div class="payslip-signatures"><div>Employee acknowledgment</div><div>Authorized by</div></div>
    </article>
    <?php endforeach; endif; ?>
</main></div></div>
<?php $content=ob_get_clean();require BASE_PATH.'/views/layout/app.php'; ?>
