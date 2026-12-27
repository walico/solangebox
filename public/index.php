<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$router = new Router();

if (is_platform()) {
    $router->get('/', [PlatformController::class, 'home']);
    $router->get('/login', [PlatformController::class, 'showLogin']);
    $router->post('/login', [PlatformController::class, 'login']);
    $router->get('/forgot', [PasswordResetController::class, 'showForgot']);
    $router->post('/forgot', [PasswordResetController::class, 'sendForgot']);
    $router->get('/reset', [PasswordResetController::class, 'showReset']);
    $router->post('/reset', [PasswordResetController::class, 'saveReset']);
    $router->get('/signup', [SignupController::class, 'show']);
    $router->post('/signup', [SignupController::class, 'store']);
    $router->get('/pricing', [LegalController::class, 'pricing']);
    $router->get('/terms', [LegalController::class, 'terms']);
    $router->get('/privacy', [LegalController::class, 'privacy']);
    $router->get('/refunds', [LegalController::class, 'refunds']);

    $router->get('/superadmin/login', [SuperAuthController::class, 'showLogin']);
    $router->post('/superadmin/login', [SuperAuthController::class, 'login']);
    $router->post('/superadmin/logout', [SuperAuthController::class, 'logout']);
    $router->get('/superadmin', [SuperDashboardController::class, 'index']);
    $router->get('/superadmin/analytics', [SuperDashboardController::class, 'analytics']);
    $router->get('/superadmin/shops', [SuperShopController::class, 'index']);
    $router->get('/superadmin/shops/new', [SuperShopController::class, 'create']);
    $router->post('/superadmin/shops', [SuperShopController::class, 'store']);
    $router->get('/superadmin/shops/{id}', [SuperShopController::class, 'show']);
    $router->post('/superadmin/shops/{id}', [SuperShopController::class, 'update']);
    $router->post('/superadmin/shops/{id}/impersonate', [SuperShopController::class, 'impersonate']);
    $router->get('/superadmin/shops/{id}/export', [SuperShopController::class, 'export']);
    $router->post('/superadmin/shops/{id}/delete', [SuperShopController::class, 'destroy']);
    $router->post('/superadmin/shops/{id}/staff', [SuperShopController::class, 'staff']);
    $router->post('/superadmin/shops/{id}/domains', [SuperShopController::class, 'addDomain']);
    $router->post('/superadmin/shops/{id}/domains/verify', [SuperShopController::class, 'verifyDomain']);
    $router->post('/superadmin/shops/{id}/domains/remove', [SuperShopController::class, 'removeDomain']);
    $router->post('/superadmin/shops/{id}/features', [SuperShopController::class, 'features']);
    $router->post('/superadmin/shops/{id}/package', [SuperShopController::class, 'changePackage']);
    $router->post('/superadmin/shops/{id}/demo', [SuperShopController::class, 'demo']);
    $router->get('/superadmin/audit', [SuperAuditController::class, 'index']);
    $router->get('/superadmin/team', [SuperTeamController::class, 'index']);
    $router->post('/superadmin/team', [SuperTeamController::class, 'store']);
    $router->post('/superadmin/team/{id}', [SuperTeamController::class, 'update']);
    $router->get('/superadmin/plans', [SuperPlanController::class, 'index']);
    $router->post('/superadmin/plans/matrix', [SuperPlanController::class, 'saveMatrix']);
    $router->get('/superadmin/plans/new', [SuperPlanController::class, 'create']);
    $router->post('/superadmin/plans', [SuperPlanController::class, 'store']);
    $router->get('/superadmin/plans/{id}', [SuperPlanController::class, 'edit']);
    $router->post('/superadmin/plans/{id}', [SuperPlanController::class, 'update']);
    $router->post('/superadmin/plans/{id}/archive', [SuperPlanController::class, 'archive']);
    $router->post('/superadmin/plans/{id}/delete', [SuperPlanController::class, 'destroy']);
    $router->get('/superadmin/billing', [SuperBillingController::class, 'index']);
    $router->get('/superadmin/billing/{id}', [SuperBillingController::class, 'show']);
    $router->post('/superadmin/billing/{id}/paid', [SuperBillingController::class, 'markPaid']);
    $router->post('/superadmin/shops/{id}/invoice', [SuperBillingController::class, 'issue']);
    $router->post('/superadmin/shops/{id}/trial', [SuperBillingController::class, 'extendTrial']);
    $router->get('/superadmin/settings', [SuperSettingController::class, 'edit']);
    $router->post('/superadmin/settings', [SuperSettingController::class, 'update']);
    $router->post('/webhooks/paychangu/billing', [PayChanguWebhookController::class, 'billing']);
    $router->post('/webhooks/paychangu/order', [PayChanguWebhookController::class, 'order']);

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
$router->get('/pay/paychangu', [CheckoutController::class, 'paychanguReturn']);
$router->post('/pay/paychangu', [CheckoutController::class, 'paychanguReturn']);
$router->post('/webhooks/paychangu/order', [PayChanguWebhookController::class, 'order']);
$router->post('/webhooks/paychangu/billing', [PayChanguWebhookController::class, 'billing']);
$router->get('/order/{token}', [CheckoutController::class, 'confirmation']);

$router->get('/admin/login', [AdminAuthController::class, 'showLogin']);
$router->post('/admin/login', [AdminAuthController::class, 'login']);
$router->get('/admin/forgot', [PasswordResetController::class, 'showShopForgot']);
$router->post('/admin/forgot', [PasswordResetController::class, 'sendShopForgot']);
$router->get('/admin/reset', [PasswordResetController::class, 'showShopReset']);
$router->post('/admin/reset', [PasswordResetController::class, 'saveShopReset']);
$router->get('/admin/handoff', [AdminAuthController::class, 'handoff']);
$router->post('/admin/logout', [AdminAuthController::class, 'logout']);
$router->get('/admin/billing', [AdminBillingController::class, 'index']);
$router->post('/admin/billing/plan', [AdminBillingController::class, 'changePlan']);
$router->post('/admin/billing/downgrade/cancel', [AdminBillingController::class, 'cancelDowngrade']);
$router->post('/admin/billing/invoices/{id}/pay', [AdminBillingController::class, 'pay']);
$router->get('/admin/billing/pay/{token}', [AdminBillingController::class, 'sandbox']);
$router->post('/admin/billing/pay/{token}', [AdminBillingController::class, 'sandboxReturn']);
$router->get('/admin', [AdminDashboardController::class, 'index']);
$router->get('/admin/search', [AdminSearchController::class, 'index']);
$router->get('/admin/notifications', [AdminSearchController::class, 'notifications']);
$router->get('/admin/reports', [AdminReportController::class, 'index']);
$router->get('/admin/reports/export', [AdminReportController::class, 'export']);

$router->get('/admin/products', [AdminProductController::class, 'index']);
$router->get('/admin/products/new', [AdminProductController::class, 'create']);
$router->post('/admin/products', [AdminProductController::class, 'store']);
$router->post('/admin/products/count', [AdminProductController::class, 'countStock']);
$router->post('/admin/products/reorder', [AdminProductController::class, 'reorder']);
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
$router->post('/admin/users/permissions', [AdminUserController::class, 'saveRolePermissions']);
$router->get('/admin/users/roles/new', [AdminUserController::class, 'createRole']);
$router->post('/admin/users/roles', [AdminUserController::class, 'storeRole']);
$router->get('/admin/users/roles/{key}', [AdminUserController::class, 'editRole']);
$router->post('/admin/users/roles/{key}', [AdminUserController::class, 'updateRole']);
$router->post('/admin/users/roles/{key}/delete', [AdminUserController::class, 'deleteRole']);
$router->post('/admin/users/reconnect', [AdminUserController::class, 'reconnectTill']);
$router->post('/admin/users/{id}/role', [AdminUserController::class, 'saveRole']);
$router->post('/admin/users/{id}/access', [AdminUserController::class, 'saveAccess']);
$router->post('/admin/users/{id}/pin/generate', [AdminUserController::class, 'generatePin']);
$router->post('/admin/users/{id}/pin', [AdminUserController::class, 'resetPin']);
$router->get('/admin/users/{id}', [AdminUserController::class, 'edit']);
$router->post('/admin/users/{id}', [AdminUserController::class, 'update']);
$router->post('/admin/users/{id}/delete', [AdminUserController::class, 'destroy']);
$router->post('/admin/devices', [AdminUserController::class, 'addDevice']);
$router->get('/admin/devices/connect', [AdminUserController::class, 'showDeviceConnect']);
$router->post('/admin/devices/connect', [AdminUserController::class, 'connectDevice']);
$router->post('/admin/devices/{id}/pairing', [AdminUserController::class, 'renewDevicePairing']);
$router->post('/admin/devices/{id}/rename', [AdminUserController::class, 'renameDevice']);
$router->post('/admin/devices/{id}/forget', [AdminUserController::class, 'forgetDevice']);

$router->get('/admin/orders', [AdminOrderController::class, 'index']);
$router->post('/admin/orders/returns/{id}', [AdminOrderController::class, 'resolveReturn']);
$router->get('/admin/orders/{id}', [AdminOrderController::class, 'show']);
$router->post('/admin/orders/{id}/status', [AdminOrderController::class, 'updateStatus']);
$router->post('/admin/orders/{id}/contact', [AdminOrderController::class, 'updateContact']);
$router->post('/admin/orders/{id}/return', [AdminOrderController::class, 'requestReturn']);

$router->get('/admin/customers', [AdminCustomerController::class, 'index']);
$router->post('/admin/customers', [AdminCustomerController::class, 'store']);
$router->get('/admin/customers/{id}', [AdminCustomerController::class, 'show']);

$router->get('/admin/payroll', [AdminPayrollController::class, 'index']);
$router->post('/admin/payroll/employees', [AdminPayrollController::class, 'saveEmployee']);
$router->post('/admin/payroll/employees/import', [AdminPayrollController::class, 'importStaff']);
$router->post('/admin/payroll/employees/{id}/status', [AdminPayrollController::class, 'employeeStatus']);
$router->post('/admin/payroll/components', [AdminPayrollController::class, 'saveComponent']);
$router->post('/admin/payroll/components/{id}/status', [AdminPayrollController::class, 'componentStatus']);
$router->post('/admin/payroll/runs', [AdminPayrollController::class, 'createRun']);
$router->get('/admin/payroll/runs/{id}', [AdminPayrollController::class, 'show']);
$router->get('/admin/payroll/runs/{id}/export', [AdminPayrollController::class, 'export']);
$router->post('/admin/payroll/runs/{id}/sync', [AdminPayrollController::class, 'sync']);
$router->post('/admin/payroll/runs/{id}/finalize', [AdminPayrollController::class, 'finalize']);
$router->post('/admin/payroll/runs/{id}/pay', [AdminPayrollController::class, 'pay']);
$router->post('/admin/payroll/runs/{id}/items/{item}', [AdminPayrollController::class, 'updateItem']);
$router->post('/admin/payroll/runs/{id}/items/{item}/remove', [AdminPayrollController::class, 'removeItem']);
$router->get('/admin/payroll/runs/{id}/payslips/{item}', [AdminPayrollController::class, 'payslip']);

$router->get('/admin/payouts', [AdminPayoutController::class, 'index']);
$router->post('/admin/payouts/pay', [AdminPayoutController::class, 'pay']);
$router->post('/admin/payouts/categories', [AdminPayoutController::class, 'addCategory']);
$router->post('/admin/payouts/count', [AdminPayoutController::class, 'countDrawer']);
$router->post('/admin/payouts/deposits', [AdminPayoutController::class, 'deposit']);
$router->post('/admin/payouts/deposits/{id}', [AdminPayoutController::class, 'advanceDeposit']);

$router->get('/admin/archive', [AdminArchiveController::class, 'index']);
$router->get('/admin/archive/z/{id}', [AdminArchiveController::class, 'zreport']);
$router->post('/admin/archive/exports', [AdminArchiveController::class, 'createExport']);
$router->get('/admin/archive/exports/{id}', [AdminArchiveController::class, 'downloadExport']);
$router->post('/admin/archive/exports/{id}/delete', [AdminArchiveController::class, 'deleteExport']);

$router->get('/admin/help', [AdminHelpController::class, 'index']);
$router->post('/admin/help', [AdminHelpController::class, 'contact']);
$router->post('/admin/activity/theme', [AdminActivityController::class, 'theme']);
$router->get('/admin/devices/status', [AdminUserController::class, 'deviceStatus']);
$router->post('/admin/devices/heartbeat', [AdminActivityController::class, 'heartbeat']);
$router->post('/admin/pos/unlock', [AdminPosController::class, 'unlockTill']);

$router->get('/admin/inventory', [AdminInventoryController::class, 'index']);
$router->post('/admin/inventory', [AdminInventoryController::class, 'update']);

$router->get('/admin/pos', [AdminPosController::class, 'index']);
$router->post('/admin/pos/open', [AdminPosController::class, 'openTill']);
$router->post('/admin/pos/close', [AdminPosController::class, 'closeTill']);
$router->post('/admin/pos/sale', [AdminPosController::class, 'sale']);
$router->get('/admin/pos/receipt/{id}', [AdminPosController::class, 'receipt']);
$router->post('/admin/pos/receipt/{id}/email', [AdminPosController::class, 'emailReceipt']);
$router->get('/admin/pos/parked', [AdminPosController::class, 'parkedList']);
$router->post('/admin/pos/parked', [AdminPosController::class, 'park']);
$router->post('/admin/pos/parked/{id}/resume', [AdminPosController::class, 'resumeParked']);
$router->get('/admin/customer-orders', [AdminCustomerOrderController::class, 'index']);
$router->get('/admin/shipping', [AdminShippingController::class, 'index']);
$router->post('/admin/shipping/zones', [AdminShippingController::class, 'saveZone']);
$router->post('/admin/shipping/zones/delete', [AdminShippingController::class, 'deleteZone']);
$router->post('/admin/shipping/ready', [AdminShippingController::class, 'ready']);
$router->post('/admin/shipping/ship', [AdminShippingController::class, 'ship']);
$router->post('/admin/shipping/deliver', [AdminShippingController::class, 'deliver']);
$router->get('/admin/finance', [AdminFinanceController::class, 'index']);
$router->post('/admin/finance/expenses', [AdminFinanceController::class, 'saveExpense']);
$router->post('/admin/finance/expenses/delete', [AdminFinanceController::class, 'deleteExpense']);
$router->get('/admin/finance/export', [AdminFinanceController::class, 'export']);
$router->get('/admin/settings', [AdminSettingController::class, 'edit']);
$router->post('/admin/settings', [AdminSettingController::class, 'update']);
$router->get('/admin/settings/backup', [AdminSettingController::class, 'backup']);
$router->get('/admin/settings/export', [AdminSettingController::class, 'exportAll']);
$router->post('/admin/undo', [UndoService::class, 'undo']);
$router->post('/admin/account/password', [AdminSettingController::class, 'password']);
$router->get('/admin/account/pin', [AdminUserController::class, 'ownPin']);
$router->post('/admin/account/pin', [AdminUserController::class, 'saveOwnPin']);

$router->dispatch(request_method(), current_path());
