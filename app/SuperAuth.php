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
        return SuperAdminUser::find((int) $_SESSION['superadmin_id']);
    }

    public static function attempt(string $username, string $password): bool
    {
        $user = SuperAdminUser::findByUsername($username);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return false;
        }
        session_regenerate_id(true);
        $_SESSION['superadmin_id'] = (int) $user['id'];
        return true;
    }

    public static function logout(): void
    {
        unset($_SESSION['superadmin_id']);
        session_regenerate_id(true);
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            flash('error', 'Please sign in to continue.');
            redirect('superadmin/login');
        }
    }
}
