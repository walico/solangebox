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
        if (SuperAuth::check()) {
            redirect('superadmin');
        }

        layout('platform', 'platform/login', [
            'title' => 'Log in',
            'platform_name' => (string) config('platform.name', 'ShopPane'),
            'tenant_base_domain' => (string) config('platform.tenant_base_domain', 'localhost'),
        ]);
    }

    /**
     * Unified username + password login:
     * - Checks superadmin_users first -> redirects to /superadmin.
     * - Otherwise finds the matching shop admin across active shops and hands off to that shop's host.
     */
    public function login(): void
    {
        Csrf::verify();

        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        remember_old(['username' => $username]);

        if ($username === '' || $password === '') {
            flash('error', 'Enter your username and password.');
            redirect('login');
        }

        if (LoginRateLimiter::tooMany('platform', $username)) {
            flash('error', LoginRateLimiter::message());
            redirect('login');
        }

        if (SuperAuth::attempt($username, $password)) {
            LoginRateLimiter::hit('platform', $username, true);
            AuditLog::record('login.success', 'superadmin', SuperAuth::id(), $username);
            clear_old();
            flash('success', 'Welcome back.');
            redirect('superadmin');
        }

        $match = $this->findShopAdmin($username, $password);
        if ($match === null) {
            LoginRateLimiter::hit('platform', $username, false);
            flash('error', 'Those details did not match.');
            redirect('login');
        }

        LoginRateLimiter::hit('platform', $username, true);

        clear_old();
        $token = HandoffService::issue($match['shop_id'], $match['admin_id']);
        header(
            'Location: ' . tenant_absolute_url($match['host'], 'admin/handoff?token=' . $token),
            true,
            302
        );
        exit;
    }

    /** @return array{shop_id:int, admin_id:int, host:string}|null */
    private function findShopAdmin(string $username, string $password): ?array
    {
        $shops = Shop::central()->query(
            "SELECT s.id, s.db_file, d.host
             FROM shops s
             JOIN shop_domains d ON d.shop_id = s.id
             WHERE s.status = 'active'
             ORDER BY s.id ASC"
        )->fetchAll();

        $needle = strtolower($username);
        foreach ($shops as $shop) {
            $pdo = Shop::openDatabaseFile((string) $shop['db_file']);
            if ($pdo === null) {
                continue;
            }
            $stmt = $pdo->prepare(
                'SELECT id, password_hash, is_active, login_enabled FROM admin_users WHERE LOWER(username) = :u LIMIT 1'
            );
            $stmt->execute(['u' => $needle]);
            $user = $stmt->fetch();
            if (!$user) {
                continue;
            }
            if ((int) ($user['is_active'] ?? 1) !== 1 || (int) ($user['login_enabled'] ?? 1) !== 1) {
                return null;
            }
            if (!password_verify($password, (string) $user['password_hash'])) {
                return null;
            }
            return [
                'shop_id' => (int) $shop['id'],
                'admin_id' => (int) $user['id'],
                'host' => (string) $shop['host'],
            ];
        }

        return null;
    }
}
