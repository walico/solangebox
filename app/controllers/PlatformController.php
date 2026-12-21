<?php

declare(strict_types=1);

final class PlatformController
{
    public function home(): void
    {
        $base = (string) config('platform.tenant_base_domain', 'localhost');
        layout('platform', 'platform/home', [
            'title' => 'Run your shop from one admin',
            'platform_name' => (string) config('platform.name', 'ShopPane'),
            'tenant_base_domain' => $base,
            'example_shop_url' => tenant_absolute_url('kaleki.' . $base, ''),
        ]);
    }

    public function showLogin(): void
    {
        layout('platform', 'platform/login', [
            'title' => 'Log in',
            'platform_name' => (string) config('platform.name', 'ShopPane'),
            'tenant_base_domain' => (string) config('platform.tenant_base_domain', 'localhost'),
        ]);
    }

    public function login(): void
    {
        Csrf::verify();

        $raw = trim((string) ($_POST['shop'] ?? ''));
        remember_old(['shop' => $raw]);

        $shop = $this->findShop($raw);
        if ($shop === null) {
            flash('error', 'We could not find that shop. Check the web address and try again.');
            redirect('login');
        }

        clear_old();
        header('Location: ' . tenant_absolute_url((string) $shop['host'], 'admin/login'), true, 302);
        exit;
    }

    /** @return array{slug:string, host:string}|null */
    private function findShop(string $input): ?array
    {
        $value = strtolower(trim($input));
        $value = preg_replace('#^https?://#', '', $value) ?? $value;
        $value = explode('/', $value)[0];
        $value = preg_replace('/:\d+$/', '', $value) ?? $value;

        $base = strtolower(trim((string) config('platform.tenant_base_domain', 'localhost')));
        if ($base !== '' && str_ends_with($value, '.' . $base)) {
            $value = substr($value, 0, -strlen('.' . $base));
        }

        $slug = TenantService::normalizeSlug($value);
        if ($slug === '') {
            return null;
        }

        $stmt = Shop::central()->prepare(
            'SELECT s.slug, d.host
             FROM shops s
             JOIN shop_domains d ON d.shop_id = s.id
             WHERE s.slug = :slug AND s.status = :status
             LIMIT 1'
        );
        $stmt->execute(['slug' => $slug, 'status' => 'active']);
        $shop = $stmt->fetch();

        return $shop ?: null;
    }
}
