<?php
$tab = $tab ?? 'store';
$s = $settings ?? [];
$on = static fn (string $key, string $default = '1'): bool => (string) ($s[$key] ?? $default) !== '0';
$footer = (string) ($s['receipt_footer'] ?? '');
$setIcon = static function (string $name): string {
    $paths = [
        'archive' => '<rect x="3" y="4" width="18" height="4" rx="1"/><path d="M5 8v11a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8M10 12h4"/>',
        'shield' => '<path d="M12 3 20 6v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3Z"/><path d="m9 12 2 2 4-4"/>',
        'download' => '<path d="M12 3v12m-5-5 5 5 5-5M4 16v4h16v-4"/>',
        'receipt' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z"/><path d="M9 8h6M9 12h6"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6m0-10h.01"/>',
        'check' => '<path d="m5 12 4 4L19 6"/>',
    ];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
};
$switch = static function (string $name, string $title, string $description, bool $checked, string $attrs = '', string $status = '') use (&$on): void {
    ?>
    <label class="setting-row">
        <span class="setting-row-text"><strong><?= e($title) ?></strong><small><?= e($description) ?></small></span>
        <?php if ($status !== ''): ?><span class="setting-row-status"><?= e($status) ?></span><?php endif; ?>
        <input class="setting-switch" type="checkbox" role="switch" name="<?= e($name) ?>" value="1" <?= $checked ? 'checked' : '' ?> <?= $attrs ?>>
    </label>
    <?php
};
$taxRate = (float) ($s['tax_rate'] ?? 0);
$taxText = rtrim(rtrim(number_format($taxRate, 2, '.', ''), '0'), '.');
$lock = (string) ($s['auto_lock'] ?? '5');
$settingsSummary = array_filter([
    (string) ($s['shop_name'] ?? 'Shop'),
    trim(preg_replace('/\s+/', ' ', (string) ($s['address'] ?? ''))),
    'Sales tax ' . $taxText . '%',
    $on('round_cash', '0') ? 'Cash rounded' : 'Cash not rounded',
    $lock === 'never' ? 'Till never locks automatically' : 'Till locks after ' . $lock . ' min',
]);
$previewStaff = (string) ((Auth::user()['full_name'] ?? '') ?: (Auth::user()['username'] ?? 'Cashier'));
$previewSubtotal = 4500;
$previewTax = (int) round($previewSubtotal * $taxRate / 100);
?>
<div class="board-page settings-page">
    <header class="board-hero">
        <div>
            <h1>Settings</h1>
            <p><?= e(implode(' · ', $settingsSummary)) ?></p>
        </div>
        <div class="board-hero-actions">
            <?php if (Auth::can('reports.view')): ?>
                <a class="board-ghost" href="<?= e(url('admin/archive')) ?>"><?= $setIcon('archive') ?> Archive</a>
            <?php endif; ?>
            <?php if (Auth::can('users.manage')): ?>
                <a class="board-ghost" href="<?= e(url('admin/users')) ?>"><?= $setIcon('shield') ?> Security</a>
            <?php endif; ?>
            <?php if ($tab === 'appearance'): ?>
                <button class="board-ghost" type="submit" form="palette-reset-form" title="Restore the default shop colors">Reset to default</button>
            <?php endif; ?>
            <?php if ((Auth::user()['role'] ?? '') === 'owner'): ?>
                <a class="board-export" href="<?= e(url('admin/settings/backup')) ?>"><?= $setIcon('download') ?> Download backup</a>
            <?php endif; ?>
        </div>
    </header>
    <nav class="board-tabs" aria-label="Settings sections">
        <?php foreach (['store' => 'Store', 'receipt' => 'Receipt', 'appearance' => 'Appearance', 'alerts' => 'Alerts', 'payments' => 'Payments'] as $key => $label): ?>
            <a href="<?= e(url('admin/settings?tab=' . $key)) ?>" class="<?= $tab === $key ? 'is-active' : '' ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if ($tab === 'store'): ?>
        <div class="settings-split settings-main-split">
          <div class="settings-store-main">
            <form class="settings-store-form" method="post" enctype="multipart/form-data" action="<?= e(url('admin/settings')) ?>" data-settings-form="store">
                <?= Csrf::field() ?>
                <input type="hidden" name="tab" value="store">
                <input type="hidden" name="include_data" value="1">
                <div class="board-card settings-card">
                <div class="settings-card-head">
                    <div><h2>Store details</h2><p>Printed at the top of every receipt and shown on your storefront.</p></div>
                    <span class="settings-unsaved" data-settings-state hidden>Unsaved</span>
                </div>
                <div class="settings-fields">
                    <?php $storeLogo = (string) ($s['logo'] ?? ''); $storeInitial = e(mb_strtoupper(mb_substr((string) ($s['shop_name'] ?? 'Shop'), 0, 1))); ?>
                    <div class="settings-logo-field" data-logo-field data-logo-url="<?= e($storeLogo !== '' ? uploaded($storeLogo) : '') ?>">
                        <label for="store-logo">Store logo</label>
                        <div class="settings-logo-row">
                            <span class="settings-logo-preview" data-logo-preview>
                                <?php if ($storeLogo !== ''): ?>
                                    <img src="<?= e(uploaded($storeLogo)) ?>" alt="Store logo">
                                <?php else: ?>
                                    <?= $storeInitial ?>
                                <?php endif; ?>
                            </span>
                            <div class="settings-logo-controls">
                                <input id="store-logo" type="file" name="logo" accept="image/png,image/jpeg,image/webp,image/gif" aria-describedby="store-logo-help">
                                <div class="settings-logo-meta">
                                    <small id="store-logo-help">PNG, JPEG, WEBP, or GIF. Maximum size 4 MB.</small>
                                    <?php if ($storeLogo !== ''): ?>
                                        <button type="button" class="settings-logo-remove" data-logo-remove>Remove logo</button>
                                    <?php endif; ?>
                                </div>
                                <input type="hidden" name="remove_logo" value="0" data-logo-removed>
                                <small class="settings-logo-error" data-logo-error role="alert" hidden></small>
                            </div>
                        </div>
                    </div>
                    <label>Store name <input type="text" name="shop_name" value="<?= e($s['shop_name'] ?? '') ?>" required></label>
                    <label>Address <textarea name="address" rows="1"><?= e($s['address'] ?? '') ?></textarea></label>
                    <div class="settings-pair">
                        <label>Phone <input type="text" name="phone" value="<?= e($s['phone'] ?? '') ?>"></label>
                        <label>Email <input type="email" name="email" value="<?= e($s['email'] ?? '') ?>"></label>
                    </div>
                    <div class="settings-pair">
                        <div class="settings-option">
                            <label>Sales tax
                                <span class="settings-tax"><input type="number" name="tax_rate" min="0" max="100" step="0.01" value="<?= e($taxText) ?>"><span>%</span></span>
                            </label>
                            <small>Tax rate applied by your shop.</small>
                        </div>
                        <div class="settings-option">
                            <span class="settings-option-title">Cash</span>
                            <label class="settings-cash">
                                <span><strong>Round cash totals</strong></span>
                                <input class="setting-switch" type="checkbox" role="switch" name="round_cash" value="1" <?= $on('round_cash', '0') ? 'checked' : '' ?>>
                            </label>
                            <small>Round cash payments at the register.</small>
                        </div>
                    </div>
                    <details class="settings-more">
                        <summary>More store details</summary>
                        <div class="settings-fields">
                            <div class="settings-pair">
                                <label>Tagline <input type="text" name="tagline" value="<?= e($s['tagline'] ?? '') ?>"></label>
                                <label>Contact name <input type="text" name="admin_name" value="<?= e($s['admin_name'] ?? '') ?>"></label>
                                <label>Website <input type="text" name="website" value="<?= e($s['website'] ?? '') ?>"></label>
                                <label>WhatsApp <input type="text" name="whatsapp" value="<?= e($s['whatsapp'] ?? '') ?>"></label>
                                <label>Facebook <input type="url" name="facebook" value="<?= e($s['facebook'] ?? '') ?>"></label>
                                <label>Instagram <input type="url" name="instagram" value="<?= e($s['instagram'] ?? '') ?>"></label>
                            </div>
                            <label>About <textarea name="about" rows="4"><?= e($s['about'] ?? '') ?></textarea></label>
                        </div>
                    </details>
                </div>
                </div>
                <div class="board-card settings-card">
                    <div class="settings-card-head"><div><h2>Shop data</h2><p>Currency, stock levels and default product settings.</p></div></div>
                    <div class="settings-fields">
                        <div class="settings-pair">
                            <label>Currency symbol <input type="text" name="currency_symbol" value="<?= e($s['currency_symbol'] ?? 'MK') ?>" required></label>
                            <label>Low-stock line <input type="number" name="low_stock_threshold" min="0" max="999" value="<?= e((string) ($s['low_stock_threshold'] ?? '5')) ?>"></label>
                            <label>Monthly target <input type="number" name="monthly_target" min="0" value="<?= e((string) ($s['monthly_target'] ?? '0')) ?>"></label>
                            <label>Default product type
                                <select name="default_product_type">
                                    <?php foreach (product_types() as $key => $label): ?>
                                        <option value="<?= e($key) ?>" <?= ($s['default_product_type'] ?? 'general') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                        </div>
                    </div>
                <div class="settings-form-actions">
                    <button class="settings-button settings-button-ghost" type="reset" data-settings-discard>Discard</button>
                    <button class="settings-button settings-button-primary" type="submit"><?= $setIcon('check') ?> Save changes</button>
                </div>
                </div>
            </form>
            <article class="board-card settings-card">
                <div class="settings-card-head"><div><h2>Backups and exports</h2><p>Download a copy of your shop's data.</p></div></div>
                <div class="board-hero-actions">
                    <?php if ((Auth::user()['role'] ?? '') === 'owner'): ?>
                        <a class="settings-button settings-button-primary" href="<?= e(url('admin/settings/backup')) ?>">Download backup</a>
                    <?php endif; ?>
                    <a class="settings-button settings-button-ghost" href="<?= e(url('admin/settings/export')) ?>">Export everything as CSV</a>
                </div>
            </article>
            <form class="board-card stack-form settings-card settings-secondary" id="password" method="post" action="<?= e(url('admin/account/password')) ?>">
                <?= Csrf::field() ?>
                <div class="settings-card-head"><div><h2>Password</h2><p>Change the password for your account.</p></div></div>
                <label>Current password <input type="password" name="current_password" required autocomplete="current-password"></label>
                <div class="settings-pair">
                    <label>New password <input type="password" name="new_password" required minlength="8" autocomplete="new-password"></label>
                    <label>Confirm new password <input type="password" name="confirm_password" required minlength="8" autocomplete="new-password"></label>
                </div>
                <button class="settings-button settings-button-primary" type="submit">Update password</button>
            </form>
          </div>
            <aside class="board-card settings-card settings-where">
                <div class="settings-card-head"><div><h2>Where these show</h2><p>One place to change them, everywhere at once.</p></div></div>
                <ul>
                    <li><span class="settings-where-icon"><?= $setIcon('receipt') ?></span><div><strong>Printed receipts</strong><p>Store logo and name on the receipt.</p></div></li>
                    <li><span class="settings-where-icon"><?= $setIcon('mail') ?></span><div><strong>Storefront and contact</strong><p>Your address, phone and email for customers.</p></div></li>
                    <li><span class="settings-where-icon"><?= $setIcon('receipt') ?></span><div><strong>Z-reports and exports</strong><p>The store name on your shop records.</p></div></li>
                </ul>
                <div class="settings-info"><?= $setIcon('info') ?><span>Save your changes to update these details across the shop.</span></div>
            </aside>
        </div>
    <?php elseif ($tab === 'receipt'): ?>
        <div class="settings-split settings-main-split">
            <form class="board-card stack-form settings-card" method="post" action="<?= e(url('admin/settings')) ?>" data-receipt-form data-settings-form="receipt" data-settings-auto>
                <?= Csrf::field() ?>
                <input type="hidden" name="tab" value="receipt">
                <div class="settings-card-head">
                    <div><h2>What prints</h2><p>Changes show on the paper straight away and apply to the next sale.</p></div>
                    <span class="settings-save-state" data-settings-state role="status" hidden></span>
                </div>
                <div class="settings-rows">
                    <?php
                    $switch('receipt_show_logo', 'Show logo', 'The ' . ($s['shop_name'] ?? 'shop') . ' mark above the store name.', $on('receipt_show_logo'), 'data-receipt-logo');
                    $switch('receipt_show_points', 'Show customer points', 'Customers see their points at the bottom.', $on('receipt_show_points'), 'data-receipt-points');
                    $switch('receipt_show_staff', 'Show who served', 'Name and receipt number. Handy for returns.', $on('receipt_show_staff'), 'data-receipt-staff');
                    $switch('receipt_email_default', 'Email receipts by default', 'Customers with an email get one; paper only if they ask.', $on('receipt_email_default', '0'), 'data-receipt-email');
                    ?>
                </div>
                <label class="settings-footer">Footer line
                    <textarea name="receipt_footer" rows="4" maxlength="120" data-receipt-footer><?= e($footer) ?></textarea>
                    <span class="settings-footer-meta"><small>Return policy, opening hours, a thank-you.</small><small><span data-footer-count><?= mb_strlen($footer) ?></span>/120</small></span>
                </label>
                <noscript><button class="settings-button settings-button-primary" type="submit">Save receipt</button></noscript>
            </form>
            <aside class="receipt-preview settings-receipt-preview" data-receipt-preview>
                <div class="settings-preview-head">
                    <div><h2>Preview</h2><p>W-00120 · <?= e(date('M j')) ?> · <span data-preview-email><?= $on('receipt_email_default', '0') ? 'emailed' : 'paper' ?></span></p></div>
                    <span class="settings-email-badge" data-preview-email-badge <?= $on('receipt_email_default', '0') ? '' : 'hidden' ?>>Email first</span>
                </div>
                <div class="settings-paper">
                    <div class="settings-paper-brand">
                        <span class="settings-paper-logo <?= !empty($s['logo']) ? 'has-image' : '' ?>" data-preview-logo <?= $on('receipt_show_logo') ? '' : 'hidden' ?>><?php if (!empty($s['logo'])): ?><img src="<?= e(uploaded((string) $s['logo'])) ?>" alt="Store logo"><?php else: ?><?= e(mb_strtoupper(mb_substr((string) ($s['shop_name'] ?? 'Shop'), 0, 1))) ?><?php endif; ?></span>
                        <strong><?= e($s['shop_name'] ?? 'Shop') ?></strong>
                        <?php if (!empty($s['address'])): ?><span><?= nl2br(e((string) $s['address'])) ?></span><?php endif; ?>
                        <span><?= e(date('M j, Y · g:i A')) ?></span>
                    </div>
                    <div class="settings-paper-line"><span>1 × Sample item</span><span><?= e(money(3000)) ?></span></div>
                    <div class="settings-paper-line"><span>1 × Another item</span><span><?= e(money(1500)) ?></span></div>
                    <div class="settings-paper-section">
                        <div class="settings-paper-line"><span>Subtotal</span><span><?= e(money($previewSubtotal)) ?></span></div>
                        <div class="settings-paper-line"><span>Tax <?= e($taxText) ?>%</span><span><?= e(money($previewTax)) ?></span></div>
                        <div class="settings-paper-line settings-paper-total"><span>Total</span><span><?= e(money($previewSubtotal + $previewTax)) ?></span></div>
                    </div>
                    <div class="settings-paper-section">
                        <div class="settings-paper-line"><span>Cash</span><span><?= e(money($previewSubtotal + $previewTax)) ?></span></div>
                        <div class="settings-paper-line"><span>Change</span><span><?= e(money(0)) ?></span></div>
                    </div>
                    <div class="settings-paper-footer">
                        <p data-preview-points <?= $on('receipt_show_points') ? '' : 'hidden' ?>>Customer points · 24 points</p>
                        <p data-preview-staff <?= $on('receipt_show_staff') ? '' : 'hidden' ?>>Served by <?= e($previewStaff) ?> · W-00120</p>
                        <p data-preview-footer><?= e($footer !== '' ? $footer : 'Thank you for shopping with us.') ?></p>
                        <div class="settings-barcode" aria-hidden="true"></div>
                    </div>
                </div>
            </aside>
        </div>
    <?php elseif ($tab === 'appearance'): ?>
        <?php
        $palette = ThemeService::palette();
        $paletteActive = ThemeService::isActive();
        $paletteWarnings = $paletteActive ? ThemeService::contrastWarnings($palette) : [];
        $paletteTokens = ThemeService::tokens($palette);
        ?>
        <article class="board-card settings-card settings-theme" style="<?php
            foreach ($paletteTokens as $token => $value) {
                echo '--preview-' . str_replace('_', '-', $token) . ':' . e($value) . ';';
            }
        ?>">
            <div class="settings-card-head"><div><h2>Theme</h2><p>Saved on this till only — each device keeps its own.</p></div></div>
            <div class="theme-cards">
                <?php foreach ([
                    'monochrome' => ['Black & white', 'Default black and white theme.'],
                    'lavender' => ['Lavender', 'Soft lavender and blue.'],
                ] as $modeKey => [$modeLabel, $modeDescription]): ?>
                    <button type="button" class="theme-card" data-theme-set="<?= e($modeKey) ?>" aria-pressed="false">
                        <span class="theme-preview" aria-hidden="true"><span class="theme-mock theme-mock-<?= e($modeKey) ?>" aria-hidden="true"><span class="theme-mock-side"><i></i><i></i><i></i><i></i></span><span class="theme-mock-main"><span class="theme-mock-top"></span><span class="theme-mock-tiles"><i></i><i></i><i></i></span><span class="theme-mock-panel"><i></i><i></i><b></b></span></span></span></span>
                        <span class="theme-card-check" aria-hidden="true"><?= $setIcon('check') ?></span>
                        <strong><?= e($modeLabel) ?></strong><span class="theme-card-description"><?= e($modeDescription) ?></span>
                    </button>
                <?php endforeach; ?>
                <button type="button" class="theme-card" data-theme-set="light" aria-pressed="false">
                    <span class="theme-preview theme-preview-light" aria-hidden="true"><span class="theme-mock theme-mock-light<?= $paletteActive ? ' theme-mock-custom' : '' ?>" aria-hidden="true"><span class="theme-mock-side"><i></i><i></i><i></i><i></i></span><span class="theme-mock-main"><span class="theme-mock-top"></span><span class="theme-mock-tiles"><i></i><i></i><i></i></span><span class="theme-mock-panel"><i></i><i></i><b></b></span></span></span></span>
                    <span class="theme-card-check" aria-hidden="true"><?= $setIcon('check') ?></span>
                    <strong>Light</strong><span class="theme-card-description" >Warm paper. Best on the shop floor.</span>
                </button>
                <button type="button" class="theme-card" data-theme-set="dark" aria-pressed="false">
                    <span class="theme-preview theme-preview-dark" aria-hidden="true"><span class="theme-mock theme-mock-dark" aria-hidden="true"><span class="theme-mock-side"><i></i><i></i><i></i><i></i></span><span class="theme-mock-main"><span class="theme-mock-top"></span><span class="theme-mock-tiles"><i></i><i></i><i></i></span><span class="theme-mock-panel"><i></i><i></i><b></b></span></span></span></span>
                    <span class="theme-card-check" aria-hidden="true"><?= $setIcon('check') ?></span>
                    <strong>Dark</strong><span class="theme-card-description" >Dark backgrounds with your primary color for actions.</span>
                </button>
                <button type="button" class="theme-card" data-theme-set="system" aria-pressed="false">
                    <span class="theme-preview theme-preview-system" aria-hidden="true"><span class="theme-mock <?= match (ThemeService::adminDefault()) { 'light' => 'theme-mock-light theme-mock-custom', 'lavender' => 'theme-mock-lavender', default => 'theme-mock-monochrome' } ?>" aria-hidden="true"><span class="theme-mock-side"><i></i><i></i><i></i><i></i></span><span class="theme-mock-main"><span class="theme-mock-top"></span><span class="theme-mock-tiles"><i></i><i></i><i></i></span><span class="theme-mock-panel"><i></i><i></i><b></b></span></span></span><span class="theme-mock theme-mock-dark" aria-hidden="true"><span class="theme-mock-side"><i></i><i></i><i></i><i></i></span><span class="theme-mock-main"><span class="theme-mock-top"></span><span class="theme-mock-tiles"><i></i><i></i><i></i></span><span class="theme-mock-panel"><i></i><i></i><b></b></span></span></span></span>
                    <span class="theme-card-check" aria-hidden="true"><?= $setIcon('check') ?></span>
                    <strong>Match system</strong><span class="theme-card-description" data-system-theme>Follow the device setting.</span>
                </button>
            </div>
        </article>
        <div class="settings-split palette-split">
            <form class="board-card stack-form palette-form" method="post" action="<?= e(url('admin/settings')) ?>" data-palette-form>
                <?= Csrf::field() ?>
                <input type="hidden" name="tab" value="appearance">
                <div class="board-card-head">
                    <div>
                        <h2>Shop colors</h2>
                        <p>Saving custom colors updates light mode and the storefront. Dark mode uses your primary color for buttons, links, and highlights.</p>
                    </div>
                </div>
                <div class="palette-presets" role="group" aria-label="Preset palettes">
                    <?php foreach (ThemeService::presets() as $presetKey => $preset): ?>
                        <button type="button" class="palette-preset" data-palette-preset="<?= e($presetKey) ?>" data-palette-colors="<?= e(json_encode($preset['colors'], JSON_UNESCAPED_SLASHES) ?: '{}') ?>">
                            <span class="palette-preset-swatches" aria-hidden="true">
                                <?php foreach (['primary', 'secondary', 'accent', 'background', 'surface'] as $swatch): ?>
                                    <i style="background:<?= e($preset['colors'][$swatch]) ?>"></i>
                                <?php endforeach; ?>
                            </span>
                            <?= e($preset['label']) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
                <?php foreach (ThemeService::fields() as $field => $meta): ?>
                    <label class="palette-field">
                        <span><?= e($meta['label']) ?></span>
                        <small><?= e($meta['hint']) ?></small>
                        <span class="palette-inputs">
                            <input type="color" value="<?= e($palette[$field]) ?>" data-palette-picker="<?= e($field) ?>" aria-label="<?= e($meta['label']) ?> color">
                            <input type="text" name="<?= e($field) ?>" value="<?= e($palette[$field]) ?>" maxlength="7" spellcheck="false" autocomplete="off" data-palette-hex="<?= e($field) ?>" inputmode="text">
                        </span>
                    </label>
                <?php endforeach; ?>
                <p class="palette-warning" data-palette-warning <?= $paletteWarnings ? '' : 'hidden' ?>><?= e(implode(' ', $paletteWarnings)) ?></p>
                <div class="palette-actions" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center">
                    <button class="btn btn-ink" type="submit">Save colors</button>
                </div>
            </form>
            <form method="post" action="<?= e(url('admin/settings')) ?>" id="palette-reset-form" class="palette-reset" hidden>
                <?= Csrf::field() ?>
                <input type="hidden" name="tab" value="appearance">
                <input type="hidden" name="reset_palette" value="1">
            </form>
            <aside class="board-card palette-preview" data-palette-preview style="<?php
                foreach ($paletteTokens as $token => $value) {
                    echo '--preview-' . str_replace('_', '-', $token) . ':' . e($value) . ';';
                }
            ?>">
                <div class="board-card-head">
                    <div>
                        <h2>Light preview</h2>
                        <p>Preview only. Save to apply these colors to the shop.</p>
                    </div>
                </div>
                <div class="palette-preview-shell">
                    <div class="palette-preview-side">
                        <strong><?= e($s['shop_name'] ?? 'Shop') ?></strong>
                        <span class="is-active">Today</span>
                        <span>Register</span>
                        <span>Catalogue</span>
                    </div>
                    <div class="palette-preview-main">
                        <p class="palette-preview-kicker">Storefront and admin</p>
                        <h3>Sample sale</h3>
                        <p>Buttons, tabs, and cards follow the palette above.</p>
                        <div class="palette-preview-actions">
                            <button type="button" class="palette-preview-primary">Primary</button>
                            <button type="button" class="palette-preview-secondary">Secondary</button>
                            <em>3</em>
                        </div>
                        <div class="palette-preview-card">
                            <span>Surface card</span>
                            <b>MK 12,500</b>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    <?php elseif ($tab === 'alerts'): ?>
        <?php
        $alertItems = [
            ['alert_low_stock', 'Low stock', 'When a product drops to its reorder point.', '1', (int) ($alert_counts['low_stock'] ?? 0) . ' products at or under ' . low_stock_threshold()],
            ['alert_devices', 'Devices', 'A till goes offline or a reader drops under 20%.', '1', (int) ($alert_counts['devices'] ?? 0) . ' offline'],
            ['alert_returns', 'Returns', 'A return needs a store lead to approve it.', '1', (int) ($alert_counts['returns'] ?? 0) . ' returns waiting'],
            ['alert_deposits', 'Deposits', 'Each time a cash bag moves: bagged, picked up, banked.', '1', (int) ($alert_counts['deposits'] ?? 0) . ((int) ($alert_counts['deposits'] ?? 0) === 1 ? ' bag on the way' : ' bags on the way')],
            ['alert_digest', 'Daily digest', 'One summary of the day after you close.', '0', $on('alert_digest', '0') ? 'Enabled' : 'Off'],
        ];
        $alertsOn = count(array_filter($alertItems, static fn($item) => $on($item[0], $item[3])));
        ?>
        <form class="settings-split settings-main-split settings-alerts-form" method="post" action="<?= e(url('admin/settings')) ?>" data-settings-form="alerts" data-settings-auto>
            <?= Csrf::field() ?>
            <input type="hidden" name="tab" value="alerts">
            <article class="board-card settings-card">
                <div class="settings-card-head">
                    <div><h2>What rings the bell</h2><p><span data-alerts-count><?= $alertsOn ?></span> of 5 on. They show in the bell at the top right.</p></div>
                    <div class="settings-alert-actions">
                        <span class="settings-save-state" data-settings-state role="status" hidden></span>
                        <button type="button" class="settings-button settings-button-ghost" data-alerts-all><?= $alertsOn === 5 ? 'Turn all off' : 'Turn all on' ?></button>
                    </div>
                </div>
                <div class="settings-rows">
                    <?php foreach ($alertItems as [$name, $title, $description, $default, $status]): ?>
                        <?php $switch($name, $title, $description, $on($name, $default), 'data-alert', $status); ?>
                    <?php endforeach; ?>
                </div>
            </article>
            <aside class="board-card settings-card settings-autolock">
                <div class="settings-card-head"><div><h2>Auto-lock</h2><p>The till locks itself when nobody taps it.</p></div></div>
                <div class="auto-lock-pills" role="radiogroup" aria-label="Auto-lock">
                    <?php foreach (['2' => '2 min', '5' => '5 min', '10' => '10 min', 'never' => 'Never'] as $key => $label): ?>
                        <label class="<?= $lock === (string) $key ? 'is-active' : '' ?>"><input type="radio" name="auto_lock" value="<?= e((string) $key) ?>" <?= $lock === (string) $key ? 'checked' : '' ?>> <span><?= e($label) ?></span></label>
                    <?php endforeach; ?>
                </div>
                <p class="settings-lock-note" data-lock-note><?= $lock === 'never' ? 'The till stays unlocked until you lock it yourself.' : 'After <strong>' . e($lock) . ' minutes</strong> idle the till asks for a 4-digit PIN.' ?></p>
            </aside>
            <noscript><button class="settings-button settings-button-primary" type="submit">Save alerts</button></noscript>
        </form>
    <?php else: ?>
        <form class="board-card stack-form settings-card settings-secondary" method="post" action="<?= e(url('admin/settings')) ?>">
            <?= Csrf::field() ?>
            <input type="hidden" name="tab" value="payments">
            <div class="settings-card-head"><div><h2>Payments</h2><p>Choose how your shop accepts online payments.</p></div></div>
            <label>Payment mode
                <select name="payment_mode">
                    <option value="sandbox" <?= ($s['payment_mode'] ?? 'sandbox') === 'sandbox' ? 'selected' : '' ?>>Sandbox</option>
                    <option value="paychangu" <?= ($s['payment_mode'] ?? '') === 'paychangu' ? 'selected' : '' ?>>PayChangu</option>
                </select>
            </label>
            <div class="settings-pair">
                <label>PayChangu public key <input type="text" name="paychangu_public_key" value="<?= e($s['paychangu_public_key'] ?? '') ?>" autocomplete="off"></label>
                <label>PayChangu secret key <input type="password" name="paychangu_secret_key" value="<?= e($s['paychangu_secret_key'] ?? '') ?>" autocomplete="off"></label>
            </div>
            <button class="settings-button settings-button-primary" type="submit">Save payments</button>
        </form>
    <?php endif; ?>
</div>
