<?php
SuperAuth::requireLogin();
require ROOT_PATH . '/app/views/admin/partials/icons.php';
$success = flash('success');
$error = flash('error');
$user = SuperAuth::user() ?: [];
$notifications = NotificationService::platform();
$noteCount = count($notifications);
$navGroups = [
    'Overview' => [
        ['dashboard', 'Dashboard', 'superadmin', current_path() === '/superadmin', 'dashboard'],
        ['reports', 'Analytics', 'superadmin/analytics', current_path() === '/superadmin/analytics', 'analytics'],
    ],
    'Platform' => [
        ['shops', 'Shops', 'superadmin/shops', is_active('superadmin/shops'), 'shops'],
        ['plans', 'Packages & Plans', 'superadmin/plans', is_active('superadmin/plans'), 'plans'],
        ['orders', 'Billing', 'superadmin/billing', is_active('superadmin/billing'), 'billing'],
        ['reports', 'Audit log', 'superadmin/audit', is_active('superadmin/audit'), 'audit'],
        ['users', 'Team', 'superadmin/team', is_active('superadmin/team'), 'team'],
    ],
    'Account' => [
        ['settings', 'Settings', 'superadmin/settings', is_active('superadmin/settings'), 'settings'],
    ],
];
$pageTitle = $title ?? 'Dashboard';
$adminCss = ROOT_PATH . '/public/assets/css/admin.css';
$appCss = ROOT_PATH . '/public/assets/css/app.css';
$adminJs = ROOT_PATH . '/public/assets/js/admin.js';
$platformName = (string) config('platform.name', 'ShopPane');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle . ' · ' . $platformName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/app.css') . '?v=' . (is_file($appCss) ? (string) filemtime($appCss) : '1')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css') . '?v=' . (is_file($adminCss) ? (string) filemtime($adminCss) : '1')) ?>">
    <?php $favicon = ROOT_PATH . '/public/assets/images/favicon.svg'; ?>
    <link rel="icon" href="<?= e(asset('images/favicon.svg') . '?v=' . (is_file($favicon) ? (string) filemtime($favicon) : '1')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/banners.css') . '?v=' . filemtime(ROOT_PATH . '/public/assets/css/banners.css')) ?>">
</head>
<body class="admin-body">
    <div class="admin-shell">
        <aside class="admin-side" id="admin-side">
            <a class="admin-logo" href="<?= e(url('superadmin')) ?>">
                <span class="admin-logo-mark">∞</span>
                <span><?= e($platformName) ?></span>
            </a>
            <nav>
                <?php foreach ($navGroups as $group => $navItems): ?>
                    <p class="nav-label"><?= e($group) ?></p>
                    <?php foreach ($navItems as [$icon, $label, $href, $active, $area]): ?>
                        <?php if ($area === 'team' ? SuperAuth::role() === 'owner' : SuperAuth::can($area)): ?>
                            <a href="<?= e(url($href)) ?>" class="<?= $active ? 'is-active' : '' ?>"><?= admin_icon($icon) ?><span><?= e($label) ?></span></a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </nav>
            <form class="admin-logout-form" method="post" action="<?= e(url('superadmin/logout')) ?>">
                <?= Csrf::field() ?>
                <button class="admin-logout" type="submit"><?= admin_icon('logout') ?><span>Log out</span></button>
            </form>
        </aside>
        <div class="admin-main">
            <header class="admin-top">
                <div class="admin-top-left">
                    <button class="icon-btn admin-menu" type="button" data-drawer-open aria-label="Open menu"><?= admin_icon('menu') ?></button>
                    <h1 class="admin-page-title"><?= e($pageTitle) ?></h1>
                </div>
                <div class="admin-top-right">
                    <form class="admin-search" method="get" action="<?= e(url('superadmin/shops')) ?>">
                        <?= admin_icon('search') ?>
                        <input type="search" name="q" value="<?= e((string) ($_GET['q'] ?? '')) ?>" placeholder="Search shops" aria-label="Search shops">
                    </form>
                    <div class="top-pop">
                        <button class="icon-btn" type="button" data-pop="notes" aria-label="Notifications">
                            <?= admin_icon('bell') ?>
                            <?php if ($noteCount): ?><span class="note-count"><?= (int) $noteCount ?></span><?php endif; ?>
                        </button>
                        <div class="pop-panel pop-notes" data-pop-panel="notes" hidden>
                            <div class="notes-head">
                                <strong>Notifications</strong>
                                <?php if ($notifications): ?>
                                    <button type="button" class="notes-read" data-notes-read>Mark all read</button>
                                <?php endif; ?>
                            </div>
                            <?php if (!$notifications): ?>
                                <p class="muted notes-empty">You are all caught up.</p>
                            <?php else: ?>
                                <?php foreach ($notifications as $note): ?>
                                    <a class="note-item tone-<?= e($note['tone']) ?>" href="<?= e($note['href']) ?>">
                                        <i class="note-icon"><?= admin_icon((string) ($note['icon'] ?? 'bell')) ?></i>
                                        <span>
                                            <b><?= e($note['title']) ?></b>
                                            <small><?= e($note['detail']) ?><?php if (!empty($note['when'])): ?> · <?= e((string) $note['when']) ?><?php endif; ?></small>
                                        </span>
                                        <em></em>
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="top-pop">
                        <button class="avatar-btn" type="button" data-pop="user">
                            <span class="avatar"><?= e(strtoupper(substr((string) ($user['full_name'] ?: $user['username'] ?? 'S'), 0, 1))) ?></span>
                        </button>
                        <div class="pop-panel pop-user" data-pop-panel="user" hidden>
                            <strong><?= e($user['full_name'] ?: ($user['username'] ?? 'Superadmin')) ?></strong>
                            <small><?= e(ucfirst(SuperAuth::role())) ?></small>
                            <a href="<?= e(url('superadmin/settings')) ?>">Settings</a>
                            <form method="post" action="<?= e(url('superadmin/logout')) ?>">
                                <?= Csrf::field() ?>
                                <button type="submit">Log out</button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>
            <div class="admin-content">
                <?php if (SuperAuth::usingDefaultPassword()): ?>
                    <div class="flash flash-err">This account still uses the demo password. <a href="<?= e(url('superadmin/settings')) ?>">Change it in Settings</a> before putting ShopPane on a public server.</div>
                <?php endif; ?>
                <?php if ($success || $error): ?>
                    <div class="flashes">
                        <?php if ($success): ?><div class="flash flash-ok"><?= e($success) ?></div><?php endif; ?>
                        <?php if ($error): ?><div class="flash flash-err"><?= e($error) ?></div><?php endif; ?>
                    </div>
                <?php endif; ?>
                <?php require ROOT_PATH . '/app/views/' . $content_template . '.php'; ?>
            </div>
        </div>
    </div>
    <div class="admin-backdrop" data-drawer-close hidden></div>
    <script src="<?= e(asset('js/admin.js') . '?v=' . (is_file($adminJs) ? (string) filemtime($adminJs) : '1')) ?>"></script>
</body>
</html>
