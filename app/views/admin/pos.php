<?php
$session = $session ?? null;
$sold = $sold ?? [];
$tillSummary = $till_summary ?? ['sales' => 0, 'amount' => 0, 'last_at' => null];
$user = Auth::user() ?: [];
$cashier = (string) ($session['cashier_name'] ?? ($user['full_name'] ?: ($user['username'] ?? 'Cashier')));
$recentSold = [];
if ($products) {
    $recentStmt = db()->prepare(
        "SELECT oi.product_id, COALESCE(SUM(oi.qty), 0) AS qty
         FROM order_items oi JOIN orders o ON o.id = oi.order_id
         WHERE o.payment_status = 'paid' AND oi.product_id IS NOT NULL
           AND o.created_at >= :from AND o.created_at <= :to
         GROUP BY oi.product_id"
    );
    $recentStmt->execute([
        'from' => date('Y-m-d 00:00:00', strtotime('-13 days')),
        'to' => date('Y-m-d 23:59:59'),
    ]);
    $recentSold = $recentStmt->fetchAll(PDO::FETCH_KEY_PAIR);
}
$showMargins = Auth::can('products.manage') || Auth::can('reports.view') || Auth::can('finance.view');
$productsJson = [];
$categoryCounts = [];
foreach ($products as $product) {
    $variants = [];
    foreach ($product['variants'] as $variant) {
        $variants[] = [
            'id' => (int) $variant['id'],
            'label' => variant_label($variant, $product) ?: option_prompt($product),
            'stock' => (int) $variant['stock'],
            'price' => product_price($product, $variant),
            'sku' => (string) ($variant['sku'] ?? ''),
            'barcode' => (string) ($variant['barcode'] ?? ''),
        ];
    }
    $categoryId = (int) $product['category_id'];
    $categoryCounts[$categoryId] = ($categoryCounts[$categoryId] ?? 0) + 1;
    $stock = (int) $product['stock'];
    if ($variants) {
        $stock = array_sum(array_column($variants, 'stock'));
    }
    $blurb = trim((string) ($product['brand_name'] ?? ''));
    if (!empty($product['description'])) {
        $blurb = $blurb !== '' ? $blurb . ' · ' . trim((string) $product['description']) : trim((string) $product['description']);
    } elseif (!empty($product['category_name'])) {
        $blurb = $blurb !== '' ? $blurb . ' · ' . trim((string) $product['category_name']) : (string) $product['category_name'];
    }
    $cardPrice = (int) $product['display_price'];
    $margin = isset($product['cost_price']) && $product['cost_price'] !== '' && $cardPrice > 0
        ? (int) round((($cardPrice - (int) $product['cost_price']) / $cardPrice) * 100)
        : null;
    $par = isset($product['reorder_at']) && $product['reorder_at'] !== ''
        ? max(0, (int) $product['reorder_at'])
        : low_stock_threshold();
    $productsJson[] = [
        'id' => (int) $product['id'],
        'name' => (string) $product['name'],
        'sku' => (string) ($product['sku'] ?? ''),
        'barcode' => (string) ($product['barcode'] ?? ''),
        'price' => (int) $product['display_price'],
        'stock' => $stock,
        'sold' => (int) ($sold[(int) $product['id']] ?? 0),
        'category_id' => $categoryId,
        'category_name' => (string) ($product['category_name'] ?? ''),
        'blurb' => $blurb,
        'image' => !empty($product['image']) ? uploaded((string) $product['image']) : '',
        'variants' => $variants,
    ];
    $productsJson[count($productsJson) - 1]['sold_14'] = (int) ($recentSold[(int) $product['id']] ?? 0);
    $productsJson[count($productsJson) - 1]['low'] = (int) $product['stock'] > 0 && (int) $product['stock'] <= $par;
    if ($showMargins) {
        $productsJson[count($productsJson) - 1]['margin'] = $margin;
    }
    $productsJson[count($productsJson) - 1]['show_margin'] = $showMargins;
}
$discountJson = [];
foreach ($discounts ?? [] as $discount) {
    $discountJson[] = [
        'name' => (string) $discount['name'],
        'type' => (string) $discount['type'],
        'value' => (int) $discount['value'],
    ];
}
$membersJson = [];
foreach ($members ?? [] as $member) {
    $membersJson[] = [
        'id' => (int) $member['id'],
        'name' => (string) $member['name'],
        'phone' => (string) ($member['phone'] ?? ''),
        'email' => (string) ($member['email'] ?? ''),
        'orders' => (int) ($member['order_count'] ?? 0),
    ];
}
$ticketNo = $session ? 'R-' . str_pad((string) $session['id'], 4, '0', STR_PAD_LEFT) : '';
$catIcon = static function (string $name): string {
    $key = strtolower($name);
    if (str_contains($key, 'fashion') || str_contains($key, 'textile') || str_contains($key, 'apparel')) {
        return 'textile';
    }
    if (str_contains($key, 'home') || str_contains($key, 'living') || str_contains($key, 'furniture')) {
        return 'sofa';
    }
    if (str_contains($key, 'pantry') || str_contains($key, 'food') || str_contains($key, 'bath')) {
        return 'drop';
    }
    if (str_contains($key, 'tech') || str_contains($key, 'light')) {
        return 'lamp';
    }
    if (str_contains($key, 'ceramic')) {
        return 'vase';
    }
    return 'grid';
};

foreach ($productsJson as &$registerProduct) {
    $registerProduct['icon'] = $catIcon($registerProduct['category_name']);
}
unset($registerProduct);
?>
<?php if (!$session): ?>
    <?php if (Auth::can('discounts.manage') && feature('discounts')): ?>
        <div class="register-closed-actions"><a class="register-parked-btn register-discount-btn" href="<?= e(url('admin/pos?tab=discounts')) ?>" data-register-discounts><?= admin_icon('discounts') ?> Discounts</a></div>
    <?php endif; ?>
    <article class="dash-card register-open">
        <h2>Open the till</h2>
        <p class="muted">Start a session before taking sales. Cash in the drawer is counted when you close.</p>
        <form class="stack-form" method="post" action="<?= e(url('admin/pos/open')) ?>">
            <?= Csrf::field() ?>
            <label>Opening float
                <input type="number" name="opening_float" min="0" value="0">
            </label>
            <button class="btn btn-ink" type="submit">Open till</button>
        </form>
    </article>
<?php else: ?>
    <?php
        $categoryIcons = [];
        foreach (['textile', 'sofa', 'drop', 'lamp', 'vase', 'grid'] as $iconName) {
            $categoryIcons[$iconName] = admin_icon($iconName);
        }
        ?>
        <div class="register-page" id="pos-app"
         data-category-icons="<?= e(json_encode($categoryIcons)) ?>" 
         data-products="<?= e(json_encode($productsJson, JSON_UNESCAPED_UNICODE) ?: '[]') ?>"
         data-discounts="<?= e(json_encode($discountJson, JSON_UNESCAPED_UNICODE) ?: '[]') ?>"
         data-currency="<?= e(setting('currency_symbol', 'MK')) ?>"
         data-sale-url="<?= e(url('admin/pos/sale')) ?>"
         data-email-url="<?= e(url('admin/pos/receipt')) ?>"
         data-members="<?= e(json_encode($membersJson, JSON_UNESCAPED_UNICODE) ?: '[]') ?>"
         data-ticket="<?= e($ticketNo) ?>"
         data-parked-url="<?= e(url('admin/pos/parked')) ?>"
         data-parked="<?= e(json_encode($parked ?? [], JSON_UNESCAPED_UNICODE) ?: '[]') ?>"
         data-resume="<?= e(json_encode($resume ?? null, JSON_UNESCAPED_UNICODE) ?: 'null') ?>">
        <header class="register-head">
            <div>
                <h1>Register</h1>
                <p>Select products, attach a customer, and take payment.</p>
            </div>
            <div class="register-head-actions">
                <?php if (Auth::can('discounts.manage') && feature('discounts')): ?>
                    <a class="register-parked-btn register-discount-btn" href="<?= e(url('admin/pos?tab=discounts')) ?>" data-register-discounts><?= admin_icon('discounts') ?> Discounts</a>
                <?php endif; ?>
                <?php if (Auth::can('orders.manage') && feature('orders')): ?>
                    <a class="register-parked-btn rd-register-receipts" href="<?= e(url('admin/orders')) ?>">View receipts</a>
                <?php endif; ?>
                <button class="register-parked-btn" type="button" id="pos-parked"><?= admin_icon('pause') ?> Parked <span id="pos-parked-count">0</span></button>
                <label class="register-scan">
                    <?= admin_icon('scan') ?>
                    <input type="text" id="pos-scan" placeholder="Scan a barcode or search" autocomplete="off">
                </label>
            </div>
        </header>
        <div class="register-shell">
            <section class="register-floor" aria-label="Products">
                <div class="rd-register-floor-head"><h2>Choose products</h2><span><?= count($productsJson) ?> available in catalogue</span></div>
        <div class="register-tools catalogue-tools">
            <div class="register-cats cat-pills" role="group" aria-label="Product categories">
                <button type="button" class="is-active" data-cat="" aria-pressed="true">
                    <?= admin_icon('grid') ?>
                    <span>All</span>
                    <b><?= count($productsJson) ?></b>
                </button>
                <?php foreach ($categories as $category): ?>
                    <button type="button" data-cat="<?= (int) $category['id'] ?>" aria-pressed="false">
                        <?= admin_icon($catIcon((string) $category['name'])) ?>
                        <span><?= e($category['name']) ?></span>
                        <b><?= (int) ($categoryCounts[(int) $category['id']] ?? 0) ?></b>
                    </button>
                <?php endforeach; ?>
            </div>
            <div class="catalogue-tools-right">
                <label class="register-sort">
                    <select id="pos-sort" aria-label="Sort products">
                        <option value="sold">Best sellers</option>
                        <option value="name">Name</option>
                        <option value="price">Price</option>
                    </select>
                </label>
            </div>
        </div>
                <div class="register-grid" id="pos-grid"></div>
            </section>

            <aside class="register-ticket">
                <div class="ticket-top">
                    <div class="ticket-head">
                        <div>
                            <h2>New order</h2>
                            <p class="muted" id="pos-ticket-meta"><?= e($ticketNo) ?> · 0 items</p>
                        </div>
                        <button class="icon-btn" type="button" id="pos-park" aria-label="Park ticket"><?= admin_icon('more') ?></button>
                    </div>
                    <div class="ticket-member-wrap">
                        <button class="ticket-member" type="button" id="pos-member-toggle">
                            <span class="receipt-avatar" id="pos-member-avatar"><?= admin_icon('customers') ?></span>
                            <span>
                                <strong id="pos-member-name">Add a customer</strong>
                                <small id="pos-member-note">Attach a customer to this sale</small>
                            </span>
                            <i>›</i>
                        </button>
                        <div class="ticket-member-picker" id="pos-member-form" hidden>
                            <label class="ticket-member-search">
                                <?= admin_icon('search') ?>
                                <input type="search" id="pos-member-search" placeholder="Name, phone or email" autocomplete="off">
                            </label>
                            <div class="ticket-member-list" id="pos-member-list"></div>
                            <button class="ticket-member-new" type="button" id="pos-member-new"><?= admin_icon('customers') ?> Sign up a new customer</button>
                        </div>
                    </div>
                    <div class="rd-ticket-label">Order items</div>
                    <div class="ticket-lines" id="pos-lines">
                        <div class="ticket-empty">
                            <span></span>
                            <strong>Tap a product to start</strong>
                            <small>Or scan its barcode. Parked tickets wait under Parked.</small>
                        </div>
                    </div>
                    <div class="ticket-discount">
                        <label class="ticket-discount-field">
                            <span>%</span>
                            <input type="text" id="pos-discount" placeholder="Discount code" autocomplete="off" list="pos-discount-options">
                            <datalist id="pos-discount-options">
                                <?php foreach ($discountJson as $discountOption): ?>
                                    <option value="<?= e($discountOption['name']) ?>"><?= e($discountOption['type'] === 'fixed' ? money($discountOption['value']) . ' off' : $discountOption['value'] . '% off') ?></option>
                                <?php endforeach; ?>
                            </datalist>
                        </label>
                        <button type="button" id="pos-apply-discount">Apply</button>
                    </div>
                </div>
                <div class="ticket-foot">
                    <dl class="ticket-totals">
                        <div><dt>Subtotal</dt><dd id="pos-subtotal"><?= e(money(0)) ?></dd></div>
                        <div><dt>Discount</dt><dd id="pos-discount-amount"><?= e(money(0)) ?></dd></div>
                        <div class="is-total"><dt>Total</dt><dd id="pos-total"><?= e(money(0)) ?></dd></div>
                    </dl>
                    <form method="post" action="<?= e(url('admin/pos/sale')) ?>" id="pos-form">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="ajax" value="1">
                        <input type="hidden" name="items" id="pos-items" value="[]">
                        <input type="hidden" name="customer_id" id="pos-customer-id-field" value="">
                        <input type="hidden" name="customer_name" id="pos-customer-name-field">
                        <input type="hidden" name="customer_phone" id="pos-customer-phone-field">
                        <input type="hidden" name="customer_email" id="pos-customer-email-field">
                        <input type="hidden" name="discount_code" id="pos-discount-field">
                        <input type="hidden" name="payment_method" id="pos-method" value="card">
                        <input type="hidden" name="tendered" id="pos-tendered" value="0">
                        <div class="ticket-charge-row">
                            <button class="ticket-park" type="button" id="pos-park-charge" aria-label="Park ticket"><?= admin_icon('pause') ?></button>
                            <button class="ticket-charge" type="button" id="pos-charge" disabled><span>Charge <?= e(money(0)) ?></span><i>→</i></button>
                        </div>
                    </form>
                </div>
            </aside>
        </div>

        <div class="pay-modal" id="pos-pay-modal" hidden>
            <div class="pay-card">
                <div class="pay-head">
                    <h2>Take payment</h2>
                    <button type="button" class="icon-btn" data-pay-close aria-label="Close">×</button>
                </div>
                <div class="pay-body">
                    <div class="pay-side">
                        <small>Amount due</small>
                        <strong id="pay-due"><?= e(money(0)) ?></strong>
                        <p class="muted" id="pay-meta">0 items</p>
                        <div class="pay-methods">
                            <button type="button" class="is-active" data-method="card">Card</button>
                            <button type="button" data-method="cash">Cash</button>
                            <button type="button" data-method="mobile">Mobile money</button>
                        </div>
                        <ul id="pay-lines"></ul>
                    </div>
                    <div class="pay-main" id="pay-card-pane">
                        <div class="pay-reader">
                            <span></span>
                            <strong id="pay-reader-amount"><?= e(money(0)) ?></strong>
                            <small>Card reader</small>
                        </div>
                        <p class="muted">Send the total to the reader, then let the customer tap.</p>
                        <button class="ticket-charge" type="button" id="pay-card-confirm">Send <?= e(money(0)) ?> to reader</button>
                    </div>
                    <div class="pay-main" id="pay-mobile-pane" hidden>
                        <div class="pay-reader">
                            <span></span>
                            <strong id="pay-mobile-amount"><?= e(money(0)) ?></strong>
                            <small>Mobile money</small>
                        </div>
                        <p class="muted">Confirm once the mobile-money payment has gone through.</p>
                        <button class="ticket-charge" type="button" id="pay-mobile-confirm">Confirm mobile payment</button>
                    </div>
                    <div class="pay-main" id="pay-cash-pane" hidden>
                        <div class="cash-quick" id="cash-quick"></div>
                        <div class="cash-readout">
                            <div><small>Tendered</small><strong id="cash-tendered"><?= e(money(0)) ?></strong></div>
                            <div><small>Change due</small><strong id="cash-change"><?= e(money(0)) ?></strong></div>
                        </div>
                        <div class="cash-pad" id="cash-pad">
                            <button type="button" data-key="1">1</button>
                            <button type="button" data-key="2">2</button>
                            <button type="button" data-key="3">3</button>
                            <button type="button" data-key="4">4</button>
                            <button type="button" data-key="5">5</button>
                            <button type="button" data-key="6">6</button>
                            <button type="button" data-key="7">7</button>
                            <button type="button" data-key="8">8</button>
                            <button type="button" data-key="9">9</button>
                            <button type="button" data-key="00">00</button>
                            <button type="button" data-key="0">0</button>
                            <button type="button" data-key="back">⌫</button>
                        </div>
                        <button class="ticket-charge" type="button" id="pay-cash-confirm">Take cash</button>
                    </div>
                </div>
                <p class="pay-error" id="pay-error" hidden></p>
            </div>
        </div>

        <div class="pay-modal" id="pos-done-modal" hidden>
            <div class="pay-card pay-done">
                <div class="pay-head">
                    <h2>Take payment</h2>
                    <button type="button" class="icon-btn" data-done-close aria-label="Close">×</button>
                </div>
                <div class="done-body">
                    <article class="done-receipt" id="done-receipt"></article>
                    <div class="done-side">
                        <span class="done-check">✓</span>
                        <h3>Sale complete</h3>
                        <p class="muted" id="done-meta"></p>
                        <button class="ticket-charge" type="button" id="done-email"><?= admin_icon('mail') ?> Email receipt</button>
                        <a class="done-print" id="done-print" href="#"><?= admin_icon('print') ?> Print too</a>
                        <button class="done-skip" type="button" id="done-next">No receipt · next sale</button>
                        <p class="pay-error" id="done-error" hidden></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="pay-modal" id="pos-new-member-modal" hidden>
            <div class="pay-card new-member-card">
                <div class="pay-head">
                    <div>
                        <h2>New customer</h2>
                        <p class="muted">Attach a new customer to this sale.</p>
                    </div>
                    <button type="button" class="icon-btn" data-new-member-close aria-label="Close">×</button>
                </div>
                <form class="new-member-form" id="pos-new-member-form">
                    <label>Full name
                        <input type="text" id="pos-customer-name" placeholder="First and last name" required>
                    </label>
                    <div class="new-member-grid">
                        <label>Email
                            <input type="email" id="pos-customer-email" placeholder="name@example.com">
                        </label>
                        <label>Phone
                            <input type="text" id="pos-customer-phone" placeholder="Phone number">
                        </label>
                    </div>
                    <label>Note
                        <input type="text" id="pos-customer-note" placeholder="Anything the team should know">
                    </label>
                    <div class="new-member-actions">
                        <button type="button" class="btn btn-ghost" data-new-member-close>Cancel</button>
                        <button type="submit" class="btn btn-terracotta">Add customer</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="board-page managed-page admin-form-page" id="pos-close-modal" hidden>
            <div class="pay-card shortcuts-card">
                <div class="pay-head">
                    <h2>Count the drawer</h2>
                    <button type="button" class="icon-btn" data-close-drawer aria-label="Close">×</button>
                </div>
                <p class="muted">Till <?= (int) $session['id'] ?> · <?= (int) $tillSummary['sales'] ?> sales · <?= e(money((int) $tillSummary['amount'])) ?> today</p>
                <form class="stack-form register-close" method="post" action="<?= e(url('admin/pos/close')) ?>">
                    <?= Csrf::field() ?>
                    <label>Counted cash
                        <input type="number" name="closing_cash" min="0" required>
                    </label>
                    <button class="btn btn-ink" type="submit">Close till</button>
                </form>
            </div>
        </div>

        <div class="pay-modal" id="pos-parked-modal" hidden>
            <div class="pay-card parked-card">
                <div class="pay-head">
                    <h2>Parked tickets</h2>
                    <button type="button" class="icon-btn" data-parked-close aria-label="Close">×</button>
                </div>
                <div id="parked-list" class="parked-list"></div>
            </div>
        </div>
    </div>
<?php endif; ?>
