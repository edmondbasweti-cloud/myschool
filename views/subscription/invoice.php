<?php
$e = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$companyDetails = $companyDetails ?? [];
$companyName = trim((string)($companyDetails['company_name'] ?? $_ENV['BILLING_COMPANY_NAME'] ?? 'EBAS SOFTWARES'));
$companyEmail = trim((string)($companyDetails['company_email'] ?? $_ENV['BILLING_CONTACT_EMAIL'] ?? $_ENV['MAIL_FROM_ADDRESS'] ?? ''));
$supportEmail = trim((string)($companyDetails['support_email'] ?? $_ENV['BILLING_SUPPORT_EMAIL'] ?? $_ENV['BILLING_CONTACT_EMAIL'] ?? ''));
$supportPhone = trim((string)($companyDetails['support_phone'] ?? $_ENV['BILLING_SUPPORT_PHONE'] ?? $_ENV['BILLING_CONTACT_PHONE'] ?? ''));
$companyAddress = trim((string)($companyDetails['company_address'] ?? $_ENV['BILLING_COMPANY_ADDRESS'] ?? ''));
$companyWebsite = trim((string)($companyDetails['company_website'] ?? $_ENV['BILLING_COMPANY_WEBSITE'] ?? ''));
$businessRegistration = trim((string)($companyDetails['business_registration'] ?? $_ENV['BILLING_BUSINESS_REGISTRATION'] ?? ''));
$sharedEmail = $companyEmail !== '' && $supportEmail !== '' && strcasecmp($companyEmail, $supportEmail) === 0;
$paybill = trim((string)($companyDetails['mpesa_paybill'] ?? $_ENV['MPESA_PAYBILL_NUMBER'] ?? ''));
$accountName = trim((string)($companyDetails['mpesa_account_name'] ?? $_ENV['MPESA_ACCOUNT_NAME'] ?? ''));
$tillPhone = trim((string)($companyDetails['mpesa_phone'] ?? $_ENV['MPESA_PHONE'] ?? ''));
$invoiceStatus = strtolower((string)($invoice['display_status'] ?? $invoice['status'] ?? 'sent'));
$billingCycle = ucfirst((string)($invoice['billing_cycle'] ?? 'monthly'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e('Invoice ' . $invoice['invoice_number']) ?> — <?= $e($companyName) ?></title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f3f6f4;color:#1c3025;font:14px/1.5 "Segoe UI",Arial,sans-serif}.invoice-actions{display:flex;justify-content:center;gap:10px;padding:20px}.invoice-actions a,.invoice-actions button{border:1px solid #087a48;border-radius:7px;background:#087a48;color:#fff;padding:9px 15px;font:inherit;font-weight:700;text-decoration:none;cursor:pointer}.invoice-actions a{background:#fff;color:#087a48}.invoice{max-width:900px;margin:0 auto 30px;padding:48px 54px;background:#fff;border:1px solid #e0e8e2;box-shadow:0 12px 40px #18372912}.letterhead{display:flex;flex-direction:column;align-items:center;gap:10px;border-bottom:2px solid #087a48;padding-bottom:18px;text-align:center}.brand{flex:0 0 auto;max-width:190px}.letterhead img{display:block;max-width:190px;max-height:76px;object-fit:contain}.company-name{font-size:23px;font-weight:800;letter-spacing:.02em;color:#087a48}.company-details-list{display:flex;flex-wrap:wrap;justify-content:center;column-gap:8px;row-gap:2px}.company-details{color:#5d6e63;font-size:11px;white-space:nowrap}.document-title{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;margin:28px 0}.document-title h1{margin:0;color:#087a48;font-size:26px}.document-title p{margin:3px 0;color:#68776e}.status{border-radius:999px;padding:5px 12px;background:#eef2f0;color:#526158;font-size:11px;font-weight:800;text-transform:uppercase}.status.paid{background:#e9f6ed;color:#17653a}.status.overdue{background:#fff0ef;color:#9c241b}.bill-to{border:1px solid #e5ece7;border-radius:8px;padding:15px 17px;margin-bottom:22px}.bill-to h2,.payment-details h2{margin:0 0 7px;font-size:12px;color:#718078;text-transform:uppercase;letter-spacing:.06em}.bill-to strong{font-size:15px}.meta{margin-left:auto;border-collapse:collapse}.meta td{padding:3px 0 3px 15px;text-align:right}.meta td:first-child{color:#718078}.items{width:100%;border-collapse:collapse}.items th{padding:10px;background:#087a48;color:#fff;text-align:left}.items td{padding:13px 10px;border-bottom:1px solid #e5ece7}.items .amount{text-align:right;white-space:nowrap}.total{display:flex;justify-content:flex-end;margin:15px 0 26px}.total table{min-width:260px;border-collapse:collapse}.total td{padding:5px 8px;text-align:right}.total tr:last-child{border-top:2px solid #087a48;font-size:17px;font-weight:800;color:#087a48}.payment-details{padding:16px 18px;border-radius:8px;background:#f2f8f4;border:1px solid #dcebe0}.payment-details p{margin:5px 0}.payment-details strong{color:#214c32}.footer-note{margin-top:24px;color:#68776e;font-size:11px}.invoice-number{font-weight:750}.muted{color:#68776e}
        @media(max-width:650px){.invoice{margin:0;padding:24px 18px;border:0;box-shadow:none}.letterhead{gap:9px}.brand,.letterhead img{max-width:130px}.letterhead img{max-height:58px}.company-name{font-size:19px}.company-details-list{column-gap:9px}.company-details{font-size:11px}.document-title{display:block}.meta{margin:12px 0 0}.meta td{padding:3px 14px 3px 0;text-align:left}.invoice-actions{padding:12px}}
        @media print{@page{size:A4;margin:14mm}body{background:#fff;font-size:11px}.invoice-actions{display:none!important}.invoice{max-width:none;margin:0;padding:0;border:0;box-shadow:none}.letterhead{break-inside:avoid}.items thead{display:table-header-group}.items tr,.payment-details,.bill-to{break-inside:avoid}.status{-webkit-print-color-adjust:exact;print-color-adjust:exact}.items th{-webkit-print-color-adjust:exact;print-color-adjust:exact}}
    </style>
</head>
<body>
    <div class="invoice-actions">
        <a href="/subscription">Back to Billing</a>
        <button type="button" onclick="window.print()">Print / Save as PDF</button>
    </div>
    <main class="invoice">
        <header class="letterhead">
            <div class="brand">
                <img src="/assets/images/ebas-softwares-logo.png" alt="<?= $e($companyName) ?> logo" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
                <div class="company-name" hidden><?= $e($companyName) ?></div>
            </div>
            <div class="company-details-list">
                <?php if ($companyAddress !== ''): ?><div class="company-details"><strong>Address:</strong> <?= nl2br($e($companyAddress)) ?></div><?php endif; ?>
                <?php if ($businessRegistration !== ''): ?><div class="company-details"><strong>Registration:</strong> <?= $e($businessRegistration) ?></div><?php endif; ?>
                <?php if ($sharedEmail): ?><div class="company-details"><strong>Email / support:</strong> <?= $e($companyEmail) ?></div>
                <?php else: ?>
                    <?php if ($companyEmail !== ''): ?><div class="company-details"><strong>Email:</strong> <?= $e($companyEmail) ?></div><?php endif; ?>
                    <?php if ($supportEmail !== ''): ?><div class="company-details"><strong>Support email:</strong> <?= $e($supportEmail) ?></div><?php endif; ?>
                <?php endif; ?>
                <?php if ($supportPhone !== ''): ?><div class="company-details"><strong>Support phone:</strong> <?= $e($supportPhone) ?></div><?php endif; ?>
                <?php if ($companyWebsite !== ''): ?><div class="company-details"><strong>Website:</strong> <?= $e($companyWebsite) ?></div><?php endif; ?>
            </div>
        </header>

        <section class="document-title">
            <div>
                <h1>INVOICE</h1>
                <p>Platform subscription invoice</p>
            </div>
            <table class="meta">
                <tr><td>Invoice number</td><td class="invoice-number"><?= $e($invoice['invoice_number']) ?></td></tr>
                <tr><td>Issued</td><td><?= $e(date('d M Y', strtotime((string)$invoice['created_at']))) ?></td></tr>
                <tr><td>Due date</td><td><?= $e(date('d M Y', strtotime((string)$invoice['due_date']))) ?></td></tr>
                <tr><td>Status</td><td><span class="status <?= $e($invoiceStatus) ?>"><?= $e($invoiceStatus) ?></span></td></tr>
            </table>
        </section>

        <section class="bill-to">
            <h2>Bill to</h2>
            <strong><?= $e($invoice['school_name']) ?></strong>
            <div class="muted">School account: <?= $e($invoice['slug']) ?></div>
        </section>

        <table class="items">
            <thead><tr><th>Description</th><th>Billing period</th><th class="amount">Amount (<?= $e($invoice['currency'] ?? 'KES') ?>)</th></tr></thead>
            <tbody><tr>
                <td><strong><?= $e($invoice['plan_name']) ?> subscription</strong><?php if (!empty($invoice['plan_description'])): ?><br><span class="muted"><?= $e($invoice['plan_description']) ?></span><?php endif; ?></td>
                <td><?= $e($billingCycle) ?></td>
                <td class="amount"><?= number_format((float)$invoice['amount'], 2) ?></td>
            </tr></tbody>
        </table>

        <div class="total"><table><tr><td>Total due</td><td><?= $e($invoice['currency'] ?? 'KES') ?> <?= number_format((float)$invoice['amount'], 2) ?></td></tr></table></div>

        <section class="payment-details">
            <h2>How to pay</h2>
            <?php if ($paybill !== ''): ?>
                <p><strong>M-Pesa Paybill:</strong> <?= $e($paybill) ?></p>
                <?php if ($accountName !== ''): ?><p><strong>Account name:</strong> <?= $e($accountName) ?></p><?php endif; ?>
                <p><strong>Account/reference:</strong> Use invoice number <?= $e($invoice['invoice_number']) ?>.</p>
            <?php elseif ($tillPhone !== ''): ?>
                <p><strong>M-Pesa Till / payment number:</strong> <?= $e($tillPhone) ?></p>
                <p><strong>Reference:</strong> Use invoice number <?= $e($invoice['invoice_number']) ?>.</p>
            <?php else: ?>
                <p>Payment instructions are not configured. Please contact <?= $e($companyName) ?> before making payment.</p>
            <?php endif; ?>
            <p>After payment, share the M-Pesa confirmation code with the platform administrator for reconciliation.</p>
        </section>

        <p class="footer-note">Thank you for choosing <?= $e($companyName) ?>. This invoice was generated electronically.</p>
    </main>
</body>
</html>
