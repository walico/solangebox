<?php

declare(strict_types=1);

final class PublicApi
{
    public function __construct()
    {
        $this->guard();
    }

    public function products(): void
    {
        if (!empty($_GET['home'])) {
            json_response([
                'products' => $this->homeProducts(),
                'categories' => ProductService::categoryRoots(),
            ]);
        }

        $state = $this->catalogState();
        $onSale = !empty($_GET['sale']);
        if ($onSale) {
            $state['filters']['on_sale'] = true;
        }
        $q = null;
        if (array_key_exists('q', $_GET)) {
            $q = trim((string) $_GET['q']);
            $state['filters']['sort'] = (string) ($_GET['sort'] ?? 'newest');
            if (!in_array($state['filters']['sort'], ['newest', 'price_asc', 'price_desc', 'name', 'name_desc'], true)) {
                $state['filters']['sort'] = 'newest';
            }
            if ($q !== '') {
                $state['filters']['q'] = $q;
            }
        }

        $products = $q === '' ? [] : ProductService::paginate($state['filters']);
        json_response([
            'products' => $products,
            'categories' => ProductService::categoryRoots(),
            'on_sale' => $onSale,
            'q' => $q ?? '',
        ] + $state);
    }

    public function product(string $slug): void
    {
        $product = ProductService::findBySlug($slug);
        if (!$product || $product['status'] !== 'active') {
            json_response(['error' => 'Product not found'], 404);
        }

        json_response([
            'product' => $product,
            'images' => ProductService::images((int) $product['id']),
            'variants' => ProductService::variants((int) $product['id']),
            'specs' => ProductService::specs((int) $product['id']),
        ]);
    }

    public function categories(): void
    {
        json_response([
            'categories' => ProductService::categoryRoots(),
            'all' => ProductService::categories(),
        ]);
    }

    public function category(string $slug): void
    {
        $category = ProductService::categoryBySlug($slug);
        if (!$category) {
            json_response(['error' => 'Category not found'], 404);
        }

        $state = $this->catalogState($slug);
        json_response([
            'category' => $category,
            'products' => ProductService::paginate($state['filters']),
            'categories' => ProductService::categoryRoots(),
        ] + $state);
    }

    public function settings(): void
    {
        $keys = [
            'shop_name', 'tagline', 'phone', 'whatsapp', 'facebook', 'email', 'website',
            'address', 'instagram', 'currency', 'currency_symbol', 'about', 'logo',
        ];
        $settings = [];
        foreach ($keys as $key) {
            $settings[$key] = (string) setting($key, '');
        }
        $settings['colours'] = [
            'primary' => (string) setting('primary_color', ''),
            'secondary' => (string) setting('secondary_color', ''),
            'accent' => (string) setting('accent_color', ''),
            'background' => (string) setting('background_color', ''),
            'surface' => (string) setting('surface_color', ''),
        ];
        $settings['addons'] = Shop::enabledAddons();
        json_response(['settings' => $settings]);
    }

    public function cart(): void
    {
        json_response([
            'items' => Cart::items(),
            'total' => Cart::total(),
            'count' => Cart::count(),
        ]);
    }

    public function addToCart(): void
    {
        $body = api_body();
        $productId = (int) ($body['product_id'] ?? 0);
        $variantId = ($body['variant_id'] ?? '') !== '' && $body['variant_id'] !== null
            ? (int) $body['variant_id']
            : null;
        $qty = max(1, (int) ($body['qty'] ?? 1));

        $product = ProductService::find($productId);
        if (!$product || $product['status'] !== 'active') {
            json_response(['error' => 'That product is no longer available.'], 404);
        }

        $variants = ProductService::variants($productId);
        if ($variants && !$variantId) {
            json_response(['error' => 'Please choose an option.', 'slug' => $product['slug']], 422);
        }
        if ($variantId) {
            $variant = ProductService::findVariant($variantId);
            if (!$variant || (int) $variant['product_id'] !== $productId) {
                json_response(['error' => 'That option is not available.'], 422);
            }
        }

        Cart::add($productId, $variantId, $qty);
        json_response([
            'ok' => true,
            'items' => Cart::items(),
            'total' => Cart::total(),
            'count' => Cart::count(),
        ]);
    }

    public function updateCart(): void
    {
        $body = api_body();
        $qtys = $body['qty'] ?? [];
        if (is_array($qtys)) {
            foreach ($qtys as $key => $qty) {
                Cart::update((string) $key, (int) $qty);
            }
        }
        json_response([
            'ok' => true,
            'items' => Cart::items(),
            'total' => Cart::total(),
            'count' => Cart::count(),
        ]);
    }

    public function removeFromCart(): void
    {
        $body = api_body();
        Cart::remove((string) ($body['key'] ?? ''));
        json_response([
            'ok' => true,
            'items' => Cart::items(),
            'total' => Cart::total(),
            'count' => Cart::count(),
        ]);
    }

    public function placeOrder(): void
    {
        $body = api_body();
        $customer = [
            'name' => trim((string) ($body['name'] ?? '')),
            'email' => trim((string) ($body['email'] ?? '')),
            'phone' => trim((string) ($body['phone'] ?? '')),
            'address' => trim((string) ($body['address'] ?? '')),
            'city' => trim((string) ($body['city'] ?? '')),
            'notes' => trim((string) ($body['notes'] ?? '')),
            'shipping_zone_id' => (int) ($body['shipping_zone_id'] ?? 0),
        ];
        $errors = [];
        if ($customer['name'] === '') {
            $errors[] = 'Name is required.';
        }
        if ($customer['phone'] === '') {
            $errors[] = 'Phone number is required.';
        }
        if ($customer['address'] === '') {
            $errors[] = 'Delivery address is required.';
        }
        if ($customer['email'] !== '' && !filter_var($customer['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        $items = $body['items'] ?? [];
        if (!is_array($items) || $items === []) {
            $errors[] = 'Add at least one product.';
        }
        if ($errors) {
            json_response(['error' => implode(' ', $errors)], 422);
        }

        try {
            $order = OrderService::place($customer, $items, [
                'shipping_zone_id' => (int) ($customer['shipping_zone_id'] ?? 0),
            ]);
        } catch (RuntimeException $e) {
            json_response(['error' => $e->getMessage()], 422);
        }

        $paymentUrl = payment_gateway()->createCheckout($order);
        Cart::clear();
        json_response([
            'order' => $this->publicOrder($order),
            'items' => $order['items'] ?? [],
            'payment_url' => $paymentUrl,
        ], 201);
    }

    public function order(string $token): void
    {
        $order = Order::findByToken($token);
        if (!$order) {
            json_response(['error' => 'Order not found'], 404);
        }
        json_response([
            'order' => $this->publicOrder($order),
            'items' => Order::items((int) $order['id']),
        ]);
    }

    public function sandboxPayment(): void
    {
        $body = api_body();
        $_POST['token'] = (string) ($body['token'] ?? '');
        $_POST['result'] = (string) ($body['result'] ?? '');
        try {
            $result = payment_gateway()->handleReturn();
        } catch (RuntimeException $e) {
            json_response(['error' => $e->getMessage()], 404);
        }
        $order = $result['order'];
        json_response([
            'ok' => (bool) $result['ok'],
            'order' => $this->publicOrder($order),
        ]);
    }

    /** @return list<array<string, mixed>> */
    private function homeProducts(): array
    {
        $products = ProductService::paginate(['status' => 'active', 'sort' => 'newest']);
        $roots = [];
        foreach (ProductService::categories() as $category) {
            $roots[(int) $category['id']] = $category;
        }
        foreach ($products as &$product) {
            $current = $roots[(int) $product['category_id']] ?? null;
            while ($current && !empty($current['parent_id']) && isset($roots[(int) $current['parent_id']])) {
                $current = $roots[(int) $current['parent_id']];
            }
            $product['filter'] = $current['slug'] ?? $product['category_slug'];
        }
        unset($product);
        return $products;
    }

    /** @return array<string, mixed> */
    private function catalogState(?string $forcedSlug = null): array
    {
        $sorts = ['newest', 'price_asc', 'price_desc', 'name', 'name_desc'];
        $sort = (string) ($_GET['sort'] ?? 'name');
        if (!in_array($sort, $sorts, true)) {
            $sort = 'name';
        }

        $bounds = ProductService::priceBounds();
        $ceil = max(0, (int) $bounds['max']);
        $min = array_key_exists('min', $_GET) ? max(0, (int) $_GET['min']) : 0;
        $max = array_key_exists('max', $_GET) ? max(0, (int) $_GET['max']) : $ceil;
        if ($max < $min) {
            $max = $min;
        }

        $slugs = $_GET['category'] ?? [];
        if (!is_array($slugs)) {
            $slugs = [$slugs];
        }
        $slugs = array_values(array_unique(array_filter(array_map(
            static fn ($slug) => trim((string) $slug),
            $slugs
        ))));
        if ($slugs === [] && $forcedSlug) {
            $slugs = [$forcedSlug];
        }

        $ids = [];
        foreach ($slugs as $slug) {
            $category = ProductService::categoryBySlug($slug);
            if ($category) {
                $ids = array_merge($ids, ProductService::categoryDescendantIds((int) $category['id']));
            }
        }

        $filters = [
            'status' => 'active',
            'sort' => $sort,
            'in_stock' => !empty($_GET['in_stock']),
        ];
        $ids = array_values(array_unique($ids));
        if ($ids !== []) {
            $filters['category_ids'] = $ids;
        }
        if ($min > 0) {
            $filters['min_price'] = $min;
        }
        if ($ceil > 0 && $max < $ceil) {
            $filters['max_price'] = $max;
        }

        return [
            'filters' => $filters,
            'sort' => $sort,
            'in_stock' => !empty($_GET['in_stock']),
            'min_price' => $min,
            'max_price' => $max,
            'price_ceil' => $ceil,
            'selected_categories' => $slugs,
            'category_counts' => ProductService::categoryProductCounts(),
        ];
    }

    /** @param array<string, mixed> $order */
    private function publicOrder(array $order): array
    {
        unset($order['items']);
        return $order;
    }

    private function guard(): void
    {
        $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
        if ($origin !== '') {
            $host = strtolower((string) parse_url($origin, PHP_URL_HOST));
            if ($host === '' || $host !== Shop::host()) {
                json_response(['error' => 'Origin not allowed'], 403);
            }
        }

        if (!in_array(request_method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return;
        }

        $client = (string) ($_SERVER['HTTP_X_SHOP_CLIENT'] ?? '');
        if ($origin === '' && $client !== 'storefront') {
            json_response(['error' => 'Origin not allowed'], 403);
        }
    }
}
