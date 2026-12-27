<?php

declare(strict_types=1);

final class AdminSettingController
{
    public function edit(): void
    {
        Auth::requirePermission('settings.manage');
        $tab = (string) ($_GET['tab'] ?? 'store');
        if ($tab === 'data') {
            redirect('admin/settings?tab=store');
        }
        if ($tab === 'archive') {
            redirect('admin/archive');
        }
        if (!in_array($tab, ['store', 'receipt', 'appearance', 'alerts', 'data', 'payments'], true)) {
            $tab = 'store';
        }
        $low = 0;
        $returns = 0;
        $deposits = 0;
        $devices = 0;
        try {
            $low = ProductService::count(['stock' => 'watch', 'low_threshold' => low_stock_threshold()]);
            $returns = (int) db()->query("SELECT COUNT(*) FROM order_returns WHERE status = 'pending'")->fetchColumn();
            $deposits = (int) db()->query("SELECT COUNT(*) FROM cash_deposits WHERE status != 'banked'")->fetchColumn();
            foreach (DeviceService::all() as $device) {
                if (DeviceService::isOffline($device)) {
                    $devices++;
                }
            }
        } catch (Throwable $e) {
        }
        layout('admin', 'admin/settings', [
            'title' => 'Settings',
            'hide_page_title' => true,
            'tab' => $tab,
            'settings' => Setting::all(),
            'alert_counts' => [
                'low_stock' => $low,
                'devices' => $devices,
                'returns' => $returns,
                'deposits' => $deposits,
            ],
        ]);
    }

    public function update(): void
    {
        Auth::requirePermission('settings.manage');
        Csrf::verify();
        $tab = (string) ($_POST['tab'] ?? 'store');
        if (!in_array($tab, ['store', 'receipt', 'appearance', 'alerts', 'data', 'payments'], true)) {
            $tab = 'store';
        }
        $payload = [];
        if ($tab === 'store') {
            $website = TenantService::normalizeWebsite((string) ($_POST['website'] ?? ''));
            if ($website !== '' && !filter_var($website, FILTER_VALIDATE_URL)) {
                flash('error', 'Enter a valid website link, or leave it blank.');
                redirect('admin/settings?tab=store');
            }
            $payload = [
                'shop_name' => trim((string) ($_POST['shop_name'] ?? 'Kaleki')),
                'tagline' => trim((string) ($_POST['tagline'] ?? '')),
                'admin_name' => trim((string) ($_POST['admin_name'] ?? '')),
                'phone' => trim((string) ($_POST['phone'] ?? '')),
                'website' => $website,
                'whatsapp' => trim((string) ($_POST['whatsapp'] ?? '')),
                'facebook' => trim((string) ($_POST['facebook'] ?? '')),
                'instagram' => trim((string) ($_POST['instagram'] ?? '')),
                'email' => trim((string) ($_POST['email'] ?? '')),
                'address' => trim((string) ($_POST['address'] ?? '')),
                'about' => trim((string) ($_POST['about'] ?? '')),
                'tax_rate' => (string) max(0, min(100, (float) ($_POST['tax_rate'] ?? 0))),
                'round_cash' => !empty($_POST['round_cash']) ? '1' : '0',
            ];
            if (!empty($_POST['include_data'])) {
                $payload = array_merge($payload, self::dataPayload());
            }
            $logoFile = $_FILES['logo'] ?? null;
            $logoError = is_array($logoFile) ? (int) ($logoFile['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
            try {
                if ($logoError !== UPLOAD_ERR_NO_FILE) {
                    if (in_array($logoError, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                        throw new RuntimeException('Logo is too large. Maximum size is 4 MB.');
                    }
                    if ($logoError !== UPLOAD_ERR_OK) {
                        throw new RuntimeException('The logo could not be uploaded. Please try again.');
                    }
                    $logoPath = Upload::store($logoFile, 'branding');
                    if (!$logoPath) {
                        throw new RuntimeException('The logo could not be uploaded. Please try again.');
                    }
                    $payload['logo'] = $logoPath;
                } elseif (!empty($_POST['remove_logo'])) {
                    $payload['logo'] = '';
                }
            } catch (RuntimeException $e) {
                $message = str_replace('Image is too large.', 'Logo is too large.', $e->getMessage());
                if (strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest') {
                    json_response(['ok' => false, 'error' => $message]);
                }
                flash('error', $message);
                redirect('admin/settings?tab=store');
            }
        } elseif ($tab === 'receipt') {
            $footer = trim((string) ($_POST['receipt_footer'] ?? ''));
            $payload = [
                'receipt_show_logo' => !empty($_POST['receipt_show_logo']) ? '1' : '0',
                'receipt_show_points' => !empty($_POST['receipt_show_points']) ? '1' : '0',
                'receipt_show_staff' => !empty($_POST['receipt_show_staff']) ? '1' : '0',
                'receipt_email_default' => !empty($_POST['receipt_email_default']) ? '1' : '0',
                'receipt_footer' => mb_substr($footer, 0, 120),
            ];
        } elseif ($tab === 'alerts') {
            $lock = (string) ($_POST['auto_lock'] ?? '5');
            if (!in_array($lock, ['2', '5', '10', 'never'], true)) {
                $lock = '5';
            }
            $payload = [
                'alert_low_stock' => !empty($_POST['alert_low_stock']) ? '1' : '0',
                'alert_devices' => !empty($_POST['alert_devices']) ? '1' : '0',
                'alert_returns' => !empty($_POST['alert_returns']) ? '1' : '0',
                'alert_deposits' => !empty($_POST['alert_deposits']) ? '1' : '0',
                'alert_digest' => !empty($_POST['alert_digest']) ? '1' : '0',
                'auto_lock' => $lock,
            ];
        } elseif ($tab === 'data') {
            $payload = self::dataPayload();
        } elseif ($tab === 'payments') {
            $payload = [
                'payment_mode' => in_array((string) ($_POST['payment_mode'] ?? ''), ['sandbox', 'paychangu'], true)
                    ? (string) $_POST['payment_mode']
                    : 'sandbox',
                'paychangu_public_key' => trim((string) ($_POST['paychangu_public_key'] ?? '')),
                'paychangu_secret_key' => trim((string) ($_POST['paychangu_secret_key'] ?? '')),
            ];
        } elseif ($tab === 'appearance') {
            if (!empty($_POST['reset_palette'])) {
                ThemeService::reset();
                ShopActivity::log('settings', 'Reset shop colors');
                flash('success', 'Shop colors restored to the default palette.');
                redirect('admin/settings?tab=appearance');
            }
            try {
                ThemeService::save(ThemeService::fromInput($_POST));
            } catch (InvalidArgumentException $e) {
                flash('error', $e->getMessage());
                redirect('admin/settings?tab=appearance');
            }
            ShopActivity::log('settings', 'Saved shop colors');
            flash('success', 'Shop colors saved.');
            redirect('admin/settings?tab=appearance');
        }
        if ($payload) {
            $previousLogo = array_key_exists('logo', $payload) ? (string) setting('logo', '') : '';
            Setting::put($payload);
            if ($previousLogo !== '' && $previousLogo !== $payload['logo']) {
                $prefix = 'uploads/shops/' . Shop::slug() . '/branding/';
                if (str_starts_with($previousLogo, $prefix) && basename($previousLogo) === substr($previousLogo, strlen($prefix))) {
                    UndoService::deleteFile(PUBLIC_PATH . '/' . $previousLogo);
                }
            }
            ShopActivity::log('settings', 'Saved ' . $tab . ' settings');
        }
        if (strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest') {
            json_response(['ok' => true]);
        }
        flash('success', 'Settings saved.');
        redirect('admin/settings?tab=' . ($tab === 'data' ? 'store' : $tab));
    }

    private static function dataPayload(): array
    {
        $threshold = (int) ($_POST['low_stock_threshold'] ?? 5);
        $symbol = trim((string) ($_POST['currency_symbol'] ?? ''));
        return [
            'currency_symbol' => $symbol !== '' ? $symbol : 'MK',
            'low_stock_threshold' => (string) max(0, min(999, $threshold)),
            'monthly_target' => (string) max(0, (int) ($_POST['monthly_target'] ?? 0)),
            'default_product_type' => isset(product_types()[(string) ($_POST['default_product_type'] ?? '')])
                ? (string) $_POST['default_product_type']
                : 'general',
        ];
    }

    public function backup(): void
    {
        Auth::requirePermission('settings.manage');
        if ((Auth::user()['role'] ?? '') !== 'owner') {
            flash('error', 'Only the owner can download a backup.');
            redirect('admin/settings?tab=store');
        }
        $path = ROOT_PATH . '/storage/shops/' . Shop::current()['db_file'];
        if (!is_file($path)) {
            flash('error', 'Shop database not found.');
            redirect('admin/settings?tab=store');
        }
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . Shop::current()['slug'] . '-backup.sqlite"');
        readfile($path);
        exit;
    }

    public function exportAll(): void
    {
        Auth::requirePermission('settings.manage');
        $row = ExportService::create('everything', 'csv', '30d');
        ExportService::download((int) $row['id']);
    }

    public function password(): void
    {
        Auth::requireLogin();
        Csrf::verify();
        $user = Auth::user();
        $current = (string) ($_POST['current_password'] ?? '');
        $next = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        if (!$user || !password_verify($current, $user['password_hash'])) {
            flash('error', 'Current password is incorrect.');
            redirect('admin/settings?tab=store#password');
        }
        if (strlen($next) < 8) {
            flash('error', 'New password must be at least 8 characters.');
            redirect('admin/settings?tab=store#password');
        }
        if (!hash_equals($next, $confirm)) {
            flash('error', 'New passwords do not match.');
            redirect('admin/settings?tab=store#password');
        }

        AdminUser::updatePassword((int) $user['id'], password_hash($next, PASSWORD_DEFAULT));
        flash('success', 'Password updated.');
        redirect('admin/settings?tab=store#password');
    }
}
