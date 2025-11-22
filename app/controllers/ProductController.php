<?php
// FILE: /app/controllers/ProductController.php

/**
 * SplashInventory - Product Controller
 * Manages product CRUD operations
 */

class ProductController extends Controller {

    public function __construct() {
        $this->requireAuth();
        $this->requireAnyRole(['tenant_admin', 'inventory_manager', 'purchaser', 'sales_clerk', 'viewer']);
    }

    /**
     * List products
     */
    public function index() {
        $tenantId = $this->getCurrentTenantId();
        $productModel = $this->model('Product');

        $page = $_GET['page'] ?? 1;
        $search = $_GET['search'] ?? '';
        $categoryId = $_GET['category_id'] ?? '';
        $status = $_GET['status'] ?? '';

        $filters = array_filter([
            'search' => $search,
            'category_id' => $categoryId,
            'status' => $status
        ]);

        $products = $productModel->getByTenant($tenantId, $page, ITEMS_PER_PAGE, $filters);
        $totalProducts = $productModel->countByTenant($tenantId, $filters);
        $totalPages = ceil($totalProducts / ITEMS_PER_PAGE);

        $categoryModel = $this->model('Category');
        $categories = $categoryModel->getActiveByTenant($tenantId);

        $data = [
            'title' => 'Products - ' . APP_NAME,
            'products' => $products,
            'categories' => $categories,
            'current_page' => $page,
            'total_pages' => $totalPages,
            'filters' => $filters
        ];

        $this->view('products/index', $data);
    }

    /**
     * Show create form
     */
    public function create() {
        $this->requireAnyRole(['tenant_admin', 'inventory_manager']);

        if (!$this->checkQuota('products')['allowed']) {
            $this->setFlash('error', 'Product quota exceeded. Please upgrade your plan.');
            $this->redirect('/products');
        }

        $tenantId = $this->getCurrentTenantId();
        $categoryModel = $this->model('Category');
        $brandModel = $this->model('Brand');

        $data = [
            'title' => 'Create Product - ' . APP_NAME,
            'categories' => $categoryModel->getActiveByTenant($tenantId),
            'brands' => $brandModel->getActiveByTenant($tenantId),
            'csrf_token' => $this->generateCsrfToken()
        ];

        $this->view('products/create', $data);
    }

    /**
     * Store new product
     */
    public function store() {
        $this->requireAnyRole(['tenant_admin', 'inventory_manager']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/products/create');
        }

        $this->validateCsrfToken();

        $requiredFields = ['name', 'unit_of_measure', 'cost_price', 'selling_price'];
        $errors = $this->validateRequired($requiredFields, $_POST);

        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            $_SESSION['old'] = $_POST;
            $this->redirect('/products/create');
        }

        $productModel = $this->model('Product');

        $data = [
            'tenant_id' => $this->getCurrentTenantId(),
            'category_id' => $_POST['category_id'] ?: null,
            'brand_id' => $_POST['brand_id'] ?: null,
            'sku' => $this->sanitize($_POST['sku'] ?: generateSKU()),
            'barcode' => $this->sanitize($_POST['barcode'] ?: generateBarcode()),
            'name' => $this->sanitize($_POST['name']),
            'description' => $this->sanitize($_POST['description'] ?? ''),
            'unit_of_measure' => $this->sanitize($_POST['unit_of_measure']),
            'cost_price' => floatval($_POST['cost_price']),
            'selling_price' => floatval($_POST['selling_price']),
            'wholesale_price' => floatval($_POST['wholesale_price'] ?? 0),
            'retail_price' => floatval($_POST['retail_price'] ?? $_POST['selling_price']),
            'tax_rate' => floatval($_POST['tax_rate'] ?? 0),
            'reorder_level' => intval($_POST['reorder_level'] ?? 0),
            'max_stock_level' => intval($_POST['max_stock_level'] ?? 0) ?: null,
            'status' => 'active'
        ];

        try {
            $productId = $productModel->createProduct($data);

            $this->logAudit('create', 'product', $productId, 'Created product: ' . $data['name']);

            $this->setFlash('success', 'Product created successfully');
            $this->redirect('/products/view/' . $productId);

        } catch (Exception $e) {
            $this->setFlash('error', 'Failed to create product: ' . $e->getMessage());
            $_SESSION['old'] = $_POST;
            $this->redirect('/products/create');
        }
    }

    /**
     * View product details
     */
    public function view($id) {
        $tenantId = $this->getCurrentTenantId();
        $productModel = $this->model('Product');

        $product = $productModel->getWithStock($id, $tenantId);

        if (!$product) {
            $this->setFlash('error', 'Product not found');
            $this->redirect('/products');
        }

        $stockModel = $this->model('StockOnHand');
        $movementModel = $this->model('StockMovement');

        $data = [
            'title' => $product['name'] . ' - Products',
            'product' => $product,
            'stock_by_warehouse' => $stockModel->getProductStock($tenantId, $id),
            'recent_movements' => $movementModel->getByProduct($tenantId, $id, null, 20)
        ];

        $this->view('products/view', $data);
    }

    /**
     * Show edit form
     */
    public function edit($id) {
        $this->requireAnyRole(['tenant_admin', 'inventory_manager']);

        $tenantId = $this->getCurrentTenantId();
        $productModel = $this->model('Product');

        $product = $productModel->findOne(['id' => $id, 'tenant_id' => $tenantId]);

        if (!$product) {
            $this->setFlash('error', 'Product not found');
            $this->redirect('/products');
        }

        $categoryModel = $this->model('Category');
        $brandModel = $this->model('Brand');

        $data = [
            'title' => 'Edit Product - ' . APP_NAME,
            'product' => $product,
            'categories' => $categoryModel->getActiveByTenant($tenantId),
            'brands' => $brandModel->getActiveByTenant($tenantId),
            'csrf_token' => $this->generateCsrfToken()
        ];

        $this->view('products/edit', $data);
    }

    /**
     * Update product
     */
    public function update($id) {
        $this->requireAnyRole(['tenant_admin', 'inventory_manager']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/products/edit/' . $id);
        }

        $this->validateCsrfToken();

        $tenantId = $this->getCurrentTenantId();
        $productModel = $this->model('Product');

        $product = $productModel->findOne(['id' => $id, 'tenant_id' => $tenantId]);

        if (!$product) {
            $this->setFlash('error', 'Product not found');
            $this->redirect('/products');
        }

        $data = [
            'category_id' => $_POST['category_id'] ?: null,
            'brand_id' => $_POST['brand_id'] ?: null,
            'name' => $this->sanitize($_POST['name']),
            'description' => $this->sanitize($_POST['description'] ?? ''),
            'unit_of_measure' => $this->sanitize($_POST['unit_of_measure']),
            'cost_price' => floatval($_POST['cost_price']),
            'selling_price' => floatval($_POST['selling_price']),
            'wholesale_price' => floatval($_POST['wholesale_price'] ?? 0),
            'retail_price' => floatval($_POST['retail_price'] ?? $_POST['selling_price']),
            'tax_rate' => floatval($_POST['tax_rate'] ?? 0),
            'reorder_level' => intval($_POST['reorder_level'] ?? 0),
            'max_stock_level' => intval($_POST['max_stock_level'] ?? 0) ?: null,
            'status' => $_POST['status'] ?? 'active'
        ];

        if ($productModel->update($id, $data)) {
            $this->logAudit('update', 'product', $id, 'Updated product: ' . $data['name']);
            $this->setFlash('success', 'Product updated successfully');
        } else {
            $this->setFlash('error', 'Failed to update product');
        }

        $this->redirect('/products/view/' . $id);
    }

    /**
     * Delete product
     */
    public function delete($id) {
        $this->requireAnyRole(['tenant_admin', 'inventory_manager']);

        $tenantId = $this->getCurrentTenantId();
        $productModel = $this->model('Product');

        $product = $productModel->findOne(['id' => $id, 'tenant_id' => $tenantId]);

        if (!$product) {
            $this->setFlash('error', 'Product not found');
            $this->redirect('/products');
        }

        if ($productModel->delete($id)) {
            $this->logAudit('delete', 'product', $id, 'Deleted product: ' . $product['name']);
            $this->setFlash('success', 'Product deleted successfully');
        } else {
            $this->setFlash('error', 'Failed to delete product');
        }

        $this->redirect('/products');
    }

    /**
     * Search products (AJAX)
     */
    public function search() {
        $tenantId = $this->getCurrentTenantId();
        $query = $_GET['q'] ?? '';

        $productModel = $this->model('Product');
        $products = $productModel->search($tenantId, $query, 20);

        $this->jsonResponse(['products' => $products]);
    }
}
