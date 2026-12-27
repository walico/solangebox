<?php
$menuUser = $user ?? [];
$menuName = (string) ($menuUser['full_name'] ?: ($menuUser['username'] ?? 'Admin'));
?>
<div class="profile-menu">
    <button type="button" data-open-shifts><?= admin_icon('customers') ?><span>Your shifts</span></button>
    <a href="<?= e(url('admin/account/pin')) ?>"><?= admin_icon('key') ?><span><?= !empty($menuUser['pin_hash']) ? 'Change PIN' : 'Set PIN' ?></span></a>
    <button type="button" data-open-shortcuts><?= admin_icon('grid') ?><span>Keyboard shortcuts</span><em>?</em></button>
    <div class="profile-split"></div>
    <?php if (!empty($tillOpen) && Auth::can('pos.use') && is_active('admin/pos') && ($_GET['tab'] ?? '') !== 'discounts'): ?>
        <button type="button" data-count-drawer-open><?= admin_icon('inventory') ?><span>Close till</span></button>
    <?php endif; ?>
    <button type="button" data-lock-till><?= admin_icon('lock') ?><span>Lock till</span></button>
    <form method="post" action="<?= e(url('admin/logout')) ?>">
        <?= Csrf::field() ?>
        <button class="profile-signout" type="submit"><?= admin_icon('logout') ?><span>Sign out</span></button>
    </form>
</div>
