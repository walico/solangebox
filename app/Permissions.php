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
            'pos.use' => 'Use the point of sale',
            'shipping.manage' => 'Manage shipping',
            'finance.view' => 'View finance',
        ];
    }

    /** @return list<string> */
    public static function allKeys(): array
    {
        return array_keys(self::catalog());
    }

    /** @return array<string, array<string, array{0:string,1:string}>> */
    public static function groups(): array
    {
        return [
            'Sales and customers' => [
                'pos.use' => ['Ring up sales', 'Open the register, ring up sales, and manage till sessions.'],
                'orders.manage' => ['Manage orders, refunds and returns', 'Process orders, refunds, and returns.'],
                'customers.view' => ['View customers', 'View customer profiles and purchase history.'],
                'shipping.manage' => ['Manage shipping', 'Manage shipping and deliveries.'],
            ],
            'Products and marketing' => [
                'products.manage' => ['Edit products and prices', 'Add and edit products, categories, brands, and prices.'],
                'inventory.manage' => ['Edit stock and inventory', 'Update stock levels and manage inventory.'],
                'discounts.manage' => ['Manage discounts and flash sales', 'Create and change discounts and flash sales.'],
            ],
            'Reports and administration' => [
                'dashboard.view' => ['View dashboard', 'Open the shop dashboard and see daily activity.'],
                'reports.view' => ['View reports', 'View sales reports and shop insights.'],
                'finance.view' => ['View finance', 'View financial information and payouts.'],
                'settings.manage' => ['Manage shop settings', 'Change shop settings and appearance.'],
                'users.manage' => ['Manage staff and roles', 'Add and edit employees and change their roles.'],
            ],
        ];
    }

    public static function definitions(): array
    {
        $data = json_decode((string) setting('security_role_definitions', '{}'), true);
        return is_array($data) ? $data : [];
    }

    public static function same(array $a, array $b): bool
    {
        $a = self::normalize($a);
        $b = self::normalize($b);
        sort($a);
        sort($b);
        return $a === $b;
    }

    /** Convert individual employee permissions into reusable roles without changing access. */
    public static function groupLegacyEmployees(): void
    {
        $pdo = db();
        $needs = static function () use ($pdo): bool {
            $presets = self::presets();
            foreach ($pdo->query("SELECT role, permissions_json FROM admin_users WHERE role <> 'owner'") as $person) {
                $role = (string) $person['role'];
                if (!isset($presets[$role]) || !self::same(self::normalize($person['permissions_json']), $presets[$role]['permissions'])) {
                    return true;
                }
            }
            return false;
        };
        if (!$needs()) {
            return;
        }
        $pdo->exec('SAVEPOINT group_legacy_roles');
        try {
            setting_flush();
            $presets = self::presets();
            $definitions = self::definitions();
            $saved = json_decode((string) setting('security_role_permissions', '{}'), true);
            if (!is_array($saved)) {
                $saved = [];
            }
            $created = [];
            $update = $pdo->prepare('UPDATE admin_users SET role = ? WHERE id = ?');
            foreach ($pdo->query("SELECT * FROM admin_users WHERE role <> 'owner' ORDER BY id")->fetchAll() as $person) {
                $role = (string) $person['role'];
                $perms = self::normalize($person['permissions_json']);
                if (isset($presets[$role]) && self::same($perms, $presets[$role]['permissions'])) {
                    continue;
                }
                $signature = self::signature($perms);
                $target = $created[$signature] ?? null;
                if ($target === null && !$perms) {
                    foreach ($presets as $key => $preset) {
                        if ($key !== 'owner' && !$preset['permissions']) {
                            $target = (string) $key;
                            break;
                        }
                    }
                }
                if ($target === null) {
                    $base = trim((string) ($person['job_title'] ?? ''));
                    if (!$perms) {
                        $base = 'No access';
                    } elseif ($base === '') {
                        $base = isset($presets[$role]) ? $presets[$role]['label'] . ' variant' : ($role !== '' && $role !== 'custom' ? ucfirst($role) : 'Staff');
                    }
                    $label = $base;
                    $n = 2;
                    while (self::labelExists($presets, $label)) {
                        $label = $base . ' ' . $n++;
                    }
                    do {
                        $target = 'role_' . bin2hex(random_bytes(6));
                    } while (isset($presets[$target]) || isset($definitions[$target]));
                    $definitions[$target] = ['label' => $label, 'description' => ''];
                    $saved[$target] = $perms;
                    $presets[$target] = ['label' => $label, 'permissions' => $perms, 'description' => ''];
                }
                $created[$signature] = $target;
                $update->execute([$target, (int) $person['id']]);
            }
            Setting::put([
                'security_role_definitions' => json_encode($definitions, JSON_UNESCAPED_UNICODE),
                'security_role_permissions' => json_encode($saved),
            ]);
            $pdo->exec('RELEASE SAVEPOINT group_legacy_roles');
            setting_flush();
        } catch (Throwable $e) {
            $pdo->exec('ROLLBACK TO SAVEPOINT group_legacy_roles');
            $pdo->exec('RELEASE SAVEPOINT group_legacy_roles');
            setting_flush();
            throw $e;
        }
    }

    private static function signature(array $perms): string
    {
        sort($perms);
        return implode(',', $perms);
    }

    public static function labelExists(array $presets, string $label, ?string $except = null): bool
    {
        foreach ($presets as $key => $preset) {
            if ((string) $key !== $except && mb_strtolower(trim($preset['label'])) === mb_strtolower(trim($label))) {
                return true;
            }
        }
        return false;
    }

    /** @return array<string, array{label:string, permissions:list<string>, description?:string}> */
    public static function presets(): array
    {
        $all = self::allKeys();
        $presets = [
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
        ];
        $descriptions = [
            'owner' => 'Full shop access',
            'manager' => 'Runs the floor and the books',
            'catalog' => 'Catalogue and stock',
            'orders' => 'Receipts and customers',
            'marketing' => 'Discounts and insights',
        ];
        foreach ($presets as $key => $preset) {
            $presets[$key]['description'] = $descriptions[$key] ?? '';
        }
        foreach (self::definitions() as $key => $definition) {
            if ($key === 'owner' || !is_array($definition)) {
                continue;
            }
            if (!empty($definition['deleted'])) {
                unset($presets[$key]);
                continue;
            }
            $presets[$key] = [
                'label' => (string) ($definition['label'] ?? ($presets[$key]['label'] ?? $key)),
                'permissions' => $presets[$key]['permissions'] ?? [],
                'description' => (string) ($definition['description'] ?? ''),
            ];
        }
        $saved = json_decode((string) setting('security_role_permissions', '{}'), true);
        if (is_array($saved)) {
            foreach ($presets as $key => $preset) {
                if ($key !== 'owner' && $key !== 'custom' && isset($saved[$key]) && is_array($saved[$key])) {
                    $presets[$key]['permissions'] = self::normalize($saved[$key]);
                }
            }
        }
        return $presets;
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
