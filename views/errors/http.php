<?php
$safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
$safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
$safeHelpText = htmlspecialchars($helpText, ENT_QUOTES, 'UTF-8');
$schoolName = htmlspecialchars((string)($_ENV['SCHOOL_NAME'] ?? $_ENV['APP_NAME'] ?? 'EBAS SOFTWARES'), ENT_QUOTES, 'UTF-8');
$primaryActionPath = is_string($primaryAction) && str_starts_with($primaryAction, '/') && !str_starts_with($primaryAction, '//')
    ? app_path($primaryAction)
    : $primaryAction;
$safePrimaryAction = is_string($primaryActionPath) ? htmlspecialchars($primaryActionPath, ENT_QUOTES, 'UTF-8') : null;
$safePrimaryLabel = is_string($primaryLabel) ? htmlspecialchars($primaryLabel, ENT_QUOTES, 'UTF-8') : null;
$logoPath = htmlspecialchars(app_path('/assets/images/ebas-softwares-logo.png'), ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#087a48">
    <title><?= (int)$status ?> · <?= $safeTitle ?> · <?= $schoolName ?></title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:grid;place-items:center;padding:16px;background:linear-gradient(145deg,#f3f8f5,#e8f1ec);font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:#20352b}
        .error-card{width:min(100%,440px);padding:24px;background:#fff;border:1px solid #dbe8df;border-radius:20px;box-shadow:0 18px 48px #183d2a12;text-align:center}
        .brand{display:flex;flex-direction:column;align-items:center;gap:6px;margin-bottom:16px;color:#087a48;font-weight:750;font-size:.88rem}
        .brand-logo{display:block;width:min(100%,220px);max-height:72px;object-fit:contain;background:#fff;border-radius:8px}
        .error-card .code{margin:0;color:#087a48;font-size:clamp(3.5rem,15vw,5rem);line-height:.9;letter-spacing:-.07em;font-weight:800}
        .error-card h1{margin:14px 0 7px;font-size:clamp(1.3rem,4vw,1.65rem);letter-spacing:-.03em}
        .error-card p{max-width:360px;margin:0 auto;color:#607168;line-height:1.5}
        .actions{display:flex;justify-content:center;flex-wrap:wrap;gap:9px;margin-top:20px}
        .button{display:inline-flex;min-height:42px;align-items:center;justify-content:center;padding:0 16px;border:1px solid #d5e2d9;border-radius:10px;color:#315343;font-weight:650;text-decoration:none}
        .button.primary{border-color:#087a48;background:#087a48;color:#fff}
        .button:hover{filter:brightness(.96)}
        .help{margin-top:18px!important;font-size:.8rem;color:#87958d!important}
        @media(max-width:420px){body{padding:12px}.error-card{padding:20px;border-radius:16px}.actions{gap:8px}.button{flex:1 1 auto;padding:0 12px}}
    </style>
</head>
<body>
    <main class="error-card">
        <div class="brand">
        <img class="brand-logo" src="<?= $logoPath ?>" alt="EBAS SOFTWARES — Innovative Solutions for a Smarter Tomorrow">
            <span><?= $schoolName ?></span>
        </div>
        <p class="code" aria-label="Error <?= (int)$status ?>"><?= (int)$status ?></p>
        <h1><?= $safeTitle ?></h1>
        <p><?= $safeMessage ?></p>
        <div class="actions">
            <?php if ($safePrimaryAction !== null && $safePrimaryLabel !== null): ?>
                <a class="button primary" href="<?= $safePrimaryAction ?>"><?= $safePrimaryLabel ?></a>
            <?php endif; ?>
            <a class="button" href="javascript:history.back()">Go back</a>
        </div>
        <p class="help"><?= $safeHelpText ?></p>
    </main>
</body>
</html>
