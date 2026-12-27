<?php

declare(strict_types=1);

final class SuperSettingController
{
    public function edit(): void
    {
        SuperAuth::requireArea('settings');
        layout('superadmin', 'superadmin/settings', [
            'title' => 'Settings',
            'user' => SuperAuth::user(),
            'shop_target' => (int) platform_setting('shop_target', 20),
        ]);
    }

    public function update(): void
    {
        SuperAuth::requireArea('settings');
        Csrf::verify();
        $user = SuperAuth::user();
        if (!$user) {
            redirect('superadmin/login');
        }
        SuperAdminUser::updateProfile((int) $user['id'], [
            'full_name' => trim((string) ($_POST['full_name'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
        ]);
        if (SuperAuth::role() === 'owner' && isset($_POST['shop_target'])) {
            $target = max(1, (int) $_POST['shop_target']);
            Shop::central()->prepare(
                'INSERT INTO platform_settings (key, value) VALUES (:key, :value)
                 ON CONFLICT(key) DO UPDATE SET value = excluded.value'
            )->execute(['key' => 'shop_target', 'value' => (string) $target]);
        }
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
            if (in_array($next, ['shoppane', 'solangebox'], true)) {
                flash('error', 'Choose a password that is not a demo default.');
                redirect('superadmin/settings');
            }
            SuperAdminUser::updatePassword((int) $user['id'], password_hash($next, PASSWORD_DEFAULT));
            AuditLog::record('password.changed', 'superadmin', (int) $user['id'], null);
        }
        flash('success', 'Settings saved.');
        redirect('superadmin/settings');
    }
}
