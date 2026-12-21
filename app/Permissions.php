<?php

declare(strict_types=1);

final class Permissions
{
    /** @return array<string, string> */
    public static function catalog(): array
    {
        return [
            'dashboard.view' => 'View dashboard',
            'products.manage' => 'Manage products, categories, and brands',
            'inventory.manage' => 'Manage inventory',
            'orders.manage' => 'Manage orders',
            'customers.view' => 'View customers',
            'discounts.manage' => 'Manage discounts and flash sales',
            'reports.view' => 'View reports',
            'users.manage' => 'Manage team and roles',
            'settings.manage' => 'Manage shop settings',
        ];
    }

    /** @return list<string> */
    public static function allKeys(): array
    {
        return array_keys(self::catalog());
    }

    /** @return array<string, array{label:string, permissions:list<string>}> */
    public static function presets(): array
    {
        $all = self::allKeys();
        return [
            'owner' => ['label' => 'Owner', 'permissions' => $all],
            'manager' => [
                'label' => 'Manager',
                'permissions' => array_values(array_diff($all, ['settings.manage', 'users.manage'])),
            ],
            'catalog' => [
                'label' => 'Inventory & Catalog',
                'permissions' => ['dashboard.view', 'products.manage', 'inventory.manage'],
            ],
            'orders' => [
                'label' => 'Orders & Support',
                'permissions' => ['dashboard.view', 'orders.manage', 'customers.view'],
            ],
            'marketing' => [
                'label' => 'Marketing',
                'permissions' => ['dashboard.view', 'discounts.manage', 'reports.view'],
            ],
            'custom' => ['label' => 'Custom', 'permissions' => []],
        ];
    }

    /** @param mixed $raw @return list<string> */
    public static function normalize(mixed $raw): array
    {
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($raw)) {
            return [];
        }
        $allowed = self::allKeys();
        $out = [];
        foreach ($raw as $key) {
            $key = (string) $key;
            if (in_array($key, $allowed, true) && !in_array($key, $out, true)) {
                $out[] = $key;
            }
        }
        return $out;
    }

    public static function encode(array $keys): string
    {
        return json_encode(self::normalize($keys), JSON_UNESCAPED_UNICODE) ?: '[]';
    }
}
