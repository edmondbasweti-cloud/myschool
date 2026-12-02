<?php
$e = static fn(mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$cd = $companyDetails ?? [];
$companyName  = trim((string)($cd['company_name']  ?? 'EBAS SOFTWARES'));
$companyEmail = trim((string)($cd['company_email'] ?? ''));
$supportPhone = trim((string)($cd['support_phone'] ?? ''));
$companyAddr  = trim((string)($cd['company_address'] ?? ''));
$schoolInfo = (new \E2060\Services\SchoolInformationService())->get();
$schoolName = trim((string)($payment['school_name'] ?? ''));
$schoolName = $schoolName !== '' ? $schoolName : trim((string)($schoolInfo['name'] ?? ''));
$schoolName = $schoolName !== '' ? $schoolName : trim((string)($school['name'] ?? 'School'));
$schoolLogoPath = str_replace('\\', '/', trim((string)($_ENV['SCHOOL_LOGO_PATH'] ?? '')));
$schoolLogoUrl = str_starts_with($schoolLogoPath, 'public/')
    ? app_path('/' . substr($schoolLogoPath, 7))
    : '';
$companyLogoUrl = app_path('/assets/images/ebas-softwares-logo.png');
$method = ucwords(str_replace('_', ' ', (string)($payment['payment_method'] ?? '')));
$paidAt = strtotime((string)($payment['paid_at'] ?? $payment['created_at'] ?? 'now'));
$receiptNo = 'EBAS-RCP-' . date('Ymd', $paidAt) . '-' . str_pad((string)$payment['id'], 5, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Receipt <?= $e($receiptNo) ?> — <?= $e($companyName) ?></title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f3f6f4;font:14px/1.5 "Segoe UI",Arial,sans-serif;color:#1c3025}
.actions{display:flex;justify-content:center;gap:10px;padding:20px}
.actions a,.actions button{border:1px solid #087a48;border-radius:7px;padding:9px 16px;font:inherit;font-weight:700;cursor:pointer;text-decoration:none}
.actions button{background:#087a48;color:#fff;border-color:#087a48}
.actions a{background:#fff;color:#087a48}
.receipt{max-width:680px;margin:0 auto 30px;background:#fff;border:1px solid #e0e8e2;border-radius:2px;box-shadow:0 12px 40px #18372912;padding:44px 50px}
.rcp-letterhead{display:grid;grid-template-columns:64px minmax(0,1fr) 78px;align-items:center;gap:12px;padding:0 0 16px;margin:0 0 22px;border-bottom:3px double #087a48;text-align:center}
.rcp-school-logo,.rcp-company-logo{display:block;width:62px;height:62px;object-fit:contain}
.rcp-company-brand{justify-self:end;display:flex;align-items:center;justify-content:flex-end;width:100%}
.rcp-company-logo{width:76px;height:56px}
.rcp-company-fallback{color:#087a48;font-size:10px;font-weight:900;text-align:right}
.rcp-letterhead-details{min-width:0;overflow-wrap:anywhere}
.rcp-letterhead-details h1{margin:0;color:#087a48;font-size:18px;line-height:1.2;font-weight:900;letter-spacing:.025em;text-transform:uppercase}
.rcp-letterhead-details p{margin:3px 0 0;color:#56685d;font-size:10px;line-height:1.35}
.rcp-letterhead-details .rcp-motto{font-style:italic}
.rcp-head{border-bottom:3px solid #087a48;padding-bottom:18px;margin-bottom:24px;display:flex;justify-content:space-between;align-items:flex-start;gap:16px}
.rcp-brand{font-size:22px;font-weight:900;color:#087a48;letter-spacing:-.01em}
.rcp-brand small{display:block;font-size:11px;color:#718078;font-weight:500;letter-spacing:.04em;margin-top:2px}
.rcp-title{text-align:right}
.rcp-title h1{font-size:22px;font-weight:900;color:#087a48;margin:0 0 4px;letter-spacing:-.02em}
.rcp-title .rcp-no{font-size:12px;color:#718078}
.rcp-stamp{display:inline-block;border:2px solid #059669;border-radius:6px;color:#059669;font-size:11px;font-weight:800;letter-spacing:.08em;padding:4px 10px;text-transform:uppercase;margin-top:6px}
.rcp-meta{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:22px}
.rcp-box{background:#f6f9f7;border:1px solid #e4ebe6;border-radius:8px;padding:13px 15px}
.rcp-box label{display:block;font-size:10px;color:#718078;font-weight:700;letter-spacing:.06em;text-transform:uppercase;margin-bottom:4px}
.rcp-box strong{font-size:14px;color:#183226}
.rcp-amount-box{background:linear-gradient(135deg,#e8f5ee,#d1fae5);border:1px solid #a7f3d0;border-radius:10px;padding:18px;text-align:center;margin-bottom:22px}
.rcp-amount-box span{display:block;font-size:11px;color:#065f46;font-weight:700;letter-spacing:.06em;text-transform:uppercase;margin-bottom:6px}
.rcp-amount-box strong{display:block;font-size:32px;font-weight:900;color:#065f46;letter-spacing:-.03em}
.rcp-table{width:100%;border-collapse:collapse;margin-bottom:22px}
.rcp-table th{background:#087a48;color:#fff;padding:9px 12px;text-align:left;font-size:11px;letter-spacing:.05em;text-transform:uppercase}
.rcp-table td{padding:11px 12px;border-bottom:1px solid #e4ebe6;font-size:13px}
.rcp-table td:last-child{text-align:right;font-weight:700}
.rcp-footer{border-top:1px solid #e4ebe6;padding-top:14px;font-size:11px;color:#718078;text-align:center}
@media(max-width:600px){.receipt{padding:22px 16px;border:0;box-shadow:none}.rcp-letterhead{grid-template-columns:42px minmax(0,1fr) 54px;gap:7px;padding-bottom:12px}.rcp-school-logo{width:40px;height:40px}.rcp-company-logo{width:52px;height:42px}.rcp-letterhead-details h1{font-size:14px}.rcp-letterhead-details p{font-size:9px}.rcp-head{flex-direction:column}.rcp-title{text-align:left}.rcp-meta{grid-template-columns:1fr}}
@media print{@page{size:A4;margin:14mm}body{background:#fff}.actions{display:none!important}.receipt{max-width:none;margin:0;padding:0;border:0;box-shadow:none}.rcp-letterhead{grid-template-columns:20mm minmax(0,1fr) 25mm;gap:4mm;padding-bottom:4mm;margin-bottom:7mm}.rcp-school-logo{width:18mm;height:18mm}.rcp-company-logo{width:24mm;height:17mm}.rcp-letterhead-details h1{font-size:14pt}.rcp-letterhead-details p{font-size:8pt}.rcp-head{margin-bottom:7mm;padding-bottom:4mm}.rcp-stamp,.rcp-amount-box,.rcp-table th{-webkit-print-color-adjust:exact;print-color-adjust:exact}}
</style>
</head>
<body>
<div class="actions">
    <a href="/subscription">← Back to Billing</a>
    <button onclick="window.print()">Print / Save as PDF</button>
</div>
<main class="receipt">
    <header class="rcp-letterhead">
        <div><?php if ($schoolLogoUrl !== ''): ?><img class="rcp-school-logo" src="<?= $e($schoolLogoUrl) ?>" alt="<?= $e($schoolName) ?> logo" onerror="this.hidden=true"><?php endif; ?></div>
        <div class="rcp-letterhead-details">
            <h1><?= $e($schoolName) ?></h1>
            <?php if (!empty($schoolInfo['motto'])): ?><p class="rcp-motto"><?= $e($schoolInfo['motto']) ?></p><?php endif; ?>
            <?php $schoolContact = implode(' · ', array_filter([$schoolInfo['address'] ?? '', $schoolInfo['phone'] ?? '', $schoolInfo['email'] ?? ''])); ?>
            <?php if ($schoolContact !== ''): ?><p><?= $e($schoolContact) ?></p><?php endif; ?>
        </div>
        <div class="rcp-company-brand">
            <img class="rcp-company-logo" src="<?= $e($companyLogoUrl) ?>" alt="<?= $e($companyName) ?> logo" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
            <span class="rcp-company-fallback" hidden><?= $e($companyName) ?></span>
        </div>
    </header>
    <div class="rcp-head">
        <div class="rcp-brand">Payment Receipt<small><?= $e($companyName) ?></small></div>
        <div class="rcp-title">
            <h1>RECEIPT</h1>
            <div class="rcp-no"><?= $e($receiptNo) ?></div>
            <div class="rcp-stamp">✓ Payment Confirmed</div>
        </div>
    </div>

    <div class="rcp-amount-box">
        <span>Amount Paid</span>
        <strong><?= $e($payment['currency'] ?? 'KES') ?> <?= number_format((float)$payment['amount'], 2) ?></strong>
    </div>

    <div class="rcp-meta">
        <div class="rcp-box"><label>School</label><strong><?= $e($payment['school_name'] ?? $school['name'] ?? '—') ?></strong></div>
        <div class="rcp-box"><label>Plan</label><strong><?= $e($payment['plan_name'] ?? '—') ?></strong></div>
        <div class="rcp-box"><label>Payment Date</label><strong><?= date('d M Y, H:i', $paidAt) ?></strong></div>
        <div class="rcp-box"><label>Payment Method</label><strong><?= $e($method) ?></strong></div>
    </div>

    <table class="rcp-table">
        <thead><tr><th>Detail</th><th>Value</th></tr></thead>
        <tbody>
        <?php if (!empty($payment['mpesa_code'])): ?>
        <tr><td>M-Pesa Code</td><td><?= $e($payment['mpesa_code']) ?></td></tr>
        <?php endif; ?>
        <?php if (!empty($payment['mpesa_phone'])): ?>
        <tr><td>M-Pesa Phone</td><td><?= $e($payment['mpesa_phone']) ?></td></tr>
        <?php endif; ?>
        <?php if (!empty($payment['cheque_number'])): ?>
        <tr><td>Cheque Number</td><td><?= $e($payment['cheque_number']) ?></td></tr>
        <?php endif; ?>
        <?php if (!empty($payment['sender_name'])): ?>
        <tr><td>Sender / Bank</td><td><?= $e($payment['sender_name']) ?></td></tr>
        <?php endif; ?>
        <?php if (!empty($payment['notes'])): ?>
        <tr><td>Notes</td><td><?= $e($payment['notes']) ?></td></tr>
        <?php endif; ?>
        <tr><td>Receipt Number</td><td><?= $e($receiptNo) ?></td></tr>
        <tr><td>Status</td><td>Completed</td></tr>
        </tbody>
    </table>

    <div class="rcp-footer">
        <?= $e($companyName) ?>
        <?php if ($companyAddr !== ''): ?> &middot; <?= $e($companyAddr) ?><?php endif; ?>
        <?php if ($companyEmail !== ''): ?> &middot; <?= $e($companyEmail) ?><?php endif; ?>
        <?php if ($supportPhone !== ''): ?> &middot; <?= $e($supportPhone) ?><?php endif; ?>
        <br>This receipt was generated electronically and is valid without a signature.
    </div>
</main>
</body>
</html>
