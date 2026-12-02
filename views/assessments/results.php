<?php
ob_start();
require BASE_PATH . '/views/layout/sidebar.php';
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$numericPercentage = static function (?array $mark): ?float {
    if (!$mark || !empty($mark['special_code']) || !empty($mark['is_missing']) || !empty($mark['is_irregular'])) {
        return null;
    }
    $gradeCode = strtoupper(trim((string)($mark['grade_code'] ?? '')));
    if (in_array($gradeCode, ['X', 'Y'], true)) {
        return null;
    }
    $maximum = (float)($mark['max_score'] ?? 0);
    if ($mark['score'] !== null && $maximum > 0) {
        return ((float)$mark['score'] / $maximum) * 100;
    }
    if ($mark['percentage'] !== null) {
        return (float)$mark['percentage'];
    }
    return null;
};
$performanceValue = $numericPercentage;
$averageByStudent = [];
foreach ($students as $student) {
    $total = 0.0;
    $count = 0;
    foreach ($subjects as $subject) {
        $mark = $marks[(int)$student['id']][(int)$subject['id']] ?? null;
        $performanceValueForSubject = $performanceValue($mark);
        if ($performanceValueForSubject !== null) { $total += $performanceValueForSubject; $count++; }
    }
    $averageByStudent[(int)$student['id']] = $count ? $total / $count : null;
}
$subjectAnalysis = [];
foreach ($subjects as $subject) {
    $total = 0.0;
    $count = 0;
    foreach ($students as $student) {
        $mark = $marks[(int)$student['id']][(int)$subject['id']] ?? null;
        $performanceValueForSubject = $performanceValue($mark);
        if ($performanceValueForSubject !== null) { $total += $performanceValueForSubject; $count++; }
    }
    $subjectAnalysis[] = [
        'name' => $subject['name'],
        'code' => $subject['code'] ?: 'Subject ' . $subject['id'],
        'average' => $count ? $total / $count : null,
        'students' => $count,
    ];
}
usort($subjectAnalysis, static function (array $a, array $b): int {
    if ($a['average'] === null) return $b['average'] === null ? strcasecmp($a['name'], $b['name']) : 1;
    if ($b['average'] === null) return -1;
    return ($b['average'] <=> $a['average']) ?: strcasecmp($a['name'], $b['name']);
});
$genderAnalysis = [
    'Boys' => ['total' => 0.0, 'count' => 0],
    'Girls' => ['total' => 0.0, 'count' => 0],
    'Other / unspecified' => ['total' => 0.0, 'count' => 0],
];
$classTotal = 0.0;
$classCount = 0;
foreach ($students as $student) {
    $studentId = (int)$student['id'];
    $average = $averageByStudent[$studentId] ?? null;
    $gender = strtolower(trim((string)($student['gender'] ?? '')));
    $group = in_array($gender, ['male', 'm', 'boy'], true)
        ? 'Boys'
        : (in_array($gender, ['female', 'f', 'girl'], true) ? 'Girls' : 'Other / unspecified');
    if ($average !== null) {
        $classTotal += $average;
        $classCount++;
        $genderAnalysis[$group]['total'] += $average;
        $genderAnalysis[$group]['count']++;
    }
}
usort($students, static function (array $a, array $b) use ($averageByStudent): int {
    $averageA = $averageByStudent[(int)$a['id']] ?? null;
    $averageB = $averageByStudent[(int)$b['id']] ?? null;
    if ($averageA === null) return $averageB === null ? strcasecmp($a['last_name'] . $a['first_name'], $b['last_name'] . $b['first_name']) : 1;
    if ($averageB === null) return -1;
    return ($averageB <=> $averageA) ?: strcasecmp($a['last_name'] . $a['first_name'], $b['last_name'] . $b['first_name']);
});
$streamAnalysis = [];
foreach ($students as $student) {
    $streamId = (int)($student['stream_id'] ?? 0);
    if (!isset($streamAnalysis[$streamId])) {
        $streamAnalysis[$streamId] = [
            'name' => $student['stream_name'] ?? 'Unknown stream',
            'total' => 0.0,
            'scored_students' => 0,
            'students' => 0,
        ];
    }
    $streamAnalysis[$streamId]['students']++;
    $average = $averageByStudent[(int)$student['id']] ?? null;
    if ($average !== null) {
        $streamAnalysis[$streamId]['total'] += $average;
        $streamAnalysis[$streamId]['scored_students']++;
    }
}
foreach ($streamAnalysis as &$streamEntry) {
    $streamEntry['average'] = $streamEntry['scored_students'] > 0
        ? $streamEntry['total'] / $streamEntry['scored_students']
        : null;
}
unset($streamEntry);
uasort($streamAnalysis, static function (array $a, array $b): int {
    if ($a['average'] === null) return $b['average'] === null ? strcasecmp($a['name'], $b['name']) : 1;
    if ($b['average'] === null) return -1;
    return ($b['average'] <=> $a['average']) ?: strcasecmp($a['name'], $b['name']);
});
$classAverage = $classCount ? $classTotal / $classCount : null;
$boysAverage = $genderAnalysis['Boys']['count'] > 0
    ? $genderAnalysis['Boys']['total'] / $genderAnalysis['Boys']['count']
    : null;
$girlsAverage = $genderAnalysis['Girls']['count'] > 0
    ? $genderAnalysis['Girls']['total'] / $genderAnalysis['Girls']['count']
    : null;
$logoPath = str_replace('\\', '/', trim((string)($_ENV['SCHOOL_LOGO_PATH'] ?? '')));
$logoUrl = str_starts_with($logoPath, 'public/') ? '/' . substr($logoPath, 7) : '';
?>
<style>
.results-page{max-width:1450px;margin:0 auto;color:#20372a}.results-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:1rem}.results-head h1{margin:0;color:#173d2a;font-size:1.45rem}.results-head p{margin:.3rem 0 0;color:#718078;font-size:.82rem}.results-actions{display:flex;flex-wrap:wrap;gap:.5rem}.results-button{display:inline-flex;align-items:center;padding:.58rem .82rem;border:1px solid #d9e5dd;border-radius:7px;background:#fff;color:#315340;text-decoration:none;font-size:.78rem;font-weight:700;cursor:pointer}.results-button.primary{background:#087a48;border-color:#087a48;color:#fff}.results-card{background:#fff;border:1px solid #e0e9e3;border-radius:10px;overflow:hidden;margin-bottom:1rem}.results-filter{padding:1rem;display:flex;align-items:end;gap:.7rem;flex-wrap:wrap}.results-filter label{display:block;margin-bottom:.3rem;color:#506259;font-size:.73rem;font-weight:750}.results-filter select{min-width:300px;padding:.68rem;border:1px solid #d6e2da;border-radius:7px;background:#fff}.results-info{padding:.85rem 1rem;border-bottom:1px solid #e8eee9;background:#f7faf8;color:#405348;font-size:.82rem}.results-table-wrap{overflow:auto}.results-table{width:100%;min-width:800px;border-collapse:collapse}.results-table th{padding:.7rem .75rem;background:#f5faf7;color:#587064;border-bottom:1px solid #dfe8e2;text-align:left;font-size:.67rem;text-transform:uppercase;white-space:nowrap}.results-table td{padding:.65rem .75rem;border-bottom:1px solid #edf1ee;color:#394c40;font-size:.78rem}.results-table tr:last-child td{border-bottom:0}.results-table .score{text-align:center;min-width:90px}.results-empty{padding:2rem;text-align:center;color:#748178;font-size:.83rem}.results-subject{display:block;color:#849087;font-size:.65rem;font-weight:500;text-transform:none;margin-top:.15rem}.results-page [hidden]{display:none!important}@media print{@page{size:landscape;margin:14mm}.results-head .results-actions,.results-filter{display:none!important}.page-wrap,.page-content,.results-page{width:100%!important;max-width:none!important;margin:0!important;padding:0!important}.results-card{border:0}.results-table{width:100%;min-width:0}.results-table th,.results-table td{border:1px solid #777;padding:5px;color:#111;font-size:8pt}.results-table th{background:#eee!important}}@media(max-width:620px){.results-filter select{min-width:0;width:100%}.results-actions{width:100%}.results-button{flex:1;justify-content:center}}
</style>
<style>
.results-head{display:block;text-align:center}.results-letterhead{display:flex;flex-direction:column;align-items:center;text-align:center;padding:0 0 .75rem;margin:0 auto .8rem;border-bottom:2px solid #275b3b;line-height:1.3}.results-school-logo{max-width:78px;max-height:64px;object-fit:contain;margin:0 auto .35rem}.results-school-name{font-size:1.4rem;font-weight:800;letter-spacing:.035em;text-transform:uppercase;color:#1c4a2e}.results-letterhead p{margin:.16rem 0;font-size:.76rem;color:#4c5d52}.results-motto{font-style:italic;font-weight:600}.results-school-contact{font-weight:650}.results-title{margin:.75rem 0}.results-title h1{font-size:1.4rem!important}.results-head .results-actions{justify-content:center;margin-top:.7rem}.performance-analysis{margin-top:1rem}.performance-analysis h2{margin:0 0 .8rem;color:#1e4930;font-size:1.05rem}.analysis-kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.7rem;margin-bottom:.8rem}.analysis-kpi{padding:.8rem;border:1px solid #e2ebe5;border-radius:8px;background:#fff}.analysis-kpi span{display:block;color:#728078;font-size:.7rem;font-weight:700}.analysis-kpi strong{display:block;margin-top:.28rem;color:#17683d;font-size:1.15rem}.analysis-kpi small{display:block;margin-top:.18rem;color:#7b8981;font-size:.7rem}.analysis-grid{display:grid;grid-template-columns:minmax(240px,.8fr) minmax(300px,1.2fr);gap:.8rem}.analysis-panel{background:#fff;border:1px solid #e0e9e3;border-radius:9px;overflow:hidden}.analysis-panel h3{margin:0;padding:.75rem .85rem;border-bottom:1px solid #e7eee9;background:#f7faf8;color:#385945;font-size:.82rem}.analysis-panel table{width:100%;border-collapse:collapse}.analysis-panel th,.analysis-panel td{padding:.58rem .75rem;border-bottom:1px solid #edf1ee;text-align:left;font-size:.76rem}.analysis-panel th{color:#68786e;font-size:.65rem;text-transform:uppercase}.analysis-panel tr:last-child td{border-bottom:0}.analysis-value{text-align:right!important;font-weight:750;color:#17683d!important}@media(max-width:700px){.analysis-kpis{grid-template-columns:1fr}.analysis-grid{grid-template-columns:1fr}}@media print{.print-letterhead{display:none!important}.results-head{text-align:center}.results-letterhead{margin-bottom:8px}.results-school-name{font-size:15pt}.results-letterhead p{font-size:8pt}.performance-analysis{break-inside:avoid}.analysis-kpi,.analysis-panel{break-inside:avoid}.results-head .results-actions{display:none!important}}
</style>
<style>
.results-head-note{margin:-.3rem 0 .8rem;color:#718078;font-size:.76rem;line-height:1.5}
</style>
<style>
.results-head{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;text-align:left;gap:.35rem 1rem}
.results-letterhead{grid-column:1;grid-row:1;display:flex;flex-direction:row;align-items:center;gap:.65rem;text-align:left;padding:0 0 .4rem;margin:0;border-bottom:1px solid #dce8df;line-height:1.25}
.results-school-logo{width:52px;max-width:52px;max-height:46px;object-fit:contain;margin:0;flex:0 0 auto}
.results-school-name{font-size:1.08rem;letter-spacing:.02em}
.results-letterhead p{margin:.1rem 0;font-size:.68rem}
.results-title{grid-column:1;grid-row:2;margin:0}
.results-title h1{font-size:1.12rem!important}
.results-title p{margin:.12rem 0 0;font-size:.74rem}
.results-head .results-actions{grid-column:2;grid-row:1/3;justify-content:flex-end;margin:0}
.results-mark-value{display:inline-flex;align-items:baseline;gap:.2rem;white-space:nowrap}.results-grade{display:inline!important;margin:0;color:#587064;font-size:.7rem;font-weight:700;white-space:nowrap}
@media(max-width:700px){.results-head{grid-template-columns:minmax(0,1fr);gap:.4rem}.results-letterhead,.results-title,.results-head .results-actions{grid-column:1;grid-row:auto}.results-head .results-actions{justify-content:flex-start}}
@media print{.results-head{display:block;text-align:left}.results-letterhead{margin-bottom:5px}.results-title{margin:0}.results-head .results-actions{display:none!important}}
</style>
<style>
@media(max-width:700px){
    .results-page{width:100%;min-width:0}.results-letterhead{align-items:flex-start;min-width:0}
    .results-school-details{min-width:0;overflow-wrap:anywhere}.results-school-name{font-size:.95rem}
    .results-title h1{font-size:1.08rem!important;line-height:1.3}
    .results-head .results-actions{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));width:100%;gap:.45rem}
    .results-button{min-height:44px;padding:.6rem .5rem;text-align:center;line-height:1.25}
    .results-filter{display:grid;grid-template-columns:minmax(0,1fr);gap:.55rem;padding:.75rem}
    .results-filter>div,.results-filter select,.results-filter button{width:100%;min-width:0;box-sizing:border-box}
    .results-info{line-height:1.6;padding:.75rem;overflow-wrap:anywhere}
    .results-main-table{display:block;width:100%;min-width:0}
    .results-main-table thead{display:none}.results-main-table tbody{display:grid;gap:.7rem;padding:.65rem}
    .results-main-table tbody tr{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.35rem .5rem;padding:.7rem;border:1px solid #e1eae4;border-radius:9px;background:#fff;box-shadow:0 1px 3px #173d2a0a}
    .results-main-table td{display:flex;flex-direction:column;justify-content:center;min-width:0;padding:.45rem .5rem;border:1px solid #edf1ee;border-radius:6px;background:#fbfdfb;text-align:left;font-size:.76rem;overflow-wrap:anywhere}
    .results-main-table td.identity{grid-column:1/-1;display:grid;grid-template-columns:minmax(5.5rem,35%) minmax(0,1fr);align-items:start;gap:.5rem;border:0;border-bottom:1px solid #e8eee9;border-radius:0;background:transparent;padding:.25rem .1rem .55rem}
    .results-main-table td.identity::before{content:attr(data-label);color:#728078;font-size:.65rem;font-weight:700;text-transform:uppercase}
    .results-main-table td.score{min-width:0;text-align:left;white-space:normal}
    .results-main-table td.score::before{content:attr(data-label);display:block;margin-bottom:.2rem;color:#728078;font-size:.61rem;font-weight:750;letter-spacing:.02em;text-transform:uppercase;overflow-wrap:anywhere}
    .results-main-table td.score strong{font-size:.9rem}
    .analysis-kpis{grid-template-columns:1fr;gap:.5rem}.analysis-kpi{padding:.65rem .75rem}
    .analysis-kpi strong{font-size:1.05rem}.analysis-grid{grid-template-columns:minmax(0,1fr);gap:.65rem}
    .analysis-panel{min-width:0}.analysis-panel .results-table-wrap{max-width:100%;overflow-x:auto}
    .analysis-panel table{min-width:390px}.performance-analysis h2{font-size:1rem}
    .results-head-note{font-size:.72rem;line-height:1.45}
}
@media(max-width:380px){
    .results-main-table tbody tr{padding:.5rem;gap:.3rem}
    .results-main-table td.identity{grid-template-columns:1fr;gap:.15rem}
    .results-main-table td{padding:.4rem;font-size:.72rem}
    .results-head .results-actions{grid-template-columns:1fr}
}
.results-search{display:flex;align-items:center;gap:.6rem;padding:.7rem 1rem;border-bottom:1px solid #edf1ee}
.results-search input{width:100%;min-width:0;padding:.65rem .75rem;border:1px solid #d6e2da;border-radius:7px;font:inherit;font-size:.84rem;outline:none}
.results-search input:focus{border-color:#087a48;box-shadow:0 0 0 3px #087a4820}
.results-search-count{flex:0 0 auto;color:#718078;font-size:.74rem;white-space:nowrap}
@media(max-width:700px){.results-search{align-items:stretch;flex-direction:column;gap:.35rem;padding:.7rem}.results-search-count{font-size:.7rem}}
@media print{.results-search{display:none!important}}
@media(max-width:900px){
    .page-wrap.results-layout{min-width:0;max-width:100%}
    .page-content.results-layout,.results-page{width:100%;max-width:100%;min-width:0}
    .results-head{grid-template-columns:minmax(0,1fr);gap:.45rem}
    .results-letterhead,.results-title,.results-head .results-actions{grid-column:1;grid-row:auto}
    .results-head .results-actions{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));width:100%;justify-content:stretch;margin:.2rem 0 0}
    .results-button{min-width:0;justify-content:center;text-align:center;overflow-wrap:anywhere}
    .results-info{overflow-wrap:anywhere}
    .results-table-wrap{max-width:100%;overflow:visible}
    .results-main-table{display:block;width:100%;min-width:0;table-layout:fixed}
    .results-main-table thead{display:none}
    .results-main-table tbody{display:grid;gap:.55rem;padding:.55rem}
    .results-main-table tbody tr{display:grid;width:100%;min-width:0;grid-template-columns:repeat(3,minmax(0,1fr));gap:.3rem;padding:.55rem;border:1px solid #e1eae4;border-radius:9px;background:#fff}
    .results-main-table td{display:flex;min-width:0;flex-direction:column;justify-content:center;padding:.38rem;border:1px solid #edf1ee;border-radius:6px;background:#fbfdfb;text-align:left;font-size:.72rem;overflow-wrap:anywhere;white-space:normal}
    .results-main-table td.identity{grid-column:1/-1;display:grid;grid-template-columns:minmax(4.6rem,30%) minmax(0,1fr);gap:.35rem;border:0;border-bottom:1px solid #e8eee9;border-radius:0;background:transparent;padding:.22rem .1rem .45rem}
    .results-main-table td.identity::before{content:attr(data-label);color:#728078;font-size:.62rem;font-weight:700;text-transform:uppercase}
    .results-main-table td.score{min-width:0;text-align:left}
    .results-main-table td.score::before{content:attr(data-label);margin-bottom:.12rem;color:#728078;font-size:.58rem;font-weight:750;text-transform:uppercase;overflow-wrap:anywhere}
    .analysis-grid{grid-template-columns:minmax(0,1fr)}
    .analysis-panel,.analysis-panel .results-table-wrap{width:100%;min-width:0;max-width:100%;overflow:visible}
    .analysis-panel table{width:100%;min-width:0;table-layout:fixed}
    .analysis-panel th,.analysis-panel td{padding:.38rem .3rem;font-size:.67rem;overflow-wrap:anywhere;word-break:normal}
    .analysis-panel h3{padding:.65rem .7rem;overflow-wrap:anywhere}
}
@media(max-width:400px){
    .results-main-table tbody tr{grid-template-columns:repeat(2,minmax(0,1fr));padding:.45rem}
    .results-main-table td{font-size:.68rem;padding:.32rem}
    .analysis-panel th,.analysis-panel td{font-size:.61rem;padding:.32rem .22rem}
}
@media print{
    @page{size:A4 landscape;margin:8mm}
    html,body{width:100%!important;min-width:0!important;margin:0!important;padding:0!important;background:#fff!important;color:#111!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}
    .topnav,#sidebar,.page-sidebar,.mobile-nav,.teacher-bottom-nav,.student-bottom-nav,.results-actions,.results-filter,.results-search{display:none!important}
    .page-wrap.results-layout,.page-content.results-layout,.results-page{display:block!important;position:static!important;width:100%!important;max-width:none!important;min-width:0!important;margin:0!important;padding:0!important;overflow:visible!important}
    .results-head{display:block!important;margin:0 0 5mm!important;text-align:center!important;break-inside:avoid}
    .results-letterhead{display:flex!important;flex-direction:row!important;justify-content:center!important;align-items:center!important;gap:3mm!important;width:100%!important;margin:0 0 3mm!important;padding:0 0 2mm!important;border-bottom:1.5pt solid #275b3b!important;text-align:left!important}
    .results-school-logo{display:block!important;width:auto!important;max-width:18mm!important;max-height:15mm!important;margin:0!important}
    .results-school-name{font-size:13pt!important}.results-letterhead p{font-size:7pt!important}
    .results-title{display:block!important;margin:2mm 0 0!important;text-align:center!important}.results-title h1{font-size:13pt!important}.results-title p{font-size:8pt!important}
    .results-card{display:block!important;width:100%!important;margin:0!important;border:0!important;border-radius:0!important;overflow:visible!important;box-shadow:none!important;break-inside:auto}
    .results-info{padding:2mm 0!important;border:0!important;background:#fff!important;font-size:8pt!important}
    .results-table-wrap{display:block!important;width:100%!important;max-width:none!important;overflow:visible!important}
    .results-main-table{display:table!important;width:100%!important;min-width:0!important;max-width:none!important;table-layout:fixed!important;border-collapse:collapse!important}
    .results-main-table thead{display:table-header-group!important}
    .results-main-table tbody{display:table-row-group!important;padding:0!important}
    .results-main-table tr{display:table-row!important;width:auto!important;min-width:0!important;padding:0!important;border:0!important;background:transparent!important;box-shadow:none!important;break-inside:avoid;page-break-inside:avoid}
    .results-main-table th,.results-main-table td{display:table-cell!important;min-width:0!important;width:auto!important;padding:2mm 1mm!important;border:0.5pt solid #77847b!important;border-radius:0!important;background:#fff!important;color:#111!important;font-size:6.5pt!important;line-height:1.15!important;text-align:center!important;white-space:normal!important;overflow-wrap:anywhere!important}
    .results-main-table th{background:#edf3ef!important;font-weight:700!important}
    .results-main-table th.col-number,.results-main-table td.col-number{width:7mm!important}
    .results-main-table th.col-admission,.results-main-table td.col-admission{width:20mm!important}
    .results-main-table th.col-stream,.results-main-table td.col-stream{width:14mm!important}
    .results-main-table th.col-student,.results-main-table td.col-student{width:29mm!important}
    .results-main-table th.score,.results-main-table td.score{min-width:0!important;width:11.5mm!important;white-space:nowrap!important}
    .results-main-table td.identity{display:table-cell!important;padding:2mm 1mm!important;border:0.5pt solid #77847b!important;text-align:left!important}
    .results-main-table td.identity:before,.results-main-table td.score:before{display:none!important;content:none!important}
    .results-main-table .results-grade{display:inline!important;margin:0!important;padding:0!important;background:transparent!important;font-size:6pt!important}
    .performance-analysis{display:block!important;margin-top:5mm!important;break-before:page;page-break-before:always}
    .performance-analysis h2{font-size:12pt!important}
    .analysis-kpis{display:grid!important;grid-template-columns:repeat(3,1fr)!important;gap:3mm!important}
    .analysis-grid{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:3mm!important}
    .analysis-panel,.analysis-panel .results-table-wrap{display:block!important;width:100%!important;min-width:0!important;max-width:none!important;overflow:visible!important;break-inside:avoid}
    .analysis-panel table{display:table!important;width:100%!important;min-width:0!important;table-layout:auto!important}
    .analysis-panel tr{display:table-row!important;break-inside:avoid}
    .analysis-panel th,.analysis-panel td{display:table-cell!important;padding:1.5mm!important;border:0.5pt solid #89948d!important;font-size:7pt!important}
    .analysis-panel th{background:#edf3ef!important}
}
</style>
<style>
@media screen and (min-width:901px){
    .results-main-table{width:100%;min-width:0;table-layout:fixed}
    .results-main-table th.col-number,.results-main-table td.col-number{width:36px}
    .results-main-table th.col-admission,.results-main-table td.col-admission{width:90px}
    .results-main-table th.col-stream,.results-main-table td.col-stream{width:70px}
    .results-main-table th.col-student,.results-main-table td.col-student{width:145px}
    .results-main-table th.score,.results-main-table td.score{width:58px;min-width:0;padding-left:3px;padding-right:3px}
    .results-main-table th.col-admission,.results-main-table td.col-admission,.results-main-table th.col-stream,.results-main-table td.col-stream{overflow-wrap:anywhere;white-space:normal}
    .results-main-table td.col-student{overflow-wrap:anywhere}
}
/* Keep assessment print headings compact and let the score grid use the page width. */
.results-head{margin-bottom:.45rem!important;gap:.25rem .75rem!important}
.results-letterhead{padding-bottom:.25rem!important;margin-bottom:.35rem!important;line-height:1.15!important}
.results-school-logo{max-height:38px!important}
.results-school-name{font-size:1.05rem!important}
.results-letterhead p{margin:.08rem 0!important;font-size:.68rem!important;line-height:1.2!important}
.results-title{margin:.25rem 0!important}
.results-title h1{font-size:1rem!important}
.results-title p{font-size:.68rem!important}
.results-info{padding:.45rem .7rem!important;font-size:.72rem!important;line-height:1.25!important}
@media print{
    .results-head{margin-bottom:2mm!important}
    .results-letterhead{
        display:flex!important;
        flex-direction:row!important;
        justify-content:center!important;
        align-items:center!important;
        width:100%!important;
        min-height:18mm!important;
        box-sizing:border-box!important;
        margin:0 0 2mm!important;
        padding:1.5mm 4mm!important;
        gap:3mm!important;
        border-top:1.2pt solid #275b3b!important;
        border-right:0!important;
        border-bottom:1.2pt solid #275b3b!important;
        border-left:0!important;
        text-align:left!important
    }
    .results-school-logo{display:block!important;width:auto!important;max-height:14mm!important;max-width:18mm!important;margin:0!important}
    .results-school-details{min-width:0!important;text-align:left!important}
    .results-school-name{font-size:12pt!important;line-height:1.05!important;letter-spacing:.04em!important}
    .results-letterhead p{display:block!important;margin:.45mm 0!important;font-size:6.8pt!important;line-height:1.12!important;color:#24382c!important}
    .results-letterhead .results-motto{font-size:7.2pt!important}
    .results-letterhead .results-school-contact{font-weight:700!important}
    .results-title{margin:1.5mm 0 0!important;text-align:center!important}
    .results-title h1{font-size:10.5pt!important;line-height:1.1!important;margin:0!important}
    .results-title p{display:block!important;margin:1mm 0 0!important;font-size:7.5pt!important}
    .results-info{padding:1mm 0!important;font-size:6.5pt!important}
    .results-main-table th,.results-main-table td{padding:1.2mm .7mm!important;font-size:6pt!important}
    .results-main-table th.score,.results-main-table td.score{width:10mm!important}
}
@media screen{
    .results-main-table th{font-size:.78rem!important}
    .results-main-table td{font-size:.86rem!important}
    .results-main-table td.identity strong{font-size:.88rem!important}
    .results-grade{font-size:.76rem!important}
    .results-mark-value{font-size:.86rem!important}
    .results-info{font-size:.88rem!important}
    .results-search input{font-size:.9rem!important}
    .results-search-count{font-size:.82rem!important}
    .performance-analysis h2{font-size:1.18rem!important}
    .results-head-note{font-size:.82rem!important}
    .analysis-kpi span,.analysis-kpi small{font-size:.78rem!important}
    .analysis-kpi strong{font-size:1.28rem!important}
    .analysis-panel h3{font-size:.92rem!important}
    .analysis-panel th{font-size:.74rem!important}
    .analysis-panel td{font-size:.84rem!important}
}
@media screen and (max-width:900px){
    .results-main-table td{font-size:.82rem!important}
    .results-main-table td.identity strong{font-size:.84rem!important}
    .results-main-table td.score strong{font-size:.86rem!important}
    .results-main-table td.score::before,.results-main-table td.identity::before{font-size:.68rem!important}
}
@media screen{
    .page-content.results-layout{padding:.65rem .85rem!important}
    .page-wrap.results-layout{width:100%!important}
    .results-page{width:100%!important;max-width:none!important;margin:0!important}
    .results-card,.performance-analysis,.analysis-grid{width:100%!important;max-width:none!important}
}
@media screen and (max-width:900px){
    .page-content.results-layout{padding:.45rem!important}
    .results-page{width:100%!important}
}
</style>
<div class="page-wrap results-layout"><div class="page-content results-layout"><main class="results-page">
    <header class="results-head">
        <div class="results-letterhead"><?php if ($logoUrl !== ''): ?><img class="results-school-logo" src="<?= $escape($logoUrl) ?>" alt="School logo"><?php endif; ?><div class="results-school-details"><div class="results-school-name"><?= $escape($school['name'] ?? 'School') ?></div><?php if (!empty($school['motto'])): ?><p class="results-motto"><?= $escape($school['motto']) ?></p><?php endif; ?><p class="results-school-contact"><?php if (!empty($school['code'])): ?>School No.: <?= $escape($school['code']) ?><?php endif; ?><?php if (!empty($school['phone'])): ?><?= !empty($school['code']) ? ' | ' : '' ?>Phone: <?= $escape($school['phone']) ?><?php endif; ?><?php if (!empty($school['email'])): ?><?= (!empty($school['code']) || !empty($school['phone'])) ? ' | ' : '' ?>Email: <?= $escape($school['email']) ?><?php endif; ?></p><?php if (!empty($school['address'])): ?><p><?= $escape($school['address']) ?></p><?php endif; ?></div></div>
        <div class="results-title"><h1><?= $escape($assessment['title']) ?> Results</h1><p><?= $escape($assessment['assessment_type_name']) ?> | <?= $escape($assessment['academic_year']) ?> | Term <?= (int)$assessment['term'] ?><?= $selected_stream ? ' | ' . $escape($selected_stream['label']) : '' ?></p></div>
        <div class="results-actions"><a class="results-button" href="/assessments">Back to assessments</a><?php if ($selected_stream): ?><button class="results-button primary" type="button" onclick="window.print()">Print results</button><?php if (!empty($is_assessment_admin)): ?><form method="POST" action="/assessments/send-exam-results" onsubmit="return confirm('Send each student’s exam performance and fee balance by SMS to their parent or guardian?')"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="assessment_id" value="<?= (int)$assessment['id'] ?>"><input type="hidden" name="scope" value="<?= !empty($selected_stream['is_grade']) ? 'grade' : 'stream' ?>"><input type="hidden" name="scope_id" value="<?= !empty($selected_stream['is_grade']) ? (int)$selected_stream['grade_id'] : (int)$selected_stream['id'] ?>"><button class="results-button primary" type="submit">Send performance + fee balance</button></form><?php endif; ?><?php endif; ?></div>
    </header>
    <?php foreach (['sms_success' => ['#eaf7ef','#b9e2c7','#17683d'], 'sms_error' => ['#fff1f0','#ffd5d1','#a23326']] as $sessionKey => [$background,$border,$foreground]): if (!empty($_SESSION[$sessionKey])): ?><div role="<?= $sessionKey === 'sms_error' ? 'alert' : 'status' ?>" style="padding:.7rem .9rem;border-radius:8px;margin:0 0 .75rem;background:<?= $background ?>;border:1px solid <?= $border ?>;color:<?= $foreground ?>;font-size:.82rem;"><?= $escape($_SESSION[$sessionKey]); unset($_SESSION[$sessionKey]); ?></div><?php endif; endforeach; ?>
    <section class="results-card"><form class="results-filter" method="GET" action="/assessments/<?= (int)$assessment['id'] ?>/results" id="resultsStreamForm"><div><label for="resultsStream">Select Grade / Stream</label><select id="resultsStream" name="scope" onchange="this.form.submit()"><option value="">-- Select Grade or Stream --</option><optgroup label="Whole grade"><?php foreach ($grades as $grade): ?><option value="grade:<?= (int)$grade['id'] ?>" <?= $selected_grade_id === $grade['id'] ? 'selected' : '' ?>><?= $escape($grade['label']) ?> — All Streams</option><?php endforeach; ?></optgroup><optgroup label="Individual streams"><?php foreach ($streams as $stream): ?><option value="stream:<?= (int)$stream['id'] ?>" <?= $selected_grade_id === 0 && $selected_stream_id === $stream['id'] ? 'selected' : '' ?>><?= $escape($stream['label']) ?></option><?php endforeach; ?></optgroup></select></div><button class="results-button primary" type="submit">View results</button></form></section>
    <?php if ($selected_stream): ?>
    <section class="results-card">
        <div class="results-info"><?= $escape($selected_stream['label']) ?> <span aria-hidden="true">·</span> <?= count($students) ?> <?= count($students) === 1 ? 'student' : 'students' ?><?= !empty($selected_stream['is_grade']) ? ' across ' . $result_stream_count . ($result_stream_count === 1 ? ' stream' : ' streams') : '' ?> <span aria-hidden="true">·</span> <?= count($subjects) ?> subjects</div>
        <?php if ($students && $subjects): ?>
            <div class="results-search"><input type="search" id="resultsStudentSearch" aria-label="Search students" placeholder="Search by student name, admission number<?= !empty($selected_stream['is_grade']) ? ' or stream' : '' ?>…" autocomplete="off"><span class="results-search-count" id="resultsSearchCount" aria-live="polite"><?= count($students) ?> students</span></div>
            <div class="results-table-wrap"><table class="results-table results-main-table">
                <thead><tr><th class="col-number">#</th><th class="col-admission">Admission No.</th><?php if (!empty($selected_stream['is_grade'])): ?><th class="col-stream">Stream</th><?php endif; ?><th class="col-student">Student</th><?php foreach ($subjects as $subject): ?><th class="score"><?= $escape($subject['code'] ?: 'Subject ' . $subject['id']) ?></th><?php endforeach; ?><th class="score">Average %</th></tr></thead>
                <tbody>
                <?php foreach ($students as $index => $student): ?>
                    <tr>
                        <td class="identity col-number" data-label="#"><?= $index + 1 ?></td>
                        <td class="identity col-admission" data-label="Admission No."><?= $escape($student['admission_number']) ?></td>
                        <?php if (!empty($selected_stream['is_grade'])): ?><td class="identity col-stream" data-label="Stream"><?= $escape($student['stream_name']) ?></td><?php endif; ?>
                        <td class="identity col-student" data-label="Student"><strong><?= $escape(trim($student['first_name'] . ' ' . ($student['middle_name'] ?? '') . ' ' . $student['last_name'])) ?></strong></td>
                        <?php foreach ($subjects as $subject):
                            $mark = $marks[(int)$student['id']][(int)$subject['id']] ?? null;
                            $specialCode = $mark['special_code'] ?? null;
                            if (!$specialCode && !empty($mark['is_missing'])) $specialCode = 'X';
                            if (!$specialCode && !empty($mark['is_irregular'])) $specialCode = 'Y';
                        ?>
                            <td class="score" data-label="<?= $escape($subject['code'] ?: 'Subject ' . $subject['id']) ?>">
                                <?php if (!$mark): ?>—
                                <?php elseif ($specialCode): ?><?= $escape($specialCode) ?>
                                <?php elseif (($percentage = $numericPercentage($mark)) !== null): ?><span class="results-mark-value"><?= number_format($percentage, 1) ?>%<?php if (!empty($mark['grade_code'])): ?><span class="results-grade"><?= $escape($mark['grade_code']) ?></span><?php endif; ?></span>
                                <?php else: ?>—<?php endif; ?>
                                <?php if ($mark && $mark['score'] === null && !empty($mark['grade_code']) && !$specialCode): ?><span class="results-grade"><?= $escape($mark['grade_code']) ?></span><?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                        <td class="score" data-label="Average %"><strong><?= $averageByStudent[(int)$student['id']] !== null ? number_format($averageByStudent[(int)$student['id']], 1) . '%' : '—' ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php else: ?>
            <div class="results-empty">No students or subject sheets were found for this stream.</div>
        <?php endif; ?>
    </section>
    <?php endif; ?>
    <?php if ($selected_stream): ?>
    <section class="performance-analysis">
        <h2>Performance analysis</h2>
        <p class="results-head-note">Scores are normalized to percentages. Each student average weights available numeric subjects equally; X/Y and missing marks are excluded.</p>
        <div class="analysis-kpis">
            <article class="analysis-kpi"><span>Class average</span><strong><?= $classAverage === null ? '—' : number_format($classAverage, 1) . '%' ?></strong><small><?= $classCount ?> students with valid results</small></article>
            <article class="analysis-kpi"><span>Boys' average</span><strong><?= $boysAverage === null ? '—' : number_format($boysAverage, 1) . '%' ?></strong><small><?= $genderAnalysis['Boys']['count'] ?> boys with valid results</small></article>
            <article class="analysis-kpi"><span>Girls' average</span><strong><?= $girlsAverage === null ? '—' : number_format($girlsAverage, 1) . '%' ?></strong><small><?= $genderAnalysis['Girls']['count'] ?> girls with valid results</small></article>
        </div>
        <div class="analysis-grid">
            <section class="analysis-panel">
                <h3>Subject performance · best to lowest</h3>
                <div class="results-table-wrap"><table>
                    <thead><tr><th>Rank</th><th>Subject</th><th>Average %</th><th>Scored students</th></tr></thead>
                    <tbody>
                    <?php if ($subjectAnalysis === []): ?>
                        <tr><td colspan="4" class="results-empty">No subjects are available for this stream.</td></tr>
                    <?php else: foreach ($subjectAnalysis as $index => $subject): ?>
                        <tr><td><?= $index + 1 ?></td><td><strong><?= $escape($subject['name']) ?></strong><br><span class="results-subject"><?= $escape($subject['code']) ?></span></td><td class="analysis-value"><?= $subject['average'] === null ? '—' : number_format($subject['average'], 1) . '%' ?></td><td><?= $subject['students'] ?></td></tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table></div>
            </section>
            <section class="analysis-panel">
                <h3>Performance by gender</h3>
                <div class="results-table-wrap"><table>
                    <thead><tr><th>Group</th><th>Average</th><th>Scored students</th></tr></thead>
                    <tbody>
                    <?php foreach ($genderAnalysis as $group => $entry): ?>
                        <tr><td><?= $escape($group) ?></td><td class="analysis-value"><?= $entry['count'] > 0 ? number_format($entry['total'] / $entry['count'], 1) . '%' : '—' ?></td><td><?= $entry['count'] ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            </section>
            <?php if (!empty($selected_stream['is_grade'])): ?>
            <section class="analysis-panel">
                <h3>Stream means · highest to lowest</h3>
                <div class="results-table-wrap"><table>
                    <thead><tr><th>Stream</th><th>Mean %</th><th>Students scored</th></tr></thead>
                    <tbody>
                    <?php foreach ($streamAnalysis as $streamEntry): ?>
                        <tr><td><?= $escape($streamEntry['name']) ?></td><td class="analysis-value"><?= $streamEntry['average'] === null ? '—' : number_format($streamEntry['average'], 1) . '%' ?></td><td><?= $streamEntry['scored_students'] ?> / <?= $streamEntry['students'] ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            </section>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>
</main></div></div>
<script>
(() => {
    const input = document.getElementById('resultsStudentSearch');
    const count = document.getElementById('resultsSearchCount');
    const rows = Array.from(document.querySelectorAll('.results-main-table tbody tr'));
    if (!input || !count || rows.length === 0) return;
    const total = rows.length;
    input.addEventListener('input', () => {
        const term = input.value.trim().toLocaleLowerCase();
        let visible = 0;
        rows.forEach(row => {
            const searchableText = Array.from(row.querySelectorAll('.identity')).map(cell => cell.textContent).join(' ').toLocaleLowerCase();
            const matches = searchableText.includes(term);
            row.hidden = !matches;
            if (matches) visible++;
        });
        count.textContent = `${visible} of ${total} students`;
    });
})();
</script>
<?php $content = ob_get_clean(); require BASE_PATH . '/views/layout/app.php'; ?>
