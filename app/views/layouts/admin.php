<?php
Auth::requireLogin();
require ROOT_PATH . '/app/views/admin/partials/icons.php';
$success = flash('success');
$error = flash('error');
$user = Auth::user() ?: [];
$shopName = (string) setting('shop_name', 'Shop');
$notifications = NotificationService::shop();
$noteCount = count($notifications);

$catalogOpen = is_active('admin/products') || is_active('admin/categories') || is_active('admin/brands');
$navGroups = [
    'Overview' => [
        ['dashboard', 'Dashboard', 'admin', current_path() === '/admin', 'dashboard.view'],
        ['reports', 'Reports', 'admin/reports', is_active('admin/reports'), 'reports.view'],
    ],
    'Catalog' => [
        ['products', 'Products', 'admin/products', is_active('admin/products'), 'products.manage', [
            ['All products', 'admin/products', current_path() === '/admin/products'],
            ['Add product', 'admin/products/new', current_path() === '/admin/products/new'],
            ['Categories', 'admin/categories', is_active('admin/categories')],
            ['Brands', 'admin/brands', is_active('admin/brands')],
        ]],
        ['inventory', 'Inventory', 'admin/inventory', is_active('admin/inventory'), 'inventory.manage'],
    ],
    'Sales' => [
        ['orders', 'Orders', 'admin/orders', is_active('admin/orders'), 'orders.manage'],
        ['discounts', 'Discounts', 'admin/discounts', is_active('admin/discounts'), 'discounts.manage'],
        ['customers', 'Customers', 'admin/customers', is_active('admin/customers'), 'customers.view'],
    ],
    'Admin' => [
        ['users', 'Team & Roles', 'admin/users', is_active('admin/users'), 'users.manage'],
        ['settings', 'Settings', 'admin/settings', is_active('admin/settings'), 'settings.manage'],
    ],
];

$pageTitle = $title ?? 'Dashboard';
$adminCss = ROOT_PATH . '/public/assets/css/admin.css';
$appCss = ROOT_PATH . '/public/assets/css/app.css';
$adminJs = ROOT_PATH . '/public/assets/js/admin.js';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle . ' · ' . $shopName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/app.css') . '?v=' . (is_file($appCss) ? (string) filemtime($appCss) : '1')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css') . '?v=' . (is_file($adminCss) ? (string) filemtime($adminCss) : '1')) ?>">
    <?php $favicon = ROOT_PATH . '/public/assets/images/favicon.svg'; ?>
    <link rel="icon" href="<?= e(asset('images/favicon.svg') . '?v=' . (is_file($favicon) ? (string) filemtime($favicon) : '1')) ?>">
</head>
<body class="admin-body">
    <div class="admin-shell">
        <aside class="admin-side" id="admin-side">
            <a class="admin-logo" href="<?= e(url('admin')) ?>">
                <span class="admin-logo-mark">∞</span>
                <span><?= e($shopName) ?></span>
            </a>
            <nav>
                <?php foreach ($navGroups as $group => $items): ?>
                    <?php
                    $visible = array_filter($items, static fn ($item) => Auth::can($item[4]));
                    if (!$visible) {
                        continue;
                    }
                    ?>
                    <p class="nav-label"><?= e($group) ?></p>
                    <?php foreach ($visible as $item): ?>
                        <?php
                        [$icon, $label, $href, $active] = $item;
                        $children = $item[5] ?? null;
                        ?>
                        <?php if (is_array($children)): ?>
                            <div class="nav-group<?= $catalogOpen ? ' is-open' : '' ?>">
                                <button class="nav-group-toggle<?= $active || $catalogOpen ? ' is-active' : '' ?>" type="button" data-nav-toggle aria-expanded="<?= $catalogOpen ? 'true' : 'false' ?>">
                                    <?= admin_icon($icon) ?><span><?= e($label) ?></span>
                                </button>
                                <div class="nav-sub">
                                    <?php foreach ($children as [$childLabel, $childHref, $childActive]): ?>
                                        <a href="<?= e(url($childHref)) ?>" class="<?= $childActive ? 'is-active' : '' ?>"><span><?= e($childLabel) ?></span></a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <a href="<?= e(url($href)) ?>" class="<?= $active ? 'is-active' : '' ?>"><?= admin_icon($icon) ?><span><?= e($label) ?></span></a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </nav>
            <form class="admin-logout-form" method="post" action="<?= e(url('admin/logout')) ?>">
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
                    <form class="admin-search" method="get" action="<?= e(url('admin/search')) ?>">
                        <?= admin_icon('search') ?>
                        <input type="search" name="q" value="<?= e((string) ($_GET['q'] ?? '')) ?>" placeholder="Search products, orders, customers" aria-label="Search">
                    </form>
                    <div class="top-pop">
                        <button class="icon-btn" type="button" data-pop="notes" aria-label="Notifications">
                            <?= admin_icon('bell') ?>
                            <?php if ($noteCount): ?><span class="note-count"><?= (int) $noteCount ?></span><?php endif; ?>
                        </button>
                        <div class="pop-panel" data-pop-panel="notes" hidden>
                            <strong>Notifications</strong>
                            <?php if (!$notifications): ?>
                                <p class="muted">You are all caught up.</p>
                            <?php else: ?>
                                <?php foreach ($notifications as $note): ?>
                                    <a class="note-item tone-<?= e($note['tone']) ?>" href="<?= e($note['href']) ?>">
                                        <span><?= e($note['title']) ?></span>
                                        <small><?= e($note['detail']) ?></small>
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="top-pop">
                        <button class="avatar-btn" type="button" data-pop="user">
                            <span class="avatar"><?= e(strtoupper(substr((string) ($user['full_name'] ?: $user['username'] ?? 'A'), 0, 1))) ?></span>
                        </button>
                        <div class="pop-panel pop-user" data-pop-panel="user" hidden>
                            <strong><?= e($user['full_name'] ?: ($user['username'] ?? 'Admin')) ?></strong>
                            <small><?= e(ucfirst((string) ($user['role'] ?? 'staff'))) ?></small>
                            <a href="<?= e(url()) ?>" target="_blank" rel="noopener">View shop</a>
                            <?php if (Auth::can('settings.manage')): ?>
                                <a href="<?= e(url('admin/settings')) ?>">Settings</a>
                            <?php endif; ?>
                            <form method="post" action="<?= e(url('admin/logout')) ?>">
                                <?= Csrf::field() ?>
                                <button type="submit">Log out</button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>
            <div class="admin-content">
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
    <script src="<?= e(asset('js/app.js')) ?>"></script>
    <script src="<?= e(asset('js/admin.js') . '?v=' . (is_file($adminJs) ? (string) filemtime($adminJs) : '1')) ?>"></script>
</body>
</html>
