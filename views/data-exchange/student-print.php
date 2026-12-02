<?php
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$school += [
    'name' => $_ENV['SCHOOL_NAME'] ?? $_ENV['APP_NAME'] ?? 'EBAS SOFTWARES',
    'code' => '', 'motto' => '', 'principal' => '', 'email' => '', 'phone' => '', 'address' => '',
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $escape($title) ?> · <?= $escape($school['name']) ?></title>
    <style>
        *{box-sizing:border-box}body{margin:0;padding:22px;color:#24372c;font:13px/1.45 Arial,sans-serif}.print-tools{display:flex;justify-content:flex-end;gap:8px;max-width:1100px;margin:0 auto 12px}.print-tools button{padding:9px 14px;border:1px solid #087a48;border-radius:6px;background:#087a48;color:#fff;font-weight:700;cursor:pointer}.print-tools button.secondary{background:#fff;color:#315340;border-color:#d7e5dc}.report{max-width:1100px;margin:auto}.letterhead{display:flex;align-items:center;justify-content:center;gap:14px;text-align:center;padding:0 0 12px;margin-bottom:14px;border-bottom:2px solid #087a48}.letterhead img{max-width:68px;max-height:62px;object-fit:contain}.school-name{font-size:20px;font-weight:800;color:#087a48;text-transform:uppercase}.school-meta{margin-top:3px;color:#56665c;font-size:11px}.report h1{margin:0 0 4px;text-align:center;font-size:17px}.report-note{margin:0 0 12px;text-align:center;color:#637168;font-size:11px}.roster{width:100%;border-collapse:collapse}.roster th,.roster td{padding:7px 8px;border:1px solid #aebdb3;text-align:left}.roster th{background:#eaf3ed;color:#254c35;font-size:11px;text-transform:uppercase}.roster td{font-size:11px}.roster tbody tr:nth-child(even){background:#f8fbf9}.empty{text-align:center!important;color:#66756b;padding:18px!important}
        @media(max-width:600px){body{padding:10px}.letterhead{gap:8px}.letterhead img{max-width:48px;max-height:46px}.school-name{font-size:16px}.school-meta{font-size:10px}.roster th,.roster td{padding:5px 4px;font-size:9px}.roster th{font-size:8px}}
        @media print{@page{size:landscape;margin:12mm}body{padding:0}.print-tools{display:none}.report{max-width:none}.letterhead{break-inside:avoid}.roster thead{display:table-header-group}.roster tr{break-inside:avoid}.roster th{background:#eaf3ed!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}}
    </style>
</head>
<body>
    <nav class="print-tools" aria-label="Print controls">
        <button class="secondary" type="button" onclick="window.close()">Close</button>
        <button type="button" onclick="window.print()">Print student list</button>
    </nav>
    <main class="report">
        <header class="letterhead">
            <?php if ($logoUrl !== ''): ?><img src="<?= $escape($logoUrl) ?>" alt="School logo"><?php endif; ?>
            <div>
                <div class="school-name"><?= $escape($school['name']) ?></div>
                <?php if ($school['motto'] !== ''): ?><div class="school-meta"><em><?= $escape($school['motto']) ?></em></div><?php endif; ?>
                <div class="school-meta"><?= $escape(implode(' · ', array_filter([
                    $school['code'] !== '' ? 'School No. ' . $school['code'] : '',
                    $school['phone'], $school['email'], $school['address'],
                ]))) ?></div>
            </div>
        </header>
        <h1>Student List</h1>
        <p class="report-note">Generated <?= date('j M Y, g:i a') ?> · <?= count($rows) ?> students</p>
        <table class="roster">
            <thead><tr><th>#</th><th>Student name</th><th>Admission number</th><th>Grade / stream</th><th>Gender</th><th>Status</th></tr></thead>
            <tbody>
            <?php if ($rows === []): ?><tr><td class="empty" colspan="6">No student records found.</td></tr>
            <?php else: foreach ($rows as $index => $student): ?>
                <tr>
                    <td><?= $index + 1 ?></td>
                    <td><?= $escape(trim($student['first_name'] . ' ' . ($student['middle_name'] ?? '') . ' ' . $student['last_name'])) ?></td>
                    <td><?= $escape($student['admission_number']) ?></td>
                    <td><?= $escape(trim(($student['grade_name'] ?? '') . ' / ' . ($student['stream_name'] ?? ''))) ?></td>
                    <td><?= $escape($student['gender'] ?? '—') ?></td>
                    <td><?= $escape($student['status']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </main>
    <script>window.addEventListener('load',()=>window.setTimeout(()=>window.print(),300));</script>
</body>
</html>
