<?php

declare(strict_types=1);

final class DemoSeeder
{
    public static function seed(int $shopId, bool $force = false): void
    {
        $shop = BillingService::shopRow($shopId);
        if (!$shop) {
            throw new RuntimeException('Shop not found.');
        }
        $pdo = Shop::openDatabaseFile((string) $shop['db_file']);
        if (!$pdo) {
            throw new RuntimeException('Shop database not found.');
        }
        migrate_database($pdo);

        $flag = $pdo->prepare("SELECT value FROM settings WHERE key = 'demo_seed'");
        $flag->execute();
        if ($flag->fetchColumn() === '1' && !$force) {
            return;
        }

        $pdo->beginTransaction();
        try {
            $catIds = self::categories($pdo);
            $brandIds = self::brands($pdo);
            $productIds = self::products($pdo, $catIds, $brandIds);
            self::discounts($pdo);
            $zoneIds = self::zones($pdo);
            $customerIds = self::customers($pdo);
            $sessionId = self::posSession($pdo);
            self::orders($pdo, $productIds, $customerIds, $zoneIds, $sessionId);
            self::expenses($pdo);
            $pdo->prepare(
                "INSERT INTO settings (key, value) VALUES ('demo_seed', '1')
                 ON CONFLICT(key) DO UPDATE SET value = '1'"
            )->execute();
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        self::centralInvoices($shopId);
    }

    public static function remove(int $shopId): int
    {
        $shop = BillingService::shopRow($shopId);
        if (!$shop) {
            throw new RuntimeException('Shop not found.');
        }
        $pdo = Shop::openDatabaseFile((string) $shop['db_file']);
        if (!$pdo) {
            throw new RuntimeException('Shop database not found.');
        }
        migrate_database($pdo);
        $removed = 0;
        $pdo->beginTransaction();
        try {
            $orderIds = $pdo->query(
                "SELECT id FROM orders WHERE customer_email LIKE '%@demo.shoppane.local' OR notes = 'demo'"
            )->fetchAll(PDO::FETCH_COLUMN);
            foreach ($orderIds as $orderId) {
                $pdo->prepare('DELETE FROM shipments WHERE order_id = :id')->execute(['id' => (int) $orderId]);
                $pdo->prepare('DELETE FROM order_items WHERE order_id = :id')->execute(['id' => (int) $orderId]);
                $pdo->prepare('DELETE FROM orders WHERE id = :id')->execute(['id' => (int) $orderId]);
                $removed++;
            }
            $removed += $pdo->exec("DELETE FROM customers WHERE email LIKE '%@demo.shoppane.local'");
            $productIds = $pdo->query("SELECT id FROM products WHERE sku LIKE 'DEMO-%'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($productIds as $productId) {
                $pdo->prepare('DELETE FROM product_specs WHERE product_id = :id')->execute(['id' => (int) $productId]);
                $pdo->prepare('DELETE FROM product_variants WHERE product_id = :id')->execute(['id' => (int) $productId]);
                $pdo->prepare('DELETE FROM product_images WHERE product_id = :id')->execute(['id' => (int) $productId]);
                $pdo->prepare('DELETE FROM products WHERE id = :id')->execute(['id' => (int) $productId]);
                $removed++;
            }
            $removed += $pdo->exec("DELETE FROM discounts WHERE name LIKE 'Demo %'");
            $removed += $pdo->exec("DELETE FROM shipping_zones WHERE name LIKE 'Demo %'");
            $removed += $pdo->exec("DELETE FROM expenses WHERE note = 'demo'");
            $removed += $pdo->exec("DELETE FROM pos_sessions WHERE notes = 'demo'");
            $pdo->exec("DELETE FROM categories WHERE slug LIKE 'demo-%'");
            $pdo->exec("DELETE FROM brands WHERE slug LIKE 'demo-%'");
            $pdo->prepare("DELETE FROM settings WHERE key = 'demo_seed'")->execute();
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        Shop::central()->prepare(
            "DELETE FROM invoices WHERE shop_id = :id AND number LIKE 'DEMO-%'"
        )->execute(['id' => $shopId]);

        return (int) $removed;
    }

    /** @return array<string,int> */
    private static function categories(PDO $pdo): array
    {
        $items = [
            ['Demo Fashion', 'demo-fashion', 20],
            ['Demo Home', 'demo-home', 21],
            ['Demo Pantry', 'demo-pantry', 22],
            ['Demo Tech', 'demo-tech', 23],
        ];
        $ids = [];
        $find = $pdo->prepare('SELECT id FROM categories WHERE slug = :slug');
        $insert = $pdo->prepare('INSERT INTO categories (name, slug, sort_order) VALUES (:name, :slug, :sort_order)');
        foreach ($items as $item) {
            $find->execute(['slug' => $item[1]]);
            $id = $find->fetchColumn();
            if ($id) {
                $ids[$item[1]] = (int) $id;
                continue;
            }
            $insert->execute(['name' => $item[0], 'slug' => $item[1], 'sort_order' => $item[2]]);
            $ids[$item[1]] = (int) $pdo->lastInsertId();
        }
        return $ids;
    }

    /** @return array<string,int> */
    private static function brands(PDO $pdo): array
    {
        $items = [
            ['Demo North', 'demo-north', 20],
            ['Demo Atelier', 'demo-atelier', 21],
            ['Demo Harvest', 'demo-harvest', 22],
        ];
        $ids = [];
        $find = $pdo->prepare('SELECT id FROM brands WHERE slug = :slug');
        $insert = $pdo->prepare('INSERT INTO brands (name, slug, sort_order) VALUES (:name, :slug, :sort_order)');
        foreach ($items as $item) {
            $find->execute(['slug' => $item[1]]);
            $id = $find->fetchColumn();
            if ($id) {
                $ids[$item[1]] = (int) $id;
                continue;
            }
            $insert->execute(['name' => $item[0], 'slug' => $item[1], 'sort_order' => $item[2]]);
            $ids[$item[1]] = (int) $pdo->lastInsertId();
        }
        return $ids;
    }

    /**
     * @param array<string,int> $catIds
     * @param array<string,int> $brandIds
     * @return list<int>
     */
    private static function products(PDO $pdo, array $catIds, array $brandIds): array
    {
        $catalog = [
            ['demo-fashion', 'demo-north', 'Linen Overshirt', 32000, 18],
            ['demo-fashion', 'demo-north', 'Cotton Tee', 14000, 30],
            ['demo-fashion', 'demo-atelier', 'Wrap Skirt', 28000, 12],
            ['demo-fashion', 'demo-atelier', 'Canvas Tote', 18000, 20],
            ['demo-fashion', 'demo-north', 'Wool Beanie', 9000, 24],
            ['demo-fashion', 'demo-atelier', 'Silk Scarf', 16000, 16],
            ['demo-home', 'demo-atelier', 'Clay Mug Set', 22000, 14],
            ['demo-home', 'demo-atelier', 'Linen Cushion', 19000, 15],
            ['demo-home', 'demo-north', 'Oak Tray', 26000, 8],
            ['demo-home', 'demo-atelier', 'Scented Candle', 12000, 22],
            ['demo-home', 'demo-north', 'Throw Blanket', 34000, 9],
            ['demo-home', 'demo-atelier', 'Glass Carafe', 17000, 11],
            ['demo-pantry', 'demo-harvest', 'House Coffee 250g', 8500, 40],
            ['demo-pantry', 'demo-harvest', 'Honey Jar', 7000, 28],
            ['demo-pantry', 'demo-harvest', 'Chili Crisp', 6500, 26],
            ['demo-pantry', 'demo-harvest', 'Tea Sampler', 11000, 18],
            ['demo-pantry', 'demo-harvest', 'Granola Pack', 7500, 21],
            ['demo-pantry', 'demo-harvest', 'Olive Oil 500ml', 13500, 17],
            ['demo-tech', 'demo-north', 'USB-C Hub', 42000, 10],
            ['demo-tech', 'demo-north', 'Desk Lamp', 29000, 13],
            ['demo-tech', 'demo-north', 'Power Bank', 25000, 19],
            ['demo-tech', 'demo-north', 'Wireless Mouse', 18000, 16],
            ['demo-tech', 'demo-north', 'Phone Stand', 8000, 25],
            ['demo-tech', 'demo-north', 'Cable Kit', 9500, 27],
        ];
        $images = [
            'uploads/products/linen-midi-dress.svg',
            'uploads/products/silk-wrap-blouse.svg',
            'uploads/products/leather-crossbody.svg',
            'uploads/products/wireless-earbuds.svg',
            'uploads/products/power-bank.svg',
            'uploads/products/gold-hoop-earrings.svg',
        ];
        $find = $pdo->prepare('SELECT id FROM products WHERE sku = :sku');
        $insert = $pdo->prepare(
            'INSERT INTO products (
                category_id, brand_id, name, slug, description, price, sale_price, cost_price, stock,
                sku, barcode, product_type, unit, status
             ) VALUES (
                :category_id, :brand_id, :name, :slug, :description, :price, :sale_price, :cost_price, :stock,
                :sku, :barcode, :product_type, :unit, :status
             )'
        );
        $image = $pdo->prepare('INSERT INTO product_images (product_id, path, sort_order) VALUES (:product_id, :path, 0)');
        $variant = $pdo->prepare(
            'INSERT INTO product_variants (product_id, size, color, sku, extra_price, stock)
             VALUES (:product_id, :size, :color, :sku, 0, :stock)'
        );
        $spec = $pdo->prepare(
            'INSERT INTO product_specs (product_id, label, value, sort_order) VALUES (:product_id, :label, :value, :sort_order)'
        );
        $ids = [];
        foreach ($catalog as $i => $item) {
            $sku = 'DEMO-' . str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT);
            $find->execute(['sku' => $sku]);
            $existing = $find->fetchColumn();
            if ($existing) {
                $ids[] = (int) $existing;
                continue;
            }
            $slug = 'demo-' . slugify($item[2]) . '-' . ($i + 1);
            $insert->execute([
                'category_id' => $catIds[$item[0]],
                'brand_id' => $brandIds[$item[1]],
                'name' => $item[2],
                'slug' => $slug,
                'description' => $item[2] . ' from the demo catalog.',
                'price' => $item[3],
                'sale_price' => $i % 5 === 0 ? (int) round($item[3] * 0.9) : null,
                'cost_price' => (int) round($item[3] * 0.55),
                'stock' => $item[4],
                'sku' => $sku,
                'barcode' => '200' . str_pad((string) ($i + 1), 10, '0', STR_PAD_LEFT),
                'product_type' => 'general',
                'unit' => 'pcs',
                'status' => 'active',
            ]);
            $productId = (int) $pdo->lastInsertId();
            $ids[] = $productId;
            $image->execute(['product_id' => $productId, 'path' => $images[$i % count($images)]]);
            if ($i % 3 === 0) {
                $variant->execute(['product_id' => $productId, 'size' => 'M', 'color' => 'Natural', 'sku' => $sku . '-M', 'stock' => 8]);
                $variant->execute(['product_id' => $productId, 'size' => 'L', 'color' => 'Ink', 'sku' => $sku . '-L', 'stock' => 6]);
                $pdo->prepare('UPDATE products SET stock = 14 WHERE id = :id')->execute(['id' => $productId]);
            }
            $spec->execute(['product_id' => $productId, 'label' => 'Origin', 'value' => 'Demo studio', 'sort_order' => 0]);
            $spec->execute(['product_id' => $productId, 'label' => 'Care', 'value' => 'Everyday use', 'sort_order' => 1]);
        }
        return $ids;
    }

    private static function discounts(PDO $pdo): void
    {
        $exists = (int) $pdo->query("SELECT COUNT(*) FROM discounts WHERE name LIKE 'Demo %'")->fetchColumn();
        if ($exists > 0) {
            return;
        }
        $pdo->prepare(
            'INSERT INTO discounts (name, type, value, scope, starts_at, ends_at, is_flash, active)
             VALUES (:name, :type, :value, :scope, :starts_at, :ends_at, :is_flash, 1)'
        )->execute([
            'name' => 'Demo Weekend',
            'type' => 'percent',
            'value' => 10,
            'scope' => 'all',
            'starts_at' => date('Y-m-d H:i:s', strtotime('-2 days')),
            'ends_at' => date('Y-m-d H:i:s', strtotime('+12 days')),
            'is_flash' => 0,
        ]);
        $pdo->prepare(
            'INSERT INTO discounts (name, type, value, scope, starts_at, ends_at, is_flash, active)
             VALUES (:name, :type, :value, :scope, :starts_at, :ends_at, :is_flash, 1)'
        )->execute([
            'name' => 'Demo Flash',
            'type' => 'fixed',
            'value' => 2000,
            'scope' => 'all',
            'starts_at' => date('Y-m-d H:i:s', strtotime('-1 hour')),
            'ends_at' => date('Y-m-d H:i:s', strtotime('+20 hours')),
            'is_flash' => 1,
        ]);
    }

    /** @return list<int> */
    private static function zones(PDO $pdo): array
    {
        $items = [
            ['Demo City', 'Lilongwe, Area 3, Area 47', 2500, 50000, 1],
            ['Demo Nearby', 'Blantyre, Zomba', 4500, 80000, 2],
            ['Demo Upcountry', 'Mzuzu, Karonga', 7500, null, 4],
        ];
        $ids = [];
        $find = $pdo->prepare('SELECT id FROM shipping_zones WHERE name = :name');
        $insert = $pdo->prepare(
            'INSERT INTO shipping_zones (name, areas, fee, free_over, eta_days, is_active)
             VALUES (:name, :areas, :fee, :free_over, :eta_days, 1)'
        );
        foreach ($items as $item) {
            $find->execute(['name' => $item[0]]);
            $id = $find->fetchColumn();
            if ($id) {
                $ids[] = (int) $id;
                continue;
            }
            $insert->execute([
                'name' => $item[0],
                'areas' => $item[1],
                'fee' => $item[2],
                'free_over' => $item[3],
                'eta_days' => $item[4],
            ]);
            $ids[] = (int) $pdo->lastInsertId();
        }
        return $ids;
    }

    /** @return list<int> */
    private static function customers(PDO $pdo): array
    {
        $names = [
            'Amina Banda', 'Chikondi Phiri', 'Thoko Mwale', 'James Chirwa', 'Grace Tembo',
            'Blessings Nyirenda', 'Yamikani Gondwe', 'Mphatso Kumwenda', 'Tiwonge Banda', 'Kondwani Phiri',
        ];
        $cities = ['Lilongwe', 'Blantyre', 'Mzuzu', 'Zomba'];
        $ids = [];
        $find = $pdo->prepare('SELECT id FROM customers WHERE email = :email');
        $insert = $pdo->prepare(
            'INSERT INTO customers (name, email, phone, address, city, created_at)
             VALUES (:name, :email, :phone, :address, :city, :created_at)'
        );
        for ($i = 0; $i < 30; $i++) {
            $email = 'customer' . ($i + 1) . '@demo.shoppane.local';
            $find->execute(['email' => $email]);
            $id = $find->fetchColumn();
            if ($id) {
                $ids[] = (int) $id;
                continue;
            }
            $insert->execute([
                'name' => $names[$i % count($names)] . ' ' . ($i + 1),
                'email' => $email,
                'phone' => '0998 10' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'address' => 'Demo street ' . ($i + 1),
                'city' => $cities[$i % count($cities)],
                'created_at' => date('Y-m-d H:i:s', strtotime('-' . (90 - $i) . ' days')),
            ]);
            $ids[] = (int) $pdo->lastInsertId();
        }
        return $ids;
    }

    private static function posSession(PDO $pdo): int
    {
        $existing = $pdo->query("SELECT id FROM pos_sessions WHERE notes = 'demo' ORDER BY id DESC LIMIT 1")->fetchColumn();
        if ($existing) {
            return (int) $existing;
        }
        $pdo->prepare(
            "INSERT INTO pos_sessions (cashier_name, opened_at, closed_at, opening_float, closing_cash, expected_cash, notes)
             VALUES ('Demo cashier', datetime('now', '-2 days'), datetime('now', '-2 days', '+8 hours'), 20000, 86500, 85000, 'demo')"
        )->execute();
        return (int) $pdo->lastInsertId();
    }

    /**
     * @param list<int> $productIds
     * @param list<int> $customerIds
     * @param list<int> $zoneIds
     */
    private static function orders(PDO $pdo, array $productIds, array $customerIds, array $zoneIds, int $sessionId): void
    {
        $existing = (int) $pdo->query(
            "SELECT COUNT(*) FROM orders WHERE customer_email LIKE '%@demo.shoppane.local'"
        )->fetchColumn();
        if ($existing >= 120) {
            return;
        }
        $products = [];
        foreach ($productIds as $id) {
            $stmt = $pdo->prepare('SELECT id, name, price, sale_price FROM products WHERE id = :id');
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();
            if ($row) {
                $products[] = $row;
            }
        }
        if (!$products || !$customerIds) {
            return;
        }
        $cust = $pdo->prepare('SELECT * FROM customers WHERE id = :id');
        $order = $pdo->prepare(
            'INSERT INTO orders (
                customer_id, token, status, payment_provider, payment_status, subtotal, total,
                customer_name, customer_email, customer_phone, customer_address, customer_city, notes,
                channel, shipping_zone_id, shipping_fee, cashier_id, payment_method, pos_session_id,
                courier, tracking_number, shipped_at, delivered_at, created_at
             ) VALUES (
                :customer_id, :token, :status, :payment_provider, :payment_status, :subtotal, :total,
                :customer_name, :customer_email, :customer_phone, :customer_address, :customer_city, :notes,
                :channel, :shipping_zone_id, :shipping_fee, :cashier_id, :payment_method, :pos_session_id,
                :courier, :tracking_number, :shipped_at, :delivered_at, :created_at
             )'
        );
        $item = $pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, name, unit_price, qty, line_total)
             VALUES (:order_id, :product_id, :name, :unit_price, :qty, :line_total)'
        );
        $ship = $pdo->prepare(
            'INSERT INTO shipments (order_id, courier, tracking, status, events_json)
             VALUES (:order_id, :courier, :tracking, :status, :events)'
        );
        $statuses = ['pending', 'paid', 'paid', 'shipped', 'delivered', 'delivered', 'cancelled'];
        for ($i = $existing; $i < 120; $i++) {
            $cust->execute(['id' => $customerIds[$i % count($customerIds)]]);
            $customer = $cust->fetch();
            $product = $products[$i % count($products)];
            $qty = ($i % 3) + 1;
            $unit = !empty($product['sale_price']) ? (int) $product['sale_price'] : (int) $product['price'];
            $subtotal = $unit * $qty;
            $pos = $i % 4 === 0;
            $status = $pos ? 'delivered' : $statuses[$i % count($statuses)];
            $paid = !in_array($status, ['pending', 'cancelled'], true);
            $fee = 0;
            $zoneId = null;
            if (!$pos && $zoneIds) {
                $zoneId = $zoneIds[$i % count($zoneIds)];
                $fee = $zoneId === $zoneIds[0] ? 2500 : ($zoneId === $zoneIds[1] ? 4500 : 7500);
            }
            $created = date('Y-m-d H:i:s', strtotime('-' . (89 - (int) floor($i * 0.7)) . ' days +' . ($i % 10) . ' hours'));
            $courier = in_array($status, ['shipped', 'delivered'], true) ? 'Demo Courier' : null;
            $tracking = $courier ? 'DM' . str_pad((string) ($i + 1), 6, '0', STR_PAD_LEFT) : null;
            $order->execute([
                'customer_id' => (int) $customer['id'],
                'token' => bin2hex(random_bytes(16)),
                'status' => $status,
                'payment_provider' => $pos ? 'pos' : 'sandbox',
                'payment_status' => $paid ? 'paid' : ($status === 'cancelled' ? 'failed' : 'pending'),
                'subtotal' => $subtotal,
                'total' => $subtotal + $fee,
                'customer_name' => $customer['name'],
                'customer_email' => $customer['email'],
                'customer_phone' => $customer['phone'],
                'customer_address' => $pos ? 'In-store sale' : $customer['address'],
                'customer_city' => $customer['city'],
                'notes' => 'demo',
                'channel' => $pos ? 'pos' : 'online',
                'shipping_zone_id' => $zoneId,
                'shipping_fee' => $fee,
                'cashier_id' => $pos ? 1 : null,
                'payment_method' => $pos ? (($i % 3 === 0) ? 'cash' : 'mobile') : 'sandbox',
                'pos_session_id' => $pos ? $sessionId : null,
                'courier' => $courier,
                'tracking_number' => $tracking,
                'shipped_at' => $courier ? $created : null,
                'delivered_at' => $status === 'delivered' ? $created : null,
                'created_at' => $created,
            ]);
            $orderId = (int) $pdo->lastInsertId();
            $item->execute([
                'order_id' => $orderId,
                'product_id' => (int) $product['id'],
                'name' => $product['name'],
                'unit_price' => $unit,
                'qty' => $qty,
                'line_total' => $subtotal,
            ]);
            if ($courier) {
                $ship->execute([
                    'order_id' => $orderId,
                    'courier' => $courier,
                    'tracking' => $tracking,
                    'status' => $status === 'delivered' ? 'delivered' : 'shipped',
                    'events' => json_encode([
                        ['at' => $created, 'status' => 'ready', 'note' => 'Packed'],
                        ['at' => $created, 'status' => 'shipped', 'note' => 'Handed to Demo Courier'],
                    ], JSON_UNESCAPED_UNICODE),
                ]);
            }
        }
    }

    private static function expenses(PDO $pdo): void
    {
        $existing = (int) $pdo->query("SELECT COUNT(*) FROM expenses WHERE note = 'demo'")->fetchColumn();
        if ($existing > 0) {
            return;
        }
        $cats = $pdo->query('SELECT id, name FROM expense_categories')->fetchAll();
        if (!$cats) {
            return;
        }
        $insert = $pdo->prepare(
            'INSERT INTO expenses (spent_on, category_id, amount, note, method) VALUES (:spent_on, :category_id, :amount, :note, :method)'
        );
        for ($i = 0; $i < 36; $i++) {
            $cat = $cats[$i % count($cats)];
            $insert->execute([
                'spent_on' => date('Y-m-d', strtotime('-' . ($i * 2) . ' days')),
                'category_id' => (int) $cat['id'],
                'amount' => 8000 + (($i % 7) * 3500),
                'note' => 'demo',
                'method' => $i % 2 === 0 ? 'cash' : 'mobile',
            ]);
        }
    }

    private static function centralInvoices(int $shopId): void
    {
        $exists = Shop::central()->prepare("SELECT id FROM invoices WHERE shop_id = :id AND number LIKE 'DEMO-%' LIMIT 1");
        $exists->execute(['id' => $shopId]);
        if ($exists->fetchColumn()) {
            return;
        }
        $shop = BillingService::shopRow($shopId);
        $plan = !empty($shop['plan_id']) ? Plan::find((int) $shop['plan_id']) : null;
        $amount = (int) ($plan['price_monthly'] ?? 35000);
        $insert = Shop::central()->prepare(
            'INSERT INTO invoices (shop_id, number, amount, currency, status, period_start, period_end, due_at, paid_at, payment_token, type)
             VALUES (:shop_id, :number, :amount, :currency, :status, :period_start, :period_end, :due_at, :paid_at, :payment_token, :type)'
        );
        for ($i = 1; $i <= 3; $i++) {
            $start = date('Y-m-d H:i:s', strtotime('-' . ($i * 30) . ' days'));
            $end = date('Y-m-d H:i:s', strtotime('-' . (($i - 1) * 30) . ' days'));
            $insert->execute([
                'shop_id' => $shopId,
                'number' => 'DEMO-' . $shopId . '-' . $i,
                'amount' => $amount,
                'currency' => 'MWK',
                'status' => 'paid',
                'period_start' => $start,
                'period_end' => $end,
                'due_at' => $end,
                'paid_at' => $end,
                'payment_token' => unique_token(16),
                'type' => 'period',
            ]);
        }
    }
}
