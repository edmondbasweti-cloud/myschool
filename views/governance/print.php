<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$e = static fn(mixed $value): string => htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
$isPta = $committee === 'PTA';
$groupLabel = $isPta ? 'Parent Teacher Association (PTA)' : 'Board of Management (BOM)';
?>
<style>
.gov-print{max-width:1250px;margin:0 auto;color:#20372a}.gov-print-head{display:flex;justify-content:space-between;align-items:center;gap:1rem;margin-bottom:1rem}.gov-print h1{font-size:1.5rem}.gov-print p{margin-top:.3rem;color:#637269;font-size:.84rem}.gov-print button,.gov-print a{display:inline-flex;padding:.55rem .8rem;border:1px solid #dce7df;border-radius:7px;background:#fff;color:#315340;text-decoration:none;font-weight:700;cursor:pointer}.gov-print-table{width:100%;border-collapse:collapse;background:#fff}.gov-print-table th,.gov-print-table td{border:1px solid #b8c5bc;padding:.55rem;text-align:left;vertical-align:top;font-size:.75rem}.gov-print-table th{background:#edf4ef;text-transform:uppercase;font-size:.65rem}.gov-print-table small{display:block;color:#65736a;margin-top:.2rem}@media print{@page{size:A4 landscape;margin:10mm}.gov-print-head nav,.topnav,.sidebar,.sidebar-overlay{display:none!important}.page-wrap{margin:0!important;padding:0!important;width:100%!important}.page-content{padding:0!important}.gov-print{max-width:none}.gov-print h1{font-size:17pt}.gov-print-table{print-color-adjust:exact;-webkit-print-color-adjust:exact}.gov-print-table th,.gov-print-table td{padding:4px;font-size:7pt}}
@media(max-width:700px){.gov-print-head{align-items:flex-start;flex-direction:column}.gov-print-table{min-width:900px}.gov-print-wrap{overflow:auto}}
</style>
<div class="page-wrap"><div class="page-content"><main class="gov-print"><header class="gov-print-head"><div><h1><?= $e($groupLabel) ?> Members Register</h1><p>Printed <?= date('j M Y, H:i') ?> · <?= count($members) ?> member(s)</p></div><nav><a href="/governance?group=<?= strtolower($committee) ?>">Back to register</a> <button type="button" onclick="window.print()">Print register</button></nav></header>
<div class="gov-print-wrap"><table class="gov-print-table"><thead><tr><th>#</th><th>Member</th><th>Position</th><th>Phone</th><th>Email</th><th>Address</th><th>Status</th><th>Notes</th></tr></thead><tbody><?php if (!$members): ?><tr><td colspan="8">No members recorded.</td></tr><?php else: foreach ($members as $index => $member): ?><tr><td><?= $index + 1 ?></td><td><?= $e($member['full_name']) ?></td><td><?= $e($member['position_title']) ?></td><td><?= $e($member['phone']) ?></td><td><?= $e($member['email'] ?: '—') ?></td><td><?= $e($member['address'] ?: '—') ?></td><td><?= (int)$member['is_active'] ? 'Active' : 'Inactive' ?></td><td><?= $e($member['notes'] ?: '—') ?></td></tr><?php endforeach; endif; ?></tbody></table></div>
</main></div></div>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
