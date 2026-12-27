<?php

declare(strict_types=1);

final class StoreController
{
    public function __construct()
    {
        Storefront::prime();
    }

    public function home(): void
    {
        $result = ApiClient::get('/api/products', ['home' => 1]);
        $data = $result['data'];

        layout('store', 'store/home', [
            'title' => setting('shop_name', 'Kaleki'),
            'hero' => true,
            'categories' => $data['categories'] ?? [],
            'products' => $data['products'] ?? [],
            'posts' => shop_addon_enabled('blog') ? array_slice($this->blogPosts(), 0, 2) : [],
        ]);
    }

    public function shop(): void
    {
        $result = ApiClient::get('/api/products', $_GET);
        $data = $result['data'];
        $onSale = !empty($data['on_sale']);

        layout('store', 'store/shop', [
            'title' => $onSale ? 'Sale' : 'Shop',
            'on_sale' => $onSale,
            'crumb' => $onSale ? 'Sale' : 'Products',
        ] + $data);
    }

    public function collections(): void
    {
        layout('store', 'store/collections', [
            'title' => 'Collections',
            'categories' => Storefront::categories(),
        ]);
    }

    public function blog(): void
    {
        $this->requireBlog();
        layout('store', 'store/blog', [
            'title' => 'Blog',
            'posts' => $this->blogPosts(),
        ]);
    }

    public function blogPost(string $slug): void
    {
        $this->requireBlog();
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
        $query = $_GET;
        $query['q'] = trim((string) ($_GET['q'] ?? ''));
        $result = ApiClient::get('/api/products', $query);
        $data = $result['data'];

        layout('store', 'store/search', [
            'title' => $query['q'] !== '' ? 'Search: ' . $query['q'] : 'Search',
            'q' => $query['q'],
            'products' => $data['products'] ?? [],
            'sort' => $_GET['sort'] ?? 'newest',
        ]);
    }

    public function category(string $slug): void
    {
        $result = ApiClient::get('/api/categories/' . rawurlencode($slug), $_GET);
        if ($result['status'] === 404) {
            http_response_code(404);
            layout('store', 'store/404', ['title' => 'Category not found']);
            return;
        }

        $data = $result['data'];
        $category = $data['category'] ?? [];
        layout('store', 'store/category', [
            'title' => (string) ($category['name'] ?? 'Category'),
            'crumb' => (string) ($category['name'] ?? 'Category'),
        ] + $data);
    }

    public function product(string $slug): void
    {
        $result = ApiClient::get('/api/products/' . rawurlencode($slug));
        if ($result['status'] === 404) {
            http_response_code(404);
            layout('store', 'store/404', ['title' => 'Product not found']);
            return;
        }

        $data = $result['data'];
        $product = $data['product'] ?? [];
        layout('store', 'store/product', [
            'title' => (string) ($product['name'] ?? 'Product'),
            'product' => $product,
            'images' => $data['images'] ?? [],
            'variants' => $data['variants'] ?? [],
            'specs' => $data['specs'] ?? [],
            'similar' => Storefront::similar(
                [(int) ($product['id'] ?? 0)],
                [(string) ($product['category_slug'] ?? '')],
                4
            ),
        ]);
    }

    private function requireBlog(): void
    {
        if (shop_addon_enabled('blog')) {
            return;
        }
        http_response_code(404);
        layout('store', 'store/404', ['title' => 'Page not found']);
        exit;
    }
}
