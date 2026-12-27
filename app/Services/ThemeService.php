<?php

declare(strict_types=1);

final class ThemeService
{
    /** @var array<string, string> */
    public const KEYS = [
        'primary' => 'primary_color',
        'secondary' => 'secondary_color',
        'accent' => 'accent_color',
        'background' => 'background_color',
        'surface' => 'surface_color',
    ];

    /** @return array<string, string> */
    public static function defaults(): array
    {
        return [
            'primary' => '#000000',
            'secondary' => '#262626',
            'accent' => '#000000',
            'background' => '#f5f5f5',
            'surface' => '#ffffff',
        ];
    }

    /** @return array<string, string> */
    private static function lavender(): array
    {
        return [
            'primary' => '#4f5d8c',
            'secondary' => '#6b78a8',
            'accent' => '#7c6fa8',
            'background' => '#efedf8',
            'surface' => '#fbf8ff',
        ];
    }

    /** @return array<string, string> */
    private static function classic(): array
    {
        return [
            'primary' => '#b5532f',
            'secondary' => '#d4654a',
            'accent' => '#d4654a',
            'background' => '#f3efe8',
            'surface' => '#fffdfb',
        ];
    }

    /** @return array<string, array{label:string, hint:string}> */
    public static function fields(): array
    {
        return [
            'primary' => ['label' => 'Primary', 'hint' => 'Main buttons, links, active tabs, and navigation.'],
            'secondary' => ['label' => 'Secondary', 'hint' => 'Secondary actions, highlights, and the storefront footer.'],
            'accent' => ['label' => 'Accent', 'hint' => 'Badges, cart counts, and smaller highlights.'],
            'background' => ['label' => 'Background', 'hint' => 'Page background in light mode.'],
            'surface' => ['label' => 'Surface', 'hint' => 'Cards, forms, and panels.'],
        ];
    }

    /** @return array<string, array{label:string, colors:array<string, string>}> */
    public static function presets(): array
    {
        return [
            'monochrome' => [
                'label' => 'Black & white (default)',
                'colors' => self::defaults(),
            ],
            'lavender' => [
                'label' => 'Lavender',
                'colors' => self::lavender(),
            ],
            'shoppane' => [
                'label' => 'ShopPane',
                'colors' => self::classic(),
            ],
            'ocean' => [
                'label' => 'Ocean',
                'colors' => [
                    'primary' => '#1f6f8b',
                    'secondary' => '#3d8ea8',
                    'accent' => '#e07a3d',
                    'background' => '#eef4f6',
                    'surface' => '#ffffff',
                ],
            ],
            'forest' => [
                'label' => 'Forest',
                'colors' => [
                    'primary' => '#2f6b4f',
                    'secondary' => '#4f8a6a',
                    'accent' => '#c4843a',
                    'background' => '#eef3ee',
                    'surface' => '#fbfdfb',
                ],
            ],
            'ink' => [
                'label' => 'Ink',
                'colors' => [
                    'primary' => '#2c3340',
                    'secondary' => '#4a5568',
                    'accent' => '#c4a46a',
                    'background' => '#f4f2ee',
                    'surface' => '#ffffff',
                ],
            ],
            'berry' => [
                'label' => 'Berry',
                'colors' => [
                    'primary' => '#8a3d62',
                    'secondary' => '#b45d86',
                    'accent' => '#d4a017',
                    'background' => '#f7f0f3',
                    'surface' => '#fffafc',
                ],
            ],
        ];
    }

    public static function normalizeHex(mixed $value): ?string
    {
        $value = strtolower(trim((string) $value));
        if ($value === '') {
            return null;
        }
        if ($value[0] !== '#') {
            $value = '#' . $value;
        }
        if (!preg_match('/^#[0-9a-f]{6}$/', $value)) {
            return null;
        }
        return $value;
    }

    /** @return array<string, string> */
    public static function saved(): array
    {
        $out = [];
        foreach (self::KEYS as $name => $key) {
            $hex = self::normalizeHex(setting($key, ''));
            if ($hex !== null) {
                $out[$name] = $hex;
            }
        }
        return $out;
    }

    public static function isActive(): bool
    {
        if (function_exists('is_platform') && is_platform()) {
            return false;
        }
        return self::saved() !== [];
    }

    /** @return array<string, string> */
    public static function palette(): array
    {
        return array_merge(self::defaults(), self::saved());
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, string>
     */
    public static function fromInput(array $input): array
    {
        $out = [];
        foreach (self::KEYS as $name => $key) {
            $raw = $input[$name] ?? $input[$key] ?? '';
            $hex = self::normalizeHex($raw);
            if ($hex === null) {
                throw new InvalidArgumentException('Enter a six-digit hex color for each palette field.');
            }
            $out[$name] = $hex;
        }
        return $out;
    }

    /** @param array<string, string> $palette */
    public static function save(array $palette): void
    {
        $payload = [];
        foreach (self::KEYS as $name => $key) {
            $hex = self::normalizeHex($palette[$name] ?? '');
            if ($hex === null) {
                throw new InvalidArgumentException('Enter a six-digit hex color for each palette field.');
            }
            $payload[$key] = $hex;
        }
        $payload['palette_saved_monochrome_default'] = '1';
        Setting::put($payload);
        setting_flush();
    }

    public static function adminDefault(): string
    {
        if (self::isActive() && (string) setting('palette_saved_monochrome_default', '') === '1') {
            $palette = self::palette();
            if ($palette === self::lavender()) {
                return 'lavender';
            }
            return $palette === self::defaults() ? 'monochrome' : 'light';
        }
        return 'monochrome';
    }

    public static function reset(): void
    {
        $payload = ['palette_saved_monochrome_default' => ''];
        foreach (self::KEYS as $key) {
            $payload[$key] = '';
        }
        Setting::put($payload);
        setting_flush();
    }

    /** @return array<string, string> */
    public static function tokens(?array $palette = null): array
    {
        $palette = $palette ?? self::palette();
        $primary = $palette['primary'];
        $secondary = $palette['secondary'];
        $accent = $palette['accent'];
        $background = $palette['background'];
        $surface = $palette['surface'];
        $ink = self::readableInk($background, $surface);
        $muted = self::mix($ink, $background, 0.42);
        $line = self::mix($ink, $surface, 0.86);

        return [
            'primary' => $primary,
            'primary_hover' => self::darken($primary, 0.12),
            'primary_soft' => self::mix($primary, $surface, 0.82),
            'primary_ink' => self::mix($primary, $ink, 0.28),
            'on_primary' => self::onColor($primary),
            'secondary' => $secondary,
            'secondary_hover' => self::darken($secondary, 0.12),
            'secondary_soft' => self::mix($secondary, $surface, 0.82),
            'on_secondary' => self::onColor($secondary),
            'accent' => $accent,
            'accent_hover' => self::darken($accent, 0.12),
            'accent_soft' => self::mix($accent, $surface, 0.82),
            'on_accent' => self::onColor($accent),
            'background' => $background,
            'surface' => $surface,
            'ink' => $ink,
            'muted' => $muted,
            'line' => $line,
            'sidebar' => self::mix($background, $surface, 0.45),
        ];
    }

    /** @return list<string> */
    public static function contrastWarnings(?array $palette = null): array
    {
        $palette = $palette ?? self::palette();
        $tokens = self::tokens($palette);
        $warnings = [];
        if (self::contrast($tokens['ink'], $palette['background']) < 4.5) {
            $warnings[] = 'Text may be hard to read on the background color.';
        }
        if (self::contrast($tokens['ink'], $palette['surface']) < 4.5) {
            $warnings[] = 'Text may be hard to read on the surface color.';
        }
        return $warnings;
    }

    public static function renderHead(bool $admin = false): void
    {
        if (function_exists('is_platform') && is_platform()) {
            return;
        }
        $tokens = self::tokens();
        $cssFile = ROOT_PATH . '/public/assets/css/tenant-theme.css';
        $href = asset('css/tenant-theme.css') . '?v=' . (is_file($cssFile) ? (string) filemtime($cssFile) : '1');
        echo '<link rel="stylesheet" href="' . e($href) . '">' . "\n";
        echo '<style id="tenant-theme-vars">' . self::css($tokens) . '</style>' . "\n";
        echo "<script>document.documentElement.dataset.tenantTheme='1';</script>\n";
        if ($admin) {
            echo "<script>document.documentElement.dataset.tenantDark='1';</script>\n";
        }

        if ($admin) {
            $presets = self::presets();
            $custom = self::isActive();
            $data = [
                'default' => self::adminDefault(),
                'custom' => $custom,
                'css' => [
                    'light' => self::css($tokens),
                    'lavender' => self::css(self::tokens($presets['lavender']['colors'])),
                    'monochrome' => self::css(self::tokens($presets['monochrome']['colors'])),
                ],
            ];
            echo '<script id="admin-theme-modes">';
            echo 'window.shoppaneThemes=' . json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';';
            echo <<<'JS'
(function () {
    var config = window.shoppaneThemes;
    try {
        if (!localStorage.getItem('shoppane-theme-default-monochrome')) {
            var previous = localStorage.getItem('shoppane-theme');
            var oldMigration = localStorage.getItem('shoppane-theme-lavender');
            if (previous === 'lavender' || (!oldMigration && previous === 'light' && !config.custom)) {
                localStorage.setItem('shoppane-theme', 'monochrome');
            }
            if (localStorage.getItem('shoppane-theme-before-dark') === 'lavender') {
                localStorage.setItem('shoppane-theme-before-dark', 'monochrome');
            }
            localStorage.setItem('shoppane-theme-lavender', '1');
            localStorage.setItem('shoppane-theme-monochrome', '1');
            localStorage.setItem('shoppane-theme-default-monochrome', '1');
        }
    } catch (e) {}
    config.preference = function () {
        var pref = config.default;
        try { pref = localStorage.getItem('shoppane-theme') || config.default; } catch (e) {}
        return ['light', 'dark', 'system', 'lavender', 'monochrome'].indexOf(pref) !== -1 ? pref : config.default;
    };
    config.apply = function (pref) {
        var root = document.documentElement;
        var dark = pref === 'dark' || (pref === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        var mode = pref === 'system' ? config.default : pref;
        root.dataset.theme = dark ? 'dark' : 'light';
        root.dataset.themePref = pref;
        var key = mode === 'lavender' || mode === 'monochrome' ? mode : 'light';
        document.getElementById('tenant-theme-vars').textContent = config.css[key];
        if (key === 'light' && !config.custom) {
            delete root.dataset.tenantTheme;
        } else {
            root.dataset.tenantTheme = '1';
        }
    };
    config.apply(config.preference());
})();
JS;
            echo "</script>\n";
        }
    }

    private static function css(array $tokens): string
    {
        $css = ':root{';
        foreach ($tokens as $name => $value) {
            $css .= '--tenant-' . str_replace('_', '-', $name) . ':' . $value . ';';
        }
        $primary = $tokens['primary'];
        $bg = '#0b0c0e';
        $card = '#16181c';
        $surface = '#16181c';
        $raised = '#202329';
        $readable = $primary;
        for ($i = 0; $i < 20 && min(self::contrast($readable, $card), self::contrast($readable, $raised)) < 4.5; $i++) {
            $readable = self::mix($readable, '#ffffff', 0.15);
        }
        $hover = self::mix($primary, $tokens['on_primary'] === '#ffffff' ? '#000000' : '#ffffff', 0.12);
        [$r, $g, $b] = self::rgb($primary);
        $dark = [
            'bg' => $bg,
            'card' => $card,
            'sidebar' => $card,
            'deep' => $card,
            'surface' => $surface,
            'raised' => $raised,
            'hover' => '#34383f',
            'line' => '#34383f',
            'ink' => '#ecedef',
            'muted' => '#a3a9b4',
            'primary' => $primary,
            'primary-hover' => $hover,
            'primary-border' => self::contrast($primary, $card) < 1.8 ? $readable : $primary,
            'primary-ink' => $readable,
            'soft' => $raised,
            'soft-alpha' => "rgba($r, $g, $b, 0.28)",
            'on-primary' => $tokens['on_primary'],
            'secondary' => $tokens['secondary'],
            'on-secondary' => $tokens['on_secondary'],
            'secondary-soft' => $raised,
        ];
        foreach ($dark as $name => $value) {
            $css .= '--td-' . $name . ':' . $value . ';';
        }
        return $css . '}';
    }

    /** @return array{0:int,1:int,2:int} */
    public static function rgb(string $hex): array
    {
        $hex = self::normalizeHex($hex) ?? '#000000';
        return [
            hexdec(substr($hex, 1, 2)),
            hexdec(substr($hex, 3, 2)),
            hexdec(substr($hex, 5, 2)),
        ];
    }

    public static function mix(string $from, string $to, float $weightTo): string
    {
        $weightTo = max(0, min(1, $weightTo));
        [$r1, $g1, $b1] = self::rgb($from);
        [$r2, $g2, $b2] = self::rgb($to);
        return sprintf(
            '#%02x%02x%02x',
            (int) round($r1 + ($r2 - $r1) * $weightTo),
            (int) round($g1 + ($g2 - $g1) * $weightTo),
            (int) round($b1 + ($b2 - $b1) * $weightTo)
        );
    }

    public static function darken(string $hex, float $amount): string
    {
        return self::mix($hex, '#000000', $amount);
    }

    public static function luminance(string $hex): float
    {
        $channels = array_map(static function (int $channel): float {
            $value = $channel / 255;
            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, self::rgb($hex));
        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    public static function contrast(string $a, string $b): float
    {
        $l1 = self::luminance($a);
        $l2 = self::luminance($b);
        $light = max($l1, $l2);
        $dark = min($l1, $l2);
        return ($light + 0.05) / ($dark + 0.05);
    }

    public static function onColor(string $background): string
    {
        return self::contrast('#ffffff', $background) >= self::contrast('#1d1a17', $background)
            ? '#ffffff'
            : '#1d1a17';
    }

    private static function readableInk(string $background, string $surface): string
    {
        if ($background === '#efedf8' && $surface === '#fbf8ff') {
            return '#25283d';
        }
        if ($background === '#f5f5f5' && $surface === '#ffffff') {
            return '#000000';
        }
        $candidates = ['#2a241c', '#1d1a17', '#f4efe8', '#ffffff'];
        $best = '#2a241c';
        $bestScore = 0.0;
        foreach ($candidates as $candidate) {
            $score = min(self::contrast($candidate, $background), self::contrast($candidate, $surface));
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $candidate;
            }
        }
        return $best;
    }
}
