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

    $pdo->prepare('INSERT INTO admin_users (username, password_hash) VALUES (:u, :p)')
        ->execute([
            'u' => 'admin',
            'p' => password_hash('solangebox', PASSWORD_DEFAULT),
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
