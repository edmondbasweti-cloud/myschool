<?php
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$csrfToken = $escape((string)($_SESSION['csrf_token'] ?? ''));
$feedback = '';
foreach ([
    ['message' => $error ?? '', 'color' => '#b91c1c', 'background' => '#fef2f2'],
    ['message' => $success ?? '', 'color' => '#087A48', 'background' => '#f0fdf4'],
] as $notice) {
    if ($notice['message'] !== '') {
        $feedback .= '<p role="status" style="padding:.8rem;border-left:4px solid ' . $notice['color']
            . ';background:' . $notice['background'] . ';color:' . $notice['color'] . ';border-radius:.4rem;">'
            . $escape((string)$notice['message']) . '</p>';
    }
}

$content = '
<main style="min-height:100vh;display:grid;place-items:center;padding:1rem;background:#f7faf8;">
    <section style="width:min(27rem,100%);padding:1.5rem;border:1px solid #d5e5dc;border-radius:1rem;background:#fff;box-shadow:0 12px 32px rgb(8 122 72 / 10%);">
        <img src="/assets/images/ebas-softwares-logo.jpg" alt="EBAS SOFTWARES" width="1043" height="377" fetchpriority="high" decoding="async" style="display:block;width:min(17rem,100%);max-height:5rem;object-fit:contain;margin:0 auto 1.25rem;">
        <h1 style="margin:0 0 .5rem;color:#087A48;font-size:1.5rem;">Forgot your password?</h1>
        <p style="margin:0 0 1rem;color:#43564b;line-height:1.5;">Enter the email address registered to your account. If it can receive email, we will send a password reset link.</p>
        ' . $feedback . '
        <form method="post" action="/forgot-password" style="display:grid;gap:.8rem;">
            <input type="hidden" name="csrf_token" value="' . $csrfToken . '">
            <label for="reset-email" style="font-weight:600;color:#173326;">Email address</label>
            <input id="reset-email" name="email" type="email" autocomplete="email" maxlength="255" required style="width:100%;padding:.75rem;border:1px solid #9ca3af;border-radius:.5rem;">
            <button type="submit" style="padding:.75rem;border:0;border-radius:.5rem;background:#087A48;color:#fff;font-weight:700;cursor:pointer;">Send reset link</button>
        </form>
        <p style="margin:1rem 0 0;color:#43564b;font-size:.88rem;">Student accounts that sign in with an admission number still need a reachable email address on the account. If no email is linked, contact your school administrator.</p>
        <a href="/login" style="display:inline-block;margin-top:1rem;color:#087A48;font-weight:600;">Back to sign in</a>
    </section>
</main>';

$loadPageExportScript = false;
require BASE_PATH . '/views/layout/app.php';
