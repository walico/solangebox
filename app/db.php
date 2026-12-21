<?php

declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dir = ROOT_PATH . '/storage/shops';
    if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
        throw new RuntimeException('Could not create the shop database folder.');
    }

    $path = $dir . '/' . Shop::current()['db_file'];
    $needsInstall = !file_exists($path) || filesize($path) === 0;
    @chmod($dir, 0777);

    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    @chmod($path, 0666);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA journal_mode = WAL');

    if ($needsInstall) {
        $slug = (string) Shop::current()['slug'];
        install_database($pdo, in_array($slug, ['kaleki', 'solangebox'], true));
    }

    migrate_database($pdo);
    if (in_array((string) Shop::current()['slug'], ['kaleki', 'solangebox'], true)) {
        enrich_kaleki_demo($pdo);
    }

    return $pdo;
}

function install_database(PDO $pdo, bool $seedKaleki = true): void
{
    $schema = file_get_contents(ROOT_PATH . '/schema.sql');
    if ($schema === false) {
        throw new RuntimeException('Unable to read schema.sql');
    }
    $pdo->exec($schema);
    if ($seedKaleki) {
        seed_database($pdo);
        return;
    }

    $name = (string) (Shop::current()['name'] ?? 'Shop');
    $stmt = $pdo->prepare('INSERT INTO settings (key, value) VALUES (:key, :value)');
    foreach ([
        'shop_name' => $name,
        'currency' => 'MWK',
        'currency_symbol' => 'MK',
        'payment_mode' => 'sandbox',
    ] as $key => $value) {
        $stmt->execute(['key' => $key, 'value' => $value]);
    }
}

function seed_database(PDO $pdo): void
{
    $pdo->beginTransaction();

    $settings = kaleki_settings();

    $stmt = $pdo->prepare('INSERT INTO settings (key, value) VALUES (:key, :value)');
    foreach ($settings as $key => $value) {
        $stmt->execute(['key' => $key, 'value' => $value]);
    }

    $pdo->prepare(
        'INSERT INTO admin_users (username, password_hash, full_name, role, permissions_json, is_active)
         VALUES (:u, :p, :n, :role, :perms, 1)'
    )->execute([
        'u' => 'admin',
        'p' => password_hash('solangebox', PASSWORD_DEFAULT),
        'n' => 'Shop Owner',
        'role' => 'owner',
        'perms' => Permissions::encode(Permissions::allKeys()),
    ]);

    insert_kaleki_catalog($pdo);

    $pdo->commit();
}

/** @return array<string, string> */
function kaleki_settings(): array
{
    return [
        'shop_name' => 'Kaleki',
        'tagline' => 'Start your list with what\'s on the shelf.',
        'phone' => '0988 090 570',
        'whatsapp' => '0988 090 570',
        'facebook' => 'https://web.facebook.com/profile.php?id=100070015074458',
        'email' => '',
        'address' => "Shop 37, top floor,\nHaji Latif Pavilion",
        'instagram' => 'https://www.instagram.com/kaleki',
        'currency' => 'MWK',
        'currency_symbol' => 'MK',
        'about' => 'Kaleki is a shop for scents and perfumes. Parfum by Kaleki sits on the shelf in 50ml bottles — start your list there, or send us the names you want and we will pack the order.',
        'payment_mode' => 'sandbox',
        'monthly_target' => '250000',
        'default_product_type' => 'cosmetics',
    ];
}

/** @return list<array<string, mixed>> */
function kaleki_products(): array
{
    return [
        [
            'category' => 'for-her',
            'name' => 'Valaya Exclusif',
            'slug' => 'valaya-exclusif',
            'description' => 'Bright white floral, clean and airy. Parfum by Kaleki, 50ml, in a fluted bottle with a white cap and gold collar.',
            'price' => 45000,
            'sale_price' => null,
            'stock' => 16,
            'image' => 'valaya-exclusif.jpg',
            'variants' => [],
            'specs' => [
                ['label' => 'House', 'value' => 'Parfum by Kaleki'],
                ['label' => 'Size', 'value' => '50ml'],
                ['label' => 'Character', 'value' => 'White floral'],
            ],
        ],
        [
            'category' => 'signature',
            'name' => 'Grand Soir',
            'slug' => 'grand-soir',
            'description' => 'Warm amber and vanilla for evening. Parfum by Kaleki, 50ml, golden in the bottle and close on the skin.',
            'price' => 42000,
            'sale_price' => null,
            'stock' => 14,
            'image' => 'grand-soir.jpg',
            'variants' => [],
            'specs' => [
                ['label' => 'House', 'value' => 'Parfum by Kaleki'],
                ['label' => 'Size', 'value' => '50ml'],
                ['label' => 'Character', 'value' => 'Amber'],
            ],
        ],
        [
            'category' => 'for-him',
            'name' => 'Le Male Elixir Absolu',
            'slug' => 'le-male-elixir-absolu',
            'description' => 'A sweet aromatic for him. Lavender, vanilla, and a smooth trail. Parfum by Kaleki, 50ml.',
            'price' => 48000,
            'sale_price' => null,
            'stock' => 12,
            'image' => 'le-male-elixir-absolu.jpg',
            'variants' => [],
            'specs' => [
                ['label' => 'House', 'value' => 'Parfum by Kaleki'],
                ['label' => 'Size', 'value' => '50ml'],
                ['label' => 'Character', 'value' => 'Aromatic'],
            ],
        ],
    ];
}

function insert_kaleki_catalog(PDO $pdo): void
{
    $catStmt = $pdo->prepare(
        'INSERT INTO categories (name, slug, parent_id, sort_order) VALUES (:name, :slug, :parent_id, :sort_order)'
    );

    $categories = [
        ['name' => 'For Her', 'slug' => 'for-her', 'parent_id' => null, 'sort_order' => 1],
        ['name' => 'For Him', 'slug' => 'for-him', 'parent_id' => null, 'sort_order' => 2],
        ['name' => 'Signature', 'slug' => 'signature', 'parent_id' => null, 'sort_order' => 3],
    ];
    $catIds = [];
    foreach ($categories as $category) {
        $catStmt->execute($category);
        $catIds[$category['slug']] = (int) $pdo->lastInsertId();
    }

    $productStmt = $pdo->prepare(
        'INSERT INTO products (category_id, name, slug, description, price, sale_price, stock, status)
         VALUES (:category_id, :name, :slug, :description, :price, :sale_price, :stock, :status)'
    );
    $imageStmt = $pdo->prepare(
        'INSERT INTO product_images (product_id, path, sort_order) VALUES (:product_id, :path, :sort_order)'
    );
    $variantStmt = $pdo->prepare(
        'INSERT INTO product_variants (product_id, size, color, extra_price, stock)
         VALUES (:product_id, :size, :color, :extra_price, :stock)'
    );
    $specStmt = $pdo->prepare(
        'INSERT INTO product_specs (product_id, label, value, sort_order)
         VALUES (:product_id, :label, :value, :sort_order)'
    );

    foreach (kaleki_products() as $product) {
        $productStmt->execute([
            'category_id' => $catIds[$product['category']],
            'name' => $product['name'],
            'slug' => $product['slug'],
            'description' => $product['description'],
            'price' => $product['price'],
            'sale_price' => $product['sale_price'],
            'stock' => $product['stock'],
            'status' => 'active',
        ]);
        $productId = (int) $pdo->lastInsertId();

        $imageStmt->execute([
            'product_id' => $productId,
            'path' => 'uploads/products/' . $product['image'],
            'sort_order' => 0,
        ]);

        foreach ($product['variants'] as $variant) {
            $variantStmt->execute([
                'product_id' => $productId,
                'size' => $variant['size'],
                'color' => $variant['color'],
                'extra_price' => $variant['extra_price'],
                'stock' => $variant['stock'],
            ]);
        }

        foreach ($product['specs'] as $specIndex => $spec) {
            $specStmt->execute([
                'product_id' => $productId,
                'label' => $spec['label'],
                'value' => $spec['value'],
                'sort_order' => $specIndex,
            ]);
        }
    }
}

function refresh_kaleki_storefront(PDO $pdo): void
{
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'INSERT INTO settings (key, value) VALUES (:key, :value)
         ON CONFLICT(key) DO UPDATE SET value = excluded.value'
    );
    foreach (kaleki_settings() as $key => $value) {
        $stmt->execute(['key' => $key, 'value' => $value]);
    }

    $pdo->exec('DELETE FROM product_specs');
    $pdo->exec('DELETE FROM product_variants');
    $pdo->exec('DELETE FROM product_images');
    $pdo->exec('DELETE FROM products');
    $pdo->exec('DELETE FROM categories');

    insert_kaleki_catalog($pdo);
    $pdo->commit();
}

function enrich_kaleki_demo(PDO $pdo): void
{
    $flag = $pdo->prepare("SELECT value FROM settings WHERE key = 'demo_analytics'");
    $flag->execute();
    if ($flag->fetchColumn() === '1') {
        return;
    }

    $orderCount = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    if ($orderCount > 0) {
        $pdo->prepare("INSERT INTO settings (key, value) VALUES ('demo_analytics', '1')
                       ON CONFLICT(key) DO UPDATE SET value = '1'")->execute();
        return;
    }

    seed_mixed_demo_catalog($pdo);
    $products = $pdo->query('SELECT id, name, price, sale_price FROM products')->fetchAll();
    if (!$products) {
        return;
    }

    $cities = ['Lilongwe', 'Blantyre', 'Mzuzu', 'Zomba'];
    $names = ['Amina Banda', 'Chikondi Phiri', 'Thoko Mwale', 'James Chirwa', 'Grace Tembo'];
    $pdo->beginTransaction();
    $cust = $pdo->prepare(
        'INSERT INTO customers (name, email, phone, address, city, created_at)
         VALUES (:name, :email, :phone, :address, :city, :created_at)'
    );
    $order = $pdo->prepare(
        'INSERT INTO orders (
            customer_id, token, status, payment_provider, payment_status, subtotal, total,
            customer_name, customer_email, customer_phone, customer_address, customer_city, created_at
         ) VALUES (
            :customer_id, :token, :status, :payment_provider, :payment_status, :subtotal, :total,
            :customer_name, :customer_email, :customer_phone, :customer_address, :customer_city, :created_at
         )'
    );
    $item = $pdo->prepare(
        'INSERT INTO order_items (order_id, product_id, name, unit_price, qty, line_total)
         VALUES (:order_id, :product_id, :name, :unit_price, :qty, :line_total)'
    );

    for ($i = 0; $i < 36; $i++) {
        $daysAgo = 58 - (int) floor($i * 1.6);
        $created = date('Y-m-d H:i:s', strtotime('-' . max(0, $daysAgo) . ' days +' . ($i % 8) . ' hours'));
        $name = $names[$i % count($names)];
        $city = $cities[$i % count($cities)];
        $cust->execute([
            'name' => $name,
            'email' => strtolower(str_replace(' ', '.', $name)) . '@example.com',
            'phone' => '0999 000 ' . str_pad((string) ($i + 10), 3, '0', STR_PAD_LEFT),
            'address' => 'Area ' . (($i % 12) + 1),
            'city' => $city,
            'created_at' => $created,
        ]);
        $customerId = (int) $pdo->lastInsertId();
        $product = $products[$i % count($products)];
        $qty = ($i % 3) + 1;
        $unit = !empty($product['sale_price']) ? (int) $product['sale_price'] : (int) $product['price'];
        $total = $unit * $qty;
        $paid = $i % 7 !== 0;
        $order->execute([
            'customer_id' => $customerId,
            'token' => bin2hex(random_bytes(16)),
            'status' => $paid ? (($i % 5 === 0) ? 'delivered' : 'paid') : 'pending',
            'payment_provider' => 'sandbox',
            'payment_status' => $paid ? 'paid' : 'pending',
            'subtotal' => $total,
            'total' => $total,
            'customer_name' => $name,
            'customer_email' => strtolower(str_replace(' ', '.', $name)) . '@example.com',
            'customer_phone' => '0999 000 ' . str_pad((string) ($i + 10), 3, '0', STR_PAD_LEFT),
            'customer_address' => 'Area ' . (($i % 12) + 1),
            'customer_city' => $city,
            'created_at' => $created,
        ]);
        $item->execute([
            'order_id' => (int) $pdo->lastInsertId(),
            'product_id' => (int) $product['id'],
            'name' => $product['name'],
            'unit_price' => $unit,
            'qty' => $qty,
            'line_total' => $total,
        ]);
    }

    $pdo->prepare("INSERT INTO settings (key, value) VALUES ('demo_analytics', '1')
                   ON CONFLICT(key) DO UPDATE SET value = '1'")->execute();
    $pdo->prepare("INSERT INTO settings (key, value) VALUES ('monthly_target', '250000')
                   ON CONFLICT(key) DO UPDATE SET value = excluded.value")->execute();
    $pdo->commit();
}

function seed_mixed_demo_catalog(PDO $pdo): void
{
    $count = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
    if ($count >= 8) {
        return;
    }

    $brandStmt = $pdo->prepare(
        'INSERT INTO brands (name, slug, sort_order) VALUES (:name, :slug, :sort_order)'
    );
    $brands = [
        ['Kaleki', 'kaleki', 1],
        ['Northline', 'northline', 2],
        ['Harvest Co', 'harvest-co', 3],
        ['Atelier Home', 'atelier-home', 4],
    ];
    $brandIds = [];
    foreach ($brands as $brand) {
        $exists = $pdo->prepare('SELECT id FROM brands WHERE slug = :slug');
        $exists->execute(['slug' => $brand[1]]);
        $id = $exists->fetchColumn();
        if ($id) {
            $brandIds[$brand[1]] = (int) $id;
            continue;
        }
        $brandStmt->execute(['name' => $brand[0], 'slug' => $brand[1], 'sort_order' => $brand[2]]);
        $brandIds[$brand[1]] = (int) $pdo->lastInsertId();
    }

    $catStmt = $pdo->prepare(
        'INSERT INTO categories (name, slug, parent_id, sort_order) VALUES (:name, :slug, NULL, :sort_order)'
    );
    $categories = [
        ['Fashion', 'fashion', 10],
        ['Electronics', 'electronics', 11],
        ['Food', 'food', 12],
        ['Home', 'home', 13],
        ['Hardware', 'hardware', 14],
    ];
    $catIds = [];
    foreach ($pdo->query('SELECT id, slug FROM categories')->fetchAll() as $row) {
        $catIds[$row['slug']] = (int) $row['id'];
    }
    foreach ($categories as $category) {
        if (isset($catIds[$category[1]])) {
            continue;
        }
        $catStmt->execute(['name' => $category[0], 'slug' => $category[1], 'sort_order' => $category[2]]);
        $catIds[$category[1]] = (int) $pdo->lastInsertId();
    }

    $pdo->exec("UPDATE products SET product_type = 'cosmetics', unit = 'ml', option1_label = 'Size', option2_label = 'Scent' WHERE product_type = 'general' OR product_type IS NULL OR product_type = ''");

    $items = [
        ['fashion', 'northline', 'Linen Shirt', 'linen-shirt', 28000, 22000, 18, 'fashion', 'pcs', 'Size', 'Colour', [['M', 'White', 8], ['L', 'Sand', 10]]],
        ['electronics', 'northline', 'Wireless Earbuds', 'wireless-earbuds', 65000, null, 12, 'electronics', 'pcs', 'Storage', 'Colour', [['Standard', 'Black', 7], ['Standard', 'White', 5]]],
        ['food', 'harvest-co', 'Roasted Coffee 500g', 'roasted-coffee-500g', 12000, 9900, 30, 'food', 'g', 'Weight', 'Roast', [['500g', 'Medium', 18], ['500g', 'Dark', 12]]],
        ['home', 'atelier-home', 'Oak Side Table', 'oak-side-table', 145000, null, 6, 'home', 'pcs', 'Finish', 'Size', [['Natural', 'Small', 3], ['Walnut', 'Small', 3]]],
        ['hardware', 'northline', 'Cordless Drill', 'cordless-drill', 89000, 79000, 9, 'hardware', 'pcs', 'Voltage', 'Kit', [['18V', 'Bare', 4], ['18V', '2 batteries', 5]]],
    ];

    $productStmt = $pdo->prepare(
        'INSERT INTO products (
            category_id, brand_id, name, slug, description, price, sale_price, cost_price, stock,
            sku, product_type, unit, option1_label, option2_label, status
         ) VALUES (
            :category_id, :brand_id, :name, :slug, :description, :price, :sale_price, :cost_price, :stock,
            :sku, :product_type, :unit, :option1_label, :option2_label, :status
         )'
    );
    $variantStmt = $pdo->prepare(
        'INSERT INTO product_variants (product_id, size, color, extra_price, stock)
         VALUES (:product_id, :size, :color, 0, :stock)'
    );

    foreach ($items as $item) {
        $exists = $pdo->prepare('SELECT id FROM products WHERE slug = :slug');
        $exists->execute(['slug' => $item[3]]);
        if ($exists->fetchColumn()) {
            continue;
        }
        $productStmt->execute([
            'category_id' => $catIds[$item[0]],
            'brand_id' => $brandIds[$item[1]],
            'name' => $item[2],
            'slug' => $item[3],
            'description' => $item[2] . ' for everyday use.',
            'price' => $item[4],
            'sale_price' => $item[5],
            'cost_price' => (int) round($item[4] * 0.55),
            'stock' => $item[6],
            'sku' => strtoupper(substr($item[3], 0, 8)),
            'product_type' => $item[7],
            'unit' => $item[8],
            'option1_label' => $item[9],
            'option2_label' => $item[10],
            'status' => 'active',
        ]);
        $productId = (int) $pdo->lastInsertId();
        foreach ($item[11] as $variant) {
            $variantStmt->execute([
                'product_id' => $productId,
                'size' => $variant[0],
                'color' => $variant[1],
                'stock' => $variant[2],
            ]);
        }
    }

    $flashEnd = date('Y-m-d H:i:s', strtotime('+18 hours'));
    $pdo->prepare(
        'INSERT INTO discounts (name, type, value, scope, starts_at, ends_at, is_flash, active)
         VALUES (:name, :type, :value, :scope, :starts_at, :ends_at, 1, 1)'
    )->execute([
        'name' => 'Weekend flash',
        'type' => 'percent',
        'value' => 10,
        'scope' => 'all',
        'starts_at' => date('Y-m-d H:i:s', strtotime('-2 hours')),
        'ends_at' => $flashEnd,
    ]);
}
