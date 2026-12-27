<?php

declare(strict_types=1);

final class SuperAuthController
{
    public function showLogin(): void
    {
        if (SuperAuth::check()) {
            redirect('superadmin');
        }
        layout('superadmin-auth', 'superadmin/login', [
            'title' => 'Superadmin sign in',
        ]);
    }

    public function login(): void
    {
        Csrf::verify();
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        if (LoginRateLimiter::tooMany('superadmin', $username)) {
            flash('error', LoginRateLimiter::message());
            redirect('superadmin/login');
        }
        if (SuperAuth::attempt($username, $password)) {
            LoginRateLimiter::hit('superadmin', $username, true);
            AuditLog::record('login.success', 'superadmin', SuperAuth::id(), $username);
            flash('success', 'Welcome back.');
            redirect('superadmin');
        }
        LoginRateLimiter::hit('superadmin', $username, false);
        remember_old(['username' => $username]);
        flash('error', 'Those details did not match.');
        redirect('superadmin/login');
    }

    public function logout(): void
    {
        Csrf::verify();
        SuperAuth::logout();
        flash('success', 'You have been signed out.');
        redirect('superadmin/login');
    }
}
