<?php

declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('APP_PATH', ROOT_PATH . '/app');

$GLOBALS['app_config'] = require APP_PATH . '/config.php';
date_default_timezone_set((string) ($GLOBALS['app_config']['timezone'] ?? 'UTC'));

$appEnv = (string) ($GLOBALS['app_config']['env'] ?? 'local');
if ($appEnv === 'production') {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
} else {
    ini_set('display_errors', '1');
}
error_reporting(E_ALL);

$appLog = static function (string $message): void {
    $dir = ROOT_PATH . '/storage';
    if (!is_dir($dir)) {
        return;
    }
    @file_put_contents(
        $dir . '/app.log',
        '[' . date('c') . '] ' . $message . "\n",
        FILE_APPEND | LOCK_EX
    );
};

set_error_handler(static function (int $severity, string $message, string $file, int $line) use ($appLog, $appEnv): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    $appLog($message . ' in ' . $file . ':' . $line);
    if ($appEnv === 'production') {
        return true;
    }
    return false;
});

set_exception_handler(static function (Throwable $e) use ($appLog, $appEnv): void {
    $appLog($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    if ($appEnv === 'production') {
        echo 'Something went wrong. Please try again.';
        return;
    }
    echo htmlspecialchars($e->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
});

require APP_PATH . '/helpers.php';
require APP_PATH . '/Core/Shop.php';
require APP_PATH . '/Permissions.php';
require APP_PATH . '/Migrate.php';
require APP_PATH . '/db.php';
require APP_PATH . '/Router.php';
require APP_PATH . '/Csrf.php';
require APP_PATH . '/Auth.php';
require APP_PATH . '/SuperAuth.php';
require APP_PATH . '/LoginRateLimiter.php';
require APP_PATH . '/AuditLog.php';
require APP_PATH . '/Mailer.php';
require APP_PATH . '/Cart.php';
require APP_PATH . '/Upload.php';
require APP_PATH . '/models/AdminUser.php';
require APP_PATH . '/models/SuperAdminUser.php';
require APP_PATH . '/models/Feature.php';
require APP_PATH . '/models/Plan.php';
require APP_PATH . '/models/Setting.php';
require APP_PATH . '/Services/DiscountService.php';
require APP_PATH . '/Services/ProductService.php';
require APP_PATH . '/Services/OrderService.php';
require APP_PATH . '/Services/TenantService.php';
require APP_PATH . '/Services/HandoffService.php';
require APP_PATH . '/Services/BillingService.php';
require APP_PATH . '/Services/PasswordResetService.php';
require APP_PATH . '/Services/ReportService.php';
require APP_PATH . '/Services/PlatformReportService.php';
require APP_PATH . '/Services/NotificationService.php';
require APP_PATH . '/Services/BrandService.php';
require APP_PATH . '/Services/ThemeService.php';
require APP_PATH . '/Services/ShopAdminService.php';
require APP_PATH . '/Services/ShippingService.php';
require APP_PATH . '/Services/PosService.php';
require APP_PATH . '/Services/FinanceService.php';
require APP_PATH . '/Services/ShopActivity.php';
require APP_PATH . '/Services/MemberService.php';
require APP_PATH . '/Services/CashService.php';
require APP_PATH . '/Services/ExportService.php';
require APP_PATH . '/Services/DeviceService.php';
require APP_PATH . '/Services/PayrollService.php';
require APP_PATH . '/Services/PinService.php';
require APP_PATH . '/Services/UndoService.php';
require APP_PATH . '/Support/HelpArticles.php';
require APP_PATH . '/Api/PublicApi.php';
require APP_PATH . '/Api/ApiClient.php';
require APP_PATH . '/Api/Storefront.php';
require APP_PATH . '/models/Order.php';
require APP_PATH . '/models/Customer.php';
require APP_PATH . '/payments/PaymentGateway.php';
require APP_PATH . '/payments/SandboxGateway.php';
require APP_PATH . '/payments/PayChanguGateway.php';
require APP_PATH . '/controllers/PayChanguWebhookController.php';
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
require APP_PATH . '/controllers/Admin/CustomerOrderController.php';
require APP_PATH . '/controllers/Admin/CustomerController.php';
require APP_PATH . '/controllers/Admin/InventoryController.php';
require APP_PATH . '/controllers/Admin/SettingController.php';
require APP_PATH . '/controllers/Admin/BrandController.php';
require APP_PATH . '/controllers/Admin/DiscountController.php';
require APP_PATH . '/controllers/Admin/ReportController.php';
require APP_PATH . '/controllers/Admin/UserController.php';
require APP_PATH . '/controllers/Admin/BillingController.php';
require APP_PATH . '/controllers/Admin/SearchController.php';
require APP_PATH . '/controllers/Admin/PosController.php';
require APP_PATH . '/controllers/Admin/ShippingController.php';
require APP_PATH . '/controllers/Admin/FinanceController.php';
require APP_PATH . '/controllers/Admin/PayoutController.php';
require APP_PATH . '/controllers/Admin/ArchiveController.php';
require APP_PATH . '/controllers/Admin/HelpController.php';
require APP_PATH . '/controllers/Admin/ActivityController.php';
require APP_PATH . '/controllers/Admin/PayrollController.php';
require APP_PATH . '/controllers/Super/AuthController.php';
require APP_PATH . '/controllers/Super/DashboardController.php';
require APP_PATH . '/controllers/Super/ShopController.php';
require APP_PATH . '/controllers/Super/PlanController.php';
require APP_PATH . '/controllers/Super/SettingController.php';
require APP_PATH . '/controllers/Super/BillingController.php';
require APP_PATH . '/controllers/Super/AuditController.php';
require APP_PATH . '/controllers/Super/TeamController.php';
require APP_PATH . '/controllers/PasswordResetController.php';
require APP_PATH . '/controllers/LegalController.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('shoppane');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => request_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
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
    BillingService::refresh(Shop::id());
    $fresh = BillingService::shopRow(Shop::id());
    if ($fresh) {
        $GLOBALS['shop'] = array_merge(Shop::current(), $fresh);
    }
    Auth::clearLockedSession();
    billing_guard_request();
}

function billing_guard_request(): void
{
    $path = $GLOBALS['request_path'] ?? '/';
    $adminPath = $path === '/admin' || str_starts_with($path, '/admin/');
    if ($adminPath) {
        $open = ['/admin/login', '/admin/handoff', '/admin/forgot', '/admin/reset', '/admin/logout'];
        if (in_array($path, $open, true) || str_starts_with($path, '/admin/billing')) {
            return;
        }
        if (Auth::check() && BillingService::adminRestricted()) {
            flash('error', 'Pay the open invoice to keep using the shop admin.');
            redirect('admin/billing');
        }
        return;
    }

    if (!BillingService::storefrontOpen()) {
        http_response_code(503);
        header('Content-Type: text/html; charset=utf-8');
        $name = e((string) (Shop::current()['name'] ?? 'This shop'));
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . $name . '</title></head><body style="font-family:Inter,sans-serif;background:#fafafa;color:#2f3138;display:grid;place-items:center;min-height:100vh;margin:0"><main style="max-width:420px;padding:32px;background:#fff;border:1px solid #ececec;border-radius:16px"><h1 style="margin:0 0 8px;font-size:1.4rem">' . $name . ' is paused</h1><p style="margin:0;color:#878787">This shop is temporarily unavailable while billing is updated. Please check back soon.</p></main></body></html>';
        exit;
    }
}
