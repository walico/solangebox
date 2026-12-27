<?php
$current = $series['current'] ?? [];
$previous = $series['previous'] ?? [];
$width = 640;
$height = 240;
$padX = 36;
$padY = 24;
$max = 1;
foreach (array_merge($current, $previous) as $point) {
    $max = max($max, (int) $point['value']);
}
$count = max(count($current), 2);
$step = ($width - $padX * 2) / ($count - 1);
$toPoints = static function (array $rows) use ($padX, $padY, $height, $step, $max): array {
    $pts = [];
    foreach ($rows as $i => $row) {
        $x = $padX + ($i * $step);
        $y = $height - $padY - (((int) $row['value'] / $max) * ($height - $padY * 2));
        $pts[] = [$x, $y, $row];
    }
    return $pts;
};
$pathFor = static function (array $pts): string {
    if (!$pts) {
        return '';
    }
    $d = 'M ' . $pts[0][0] . ' ' . $pts[0][1];
    for ($i = 1; $i < count($pts); $i++) {
        $d .= ' L ' . $pts[$i][0] . ' ' . $pts[$i][1];
    }
    return $d;
};
$curPts = $toPoints($current);
$prevPts = $toPoints($previous);
?>
<div class="chart-box" data-chart style="position:relative">
    <svg class="chart-svg" viewBox="0 0 <?= $width ?> <?= $height ?>" role="img" aria-label="Revenue chart">
        <?php for ($g = 0; $g < 4; $g++): ?>
            <?php $y = $padY + $g * (($height - $padY * 2) / 3); ?>
            <line x1="<?= $padX ?>" y1="<?= $y ?>" x2="<?= $width - $padX ?>" y2="<?= $y ?>" stroke="#eef0f6" />
        <?php endfor; ?>
        <path d="<?= e($pathFor($prevPts)) ?>" fill="none" stroke="#3ecf8e" stroke-width="2.4" />
        <path d="<?= e($pathFor($curPts)) ?>" fill="none" stroke="#7b7ff6" stroke-width="2.4" />
        <?php foreach ($curPts as $i => $pt): ?>
            <circle cx="<?= $pt[0] ?>" cy="<?= $pt[1] ?>" r="4" fill="#7b7ff6" data-point="<?= e($pt[2]['label'] . ': ' . $pt[2]['value']) ?>" data-chart-tip="<?= e(json_encode([
                'value' => money((int) $pt[2]['value']),
                'label' => (string) $pt[2]['label'],
                'details' => isset($previous[$i]) ? ['Previous: ' . money((int) $previous[$i]['value'])] : [],
            ])) ?>"></circle>
        <?php endforeach; ?>
        <?php foreach ($current as $i => $row): ?>
            <?php if ($i % max(1, (int) floor(count($current) / 6)) === 0): ?>
                <text x="<?= $padX + ($i * $step) ?>" y="<?= $height - 6 ?>" text-anchor="middle" fill="#8b8fa3" font-size="11"><?= e($row['label']) ?></text>
            <?php endif; ?>
        <?php endforeach; ?>
    </svg>
    <div class="chart-tip"></div>
</div>
