<?php

declare(strict_types=1);

final class Feature
{
    /** @return array<string, array{label:string, group:string, description:string, icon:string}> */
    public static function catalog(): array
    {
        return [
            'orders' => [
                'label' => 'Orders',
                'group' => 'Sales',
                'description' => 'Take online orders, update status, and keep customer details in one list.',
                'icon' => 'orders',
            ],
            'customers' => [
                'label' => 'Customers',
                'group' => 'Sales',
                'description' => 'See who buys from the shop, with order history and lifetime value.',
                'icon' => 'customers',
            ],
            'discounts' => [
                'label' => 'Discounts',
                'group' => 'Sales',
                'description' => 'Run percent or fixed offers, including flash sales with a start and end time.',
                'icon' => 'discounts',
            ],
            'pos' => [
                'label' => 'Point of sale',
                'group' => 'Sales',
                'description' => 'Sell in the shop from a till: search products, take cash or mobile money, and print a receipt.',
                'icon' => 'pos',
            ],
            'shipping' => [
                'label' => 'Shipping',
                'group' => 'Sales',
                'description' => 'Set delivery zones and fees, then pack, ship, and track parcels from a fulfilment board.',
                'icon' => 'shipping',
            ],
            'finance' => [
                'label' => 'Finance',
                'group' => 'Sales',
                'description' => 'Track revenue, expenses, and profit, with a period filter and CSV export.',
                'icon' => 'finance',
            ],
            'reports_advanced' => [
                'label' => 'Advanced reports',
                'group' => 'Overview',
                'description' => 'Break sales down by brand, product, and city, with extra CSV exports.',
                'icon' => 'reports',
            ],
            'blog' => [
                'label' => 'Blog',
                'group' => 'Storefront',
                'description' => 'Publish posts on the shop storefront.',
                'icon' => 'reports',
            ],
            'whatsapp' => [
                'label' => 'WhatsApp',
                'group' => 'Storefront',
                'description' => 'Show WhatsApp order buttons on the storefront.',
                'icon' => 'customers',
            ],
            'custom_domain' => [
                'label' => 'Custom domain',
                'group' => 'Storefront',
                'description' => 'Attach a shop domain such as shop.example.com.',
                'icon' => 'shops',
            ],
        ];
    }

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::catalog());
    }

    public static function exists(string $key): bool
    {
        return isset(self::catalog()[$key]);
    }

    /** @return array{label:string, group:string, description:string, icon:string}|null */
    public static function get(string $key): ?array
    {
        return self::catalog()[$key] ?? null;
    }

    /** @return array<string, list<string>> */
    public static function grouped(): array
    {
        $groups = [];
        foreach (self::catalog() as $key => $item) {
            $groups[$item['group']][] = $key;
        }
        return $groups;
    }

    /** @return list<string> */
    public static function defaultsForSlug(string $slug): array
    {
        $starter = ['orders', 'customers', 'discounts'];
        $growth = array_merge($starter, ['pos', 'shipping']);
        $enterprise = array_merge($growth, ['finance', 'reports_advanced']);
        return match ($slug) {
            'starter' => $starter,
            'enterprise' => $enterprise,
            default => $growth,
        };
    }

    /** @return list<string> */
    public static function addonKeys(): array
    {
        return ['blog', 'whatsapp', 'custom_domain'];
    }

    /**
     * @param mixed $raw
     * @return list<string>
     */
    public static function normalize(mixed $raw): array
    {
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $key) {
            $key = (string) $key;
            if (self::exists($key) && !in_array($key, $out, true)) {
                $out[] = $key;
            }
        }
        return $out;
    }
}
