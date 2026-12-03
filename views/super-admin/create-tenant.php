<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Add School') ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #0f172a;
            color: #e2e8f0;
            min-height: 100vh;
        }
        .container { max-width: 640px; margin: 40px auto; padding: 0 32px; }
        h1 { font-size: 22px; font-weight: 700; margin-bottom: 24px; }
        .card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 12px;
            padding: 32px;
        }
        label {
            display: block;
            color: #94a3b8;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 6px;
        }
        input, select {
            width: 100%;
            padding: 10px 14px;
            background: #0f172a;
            border: 1px solid #334155;
            border-radius: 8px;
            color: #e2e8f0;
            font-size: 14px;
            margin-bottom: 18px;
            outline: none;
            transition: border-color .2s;
        }
        input:focus, select:focus { border-color: #087A48; }
        select option { background: #0f172a; }
        .hint { color: #64748b; font-size: 12px; margin-top: -14px; margin-bottom: 18px; }
        .slug-preview {
            background: #0f172a;
            border: 1px solid #1e3a2f;
            border-radius: 6px;
            padding: 8px 12px;
            font-size: 12px;
            color: #34d399;
            margin-top: -14px;
            margin-bottom: 18px;
            font-family: monospace;
        }
        .slug-preview span { color: #64748b; }
        button[type="submit"] {
            padding: 11px 28px;
            background: #087A48;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: background .2s;
        }
        button[type="submit"]:hover { background: #065f38; }
        .back { color: #94a3b8; text-decoration: none; font-size: 14px; margin-left: 16px; }
        .notice {
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 20px;
        }
        .notice.error   { background: #450a0a; border: 1px solid #7f1d1d; color: #fca5a5; }
        .section-title {
            color: #64748b;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .08em;
            margin-bottom: 16px;
            margin-top: 8px;
            padding-bottom: 8px;
            border-bottom: 1px solid #334155;
        }
        .info-box {
            background: #0c2340;
            border: 1px solid #1e3a5f;
            border-radius: 8px;
            padding: 12px 16px;
            font-size: 13px;
            color: #93c5fd;
            margin-bottom: 24px;
            display: flex;
            gap: 10px;
            align-items: flex-start;
        }
        .info-box svg { flex-shrink: 0; margin-top: 1px; }
    </style>
    <?php require __DIR__ . '/partials/layout-styles.php'; ?>
</head>
<body>
    <?php require __DIR__ . '/partials/layout-start.php'; ?>

    <div class="platform-content-area"><div class="container">
        <h1>Add New School</h1>

        <?php if (!empty($error)): ?>
            <div class="notice error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="info-box">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            <span>All schools share a single database, isolated by a unique school ID. No separate database setup is required.</span>
        </div>

        <div class="card">
            <form method="POST" action="/super-admin/tenants/create">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\E2060\Middleware\CsrfMiddleware::token()) ?>">

                <div class="section-title">School Details</div>

                <label for="name">School name</label>
                <input type="text" id="name" name="name" required
                       placeholder="Maria Immaculata Primary School" autofocus maxlength="255">

                <label for="slug">School URL identifier</label>
                <input type="text" id="slug" name="slug" required maxlength="59"
                       placeholder="maria-immaculata"
                       pattern="[a-zA-Z0-9\-]+"
                       title="Lowercase letters, numbers and hyphens only">
                <div class="slug-preview" id="slug-preview">
                    <span>School login URL: </span><span id="slug-display">maria-immaculata</span><?php
                    $baseDomain = $_ENV['SAAS_BASE_DOMAIN'] ?? '';
                    if ($baseDomain !== ''): ?><span>.<?= htmlspecialchars($baseDomain) ?></span><?php endif; ?>
                </div>

                <div class="section-title">School Administrator</div>

                <label for="admin_name">Administrator full name</label>
                <input type="text" id="admin_name" name="admin_name" required maxlength="200"
                       placeholder="Jane Wanjiku">

                <label for="admin_email">Administrator login email</label>
                <input type="email" id="admin_email" name="admin_email" required maxlength="255"
                       placeholder="admin@mariaimmaculata.ac.ke">
                <p class="hint">A temporary password will be shown once after creation. The administrator must change it at first login.</p>

                <label for="phone">School phone (optional)</label>
                <input type="tel" id="phone" name="phone" maxlength="40" placeholder="+254 700 000 000">

                <div class="section-title">Subscription Plan</div>

                <label for="plan">Plan</label>
                <select id="plan" name="plan">
                    <?php foreach ($plans ?? [] as $plan): ?>
                        <option value="<?= htmlspecialchars($plan['code'], ENT_QUOTES, 'UTF-8') ?>"
                            <?= ($plan['code'] === 'free_trial') ? 'selected' : '' ?>>
                            <?= htmlspecialchars($plan['name'], ENT_QUOTES, 'UTF-8') ?>
                            <?php if (!empty($plan['price_monthly']) && (float)$plan['price_monthly'] > 0): ?>
                                — KES <?= number_format((float)$plan['price_monthly'], 0) ?>/mo
                            <?php endif; ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <div style="display:flex;align-items:center;margin-top:8px">
                    <button type="submit">Create School</button>
                    <a href="/super-admin/tenants" class="back">← Back to list</a>
                </div>
            </form>
        </div>
    </div></div>

    <script>
        const nameInput = document.getElementById('name');
        const slugInput = document.getElementById('slug');
        const slugDisplay = document.getElementById('slug-display');

        function toSlug(val) {
            return val.toLowerCase()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-+|-+$/g, '');
        }

        nameInput.addEventListener('input', function () {
            if (slugInput.dataset.manual) return;
            const s = toSlug(this.value);
            slugInput.value = s;
            slugDisplay.textContent = s || 'your-school';
        });

        slugInput.addEventListener('input', function () {
            this.dataset.manual = '1';
            slugDisplay.textContent = this.value || 'your-school';
        });
    </script>
    <?php require __DIR__ . '/partials/layout-end.php'; ?>
</body>
</html>
