<?php
Auth::requireLogin();
require ROOT_PATH . '/app/views/admin/partials/icons.php';
$success = flash('success');
$error = flash('error');
$user = Auth::user() ?: [];
$shopName = (string) setting('shop_name', 'Shop');
$shopPlace = trim((string) setting('address', ''));
$notifications = NotificationService::shop();
$noteCount = count($notifications);
$orderCounts = Auth::can('orders.manage') ? Order::counts() : ['all' => 0, 'pending' => 0];
$tillOpen = class_exists('PosService') ? PosService::openSession() : null;
if (class_exists('DeviceService')) {
    DeviceService::touch();
}
$pendingReturns = 0;
$parkedCount = 0;
try {
    $pendingReturns = (int) db()->query("SELECT COUNT(*) FROM order_returns WHERE status = 'pending'")->fetchColumn();
    $parkedCount = (int) db()->query('SELECT COUNT(*) FROM parked_tickets')->fetchColumn();
} catch (Throwable $e) {
}

$insightsTab = in_array((string) ($_GET['tab'] ?? 'sales'), ['sales', 'products', 'hours'], true) ? (string) ($_GET['tab'] ?? 'sales') : 'sales';
$catalogueTab = in_array((string) ($_GET['tab'] ?? 'products'), ['products', 'stock', 'suppliers'], true) ? (string) ($_GET['tab'] ?? 'products') : 'products';
$receiptsTab = in_array((string) ($_GET['tab'] ?? 'all'), ['all', 'returns', 'parked'], true) ? (string) ($_GET['tab'] ?? 'all') : 'all';
$payoutsTab = in_array((string) ($_GET['tab'] ?? 'overview'), ['tenders', 'drawer', 'deposits', 'overview', 'movements'], true) ? (string) ($_GET['tab'] ?? 'overview') : 'overview';
$archiveTab = in_array((string) ($_GET['tab'] ?? 'days'), ['days', 'exports'], true) ? (string) ($_GET['tab'] ?? 'days') : 'days';
$settingsTab = in_array((string) ($_GET['tab'] ?? 'store'), ['store', 'receipt', 'appearance', 'alerts', 'payments'], true) ? (string) ($_GET['tab'] ?? 'store') : 'store';
$securityTab = in_array((string) ($_GET['tab'] ?? 'roles'), ['roles', 'devices', 'activity'], true) ? (string) ($_GET['tab'] ?? 'roles') : 'roles';
if (is_active('admin/users/roles')) {
    $securityTab = 'roles';
}
$onInsights = is_active('admin/reports');
$onCatalogue = is_active('admin/products') || is_active('admin/inventory') || is_active('admin/categories') || is_active('admin/brands');
$fromCustomerOrders = is_active('admin/orders') && ($_GET['from'] ?? '') === 'customer-orders';
$onCustomerOrders = is_active('admin/customer-orders') || is_active('admin/shipping') || $fromCustomerOrders;
$onReceipts = is_active('admin/orders') && !$fromCustomerOrders;
$onRegisterDiscounts = is_active('admin/discounts') || (is_active('admin/pos') && ($_GET['tab'] ?? '') === 'discounts');
$onPayouts = is_active('admin/payouts');
$onPayroll = is_active('admin/payroll') || (is_active('admin/users') && (current_path() === '/admin/users/new' || preg_match('#^/admin/users/\d+(/|$)#', current_path())));
$onArchive = is_active('admin/archive');
$onSettings = is_active('admin/settings');
$onSecurity = is_active('admin/users') && !$onPayroll;
$lowStockCount = 0;
if (Auth::can('products.manage') || Auth::can('inventory.manage')) {
    try {
        $lowStockCount = ProductService::count(['stock' => 'watch', 'low_threshold' => low_stock_threshold()]);
    } catch (Throwable $e) {
        $lowStockCount = 0;
    }
}
$navGroups = [
    'Shop' => [
        ['dashboard', 'Today', 'admin', current_path() === '/admin', 'dashboard.view'],
        (!Auth::can('pos.use') && Auth::can('discounts.manage'))
            ? ['pos', 'Register', 'admin/pos?tab=discounts', is_active('admin/pos') || is_active('admin/discounts'), 'discounts.manage', null, 'discounts']
            : ['pos', 'Register', 'admin/pos', is_active('admin/pos') || is_active('admin/discounts'), 'pos.use', null, 'pos'],
        ['reports', 'Insights', 'admin/reports', $onInsights, 'reports.view', [
            ['Sales', 'admin/reports?tab=sales', $onInsights && $insightsTab === 'sales'],
            ['Products', 'admin/reports?tab=products', $onInsights && $insightsTab === 'products'],
            ['Busy hours', 'admin/reports?tab=hours', $onInsights && $insightsTab === 'hours'],
        ]],
        ['orders', 'Receipts', 'admin/orders', $onReceipts, 'orders.manage', [
            ['All receipts', 'admin/orders', $onReceipts && $receiptsTab === 'all' && current_path() === '/admin/orders'],
            ['Returns', 'admin/orders?tab=returns', $onReceipts && $receiptsTab === 'returns', $pendingReturns],
            ['Parked', 'admin/orders?tab=parked', $onReceipts && $receiptsTab === 'parked', $parkedCount],
        ], 'orders'],
        (!Auth::can('orders.manage') && Auth::can('shipping.manage'))
            ? ['bag', 'Orders', 'admin/customer-orders', $onCustomerOrders, 'shipping.manage', null, 'shipping']
            : ['bag', 'Orders', 'admin/customer-orders', $onCustomerOrders, 'orders.manage', null, 'orders'],
        ['finance', 'Payouts', 'admin/payouts', $onPayouts, 'finance.view', [
            ['Overview', 'admin/payouts?tab=overview', $onPayouts && $payoutsTab === 'overview'],
            ['Tenders', 'admin/payouts?tab=tenders', $onPayouts && $payoutsTab === 'tenders'],
            ['Cash drawer', 'admin/payouts?tab=drawer', $onPayouts && $payoutsTab === 'drawer'],
            ['Deposits', 'admin/payouts?tab=deposits', $onPayouts && $payoutsTab === 'deposits'],
            ['Pay in, pay out', 'admin/payouts?tab=movements', $onPayouts && $payoutsTab === 'movements'],
        ], 'finance'],
        ['user', 'Staff', 'admin/payroll', $onPayroll, 'staff.view', [
            ['Employees', 'admin/payroll?tab=employees', $onPayroll && (($_GET['tab'] ?? 'employees') === 'employees')],
            ['Payroll runs', 'admin/payroll?tab=runs', $onPayroll && (($_GET['tab'] ?? '') === 'runs') && current_path() === '/admin/payroll'],
            ['Allowances & deductions', 'admin/payroll?tab=components', $onPayroll && (($_GET['tab'] ?? '') === 'components')],
        ]],
        ['products', 'Catalogue', 'admin/products', $onCatalogue && !is_active('admin/inventory'), 'products.manage', [
            ['Products', 'admin/products', is_active('admin/products') && $catalogueTab === 'products' && current_path() === '/admin/products'],
            ['Stock', 'admin/products?tab=stock', (is_active('admin/products') && $catalogueTab === 'stock') || is_active('admin/inventory'), $lowStockCount],
            ['Suppliers', 'admin/products?tab=suppliers', is_active('admin/products') && $catalogueTab === 'suppliers'],
        ], '', $lowStockCount],
        ['users', 'Customers', 'admin/customers', is_active('admin/customers'), 'customers.view', null, 'customers'],
        ['orders', 'Billing', 'admin/billing', is_active('admin/billing'), 'billing.owner'],
    ],
    'Support' => [
        (!Auth::can('settings.manage') && Auth::can('reports.view'))
            ? ['settings', 'Settings', 'admin/archive', $onArchive, 'reports.view', []]
            : ['settings', 'Settings', 'admin/settings', $onSettings || $onArchive, 'settings.manage', [
                ['Store', 'admin/settings?tab=store', $onSettings && $settingsTab === 'store'],
                ['Receipt', 'admin/settings?tab=receipt', $onSettings && $settingsTab === 'receipt'],
                ['Appearance', 'admin/settings?tab=appearance', $onSettings && $settingsTab === 'appearance'],
                ['Alerts', 'admin/settings?tab=alerts', $onSettings && $settingsTab === 'alerts'],
            ]],
        ['security', 'Security', 'admin/users?tab=roles', $onSecurity, 'users.manage', [
            ['Roles', 'admin/users?tab=roles', $onSecurity && $securityTab === 'roles'],
            ['Devices', 'admin/users?tab=devices', $onSecurity && $securityTab === 'devices'],
            ['Activity', 'admin/users?tab=activity', $onSecurity && $securityTab === 'activity'],
        ]],
        ['mail', 'Help centre', 'admin/help', is_active('admin/help'), 'dashboard.view'],
    ],
];
$billingSnap = BillingService::snapshot(Shop::id());

$pageTitle = $title ?? 'Today';
$adminCss = ROOT_PATH . '/public/assets/css/admin.css';
$appCss = ROOT_PATH . '/public/assets/css/app.css';
$adminJs = ROOT_PATH . '/public/assets/js/admin.js';
$canCashOut = Auth::can('finance.view') && feature('finance');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
    <title><?= e($pageTitle . ' · ' . $shopName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/app.css') . '?v=' . (is_file($appCss) ? (string) filemtime($appCss) : '1')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css') . '?v=' . (is_file($adminCss) ? (string) filemtime($adminCss) : '1')) ?>">
    <?php ThemeService::renderHead(true); ?>
    <?php $redesignCss = ROOT_PATH . '/public/assets/css/redesign.css'; ?>
    <link rel="stylesheet" href="<?= e(asset('css/redesign.css') . '?v=' . (is_file($redesignCss) ? (string) filemtime($redesignCss) : '1')) ?>">
    <?php $favicon = ROOT_PATH . '/public/assets/images/favicon.svg'; ?>
    <link rel="icon" href="<?= e(asset('images/favicon.svg') . '?v=' . (is_file($favicon) ? (string) filemtime($favicon) : '1')) ?>">
    <script>
        (function () {
            try {
                var pref = window.shoppaneThemes ? window.shoppaneThemes.preference() : (localStorage.getItem('shoppane-theme') || 'light');
                var dark = pref === 'dark' || (pref === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.dataset.theme = dark ? 'dark' : 'light';
                document.documentElement.dataset.themePref = pref;
            } catch (e) {}
        })();
    </script>
    <?php if (($content_template ?? '') === 'admin/dashboard'): ?>
        <link rel="stylesheet" href="<?= e(asset('css/dashboard.css') . '?v=' . filemtime(ROOT_PATH . '/public/assets/css/dashboard.css')) ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= e(asset('css/chart-tooltips.css') . '?v=' . filemtime(ROOT_PATH . '/public/assets/css/chart-tooltips.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/banners.css') . '?v=' . filemtime(ROOT_PATH . '/public/assets/css/banners.css')) ?>">
</head>
<body class="admin-body<?= $pageTitle === 'Register' ? ' is-register' : '' ?>"
      data-auto-lock="<?= e((string) setting('auto_lock', '5')) ?>"
      data-has-pin="<?= !empty($user['pin_hash']) ? '1' : '0' ?>"
      data-unlock-url="<?= e(url('admin/pos/unlock')) ?>"
      data-heartbeat-url="<?= e(url('admin/devices/heartbeat')) ?>"
      data-theme-url="<?= e(url('admin/activity/theme')) ?>"
      data-csrf="<?= e(Csrf::token()) ?>">
    <div class="admin-shell">
        <aside class="admin-side" id="admin-side">
            <a class="admin-logo" href="<?= e(url('admin')) ?>" data-receipt-logo="<?= (string) setting('receipt_show_logo', '1') !== '0' ? '1' : '0' ?>">
                <span class="admin-logo-mark"><?php if ((string) setting('logo', '') !== ''): ?><img class="admin-shop-logo" src="<?= e(uploaded((string) setting('logo', ''))) ?>" alt=""><?php else: ?><?= e(strtoupper(substr($shopName, 0, 1))) ?><?php endif; ?></span>
                <span>
                    <strong><?= e($shopName) ?></strong>
                    <small class="admin-online-status" data-online-status role="status"><i aria-hidden="true"></i><span>Online</span></small>
                </span>
            </a>
            <nav>
                <?php foreach ($navGroups as $group => $navItems): ?>
                    <?php
                    $visible = array_filter($navItems, static function ($navItem) {
                        if (($navItem[4] ?? '') === 'staff.view') {
                            return (Auth::user()['role'] ?? '') === 'owner' || Auth::can('users.manage');
                        }
                        if (in_array($navItem[4] ?? '', ['billing.owner', 'payroll.owner'], true)) {
                            return (Auth::user()['role'] ?? '') === 'owner';
                        }
                        return Auth::can($navItem[4]);
                    });
                    if (!$visible) {
                        continue;
                    }
                    ?>
                    <p class="nav-label<?= $group === 'Support' ? ' nav-label-support' : '' ?>"><?= e($group) ?></p>
                    <?php foreach ($visible as $navItem): ?>
                        <?php
                        [$icon, $label, $href, $active] = $navItem;
                        $children = is_array($navItem[5] ?? null) ? $navItem[5] : null;
                        $featureKey = is_string($navItem[6] ?? null) ? (string) $navItem[6] : '';
                        $badge = isset($navItem[7]) ? (int) $navItem[7] : 0;
                        $locked = $featureKey !== '' && !feature($featureKey);
                        $unlockPlan = $locked ? Plan::lowestWithFeature($featureKey) : null;
                        if (is_array($children)) {
                            $childBadges = 0;
                            foreach ($children as $child) {
                                if (!empty($child[2])) {
                                    $active = true;
                                }
                                $childBadges += (int) ($child[3] ?? 0);
                            }
                            $badge = max($badge, $childBadges);
                        }
                        ?>
                            <a href="<?= e(url($href)) ?>" class="<?= $active ? 'is-active' : '' ?><?= $locked ? ' is-locked' : '' ?>"<?= $active ? ' aria-current="page"' : '' ?>>
                                <?= admin_icon($icon) ?><span><?= e($label) ?></span>
                                <?php if ($badge > 0 && !$locked): ?><span class="nav-badge"><?= $badge > 99 ? '99+' : $badge ?></span><?php endif; ?>
                                <?php if ($locked): ?>
                                    <span class="nav-lock"><?= admin_icon('lock') ?></span>
                                    <?php if ($unlockPlan): ?><span class="nav-plan"><?= e($unlockPlan['name']) ?></span><?php endif; ?>
                                <?php endif; ?>
                            </a>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </nav>
            <div class="side-foot">
                <div class="top-pop side-user-pop">
                    <button class="side-user" type="button" data-pop="profile">
                        <span class="avatar"><?= e(strtoupper(substr((string) ($user['full_name'] ?: $user['username'] ?? 'A'), 0, 1))) ?></span>
                        <span>
                            <strong><?= e((string) ($user['full_name'] ?: ($user['username'] ?? 'Admin'))) ?></strong>
                            <small><?= e(ucfirst((string) ($user['role'] ?? 'staff'))) ?></small>
                        </span>
                        <i><?= admin_icon('more') ?></i>
                    </button>
                    <div class="pop-panel pop-profile" data-pop-panel="profile" hidden>
                        <?php require ROOT_PATH . '/app/views/admin/partials/profile-menu.php'; ?>
                    </div>
                </div>
            </div>
        </aside>
        <div class="admin-main">
            <header class="admin-top">
                <div class="admin-top-left">
                    <button class="icon-btn admin-menu" type="button" data-drawer-open aria-label="Open menu"><?= admin_icon('menu') ?></button>
                    <?php
                    $crumbTrail = [['Shop', url('admin')]];
                    if ($onInsights) {
                        $crumbTrail[] = ['Insights', url('admin/reports?tab=sales')];
                        $crumbTrail[] = [match ($insightsTab) {
                            'products' => 'Products',
                            'hours' => 'Busy hours',
                            default => 'Sales',
                        }, null];
                    } elseif (is_active('admin/products') || is_active('admin/inventory')) {
                        $crumbTrail[] = ['Catalogue', url('admin/products')];
                        $crumbTrail[] = [is_active('admin/inventory') || $catalogueTab === 'stock' ? 'Stock' : ($catalogueTab === 'suppliers' ? 'Suppliers' : (current_path() === '/admin/products/new' ? 'New product' : (str_contains(current_path(), '/edit') ? 'Edit product' : 'Products'))), null];
                    } elseif ($onReceipts) {
                        $crumbTrail[] = ['Receipts', url('admin/orders')];
                        $crumbTrail[] = [match ($receiptsTab) {
                            'returns' => 'Returns',
                            'parked' => 'Parked',
                            default => current_path() === '/admin/orders' ? 'All receipts' : $pageTitle,
                        }, null];
                    } elseif ($onPayroll) {
                        $crumbTrail[] = ['Staff', url((Auth::user()['role'] ?? '') === 'owner' ? 'admin/payroll' : 'admin/payroll?tab=employees')];
                        $payrollTab = (Auth::user()['role'] ?? '') === 'owner' ? (string) ($_GET['tab'] ?? 'employees') : 'employees';
                        if (current_path() !== '/admin/payroll' && is_active('admin/users')) {
                            $crumbTrail[] = ['Employees', url('admin/payroll?tab=employees')];
                            $crumbTrail[] = [$pageTitle, null];
                        } elseif (current_path() === '/admin/payroll') {
                            $crumbTrail[] = [match ($payrollTab) {
                                'employees' => 'Employees',
                                'components' => 'Allowances & deductions',
                                default => 'Payroll runs',
                            }, null];
                        } else {
                            $crumbTrail[] = [$pageTitle, null];
                        }
                    } elseif ($onPayouts) {
                        $crumbTrail[] = ['Payouts', url('admin/payouts')];
                        $crumbTrail[] = [match ($payoutsTab) {
                            'drawer' => 'Cash drawer',
                            'deposits' => 'Deposits',
                            'tenders' => 'Tenders',
                            'movements' => 'Pay in, pay out',
                            default => 'Overview',
                        }, null];
                    } elseif ($onArchive) {
                        $settingsHome = url(Auth::can('settings.manage') ? 'admin/settings' : 'admin/archive');
                        $crumbTrail = [['Support', $settingsHome], ['Settings', $settingsHome], ['Archive', url('admin/archive?tab=days')]];
                        $crumbTrail[] = [$archiveTab === 'exports' ? 'Exports' : (str_contains(current_path(), '/archive/z/') ? 'Z-report' : 'Closed days'), null];
                    } elseif ($onSettings) {
                        $crumbTrail = [['Support', url('admin/settings')], ['Settings', url('admin/settings?tab=store')], [ucfirst($settingsTab), null]];
                    } elseif ($onSecurity) {
                        $crumbTrail = [['Support', url('admin/users')], ['Security', url('admin/users?tab=staff')], [match ($securityTab) {
                            'devices' => 'Devices',
                            'activity' => 'Activity',
                            default => 'Roles',
                        }, null]];
                    } elseif (is_active('admin/help')) {
                        $crumbTrail = [['Support', url('admin/help')], ['Help centre', null]];
                    } elseif ($onCustomerOrders) {
                        $crumbTrail[] = ['Orders', url('admin/customer-orders')];
                        if ($fromCustomerOrders) {
                            $crumbTrail[] = [$pageTitle, null];
                        }
                    } elseif ($onRegisterDiscounts) {
                        $crumbTrail[] = ['Register', url(Auth::can('pos.use') ? 'admin/pos' : 'admin/pos?tab=discounts')];
                        $crumbTrail[] = ['Discounts', current_path() === '/admin/pos' ? null : url('admin/pos?tab=discounts')];
                        if (current_path() !== '/admin/pos') {
                            $crumbTrail[] = [$pageTitle, null];
                        }
                    } elseif (is_active('admin/customers')) {
                        $crumbTrail[] = ['Customers', url('admin/customers')];
                        if (current_path() !== '/admin/customers') {
                            $crumbTrail[] = [$pageTitle, null];
                        }
                    } else {
                        $crumbTrail[] = [$pageTitle, null];
                    }
                    ?>
                    <p class="admin-crumb">
                        <?php foreach ($crumbTrail as $i => [$crumbLabel, $crumbHref]): ?>
                            <?php if ($i > 0): ?><span>/</span><?php endif; ?>
                            <?php if ($crumbHref): ?><a href="<?= e($crumbHref) ?>"><?= e($crumbLabel) ?></a><?php else: ?><?= e($crumbLabel) ?><?php endif; ?>
                        <?php endforeach; ?>
                    </p>
                </div>
                <div class="admin-top-right">
                    <form class="admin-search" method="get" action="<?= e(url('admin/search')) ?>">
                        <?= admin_icon('search') ?>
                        <input type="search" name="q" value="<?= e((string) ($_GET['q'] ?? '')) ?>" placeholder="Search products, receipts, customers" aria-label="Search">
                    </form>
                    <div class="top-pop">
                        <button class="btn btn-ink admin-new" type="button" data-pop="new">+ New</button>
                        <div class="pop-panel pop-new" data-pop-panel="new" hidden>
                            <?php require ROOT_PATH . '/app/views/admin/partials/new-menu.php'; ?>
                        </div>
                    </div>
                    <button class="icon-btn theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark mode" title="Switch to dark mode">
                        <span class="theme-icon-sun" aria-hidden="true"><?= admin_icon('sun') ?></span>
                        <span class="theme-icon-moon" aria-hidden="true"><?= admin_icon('moon') ?></span>
                    </button>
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
                            <span class="avatar"><?= e(strtoupper(substr((string) ($user['full_name'] ?: $user['username'] ?? 'A'), 0, 1))) ?></span>
                        </button>
                        <div class="pop-panel pop-profile" data-pop-panel="user" hidden>
                            <?php require ROOT_PATH . '/app/views/admin/partials/profile-menu.php'; ?>
                        </div>
                    </div>
                </div>
            </header>
            <div class="admin-content">
                <?php if (($user['role'] ?? '') === 'owner' && in_array((string) ($billingSnap['billing_status'] ?? ''), ['trial', 'past_due'], true) && !(($content_template ?? '') === 'admin/billing' && ($billingSnap['billing_status'] ?? '') === 'trial')): ?>
                    <?php $billingTone = ($billingSnap['billing_status'] ?? '') === 'trial' ? 'info' : (!empty($billingSnap['in_grace']) ? 'warning' : 'danger'); ?>
                    <div class="billing-banner billing-banner-<?= e((string) $billingSnap['billing_status']) ?> ui-banner-<?= e($billingTone) ?>">
                        <?= banner_icon($billingTone) ?>
                        <strong><?= e(ucfirst((string) $billingSnap['billing_status'])) ?></strong>
                        <span>
                            <?php if (($billingSnap['billing_status'] ?? '') === 'trial'): ?>
                                <?= (int) ($billingSnap['trial_days_left'] ?? 0) ?> days left on the free trial.
                            <?php elseif (!empty($billingSnap['in_grace'])): ?>
                                Payment is due. The storefront stays open during the grace period.
                            <?php else: ?>
                                Pay the open invoice to reopen the storefront.
                            <?php endif; ?>
                            <a href="<?= e(url('admin/billing')) ?>">Open billing</a>
                        </span>
                    </div>
                <?php endif; ?>
                <?php
                $actionToast = UndoService::consume();
                $initialToasts = [];
                if ($success || ($actionToast && !$error)) {
                    $initialToasts[] = [
                        'message' => (string) ($success ?: $actionToast['message']),
                        'undo' => $actionToast['undo'] ?? null,
                        'error' => false,
                    ];
                }
                if ($error) {
                    $initialToasts[] = ['message' => (string) $error, 'undo' => null, 'error' => true];
                }
                ?>
                <?php if (empty($hide_page_title) && $pageTitle !== 'Today' && $pageTitle !== 'Register'): ?>
                    <h1 class="admin-page-title"><?= e($pageTitle) ?></h1>
                <?php endif; ?>
                <?php require ROOT_PATH . '/app/views/' . $content_template . '.php'; ?>
            </div>
        </div>
    </div>
    <div class="admin-backdrop" data-drawer-close hidden></div>
    <div class="till-lock" id="till-lock" hidden>
        <div class="till-lock-card">
            <span class="admin-logo-mark"><?= e(strtoupper(substr($shopName, 0, 1))) ?></span>
            <h2>Till locked</h2>
            <p>Unlock to keep using <?= e($shopName) ?>.</p>
            <?php if (!empty($user['pin_hash'])): ?>
                <?php if (!empty($user['pin_legacy'])): ?>
                    <p>PINs now use 4 digits. Enter your account password to unlock and set a new PIN.</p>
                    <label class="till-pin-label">Account password
                        <input type="password" data-unlock-pin data-unlock-password autocomplete="current-password">
                    </label>
                <?php else: ?>
                    <label class="till-pin-label">PIN
                        <input type="password" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" data-unlock-pin autocomplete="off" placeholder="4 digits">
                    </label>
                <?php endif; ?>
                <p class="till-pin-error" data-unlock-error hidden></p>
            <?php endif; ?>
            <button class="btn btn-ink" type="button" data-unlock-till>Unlock</button>
            <form method="post" action="<?= e(url('admin/logout')) ?>" class="till-lock-signout">
                <?= Csrf::field() ?>
                <button type="submit" class="btn btn-ghost">Sign out</button>
            </form>
        </div>
    </div>
    <div class="board-page managed-page admin-form-page" id="admin-shortcuts" hidden>
        <div class="pay-card shortcuts-card">
            <div class="pay-head">
                <h2>Keyboard shortcuts</h2>
                <button type="button" class="icon-btn" data-close-shortcuts aria-label="Close">×</button>
            </div>
            <ul class="shortcut-list">
                <li><span>New sale</span><kbd>N</kbd></li>
                <li><span>Search</span><kbd>/</kbd></li>
                <li><span>Close menus</span><kbd>Esc</kbd></li>
            </ul>
        </div>
    </div>
    <div class="board-page managed-page admin-form-page" id="admin-shifts" hidden>
        <div class="pay-card shortcuts-card">
            <div class="pay-head">
                <h2>Your shifts</h2>
                <button type="button" class="icon-btn" data-close-shifts aria-label="Close">×</button>
            </div>
            <p class="muted"><?= e((string) ($user['full_name'] ?: ($user['username'] ?? 'Admin'))) ?> · <?= e(ucfirst((string) ($user['role'] ?? 'staff'))) ?></p>
            <?php if ($tillOpen): ?>
                <p>Till <?= (int) $tillOpen['id'] ?> is open with <?= e((string) ($tillOpen['cashier_name'] ?? 'cashier')) ?>.</p>
            <?php else: ?>
                <p>No till session is open.</p>
            <?php endif; ?>
            <?php if (Auth::can('settings.manage')): ?>
                <a class="btn btn-ghost" href="<?= e(url('admin/settings')) ?>">Open settings</a>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($canCashOut): ?>
        <div class="board-page managed-page admin-form-page" id="admin-cash-out" hidden>
            <div class="pay-card shortcuts-card">
                <div class="pay-head">
                    <h2>Pay cash out</h2>
                    <button type="button" class="icon-btn" data-close-cash-out aria-label="Close">×</button>
                </div>
                <form class="stack-form" method="post" action="<?= e(url('admin/payouts/pay')) ?>">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="direction" value="out">
                    <label>Amount
                        <input type="number" name="amount" min="1" required>
                    </label>
                    <label>Category
                        <select name="category_id" data-cash-category>
                            <option value="">Other</option>
                            <?php foreach (FinanceService::categories() as $cashCategory): ?>
                                <?php if ($cashCategory['name'] !== 'Other'): ?>
                                    <option value="<?= (int) $cashCategory['id'] ?>"><?= e($cashCategory['name']) ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                            <option value="new">+ Add new category</option>
                        </select>
                    </label>
                    <label hidden data-new-cash-category>New category
                        <input type="text" name="new_category" maxlength="60" placeholder="Category name">
                    </label>
                    <label>Note
                        <input type="text" name="note" value="Cash out" placeholder="Cash out">
                    </label>
                    <button class="btn btn-ink" type="submit">Record cash out</button>
                </form>
            </div>
        </div>
    <?php endif; ?>
    <script>
        (function () {
            const status = document.querySelector('[data-online-status]');
            if (!status) return;
            const update = () => {
                const online = navigator.onLine;
                status.classList.toggle('is-offline', !online);
                status.querySelector('span').textContent = online ? 'Online' : 'Offline';
            };
            window.addEventListener('online', update);
            window.addEventListener('offline', update);
            update();
        })();
    </script>
    <div id="action-toasts" class="action-toasts" popover="manual" aria-live="polite" aria-atomic="false"></div>
    <script>
        window.shoppaneToastConfig = <?= json_encode([
            'initial' => $initialToasts ?? [],
            'undoUrl' => url('admin/undo'),
            'base' => BASE_PATH,
            'csrf' => Csrf::token(),
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <?php $toastJs = ROOT_PATH . '/public/assets/js/toasts.js'; ?>
    <script src="<?= e(asset('js/toasts.js') . '?v=' . (is_file($toastJs) ? (string) filemtime($toastJs) : '1')) ?>"></script>
    <script src="<?= e(asset('js/app.js')) ?>"></script>
    <script src="<?= e(asset('js/admin.js') . '?v=' . (is_file($adminJs) ? (string) filemtime($adminJs) : '1')) ?>"></script>
    <?php
    $posJs = ROOT_PATH . '/public/assets/js/pos.js';
    if (is_active('admin/pos') && is_file($posJs)):
    ?>
        <script src="<?= e(asset('js/pos.js') . '?v=' . (string) filemtime($posJs)) ?>"></script>
    <?php endif; ?>
    <script src="<?= e(asset('js/chart-tooltips.js') . '?v=' . filemtime(ROOT_PATH . '/public/assets/js/chart-tooltips.js')) ?>"></script>
</body>
</html>
