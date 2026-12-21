<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$router = new Router();

if (is_platform()) {
    $router->get('/', [PlatformController::class, 'home']);
    $router->get('/login', [PlatformController::class, 'showLogin']);
    $router->post('/login', [PlatformController::class, 'login']);
    $router->get('/signup', [SignupController::class, 'show']);
    $router->post('/signup', [SignupController::class, 'store']);

    $router->get('/superadmin/login', [SuperAuthController::class, 'showLogin']);
    $router->post('/superadmin/login', [SuperAuthController::class, 'login']);
    $router->post('/superadmin/logout', [SuperAuthController::class, 'logout']);
    $router->get('/superadmin', [SuperDashboardController::class, 'index']);
    $router->get('/superadmin/analytics', [SuperDashboardController::class, 'analytics']);
    $router->get('/superadmin/shops', [SuperShopController::class, 'index']);
    $router->get('/superadmin/shops/{id}', [SuperShopController::class, 'show']);
    $router->post('/superadmin/shops/{id}', [SuperShopController::class, 'update']);
    $router->get('/superadmin/plans', [SuperPlanController::class, 'index']);
    $router->get('/superadmin/plans/new', [SuperPlanController::class, 'create']);
    $router->post('/superadmin/plans', [SuperPlanController::class, 'store']);
    $router->get('/superadmin/plans/{id}', [SuperPlanController::class, 'edit']);
    $router->post('/superadmin/plans/{id}', [SuperPlanController::class, 'update']);
    $router->get('/superadmin/settings', [SuperSettingController::class, 'edit']);
    $router->post('/superadmin/settings', [SuperSettingController::class, 'update']);

    $router->dispatch(request_method(), current_path());
    exit;
}

$router->get('/', [StoreController::class, 'home']);
$router->get('/shop', [StoreController::class, 'shop']);
$router->get('/collections', [StoreController::class, 'collections']);
$router->get('/blog', [StoreController::class, 'blog']);
$router->get('/blog/{slug}', [StoreController::class, 'blogPost']);
$router->get('/about', [StoreController::class, 'about']);
$router->get('/contact', [StoreController::class, 'contact']);
$router->post('/contact', [StoreController::class, 'sendContact']);
$router->get('/delivery', [StoreController::class, 'delivery']);
$router->post('/newsletter', [StoreController::class, 'newsletter']);
$router->get('/search', [StoreController::class, 'search']);
$router->get('/category/{slug}', [StoreController::class, 'category']);
$router->get('/product/{slug}', [StoreController::class, 'product']);

$router->get('/api/products', [PublicApi::class, 'products']);
$router->get('/api/products/{slug}', [PublicApi::class, 'product']);
$router->get('/api/categories', [PublicApi::class, 'categories']);
$router->get('/api/categories/{slug}', [PublicApi::class, 'category']);
$router->get('/api/settings', [PublicApi::class, 'settings']);
$router->get('/api/cart', [PublicApi::class, 'cart']);
$router->post('/api/cart', [PublicApi::class, 'addToCart']);
$router->post('/api/cart/update', [PublicApi::class, 'updateCart']);
$router->post('/api/cart/remove', [PublicApi::class, 'removeFromCart']);
$router->post('/api/orders', [PublicApi::class, 'placeOrder']);
$router->get('/api/orders/{token}', [PublicApi::class, 'order']);
$router->post('/api/payments/sandbox', [PublicApi::class, 'sandboxPayment']);

$router->get('/cart', [CartController::class, 'show']);
$router->post('/cart/add', [CartController::class, 'add']);
$router->post('/cart/update', [CartController::class, 'update']);
$router->post('/cart/remove', [CartController::class, 'remove']);

$router->get('/checkout', [CheckoutController::class, 'show']);
$router->post('/checkout', [CheckoutController::class, 'place']);
$router->get('/pay/sandbox/{token}', [CheckoutController::class, 'sandbox']);
$router->post('/pay/sandbox/{token}', [CheckoutController::class, 'sandboxReturn']);
$router->get('/order/{token}', [CheckoutController::class, 'confirmation']);

$router->get('/admin/login', [AdminAuthController::class, 'showLogin']);
$router->post('/admin/login', [AdminAuthController::class, 'login']);
$router->post('/admin/logout', [AdminAuthController::class, 'logout']);
$router->get('/admin', [AdminDashboardController::class, 'index']);
$router->get('/admin/search', [AdminSearchController::class, 'index']);
$router->get('/admin/notifications', [AdminSearchController::class, 'notifications']);
$router->get('/admin/reports', [AdminReportController::class, 'index']);
$router->get('/admin/reports/export', [AdminReportController::class, 'export']);

$router->get('/admin/products', [AdminProductController::class, 'index']);
$router->get('/admin/products/new', [AdminProductController::class, 'create']);
$router->post('/admin/products', [AdminProductController::class, 'store']);
$router->get('/admin/products/{id}/edit', [AdminProductController::class, 'edit']);
$router->post('/admin/products/{id}', [AdminProductController::class, 'update']);
$router->post('/admin/products/{id}/delete', [AdminProductController::class, 'destroy']);
$router->post('/admin/products/{id}/images/delete', [AdminProductController::class, 'deleteImage']);

$router->get('/admin/categories', [AdminCategoryController::class, 'index']);
$router->post('/admin/categories', [AdminCategoryController::class, 'store']);
$router->post('/admin/categories/{id}', [AdminCategoryController::class, 'update']);
$router->post('/admin/categories/{id}/delete', [AdminCategoryController::class, 'destroy']);

$router->get('/admin/brands', [AdminBrandController::class, 'index']);
$router->post('/admin/brands', [AdminBrandController::class, 'store']);
$router->post('/admin/brands/{id}', [AdminBrandController::class, 'update']);
$router->post('/admin/brands/{id}/delete', [AdminBrandController::class, 'destroy']);

$router->get('/admin/discounts', [AdminDiscountController::class, 'index']);
$router->get('/admin/discounts/new', [AdminDiscountController::class, 'create']);
$router->post('/admin/discounts', [AdminDiscountController::class, 'store']);
$router->get('/admin/discounts/{id}', [AdminDiscountController::class, 'edit']);
$router->post('/admin/discounts/{id}', [AdminDiscountController::class, 'update']);
$router->post('/admin/discounts/{id}/delete', [AdminDiscountController::class, 'destroy']);

$router->get('/admin/users', [AdminUserController::class, 'index']);
$router->get('/admin/users/new', [AdminUserController::class, 'create']);
$router->post('/admin/users', [AdminUserController::class, 'store']);
$router->get('/admin/users/{id}', [AdminUserController::class, 'edit']);
$router->post('/admin/users/{id}', [AdminUserController::class, 'update']);
$router->post('/admin/users/{id}/delete', [AdminUserController::class, 'destroy']);

$router->get('/admin/orders', [AdminOrderController::class, 'index']);
$router->get('/admin/orders/{id}', [AdminOrderController::class, 'show']);
$router->post('/admin/orders/{id}/status', [AdminOrderController::class, 'updateStatus']);
$router->post('/admin/orders/{id}/contact', [AdminOrderController::class, 'updateContact']);

$router->get('/admin/customers', [AdminCustomerController::class, 'index']);
$router->get('/admin/customers/{id}', [AdminCustomerController::class, 'show']);

$router->get('/admin/inventory', [AdminInventoryController::class, 'index']);
$router->post('/admin/inventory', [AdminInventoryController::class, 'update']);

$router->get('/admin/settings', [AdminSettingController::class, 'edit']);
$router->post('/admin/settings', [AdminSettingController::class, 'update']);
$router->post('/admin/account/password', [AdminSettingController::class, 'password']);

$router->dispatch(request_method(), current_path());
