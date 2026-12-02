<?php
$performanceTrend = array_values(array_reverse($performanceTrend ?? []));
$chartWidth = 640;
$plotLeft = 48;
$plotRight = 620;
$plotTop = 18;
$plotBottom = 176;
$plotHeight = $plotBottom - $plotTop;
$pointCoordinates = [];
foreach ($performanceTrend as $index => $point) {
    $count = count($performanceTrend);
    $x = $count > 1 ? $plotLeft + ($plotRight - $plotLeft) * $index / ($count - 1) : ($plotLeft + $plotRight) / 2;
    $score = (float)$point['score'];
    $y = $plotBottom - max(0, min(100, $score)) / 100 * $plotHeight;
    $pointCoordinates[] = ['x' => $x, 'y' => $y, 'score' => $score, 'point' => $point];
}
?>
<section class="rc-performance-trend">
    <h3>Performance trend · previous exams</h3>
    <?php if (!$pointCoordinates): ?>
        <p class="rc-performance-empty">No previous assessment results are available to display.</p>
    <?php else: ?>
        <svg viewBox="0 0 <?= $chartWidth ?> 238" role="img" aria-label="Student average percentage across recent exams">
            <?php foreach ([0, 25, 50, 75, 100] as $tick): $tickY = $plotBottom - $tick / 100 * $plotHeight; ?>
                <line x1="<?= $plotLeft ?>" y1="<?= $tickY ?>" x2="<?= $plotRight ?>" y2="<?= $tickY ?>" class="rc-trend-grid"/>
                <text x="<?= $plotLeft - 8 ?>" y="<?= $tickY + 4 ?>" text-anchor="end" class="rc-trend-axis"><?= $tick ?>%</text>
            <?php endforeach; ?>
            <?php if (count($pointCoordinates) > 1): ?>
                <polyline points="<?php foreach ($pointCoordinates as $point): ?><?= number_format($point['x'], 2, '.', '') ?>,<?= number_format($point['y'], 2, '.', '') ?> <?php endforeach; ?>" class="rc-trend-line"/>
            <?php endif; ?>
            <?php foreach ($pointCoordinates as $index => $point):
                $assessment = $point['point'];
                $label = mb_strimwidth((string)$assessment['title'], 0, 15, '...');
                $dateLabel = date('M j', strtotime((string)$assessment['assessment_date']));
                $detail = trim((string)$assessment['assessment_type'] . ' - ' . (string)$assessment['title']);
            ?>
                <circle cx="<?= number_format($point['x'], 2, '.', '') ?>" cy="<?= number_format($point['y'], 2, '.', '') ?>" r="4" class="rc-trend-point">
                    <title><?= $escape($detail . ': ' . number_format($point['score'], 1) . '% on ' . $assessment['assessment_date']) ?></title>
                </circle>
                <text x="<?= number_format($point['x'], 2, '.', '') ?>" y="<?= max($plotTop + 12, $point['y'] - 9) ?>" text-anchor="middle" class="rc-trend-score"><?= number_format($point['score'], 0) ?>%</text>
                <text x="<?= number_format($point['x'], 2, '.', '') ?>" y="197" text-anchor="middle" class="rc-trend-label"><?= $escape($label) ?></text>
                <text x="<?= number_format($point['x'], 2, '.', '') ?>" y="214" text-anchor="middle" class="rc-trend-axis"><?= $escape($dateLabel) ?></text>
            <?php endforeach; ?>
        </svg>
        <?php if (count($pointCoordinates) === 1): ?>
            <p class="rc-performance-empty">Only one exam result is recorded, so more results are needed to show a performance trend.</p>
        <?php endif; ?>
    <?php endif; ?>
</section>
