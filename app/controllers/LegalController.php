<?php

declare(strict_types=1);

final class LegalController
{
    public function pricing(): void
    {
        layout('platform', 'platform/pricing', [
            'title' => 'Pricing',
            'platform_name' => (string) config('platform.name', 'ShopPane'),
            'plans' => Plan::all(true),
            'trial_days' => BillingService::trialDays(),
        ]);
    }

    public function terms(): void
    {
        $this->page('Terms of service', 'platform/terms');
    }

    public function privacy(): void
    {
        $this->page('Privacy policy', 'platform/privacy');
    }

    public function refunds(): void
    {
        $this->page('Refund policy', 'platform/refunds');
    }

    private function page(string $title, string $template): void
    {
        layout('platform', $template, [
            'title' => $title,
            'platform_name' => (string) config('platform.name', 'ShopPane'),
        ]);
    }
}
