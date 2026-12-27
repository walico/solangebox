<?php

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function banner_icon(string $tone): string
{
    $paths = [
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6m0-10h.01"/>',
        'success' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
        'warning' => '<path d="M10.3 4.3 2.8 17.5A2 2 0 0 0 4.5 20h15a2 2 0 0 0 1.7-2.5L13.7 4.3a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4m0 4h.01"/>',
        'danger' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v5m0 3h.01"/>',
    ];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$tone] ?? $paths['info']) . '</svg>';
}

function url(string $path = ''): string
{
    $path = trim($path);
    if ($path === '' || $path === '/') {
        return BASE_PATH === '' ? '/' : BASE_PATH . '/';
    }
    return rtrim(BASE_PATH, '/') . '/' . ltrim($path, '/');
}

function public_web_prefix(): string
{
    static $prefix = null;
    if ($prefix !== null) {
        return $prefix;
    }

    $doc = rtrim(str_replace('\\', '/', (string) ($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
    $assetsInsidePublic = $doc !== '' && is_dir($doc . '/public/assets');
    $assetsAtRoot = $doc !== '' && is_dir($doc . '/assets');

    if ($assetsInsidePublic && !$assetsAtRoot) {
        $prefix = rtrim(BASE_PATH, '/') . '/public';
        return $prefix;
    }

    $prefix = rtrim(BASE_PATH, '/');
    return $prefix;
}

function asset(string $path): string
{
    return public_web_prefix() . '/assets/' . ltrim($path, '/');
}

function uploaded(string $path): string
{
    return public_web_prefix() . '/' . ltrim($path, '/');
}

function redirect(string $path, int $code = 302): never
{
    if (class_exists('UndoService')) {
        UndoService::finish();
    }
    header('Location: ' . url($path), true, $code);
    exit;
}

function is_platform_path(?string $path = null): bool
{
    $path ??= ($GLOBALS['request_path'] ?? '/');
    return $path === '/signup' || str_starts_with($path, '/signup/')
        || $path === '/login' || str_starts_with($path, '/login/')
        || $path === '/forgot' || str_starts_with($path, '/forgot/')
        || $path === '/reset' || str_starts_with($path, '/reset/');
}

function is_platform_host(?string $host = null): bool
{
    $host ??= Shop::host();
    $hosts = config('platform.hosts', ['localhost', '127.0.0.1']);
    if (!is_array($hosts)) {
        $hosts = ['localhost', '127.0.0.1'];
    }
    $hosts = array_map(static fn ($item) => strtolower((string) $item), $hosts);
    return in_array(strtolower($host), $hosts, true);
}

function is_platform(): bool
{
    return !empty($GLOBALS['platform']);
}

function tenant_absolute_url(string $host, string $path = ''): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443);
    $port = (int) ($_SERVER['SERVER_PORT'] ?? 0);
    $portSuffix = '';
    if ($port > 0 && !in_array($port, [80, 443], true)) {
        $portSuffix = ':' . $port;
    }
    $host = strtolower(trim($host));
    $host = preg_replace('/:\d+$/', '', $host) ?? $host;
    return ($https ? 'https' : 'http') . '://' . $host . $portSuffix . url($path);
}

function money(int|float|string|null $amount): string
{
    $value = (int) $amount;
    $symbol = setting('currency_symbol', config('currency_symbol', 'MK'));
    return $symbol . ' ' . number_format($value, 0, '.', ',');
}

function config(string $key, mixed $default = null): mixed
{
    $config = $GLOBALS['app_config'] ?? [];
    $parts = explode('.', $key);
    $value = $config;
    foreach ($parts as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

function setting(string $key, mixed $default = null): mixed
{
    if (isset($GLOBALS['settings_override']) && is_array($GLOBALS['settings_override'])) {
        return $GLOBALS['settings_override'][$key] ?? $default;
    }

    if (!isset($GLOBALS['settings_cache']) || !is_array($GLOBALS['settings_cache'])) {
        $GLOBALS['settings_cache'] = [];
        foreach (db()->query('SELECT key, value FROM settings')->fetchAll() as $row) {
            $GLOBALS['settings_cache'][$row['key']] = $row['value'];
        }
    }
    return $GLOBALS['settings_cache'][$key] ?? $default;
}

function setting_flush(): void
{
    unset($GLOBALS['settings_cache']);
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return $message;
    }
    $value = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return $value;
}

function old(string $key, mixed $default = ''): mixed
{
    $value = $_SESSION['_old'][$key] ?? $default;
    return $value;
}

function remember_old(array $data): void
{
    $_SESSION['_old'] = $data;
}

function clear_old(): void
{
    unset($_SESSION['_old']);
}

function slugify(string $value): string
{
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9]+/i', '-', $value) ?? '';
    return trim($value, '-') ?: 'item';
}

function current_path(): string
{
    return $GLOBALS['request_path'] ?? '/';
}

function store_return(): string
{
    $path = ltrim(current_path(), '/');
    $query = $_GET;
    unset($query['added']);
    $qs = http_build_query($query);
    return $qs === '' ? $path : $path . '?' . $qs;
}

function is_active(string $path): bool
{
    $current = current_path();
    $path = '/' . ltrim($path, '/');
    if ($path === '/') {
        return $current === '/';
    }
    return $current === $path || str_starts_with($current, rtrim($path, '/') . '/');
}

function active_theme(): string
{
    $theme = preg_replace('/[^a-z0-9_-]/i', '', (string) ($GLOBALS['shop']['theme'] ?? 'shoppane')) ?? '';
    if ($theme === '' || !is_dir(ROOT_PATH . '/themes/' . $theme)) {
        return 'shoppane';
    }
    return $theme;
}

function is_admin_view(string $template): bool
{
    return $template === 'layouts/admin'
        || $template === 'layouts/admin-auth'
        || $template === 'layouts/superadmin'
        || $template === 'layouts/superadmin-auth'
        || $template === 'layouts/platform'
        || $template === 'layouts/setup'
        || str_starts_with($template, 'admin/')
        || str_starts_with($template, 'superadmin/')
        || str_starts_with($template, 'platform/');
}

function theme_path(string $template): string
{
    $template = ltrim(str_replace('\\', '/', $template), '/');
    if (str_contains($template, '..')) {
        throw new RuntimeException('Invalid view: ' . $template);
    }
    if (str_starts_with($template, 'store/')) {
        $template = substr($template, strlen('store/'));
    }
    if (str_ends_with($template, '.php')) {
        $template = substr($template, 0, -4);
    }
    return ROOT_PATH . '/themes/' . active_theme() . '/' . $template . '.php';
}

function json_response(array $data, int $status = 200): never
{
    if (class_exists('UndoService')) {
        UndoService::finish();
    }
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function api_body(): array
{
    $raw = file_get_contents('php://input');
    if (is_string($raw) && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    return $_POST;
}

function view(string $template, array $data = []): void
{
    extract($data, EXTR_SKIP);
    $file = is_admin_view($template)
        ? ROOT_PATH . '/app/views/' . $template . '.php'
        : theme_path($template);
    if (!is_file($file)) {
        throw new RuntimeException('View not found: ' . $template);
    }
    require $file;
}

function layout(string $layoutName, string $template, array $data = []): void
{
    if (class_exists('UndoService')) {
        UndoService::finish();
    }
    $data['content_template'] = $template;
    view('layouts/' . $layoutName, $data);
}

function request_method(): string
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $override = strtoupper((string) ($_POST['_method'] ?? ''));
    if ($method === 'POST' && in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
        return $override;
    }
    return $method;
}

function unique_token(int $bytes = 16): string
{
    return bin2hex(random_bytes($bytes));
}

function client_ip(): string
{
    $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    return $ip !== '' ? $ip : '0.0.0.0';
}

function request_is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443);
}

function product_price(array $product, ?array $variant = null): int
{
    if (class_exists('DiscountService')) {
        return DiscountService::effectivePrice($product, $variant);
    }
    $base = !empty($product['sale_price']) ? (int) $product['sale_price'] : (int) $product['price'];
    $extra = $variant ? (int) ($variant['extra_price'] ?? 0) : 0;
    return $base + $extra;
}

function platform_money(int|float|string|null $amount): string
{
    return 'MK ' . number_format((int) $amount, 0, '.', ',');
}

function percent_delta(int|float $current, int|float $previous): array
{
    if ((float) $previous === 0.0) {
        $pct = (float) $current > 0 ? 100.0 : 0.0;
    } else {
        $pct = (((float) $current - (float) $previous) / (float) $previous) * 100;
    }
    return [
        'value' => round($pct, 1),
        'up' => $pct >= 0,
        'label' => ($pct >= 0 ? '+' : '') . rtrim(rtrim(number_format($pct, 1, '.', ''), '0'), '.') . '%',
    ];
}

function product_types(): array
{
    return [
        'general' => 'General',
        'fashion' => 'Fashion & apparel',
        'cosmetics' => 'Cosmetics',
        'electronics' => 'Electronics',
        'hardware' => 'Hardware',
        'food' => 'Food',
        'home' => 'Home & furniture',
    ];
}

function product_units(): array
{
    return [
        'pcs' => 'Pieces',
        'kg' => 'Kilogram',
        'g' => 'Gram',
        'L' => 'Litre',
        'ml' => 'Millilitre',
        'm' => 'Metre',
        'pack' => 'Pack',
        'box' => 'Box',
    ];
}

function low_stock_threshold(): int
{
    $value = (int) setting('low_stock_threshold', '5');
    return max(0, min(999, $value));
}

function stock_class(int $stock): string
{
    if ($stock <= 0) {
        return 'stock-out';
    }
    if ($stock <= low_stock_threshold()) {
        return 'stock-low';
    }
    return 'stock-ok';
}

function platform_setting(string $key, mixed $default = null): mixed
{
    try {
        $stmt = Shop::central()->prepare('SELECT value FROM platform_settings WHERE key = :key');
        $stmt->execute(['key' => $key]);
        $value = $stmt->fetchColumn();
        return $value === false ? $default : $value;
    } catch (Throwable) {
        return $default;
    }
}

function shop_addon_enabled(string $addon): bool
{
    if (!isset($GLOBALS['shop'])) {
        return false;
    }
    if (class_exists('Feature') && Feature::exists($addon)) {
        return Shop::hasFeature($addon);
    }
    return in_array($addon, Shop::enabledAddons(), true);
}

function feature(string $key): bool
{
    if (!isset($GLOBALS['shop'])) {
        return false;
    }
    return Shop::hasFeature($key);
}

function whatsapp_number(): string
{
    $number = trim((string) setting('whatsapp', setting('phone', '0988 090 570')));
    return $number !== '' ? $number : '0988 090 570';
}

function whatsapp_url(string $message = ''): string
{
    if (!shop_addon_enabled('whatsapp')) {
        return url('contact');
    }
    $digits = preg_replace('/\D+/', '', whatsapp_number()) ?? '';
    if (str_starts_with($digits, '0')) {
        $digits = '265' . substr($digits, 1);
    }
    $url = 'https://wa.me/' . $digits;
    if ($message !== '') {
        $url .= '?text=' . rawurlencode($message);
    }
    return $url;
}

function facebook_url(): string
{
    $url = trim((string) setting('facebook', 'https://web.facebook.com/profile.php?id=100070015074458'));
    return $url !== '' ? $url : 'https://web.facebook.com/profile.php?id=100070015074458';
}

function instagram_url(): string
{
    $url = trim((string) setting('instagram', 'https://www.instagram.com/kaleki'));
    return $url !== '' ? $url : 'https://www.instagram.com/kaleki';
}

function variant_label(?array $variant, ?array $product = null): string
{
    if (!$variant) {
        return '';
    }
    $parts = array_filter([
        $variant['size'] ?? null,
        $variant['color'] ?? null,
    ], static fn ($part) => $part !== null && $part !== '');
    return implode(' / ', $parts);
}

function option_prompt(?array $product): string
{
    $one = trim((string) ($product['option1_label'] ?? 'Size'));
    $two = trim((string) ($product['option2_label'] ?? 'Colour'));
    $one = $one !== '' ? $one : 'Size';
    $two = $two !== '' ? $two : 'Colour';
    return $one . ' / ' . $two;
}

function admin_partial(string $name, array $data = []): void
{
    extract($data, EXTR_SKIP);
    $file = ROOT_PATH . '/app/views/admin/partials/' . $name . '.php';
    if (!is_file($file)) {
        throw new RuntimeException('Partial not found: ' . $name);
    }
    require $file;
}
