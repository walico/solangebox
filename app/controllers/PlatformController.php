<?php

declare(strict_types=1);

final class PlatformController
{
    public function home(): void
    {
        $base = (string) config('platform.tenant_base_domain', 'localhost');
        layout('platform', 'platform/home', [
            'title' => 'Sell online with Solange',
            'platform_name' => (string) config('platform.name', 'Solange'),
            'tenant_base_domain' => $base,
            'example_shop_url' => tenant_absolute_url('kaleki.' . $base, ''),
        ]);
    }
}
