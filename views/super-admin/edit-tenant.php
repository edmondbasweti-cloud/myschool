<?php
$h = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$storedPlan = strtolower((string)($tenant['plan'] ?? ''));
$planAliases = ['trial' => 'free_trial', 'basic' => 'starter'];
$selectedPlan = $planAliases[$storedPlan] ?? $storedPlan;
$activePlanCodes = array_column($plans, 'code');
$showCurrentPlanOption = !in_array($selectedPlan, $activePlanCodes, true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $h($title ?? 'Edit School') ?></title>
    <style>
        * { box-sizing: border-box; }
        .edit-content { margin: 0 auto; max-width: 1100px; }
        .edit-heading { align-items: flex-end; display: flex; justify-content: space-between; gap: 20px; margin-bottom: 22px; }
        .edit-heading h1 { font-size: 25px; margin: 5px 0 4px; }
        .edit-subtitle { color: var(--platform-muted); margin: 0; }
        .edit-card { background: #fff; border: 1px solid var(--platform-line); border-radius: 12px; padding: 24px; }
        .edit-grid { display: grid; gap: 18px 22px; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .edit-field label { color: #4a5e51; display: block; font-size: 12px; font-weight: 650; margin-bottom: 6px; }
        .edit-field input, .edit-field select, .edit-field textarea {
            background: #fff;
            border: 1px solid #d3dfd6;
            border-radius: 7px;
            color: var(--platform-ink);
            padding: 10px 12px;
            width: 100%;
        }
        .edit-field textarea { min-height: 92px; resize: vertical; }
        .edit-field input:focus, .edit-field select:focus, .edit-field textarea:focus {
            border-color: #70b58b;
            outline: 3px solid rgba(8, 122, 72, .1);
        }
        .edit-field-wide { grid-column: 1 / -1; }
        .edit-readonly { background: #f7faf8; border: 1px solid var(--platform-line); border-radius: 9px; margin-top: 18px; padding: 16px; }
        .edit-readonly h2 { color: var(--platform-green-dark); font-size: 13px; margin: 0 0 10px; }
        .edit-readonly-grid { display: grid; gap: 10px 20px; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .edit-readonly-label { color: var(--platform-muted); display: block; font-size: 10px; font-weight: 700; text-transform: uppercase; }
        .edit-readonly-value { display: block; font-size: 12px; margin-top: 3px; overflow-wrap: anywhere; }
        .edit-actions { display: flex; gap: 10px; margin-top: 22px; }
        .edit-save, .edit-cancel { align-items: center; border: 1px solid transparent; border-radius: 8px; cursor: pointer; display: inline-flex; font-size: 12px; font-weight: 700; justify-content: center; min-height: 39px; padding: 0 16px; }
        .edit-save { background: var(--platform-green); color: #fff; }
        .edit-save:hover { background: var(--platform-green-dark); }
        .edit-cancel { background: #fff; border-color: var(--platform-line); color: var(--platform-ink); }
        .edit-cancel:hover { background: #f7faf8; }
        .edit-note { color: var(--platform-muted); font-size: 11px; line-height: 1.5; margin: 8px 0 0; }
        @media (max-width: 650px) {
            .edit-heading { align-items: flex-start; flex-direction: column; }
            .edit-card { padding: 17px; }
            .edit-grid, .edit-readonly-grid { grid-template-columns: 1fr; }
            .edit-field-wide { grid-column: auto; }
        }
    </style>
    <?php require __DIR__ . '/partials/layout-styles.php'; ?>
</head>
<body>
<?php require __DIR__ . '/partials/layout-start.php'; ?>
<div class="platform-content-area">
    <main class="edit-content">
        <section class="edit-heading">
            <div>
                <div class="eyebrow">Tenant management</div>
                <h1>Edit school details</h1>
                <p class="edit-subtitle"><?= $h($tenant['name'] ?? '') ?></p>
            </div>
            <a class="edit-cancel" href="/super-admin/tenants">Back to schools</a>
        </section>

        <?php if (!empty($success)): ?>
            <div class="notice notice-success" role="status"><?= $h($success) ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="notice notice-error" role="alert"><?= $h($error) ?></div>
        <?php endif; ?>

        <section class="edit-card" aria-label="School details form">
            <form method="post" action="/super-admin/tenants/edit">
                <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token'] ?? '') ?>">
                <input type="hidden" name="tenant_id" value="<?= (int)$tenant['id'] ?>">
                <div class="edit-grid">
                    <div class="edit-field">
                        <label for="school-name">School name</label>
                        <input id="school-name" name="name" type="text" required maxlength="255" value="<?= $h($profile['name'] ?? '') ?>">
                    </div>
                    <div class="edit-field">
                        <label for="school-plan">Plan</label>
                        <select id="school-plan" name="plan" required>
                            <?php if ($showCurrentPlanOption): ?>
                                <option value="<?= $h($storedPlan) ?>" selected>Current plan: <?= $h(ucwords(str_replace(['_', '-'], ' ', $storedPlan))) ?></option>
                            <?php endif; ?>
                            <?php foreach ($plans as $plan): ?>
                                <option value="<?= $h($plan['code']) ?>" <?= $selectedPlan === $plan['code'] ? 'selected' : '' ?>><?= $h($plan['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="edit-field edit-field-wide">
                        <label for="school-domain">Custom domain (optional)</label>
                        <input id="school-domain" name="domain" type="text" maxlength="253" value="<?= $h($tenant['domain'] ?? '') ?>" placeholder="portal.school.example">
                        <p class="edit-note">Leave blank to use the school's platform subdomain. DNS and SSL settings may need updating if you change this.</p>
                    </div>
                    <div class="edit-field">
                        <label for="school-code">School code</label>
                        <input id="school-code" name="code" type="text" maxlength="50" value="<?= $h($profile['code'] ?? '') ?>">
                    </div>
                    <div class="edit-field">
                        <label for="school-principal">Principal</label>
                        <input id="school-principal" name="principal" type="text" maxlength="200" value="<?= $h($profile['principal'] ?? '') ?>">
                    </div>
                    <div class="edit-field">
                        <label for="school-phone">Phone</label>
                        <input id="school-phone" name="phone" type="tel" maxlength="40" value="<?= $h($profile['phone'] ?? '') ?>">
                    </div>
                    <div class="edit-field">
                        <label for="school-motto">Motto</label>
                        <input id="school-motto" name="motto" type="text" maxlength="255" value="<?= $h($profile['motto'] ?? '') ?>">
                    </div>
                    <div class="edit-field edit-field-wide">
                        <label for="school-address">Address</label>
                        <textarea id="school-address" name="address" maxlength="1000"><?= $h($profile['address'] ?? '') ?></textarea>
                    </div>
                </div>

                <div class="edit-readonly">
                    <h2>Protected account settings</h2>
                    <div class="edit-readonly-grid">
                        <div>
                            <span class="edit-readonly-label">School administrator login email</span>
                            <span class="edit-readonly-value"><?= $h(($profile['email'] ?? '') ?: 'Not set') ?></span>
                        </div>
                        <div>
                            <span class="edit-readonly-label">URL slug</span>
                            <span class="edit-readonly-value"><?= $h($tenant['slug'] ?? '') ?></span>
                        </div>
                        <div>
                            <span class="edit-readonly-label">Shared database</span>
                            <span class="edit-readonly-value"><?= $h($databaseName ?? 'e2060_school') ?></span>
                        </div>
                    </div>
                    <p class="edit-note">Login email and URL slug are not changed here to avoid disrupting school access. All schools use the shared database.</p>
                </div>

                <div class="edit-actions">
                    <button class="edit-save" type="submit">Save school details</button>
                    <a class="edit-cancel" href="/super-admin/tenants">Cancel</a>
                </div>
            </form>
        </section>
    </main>
</div>
<?php require __DIR__ . '/partials/layout-end.php'; ?>
</body>
</html>
