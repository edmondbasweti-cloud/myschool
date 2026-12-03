<?php
$h = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$dashboard = $dashboard ?? [];
$summary = $dashboard['summary'] ?? [];
$events = $dashboard['events'] ?? [];
$checks = $dashboard['checks'] ?? [];
$suspiciousIps = $dashboard['suspicious_ips'] ?? [];
$activeIpBlocks = $dashboard['active_ip_blocks'] ?? [];
$blockedAddresses = array_column($activeIpBlocks, 'ip_address');
$period = $dashboard['period'] ?? '7d';
$outcome = $dashboard['outcome'] ?? 'all';
$search = $dashboard['search'] ?? '';
$securityError = $securityError ?? null;
$dashboardAvailable = $securityError === null && $dashboard !== [];
$configurationWarningCount = count(array_filter(
    $checks,
    static fn($check): bool => is_array($check) && ($check['status'] ?? '') === 'warning'
));
$securityNeedsAttention = $configurationWarningCount > 0 || $suspiciousIps !== [];
$postureTitle = $securityNeedsAttention ? 'Review recommended' : 'Monitoring is healthy';
$postureDetail = $securityNeedsAttention
    ? sprintf('%d configuration warning(s) and %d suspicious source(s) need review.', $configurationWarningCount, count($suspiciousIps))
    : 'No suspicious sign-in sources or configuration warnings are currently detected.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $h($title ?? 'Security Monitor') ?></title>
    <?php require __DIR__ . '/partials/layout-styles.php'; ?>
    <style>
        .security-page{max-width:1450px;min-width:0}.page-heading{margin-bottom:20px}.page-heading h1{font-size:26px;margin:5px 0}.page-heading p{color:var(--platform-muted);margin:0}.eyebrow{color:var(--platform-green);font-size:10px;font-weight:800;letter-spacing:.12em;text-transform:uppercase}
        .security-summary{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));margin:18px 0}.summary-card{background:#fff;border:1px solid var(--platform-line);border-radius:11px;padding:17px}.summary-card span{color:var(--platform-muted);display:block;font-size:11px}.summary-card strong{color:var(--platform-ink);display:block;font-size:25px;margin-top:5px}
        .security-card{background:#fff;border:1px solid var(--platform-line);border-radius:12px;margin:16px 0;overflow:hidden}.security-card-head{align-items:flex-start;border-bottom:1px solid #edf1ee;display:flex;flex-wrap:wrap;gap:8px;justify-content:space-between;padding:17px 19px}.security-card-head h2{font-size:16px;margin:0}.security-card-head p{color:var(--platform-muted);font-size:12px;margin:4px 0 0}.checks{display:grid;gap:10px;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));padding:16px}.check{border:1px solid #e7ece8;border-radius:9px;padding:12px}.check-head{align-items:center;display:flex;gap:8px;justify-content:space-between}.check-head strong{font-size:12px}.check p{color:#718078;font-size:11px;line-height:1.45;margin:7px 0 0}.check-status,.event-outcome{border-radius:999px;display:inline-block;font-size:10px;font-weight:800;padding:4px 8px;text-transform:uppercase}.check-status.good,.event-outcome.success{background:#e9f6ed;color:#17653a}.check-status.warning,.event-outcome.warning{background:#fff6dd;color:#8a5b00}.check-status.info,.event-outcome.info{background:#edf4fb;color:#285783}.event-outcome.failure{background:#fff0ef;color:#9c241b}
        .filters{align-items:end;display:flex;flex-wrap:wrap;gap:10px;padding:14px 18px}.filters label{color:#52665a;display:grid;font-size:10px;font-weight:700;gap:5px}.filters input,.filters select{border:1px solid #d3dfd6;border-radius:7px;font:inherit;font-size:12px;min-height:36px;padding:7px 9px}.filters .search-field{flex:1;min-width:190px}.filter-button{background:#087a48;border:0;border-radius:7px;color:#fff;cursor:pointer;font-size:12px;font-weight:750;min-height:36px;padding:0 14px}.filter-button:disabled{cursor:not-allowed;opacity:.55}.events-meta{color:#718078;font-size:11px;margin:0;padding:0 18px 12px}.table-wrap{max-width:100%}.events-table{border-collapse:collapse;table-layout:fixed;width:100%}.events-table th,.events-table td{border-bottom:1px solid #edf1ee;overflow-wrap:anywhere;padding:11px 10px;text-align:left;vertical-align:top}.events-table th{background:#fafcfb;color:#718078;font-size:10px;letter-spacing:.05em;text-transform:uppercase}.events-table td{font-size:11px}.events-table td small{color:#718078;display:block;font-size:10px;margin-top:3px;max-width:330px;overflow-wrap:anywhere}.event-ip{font-family:Consolas,monospace}.no-events{color:#718078;padding:28px;text-align:center}.security-note{background:#f3f8f4;border:1px solid #dfebe2;border-radius:8px;color:#607267;font-size:11px;line-height:1.55;margin:14px 0;padding:12px 14px}
        .security-table{border-collapse:collapse;table-layout:fixed;width:100%}.security-table th,.security-table td{border-bottom:1px solid #edf1ee;overflow-wrap:anywhere;padding:10px 12px;text-align:left;vertical-align:top}.security-table th{background:#fafcfb;color:#718078;font-size:10px;letter-spacing:.05em;text-transform:uppercase}.security-table td{font-size:11px}.ip-block-form{align-items:center;display:flex;flex-wrap:wrap;gap:7px;margin:0}.ip-block-form input,.ip-block-form select{border:1px solid #d3dfd6;border-radius:7px;font:inherit;font-size:11px;min-height:34px;padding:6px 8px}.ip-block-form .reason-input{flex:1 1 190px;min-width:0}.ip-action{background:#087a48;border:0;border-radius:7px;color:#fff;cursor:pointer;font-size:11px;font-weight:750;min-height:34px;padding:0 11px}.ip-action-danger{background:#fff;border:1px solid #f1cbc8;color:#b42318}.ip-action:disabled{cursor:not-allowed;opacity:.55}.manual-block-form{display:grid;gap:10px;grid-template-columns:minmax(160px,1fr) minmax(200px,2fr) minmax(120px,.7fr) auto;padding:16px}.manual-block-form label{color:#52665a;display:grid;font-size:10px;font-weight:700;gap:5px}.manual-block-form input,.manual-block-form select{border:1px solid #d3dfd6;border-radius:7px;font:inherit;font-size:12px;min-height:36px;padding:7px 9px}.ip-address{font-family:Consolas,monospace;font-size:12px;font-weight:700}.security-table-wrap{overflow-x:auto}.security-note strong{color:#355c43}
        .security-page-heading{align-items:flex-end;display:flex;gap:18px;justify-content:space-between}
        .security-heading-copy{max-width:680px}
        .security-heading-actions{display:flex;flex-wrap:wrap;gap:8px}
        .security-heading-actions a{align-items:center;background:#fff;border:1px solid var(--platform-line);border-radius:8px;color:var(--platform-ink);display:inline-flex;font-size:11px;font-weight:750;gap:7px;min-height:36px;padding:0 12px;text-decoration:none}
        .security-heading-actions a:hover{background:#f8fbf9;border-color:#bdd5c4}
        .security-heading-actions a.security-action-primary{background:#087a48;border-color:#087a48;color:#fff}
        .security-heading-actions a.security-action-primary:hover{background:#075d39}
        .security-heading-actions span{background:#f1f5f2;border-radius:999px;color:#52665a;font-size:10px;padding:2px 6px}
        .security-posture{align-items:center;border:1px solid;border-radius:12px;display:flex;flex-wrap:wrap;gap:14px;justify-content:space-between;margin:16px 0;padding:16px 18px}
        .security-posture.good{background:linear-gradient(110deg,#ecfdf5,#fff);border-color:#b9e3ca}
        .security-posture.attention{background:linear-gradient(110deg,#fff8e6,#fff);border-color:#f1d38e}
        .posture-heading{align-items:center;display:flex;gap:12px}
        .posture-mark{align-items:center;border-radius:10px;display:flex;flex:0 0 38px;font-size:19px;font-weight:800;height:38px;justify-content:center}
        .good .posture-mark{background:#d1fae5;color:#047857}
        .attention .posture-mark{background:#fef3c7;color:#b45309}
        .posture-heading>div>span{color:#718078;display:block;font-size:9px;font-weight:800;letter-spacing:.1em;text-transform:uppercase}
        .posture-heading h2{font-size:15px;margin:2px 0}
        .posture-heading p{color:#607267;font-size:11px;margin:0}
        .posture-metrics{display:flex;flex-wrap:wrap;gap:8px}
        .posture-metrics span{background:rgba(255,255,255,.8);border:1px solid rgba(32,52,42,.08);border-radius:7px;color:#52665a;font-size:10px;padding:7px 9px}
        .posture-metrics strong{color:#20342a}
        .security-grid{display:grid;gap:14px;grid-template-columns:repeat(2,minmax(0,1fr));margin:16px 0}
        .security-grid .security-card{box-shadow:0 4px 16px rgba(20,52,36,.06);margin:0}
        .security-card{box-shadow:0 4px 16px rgba(20,52,36,.06)}
        .summary-card{box-shadow:0 4px 16px rgba(20,52,36,.05);position:relative}
        .summary-card strong{letter-spacing:-.03em}
        .filter-reset{align-items:center;color:#087a48;display:inline-flex;font-size:11px;font-weight:700;min-height:36px;padding:0 8px;text-decoration:none}
        .filter-reset:hover{text-decoration:underline}
        .security-unavailable{background:#fff;border:1px solid #f1cbc8;border-radius:12px;color:#9c241b;margin:18px 0;padding:18px}
        .security-unavailable h2{font-size:15px;margin:0 0 5px}
        .security-unavailable p{font-size:12px;margin:0}
        @media(max-width:850px){.manual-block-form{grid-template-columns:1fr 1fr}.manual-block-form .ip-action{width:100%}}
        @media(max-width:900px){.security-page-heading{align-items:flex-start;flex-direction:column}.security-grid{grid-template-columns:1fr}}
        @media(max-width:700px){.summary-card{padding:14px}.filters{align-items:stretch;flex-direction:column}.filters label,.filters .search-field{width:100%}.filter-button{width:100%}.security-table-wrap{overflow:visible}.security-table,.security-table tbody{display:block;width:100%}.security-table thead{display:none}.security-table tbody{display:grid;gap:10px;padding:10px}.security-table tr{background:#fff;border:1px solid #e7ece8;border-radius:8px;display:grid;overflow:hidden}.security-table td{border-bottom:1px solid #edf1ee;display:grid;gap:8px;grid-template-columns:minmax(95px,30%) minmax(0,1fr);padding:9px 10px}.security-table td:last-child{border-bottom:0}.security-table td::before{color:#718078;content:attr(data-label);font-size:9px;font-weight:750;letter-spacing:.04em;text-transform:uppercase}.events-table tbody{display:grid;gap:10px;padding:10px}.events-table tr{background:#fff;border:1px solid #e7ece8;border-radius:8px;display:grid;overflow:hidden}.events-table td{display:grid;gap:8px;grid-template-columns:minmax(95px,30%) minmax(0,1fr);padding:9px 10px}.events-table td::before{color:#718078;content:attr(data-label);font-size:9px;font-weight:750;letter-spacing:.04em;text-transform:uppercase}.manual-block-form{grid-template-columns:1fr}.manual-block-form .ip-action{width:100%}}
    </style>
</head>
<body>
<?php require __DIR__ . '/partials/layout-start.php'; ?>
<div class="platform-content-area">
    <main class="security-page">
        <header class="page-heading security-page-heading">
            <div class="security-heading-copy">
                <div class="eyebrow">Platform controls</div>
                <h1>Security monitor</h1>
                <p>Monitor platform and school sign-ins, review temporary IP blocks, and check the security posture of this deployment.</p>
            </div>
            <?php if ($dashboardAvailable): ?>
                <nav class="security-heading-actions" aria-label="Security monitor shortcuts">
                    <a href="#suspicious-ips">Suspicious IPs <span><?= count($suspiciousIps) ?></span></a>
                    <a href="#event-history">Event history</a>
                    <a class="security-action-primary" href="#manual-block">Block an IP</a>
                </nav>
            <?php endif; ?>
        </header>

        <?php if (!empty($securityError)): ?><div class="notice notice-error" role="alert"><?= $h($securityError) ?></div><?php endif; ?>
        <?php if (!empty($success)): ?><div class="notice notice-success" role="status"><?= $h($success) ?></div><?php endif; ?>
        <?php if (!empty($error)): ?><div class="notice notice-error" role="alert"><?= $h($error) ?></div><?php endif; ?>

        <?php if (!$dashboardAvailable): ?>
            <section class="security-unavailable" role="status">
                <h2>Security data is unavailable</h2>
                <p>Metrics and event history are hidden until the central registry can be queried successfully.</p>
            </section>
        <?php else: ?>
        <section class="security-posture <?= $securityNeedsAttention ? 'attention' : 'good' ?>" aria-label="Current security posture">
            <div class="posture-heading">
                <span class="posture-mark" aria-hidden="true"><?= $securityNeedsAttention ? '!' : '&#10003;' ?></span>
                <div>
                    <span>Current posture</span>
                    <h2><?= $h($postureTitle) ?></h2>
                    <p><?= $h($postureDetail) ?></p>
                </div>
            </div>
            <div class="posture-metrics">
                <span><strong><?= $configurationWarningCount ?></strong> config warnings</span>
                <span><strong><?= count($suspiciousIps) ?></strong> suspicious sources</span>
                <span><strong><?= (int)($summary['active_ip_blocks'] ?? 0) ?></strong> active blocks</span>
            </div>
        </section>

        <section class="security-summary" aria-label="Security activity summary">
            <article class="summary-card"><span>Failed sign-ins · last 24 hours</span><strong><?= number_format((int)($summary['failed_logins_24h'] ?? 0)) ?></strong></article>
            <article class="summary-card"><span>Successful sign-ins · last 24 hours</span><strong><?= number_format((int)($summary['successful_logins_24h'] ?? 0)) ?></strong></article>
            <article class="summary-card"><span>Suspicious IPs · last 24 hours</span><strong><?= number_format(count($suspiciousIps)) ?></strong></article>
            <article class="summary-card"><span>Active temporary blocks</span><strong><?= number_format((int)($summary['active_ip_blocks'] ?? 0)) ?></strong></article>
            <article class="summary-card"><span>Settings changes · last 30 days</span><strong><?= number_format((int)($summary['settings_changes_30d'] ?? 0)) ?></strong></article>
            <article class="summary-card"><span>Security events · last 30 days</span><strong><?= number_format((int)($summary['events_30d'] ?? 0)) ?></strong></article>
        </section>

        <div class="security-grid">
        <section class="security-card" id="security-checks">
            <header class="security-card-head">
                <div><h2>Application security configuration</h2><p>Checks based on the current server environment; secret values are never displayed.</p></div>
            </header>
            <?php if ($checks === []): ?>
                <p class="no-events">Configuration checks are unavailable.</p>
            <?php else: ?>
                <div class="checks">
                    <?php foreach ($checks as $check): ?>
                        <article class="check">
                            <div class="check-head">
                                <strong><?= $h($check['label']) ?></strong>
                                <span class="check-status <?= $h($check['status']) ?>"><?= $h($check['status']) ?></span>
                            </div>
                            <p><?= $h($check['detail']) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="security-card" id="suspicious-ips">
            <header class="security-card-head">
                <div><h2>Suspicious sign-in sources</h2><p>Addresses with 3 or more failed sign-ins in the last 24 hours. Automatic blocks start at 10 failed Super Admin sign-ins or 30 school sign-ins in 15 minutes.</p></div>
            </header>
            <?php if ($suspiciousIps === []): ?>
                <p class="no-events">No IP addresses currently meet the suspicious-activity threshold.</p>
            <?php else: ?>
                <div class="security-table-wrap">
                    <table class="security-table">
                        <thead><tr><th>IP address</th><th>Failed attempts · 24h</th><th>Last attempt</th><th>Action</th></tr></thead>
                        <tbody>
                        <?php foreach ($suspiciousIps as $suspiciousIp): ?>
                            <?php
                            $suspiciousAddress = (string)$suspiciousIp['ip_address'];
                            $lastAttempt = strtotime((string)$suspiciousIp['last_attempt']);
                            $isBlocked = in_array($suspiciousAddress, $blockedAddresses, true);
                            ?>
                            <tr>
                                <td data-label="IP address"><span class="ip-address"><?= $h($suspiciousAddress) ?></span></td>
                                <td data-label="Failed attempts · 24h"><?= number_format((int)$suspiciousIp['failed_attempts']) ?></td>
                                <td data-label="Last attempt"><?= $lastAttempt !== false ? $h(date('d M Y H:i:s', $lastAttempt)) : '—' ?></td>
                                <td data-label="Action">
                                    <form method="POST" action="/super-admin/security/block-ip" class="ip-block-form">
                                        <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token'] ?? '') ?>">
                                        <input type="hidden" name="ip_address" value="<?= $h($suspiciousAddress) ?>">
                                        <input type="hidden" name="reason" value="Manually blocked from suspicious sign-in activity.">
                                        <select name="duration_hours" aria-label="Block duration" <?= $isBlocked ? 'disabled' : '' ?>>
                                            <option value="1">1 hour</option>
                                            <option value="6">6 hours</option>
                                            <option value="24">24 hours</option>
                                        </select>
                                        <button class="ip-action" type="submit" <?= $isBlocked ? 'disabled' : '' ?>><?= $isBlocked ? 'Already blocked' : 'Block IP' ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="security-card" id="active-blocks">
            <header class="security-card-head">
                <div><h2>Active IP blocks</h2><p>Temporary blocks prevent new sign-in, password-reset, and registration attempts from these addresses.</p></div>
            </header>
            <?php if ($activeIpBlocks === []): ?>
                <p class="no-events">There are no active IP blocks.</p>
            <?php else: ?>
                <div class="security-table-wrap">
                    <table class="security-table">
                        <thead><tr><th>IP address</th><th>Reason</th><th>Source</th><th>Expires</th><th>Blocked by</th><th>Action</th></tr></thead>
                        <tbody>
                        <?php foreach ($activeIpBlocks as $block): ?>
                            <?php $blockExpiry = strtotime((string)$block['blocked_until']); ?>
                            <tr>
                                <td data-label="IP address"><span class="ip-address"><?= $h($block['ip_address']) ?></span></td>
                                <td data-label="Reason"><?= $h($block['reason']) ?></td>
                                <td data-label="Source"><?= $h(ucfirst((string)$block['source'])) ?></td>
                                <td data-label="Expires"><?= $blockExpiry !== false ? $h(date('d M Y H:i:s', $blockExpiry)) : '—' ?></td>
                                <td data-label="Blocked by"><?= $h($block['blocked_by'] ?? 'Automatic rule') ?></td>
                                <td data-label="Action">
                                    <form method="POST" action="/super-admin/security/unblock-ip" class="ip-block-form">
                                        <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token'] ?? '') ?>">
                                        <input type="hidden" name="ip_address" value="<?= $h($block['ip_address']) ?>">
                                        <button class="ip-action ip-action-danger" type="submit">Unblock</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="security-card" id="manual-block">
            <header class="security-card-head">
                <div><h2>Manually block an IP</h2><p>Use an exact IPv4 or IPv6 address. Manual blocks expire after the selected period.</p></div>
            </header>
            <form method="POST" action="/super-admin/security/block-ip" class="manual-block-form">
                <input type="hidden" name="csrf_token" value="<?= $h($_SESSION['csrf_token'] ?? '') ?>">
                <label>IP address
                    <input type="text" name="ip_address" maxlength="45" required placeholder="e.g. 203.0.113.10">
                </label>
                <label>Reason
                    <input type="text" name="reason" maxlength="255" required placeholder="Why is this address being blocked?">
                </label>
                <label>Duration
                    <select name="duration_hours" required>
                        <option value="1">1 hour</option>
                        <option value="6">6 hours</option>
                        <option value="24">24 hours</option>
                    </select>
                </label>
                <button class="ip-action" type="submit">Block IP</button>
            </form>
        </section>

        </div>

        <section class="security-card" id="event-history">
            <header class="security-card-head">
                <div><h2>Security event history</h2><p>Failed sign-in identities are masked. Events are retained in the central platform registry.</p></div>
            </header>
            <form class="filters" method="GET" action="/super-admin/security">
                <label>Time range
                    <select name="period">
                        <option value="24h" <?= $period === '24h' ? 'selected' : '' ?>>Last 24 hours</option>
                        <option value="7d" <?= $period === '7d' ? 'selected' : '' ?>>Last 7 days</option>
                        <option value="30d" <?= $period === '30d' ? 'selected' : '' ?>>Last 30 days</option>
                        <option value="all" <?= $period === 'all' ? 'selected' : '' ?>>All available</option>
                    </select>
                </label>
                <label>Outcome
                    <select name="outcome">
                        <option value="all" <?= $outcome === 'all' ? 'selected' : '' ?>>All outcomes</option>
                        <option value="failure" <?= $outcome === 'failure' ? 'selected' : '' ?>>Failed</option>
                        <option value="success" <?= $outcome === 'success' ? 'selected' : '' ?>>Successful</option>
                        <option value="warning" <?= $outcome === 'warning' ? 'selected' : '' ?>>Warnings</option>
                        <option value="info" <?= $outcome === 'info' ? 'selected' : '' ?>>Information</option>
                    </select>
                </label>
                <label class="search-field">Search events
                    <input type="search" name="search" maxlength="100" value="<?= $h($search) ?>" placeholder="Event, masked account, IP, details">
                </label>
                <button class="filter-button" type="submit">Filter</button>
                <a class="filter-reset" href="/super-admin/security">Clear filters</a>
            </form>
            <p class="events-meta">Showing <?= count($events) ?> of <?= number_format((int)($dashboard['total'] ?? 0)) ?> matching events (maximum 100 per view).</p>
            <?php if ($events === []): ?>
                <p class="no-events">No security events match these filters. New events will appear as sign-ins and platform changes occur.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="events-table">
                        <thead><tr><th>Date / time</th><th>Event</th><th>Outcome</th><th>Account</th><th>IP address</th><th>Details</th></tr></thead>
                        <tbody>
                        <?php foreach ($events as $event): ?>
                            <?php $createdAt = strtotime((string)$event['created_at']); ?>
                            <tr>
                                <td data-label="Date / time"><?= $createdAt !== false ? $h(date('d M Y H:i:s', $createdAt)) : '—' ?></td>
                                <td data-label="Event"><?= $h(str_replace('.', ' · ', (string)$event['event_type'])) ?></td>
                                <td data-label="Outcome"><span class="event-outcome <?= $h($event['outcome']) ?>"><?= $h($event['outcome']) ?></span></td>
                                <td data-label="Account"><?= $h($event['actor_email'] ?? '—') ?></td>
                                <td data-label="IP address" class="event-ip"><?= $h($event['ip_address'] ?? '—') ?></td>
                                <td data-label="Details"><?= $h($event['details']) ?><small><?= $h($event['user_agent'] ?? '') ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <p class="security-note"><strong>Coverage:</strong> Monitoring begins when the registry migration is installed; historical tenant logs are not imported. Automatic blocks trigger after 10 failed Super Admin sign-ins or 30 school sign-ins from one IP within 15 minutes and expire after one hour. Blocks affect authentication endpoints only; forwarded-IP headers are not trusted.</p>
        <?php endif; ?>
    </main>
</div>
<?php require __DIR__ . '/partials/layout-end.php'; ?>
</body>
</html>
