<?php

declare(strict_types=1);

final class AdminProductController
{
    public function index(): void
    {
        if ((string) ($_GET['new'] ?? '') === '1') {
            Auth::requirePermission('products.manage');
            redirect('admin/products/new');
        }
        $tab = (string) ($_GET['tab'] ?? 'products');
        if (!in_array($tab, ['products', 'stock', 'suppliers'], true)) {
            $tab = 'products';
        }
        if ($tab === 'stock') {
            if (!Auth::can('products.manage') && !Auth::can('inventory.manage')) {
                Auth::requirePermission('products.manage');
            }
        } else {
            Auth::requirePermission('products.manage');
        }
        $q = trim((string) ($_GET['q'] ?? ''));
        $stock = (string) ($_GET['stock'] ?? '');
        if (!in_array($stock, ['low', 'out', 'on_order'], true)) {
            $stock = '';
        }
        $sort = (string) ($_GET['sort'] ?? ($tab === 'stock' ? 'stock' : 'sold'));
        if (!in_array($sort, ['sold', 'name', 'price', 'stock'], true)) {
            $sort = $tab === 'stock' ? 'stock' : 'sold';
        }
        $categoryId = (int) ($_GET['category_id'] ?? 0);
        $view = (string) ($_GET['view'] ?? 'grid') === 'list' ? 'list' : 'grid';
        $board = ProductService::catalogueBoard([
            'q' => $q,
            'stock' => $tab === 'stock' ? $stock : '',
            'sort' => $sort,
            'category_id' => $tab === 'products' ? $categoryId : 0,
        ]);

        layout('admin', 'admin/products/index', [
            'title' => 'Catalogue',
            'hide_page_title' => true,
            'tab' => $tab,
            'q' => $q,
            'stock' => $stock,
            'sort' => $sort,
            'category_id' => $categoryId,
            'view' => $view,
            'board' => $board,
            'categories' => ProductService::categories(),
            'brands' => BrandService::all(),
            'open_new' => (string) ($_GET['new'] ?? '') === '1',
        ]);
    }

    public function create(): void
    {
        Auth::requirePermission('products.manage');
        layout('admin', 'admin/products/form', [
            'title' => 'Add product',
            'hide_page_title' => true,
            'product' => null,
            'categories' => ProductService::categories(),
            'brands' => BrandService::all(),
            'images' => [],
            'variants' => [],
            'specs' => [],
        ]);
    }

    public function store(): void
    {
        Auth::requirePermission('products.manage');
        Csrf::verify();
        $maxProducts = (int) (Shop::plan()['max_products'] ?? -1);
        if ($maxProducts >= 0 && ProductService::count() >= $maxProducts) {
            flash('error', 'This package has reached its product limit. Upgrade the package or remove a product.');
            redirect('admin/products');
        }
        $data = $this->payload();
        $data['slug'] = ProductService::uniqueSlug($data['slug'] ?: $data['name']);
        $quick = (string) ($_POST['quick'] ?? '') === '1';
        if (($quick || !empty($_POST['product_form'])) && $data['sku'] === '') {
            $data['sku'] = strtoupper(substr(preg_replace('/[^A-Za-z0-9]+/', '', $data['name']) ?: 'SKU', 0, 8));
        }

        try {
            $this->validateFullForm($data);
            $id = ProductService::create($data);
            $this->saveRelated($id);
            flash('success', 'Product added.');
            redirect($quick ? 'admin/products' : 'admin/products/' . $id . '/edit');
        } catch (Throwable $e) {
            remember_old($_POST);
            flash('error', $e->getMessage());
            redirect($quick ? 'admin/products?new=1' : 'admin/products/new');
        }
    }

    public function edit(string $id): void
    {
        Auth::requirePermission('products.manage');
        $product = ProductService::find((int) $id);
        if (!$product) {
            http_response_code(404);
            layout('admin', 'admin/404', ['title' => 'Not found']);
            return;
        }
        layout('admin', 'admin/products/form', [
            'title' => 'Edit product',
            'hide_page_title' => true,
            'product' => $product,
            'categories' => ProductService::categories(),
            'brands' => BrandService::all(),
            'images' => ProductService::images((int) $product['id']),
            'variants' => ProductService::variants((int) $product['id']),
            'specs' => ProductService::specs((int) $product['id']),
        ]);
    }

    public function update(string $id): void
    {
        Auth::requirePermission('products.manage');
        Csrf::verify();
        $product = ProductService::find((int) $id);
        if (!$product) {
            redirect('admin/products');
        }

        $data = $this->payload();
        $data['slug'] = ProductService::uniqueSlug($data['slug'] ?: $data['name'], (int) $id);

        try {
            $this->validateFullForm($data);
            ProductService::update((int) $id, $data);
            $this->saveRelated((int) $id);
            flash('success', 'Product saved.');
        } catch (Throwable $e) {
            remember_old($_POST);
            flash('error', $e->getMessage());
        }
        redirect('admin/products/' . $id . '/edit');
    }

    public function destroy(string $id): void
    {
        Auth::requirePermission('products.manage');
        Csrf::verify();
        ProductService::delete((int) $id);
        flash('success', 'Product deleted.');
        redirect('admin/products');
    }

    public function deleteImage(string $id): void
    {
        Auth::requirePermission('products.manage');
        Csrf::verify();
        $imageId = (int) ($_POST['image_id'] ?? 0);
        ProductService::deleteImage($imageId, (int) $id);
        flash('success', 'Image removed.');
        redirect('admin/products/' . $id . '/edit');
    }

    private function payload(): array
    {
        return [
            'category_id' => (int) ($_POST['category_id'] ?? 0),
            'name' => trim((string) ($_POST['name'] ?? '')),
            'slug' => trim((string) ($_POST['slug'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'price' => (int) ($_POST['price'] ?? 0),
            'sale_price' => trim((string) ($_POST['sale_price'] ?? '')),
            'stock' => (int) ($_POST['stock'] ?? 0),
            'status' => ($_POST['status'] ?? 'active') === 'hidden' ? 'hidden' : 'active',
            'brand_id' => (int) ($_POST['brand_id'] ?? 0),
            'sku' => trim((string) ($_POST['sku'] ?? '')),
            'barcode' => trim((string) ($_POST['barcode'] ?? '')),
            'product_type' => (string) ($_POST['product_type'] ?? 'general'),
            'unit' => (string) ($_POST['unit'] ?? 'pcs'),
            'cost_price' => trim((string) ($_POST['cost_price'] ?? '')),
            'weight_grams' => trim((string) ($_POST['weight_grams'] ?? '')),
            'expiry_date' => trim((string) ($_POST['expiry_date'] ?? '')),
            'warranty_months' => trim((string) ($_POST['warranty_months'] ?? '')),
            'option1_label' => trim((string) ($_POST['option1_label'] ?? 'Size')),
            'option2_label' => trim((string) ($_POST['option2_label'] ?? 'Colour')),
            'reorder_at' => trim((string) ($_POST['reorder_at'] ?? '')),
        ];
    }

    private function validateFullForm(array &$data): void
    {
        if (empty($_POST['product_form'])) {
            return;
        }
        if ($data['name'] === '') {
            throw new InvalidArgumentException('Enter a product name.');
        }
        if (!ProductService::category((int) $data['category_id'])) {
            throw new InvalidArgumentException('Choose a category.');
        }
        if (trim((string) ($_POST['price'] ?? '')) === '') {
            throw new InvalidArgumentException('Enter a product price.');
        }
        foreach (['price' => 'Price', 'sale_price' => 'Sale price', 'cost_price' => 'Cost price', 'stock' => 'Stock', 'reorder_at' => 'Reorder at', 'weight_grams' => 'Weight', 'warranty_months' => 'Warranty'] as $key => $label) {
            $value = trim((string) ($_POST[$key] ?? ''));
            if ($value !== '' && (!ctype_digit($value))) {
                throw new InvalidArgumentException($label . ' must be a whole number of zero or more.');
            }
        }
        if ($data['sale_price'] !== '' && (int) $data['sale_price'] >= (int) $data['price']) {
            throw new InvalidArgumentException('Sale price must be lower than the regular price.');
        }
        if (!empty($data['brand_id'])) {
            $brandIds = array_map(static fn (array $brand): int => (int) $brand['id'], BrandService::all());
            if (!in_array((int) $data['brand_id'], $brandIds, true)) {
                throw new InvalidArgumentException('Choose a valid brand or supplier.');
            }
        }
        $variants = $_POST['variants'] ?? [];
        $specs = $_POST['specs'] ?? [];
        if (!is_array($variants) || !is_array($specs)) {
            throw new InvalidArgumentException('Check the product variants and specifications.');
        }
        $hasVariants = false;
        $total = 0;
        foreach ($variants as $variant) {
            if (!is_array($variant)) {
                throw new InvalidArgumentException('Check the product variants.');
            }
            $size = trim((string) ($variant['size'] ?? ''));
            $color = trim((string) ($variant['color'] ?? ''));
            if ($size === '' && $color === '') {
                if (trim((string) ($variant['sku'] ?? '')) !== '' || trim((string) ($variant['barcode'] ?? '')) !== '' || (int) ($variant['stock'] ?? 0) > 0) {
                    throw new InvalidArgumentException('Enter at least one option for each variant.');
                }
                continue;
            }
            foreach (['extra_price', 'stock'] as $key) {
                $value = trim((string) ($variant[$key] ?? ''));
                if ($value !== '' && !ctype_digit($value)) {
                    throw new InvalidArgumentException('Variant prices and stock must be whole numbers of zero or more.');
                }
            }
            $hasVariants = true;
            $total += (int) ($variant['stock'] ?? 0);
        }
        foreach ($specs as $spec) {
            if (!is_array($spec)) {
                throw new InvalidArgumentException('Check the product specifications.');
            }
            $label = trim((string) ($spec['label'] ?? ''));
            $value = trim((string) ($spec['value'] ?? ''));
            if (($label === '') !== ($value === '')) {
                throw new InvalidArgumentException('Enter both a label and a value for each specification.');
            }
        }
        if ($hasVariants) {
            $data['stock'] = $total;
        }
    }

    public function countStock(): void
    {
        if (!Auth::can('products.manage') && !Auth::can('inventory.manage')) {
            Auth::requirePermission('products.manage');
        }
        Csrf::verify();
        $id = (int) ($_POST['product_id'] ?? 0);
        $stock = max(0, (int) ($_POST['stock'] ?? 0));
        if ($id > 0) {
            ProductService::saveInventory([$id => $stock], []);
            ShopActivity::log('stock', 'Counted stock for product #' . $id . ' · ' . $stock . ' on hand', [
                'type' => 'product',
                'id' => $id,
            ]);
            flash('success', 'Stock count saved.');
        }
        redirect('admin/products?tab=stock');
    }

    public function reorder(): void
    {
        Auth::requirePermission('products.manage');
        Csrf::verify();
        $brandId = (int) ($_POST['brand_id'] ?? 0);
        $board = ProductService::catalogueBoard(['stock' => '', 'sort' => 'stock']);
        $low = array_values(array_filter($board['all_products'], static function (array $row) use ($brandId): bool {
            if ($brandId > 0 && (int) ($row['brand_id'] ?? 0) !== $brandId) {
                return false;
            }
            return !empty($row['low']) || !empty($row['out']);
        }));
        if (!$low) {
            flash('success', 'Nothing is at or under par right now.');
        } else {
            flash('success', count($low) . ' item' . (count($low) === 1 ? '' : 's') . ' marked for reorder.');
            ShopActivity::log('stock', count($low) . ' item' . (count($low) === 1 ? '' : 's') . ' marked for reorder');
        }
        $back = (string) ($_POST['return_tab'] ?? 'stock');
        redirect('admin/products?tab=' . (in_array($back, ['stock', 'suppliers'], true) ? $back : 'stock'));
    }

    private function saveRelated(int $id): void
    {
        if (!empty($_FILES['images'])) {
            $paths = Upload::products($_FILES['images']);
            if ($paths) {
                ProductService::addImages($id, $paths);
            }
        }
        ProductService::syncVariants($id, $_POST['variants'] ?? []);
        ProductService::syncSpecs($id, $_POST['specs'] ?? []);
    }
}
