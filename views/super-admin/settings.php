<?php
$h = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$settings = $settings ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $h($title ?? 'Platform Settings') ?></title>
    <?php require __DIR__ . '/partials/layout-styles.php'; ?>
    <style>
        .settings-page{max-width:1120px}.page-heading{margin-bottom:22px}.page-heading h1{font-size:26px;margin:5px 0}.page-heading p{color:var(--platform-muted);margin:0}.eyebrow{color:var(--platform-green);font-size:10px;font-weight:800;letter-spacing:.12em;text-transform:uppercase}
        .settings-card{background:#fff;border:1px solid var(--platform-line);border-radius:12px;margin:16px 0;overflow:hidden}.settings-card-head{border-bottom:1px solid #edf1ee;padding:18px 20px}.settings-card-head h2{font-size:16px;margin:0}.settings-card-head p{color:var(--platform-muted);font-size:12px;margin:5px 0 0}.settings-grid{display:grid;gap:15px 18px;grid-template-columns:repeat(2,minmax(0,1fr));padding:20px}.field{min-width:0}.field-wide{grid-column:1/-1}.field label{color:#42574a;display:block;font-size:12px;font-weight:700;margin-bottom:6px}.field input,.field textarea{border:1px solid #d3dfd6;border-radius:7px;font:inherit;font-size:13px;padding:10px 11px;width:100%}.field textarea{min-height:84px;resize:vertical}.field small{color:#718078;display:block;font-size:11px;margin-top:5px}.settings-actions{align-items:center;display:flex;flex-wrap:wrap;gap:12px;justify-content:space-between;margin-top:4px;padding:0 20px 20px}.save-button{background:#087a48;border:0;border-radius:7px;color:#fff;cursor:pointer;font-size:13px;font-weight:750;padding:11px 17px}.save-button:hover{background:#075d39}.settings-note{background:#f3f8f4;border:1px solid #dfebe2;border-radius:8px;color:#607267;font-size:12px;line-height:1.55;padding:12px 14px}
        @media(max-width:620px){.settings-grid{grid-template-columns:1fr;padding:16px}.field-wide{grid-column:auto}.settings-actions{align-items:stretch;flex-direction:column;padding:0 16px 16px}.save-button{width:100%}}
    </style>
</head>
<body>
<?php require __DIR__ . '/partials/layout-start.php'; ?>
<div class="platform-content-area">
    <main class="settings-page">
        <header class="page-heading">
            <div class="eyebrow">Platform controls</div>
            <h1>Company &amp; billing settings</h1>
            <p>Manage the business details and payment instructions shown on school invoices.</p>
        </header>

        <?php if (!empty($success)): ?><div class="notice notice-success" role="status"><?= $h($success) ?></div><?php endif; ?>
        <?php if (!empty($error)): ?><div class="notice notice-error" role="alert"><?= $h($error) ?></div><?php endif; ?>
        <?php if (!empty($settingsError)): ?><div class="notice notice-error" role="alert"><?= $h($settingsError) ?></div><?php endif; ?>

        <form method="POST" action="/super-admin/settings">
            <input type="hidden" name="csrf_token" value="<?= $h(\E2060\Middleware\CsrfMiddleware::token()) ?>">
            <section class="settings-card">
                <header class="settings-card-head">
                    <h2>Company details</h2>
                    <p>These details appear at the top of platform invoices and identify the service provider.</p>
                </header>
                <div class="settings-grid">
                    <div class="field">
                        <label for="company_name">Company name</label>
                        <input id="company_name" name="company_name" maxlength="120" value="<?= $h($settings['company_name'] ?? '') ?>" required>
                    </div>
                    <div class="field">
                        <label for="business_registration">Business registration / tax number</label>
                        <input id="business_registration" name="business_registration" maxlength="100" value="<?= $h($settings['business_registration'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="company_email">Company email</label>
                        <input id="company_email" name="company_email" type="email" maxlength="254" value="<?= $h($settings['company_email'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="company_website">Company website</label>
                        <input id="company_website" name="company_website" type="url" maxlength="255" placeholder="https://example.com" value="<?= $h($settings['company_website'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="support_email">Support email</label>
                        <input id="support_email" name="support_email" type="email" maxlength="254" value="<?= $h($settings['support_email'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="support_phone">Support phone</label>
                        <input id="support_phone" name="support_phone" type="tel" maxlength="40" value="<?= $h($settings['support_phone'] ?? '') ?>">
                    </div>
                    <div class="field field-wide">
                        <label for="company_address">Company address</label>
                        <textarea id="company_address" name="company_address" maxlength="500"><?= $h($settings['company_address'] ?? '') ?></textarea>
                    </div>
                </div>
            </section>

            <section class="settings-card">
                <header class="settings-card-head">
                    <h2>Invoice &amp; payment instructions</h2>
                    <p>Payment details are printed on every new school invoice. Do not enter bank or M-Pesa credentials here.</p>
                </header>
                <div class="settings-grid">
                    <div class="field">
                        <label for="mpesa_paybill">M-Pesa Paybill number</label>
                        <input id="mpesa_paybill" name="mpesa_paybill" maxlength="40" value="<?= $h($settings['mpesa_paybill'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="mpesa_account_name">M-Pesa account / reference name</label>
                        <input id="mpesa_account_name" name="mpesa_account_name" maxlength="120" value="<?= $h($settings['mpesa_account_name'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="mpesa_phone">M-Pesa Till / payment number</label>
                        <input id="mpesa_phone" name="mpesa_phone" type="tel" maxlength="40" value="<?= $h($settings['mpesa_phone'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="invoice_due_days">Default invoice due period (days)</label>
                        <input id="invoice_due_days" name="invoice_due_days" type="number" min="1" max="90" value="<?= $h($settings['invoice_due_days'] ?? '7') ?>" required>
                        <small>Used for newly generated invoices. Existing invoice due dates are not changed.</small>
                    </div>
                </div>
                <div class="settings-actions">
                    <p class="settings-note">Settings are stored in the platform registry. SMTP credentials remain in the server environment and are not exposed here.</p>
                    <button class="save-button" type="submit">Save platform settings</button>
                </div>
            </section>
        </form>
    </main>
</div>
<?php require __DIR__ . '/partials/layout-end.php'; ?>
</body>
</html>
