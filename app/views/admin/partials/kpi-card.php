<?php
$delta = $kpi['delta'] ?? ['up' => true, 'label' => '0%'];
?>
<article class="dash-card kpi-card">
    <div class="dash-card-head">
        <span class="kpi-label"><?= e($kpi['label']) ?></span>
        <?php admin_partial('card-menu', ['menu_items' => $kpi['menu'] ?? []]); ?>
    </div>
    <strong class="kpi-value"><?= e((string) $kpi['value']) ?></strong>
    <span class="kpi-delta <?= !empty($delta['up']) ? 'is-up' : 'is-down' ?>">
        <?= e($delta['label']) ?> in the last period
    </span>
</article>
