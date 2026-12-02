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
        nav {
            background: #1e293b;
            border-bottom: 1px solid #334155;
            padding: 0 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 60px;
        }
        nav .brand { color: #087A48; font-weight: 700; font-size: 16px; }
        nav a { color: #94a3b8; text-decoration: none; font-size: 14px; }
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
        button {
            padding: 11px 24px;
            background: #087A48;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: background .2s;
        }
        button:hover { background: #065f38; }
        .back { color: #94a3b8; text-decoration: none; font-size: 14px; margin-left: 16px; }
        .error {
            background: #450a0a;
            border: 1px solid #7f1d1d;
            color: #fca5a5;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 20px;
        }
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

        <div class="card">
            <form method="POST" action="/super-admin/tenants/create">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\E2060\Middleware\CsrfMiddleware::token()) ?>">

                <div class="section-title">School Details</div>

                <label for="name">School name</label>
                <input type="text" id="name" name="name" required placeholder="Greenfield Academy" autofocus>

                <label for="slug">URL slug</label>
                <input type="text" id="slug" name="slug" required maxlength="59" placeholder="greenfield-academy"
                       pattern="[a-zA-Z0-9\-]+" title="Lowercase letters, numbers and hyphens only">
                <p class="hint">Used in the URL: <strong>greenfield-academy</strong>.yoursaas.com</p>

                <div class="section-title">School Administrator Login</div>

                <label for="admin_name">Administrator full name</label>
                <input type="text" id="admin_name" name="admin_name" required maxlength="200" placeholder="Jane Wanjiku">

                <label for="admin_email">Administrator login email</label>
                <input type="email" id="admin_email" name="admin_email" required maxlength="255" placeholder="admin@greenfield.ac.ke">
                <p class="hint">A unique temporary password will be shown once after school creation. The administrator must change it at first login.</p>

                <label for="phone">School phone (optional)</label>
                <input type="tel" id="phone" name="phone" maxlength="40" placeholder="+254 700 000 000">

                <label for="plan">Plan</label>
                <select id="plan" name="plan">
                    <?php foreach ($plans ?? [] as $plan): ?>
                        <option value="<?= htmlspecialchars($plan['code'], ENT_QUOTES, 'UTF-8') ?>" <?= $plan['code'] === 'free_trial' ? 'selected' : '' ?>><?= htmlspecialchars($plan['name'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>

                <div class="section-title">Database Connection</div>

                <label for="db_host">Database host</label>
                <input type="text" id="db_host" name="db_host" value="localhost">

                <label for="db_username">Database username</label>
                <input type="text" id="db_username" name="db_username" value="root">

                <label for="db_password">Database password</label>
                <input type="password" id="db_password" name="db_password" placeholder="Leave blank if no password">

                <div style="display:flex;align-items:center;margin-top:8px">
                    <button type="submit">Create School</button>
                    <a href="/super-admin/tenants" class="back">← Back to list</a>
                </div>
            </form>
        </div>
    </div>
    </div>

    <script>
        // Auto-generate slug from school name
        document.getElementById('name').addEventListener('input', function() {
            const slugField = document.getElementById('slug');
            if (slugField.dataset.manual) return;
            slugField.value = this.value
                .toLowerCase()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-+|-+$/g, '');
        });
        document.getElementById('slug').addEventListener('input', function() {
            this.dataset.manual = '1';
        });
    </script>
    <?php require __DIR__ . '/partials/layout-end.php'; ?>
</body>
</html>
