<?php
$slices = $slices ?? [];
$colors = ['#7b7ff6', '#3ecf8e', '#5b8def', '#f0b429', '#f07167', '#8b8fa3'];
$total = 0;
foreach ($slices as $slice) {
    $total += (float) $slice['amount'];
}
$r = 54;
$c = 2 * M_PI * $r;
$offset = 0;
?>
<?php if (!$slices || $total <= 0): ?>
    <?php admin_partial('empty-state', ['empty_text' => 'No category sales yet.']); ?>
<?php else: ?>
    <div class="donut-wrap">
        <svg width="160" height="160" viewBox="0 0 160 160" role="img" aria-label="Sales by category">
            <circle cx="80" cy="80" r="<?= $r ?>" fill="none" stroke="#eef0f6" stroke-width="16"></circle>
            <?php foreach ($slices as $i => $slice): ?>
                <?php
                $len = $total > 0 ? ((float) $slice['amount'] / $total) * $c : 0;
                $dash = $len . ' ' . ($c - $len);
                ?>
                <circle cx="80" cy="80" r="<?= $r ?>" fill="none"
                    stroke="<?= e($colors[$i % count($colors)]) ?>"
                    stroke-width="16"
                    stroke-dasharray="<?= e($dash) ?>"
                    stroke-dashoffset="<?= e((string) (-$offset)) ?>"
                    transform="rotate(-90 80 80)"
                    data-chart-tip="<?= e(json_encode(['value' => money((int) $slice['amount']), 'label' => (string) $slice['name'], 'details' => [($slice['pct'] ?? 0) . '%']])) ?>"></circle>
                <?php $offset += $len; ?>
            <?php endforeach; ?>
            <text x="80" y="76" text-anchor="middle" font-size="12" fill="#8b8fa3">Total</text>
            <text x="80" y="96" text-anchor="middle" font-size="16" font-weight="700" fill="#2b2d42"><?= e($donut_center ?? (string) round($slices[0]['pct'] ?? 0) . '%') ?></text>
        </svg>
    </div>
    <div class="donut-legend">
        <?php foreach ($slices as $i => $slice): ?>
            <span>
                <em><i style="display:inline-block;width:8px;height:8px;border-radius:50%;background:<?= e($colors[$i % count($colors)]) ?>;margin-right:6px"></i><?= e($slice['name']) ?></em>
                <strong><?= e(($slice['pct'] ?? 0) . '%') ?></strong>
            </span>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
