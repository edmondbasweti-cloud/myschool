<?php
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$csrfToken = $escape((string)($_SESSION['csrf_token'] ?? ''));
$tokenValue = $escape((string)($token ?? ''));
$errorMessage = trim((string)($error ?? ''));
$errorHtml = $errorMessage === ''
    ? ''
    : '<p role="alert" style="padding:.8rem;border-left:4px solid #b91c1c;background:#fef2f2;color:#b91c1c;border-radius:.4rem;">' . $escape($errorMessage) . '</p>';

$form = $tokenValue !== ''
    ? '<form method="post" action="/reset-password" style="display:grid;gap:.8rem;">
            <input type="hidden" name="csrf_token" value="' . $csrfToken . '">
            <input type="hidden" name="token" value="' . $tokenValue . '">
            <label for="new-password" style="font-weight:600;color:#173326;">New password</label>
            <input id="new-password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="128" required style="width:100%;padding:.75rem;border:1px solid #9ca3af;border-radius:.5rem;">
            <label for="confirm-password" style="font-weight:600;color:#173326;">Confirm new password</label>
            <input id="confirm-password" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" maxlength="128" required style="width:100%;padding:.75rem;border:1px solid #9ca3af;border-radius:.5rem;">
            <button type="submit" style="padding:.75rem;border:0;border-radius:.5rem;background:#087A48;color:#fff;font-weight:700;cursor:pointer;">Reset password</button>
        </form>'
    : '<p role="alert" style="padding:.8rem;border-left:4px solid #b91c1c;background:#fef2f2;color:#b91c1c;border-radius:.4rem;">This reset link is invalid or has expired. Request a new link.</p>
        <a href="/forgot-password" style="display:inline-block;margin-top:.75rem;color:#087A48;font-weight:600;">Request another reset link</a>';

$content = '
<main style="min-height:100vh;display:grid;place-items:center;padding:1rem;background:#f7faf8;">
    <section style="width:min(27rem,100%);padding:1.5rem;border:1px solid #d5e5dc;border-radius:1rem;background:#fff;box-shadow:0 12px 32px rgb(8 122 72 / 10%);">
        <img src="/assets/images/ebas-softwares-logo.jpg" alt="EBAS SOFTWARES" width="1043" height="377" fetchpriority="high" decoding="async" style="display:block;width:min(17rem,100%);max-height:5rem;object-fit:contain;margin:0 auto 1.25rem;">
        <h1 style="margin:0 0 .5rem;color:#087A48;font-size:1.5rem;">Reset your password</h1>
        ' . $errorHtml . $form . '
        <a href="/login" style="display:inline-block;margin-top:1rem;color:#087A48;font-weight:600;">Back to sign in</a>
    </section>
</main>';

$loadPageExportScript = false;
require BASE_PATH . '/views/layout/app.php';
