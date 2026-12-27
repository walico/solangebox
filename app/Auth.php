<?php

declare(strict_types=1);

final class Auth
{
    public static function check(): bool
    {
        if (empty($_SESSION['admin_id']) || !isset($_SESSION['admin_shop_id'])) {
            return false;
        }
        if ((int) $_SESSION['admin_shop_id'] !== Shop::id()) {
            return false;
        }
        $user = self::user();
        return $user !== null && (int) ($user['is_active'] ?? 1) === 1 && (int) ($user['login_enabled'] ?? 1) === 1;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : null;
    }

    public static function user(): ?array
    {
        if (empty($_SESSION['admin_id']) || !isset($_SESSION['admin_shop_id'])) {
            return null;
        }
        if ((int) $_SESSION['admin_shop_id'] !== Shop::id()) {
            return null;
        }
        $user = AdminUser::find((int) $_SESSION['admin_id']);
        if ($user && (!empty($user['pin_locked'])
            || (int) ($user['pin_session_version'] ?? 0) !== (int) ($_SESSION['admin_pin_version'] ?? 0))) {
            return null;
        }
        return $user;
    }

    public static function clearLockedSession(): void
    {
        if (empty($_SESSION['admin_id']) || !isset($_SESSION['admin_shop_id'])
            || (int) $_SESSION['admin_shop_id'] !== Shop::id()) {
            return;
        }
        $user = AdminUser::find((int) $_SESSION['admin_id']);
        if ($user && (!empty($user['pin_locked'])
            || (int) ($user['pin_session_version'] ?? 0) !== (int) ($_SESSION['admin_pin_version'] ?? 0))) {
            self::logout();
            $message = !empty($user['pin_locked']) ? PinService::LOCKED_MESSAGE : 'Please sign in to continue.';
            $path = $GLOBALS['request_path'] ?? '/';
            if ($path === '/admin' || str_starts_with($path, '/admin/')) {
                if (strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest') {
                    json_response(['ok' => false, 'locked' => true, 'error' => $message, 'redirect' => url('admin/login')], 423);
                }
                if ($path !== '/admin/login' || request_method() === 'GET') {
                    flash('error', $message);
                    if ($path !== '/admin/login') {
                        redirect('admin/login');
                    }
                }
            }
        }
    }

    public static function attempt(string $username, string $password): bool
    {
        $user = AdminUser::findByUsername($username);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return false;
        }
        if ((int) ($user['is_active'] ?? 1) !== 1 || (int) ($user['login_enabled'] ?? 1) !== 1 || !empty($user['pin_locked'])) {
            return false;
        }
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $user['id'];
        $_SESSION['admin_shop_id'] = Shop::id();
        $_SESSION['admin_pin_version'] = (int) ($user['pin_session_version'] ?? 0);
        if (class_exists('ShopActivity')) {
            ShopActivity::log('signin', ($user['full_name'] ?: $user['username']) . ' signed in');
        }
        return true;
    }

    public static function logout(): void
    {
        unset($_SESSION['admin_id'], $_SESSION['admin_shop_id'], $_SESSION['admin_pin_version'], $_SESSION['pending_pin_reset']);
        session_regenerate_id(true);
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            flash('error', 'Please sign in to continue.');
            redirect('admin/login');
        }
    }

    public static function can(string $perm): bool
    {
        $user = self::user();
        if (!$user || (int) ($user['is_active'] ?? 1) !== 1 || (int) ($user['login_enabled'] ?? 1) !== 1) {
            return false;
        }
        if (($user['role'] ?? '') === 'owner') {
            return true;
        }
        $perms = Permissions::normalize($user['permissions_json'] ?? []);
        return in_array($perm, $perms, true);
    }

    public static function requirePermission(string $perm): void
    {
        self::requireLogin();
        if (!self::can($perm)) {
            flash('error', 'You do not have access to that page.');
            if (self::can('dashboard.view')) {
                redirect('admin');
            }
            redirect('admin/login');
        }
    }

    public static function requireFeature(string $key): bool
    {
        self::requireLogin();
        if (feature($key)) {
            return true;
        }
        $meta = Feature::get($key) ?? [
            'label' => ucfirst(str_replace('_', ' ', $key)),
            'description' => 'This module is not included in the current package.',
            'icon' => 'plans',
        ];
        $plan = Plan::lowestWithFeature($key);
        layout('admin', 'admin/partials/locked-feature', [
            'title' => $meta['label'],
            'feature_key' => $key,
            'feature' => $meta,
            'unlock_plan' => $plan,
            'is_owner' => (self::user()['role'] ?? '') === 'owner',
        ]);
        return false;
    }
}
