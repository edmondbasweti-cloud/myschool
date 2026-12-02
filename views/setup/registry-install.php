<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Install Platform Tables') ?></title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 20px; background: #f1f5f9; color: #172033; font: 16px -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
        main { width: min(100%, 620px); background: white; border: 1px solid #dbe3eb; border-radius: 12px; padding: 28px; box-shadow: 0 10px 28px rgba(15, 23, 42, .08); }
        h1 { margin-top: 0; font-size: 24px; } p { line-height: 1.55; }
        .warning { padding: 14px; border-radius: 8px; background: #fff7ed; color: #9a3412; }
        .success, .error { padding: 12px 14px; border-radius: 8px; margin: 16px 0; }
        .success { background: #ecfdf5; color: #166534; } .error { background: #fef2f2; color: #991b1b; }
        label { display: flex; gap: 10px; align-items: flex-start; margin: 20px 0; }
        button { padding: 11px 16px; border: 0; border-radius: 7px; color: #fff; background: #087a48; font-weight: 700; cursor: pointer; }
        button:hover { background: #065f38; } a { color: #087a48; }
        a.button { display: inline-block; padding: 11px 16px; border-radius: 7px; background: #087a48; color: #fff; font-weight: 700; text-decoration: none; }
    </style>
</head>
<body>
<main>
    <h1>Install multitenant platform tables</h1>
    <p>This local setup tool creates the registry database <strong><?= htmlspecialchars($database) ?></strong>, then installs tenant, analytics, and billing tables. It is safe to rerun for missing tables.</p>
    <div class="warning"><strong>Before continuing:</strong> MySQL must be running, and the registry database user in your <code>.env</code> must have permission to create databases and tables. The installer also adds the default platform administrator account; change its seeded password immediately after setup.</div>
    <?php if (!empty($success)): ?>
        <div class="success"><?= htmlspecialchars($success) ?></div>
        <p>Sign in with the seeded administrator account:</p>
        <p><strong>Email:</strong> superadmin@ebassoft.com<br><strong>Password:</strong> Admin@2024</p>
        <p class="warning">Change the default password before using this system beyond local development.</p>
        <p><a class="button" href="/super-admin/login">Continue to Super Admin login</a></p>
    <?php endif; ?>
    <?php if (!empty($error)): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if (empty($success)): ?>
    <form method="POST" action="/setup/registry">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\E2060\Middleware\CsrfMiddleware::token()) ?>">
        <label>
            <input type="checkbox" name="confirm_install" value="yes" required>
            <span>I understand this will create or update platform tables in the configured registry database.</span>
        </label>
        <button type="submit">Install registry tables</button>
    </form>
    <?php endif; ?>
    <p><a href="/login">Return to school login</a></p>
</main>
</body>
</html>
