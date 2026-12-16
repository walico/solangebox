<?php

declare(strict_types=1);

final class StoreController
{
    public function home(): void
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

        layout('store', 'store/home', [
            'title' => setting('shop_name', 'Kaleki'),
            'hero' => true,
            'categories' => ProductService::categoryRoots(),
            'products' => $products,
            'posts' => array_slice($this->blogPosts(), 0, 2),
        ]);
    }

    public function shop(): void
    {
        $state = $this->catalogState();
        $onSale = !empty($_GET['sale']);
        if ($onSale) {
            $state['filters']['on_sale'] = true;
        }

        layout('store', 'store/shop', [
            'title' => $onSale ? 'Sale' : 'Shop',
            'products' => ProductService::paginate($state['filters']),
            'on_sale' => $onSale,
            'crumb' => $onSale ? 'Sale' : 'Products',
        ] + $state);
    }

    public function collections(): void
    {
        layout('store', 'store/collections', [
            'title' => 'Collections',
            'categories' => ProductService::categoryRoots(),
        ]);
    }

    public function blog(): void
    {
        layout('store', 'store/blog', [
            'title' => 'Blog',
            'posts' => $this->blogPosts(),
        ]);
    }

    public function blogPost(string $slug): void
    {
        $post = null;
        foreach ($this->blogPosts() as $item) {
            if ($item['slug'] === $slug) {
                $post = $item;
                break;
            }
        }
        if (!$post) {
            http_response_code(404);
            layout('store', 'store/404', ['title' => 'Post not found']);
            return;
        }

        layout('store', 'store/blog-post', [
            'title' => $post['title'],
            'post' => $post,
        ]);
    }

    public function newsletter(): void
    {
        Csrf::verify();
        $email = trim((string) ($_POST['email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $return = trim((string) ($_POST['return'] ?? ''), '/');
            flash('error', 'Please enter a valid email address.');
            redirect($return === 'newsletter' ? '' : $return);
        }

        $return = trim((string) ($_POST['return'] ?? ''), '/');
        if ($return === 'newsletter' || str_starts_with($return, 'admin')) {
            $return = '';
        }

        flash('success', 'You are on the list. We will write when a new scent lands on the shelf.');
        redirect($return);
    }

    public function delivery(): void
    {
        layout('store', 'store/delivery', [
            'title' => 'Delivery & returns',
        ]);
    }

    public function about(): void
    {
        layout('store', 'store/about', [
            'title' => 'About Us',
        ]);
    }

    /** @return list<array<string, mixed>> */
    private function blogPosts(): array
    {
        return [
            [
                'slug' => 'start-with-the-shelf',
                'title' => 'Start with what’s on the shelf',
                'excerpt' => 'Three Parfum by Kaleki bottles, 50ml, and a simple way to send the rest of your list.',
                'date' => '12 Oct 2026',
                'image' => asset('images/kaleki-hero.jpg'),
                'body' => [
                    'Kaleki is a shop for scents. The shelf opens with Valaya Exclusif, Grand Soir, and Le Male Elixir Absolu — each one Parfum by Kaleki, 50ml.',
                    'If you already know the names you want, send the list on WhatsApp. We confirm what is in, then pack it.',
                    'New bottles land in small groups so the shelf stays easy to read. Start with one, then add from there.',
                ],
            ],
            [
                'slug' => 'how-to-send-your-list',
                'title' => 'How to send your list',
                'excerpt' => 'Write the scent, the size, and how many. We reply on WhatsApp with what we can pack.',
                'date' => '4 Oct 2026',
                'image' => asset('images/kaleki-poster.jpg'),
                'body' => [
                    'A list is enough. Name the scent, say 50ml if that is the size you want, and tell us where it should go.',
                    'You can also add a bottle to the cart on the site and pay online. WhatsApp is the faster path when the list is longer than what is pictured.',
                    'Message ' . whatsapp_number() . ' and start with what’s already on the shelf.',
                ],
            ],
        ];
    }

    public function contact(): void
    {
        layout('store', 'store/contact', [
            'title' => 'Contact Us',
        ]);
    }

    public function sendContact(): void
    {
        Csrf::verify();
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $topic = trim((string) ($_POST['topic'] ?? 'general'));
        $message = trim((string) ($_POST['message'] ?? ''));

        remember_old([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'topic' => $topic,
            'message' => $message,
        ]);

        if ($name === '' || $message === '') {
            flash('error', 'Please add your name and a message.');
            redirect('contact');
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Please enter a valid email address.');
            redirect('contact');
        }

        clear_old();
        flash('success', 'Thank you, ' . $name . '. We have your message and will reply shortly.');
        redirect('contact');
    }

    public function search(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $products = $q !== ''
            ? ProductService::paginate(['status' => 'active', 'q' => $q, 'sort' => $_GET['sort'] ?? 'newest'])
            : [];

        layout('store', 'store/search', [
            'title' => $q !== '' ? 'Search: ' . $q : 'Search',
            'q' => $q,
            'products' => $products,
            'sort' => $_GET['sort'] ?? 'newest',
        ]);
    }

    public function category(string $slug): void
    {
        $category = ProductService::categoryBySlug($slug);
        if (!$category) {
            http_response_code(404);
            layout('store', 'store/404', ['title' => 'Category not found']);
            return;
        }

        $state = $this->catalogState($slug);

        layout('store', 'store/category', [
            'title' => $category['name'],
            'category' => $category,
            'products' => ProductService::paginate($state['filters']),
            'crumb' => $category['name'],
        ] + $state);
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

    public function product(string $slug): void
    {
        $product = ProductService::findBySlug($slug);
        if (!$product || $product['status'] !== 'active') {
            http_response_code(404);
            layout('store', 'store/404', ['title' => 'Product not found']);
            return;
        }

        layout('store', 'store/product', [
            'title' => $product['name'],
            'product' => $product,
            'images' => ProductService::images((int) $product['id']),
            'variants' => ProductService::variants((int) $product['id']),
            'specs' => ProductService::specs((int) $product['id']),
        ]);
    }
}
