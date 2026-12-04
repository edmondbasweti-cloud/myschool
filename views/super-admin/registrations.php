<?php
$h = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$formatKes = static function ($amount): string {
    $value = (float)$amount;
    return 'KES ' . number_format($value, abs($value - round($value)) < 0.00001 ? 0 : 2);
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $h($title ?? 'School Registrations') ?></title>
    <?php require __DIR__ . '/partials/layout-styles.php'; ?>
    <style>
        .registration-page{margin:0 auto;max-width:1200px;padding:30px 32px 48px}
        .registration-heading{margin-bottom:22px}.registration-heading h1{font-size:25px;margin:0 0 5px}
        .registration-heading p{color:#718078;margin:0}
        .registration-notice{border-radius:9px;margin:0 0 16px;padding:13px 16px}
        .registration-success{background:#eaf6ed;border:1px solid #cae8d2;color:#17653a}
        .registration-error{background:#fff0ef;border:1px solid #f4cfcc;color:#9c241b}
        .credential-box{background:#f2fbf5;border:1px solid #a9d8b8;border-radius:10px;margin-bottom:18px;padding:16px}
        .credential-box strong{color:#075d39}.credential-box code{background:#fff;border:1px solid #d7e8dc;border-radius:5px;font-size:15px;padding:4px 7px}
        .registration-list{display:grid;gap:14px}
        .registration-card{background:#fff;border:1px solid #e4ebe6;border-radius:11px;padding:18px}
        .registration-card h2{font-size:16px;margin:0 0 4px}.registration-card time{color:#718078;font-size:12px}
        .registration-details{display:grid;gap:10px 22px;grid-template-columns:repeat(3,minmax(0,1fr));margin:15px 0}
        .detail-label{color:#718078;display:block;font-size:10px;font-weight:750;letter-spacing:.06em;text-transform:uppercase}
        .detail-value{display:block;font-size:13px;margin-top:3px;overflow-wrap:anywhere}
        .registration-actions{display:flex;gap:9px}
        .registration-actions form{margin:0}
        .registration-button{border:0;border-radius:7px;cursor:pointer;font-size:12px;font-weight:750;min-height:37px;padding:0 14px}
        .registration-button:disabled{cursor:wait;opacity:.72}
        .approve-button{background:#087a48;color:#fff}.reject-button{background:#fff0ef;color:#a12c23}
        .empty-registrations{background:#fff;border:1px dashed #cbd9ce;border-radius:11px;color:#718078;padding:38px;text-align:center}
        .approval-progress-dialog{border:0;border-radius:16px;box-shadow:0 24px 80px rgba(16,44,28,.3);color:#20342a;max-width:none;padding:0;width:min(440px,calc(100vw - 30px))}
        .approval-progress-dialog::backdrop{background:rgba(11,30,22,.58);backdrop-filter:blur(3px)}
        .approval-progress-content{padding:27px}
        .approval-progress-heading{align-items:center;display:flex;gap:13px;margin-bottom:18px}
        .approval-spinner{animation:approval-spin .9s linear infinite;border:3px solid #dcebe1;border-radius:50%;border-top-color:#087a48;flex:0 0 34px;height:34px;width:34px}
        .approval-progress-kicker{color:#087a48;font-size:10px;font-weight:800;letter-spacing:.1em;text-transform:uppercase}
        .approval-progress-dialog h2{font-size:20px;letter-spacing:-.02em;margin:3px 0 0}
        .approval-progress-description{color:#64756b;font-size:13px;line-height:1.55;margin:0 0 17px}
        .approval-progress-track{background:#e8f0eb;border-radius:999px;height:10px;overflow:hidden}
        .approval-progress-track span{animation:approval-progress 1.8s ease-in-out infinite;background:linear-gradient(90deg,#087a48,#34a86c);border-radius:inherit;display:block;height:100%;width:38%}
        .approval-elapsed{align-items:center;color:#718078;display:flex;font-size:11px;justify-content:space-between;margin-top:12px}
        .approval-elapsed strong{color:#20342a;font-size:12px}
        .approval-progress-note{border-top:1px solid #e8eee9;color:#718078;font-size:11px;line-height:1.5;margin:17px 0 0;padding-top:13px}
        @keyframes approval-spin{to{transform:rotate(360deg)}}
        @keyframes approval-progress{0%{transform:translateX(-110%)}100%{transform:translateX(280%)}}
        @media(prefers-reduced-motion:reduce){.approval-spinner,.approval-progress-track span{animation:none}.approval-progress-track span{transform:none;width:100%}}
        @media(max-width:750px){.registration-page{padding:22px 15px}.registration-details{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:480px){.registration-details{grid-template-columns:1fr}.registration-actions{flex-direction:column}.registration-button{width:100%}}
    </style>
</head>
<body>
<?php require __DIR__ . '/partials/layout-start.php'; ?>
<main class="registration-page">
    <section class="registration-heading">
        <div class="eyebrow">School onboarding</div>
        <h1>Registration requests</h1>
        <p>Review every public school request before provisioning. Approved schools receive a unique tenant ID and use the shared platform database.</p>
        <p>Shareable public form: <a href="/register-school" target="_blank" rel="noopener">/register-school</a></p>
    </section>
    <?php if (!empty($success)): ?><div class="registration-notice registration-success" role="status"><?= $h($success) ?></div><?php endif; ?>
    <?php if (!empty($error)): ?><div class="registration-notice registration-error" role="alert"><?= $h($error) ?></div><?php endif; ?>
    <?php if (!empty($credential)): ?>
        <section class="credential-box" aria-label="Temporary administrator credentials">
            <strong>One-time administrator credentials — copy and deliver securely.</strong>
            <div><?= $h($credential['school'] ?? '') ?> · <?= $h($credential['email'] ?? '') ?></div>
            <p>Temporary password: <code><?= $h($credential['password'] ?? '') ?></code></p>
            <div>The administrator must change this password at first login. This password will not be shown again.</div>
        </section>
    <?php endif; ?>
    <section class="registration-list" aria-label="Pending registrations">
        <?php if (empty($requests)): ?>
            <div class="empty-registrations">There are no pending school registrations.</div>
        <?php else: foreach ($requests as $request): ?>
            <article class="registration-card">
                <h2><?= $h($request['school_name']) ?></h2>
                <time datetime="<?= $h($request['created_at']) ?>">Submitted <?= $h(date('M j, Y H:i', strtotime((string)$request['created_at']))) ?></time>
                <div class="registration-details">
                    <div><span class="detail-label">Requested URL</span><span class="detail-value"><?= $h($request['slug']) ?></span></div>
                    <div><span class="detail-label">School administrator</span><span class="detail-value"><?= $h($request['admin_name']) ?></span></div>
                    <div><span class="detail-label">Login email</span><span class="detail-value"><?= $h($request['admin_email']) ?></span></div>
                    <div><span class="detail-label">Students</span><span class="detail-value"><?= isset($request['student_count']) ? number_format((int)$request['student_count']) : 'Not provided' ?></span></div>
                    <div><span class="detail-label">Teachers</span><span class="detail-value"><?= isset($request['teacher_count']) ? number_format((int)$request['teacher_count']) : 'Not provided' ?></span></div>
                    <div><span class="detail-label">School location</span><span class="detail-value"><?= $h(($request['school_location'] ?? '') !== '' ? $request['school_location'] : 'Not provided') ?></span></div>
                    <div><span class="detail-label">School contact person</span><span class="detail-value"><?= $h(($request['contact_person'] ?? '') !== '' ? $request['contact_person'] : 'Not provided') ?></span></div>
                    <div><span class="detail-label">School contact phone</span><span class="detail-value"><?= $h(($request['contact_phone'] ?? '') !== '' ? $request['contact_phone'] : 'Not provided') ?></span></div>
                    <div><span class="detail-label">Selected plan</span><span class="detail-value"><?= $h($request['plan_name']) ?></span></div>
                </div>
                <div class="registration-actions">
                    <form method="post" action="/super-admin/registrations/approve" data-registration-approve data-school-name="<?= $h($request['school_name']) ?>" onsubmit="return confirm('Approve and provision this school now?')">
                        <input type="hidden" name="csrf_token" value="<?= $h(\E2060\Middleware\CsrfMiddleware::token()) ?>">
                        <input type="hidden" name="request_id" value="<?= (int)$request['id'] ?>">
                        <button class="registration-button approve-button" type="submit">Approve &amp; create school</button>
                    </form>
                    <form method="post" action="/super-admin/registrations/reject" onsubmit="return confirm('Reject this registration? No school tenant or administrator account will be created.')">
                        <input type="hidden" name="csrf_token" value="<?= $h(\E2060\Middleware\CsrfMiddleware::token()) ?>">
                        <input type="hidden" name="request_id" value="<?= (int)$request['id'] ?>">
                        <button class="registration-button reject-button" type="submit">Reject</button>
                    </form>
                </div>
            </article>
        <?php endforeach; endif; ?>
    </section>
</main>
<dialog class="approval-progress-dialog" id="approval-progress-dialog" aria-labelledby="approval-progress-title" aria-describedby="approval-progress-description">
    <div class="approval-progress-content">
        <div class="approval-progress-heading">
            <span class="approval-spinner" aria-hidden="true"></span>
            <div>
                <div class="approval-progress-kicker">School provisioning</div>
                <h2 id="approval-progress-title">Creating the school</h2>
            </div>
        </div>
        <p class="approval-progress-description" id="approval-progress-description">Setting up <strong id="approval-school-name">your school</strong>, assigning its unique tenant ID, and preparing its records in the shared database.</p>
        <div class="approval-progress-track" role="progressbar" aria-label="School setup progress" aria-valuetext="School setup is in progress"><span></span></div>
        <div class="approval-elapsed"><span>Time elapsed</span><strong id="approval-elapsed" aria-live="polite" aria-atomic="true">0 seconds</strong></div>
        <p class="approval-progress-note">Please keep this page open. The approval button is disabled while setup runs.</p>
    </div>
</dialog>
<script>
    (function () {
        const dialog = document.getElementById('approval-progress-dialog');
        const schoolName = document.getElementById('approval-school-name');
        const elapsed = document.getElementById('approval-elapsed');
        if (!dialog || !schoolName || !elapsed || typeof dialog.showModal !== 'function') return;

        let elapsedTimer = null;
        document.addEventListener('submit', function (event) {
            const form = event.target.closest('form[data-registration-approve]');
            if (!form || event.defaultPrevented || form.dataset.submitting === 'true') return;

            form.dataset.submitting = 'true';
            const button = form.querySelector('button[type="submit"]');
            if (button) {
                button.disabled = true;
                button.textContent = 'Approving...';
                button.setAttribute('aria-busy', 'true');
            }

            schoolName.textContent = form.dataset.schoolName || 'your school';
            dialog.showModal();

            const startedAt = Date.now();
            const updateElapsed = function () {
                const seconds = Math.floor((Date.now() - startedAt) / 1000);
                elapsed.textContent = seconds + (seconds === 1 ? ' second' : ' seconds');
            };
            updateElapsed();
            elapsedTimer = window.setInterval(updateElapsed, 1000);
        });

        window.addEventListener('pagehide', function () {
            if (elapsedTimer !== null) window.clearInterval(elapsedTimer);
        }, {once: true});
        dialog.addEventListener('cancel', function (event) {
            event.preventDefault();
        });
    }());
</script>
<?php require __DIR__ . '/partials/layout-end.php'; ?>
</body>
</html>
