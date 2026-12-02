<?php
$tenants = $tenants ?? [];
$configuredDomains = 0;
$validCertificates = 0;
foreach ($tenants as $tenant) {
    if (!empty($tenant['domain'])) {
        $configuredDomains++;
        if (($tenant['certificate']['status'] ?? '') === 'valid') {
            $validCertificates++;
        }
    }
}
$domainsNeedingAttention = $configuredDomains - $validCertificates;
$statusLabels = [
    'not configured' => 'No hostname',
    'missing' => 'Certificate needed',
    'valid' => 'SSL active',
    'expired' => 'Certificate expired',
    'invalid' => 'Certificate invalid',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Domains & SSL') ?></title>
    <style>
        .domains-page { max-width: 1280px; }
        .domains-heading { margin-bottom: 18px; }
        .domains-eyebrow { color: var(--platform-green); font-size: 10px; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
        .domains-heading h1 { font-size: 26px; margin: 5px 0; }
        .domains-heading p { color: var(--platform-muted); line-height: 1.55; margin: 0; max-width: 850px; }
        .domain-summary { display: grid; gap: 12px; grid-template-columns: repeat(auto-fit,minmax(160px,1fr)); margin: 18px 0; }
        .domain-stat { background: #fff; border: 1px solid var(--platform-line); border-radius: 10px; padding: 15px 17px; }
        .domain-stat span { color: var(--platform-muted); display: block; font-size: 11px; }
        .domain-stat strong { color: var(--platform-ink); display: block; font-size: 23px; margin-top: 4px; }
        .domain-guide { background: #f0f7f2; border: 1px solid #dcebe0; border-radius: 10px; margin: 16px 0 20px; padding: 16px 19px; }
        .domain-guide h2 { color: var(--platform-ink); font-size: 14px; margin: 0 0 8px; }
        .domain-guide ol { color: #52665a; display: grid; gap: 5px; margin: 0; padding-left: 20px; }
        .domain-guide code { background: #e4efe7; border-radius: 4px; color: #214c32; padding: 2px 5px; overflow-wrap: anywhere; }
        .domain-empty { background: #fff; border: 1px dashed #cbd9ce; border-radius: 10px; color: var(--platform-muted); margin: 14px 0; padding: 20px; text-align: center; }
        .domain-card { align-items: center; background: #fff; border: 1px solid var(--platform-line); border-radius: 10px; display: grid; gap: 17px; grid-template-columns: minmax(150px,.8fr) minmax(270px,1.35fr) minmax(150px,.7fr); margin: 12px 0; padding: 16px; }
        .domain-school strong { color: var(--platform-ink); display: block; font-size: 13px; }
        .domain-school small,.domain-help,.domain-certificate small { color: var(--platform-muted); display: block; font-size: 11px; margin-top: 4px; overflow-wrap: anywhere; }
        .domain-form label { color: #42574a; display: block; font-size: 11px; font-weight: 700; margin-bottom: 5px; }
        .domain-form input { border: 1px solid #d3dfd6; border-radius: 7px; font: inherit; font-size: 12px; padding: 9px 10px; width: 100%; }
        .domain-help { line-height: 1.45; }
        .domain-form button { background: var(--platform-green); border: 0; border-radius: 7px; color: #fff; cursor: pointer; font-size: 11px; font-weight: 700; margin-top: 8px; padding: 8px 12px; }
        .domain-form button:hover { background: var(--platform-green-dark); }
        .domain-status { background: #edf4fb; border-radius: 999px; color: #285783; display: inline-block; font-size: 10px; font-weight: 800; padding: 5px 9px; }
        .domain-status.valid { background: #e9f6ed; color: #17653a; }
        .domain-status.expired,.domain-status.invalid { background: #fff0ef; color: #9c241b; }
        .domain-status.missing { background: #fff6dd; color: #8a5b00; }
        @media (max-width: 800px) { .domain-card { grid-template-columns: minmax(140px,.7fr) minmax(250px,1.3fr); } .domain-certificate { grid-column: 1 / -1; } }
        @media (max-width: 600px) { .domain-card { grid-template-columns: 1fr; } .domain-certificate { grid-column: auto; } }
    </style>
    <?php require __DIR__ . '/partials/layout-styles.php'; ?>
</head>
<body>
    <?php require __DIR__ . '/partials/layout-start.php'; ?>
    <div class="platform-content-area">
    <main class="domains-page">
        <header class="domains-heading">
            <div class="domains-eyebrow">School access &amp; encryption</div>
            <h1>Custom Domains &amp; SSL</h1>
            <p>Connect a school to its own web address and check whether HTTPS is ready. This page saves the hostname and reports certificate status; DNS changes and certificate issuance happen outside this screen.</p>
        </header>

        <?php if (!empty($success)): ?><div class="notice"><?= htmlspecialchars($success) ?></div><?php endif; ?>
        <?php if (!empty($error)): ?><div class="notice error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

        <section class="domain-summary" aria-label="Custom domain summary">
            <article class="domain-stat"><span>Schools</span><strong><?= number_format(count($tenants)) ?></strong></article>
            <article class="domain-stat"><span>Custom hostnames</span><strong><?= number_format($configuredDomains) ?></strong></article>
            <article class="domain-stat"><span>SSL active</span><strong><?= number_format($validCertificates) ?></strong></article>
            <article class="domain-stat"><span>Needs attention</span><strong><?= number_format($domainsNeedingAttention) ?></strong></article>
        </section>

        <section class="domain-guide">
            <h2>How to connect a school domain</h2>
            <ol>
                <li>Enter the school hostname below and save it.</li>
                <li>At the domain provider, point its DNS A/AAAA record to this platform's server.</li>
                <li>After DNS resolves, provision SSL on the server with <code>php scripts/provision-tenant-ssl.php &lt;school-slug&gt;</code>.</li>
            </ol>
        </section>

        <?php if ($tenants === []): ?>
            <div class="domain-empty">No schools are registered yet. Registered schools will appear here so you can assign hostnames.</div>
        <?php elseif ($configuredDomains === 0): ?>
            <div class="domain-empty">No custom hostnames are configured yet. All registered schools are listed below and ready for setup.</div>
        <?php endif; ?>

        <?php foreach ($tenants as $tenant): ?>
            <?php
            $status = (string)($tenant['certificate']['status'] ?? 'not configured');
            $statusClass = strtolower(str_replace(' ', '-', $status));
            $statusLabel = $statusLabels[$status] ?? ucfirst($status);
            ?>
            <section class="domain-card">
                <div class="domain-school">
                    <strong><?= htmlspecialchars($tenant['name']) ?></strong>
                    <small><?= htmlspecialchars($tenant['slug']) ?></small>
                </div>
                <form class="domain-form" method="POST" action="/super-admin/domains/update">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\E2060\Middleware\CsrfMiddleware::token()) ?>">
                    <input type="hidden" name="tenant_id" value="<?= (int)$tenant['id'] ?>">
                    <label for="domain-<?= (int)$tenant['id'] ?>">School hostname</label>
                    <input id="domain-<?= (int)$tenant['id'] ?>" type="text" name="domain" value="<?= htmlspecialchars($tenant['domain'] ?? '') ?>" placeholder="portal.school.example" pattern="(?=^.{1,253}$)(?!-)[a-zA-Z0-9.-]+(?&lt;!-)" title="Enter a hostname only; do not include https://, a path, or a port.">
                    <small class="domain-help">Use a hostname only, without https:// or a path. Leave blank to remove the custom hostname.</small>
                    <button type="submit">Save hostname</button>
                </form>
                <div class="domain-certificate">
                    <span class="domain-status <?= htmlspecialchars($statusClass) ?>"><?= htmlspecialchars($statusLabel) ?></span>
                    <?php if (!empty($tenant['certificate']['expires_at'])): ?>
                        <small>Expires <?= htmlspecialchars(date('d M Y', $tenant['certificate']['expires_at'])) ?></small>
                    <?php elseif ($status === 'not configured'): ?>
                        <small>Assign a hostname to begin.</small>
                    <?php elseif ($status === 'missing'): ?>
                        <small>Point DNS to this server, then provision SSL.</small>
                    <?php endif; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </main>
    </div>
    <?php require __DIR__ . '/partials/layout-end.php'; ?>
</body>
</html>
