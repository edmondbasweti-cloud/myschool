<?php
$h = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$profile = $profile ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $h($title ?? 'My Profile — EBAS Platform') ?></title>
    <?php require __DIR__ . '/partials/layout-styles.php'; ?>
    <style>
        .profile-page{max-width:900px}.page-heading{margin-bottom:22px}.page-heading h1{font-size:26px;margin:5px 0}.page-heading p{color:var(--platform-muted);margin:0}
        .profile-card{background:#fff;border:1px solid var(--platform-line);border-radius:12px;margin:16px 0;overflow:hidden}.profile-card-head{border-bottom:1px solid #edf1ee;padding:18px 20px}.profile-card-head h2{font-size:16px;margin:0}.profile-card-head p{color:var(--platform-muted);font-size:12px;margin:5px 0 0}
        .profile-grid{display:grid;gap:15px 18px;grid-template-columns:repeat(2,minmax(0,1fr));padding:20px}.field{min-width:0}.field-wide{grid-column:1/-1}.field label{color:#42574a;display:block;font-size:12px;font-weight:700;margin-bottom:6px}.field input{border:1px solid #d3dfd6;border-radius:7px;font:inherit;font-size:13px;padding:10px 11px;width:100%}.field small{color:#718078;display:block;font-size:11px;margin-top:5px}
        .profile-actions{display:flex;justify-content:flex-end;padding:0 20px 20px}.save-button{background:#087a48;border:0;border-radius:7px;color:#fff;cursor:pointer;font-size:13px;font-weight:750;padding:11px 17px}.save-button:hover{background:#075d39}.profile-note{background:#f3f8f4;border:1px solid #dfebe2;border-radius:8px;color:#607267;font-size:12px;line-height:1.55;margin-bottom:16px;padding:12px 14px}
        @media(max-width:620px){.profile-grid{grid-template-columns:1fr;padding:16px}.field-wide{grid-column:auto}.profile-actions{padding:0 16px 16px}.save-button{width:100%}}
    </style>
</head>
<body>
<?php require __DIR__ . '/partials/layout-start.php'; ?>
<div class="platform-content-area">
    <main class="profile-page">
        <header class="page-heading">
            <div class="eyebrow">Platform administrator</div>
            <h1>My profile</h1>
            <p>Update your platform account name, sign-in email, or password.</p>
        </header>

        <?php if (!empty($success)): ?><div class="notice notice-success" role="status"><?= $h($success) ?></div><?php endif; ?>
        <?php if (!empty($error)): ?><div class="notice notice-error" role="alert"><?= $h($error) ?></div><?php endif; ?>
        <div class="profile-note">Enter your current password to confirm profile changes. Leave both new-password fields blank if you are not changing your password.</div>

        <form method="POST" action="/super-admin/profile" autocomplete="on">
            <input type="hidden" name="csrf_token" value="<?= $h(\E2060\Middleware\CsrfMiddleware::token()) ?>">
            <section class="profile-card">
                <header class="profile-card-head">
                    <h2>Account details</h2>
                    <p>Your email address is also your platform sign-in username.</p>
                </header>
                <div class="profile-grid">
                    <div class="field">
                        <label for="full_name">Full name</label>
                        <input id="full_name" name="full_name" maxlength="255" value="<?= $h($profile['full_name'] ?? '') ?>" required>
                    </div>
                    <div class="field">
                        <label for="email">Email address</label>
                        <input id="email" name="email" type="email" maxlength="254" autocomplete="username" value="<?= $h($profile['email'] ?? '') ?>" required>
                    </div>
                </div>
            </section>

            <section class="profile-card">
                <header class="profile-card-head">
                    <h2>Confirm and update password</h2>
                    <p>New passwords must be between 8 and 128 characters.</p>
                </header>
                <div class="profile-grid">
                    <div class="field field-wide">
                        <label for="current_password">Current password</label>
                        <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                    </div>
                    <div class="field">
                        <label for="new_password">New password (optional)</label>
                        <input id="new_password" name="new_password" type="password" autocomplete="new-password" minlength="8" maxlength="128">
                    </div>
                    <div class="field">
                        <label for="new_password_confirmation">Confirm new password</label>
                        <input id="new_password_confirmation" name="new_password_confirmation" type="password" autocomplete="new-password" minlength="8" maxlength="128">
                    </div>
                </div>
            </section>
            <div class="profile-actions">
                <button class="save-button" type="submit">Save profile</button>
            </div>
        </form>
    </main>
</div>
<?php require __DIR__ . '/partials/layout-end.php'; ?>
</body>
</html>
