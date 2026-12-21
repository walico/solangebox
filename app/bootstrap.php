<?php

declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('APP_PATH', ROOT_PATH . '/app');

$GLOBALS['app_config'] = require APP_PATH . '/config.php';
date_default_timezone_set((string) ($GLOBALS['app_config']['timezone'] ?? 'UTC'));

require APP_PATH . '/helpers.php';
require APP_PATH . '/Core/Shop.php';
require APP_PATH . '/Permissions.php';
require APP_PATH . '/Migrate.php';
require APP_PATH . '/db.php';
require APP_PATH . '/Router.php';
require APP_PATH . '/Csrf.php';
require APP_PATH . '/Auth.php';
require APP_PATH . '/SuperAuth.php';
require APP_PATH . '/Cart.php';
require APP_PATH . '/Upload.php';
require APP_PATH . '/models/AdminUser.php';
require APP_PATH . '/models/SuperAdminUser.php';
require APP_PATH . '/models/Plan.php';
require APP_PATH . '/models/Setting.php';
require APP_PATH . '/Services/DiscountService.php';
require APP_PATH . '/Services/ProductService.php';
require APP_PATH . '/Services/OrderService.php';
require APP_PATH . '/Services/TenantService.php';
require APP_PATH . '/Services/ReportService.php';
require APP_PATH . '/Services/PlatformReportService.php';
require APP_PATH . '/Services/NotificationService.php';
require APP_PATH . '/Services/BrandService.php';
require APP_PATH . '/Services/ShopAdminService.php';
require APP_PATH . '/Api/PublicApi.php';
require APP_PATH . '/Api/ApiClient.php';
require APP_PATH . '/Api/Storefront.php';
require APP_PATH . '/models/Order.php';
require APP_PATH . '/models/Customer.php';
require APP_PATH . '/payments/PaymentGateway.php';
require APP_PATH . '/payments/SandboxGateway.php';
require APP_PATH . '/controllers/StoreController.php';
require APP_PATH . '/controllers/CartController.php';
require APP_PATH . '/controllers/CheckoutController.php';
require APP_PATH . '/controllers/SignupController.php';
require APP_PATH . '/controllers/PlatformController.php';
require APP_PATH . '/controllers/Admin/AuthController.php';
require APP_PATH . '/controllers/Admin/DashboardController.php';
require APP_PATH . '/controllers/Admin/ProductController.php';
require APP_PATH . '/controllers/Admin/CategoryController.php';
require APP_PATH . '/controllers/Admin/OrderController.php';
require APP_PATH . '/controllers/Admin/CustomerController.php';
require APP_PATH . '/controllers/Admin/InventoryController.php';
require APP_PATH . '/controllers/Admin/SettingController.php';
require APP_PATH . '/controllers/Admin/BrandController.php';
require APP_PATH . '/controllers/Admin/DiscountController.php';
require APP_PATH . '/controllers/Admin/ReportController.php';
require APP_PATH . '/controllers/Admin/UserController.php';
require APP_PATH . '/controllers/Admin/SearchController.php';
require APP_PATH . '/controllers/Super/AuthController.php';
require APP_PATH . '/controllers/Super/DashboardController.php';
require APP_PATH . '/controllers/Super/ShopController.php';
require APP_PATH . '/controllers/Super/PlanController.php';
require APP_PATH . '/controllers/Super/SettingController.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('shoppane');
    session_start();
}

header('Content-Type: text/html; charset=utf-8');

function detect_base_path(): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $dir = rtrim(dirname($script), '/');
    if (str_ends_with($dir, '/public')) {
        $dir = substr($dir, 0, -7);
    }
    if ($dir === '/' || $dir === '\\' || $dir === '.') {
        return '';
    }
    return $dir;
}

define('BASE_PATH', detect_base_path());

function request_path(): string
{
    $uri = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
    $uri = rawurldecode($uri);
    $base = BASE_PATH;

    if ($base !== '' && str_starts_with($uri, $base)) {
        $uri = substr($uri, strlen($base)) ?: '/';
    }

    if (str_starts_with($uri, '/public/')) {
        $uri = substr($uri, 7) ?: '/';
    }

    $uri = '/' . trim($uri, '/');
    if ($uri === '/index.php' || str_starts_with($uri, '/index.php/')) {
        $clean = substr($uri, strlen('/index.php')) ?: '/';
        redirect(ltrim($clean, '/'), 301);
    }

    return $uri === '' ? '/' : $uri;
}

$GLOBALS['request_path'] = request_path();
Shop::migrateKalekiToOwnHost();
if (is_platform_host() || is_platform_path($GLOBALS['request_path'])) {
    $GLOBALS['platform'] = true;
} else {
    $GLOBALS['platform'] = false;
    Shop::resolve();
    db();
}
