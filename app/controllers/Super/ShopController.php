<?php

declare(strict_types=1);

final class SuperShopController
{
    public function index(): void
    {
        SuperAuth::requireLogin();
        $filters = [
            'q' => trim((string) ($_GET['q'] ?? '')),
            'status' => (string) ($_GET['status'] ?? ''),
            'plan_id' => (int) ($_GET['plan_id'] ?? 0),
        ];
        layout('superadmin', 'superadmin/shops/index', [
            'title' => 'Shops',
            'shops' => ShopAdminService::all($filters),
            'plans' => Plan::all(),
            'filters' => $filters,
        ]);
    }

    public function show(string $id): void
    {
        SuperAuth::requireLogin();
        $shop = ShopAdminService::find((int) $id);
        if (!$shop) {
            http_response_code(404);
            layout('superadmin', 'superadmin/404', ['title' => 'Not found']);
            return;
        }
        layout('superadmin', 'superadmin/shops/show', [
            'title' => $shop['name'],
            'shop' => $shop,
            'plans' => Plan::all(true),
            'addons' => ShopAdminService::knownAddons(),
        ]);
    }

    public function update(string $id): void
    {
        SuperAuth::requireLogin();
        Csrf::verify();
        $shop = ShopAdminService::find((int) $id);
        if (!$shop) {
            redirect('superadmin/shops');
        }
        try {
            ShopAdminService::setStatus((int) $id, (string) ($_POST['status'] ?? 'active'));
            ShopAdminService::setPlan((int) $id, (int) ($_POST['plan_id'] ?? 0));
            foreach (ShopAdminService::knownAddons() as $addon) {
                ShopAdminService::setAddon((int) $id, $addon, !empty($_POST['addons'][$addon]));
            }
            flash('success', 'Shop updated.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('superadmin/shops/' . $id);
    }
}
