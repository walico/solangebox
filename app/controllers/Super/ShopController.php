<?php

declare(strict_types=1);

final class SuperShopController
{
    public function index(): void
    {
        SuperAuth::requireArea('shops');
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

    public function create(): void
    {
        SuperAuth::requireArea('shops');
        layout('superadmin', 'superadmin/shops/form', [
            'title' => 'Add shop',
            'plans' => Plan::all(true),
        ]);
    }

    public function store(): void
    {
        SuperAuth::requireArea('shops');
        Csrf::verify();
        try {
            $created = TenantService::create([
                'shop_name' => trim((string) ($_POST['shop_name'] ?? '')),
                'slug' => trim((string) ($_POST['slug'] ?? '')),
                'username' => trim((string) ($_POST['username'] ?? '')),
                'password' => (string) ($_POST['password'] ?? ''),
                'password_confirm' => (string) ($_POST['password_confirm'] ?? ''),
                'admin_name' => trim((string) ($_POST['admin_name'] ?? '')),
                'phone' => trim((string) ($_POST['phone'] ?? '')),
                'email' => trim((string) ($_POST['email'] ?? '')),
                'plan' => trim((string) ($_POST['plan'] ?? 'starter')),
                'currency' => 'MWK',
            ]);
            AuditLog::record('shop.created', 'shop', (int) $created['shop']['id'], (string) $created['shop']['slug']);
            flash('success', 'Shop created.');
            redirect('superadmin/shops/' . $created['shop']['id']);
        } catch (Throwable $e) {
            remember_old($_POST);
            flash('error', $e->getMessage());
            redirect('superadmin/shops/new');
        }
    }

    public function show(string $id): void
    {
        SuperAuth::requireArea('shops');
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
            'billing' => BillingService::snapshot((int) $id),
            'features' => Feature::catalog(),
            'overrides' => Shop::featureOverrides($shop),
        ]);
    }

    public function update(string $id): void
    {
        SuperAuth::requireArea('shops');
        Csrf::verify();
        $shop = ShopAdminService::find((int) $id);
        if (!$shop) {
            redirect('superadmin/shops');
        }
        try {
            ShopAdminService::setStatus((int) $id, (string) ($_POST['status'] ?? 'active'));
            BillingService::changePlan((int) $id, (int) ($_POST['plan_id'] ?? 0));
            foreach (ShopAdminService::knownAddons() as $addon) {
                ShopAdminService::setAddon((int) $id, $addon, !empty($_POST['addons'][$addon]));
            }
            AuditLog::record(
                'shop.updated',
                'shop',
                (int) $id,
                'status=' . (string) ($_POST['status'] ?? '') . ' plan=' . (int) ($_POST['plan_id'] ?? 0)
            );
            flash('success', 'Shop updated.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('superadmin/shops/' . $id);
    }

    public function impersonate(string $id): void
    {
        SuperAuth::requireArea('shops');
        Csrf::verify();
        $shop = ShopAdminService::find((int) $id);
        $ownerId = ShopAdminService::ownerUserId((int) $id);
        if (!$shop || $ownerId === null || empty($shop['host'])) {
            flash('error', 'Could not sign in as the shop owner.');
            redirect('superadmin/shops/' . $id);
        }
        AuditLog::record('shop.impersonated', 'shop', (int) $id, (string) $shop['slug']);
        $token = HandoffService::issue((int) $id, $ownerId);
        header('Location: ' . tenant_absolute_url((string) $shop['host'], 'admin/handoff?token=' . $token), true, 302);
        exit;
    }

    public function export(string $id): void
    {
        SuperAuth::requireArea('shops');
        $shop = ShopAdminService::find((int) $id);
        if (!$shop) {
            redirect('superadmin/shops');
        }
        $path = ShopAdminService::exportPath((int) $id);
        AuditLog::record('shop.exported', 'shop', (int) $id, (string) $shop['slug']);
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $shop['slug'] . '.sqlite"');
        header('Content-Length: ' . (string) filesize($path));
        readfile($path);
        exit;
    }

    public function destroy(string $id): void
    {
        SuperAuth::requireArea('shops');
        Csrf::verify();
        try {
            ShopAdminService::delete((int) $id, (string) ($_POST['confirm_slug'] ?? ''));
            AuditLog::record('shop.deleted', 'shop', (int) $id, (string) ($_POST['confirm_slug'] ?? ''));
            flash('success', 'Shop deleted.');
            redirect('superadmin/shops');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
            redirect('superadmin/shops/' . $id);
        }
    }

    public function staff(string $id): void
    {
        SuperAuth::requireArea('shops');
        Csrf::verify();
        try {
            $userId = (int) ($_POST['user_id'] ?? 0);
            $action = (string) ($_POST['action'] ?? '');
            if ($action === 'unlock') {
                ShopAdminService::unlockOwner((int) $id, $userId);
            } elseif ($action === 'deactivate') {
                ShopAdminService::setStaffActive((int) $id, $userId, false);
            } elseif ($action === 'activate') {
                ShopAdminService::setStaffActive((int) $id, $userId, true);
            } elseif ($action === 'reset') {
                $shop = ShopAdminService::find((int) $id);
                $member = null;
                foreach (($shop['staff'] ?? []) as $row) {
                    if ((int) $row['id'] === $userId) {
                        $member = $row;
                        break;
                    }
                }
                if (!$member) {
                    throw new RuntimeException('Staff member not found.');
                }
                PasswordResetService::requestShopFor((int) $id, (string) $member['username']);
            } else {
                throw new InvalidArgumentException('Unknown staff action.');
            }
            AuditLog::record('shop.staff', 'shop', (int) $id, $action . ':' . $userId);
            flash('success', 'Staff updated.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('superadmin/shops/' . $id);
    }

    public function addDomain(string $id): void
    {
        SuperAuth::requireArea('shops');
        Csrf::verify();
        try {
            ShopAdminService::addCustomDomain((int) $id, (string) ($_POST['host'] ?? ''));
            AuditLog::record('shop.domain_added', 'shop', (int) $id, (string) ($_POST['host'] ?? ''));
            flash('success', 'Domain added. Add the TXT record, then verify it.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('superadmin/shops/' . $id);
    }

    public function verifyDomain(string $id): void
    {
        SuperAuth::requireArea('shops');
        Csrf::verify();
        try {
            ShopAdminService::verifyCustomDomain((int) $id, (int) ($_POST['domain_id'] ?? 0));
            AuditLog::record('shop.domain_verified', 'shop', (int) $id, null);
            flash('success', 'Domain verified.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('superadmin/shops/' . $id);
    }

    public function removeDomain(string $id): void
    {
        SuperAuth::requireArea('shops');
        Csrf::verify();
        ShopAdminService::removeCustomDomain((int) $id, (int) ($_POST['domain_id'] ?? 0));
        AuditLog::record('shop.domain_removed', 'shop', (int) $id, null);
        flash('success', 'Domain removed.');
        redirect('superadmin/shops/' . $id);
    }

    public function features(string $id): void
    {
        SuperAuth::requireArea('plans');
        Csrf::verify();
        $shop = ShopAdminService::find((int) $id);
        if (!$shop) {
            redirect('superadmin/shops');
        }
        $posted = $_POST['overrides'] ?? [];
        if (!is_array($posted)) {
            $posted = [];
        }
        foreach (Feature::keys() as $key) {
            $mode = (string) ($posted[$key] ?? 'default');
            Shop::setFeatureOverride((int) $id, $key, $mode);
        }
        AuditLog::record('shop.features', 'shop', (int) $id, 'Feature overrides saved');
        flash('success', 'Shop features updated.');
        redirect('superadmin/shops/' . $id);
    }

    public function changePackage(string $id): void
    {
        SuperAuth::requireArea('plans');
        Csrf::verify();
        $shop = ShopAdminService::find((int) $id);
        if (!$shop) {
            redirect('superadmin/shops');
        }
        try {
            $planId = (int) ($_POST['plan_id'] ?? 0);
            $mode = (string) ($_POST['apply_mode'] ?? 'now');
            $plan = Plan::find($planId);
            if (!$plan) {
                throw new InvalidArgumentException('Choose a valid package.');
            }
            if ($mode === 'invoice') {
                $current = Plan::find((int) ($shop['plan_id'] ?? 0));
                if ((int) $plan['price_monthly'] > (int) ($current['price_monthly'] ?? 0)) {
                    $invoice = BillingService::requestUpgrade((int) $id, $planId);
                    AuditLog::record('shop.upgrade_invoice', 'shop', (int) $id, $invoice['number']);
                    flash('success', 'Upgrade invoice ' . $invoice['number'] . ' is ready. Features unlock when it is paid.');
                } else {
                    BillingService::scheduleDowngrade((int) $id, $planId);
                    AuditLog::record('shop.downgrade_scheduled', 'shop', (int) $id, $plan['name']);
                    flash('success', 'Package change scheduled for the next billing period.');
                }
            } else {
                BillingService::changePlan((int) $id, $planId);
                AuditLog::record('shop.plan_changed', 'shop', (int) $id, $plan['name']);
                flash('success', 'Package applied immediately.');
            }
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('superadmin/shops/' . $id);
    }

    public function demo(string $id): void
    {
        SuperAuth::requireArea('shops');
        Csrf::verify();
        $shop = ShopAdminService::find((int) $id);
        if (!$shop) {
            redirect('superadmin/shops');
        }
        require_once ROOT_PATH . '/scripts/seed-demo-lib.php';
        try {
            $action = (string) ($_POST['action'] ?? 'load');
            if ($action === 'remove') {
                $removed = DemoSeeder::remove((int) $id);
                AuditLog::record('shop.demo_removed', 'shop', (int) $id, (string) $removed);
                flash('success', 'Demo rows removed. Live shop data was left in place.');
            } else {
                DemoSeeder::seed((int) $id, !empty($_POST['force']));
                AuditLog::record('shop.demo_loaded', 'shop', (int) $id, (string) $shop['slug']);
                flash('success', 'Demo data added. Existing products and orders were kept.');
            }
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('superadmin/shops/' . $id);
    }
}
