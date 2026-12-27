<?php

declare(strict_types=1);

final class AdminAuthController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect('admin');
        }
        layout('admin-auth', 'admin/login', [
            'title' => 'Admin sign in',
        ]);
    }

    public function login(): void
    {
        Csrf::verify();
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $scope = 'shop:' . Shop::id();

        if (LoginRateLimiter::tooMany($scope, $username)) {
            flash('error', LoginRateLimiter::message());
            redirect('admin/login');
        }

        if (Auth::attempt($username, $password)) {
            LoginRateLimiter::hit($scope, $username, true);
            flash('success', 'Welcome back.');
            redirect(self::afterLogin());
        }

        LoginRateLimiter::hit($scope, $username, false);
        remember_old(['username' => $username]);
        $lockedUser = AdminUser::findByUsername($username);
        if ($lockedUser && !empty($lockedUser['pin_locked']) && password_verify($password, (string) $lockedUser['password_hash'])) {
            flash('error', PinService::LOCKED_MESSAGE);
            redirect('admin/login');
        }
        flash('error', 'Those details did not match.');
        redirect('admin/login');
    }

    public function logout(): void
    {
        Csrf::verify();
        Auth::logout();
        flash('success', 'You have been signed out.');
        redirect('admin/login');
    }

    /** Receives the one-time token from the platform login and starts this shop's session. */
    public function handoff(): void
    {
        $token = (string) ($_GET['token'] ?? '');
        $adminId = HandoffService::consume($token, Shop::id());
        $user = $adminId !== null ? AdminUser::find($adminId) : null;

        if ($user !== null && !empty($user['pin_locked'])) {
            flash('error', PinService::LOCKED_MESSAGE);
            redirect('admin/login');
        }
        if ($user === null || (int) ($user['is_active'] ?? 1) !== 1 || (int) ($user['login_enabled'] ?? 1) !== 1) {
            flash('error', 'That sign-in link has expired. Please log in again.');
            redirect('admin/login');
        }

        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $user['id'];
        $_SESSION['admin_shop_id'] = Shop::id();
        $_SESSION['admin_pin_version'] = (int) ($user['pin_session_version'] ?? 0);
        ShopActivity::log('signin', ($user['full_name'] ?: $user['username']) . ' signed in');
        flash('success', 'Welcome back.');
        redirect(self::afterLogin());
    }

    private static function afterLogin(): string
    {
        $pending = $_SESSION['device_connect'] ?? null;
        unset($_SESSION['device_connect']);
        if (is_array($pending) && (int) ($pending['shop'] ?? 0) === (int) Shop::id()) {
            $code = (string) ($pending['code'] ?? '');
            return 'admin/devices/connect' . ($code !== '' ? '?code=' . rawurlencode($code) : '');
        }
        return 'admin';
    }
}
