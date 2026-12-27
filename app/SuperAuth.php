<?php

declare(strict_types=1);

final class SuperAuth
{
    public static function check(): bool
    {
        return !empty($_SESSION['superadmin_id']) && self::user() !== null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['superadmin_id']) ? (int) $_SESSION['superadmin_id'] : null;
    }

    public static function user(): ?array
    {
        if (empty($_SESSION['superadmin_id'])) {
            return null;
        }
        $user = SuperAdminUser::find((int) $_SESSION['superadmin_id']);
        if (!$user || (int) ($user['is_active'] ?? 1) !== 1) {
            return null;
        }
        return $user;
    }

    public static function attempt(string $username, string $password): bool
    {
        $user = SuperAdminUser::findByUsername($username);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return false;
        }
        if ((int) ($user['is_active'] ?? 1) !== 1) {
            return false;
        }
        session_regenerate_id(true);
        $_SESSION['superadmin_id'] = (int) $user['id'];
        $_SESSION['superadmin_default_password'] = password_verify('shoppane', (string) $user['password_hash']);
        return true;
    }

    public static function logout(): void
    {
        unset($_SESSION['superadmin_id'], $_SESSION['superadmin_default_password']);
        session_regenerate_id(true);
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            flash('error', 'Please sign in to continue.');
            redirect('superadmin/login');
        }
    }

    public static function role(): string
    {
        return (string) (self::user()['role'] ?? 'support');
    }

    public static function can(string $area): bool
    {
        $role = self::role();
        if ($role === 'owner') {
            return true;
        }
        $allowed = [
            'support' => ['dashboard', 'shops', 'audit', 'settings'],
            'finance' => ['dashboard', 'billing', 'plans', 'analytics', 'settings'],
        ];
        return in_array($area, $allowed[$role] ?? [], true);
    }

    public static function requireArea(string $area): void
    {
        self::requireLogin();
        if (!self::can($area)) {
            flash('error', 'You do not have access to that page.');
            redirect('superadmin');
        }
    }

    public static function usingDefaultPassword(): bool
    {
        if (!empty($_SESSION['superadmin_default_password'])) {
            return true;
        }
        $user = self::user();
        return $user !== null && password_verify('shoppane', (string) $user['password_hash']);
    }
}
