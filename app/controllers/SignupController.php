<?php

declare(strict_types=1);

final class SignupController
{
    public function show(): void
    {
        $base = (string) config('platform.tenant_base_domain', 'localhost');
        layout('setup', 'platform/signup', [
            'title' => 'Setup your shop',
            'platform_name' => (string) config('platform.name', 'ShopPane'),
            'tenant_base_domain' => $base,
            'plans' => Plan::all(true),
            'trial_days' => BillingService::trialDays(),
        ]);
    }

    public function store(): void
    {
        Csrf::verify();

        $payload = [
            'admin_name' => trim((string) ($_POST['admin_name'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'website' => trim((string) ($_POST['website'] ?? '')),
            'username' => trim((string) ($_POST['username'] ?? '')),
            'password' => (string) ($_POST['password'] ?? ''),
            'password_confirm' => (string) ($_POST['password_confirm'] ?? ''),
            'shop_name' => trim((string) ($_POST['shop_name'] ?? '')),
            'slug' => trim((string) ($_POST['slug'] ?? '')),
            'industry' => trim((string) ($_POST['industry'] ?? '')),
            'country' => trim((string) ($_POST['country'] ?? '')),
            'about' => trim((string) ($_POST['about'] ?? '')),
            'currency' => trim((string) ($_POST['currency'] ?? 'MWK')),
            'plan' => trim((string) ($_POST['plan'] ?? 'starter')),
            'accept_terms' => !empty($_POST['accept_terms']) ? '1' : '',
        ];

        if ($payload['accept_terms'] !== '1') {
            remember_old($payload + ['step' => '5']);
            flash('error', 'Accept the Terms and Privacy policy to create the shop.');
            redirect('signup');
        }

        remember_old([
            'admin_name' => $payload['admin_name'],
            'phone' => $payload['phone'],
            'email' => $payload['email'],
            'website' => $payload['website'],
            'username' => $payload['username'],
            'shop_name' => $payload['shop_name'],
            'slug' => $payload['slug'] !== ''
                ? $payload['slug']
                : TenantService::normalizeSlug('', $payload['shop_name']),
            'industry' => $payload['industry'],
            'country' => $payload['country'],
            'about' => $payload['about'],
            'currency' => $payload['currency'],
            'plan' => $payload['plan'],
            'step' => '5',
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
        header('Location: ' . $created['admin_url'] . '?ready=1', true, 302);
        exit;
    }
}
