<?php
if (!function_exists('admin_icon')) {
    function admin_icon(string $name): string
    {
        $paths = [
            'dashboard' => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.4"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.4"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.4"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.4"/>',
            'reports' => '<path d="M4 19V9"/><path d="M10 19V5"/><path d="M16 19v-7"/><path d="M20 19H4"/>',
            'products' => '<path d="M12 3.5 20 8 12 12.5 4 8 12 3.5Z"/><path d="M4 8v8l8 4.5 8-4.5V8"/><path d="M12 12.5V20.5"/>',
            'inventory' => '<rect x="6" y="3.5" width="12" height="17" rx="2"/><path d="M9 3.5h6v3H9z"/><path d="M9 11h6M9 15h4"/>',
            'categories' => '<path d="M4 7.5h6l2 2h8v8.5a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 18V7.5Z"/><path d="M4 7.5V6.2A1.7 1.7 0 0 1 5.7 4.5H10l2 2"/>',
            'brands' => '<path d="M4 12.5 12.5 4H20v7.5L11.5 20 4 12.5Z"/><circle cx="16" cy="8" r="1.2"/>',
            'orders' => '<path d="M7 3.5h10a1 1 0 0 1 1 1V20l-2-1.2-2 1.2-2-1.2-2 1.2-2-1.2L6 20V4.5a1 1 0 0 1 1-1Z"/><path d="M9 8h6M9 12h6"/>',
            'discounts' => '<path d="M4 12.5 12.5 4H20v7.5L11.5 20 4 12.5Z"/><path d="M9 9.5h.01M15 14.5h.01"/><path d="m9.5 15 5-5"/>',
            'customers' => '<circle cx="12" cy="8" r="3.2"/><path d="M5.5 19.2c1.2-3 3.4-4.5 6.5-4.5s5.3 1.5 6.5 4.5"/>',
            'users' => '<circle cx="9" cy="8" r="2.6"/><circle cx="16" cy="9" r="2.2"/><path d="M4.5 18.5c.9-2.4 2.6-3.6 4.5-3.6s3.6 1.2 4.5 3.6"/><path d="M13.2 18.5c.6-1.6 1.8-2.5 3.3-2.5 1.4 0 2.6.8 3.3 2.3"/>',
            'settings' => '<circle cx="12" cy="12" r="3"/><path d="M12 3.5v2.2M12 18.3v2.2M3.5 12h2.2M18.3 12h2.2M6 6l1.6 1.6M16.4 16.4 18 18M18 6l-1.6 1.6M7.6 16.4 6 18"/>',
            'shops' => '<path d="M4 10.5 12 4l8 6.5V20H4V10.5Z"/><path d="M9 20v-6h6v6"/>',
            'plans' => '<rect x="4" y="5" width="16" height="14" rx="2"/><path d="M8 9h8M8 12h5"/>',
            'logout' => '<path d="M14 7V5.8A1.8 1.8 0 0 1 15.8 4h2.4A1.8 1.8 0 0 1 20 5.8v12.4a1.8 1.8 0 0 1-1.8 1.8h-2.4A1.8 1.8 0 0 1 14 18.2V17"/><path d="M11 12H4"/><path d="m7 9-3 3 3 3"/>',
            'search' => '<circle cx="11" cy="11" r="6"/><path d="m16 16 4 4"/>',
            'bell' => '<path d="M6 16.5h12l-1.2-2.1V10a4.8 4.8 0 0 0-9.6 0v4.4L6 16.5Z"/><path d="M10 18.2a2 2 0 0 0 4 0"/>',
            'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
            'more' => '<circle cx="6" cy="12" r="1.3"/><circle cx="12" cy="12" r="1.3"/><circle cx="18" cy="12" r="1.3"/>',
        ];
        $inner = $paths[$name] ?? '';
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true">' . $inner . '</svg>';
    }
}
