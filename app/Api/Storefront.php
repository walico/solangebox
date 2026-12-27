<?php

declare(strict_types=1);

final class Storefront
{
    public static function prime(): void
    {
        if (isset($GLOBALS['settings_override']) && is_array($GLOBALS['settings_override'])) {
            return;
        }

        $result = ApiClient::get('/api/settings');
        if ($result['status'] !== 200) {
            throw new RuntimeException('Shop settings could not be loaded.');
        }

        $settings = $result['data']['settings'] ?? [];
        $colours = is_array($settings['colours'] ?? null) ? $settings['colours'] : [];
        $settings['primary_color'] = (string) ($colours['primary'] ?? '');
        $settings['secondary_color'] = (string) ($colours['secondary'] ?? '');
        $settings['accent_color'] = (string) ($colours['accent'] ?? '');
        $settings['background_color'] = (string) ($colours['background'] ?? '');
        $settings['surface_color'] = (string) ($colours['surface'] ?? '');
        $GLOBALS['settings_override'] = $settings;
    }

    /** @return list<array<string, mixed>> */
    public static function categories(): array
    {
        if (isset($GLOBALS['storefront_categories']) && is_array($GLOBALS['storefront_categories'])) {
            return $GLOBALS['storefront_categories'];
        }

        $result = ApiClient::get('/api/categories');
        $categories = $result['status'] === 200 && is_array($result['data']['categories'] ?? null)
            ? $result['data']['categories']
            : [];
        $GLOBALS['storefront_categories'] = $categories;
        return $categories;
    }

    /**
     * Other active products, preferring the same categories.
     *
     * @param list<int> $excludeIds
     * @param list<string> $categorySlugs
     * @return list<array<string, mixed>>
     */
    public static function similar(array $excludeIds, array $categorySlugs, int $limit = 4): array
    {
        $limit = max(1, min(8, $limit));
        $key = $limit . '|' . implode(',', $excludeIds) . '|' . implode(',', $categorySlugs);
        if (isset(self::$similarCache[$key])) {
            return self::$similarCache[$key];
        }

        $picked = [];
        $seen = [];
        foreach ($excludeIds as $id) {
            $seen[(int) $id] = true;
        }

        $pull = static function (array $query) use (&$picked, &$seen, $limit): void {
            if (count($picked) >= $limit) {
                return;
            }
            $result = ApiClient::get('/api/products', $query);
            $rows = $result['data']['products'] ?? [];
            if (!is_array($rows)) {
                return;
            }
            foreach ($rows as $product) {
                if (!is_array($product)) {
                    continue;
                }
                $id = (int) ($product['id'] ?? 0);
                if ($id === 0 || isset($seen[$id])) {
                    continue;
                }
                $seen[$id] = true;
                $picked[] = $product;
                if (count($picked) >= $limit) {
                    return;
                }
            }
        };

        foreach ($categorySlugs as $slug) {
            $slug = trim((string) $slug);
            if ($slug === '') {
                continue;
            }
            $pull(['category' => [$slug]]);
        }
        if (count($picked) < $limit) {
            $pull([]);
        }

        self::$similarCache[$key] = $picked;
        return $picked;
    }

    /** @var array<string, list<array<string, mixed>>> */
    private static array $similarCache = [];
}
