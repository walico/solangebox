<?php

declare(strict_types=1);

final class SuperSettingController
{
    public function edit(): void
    {
        SuperAuth::requireLogin();
        layout('superadmin', 'superadmin/settings', [
            'title' => 'Settings',
            'user' => SuperAuth::user(),
        ]);
    }

    public function update(): void
    {
        SuperAuth::requireLogin();
        Csrf::verify();
        $user = SuperAuth::user();
        if (!$user) {
            redirect('superadmin/login');
        }
        SuperAdminUser::updateProfile((int) $user['id'], [
            'full_name' => trim((string) ($_POST['full_name'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
        ]);
        $current = (string) ($_POST['current_password'] ?? '');
        $next = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        if ($next !== '') {
            if (!password_verify($current, $user['password_hash'])) {
                flash('error', 'Current password is incorrect.');
                redirect('superadmin/settings');
            }
            if (strlen($next) < 8 || !hash_equals($next, $confirm)) {
                flash('error', 'New passwords must match and be at least 8 characters.');
                redirect('superadmin/settings');
            }
            SuperAdminUser::updatePassword((int) $user['id'], password_hash($next, PASSWORD_DEFAULT));
        }
        flash('success', 'Settings saved.');
        redirect('superadmin/settings');
    }
}
