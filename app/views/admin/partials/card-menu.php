<?php
$menuId = $menu_id ?? ('menu-' . bin2hex(random_bytes(3)));
$items = $menu_items ?? [];
?>
<div class="card-menu">
    <button class="card-menu-btn" type="button" data-card-menu aria-label="Card menu"><?= admin_icon('more') ?></button>
    <div class="card-menu-list" hidden>
        <?php foreach ($items as [$label, $href]): ?>
            <a href="<?= e($href) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
</div>
