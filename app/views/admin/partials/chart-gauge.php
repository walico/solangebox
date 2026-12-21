<?php
$progress = max(0, min(100, (float) ($gauge['progress'] ?? 0)));
$r = 70;
$c = M_PI * $r;
$filled = ($progress / 100) * $c;
$delta = $gauge['delta'] ?? ['label' => '0%', 'up' => true];
$moneyMode = ($gauge['unit'] ?? 'money') !== 'shops';
?>
<div class="gauge-wrap">
    <svg width="200" height="120" viewBox="0 0 200 120" role="img" aria-label="Monthly target">
        <path d="M30 100 A70 70 0 0 1 170 100" fill="none" stroke="#eef0f6" stroke-width="14" stroke-linecap="round"></path>
        <path d="M30 100 A70 70 0 0 1 170 100" fill="none" stroke="#7b7ff6" stroke-width="14" stroke-linecap="round"
              stroke-dasharray="<?= e($filled . ' ' . $c) ?>"></path>
    </svg>
    <div class="gauge-value"><?= e(rtrim(rtrim(number_format($progress, 2, '.', ''), '0'), '.')) ?>%</div>
    <p class="gauge-copy">
        <?= e($delta['label']) ?> compared with last month.
        <?= $progress >= 100 ? 'The monthly target is reached.' : ($progress >= 70 ? 'You are on track.' : 'Keep going to reach the target.') ?>
    </p>
    <div class="gauge-stats">
        <div>
            <span>Target</span>
            <strong><?= e($moneyMode ? money($gauge['amount'] ?? 0) : (string) ($gauge['amount'] ?? 0)) ?></strong>
        </div>
        <div>
            <span><?= $moneyMode ? 'Revenue' : 'Active' ?></span>
            <strong><?= e($moneyMode ? money($gauge['revenue'] ?? 0) : (string) ($gauge['revenue'] ?? 0)) ?></strong>
        </div>
        <div>
            <span>Today</span>
            <strong><?= e($moneyMode ? money($gauge['today'] ?? 0) : (string) ($gauge['today'] ?? 0)) ?></strong>
        </div>
    </div>
</div>
