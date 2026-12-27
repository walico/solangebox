<?php
$tab = $tab ?? 'staff';
$limitLabel = $limit < 0 ? 'unlimited' : (string) $limit;
$roleBlurb = [
    'owner' => 'Full shop access',
    'manager' => 'Runs the floor and the books',
    'catalog' => 'Catalogue and stock',
    'orders' => 'Receipts and customers',
    'marketing' => 'Discounts and insights',
    'custom' => 'Custom access',
];
$rolePlural = [
    'owner' => ['owner', 'owners'],
    'manager' => ['manager', 'managers'],
    'catalog' => ['inventory & catalog', 'inventory & catalog'],
    'orders' => ['orders & support', 'orders & support'],
    'marketing' => ['marketing', 'marketing'],
    'custom' => ['custom role', 'custom roles'],
];
$initials = static function (array $member): string {
    $name = trim((string) ($member['full_name'] ?: $member['username']));
    $parts = preg_split('/\s+/u', $name) ?: [$name];
    $out = mb_substr($parts[0] ?? '', 0, 1);
    if (count($parts) > 1) {
        $out .= mb_substr($parts[count($parts) - 1], 0, 1);
    }
    return mb_strtoupper($out);
};
$shop = (string) setting('shop_name', 'Shop');
$roleCounts = array_fill_keys(array_keys($presets), 0);
foreach ($all_users as $person) {
    $r = (string) ($person['role'] ?? 'custom');
    $roleCounts[$r] = ($roleCounts[$r] ?? 0) + 1;
}
$teamSummary = [];
foreach ($roleCounts as $r => $count) {
    if ($count > 0) {
        $teamSummary[] = $count . ' ' . ($rolePlural[$r][$count === 1 ? 0 : 1] ?? ($presets[$r]['label'] ?? $r));
    }
}
$people = count($all_users);
$till = $security_till ?? null;
$tillOnline = false;
$offlineDevices = 0;
foreach ($devices as $device) {
    $online = DeviceService::isOnline($device['last_seen_at'] ?? null);
    if (!$online) {
        if (DeviceService::isOffline($device)) $offlineDevices++;
    } elseif (!empty($device['is_till'])) {
        $tillOnline = true;
    }
}
$tillText = $till ? 'Till ' . (int) $till['id'] . ($tillOnline ? ' online' : ' offline') : 'Till closed';
$canAdd = $limit < 0 || $used < $limit;
$matrixRoles = array_filter($presets, static fn($key) => $key !== 'custom', ARRAY_FILTER_USE_KEY);
$requestedRole = is_string($_GET['role'] ?? null) ? $_GET['role'] : '';
if ($requestedRole !== '' && isset($matrixRoles[$requestedRole])) {
    $matrixRoles = [$requestedRole => $matrixRoles[$requestedRole]];
}
$permissionLabels = [
    'pos.use' => 'Ring up sales',
    'discounts.manage' => 'Manage discounts and flash sales',
    'orders.manage' => 'Manage orders, refunds and returns',
    'products.manage' => 'Edit products and prices',
    'inventory.manage' => 'Edit stock and inventory',
    'dashboard.view' => 'View dashboard',
    'customers.view' => 'View customers',
    'shipping.manage' => 'Manage shipping',
    'reports.view' => 'View reports',
    'finance.view' => 'View finance',
    'settings.manage' => 'Manage shop settings',
    'users.manage' => 'Manage staff and roles',
];
$viewer = Auth::user() ?: [];
$viewerIsOwner = ($viewer['role'] ?? '') === 'owner';
$secIcon = static function (string $name): string {
    $paths = [
        'activity' => '<path d="M3 12h4l3-7 4 14 3-7h4"/>',
        'wifi' => '<path d="M2.5 8.5a14 14 0 0 1 19 0M5.5 12a9.5 9.5 0 0 1 13 0M8.5 15.5a5 5 0 0 1 7 0"/><circle cx="12" cy="19" r=".8"/>',
        'key' => '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9m-3 3 3 3m-6 0 2 2"/>',
        'lock' => '<rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
    ];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
};
?>
<div class="board-page security-page">
    <header class="board-hero">
        <div>
            <h1>Security</h1>
            <p><?= $people ?> <?= $people === 1 ? 'person' : 'people' ?> at <?= e($shop) ?> · <?= count($on_shift) ?> on shift today · <?= e($tillText) ?> · <?= (int) $logged_today ?> <?= (int) $logged_today === 1 ? 'thing' : 'things' ?> logged today.</p>
        </div>
        <div class="board-hero-actions">
            <a class="board-ghost" href="<?= e(url('admin/users?tab=activity')) ?>"><?= $secIcon('activity') ?> Activity</a>
            <?php if (Auth::can('pos.use') && feature('pos')): ?>
                <form method="post" action="<?= e(url('admin/users/reconnect')) ?>">
                    <?= Csrf::field() ?>
                    <button class="board-export" type="submit" title="Use this browser as the shop till"><?= $secIcon('wifi') ?>
                        <?= $till ? e(($tillOnline ? 'Open Till ' : 'Reconnect Till ') . (int) $till['id']) : 'Open till' ?>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </header>
    <nav class="board-tabs" aria-label="Security sections">
        <a href="<?= e(url('admin/users?tab=roles')) ?>" class="<?= $tab === 'roles' ? 'is-active' : '' ?>" <?= $tab === 'roles' ? 'aria-current="page"' : '' ?>>Roles</a>
        <a href="<?= e(url('admin/users?tab=devices')) ?>" class="<?= $tab === 'devices' ? 'is-active' : '' ?>" <?= $tab === 'devices' ? 'aria-current="page"' : '' ?>>Devices <?php if ($offlineDevices > 0): ?><b title="Offline devices"><?= $offlineDevices ?></b><?php endif; ?></a>
        <a href="<?= e(url('admin/users?tab=activity')) ?>" class="<?= $tab === 'activity' ? 'is-active' : '' ?>" <?= $tab === 'activity' ? 'aria-current="page"' : '' ?>>Activity</a>
    </nav>

    <?php if ($tab === 'roles'): ?>
        <?php require ROOT_PATH . '/app/views/admin/users/role-access.php'; ?>
    <?php endif; ?>
    <?php if ($tab === 'devices'): ?>
        <?php require ROOT_PATH . '/app/views/admin/users/devices.php'; ?>
    <?php elseif ($tab === 'activity'): ?>
        <?php require ROOT_PATH . '/app/views/admin/users/activity.php'; ?>
    <?php endif; ?>
</div>
<div class="security-toast" data-security-toast role="status" aria-live="polite" hidden></div>
<?php
$securityRoleData = [];
foreach ($presets as $key => $preset) {
    $securityRoleData[$key] = ['permissions' => $preset['permissions'], 'description' => $roleBlurb[$key] ?? ''];
}
?>
<script>window.SECURITY_ROLE_PRESETS = <?= json_encode($securityRoleData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
