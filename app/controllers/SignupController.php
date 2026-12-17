<?php

declare(strict_types=1);

final class SignupController
{
    public function show(): void
    {
        $base = (string) config('platform.tenant_base_domain', 'localhost');
        layout('admin-auth', 'platform/signup', [
            'title' => 'Create your shop',
            'platform_name' => (string) config('platform.name', 'Solange'),
            'tenant_base_domain' => $base,
            'auth_mode' => 'signup',
        ]);
    }

    public function store(): void
    {
        Csrf::verify();

        $payload = [
            'shop_name' => trim((string) ($_POST['shop_name'] ?? '')),
            'slug' => trim((string) ($_POST['slug'] ?? '')),
            'username' => trim((string) ($_POST['username'] ?? '')),
            'password' => (string) ($_POST['password'] ?? ''),
            'password_confirm' => (string) ($_POST['password_confirm'] ?? ''),
        ];

        remember_old([
            'shop_name' => $payload['shop_name'],
            'slug' => $payload['slug'] !== ''
                ? $payload['slug']
                : TenantService::normalizeSlug('', $payload['shop_name']),
            'username' => $payload['username'],
        ]);

        try {
            $created = TenantService::create($payload);
        } catch (InvalidArgumentException $e) {
            flash('error', $e->getMessage());
            redirect('signup');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
            redirect('signup');
        }

        clear_old();
        flash(
            'success',
            'Your shop is ready. Sign in with the admin account you just created.'
        );
        header('Location: ' . $created['admin_url'], true, 302);
        exit;
    }
}
