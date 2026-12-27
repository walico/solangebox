<?php
$series = $finance['series']['current'] ?? [];
$previous = $finance['series']['previous'] ?? [];
$compact = static function (int $amount): string {
    $symbol = (string) setting('currency_symbol', 'MK');
    if ($amount >= 1000) {
        $k = $amount / 1000;
        $label = rtrim(rtrim(number_format($k, 1, '.', ''), '0'), '.');
        return $symbol . ' ' . $label . 'k';
    }
    return $symbol . ' ' . number_format($amount, 0, '.', ',');
};

$smooth = static function (array $pts): string {
    if (count($pts) < 2) {
        return $pts ? 'M ' . $pts[0][0] . ' ' . $pts[0][1] : '';
    }
    $d = 'M ' . $pts[0][0] . ' ' . $pts[0][1];
    $last = count($pts) - 1;
    for ($i = 0; $i < $last; $i++) {
        $p0 = $pts[$i === 0 ? 0 : $i - 1];
        $p1 = $pts[$i];
        $p2 = $pts[$i + 1];
        $p3 = $pts[$i + 2] ?? $p2;
        $c1x = $p1[0] + ($p2[0] - $p0[0]) / 6;
        $c1y = $p1[1] + ($p2[1] - $p0[1]) / 6;
        $c2x = $p2[0] - ($p3[0] - $p1[0]) / 6;
        $c2y = $p2[1] - ($p3[1] - $p1[1]) / 6;
        $d .= ' C ' . round($c1x, 1) . ' ' . round($c1y, 1) . ', ' . round($c2x, 1) . ' ' . round($c2y, 1) . ', ' . $p2[0] . ' ' . $p2[1];
    }
    return $d;
};
$chartW = 640;
$chartH = 240;
$padL = 64;
$padR = 16;
$padT = 16;
$padB = 28;
$max = 1;
foreach (array_merge($series, $previous) as $point) {
    $max = max($max, (int) ($point['value'] ?? 0));
}
$nice = (int) (ceil($max / 4 / 1000) * 1000);
if ($nice < 4) {
    $nice = max(4, $max);
}
$yMax = max($nice, $max);
$count = max(count($series), 2);
$step = ($chartW - $padL - $padR) / ($count - 1);
$toPts = static function (array $rows) use ($padL, $padT, $padB, $chartH, $step, $yMax): array {
    $pts = [];
    foreach ($rows as $i => $row) {
        $x = round($padL + ($i * $step), 1);
        $y = round($chartH - $padB - (((int) $row['value'] / max(1, $yMax)) * ($chartH - $padT - $padB)), 1);
        $pts[] = [$x, $y, $row];
    }
    return $pts;
};
$curPts = $toPts($series);
$prevPts = $toPts($previous);
if (count($series) === 1) {
    $curPts[0][0] = $chartW / 2;
    if ($prevPts) {
        $prevPts[0][0] = $chartW / 2;
    }
}
$curPath = $smooth($curPts);
$prevPath = $smooth($prevPts);
$areaPath = $curPath;
if ($curPts) {
    $areaPath .= ' L ' . $curPts[count($curPts) - 1][0] . ' ' . ($chartH - $padB) . ' L ' . $curPts[0][0] . ' ' . ($chartH - $padB) . ' Z';
}

?>
                <div class="insight-line" data-chart>
                    <svg viewBox="0 0 <?= $chartW ?> <?= $chartH ?>" role="img" aria-label="Revenue and pay outs">
                        <defs>
                            <linearGradient id="payoutInsightFill" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" style="stop-color:var(--ad-highlight)" stop-opacity="0.28"/>
                                <stop offset="100%" style="stop-color:var(--ad-highlight)" stop-opacity="0"/>
                            </linearGradient>
                        </defs>
                        <?php for ($g = 0; $g <= 4; $g++): ?>
                            <?php
                            $y = $padT + $g * (($chartH - $padT - $padB) / 4);
                            $tick = (int) round($yMax * (1 - $g / 4));
                            ?>
                            <line x1="<?= $padL ?>" y1="<?= $y ?>" x2="<?= $chartW - $padR ?>" y2="<?= $y ?>" style="stroke:var(--ad-wash-3, #efe8de)" />
                            <text x="<?= $padL - 8 ?>" y="<?= $y + 4 ?>" text-anchor="end" fill="#b0a79c" font-size="11"><?= e($compact($tick)) ?></text>
                        <?php endfor; ?>
                        <?php if ($areaPath): ?><path d="<?= e($areaPath) ?>" fill="url(#payoutInsightFill)" /><?php endif; ?>
                        <?php if ($prevPath): ?><path d="<?= e($prevPath) ?>" fill="none" style="stroke:var(--ad-muted, #8a8176)" stroke-width="2" stroke-dasharray="5 5" /><?php endif; ?>
                        <?php if (count($curPts) === 1): ?>
                            <circle cx="<?= $curPts[0][0] ?>" cy="<?= $curPts[0][1] ?>" r="4" style="fill:var(--ad-highlight)" />
                            <?php if ($prevPts): ?><circle cx="<?= $prevPts[0][0] ?>" cy="<?= $prevPts[0][1] ?>" r="4" style="fill:var(--ad-muted)" /><?php endif; ?>
                        <?php endif; ?>
                        <?php if ($curPath): ?><path d="<?= e($curPath) ?>" fill="none" style="stroke:var(--ad-highlight)" stroke-width="2.4" /><?php endif; ?>
                        <?php foreach ($curPts as $i => $pt): ?>
                            <?php if ($i === 0 || $i === count($curPts) - 1 || $i % max(1, (int) floor(count($curPts) / 6)) === 0): ?>
                                <text x="<?= $pt[0] ?>" y="<?= $chartH - 8 ?>" text-anchor="middle" fill="#b0a79c" font-size="11"><?= e((string) $pt[2]['label']) ?></text>
                            <?php endif; ?>
                            <circle cx="<?= $pt[0] ?>" cy="<?= $pt[1] ?>" r="8" fill="transparent" data-point="<?= e($pt[2]['label'] . ': Revenue ' . money((int) $pt[2]['value']) . ' · Pay outs ' . money((int) ($previous[$i]['value'] ?? 0))) ?>" data-chart-tip="<?= e(json_encode([
                                'value' => $compact((int) $pt[2]['value']),
                                'label' => (string) $pt[2]['label'],
                                'details' => ['Pay outs: ' . $compact((int) ($previous[$i]['value'] ?? 0))],
                            ])) ?>"></circle>
                        <?php endforeach; ?>
                    </svg>
                    <div class="chart-tip"></div>
                    <div class="insight-legend">
                        <span><i class="is-now"></i> Revenue</span>
                        <span><i class="is-prev"></i> Pay outs</span>
                    </div>
                </div>
