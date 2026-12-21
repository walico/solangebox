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
        return $user !== null && (int) ($user['is_active'] ?? 1) === 1;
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
        return AdminUser::find((int) $_SESSION['admin_id']);
    }

    public static function attempt(string $username, string $password): bool
    {
        $user = AdminUser::findByUsername($username);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return false;
        }
        if ((int) ($user['is_active'] ?? 1) !== 1) {
            return false;
        }
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $user['id'];
        $_SESSION['admin_shop_id'] = Shop::id();
        return true;
    }

    public static function logout(): void
    {
        unset($_SESSION['admin_id'], $_SESSION['admin_shop_id']);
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
        if (!$user || (int) ($user['is_active'] ?? 1) !== 1) {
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
}
