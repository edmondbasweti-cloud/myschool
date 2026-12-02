<?php
$printSchoolInfo = (new \E2060\Services\SchoolInformationService())->get();
$printSchoolInfo += [
    'name' => $_ENV['SCHOOL_NAME'] ?? $_ENV['APP_NAME'] ?? 'EBAS SOFTWARES',
    'code' => '', 'motto' => '', 'principal' => '', 'email' => '', 'phone' => '', 'address' => '',
];
$printLogo = trim((string)($_ENV['SCHOOL_LOGO_PATH'] ?? ''));
$printLogoUrl = str_starts_with(str_replace('\\', '/', $printLogo), 'public/')
    ? '/' . substr(str_replace('\\', '/', $printLogo), 7)
    : '';
$pwaPromptStartedAt = 0;
$pwaPromptWindowKey = '';
if (!empty($_SESSION['user_id']) && isset($_SESSION['pwa_login_at'])) {
    $pwaPromptStartedAt = (int)$_SESSION['pwa_login_at'];
    $pwaPromptWindowKey = 'login-' . $pwaPromptStartedAt;
} elseif (isset($_GET['logged_out']) && ctype_digit((string)$_GET['logged_out'])) {
    $pwaPromptStartedAt = (int)$_GET['logged_out'];
    $pwaPromptWindowKey = 'logout-' . $pwaPromptStartedAt;
}
$pwaPromptUntil = $pwaPromptStartedAt + 10;
$showPwaInstallPrompt = $pwaPromptStartedAt > 0
    && $pwaPromptStartedAt <= time()
    && time() < $pwaPromptUntil;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#087A48">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="EBAS">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <title><?= htmlspecialchars($title ?? $_ENV['APP_NAME'] ?? 'EBAS SOFTWARES', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="manifest" href="<?= app_path('/manifest.json') ?>">
    <link rel="apple-touch-icon" href="<?= app_path('/assets/images/icon-180.png') ?>">
    <link rel="stylesheet" href="<?= app_path('/css/pwa-install.css?v=2') ?>">
    <link rel="stylesheet" href="<?= app_path('/css/network-status.css?v=2') ?>">
    <style>
        /* Auth / standalone page styles (login etc.) */
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; }
        a { color: inherit; text-decoration: none; }
        button, input, select, textarea { font: inherit; }
        *, *::before, *::after { box-sizing: border-box; }

        .page-export-toolbar {
            display: flex;
            justify-content: flex-end;
            gap: .6rem;
            margin-bottom: 1rem;
        }
        .page-export-button {
            background: #087A48;
            color: #fff;
            border: 1px solid #087A48;
            border-radius: 6px;
            padding: .5rem .85rem;
            font-size: .82rem;
            font-weight: 600;
            cursor: pointer;
        }
        .page-export-button--secondary {
            background: #fff;
            color: #087A48;
        }
        .print-letterhead { display: none; }

        @media print {
            @page { margin: 18mm 12mm 14mm; }
            body { background: #fff !important; color: #000 !important; }
            .topnav, .sidebar, #sidebarOverlay, .menu-toggle, .page-export-toolbar {
                display: none !important;
            }
            .page-wrap {
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .page-content {
                width: 100% !important;
                max-width: none !important;
                padding: 0 !important;
            }
            .page-content table { max-width: 100% !important; }
            .page-content button,
            .page-content input[type="submit"],
            .page-content input[type="button"],
            .page-content .page-export-action-column {
                display: none !important;
            }
            .print-letterhead {
                display: table !important;
                width: 100%;
                border-bottom: 2px solid #087A48;
                margin: 0 0 14px;
                padding: 0 0 8px;
                color: #23332a;
                font-family: Arial, sans-serif;
            }
            .print-letterhead-name { color: #087A48; font-size: 18pt; font-weight: 700; }
            .print-letterhead-detail { color: #45534b; font-size: 8pt; margin-top: 2px; }
        }
    </style>
</head>
<body>
    <table class="print-letterhead" aria-hidden="true"><tr>
        <?php if ($printLogoUrl !== ''): ?><td style="width:70px;vertical-align:middle;"><img src="<?= htmlspecialchars($printLogoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="" style="max-width:58px;max-height:46px;"></td><?php endif; ?>
        <td style="vertical-align:middle;">
            <div class="print-letterhead-name"><?= htmlspecialchars($printSchoolInfo['name'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php foreach ([
                $printSchoolInfo['motto'],
                implode(' | ', array_filter(array_map('trim', ['School Code: ' . $printSchoolInfo['code'], 'Principal: ' . $printSchoolInfo['principal']]), static fn($value) => !in_array($value, ['School Code:', 'Principal:'], true))),
                $printSchoolInfo['address'],
                implode(' | ', array_filter([$printSchoolInfo['phone'], $printSchoolInfo['email']])),
            ] as $letterheadLine): if (trim($letterheadLine) !== ''): ?>
                <div class="print-letterhead-detail"><?= nl2br(htmlspecialchars($letterheadLine, ENT_QUOTES, 'UTF-8')) ?></div>
            <?php endif; endforeach; ?>
        </td>
    </tr></table>
    <?= $content ?? '' ?>
    <?php if ($showPwaInstallPrompt): ?>
    <aside id="pwa-install-banner" class="pwa-install" role="region" aria-label="Install EBAS SOFTWARES" data-show-until="<?= $pwaPromptUntil ?>" data-window-key="<?= htmlspecialchars($pwaPromptWindowKey, ENT_QUOTES, 'UTF-8') ?>" hidden>
        <img class="pwa-install__logo" src="<?= app_path('/assets/images/icon-180.png') ?>" alt="" width="48" height="48">
        <div class="pwa-install__message">
            <strong>Install EBAS SOFTWARES</strong>
            <span id="pwa-install-help" hidden></span>
        </div>
        <button id="pwa-install-action" class="pwa-install__action" type="button">Install app</button>
        <button id="pwa-install-dismiss" class="pwa-install__dismiss" type="button" aria-label="Dismiss install prompt">&times;</button>
    </aside>
    <?php endif; ?>
    <aside id="network-alert" class="network-alert" aria-live="assertive" hidden>
        <div class="network-alert__card" role="alertdialog" aria-modal="true" aria-labelledby="network-alert-title" aria-describedby="network-alert-message">
            <span id="network-alert-spinner" class="network-alert__spinner" aria-hidden="true" hidden></span>
            <h2 id="network-alert-title"></h2>
            <p id="network-alert-message"></p>
            <div class="network-alert__actions">
                <button id="network-alert-action" type="button"></button>
                <button id="network-alert-dismiss" type="button">Close</button>
            </div>
        </div>
    </aside>
    <script>window.csrfToken = '<?= $_SESSION['csrf_token'] ?? '' ?>';</script>
    <script src="<?= app_path('/js/page-export.js') ?>" defer></script>
    <script src="<?= app_path('/js/pwa-install.js?v=3') ?>" defer></script>
    <script src="<?= app_path('/js/network-status.js?v=2') ?>" defer></script>
</body>
</html>
