<?php

declare(strict_types=1);

final class AdminProductController
{
    public function index(): void
    {
        Auth::requirePermission('products.manage');
        $q = (string) ($_GET['q'] ?? '');
        $status = (string) ($_GET['status'] ?? '');
        $stock = (string) ($_GET['stock'] ?? '');
        $brandId = (int) ($_GET['brand_id'] ?? 0);
        $type = (string) ($_GET['product_type'] ?? '');
        $threshold = low_stock_threshold();
        $filters = ['q' => $q];
        if ($brandId > 0) {
            $filters['brand_id'] = $brandId;
        }
        if ($type !== '' && isset(product_types()[$type])) {
            $filters['product_type'] = $type;
        } else {
            $type = '';
        }
        if (in_array($status, ['active', 'hidden'], true)) {
            $filters['status'] = $status;
        } else {
            $status = '';
        }
        if (in_array($stock, ['low', 'out'], true)) {
            $filters['stock'] = $stock;
            $filters['low_threshold'] = $threshold;
        } else {
            $stock = '';
        }

        layout('admin', 'admin/products/index', [
            'title' => 'Products',
            'products' => ProductService::paginate($filters),
            'q' => $q,
            'status' => $status,
            'stock' => $stock,
            'threshold' => $threshold,
            'brand_id' => $brandId,
            'product_type' => $type,
            'brands' => BrandService::all(),
        ]);
    }

    public function create(): void
    {
        Auth::requirePermission('products.manage');
        layout('admin', 'admin/products/form', [
            'title' => 'Add product',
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

        try {
            $id = ProductService::create($data);
            $this->saveRelated($id);
            flash('success', 'Product added.');
            redirect('admin/products/' . $id . '/edit');
        } catch (Throwable $e) {
            remember_old($_POST);
            flash('error', $e->getMessage());
            redirect('admin/products/new');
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
            ProductService::update((int) $id, $data);
            $this->saveRelated((int) $id);
            flash('success', 'Product saved.');
        } catch (Throwable $e) {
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
        ];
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
