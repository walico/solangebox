<?php

declare(strict_types=1);

function sqlite_columns(PDO $pdo, string $table): array
{
    $cols = [];
    foreach ($pdo->query('PRAGMA table_info(' . $table . ')')->fetchAll() as $row) {
        $cols[(string) $row['name']] = true;
    }
    return $cols;
}

function sqlite_add_column(PDO $pdo, string $table, string $column, string $definition): void
{
    $cols = sqlite_columns($pdo, $table);
    if (!isset($cols[$column])) {
        $pdo->exec('ALTER TABLE ' . $table . ' ADD COLUMN ' . $column . ' ' . $definition);
    }
}

function sqlite_has_table(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare("SELECT name FROM sqlite_master WHERE type = 'table' AND name = :name");
    $stmt->execute(['name' => $table]);
    return (bool) $stmt->fetchColumn();
}

function migrate_central(PDO $pdo): void
{
    $version = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
    if ($version < 1) {
        sqlite_add_column($pdo, 'plans', 'price_monthly', 'INTEGER NOT NULL DEFAULT 0');
        sqlite_add_column($pdo, 'plans', 'max_users', 'INTEGER NOT NULL DEFAULT 1');
        sqlite_add_column($pdo, 'plans', 'max_products', 'INTEGER NOT NULL DEFAULT -1');
        sqlite_add_column($pdo, 'plans', 'features_json', 'TEXT');
        sqlite_add_column($pdo, 'plans', 'is_active', 'INTEGER NOT NULL DEFAULT 1');

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS superadmin_users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL UNIQUE,
                full_name TEXT,
                email TEXT,
                password_hash TEXT NOT NULL,
                created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
            )'
        );

        $pdo->exec('PRAGMA user_version = 1');
    }

    seed_central_defaults($pdo);
}

function seed_central_defaults(PDO $pdo): void
{
    $plans = [
        ['slug' => 'starter', 'name' => 'Starter', 'price_monthly' => 15000, 'max_users' => 2, 'max_products' => 50],
        ['slug' => 'growth', 'name' => 'Growth', 'price_monthly' => 35000, 'max_users' => 5, 'max_products' => 500],
        ['slug' => 'enterprise', 'name' => 'Enterprise', 'price_monthly' => 75000, 'max_users' => 25, 'max_products' => -1],
    ];

    $find = $pdo->prepare('SELECT id FROM plans WHERE slug = :slug LIMIT 1');
    $insert = $pdo->prepare(
        'INSERT INTO plans (slug, name, price_monthly, max_users, max_products, is_active)
         VALUES (:slug, :name, :price_monthly, :max_users, :max_products, 1)'
    );
    $update = $pdo->prepare(
        'UPDATE plans
         SET name = :name, price_monthly = :price_monthly, max_users = :max_users, max_products = :max_products
         WHERE slug = :slug AND (price_monthly = 0 AND max_users = 1)'
    );

    foreach ($plans as $plan) {
        $find->execute(['slug' => $plan['slug']]);
        if ($find->fetchColumn()) {
            $update->execute($plan);
            continue;
        }
        $insert->execute($plan);
    }

    $standardId = $pdo->query("SELECT id FROM plans WHERE slug = 'standard' LIMIT 1")->fetchColumn();
    $growthId = $pdo->query("SELECT id FROM plans WHERE slug = 'growth' LIMIT 1")->fetchColumn();
    if ($standardId && $growthId) {
        $pdo->prepare('UPDATE shops SET plan_id = :growth WHERE plan_id = :standard')
            ->execute(['growth' => (int) $growthId, 'standard' => (int) $standardId]);
        $pdo->prepare(
            "UPDATE plans SET is_active = 0, name = 'Standard (legacy)' WHERE slug = 'standard'"
        )->execute();
    }

    $hasSuper = (int) $pdo->query('SELECT COUNT(*) FROM superadmin_users')->fetchColumn();
    if ($hasSuper < 1) {
        $pdo->prepare(
            'INSERT INTO superadmin_users (username, full_name, email, password_hash)
             VALUES (:u, :n, :e, :p)'
        )->execute([
            'u' => 'superadmin',
            'n' => 'Platform Owner',
            'e' => 'owner@shoppane.local',
            'p' => password_hash('shoppane', PASSWORD_DEFAULT),
        ]);
    }
}

function migrate_database(PDO $pdo): void
{
    $version = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
    if ($version >= 1) {
        return;
    }

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS brands (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            slug TEXT NOT NULL UNIQUE,
            sort_order INTEGER NOT NULL DEFAULT 0
        )'
    );

    sqlite_add_column($pdo, 'products', 'brand_id', 'INTEGER');
    sqlite_add_column($pdo, 'products', 'sku', 'TEXT');
    sqlite_add_column($pdo, 'products', 'barcode', 'TEXT');
    sqlite_add_column($pdo, 'products', 'product_type', "TEXT NOT NULL DEFAULT 'general'");
    sqlite_add_column($pdo, 'products', 'unit', "TEXT NOT NULL DEFAULT 'pcs'");
    sqlite_add_column($pdo, 'products', 'cost_price', 'INTEGER');
    sqlite_add_column($pdo, 'products', 'weight_grams', 'INTEGER');
    sqlite_add_column($pdo, 'products', 'expiry_date', 'TEXT');
    sqlite_add_column($pdo, 'products', 'warranty_months', 'INTEGER');
    sqlite_add_column($pdo, 'products', 'option1_label', "TEXT NOT NULL DEFAULT 'Size'");
    sqlite_add_column($pdo, 'products', 'option2_label', "TEXT NOT NULL DEFAULT 'Colour'");

    sqlite_add_column($pdo, 'product_variants', 'sku', 'TEXT');
    sqlite_add_column($pdo, 'product_variants', 'barcode', 'TEXT');

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS discounts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            type TEXT NOT NULL DEFAULT \'percent\' CHECK (type IN (\'percent\', \'fixed\')),
            value INTEGER NOT NULL DEFAULT 0,
            scope TEXT NOT NULL DEFAULT \'all\' CHECK (scope IN (\'all\', \'category\', \'product\')),
            scope_id INTEGER,
            starts_at TEXT,
            ends_at TEXT,
            is_flash INTEGER NOT NULL DEFAULT 0 CHECK (is_flash IN (0, 1)),
            active INTEGER NOT NULL DEFAULT 1 CHECK (active IN (0, 1)),
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
        )'
    );

    sqlite_add_column($pdo, 'admin_users', 'full_name', 'TEXT');
    sqlite_add_column($pdo, 'admin_users', 'email', 'TEXT');
    sqlite_add_column($pdo, 'admin_users', 'role', "TEXT NOT NULL DEFAULT 'owner'");
    sqlite_add_column($pdo, 'admin_users', 'permissions_json', 'TEXT');
    sqlite_add_column($pdo, 'admin_users', 'is_active', 'INTEGER NOT NULL DEFAULT 1');
    sqlite_add_column($pdo, 'admin_users', 'created_by', 'INTEGER');

    $all = json_encode(Permissions::allKeys(), JSON_UNESCAPED_UNICODE);
    $pdo->prepare(
        "UPDATE admin_users
         SET role = COALESCE(NULLIF(role, ''), 'owner'),
             permissions_json = COALESCE(permissions_json, :perms),
             is_active = COALESCE(is_active, 1)
         WHERE permissions_json IS NULL OR permissions_json = ''"
    )->execute(['perms' => $all]);

    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_products_brand ON products(brand_id)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_products_sku ON products(sku)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_orders_created ON orders(created_at)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_orders_payment ON orders(payment_status)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_order_items_product ON order_items(product_id)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_discounts_active ON discounts(active, starts_at, ends_at)');

    $pdo->exec('PRAGMA user_version = 1');
}
