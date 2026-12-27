<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Run this script from the command line.\n");
    exit(1);
}

$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

$sessionDir = dirname(__DIR__) . '/storage/sessions';
if (!is_dir($sessionDir)) {
    mkdir($sessionDir, 0775, true);
}
session_save_path($sessionDir);

require dirname(__DIR__) . '/app/bootstrap.php';

$failed = 0;
$passed = 0;

$assert = static function (bool $ok, string $label) use (&$failed, &$passed): void {
    if ($ok) {
        $passed++;
        echo "PASS  {$label}\n";
        return;
    }
    $failed++;
    echo "FAIL  {$label}\n";
};

$slug = 'smoke-' . bin2hex(random_bytes(3));
$username = 'smoke' . bin2hex(random_bytes(3));
$password = 'SmokeTest-' . bin2hex(random_bytes(4));
$shopId = 0;

try {
    $created = TenantService::create([
        'shop_name' => 'Smoke Shop',
        'slug' => $slug,
        'username' => $username,
        'password' => $password,
        'password_confirm' => $password,
        'admin_name' => 'Smoke Owner',
        'phone' => '0999000111',
        'email' => $username . '@example.test',
        'plan' => 'starter',
        'currency' => 'MWK',
    ]);
    $shopId = (int) $created['shop']['id'];
    $shop = BillingService::shopRow($shopId);
    $assert($shop !== null && ($shop['billing_status'] ?? '') === 'trial', 'signup starts a trial');
    $assert(!empty($shop['trial_ends_at']), 'trial end date is stored');

    $pdo = Shop::openDatabaseFile((string) $shop['db_file']);
    $assert($pdo !== null, 'shop database exists');
    $ownerId = (int) $pdo->query("SELECT id FROM admin_users WHERE username = " . $pdo->quote($username))->fetchColumn();
    $token = HandoffService::issue($shopId, $ownerId);
    $consumed = HandoffService::consume($token, $shopId);
    $assert($consumed === $ownerId, 'unified login handoff token is consumed once');
    $assert(HandoffService::consume($token, $shopId) === null, 'handoff token cannot be reused');

    $plan = Plan::find((int) $shop['plan_id']);
    $seatLimit = (int) ($plan['max_users'] ?? 0);
    $productLimit = (int) ($plan['max_products'] ?? -1);
    $GLOBALS['shop'] = $shop + ['db_file' => $shop['db_file']];
    $assert($seatLimit === 2, 'starter seat limit is 2');
    $assert(Shop::seatsAvailable(), 'new shop has a free seat');
    AdminUser::create([
        'username' => $username . '-staff',
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'full_name' => 'Smoke Staff',
        'email' => $username . '-staff@example.test',
        'role' => 'staff',
        'permissions_json' => Permissions::encode(['dashboard.view']),
        'is_active' => 1,
        'created_by' => $ownerId,
    ]);
    $assert(!Shop::seatsAvailable(), 'starter seat limit blocks a third user');
    $assert($productLimit === 50, 'starter product limit is 50');
    $assert(ProductService::count() <= $productLimit, 'new shop is within the product limit');

    Shop::central()->prepare(
        "UPDATE shops SET billing_status = 'trial', trial_ends_at = datetime('now', '-1 day') WHERE id = :id"
    )->execute(['id' => $shopId]);
    BillingService::refresh($shopId);
    $paused = BillingService::shopRow($shopId);
    $assert(($paused['billing_status'] ?? '') === 'past_due', 'expired trial becomes past due');

    Shop::central()->prepare(
        "UPDATE shops SET current_period_end = datetime('now', '-8 days'), trial_ends_at = datetime('now', '-8 days') WHERE id = :id"
    )->execute(['id' => $shopId]);
    Shop::central()->prepare(
        "UPDATE invoices SET due_at = datetime('now', '-1 day') WHERE shop_id = :id AND status = 'open'"
    )->execute(['id' => $shopId]);
    BillingService::refresh($shopId);
    $closed = BillingService::snapshot($shopId);
    $assert(empty($closed['storefront_open']), 'storefront pauses after grace');

    $invoice = BillingService::ensureOpenInvoice($shopId);
    BillingService::markPaid((int) $invoice['id'], 'smoke', 'smoke_' . unique_token(4));
    $reopened = BillingService::snapshot($shopId);
    $assert(($reopened['billing_status'] ?? '') === 'active', 'paying the invoice reopens billing');
    $assert(!empty($reopened['storefront_open']), 'storefront reopens after payment');

    $fresh = BillingService::shopRow($shopId);
    $GLOBALS['shop'] = $fresh + ['db_file' => $fresh['db_file']];
    $assert(!Shop::hasFeature('pos'), 'starter shop does not include POS');
    $assert(!Shop::hasFeature('finance'), 'starter shop does not include finance');
    $growth = Plan::findBySlug('growth');
    $upgrade = BillingService::requestUpgrade($shopId, (int) $growth['id']);
    $assert(($upgrade['type'] ?? '') === 'upgrade' && (int) $upgrade['amount'] > 0, 'upgrade creates a prorated invoice');
    $assert(!Shop::hasFeature('pos'), 'POS stays locked until the upgrade invoice is paid');
    BillingService::markPaid((int) $upgrade['id'], 'smoke', 'upgrade_' . unique_token(4));
    $fresh = BillingService::shopRow($shopId);
    $GLOBALS['shop'] = $fresh + ['db_file' => $fresh['db_file']];
    $assert(Shop::hasFeature('pos'), 'paying the upgrade invoice unlocks POS');
    $assert((int) $fresh['plan_id'] === (int) $growth['id'], 'paid upgrade switches the shop package');

    $growthModules = Plan::modules($growth);
    Plan::saveModules((int) $growth['id'], array_values(array_filter($growthModules, static fn ($key) => $key !== 'pos')));
    $assert(!Shop::hasFeature('pos'), 'matrix save can remove POS from a package');
    Plan::saveModules((int) $growth['id'], $growthModules);
    $assert(Shop::hasFeature('pos'), 'restoring the matrix puts POS back');

    $pdo = db();
    $pdo->prepare('INSERT INTO categories (name, slug, sort_order) VALUES (:name, :slug, 1)')
        ->execute(['name' => 'Smoke', 'slug' => 'smoke-cat']);
    $catId = (int) $pdo->lastInsertId();
    $pdo->prepare(
        'INSERT INTO products (category_id, name, slug, price, stock, sku, status)
         VALUES (:category_id, :name, :slug, :price, :stock, :sku, :status)'
    )->execute([
        'category_id' => $catId,
        'name' => 'Smoke Mug',
        'slug' => 'smoke-mug',
        'price' => 5000,
        'stock' => 5,
        'sku' => 'SMOKE-MUG',
        'status' => 'active',
    ]);
    $productId = (int) $pdo->lastInsertId();
    PosService::startSession($ownerId, 'Smoke Owner', 1000);
    $sale = PosService::sale([
        'items' => [['product_id' => $productId, 'qty' => 2]],
        'payment_method' => 'cash',
        'tendered' => 10000,
    ], ['id' => $ownerId]);
    $stock = (int) $pdo->query('SELECT stock FROM products WHERE id = ' . $productId)->fetchColumn();
    $assert(($sale['channel'] ?? '') === 'pos' && ($sale['payment_status'] ?? '') === 'paid', 'POS sale is recorded as paid');
    $assert($stock === 3, 'POS sale lowers stock');

    $zoneId = ShippingService::saveZone(null, [
        'name' => 'Smoke City',
        'areas' => 'Lilongwe',
        'fee' => 1500,
        'free_over' => '',
        'eta_days' => 1,
        'is_active' => 1,
    ]);
    $shipOrder = OrderService::place([
        'name' => 'Smoke Buyer',
        'email' => '',
        'phone' => '0999000222',
        'address' => 'Area 3',
        'city' => 'Lilongwe',
        'notes' => '',
        'shipping_zone_id' => $zoneId,
    ], [['product_id' => $productId, 'qty' => 1]], ['shipping_zone_id' => $zoneId]);
    $assert((int) $shipOrder['shipping_fee'] === 1500, 'shipping fee is stored on the order');
    $assert((int) $shipOrder['total'] === 6500, 'shipping fee is applied at checkout');

    $scope = 'smoke';
    $max = max(1, (int) config('security.login_max_attempts', 8));
    for ($i = 0; $i < $max; $i++) {
        LoginRateLimiter::hit($scope, 'smoke-user', false);
    }
    $assert(LoginRateLimiter::tooMany($scope, 'smoke-user'), 'login rate limit trips after max failures');
    Shop::central()->prepare('DELETE FROM login_attempts WHERE scope = :scope')->execute(['scope' => $scope]);

    $wasPlatform = !empty($GLOBALS['platform']);
    $GLOBALS['platform'] = false;
    $assert(!ThemeService::isActive(), 'new shop keeps the default palette');
    $assert(ThemeService::normalizeHex('1F6F8B') === '#1f6f8b', 'hex colors are normalized');
    $assert(ThemeService::normalizeHex('#12') === null, 'short hex colors are rejected');
    $rejected = false;
    try {
        ThemeService::fromInput(['primary' => 'blue']);
    } catch (InvalidArgumentException $e) {
        $rejected = true;
    }
    $assert($rejected, 'invalid palette input is rejected');
    ThemeService::save([
        'primary' => '#1f6f8b',
        'secondary' => '#3d8ea8',
        'accent' => '#e07a3d',
        'background' => '#eef4f6',
        'surface' => '#ffffff',
    ]);
    $assert(ThemeService::isActive(), 'saved palette becomes active');
    $assert(setting('primary_color') === '#1f6f8b', 'primary color is stored on the shop');
    ThemeService::reset();
    $assert(!ThemeService::isActive(), 'reset restores the default palette');
    $GLOBALS['platform'] = $wasPlatform;
} catch (Throwable $e) {
    $failed++;
    echo 'FAIL  smoke run: ' . $e->getMessage() . "\n";
}

if ($shopId > 0) {
    try {
        ShopAdminService::delete($shopId, $slug);
        echo "CLEAN removed {$slug}\n";
    } catch (Throwable $e) {
        echo 'WARN  could not delete smoke shop: ' . $e->getMessage() . "\n";
    }
}

echo "{$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
