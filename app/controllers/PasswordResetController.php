<?php

declare(strict_types=1);

final class PasswordResetController
{
    public function showForgot(): void
    {
        layout('platform', 'platform/forgot', [
            'title' => 'Forgot password',
            'platform_name' => (string) config('platform.name', 'ShopPane'),
        ]);
    }

    public function sendForgot(): void
    {
        Csrf::verify();
        if (LoginRateLimiter::tooMany('reset', (string) ($_POST['login'] ?? ''))) {
            flash('error', LoginRateLimiter::message());
            redirect('forgot');
        }
        $login = trim((string) ($_POST['login'] ?? ''));
        LoginRateLimiter::hit('reset', $login, false);
        PasswordResetService::requestPlatform($login);
        flash('success', 'If that account exists, a reset link was sent.');
        redirect('forgot');
    }

    public function showReset(): void
    {
        $token = (string) ($_GET['token'] ?? '');
        layout('platform', 'platform/reset', [
            'title' => 'Reset password',
            'platform_name' => (string) config('platform.name', 'ShopPane'),
            'token' => $token,
            'valid' => PasswordResetService::peek($token) !== null,
        ]);
    }

    public function saveReset(): void
    {
        Csrf::verify();
        $token = (string) ($_POST['token'] ?? '');
        try {
            PasswordResetService::complete(
                $token,
                (string) ($_POST['password'] ?? ''),
                (string) ($_POST['password_confirm'] ?? '')
            );
            flash('success', 'Password updated. You can sign in now.');
            redirect('login');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
            redirect('reset?token=' . rawurlencode($token));
        }
    }

    public function showShopForgot(): void
    {
        layout('admin-auth', 'admin/forgot', [
            'title' => 'Forgot password',
        ]);
    }

    public function sendShopForgot(): void
    {
        Csrf::verify();
        if (LoginRateLimiter::tooMany('shop-reset:' . Shop::id(), (string) ($_POST['login'] ?? ''))) {
            flash('error', LoginRateLimiter::message());
            redirect('admin/forgot');
        }
        $login = trim((string) ($_POST['login'] ?? ''));
        LoginRateLimiter::hit('shop-reset:' . Shop::id(), $login, false);
        PasswordResetService::requestShop($login);
        flash('success', 'If that account exists, a reset link was sent.');
        redirect('admin/forgot');
    }

    public function showShopReset(): void
    {
        $token = (string) ($_GET['token'] ?? '');
        $row = PasswordResetService::peek($token);
        $valid = $row !== null && ($row['shop_id'] ?? null) === Shop::id();
        layout('admin-auth', 'admin/reset', [
            'title' => 'Reset password',
            'token' => $token,
            'valid' => $valid,
        ]);
    }

    public function saveShopReset(): void
    {
        Csrf::verify();
        $token = (string) ($_POST['token'] ?? '');
        $row = PasswordResetService::peek($token);
        if ($row === null || ($row['shop_id'] ?? null) !== Shop::id()) {
            flash('error', 'That reset link is invalid or has expired.');
            redirect('admin/login');
        }
        try {
            PasswordResetService::complete(
                $token,
                (string) ($_POST['password'] ?? ''),
                (string) ($_POST['password_confirm'] ?? '')
            );
            flash('success', 'Password updated. You can sign in now.');
            redirect('admin/login');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
            redirect('admin/reset?token=' . rawurlencode($token));
        }
    }
}
