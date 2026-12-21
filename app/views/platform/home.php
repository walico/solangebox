<?php
$platformName = $platform_name ?? 'ShopPane';
$heroImage = asset('images/landing/hero-admin.jpg');
$orbitFeatures = [
    [
        'id' => 'inventory',
        'label' => 'Inventory',
        'image' => asset('images/landing/inventory.jpg'),
        'copy' => 'Watch stock, catch low items, and update quantities in one list.',
    ],
    [
        'id' => 'catalog',
        'label' => 'Catalog',
        'image' => asset('images/landing/products.jpg'),
        'copy' => 'Products, categories, prices, photos, and sale prices stay in the admin.',
    ],
    [
        'id' => 'retail',
        'label' => 'Retail',
        'image' => asset('images/landing/pos.jpg'),
        'copy' => 'Take payment at the counter and keep that sale with every other order.',
    ],
    [
        'id' => 'payments',
        'label' => 'Payments',
        'image' => asset('images/landing/finance.jpg'),
        'copy' => 'See paid sales, waiting payments, and discounts from the same records.',
    ],
    [
        'id' => 'customers',
        'label' => 'Customers',
        'image' => asset('images/landing/phone.jpg'),
        'copy' => 'Keep customer names, phones, and order history with each sale.',
    ],
    [
        'id' => 'shipping',
        'label' => 'Shipping',
        'image' => asset('images/landing/orders.jpg'),
        'copy' => 'Follow each parcel from paid to shipped to delivered.',
    ],
];
$firstFeature = $orbitFeatures[0];
$mapDrops = [
    [
        'city' => 'mzuzu',
        'name' => 'Ruth Phiri',
        'place' => 'Mzuzu',
        'remark' => 'The parcel reached Mzuzu in two days. The bottles were sealed and intact.',
    ],
    [
        'city' => 'lilongwe',
        'name' => 'Amina Banda',
        'place' => 'Lilongwe',
        'remark' => 'Delivery came to Area 47 the next afternoon. Everything was packed well.',
    ],
    [
        'city' => 'zomba',
        'name' => 'Chisomo Phiri',
        'place' => 'Zomba',
        'remark' => 'The courier called before drop-off. I received the parcel at the shop.',
    ],
    [
        'city' => 'blantyre',
        'name' => 'Tawonga Mwale',
        'place' => 'Blantyre',
        'remark' => 'I collected the order in town. The dress was exactly as listed.',
    ],
];
?>
<section class="land-hero">
    <div class="land-hero-media" aria-hidden="true">
        <img src="<?= e($heroImage) ?>" alt="">
    </div>
    <div class="platform-wrap land-hero-copy">
        <h1>Run the shop from one admin.</h1>
        <p class="land-lead">Catalog, inventory, shipping, finance, discounts, checkout, and point of sale. The managerial side of <?= e($platformName) ?>.</p>
        <div class="land-actions">
            <a class="platform-trial" href="<?= e(url('signup')) ?>">Start free trial</a>
            <a class="platform-ghost" href="<?= e(url('login')) ?>">Log in</a>
        </div>
    </div>
</section>

<section class="land-sheet">
    <section class="land-orbit-wrap" id="features">
        <div class="platform-wrap land-orbit-head">
            <p class="land-fade">
                <span>One admin runs the whole shop.</span>
                <span>Catalog, stock, and sales stay together.</span>
                <span>Payments, customers, and shipping</span>
                <span>stay in the same place.</span>
            </p>
        </div>
        <div class="orbit" data-orbit>
            <span class="orbit-ring orbit-ring-1"></span>
            <span class="orbit-ring orbit-ring-2"></span>
            <span class="orbit-ring orbit-ring-3"></span>
            <div class="orbit-center">
                <img data-orbit-image src="<?= e($firstFeature['image']) ?>" alt="">
            </div>
            <?php foreach ($orbitFeatures as $feature): ?>
                <button
                    class="orbit-feature<?= $feature['id'] === $firstFeature['id'] ? ' is-active' : '' ?>"
                    type="button"
                    data-feature="<?= e($feature['id']) ?>"
                    data-image="<?= e($feature['image']) ?>"
                    data-copy="<?= e($feature['copy']) ?>"
                ><?= e($feature['label']) ?></button>
            <?php endforeach; ?>
        </div>
        <div class="platform-wrap land-orbit-caption">
            <strong data-orbit-title><?= e($firstFeature['label']) ?></strong>
            <span data-orbit-copy><?= e($firstFeature['copy']) ?></span>
        </div>
    </section>

    <section class="land-map-wrap">
        <div class="platform-wrap">
            <div class="land-map">
                <div class="land-map-stage">
                    <div class="map-side">
                        <div class="map-bento">
                            <div class="map-bento-col">
                                <figure class="map-tile map-tile-photo map-tile-tall">
                                    <img src="<?= e(asset('images/landing/products.jpg')) ?>" alt="Shop owner arranging products for the catalog">
                                </figure>
                                <article class="map-tile map-tile-statement">
                                    <h3>Sell across Malawi</h3>
                                    <p>Take orders from Lilongwe, Blantyre, Mzuzu, and Zomba. Checkout collects the sale, and the admin follows each parcel until it is shipped.</p>
                                </article>
                                <article class="map-tile map-tile-accent">
                                    <span class="map-tile-badge">NEW</span>
                                    <strong>Finance</strong>
                                    <span>Paid sales and waiting payments.</span>
                                </article>
                            </div>
                            <div class="map-bento-col">
                                <article class="map-tile map-tile-ink">
                                    <span class="map-tile-badge">NEW</span>
                                    <strong>POS</strong>
                                    <span>Take payment at the counter.</span>
                                </article>
                                <figure class="map-tile map-tile-photo map-tile-tall">
                                    <img src="<?= e(asset('images/landing/inventory.jpg')) ?>" alt="Staff checking stock in the inventory room">
                                </figure>
                                <figure class="map-tile map-tile-photo">
                                    <img src="<?= e(asset('images/landing/phone.jpg')) ?>" alt="Customer checking an order on a phone">
                                </figure>
                            </div>
                        </div>
                    </div>
                    <div class="map-canvas" data-map-drops>
                        <svg class="map-malawi" viewBox="0 0 220 560" role="img" aria-label="Map of Malawi">
                            <defs>
                                <pattern id="mw-dots" width="7" height="7" patternUnits="userSpaceOnUse">
                                    <circle cx="1.4" cy="1.4" r="1.15" fill="#6D70FF"/>
                                </pattern>
                            </defs>
                            <path fill="url(#mw-dots)" d="M149.5 182.3 L129.3 182.5 L128.6 191.5 L126.2 197.2 L114.3 216.0 L122.2 246.9 L125.2 283.9 L130.7 293.6 L143.6 294.9 L156.4 305.9 L200.7 360.8 L201.6 373.9 L204.0 374.5 L197.0 391.0 L200.3 405.2 L197.1 441.5 L191.4 445.6 L182.2 447.2 L181.4 449.0 L176.8 446.2 L173.3 447.2 L166.6 454.8 L167.0 459.7 L164.8 466.3 L159.2 470.2 L161.7 475.3 L167.7 479.7 L169.5 488.4 L167.3 493.8 L169.8 496.0 L169.2 503.1 L165.2 504.9 L155.4 503.4 L153.7 499.1 L158.8 493.2 L158.4 487.4 L151.8 486.3 L146.1 482.0 L136.0 469.7 L131.5 467.4 L124.0 456.5 L118.3 454.9 L115.9 449.9 L117.0 442.5 L107.1 432.6 L107.9 427.1 L113.4 423.4 L117.0 418.6 L117.3 408.9 L126.3 398.3 L125.4 384.4 L127.4 380.1 L122.9 363.6 L122.6 356.4 L113.5 345.5 L99.9 348.6 L96.5 351.7 L88.7 350.9 L82.1 353.9 L77.3 351.4 L75.2 353.1 L74.5 357.8 L72.9 357.9 L70.1 352.7 L61.0 345.1 L52.4 332.1 L51.8 326.6 L47.3 323.8 L43.7 318.7 L35.5 326.0 L33.9 323.4 L34.2 319.8 L31.8 318.7 L28.2 312.6 L21.8 310.1 L21.5 308.5 L24.7 306.3 L22.2 302.5 L16.7 301.4 L16.0 299.6 L16.8 298.0 L19.5 298.3 L24.7 295.7 L25.0 292.4 L29.3 288.5 L31.9 279.9 L35.4 276.8 L33.6 271.8 L36.3 260.2 L32.5 255.9 L32.1 251.7 L37.0 242.5 L38.9 240.9 L40.2 242.1 L43.1 240.9 L45.6 243.0 L50.3 237.9 L55.9 237.9 L66.1 227.6 L62.1 225.5 L55.8 226.0 L50.2 215.1 L53.7 201.1 L53.7 193.8 L52.7 183.4 L47.9 181.7 L48.9 173.2 L50.9 173.5 L58.2 158.6 L53.1 151.0 L51.8 144.0 L49.0 142.2 L54.0 138.5 L60.7 137.9 L64.6 135.6 L66.2 132.3 L74.6 124.5 L74.1 120.9 L71.7 119.7 L66.4 110.9 L66.5 104.4 L53.2 94.7 L56.7 85.1 L55.5 81.2 L48.1 75.2 L48.0 71.0 L45.7 67.9 L41.2 67.1 L40.2 71.4 L37.6 68.8 L34.8 69.4 L35.1 62.1 L31.3 60.8 L31.8 55.7 L34.1 55.1 L41.6 61.3 L45.6 62.6 L52.9 61.5 L61.0 69.0 L78.1 66.9 L88.4 74.6 L90.9 71.3 L90.4 64.9 L94.3 60.7 L112.0 74.7 L124.7 93.5 L124.0 96.5 L127.5 107.8 L126.3 114.8 L127.9 118.9 L127.2 122.3 L129.8 124.8 L132.7 134.6 L131.0 144.0 L127.9 149.9 L129.1 154.9 L135.0 160.8 L137.9 169.0 L140.0 168.3 L145.0 170.8 L149.3 177.9 L149.5 182.3 Z"/>
                        </svg>
                        <?php foreach ($mapDrops as $index => $drop): ?>
                            <button
                                class="map-pin map-pin-<?= e($drop['city']) ?><?= $index === 0 ? ' is-open' : '' ?>"
                                type="button"
                                data-drop
                            >
                                <i></i>
                                <span class="map-pin-label">Shipped</span>
                                <span class="map-tip">
                                    <strong><?= e($drop['name']) ?> · <?= e($drop['place']) ?></strong>
                                    <?= e($drop['remark']) ?>
                                </span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <div class="map-review-card" data-map-review>
                        <strong><?= e($mapDrops[0]['name']) ?> · <?= e($mapDrops[0]['place']) ?></strong>
                        <span><?= e($mapDrops[0]['remark']) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="land-steps-wrap" id="how-it-works">
        <div class="platform-wrap">
            <p class="land-kicker">How it works</p>
            <h2 class="land-display">Set up the admin. Then run the shop.</h2>
            <ol class="land-steps">
                <li>
                    <strong>Start a free trial</strong>
                    <span>Create the shop and your admin login.</span>
                </li>
                <li>
                    <strong>Load catalog and stock</strong>
                    <span>Add products, prices, discounts, and inventory.</span>
                </li>
                <li>
                    <strong>Manage sales in one place</strong>
                    <span>Checkout, point of sale, shipping, and finance stay in the admin.</span>
                </li>
            </ol>
        </div>
    </section>

    <section class="land-cta">
        <div class="platform-wrap land-cta-inner">
            <h2>Start running the shop from the admin.</h2>
            <div class="land-actions">
                <a class="platform-trial" href="<?= e(url('signup')) ?>">Start free trial</a>
                <a class="platform-ghost" href="<?= e(url('login')) ?>">Log in</a>
            </div>
        </div>
    </section>
</section>
