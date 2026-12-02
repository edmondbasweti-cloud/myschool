<?php
$h = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$formatKes = static function ($amount): string {
    $value = (float)$amount;
    if ($value === 0.0) {
        return 'Free';
    }

    $decimals = abs($value - round($value)) < 0.00001 ? 0 : 2;
    return 'KES ' . number_format($value, $decimals);
};
$activePlans = count(array_filter($plans, static fn(array $plan): bool => (bool)$plan['is_active']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $h($title ?? 'Plan Management') ?></title>
    <style>
        * { box-sizing: border-box; }
        body { font: 14px/1.5 "Segoe UI", Arial, sans-serif; }
        .plans-page { max-width: 1500px; margin: 0 auto; }
        .page-heading { align-items: flex-end; display: flex; justify-content: space-between; gap: 20px; margin-bottom: 22px; }
        .eyebrow { color: #087a48; font-size: 10px; font-weight: 750; letter-spacing: .12em; text-transform: uppercase; }
        h1 { font-size: 25px; letter-spacing: -.025em; margin: 5px 0 4px; }
        .subtitle { color: #718078; margin: 0; }
        .stats { display: grid; gap: 14px; grid-template-columns: repeat(3,minmax(0,1fr)); margin-bottom: 20px; }
        .stat, .plan-card { background: #fff; border: 1px solid #e4ebe6; border-radius: 11px; }
        .stat { padding: 16px 19px; }
        .stat-label { color: #718078; font-size: 11px; font-weight: 650; }
        .stat-value { font-size: 23px; font-weight: 750; margin-top: 5px; }
        .plans-list { display: grid; gap: 9px; }
        .plan-card { overflow: visible; padding: 12px 16px; }
        .plan-head { align-items: flex-start; display: flex; flex-wrap: wrap; gap: 16px; justify-content: space-between; }
        .plan-name { font-size: 15px; margin: 0; }
        .plan-description { color: #718078; font-size: 11px; margin: 2px 0 0; }
        .plan-status { border-radius: 20px; display: inline-block; font-size: 10px; font-weight: 700; margin-left: 8px; padding: 3px 8px; vertical-align: 2px; }
        .plan-status.active { background: #e9f6ed; color: #17653a; }
        .plan-status.inactive { background: #f2f3f2; color: #66716a; }
        .price-summary { display: grid; gap: 12px; grid-template-columns: repeat(4,minmax(90px,1fr)); }
        .price-summary span { color: #718078; display: block; font-size: 10px; }
        .price-summary strong { color: #20342a; display: block; font-size: 13px; margin-top: 1px; }
        .spec-details { border-top: 1px solid #edf1ee; margin-top: 9px; padding-top: 8px; }
        .spec-details summary { color: #52665a; cursor: pointer; font-size: 10px; font-weight: 650; list-style: none; }
        .spec-details summary::-webkit-details-marker { display: none; }
        .spec-details summary::after { content: " +"; }
        .spec-details[open] summary::after { content: " −"; }
        .plan-limits { display: grid; gap: 12px; grid-template-columns: repeat(3,minmax(0,1fr)); margin: 8px 0; }
        .limit-label { color: #718078; display: block; font-size: 10px; }
        .limit-value { display: block; font-size: 12px; font-weight: 700; margin-top: 2px; }
        .feature-list { color: #4a5e51; display: flex; flex-wrap: wrap; gap: 6px; margin: 8px 0; }
        .feature { background: #f2f7f3; border-radius: 20px; font-size: 10px; padding: 4px 9px; }
        .plan-actions { align-items: center; border-top: 1px solid #edf1ee; display: flex; gap: 14px; justify-content: space-between; margin-top: 8px; padding-top: 8px; }
        .edit-details summary { color: #087a48; cursor: pointer; font-size: 10px; font-weight: 700; list-style: none; }
        .edit-details summary::-webkit-details-marker { display: none; }
        .edit-details summary::after { content: " +"; }
        .edit-details[open] summary::after { content: " −"; }
        .edit-form { border-top: 1px solid #edf1ee; margin-top: 10px; padding-top: 12px; }
        .field-grid { display: grid; gap: 12px 16px; grid-template-columns: repeat(3,minmax(0,1fr)); }
        .field { min-width: 0; }
        .field-wide { grid-column: 1 / -1; }
        .field label { color: #4a5e51; display: block; font-size: 10px; font-weight: 650; margin-bottom: 5px; }
        .field input, .field textarea { border: 1px solid #d3dfd6; border-radius: 7px; font: inherit; font-size: 12px; padding: 9px 10px; width: 100%; }
        .field textarea { min-height: 84px; resize: vertical; }
        .field-note { color: #718078; font-size: 10px; margin: 5px 0 0; }
        .edit-footer { align-items: center; display: flex; flex-wrap: wrap; gap: 15px; justify-content: space-between; margin-top: 12px; }
        .active-toggle { align-items: center; color: #4a5e51; display: inline-flex; font-size: 11px; gap: 8px; }
        .active-toggle input { accent-color: #087a48; height: 16px; width: 16px; }
        .save-button { background: #087a48; border: 0; border-radius: 7px; color: #fff; cursor: pointer; font-size: 11px; font-weight: 700; padding: 10px 15px; }
        .save-button:hover { background: #075d39; }
        .delete-form { margin: 0; }
        .delete-button { background: #fff; border: 1px solid #e8c7c4; border-radius: 6px; color: #9c241b; cursor: pointer; font: inherit; font-size: 10px; font-weight: 700; padding: 6px 10px; }
        .delete-button:hover { background: #fff0ef; }
        .notice { border-radius: 8px; margin: 0 0 16px; padding: 12px 15px; }
        .notice-success { background: #eaf6ed; border: 1px solid #cae8d2; color: #17653a; }
        .notice-error { background: #fff0ef; border: 1px solid #f4cfcc; color: #9c241b; }
        .page-note { color: #718078; font-size: 10px; margin-top: 15px; }
        .empty-plans { background: #fff; border: 1px dashed #cbd9ce; border-radius: 10px; color: #718078; padding: 28px; text-align: center; }
        @media (max-width: 760px) {
            .page-heading { align-items: flex-start; flex-direction: column; }
            .field-grid { grid-template-columns: repeat(2,minmax(0,1fr)); }
        }
        @media (max-width: 480px) {
            .stats { gap: 8px; }
            .stat { padding: 12px; }
            .stat-value { font-size: 19px; }
            .plan-card { padding: 15px; }
            .field-grid, .plan-limits { grid-template-columns: 1fr; }
            .field-wide { grid-column: auto; }
            .price-summary { grid-template-columns: repeat(2,minmax(0,1fr)); width: 100%; }
            .price-summary > div { flex: 1; }
            .save-button { width: 100%; }
        }
    </style>
    <?php require __DIR__ . '/partials/layout-styles.php'; ?>
</head>
<body>
<?php require __DIR__ . '/partials/layout-start.php'; ?>
<div class="platform-content-area">
    <main class="plans-page">
        <section class="page-heading">
            <div>
                <div class="eyebrow">Billing configuration</div>
                <h1>Plans</h1>
                <p class="subtitle">Set recurring prices, one-time setup fees, and included limits for each plan.</p>
            </div>
        </section>

        <?php if (!empty($success)): ?>
            <div class="notice notice-success" role="status"><?= $h($success) ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="notice notice-error" role="alert"><?= $h($error) ?></div>
        <?php endif; ?>

        <section class="stats" aria-label="Plan summary">
            <article class="stat"><div class="stat-label">Plans</div><div class="stat-value"><?= count($plans) ?></div></article>
            <article class="stat"><div class="stat-label">Active</div><div class="stat-value"><?= $activePlans ?></div></article>
            <article class="stat"><div class="stat-label">Currency</div><div class="stat-value">KES</div></article>
        </section>

        <section class="plans-list" aria-label="Subscription plans">
            <?php foreach ($plans as $plan):
                $features = is_array($plan['features'] ?? null)
                    ? $plan['features']
                    : json_decode((string)($plan['features'] ?? '[]'), true);
                $features = is_array($features) ? array_values($features) : [];
                $isActive = (bool)$plan['is_active'];
                $setupFee = (float)($plan['setup_fee'] ?? 0);
                $firstYearTotal = (float)$plan['price_annually'] + $setupFee;
            ?>
                <article class="plan-card">
                    <div class="plan-head">
                        <div>
                            <h2 class="plan-name">
                                <?= $h($plan['name']) ?>
                                <span class="plan-status <?= $isActive ? 'active' : 'inactive' ?>"><?= $isActive ? 'Active' : 'Inactive' ?></span>
                            </h2>
                            <p class="plan-description"><?= $h($plan['description'] ?: 'No description set') ?></p>
                        </div>
                        <div class="price-summary">
                            <div><span>Monthly</span><strong><?= $h($formatKes($plan['price_monthly'])) ?></strong></div>
                            <div><span>Annually</span><strong><?= $h($formatKes($plan['price_annually'])) ?></strong></div>
                            <div><span>Setup fee</span><strong><?= $h($formatKes($setupFee)) ?></strong></div>
                            <div><span>First-year total</span><strong><?= $h($formatKes($firstYearTotal)) ?></strong></div>
                        </div>
                    </div>
                    <details class="spec-details">
                        <summary>Limits &amp; included features</summary>
                        <div class="plan-limits">
                            <div><span class="limit-label">Maximum students</span><span class="limit-value"><?= number_format((int)$plan['max_students']) ?></span></div>
                            <div><span class="limit-label">Maximum users</span><span class="limit-value"><?= number_format((int)$plan['max_users']) ?></span></div>
                            <div><span class="limit-label">Storage</span><span class="limit-value"><?= number_format((int)$plan['max_storage_gb']) ?> GB</span></div>
                        </div>
                        <?php if ($features !== []): ?>
                            <div class="feature-list" aria-label="Included features">
                                <?php foreach ($features as $feature): ?>
                                    <span class="feature"><?= $h($feature) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </details>

                    <div class="plan-actions">
                        <details class="edit-details">
                            <summary>Edit plan settings</summary>
                            <form class="edit-form" method="POST" action="/super-admin/plans/update">
                                <input type="hidden" name="csrf_token" value="<?= $h(\E2060\Middleware\CsrfMiddleware::token()) ?>">
                                <input type="hidden" name="plan_id" value="<?= (int)$plan['id'] ?>">
                                <div class="field-grid">
                                    <div class="field field-wide">
                                        <label for="description-<?= (int)$plan['id'] ?>">Description</label>
                                        <input id="description-<?= (int)$plan['id'] ?>" type="text" name="description" maxlength="255" value="<?= $h($plan['description'] ?? '') ?>" placeholder="What this plan is for">
                                    </div>
                                    <div class="field">
                                        <label for="monthly-<?= (int)$plan['id'] ?>">Monthly price (KES)</label>
                                        <input id="monthly-<?= (int)$plan['id'] ?>" type="number" name="price_monthly" min="0" max="99999999.99" step="0.01" value="<?= $h($plan['price_monthly']) ?>" required>
                                    </div>
                                    <div class="field">
                                        <label for="annual-<?= (int)$plan['id'] ?>">Annual price (KES)</label>
                                        <input id="annual-<?= (int)$plan['id'] ?>" type="number" name="price_annually" min="0" max="99999999.99" step="0.01" value="<?= $h($plan['price_annually']) ?>" required>
                                    </div>
                                    <div class="field">
                                        <label for="setup-<?= (int)$plan['id'] ?>">One-time setup fee (KES)</label>
                                        <input id="setup-<?= (int)$plan['id'] ?>" type="number" name="setup_fee" min="0" max="99999999.99" step="0.01" value="<?= $h($setupFee) ?>" required>
                                    </div>
                                    <div class="field">
                                        <label for="students-<?= (int)$plan['id'] ?>">Maximum students</label>
                                        <input id="students-<?= (int)$plan['id'] ?>" type="number" name="max_students" min="1" max="4294967295" step="1" value="<?= (int)$plan['max_students'] ?>" required>
                                    </div>
                                    <div class="field">
                                        <label for="users-<?= (int)$plan['id'] ?>">Maximum users</label>
                                        <input id="users-<?= (int)$plan['id'] ?>" type="number" name="max_users" min="1" max="4294967295" step="1" value="<?= (int)$plan['max_users'] ?>" required>
                                    </div>
                                    <div class="field">
                                        <label for="storage-<?= (int)$plan['id'] ?>">Storage (GB)</label>
                                        <input id="storage-<?= (int)$plan['id'] ?>" type="number" name="max_storage_gb" min="1" max="4294967295" step="1" value="<?= (int)$plan['max_storage_gb'] ?>" required>
                                    </div>
                                    <div class="field field-wide">
                                        <label for="features-<?= (int)$plan['id'] ?>">Included features</label>
                                        <textarea id="features-<?= (int)$plan['id'] ?>" name="features" maxlength="12800" placeholder="One feature per line"><?= $h(implode("\n", array_map('strval', $features))) ?></textarea>
                                        <p class="field-note">Enter up to 50 features, with each feature at most 255 characters.</p>
                                    </div>
                                </div>
                                <div class="edit-footer">
                                    <input type="hidden" name="is_active" value="0">
                                    <label class="active-toggle">
                                        <input type="checkbox" name="is_active" value="1" <?= $isActive ? 'checked' : '' ?>>
                                        Available for new subscriptions
                                    </label>
                                    <button class="save-button" type="submit">Save settings</button>
                                </div>
                            </form>
                        </details>
                        <form class="delete-form" method="POST" action="/super-admin/plans/delete" onsubmit="return confirm('Permanently delete this plan? This cannot be undone.')">
                            <input type="hidden" name="csrf_token" value="<?= $h(\E2060\Middleware\CsrfMiddleware::token()) ?>">
                            <input type="hidden" name="plan_id" value="<?= (int)$plan['id'] ?>">
                            <button class="delete-button" type="submit">Delete</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
            <?php if ($plans === []): ?>
                <div class="empty-plans">No billing plans are configured. Run the registry billing migration to install the default plans.</div>
            <?php endif; ?>
        </section>
        <p class="page-note">First-year total is the annual price plus the one-time setup fee. Legacy plans are retained for existing subscriptions. Updated prices apply to new subscriptions; existing subscriptions keep their recorded amount.</p>
    </main>
</div>
<?php require __DIR__ . '/partials/layout-end.php'; ?>
</body>
</html>
