<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'EBAS Platform') ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #0f172a;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .wrap { width: 100%; max-width: 440px; }
        .card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 12px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,.5);
        }
        .logo { text-align: center; margin-bottom: 32px; }
        .logo img {
            display: block; width: 100%; max-width: 280px; max-height: 100px;
            object-fit: contain; margin: 0 auto 14px; background: #fff; border-radius: 8px;
        }
        .logo p { color: #64748b; font-size: 13px; margin-top: 4px; }
        label { display: block; color: #94a3b8; font-size: 13px; font-weight: 500; margin-bottom: 6px; }
        input {
            width: 100%; padding: 10px 14px; background: #0f172a; border: 1px solid #334155;
            border-radius: 8px; color: #e2e8f0; font-size: 14px; margin-bottom: 16px;
            outline: none; transition: border-color .2s;
        }
        input:focus { border-color: #087A48; }
        button[type=submit] {
            width: 100%; padding: 11px; background: #087A48; color: #fff; border: none;
            border-radius: 8px; font-size: 15px; font-weight: 600; cursor: pointer; transition: background .2s;
        }
        button[type=submit]:hover { background: #065f38; }
        .error {
            background: #450a0a; border: 1px solid #7f1d1d; color: #fca5a5;
            padding: 10px 14px; border-radius: 8px; font-size: 13px; margin-bottom: 16px;
        }
        /* Demo panel */
        .demo-panel {
            margin-top: 1rem; background: #0f2318; border: 1px solid #1a4731;
            border-radius: 10px; padding: 14px; font-size: 12px; color: #86efac;
        }
        .demo-panel h3 { font-size: 12px; font-weight: 700; color: #4ade80; margin-bottom: 8px; display: flex; align-items: center; gap: 5px; }
        .demo-panel table { width: 100%; border-collapse: collapse; }
        .demo-panel th { text-align: left; padding: 3px 6px; color: #4ade80; font-weight: 600; border-bottom: 1px solid #1a4731; }
        .demo-row { cursor: pointer; border-radius: 4px; }
        .demo-row:hover { background: #1a4731; }
        .demo-row td { padding: 4px 6px; font-family: monospace; font-size: 11.5px; }
        .badge { border-radius: 4px; padding: 1px 6px; font-size: 10px; font-weight: 700; }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="card">
            <div class="logo">
                <img src="<?= app_path('/assets/images/ebas-softwares-logo.jpg') ?>" alt="EBAS SOFTWARES — Innovative Solutions for a Smarter Tomorrow">
                <p>Platform Administration</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="<?= app_path('/super-admin/login') ?>" id="saLoginForm">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\E2060\Middleware\CsrfMiddleware::token()) ?>">
                <label for="email">Email address</label>
                <input type="email" id="email" name="email" required autofocus placeholder="superadmin@ebassoft.com">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required placeholder="••••••••">
                <button type="submit">Sign in to Platform</button>
            </form>
        </div>

        <?php if (($_ENV['APP_ENV'] ?? '') === 'development'): ?>
        <!-- Development seed credentials -->
        <div class="demo-panel">
            <h3>
                <svg style="width:13px;height:13px;flex-shrink:0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Fresh-install default (if unchanged) — click to fill the form
            </h3>
            <table>
                <thead>
                    <tr>
                        <th>Role</th>
                        <th>Email</th>
                        <th>Password</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="demo-row" data-email="superadmin@ebassoft.com" data-pw="Admin@2024">
                        <td><span class="badge" style="background:#087A48;color:#fff;">Super Admin</span></td>
                        <td>superadmin@ebassoft.com</td>
                        <td>Admin@2024</td>
                    </tr>
                </tbody>
            </table>
            <p style="margin-top:7px;color:#4b7a5a;font-size:11px;">
                This portal manages all schools on the platform. For school-level logins go to
                <a href="<?= app_path('/login') ?>" style="color:#4ade80;">School Login →</a>
            </p>
        </div>
        <?php endif; ?>
    </div>

    <script>
        document.querySelectorAll('.demo-row').forEach(function(row) {
            row.addEventListener('click', function() {
                document.getElementById('email').value = this.dataset.email;
                document.getElementById('password').value = this.dataset.pw;
            });
        });
    </script>
</body>
</html>
