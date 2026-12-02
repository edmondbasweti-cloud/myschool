<?php
$schoolLetterheadInfo = (new \E2060\Services\SchoolInformationService())->get();
$schoolLetterheadInfo += [
    'name' => $_ENV['SCHOOL_NAME'] ?? $_ENV['APP_NAME'] ?? 'EBAS SOFTWARES',
    'code' => '', 'motto' => '', 'principal' => '', 'email' => '', 'phone' => '', 'address' => '',
];
$schoolLetterheadLogoPath = str_replace('\\', '/', trim((string)($_ENV['SCHOOL_LOGO_PATH'] ?? '')));
$schoolLetterheadLogoUrl = str_starts_with($schoolLetterheadLogoPath, 'public/')
    ? '/' . substr($schoolLetterheadLogoPath, 7)
    : '';
$schoolLetterheadEscape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$schoolLetterheadIdentity = array_filter([
    $schoolLetterheadInfo['code'] !== '' ? 'School Code: ' . $schoolLetterheadInfo['code'] : '',
    $schoolLetterheadInfo['principal'] !== '' ? 'Principal: ' . $schoolLetterheadInfo['principal'] : '',
]);
$schoolLetterheadContacts = array_filter([
    $schoolLetterheadInfo['phone'] !== '' ? 'Phone: ' . $schoolLetterheadInfo['phone'] : '',
    $schoolLetterheadInfo['email'] !== '' ? 'Email: ' . $schoolLetterheadInfo['email'] : '',
]);
?>
<style>
.school-report-letterhead{display:grid;grid-template-columns:74px minmax(0,1fr) 74px;align-items:center;gap:12px;width:100%;padding:0 0 10px;margin:0 0 12px;border-bottom:3px double #087a48;color:#19392c;break-inside:avoid;page-break-inside:avoid}
.school-report-letterhead-logo{display:block;width:70px;height:70px;object-fit:contain}
.school-report-letterhead-details{text-align:center;min-width:0;overflow-wrap:anywhere}
.school-report-letterhead-details h1{margin:0;color:#087a48;font-size:18pt;line-height:1.15;letter-spacing:.035em;text-transform:uppercase}
.school-report-letterhead-details p{margin:3px 0 0;color:#405348;font-size:8.5pt;line-height:1.3}
.school-report-letterhead-details .school-report-motto{font-style:italic;font-weight:600}
@media(max-width:600px){.school-report-letterhead{grid-template-columns:48px minmax(0,1fr) 48px;gap:7px}.school-report-letterhead-logo{width:46px;height:46px}.school-report-letterhead-details h1{font-size:13pt}.school-report-letterhead-details p{font-size:7pt}}
@media print{.school-report-letterhead{grid-template-columns:70px minmax(0,1fr) 70px;margin-bottom:10px}.school-report-letterhead-logo{width:66px;height:66px}.school-report-letterhead-details h1{font-size:17pt}.school-report-letterhead-details p{font-size:8pt}}
</style>
<header class="school-report-letterhead">
    <div><?php if ($schoolLetterheadLogoUrl !== ''): ?><img class="school-report-letterhead-logo" src="<?= $schoolLetterheadEscape($schoolLetterheadLogoUrl) ?>" alt="School logo"><?php endif; ?></div>
    <div class="school-report-letterhead-details">
        <h1><?= $schoolLetterheadEscape($schoolLetterheadInfo['name']) ?></h1>
        <?php if ($schoolLetterheadInfo['motto'] !== ''): ?><p class="school-report-motto"><?= $schoolLetterheadEscape($schoolLetterheadInfo['motto']) ?></p><?php endif; ?>
        <?php if ($schoolLetterheadIdentity): ?><p><?= $schoolLetterheadEscape(implode('  |  ', $schoolLetterheadIdentity)) ?></p><?php endif; ?>
        <?php if ($schoolLetterheadInfo['address'] !== ''): ?><p><?= nl2br($schoolLetterheadEscape($schoolLetterheadInfo['address'])) ?></p><?php endif; ?>
        <?php if ($schoolLetterheadContacts): ?><p><?= $schoolLetterheadEscape(implode('  |  ', $schoolLetterheadContacts)) ?></p><?php endif; ?>
    </div>
    <div aria-hidden="true"></div>
</header>
