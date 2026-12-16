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
        $settings['accent_color'] = (string) ($colours['accent'] ?? '');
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
}
