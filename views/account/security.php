<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$e = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>
<style>
.account-security{width:100%;max-width:760px;margin:0 auto;color:#20392b}.account-security h1{margin:0;color:#087a48;font-size:1.45rem}.account-security-intro{margin:.35rem 0 1.1rem;color:#718078;font-size:.88rem}.account-security-card{margin-bottom:.8rem;padding:clamp(1rem,4vw,1.5rem);background:#fff;border:1px solid #dfe9e2;border-radius:12px;box-shadow:0 4px 18px rgba(20,60,39,.05)}.account-security-card h2{margin:0 0 .35rem;font-size:1rem}.account-security-card p{margin:0 0 1rem;color:#738078;font-size:.82rem;line-height:1.5}.account-security-form{display:grid;gap:.85rem}.account-security-form label{display:grid;gap:.35rem;font-size:.78rem;font-weight:700;color:#41574a}.account-security-form input{width:100%;min-height:44px;padding:.65rem .75rem;border:1px solid #d5e1d9;border-radius:8px;background:#fff;color:#20392b}.account-security-form input:focus{outline:3px solid #d8f0e2;border-color:#087a48}.account-security-submit{min-height:44px;padding:.65rem 1rem;border:0;border-radius:8px;background:#087a48;color:#fff;font-weight:750;cursor:pointer}.account-security-alert{margin:0 0 .9rem;padding:.75rem .9rem;border-radius:8px;font-size:.84rem}.account-security-alert.success{background:#eaf7ef;color:#17683d}.account-security-alert.error{background:#fff0ef;color:#a12c23}.account-photo-row{display:flex;align-items:center;gap:1rem;flex-wrap:wrap}.account-photo-preview{width:80px;height:80px;border-radius:50%;border:2px solid #d9e9df;object-fit:cover;background:#edf6f0}.account-photo-form{display:grid;gap:.7rem;flex:1;min-width:min(100%,250px)}.account-photo-form input[type=file]{padding:.55rem;background:#f8fbf9}
</style>
<div class="page-wrap"><div class="page-content"><main class="account-security">
    <h1>Account security</h1>
    <p class="account-security-intro">Manage your profile photo and password for <?= $e(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?>.</p>
    <?php if (!empty($user['must_change_password'])): ?><div class="account-security-alert error" role="alert">You are using a temporary password. Change it before continuing to your school account.</div><?php endif; ?>
    <?php if (is_array($message ?? null)): ?><div class="account-security-alert <?= ($message['type'] ?? '') === 'success' ? 'success' : 'error' ?>" role="status"><?= $e($message['text'] ?? '') ?></div><?php endif; ?>
    <section class="account-security-card">
        <h2>Profile picture</h2>
        <p>Your photo appears on your portal profile.</p>
        <div class="account-photo-row">
            <?php if (!empty($profilePhoto)): ?>
                <img class="account-photo-preview" src="<?= $e($profilePhoto) ?>" alt="Your current profile picture">
            <?php else: ?>
                <div class="account-photo-preview" style="display:grid;place-items:center;color:#087a48;font-weight:800;font-size:1.35rem;"><?= $e(strtoupper(substr((string)($user['first_name'] ?? 'U'), 0, 1) . substr((string)($user['last_name'] ?? ''), 0, 1))) ?></div>
            <?php endif; ?>
            <form class="account-photo-form" method="post" action="<?= app_path('/account/photo') ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token'] ?? '') ?>">
                <label>Choose a JPG, PNG, or WebP image (up to 3 MB)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required></label>
                <button class="account-security-submit" type="submit">Save profile picture</button>
            </form>
        </div>
    </section>
    <section class="account-security-card">
        <h2>Change password</h2>
        <p>Enter your current password, then choose a new password between 8 and 128 characters.</p>
        <form class="account-security-form" method="post" action="/account/password" autocomplete="on">
            <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token'] ?? '') ?>">
            <label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
            <label>New password<input type="password" name="new_password" autocomplete="new-password" minlength="8" maxlength="128" required></label>
            <label>Confirm new password<input type="password" name="new_password_confirmation" autocomplete="new-password" minlength="8" maxlength="128" required></label>
            <button class="account-security-submit" type="submit">Update password</button>
        </form>
    </section>
</main></div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
