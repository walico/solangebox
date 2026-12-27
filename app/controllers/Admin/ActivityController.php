<?php

declare(strict_types=1);

final class AdminActivityController
{
    public function heartbeat(): void
    {
        Auth::requireLogin();
        DeviceService::touch();
        if (isset($_POST['battery']) && is_string($_POST['battery']) && ctype_digit($_POST['battery'])) {
            Csrf::verify();
            $battery = max(0, min(100, (int) $_POST['battery']));
            db()->prepare('UPDATE devices SET battery_note = :battery WHERE token = :token')
                ->execute(['battery' => $battery . '%', 'token' => (string) ($_COOKIE[DeviceService::COOKIE] ?? '')]);
        }
        json_response(['ok' => true]);
    }

    public function theme(): void
    {
        Auth::requireLogin();
        Csrf::verify();
        $theme = (string) ($_POST['theme'] ?? 'light');
        if (!in_array($theme, ['light', 'dark', 'system', 'lavender', 'monochrome'], true)) {
            $theme = 'light';
        }
        ShopActivity::log('settings', 'Changed appearance to ' . $theme);
        json_response(['ok' => true]);
    }
}
