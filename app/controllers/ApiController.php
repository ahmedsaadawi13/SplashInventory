<?php
// FILE: /app/controllers/ApiController.php

/**
 * SplashInventory - API Controller
 * Handles external API requests for stock and product data
 */

class ApiController extends Controller {

    private $tenant;

    /**
     * Authenticate API request
     */
    private function authenticateApi() {
        $apiKey = $_SERVER['HTTP_X_API_KEY'] ?? null;

        if (!$apiKey) {
            $this->jsonResponse(['error' => 'API key required'], 401);
        }

        $tenantModel = $this->model('Tenant');
        $tenant = $tenantModel->getByApiKey($apiKey);

        if (!$tenant || $tenant['status'] !== 'active') {
            $this->jsonResponse(['error' => 'Invalid or inactive API key'], 401);
        }

        $this->tenant = $tenant;
        return true;
    }

    /**
     * Stock movement API endpoint
     * POST /api/stock-movement
     */
    public function stockMovement() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['error' => 'Method not allowed'], 405);
        }

        $this->authenticateApi();

        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input) {
            $this->jsonResponse(['error' => 'Invalid JSON'], 400);
        }

        $required = ['movement_type', 'warehouse_code', 'items'];
        foreach ($required as $field) {
            if (!isset($input[$field])) {
                $this->jsonResponse(['error' => "Field {$field} is required"], 400);
            }
        }

        $warehouseModel = $this->model('Warehouse');
        $warehouse = $warehouseModel->getByCode($this->tenant['id'], $input['warehouse_code']);

        if (!$warehouse) {
            $this->jsonResponse(['error' => 'Warehouse not found'], 404);
        }

        try {
            $stockMovement = $this->model('StockMovement');
            $productModel = $this->model('Product');

            $totalItems = 0;
            $totalQuantity = 0;
            $movements = [];

            foreach ($input['items'] as $item) {
                $product = null;

                if (isset($item['sku'])) {
                    $product = $productModel->getBySKU($this->tenant['id'], $item['sku']);
                } elseif (isset($item['barcode'])) {
                    $product = $productModel->getByBarcode($this->tenant['id'], $item['barcode']);
                }

                if (!$product) {
                    $this->jsonResponse([
                        'error' => 'Product not found',
                        'sku_or_barcode' => $item['sku'] ?? $item['barcode']
                    ], 404);
                }

                $movementData = [
                    'tenant_id' => $this->tenant['id'],
                    'product_id' => $product['id'],
                    'warehouse_id' => $warehouse['id'],
                    'movement_type' => $input['movement_type'],
                    'reference_type' => 'api',
                    'reference_number' => $input['reference_number'] ?? 'API-' . time(),
                    'quantity' => floatval($item['quantity']),
                    'unit_cost' => floatval($item['unit_cost'] ?? 0),
                    'movement_date' => $input['movement_date'] ?? date('Y-m-d'),
                    'notes' => $input['notes'] ?? 'Created via API'
                ];

                $movementId = $stockMovement->createMovement($movementData);
                $movements[] = $movementId;

                $totalItems++;
                $totalQuantity += $movementData['quantity'];
            }

            $this->jsonResponse([
                'status' => 'success',
                'message' => 'Stock movements created',
                'summary' => [
                    'total_items' => $totalItems,
                    'total_quantity' => $totalQuantity,
                    'movement_ids' => $movements
                ]
            ], 201);

        } catch (Exception $e) {
            $this->jsonResponse(['error' => 'Failed to create movements: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Products and stock info API endpoint
     * GET /api/products
     */
    public function products() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            $this->jsonResponse(['error' => 'Method not allowed'], 405);
        }

        $this->authenticateApi();

        $productModel = $this->model('Product');
        $stockModel = $this->model('StockOnHand');

        $sku = $_GET['sku'] ?? null;
        $barcode = $_GET['barcode'] ?? null;
        $page = intval($_GET['page'] ?? 1);
        $perPage = min(intval($_GET['per_page'] ?? 20), 100);

        if ($sku) {
            $product = $productModel->getBySKU($this->tenant['id'], $sku);

            if (!$product) {
                $this->jsonResponse(['error' => 'Product not found'], 404);
            }

            $stock = $stockModel->getProductStock($this->tenant['id'], $product['id']);
            $product['stock_by_warehouse'] = $stock;
            $product['total_stock'] = array_sum(array_column($stock, 'quantity'));

            $this->jsonResponse(['product' => $product]);

        } elseif ($barcode) {
            $product = $productModel->getByBarcode($this->tenant['id'], $barcode);

            if (!$product) {
                $this->jsonResponse(['error' => 'Product not found'], 404);
            }

            $stock = $stockModel->getProductStock($this->tenant['id'], $product['id']);
            $product['stock_by_warehouse'] = $stock;
            $product['total_stock'] = array_sum(array_column($stock, 'quantity'));

            $this->jsonResponse(['product' => $product]);

        } else {
            $filters = [];

            if (isset($_GET['category_id'])) {
                $filters['category_id'] = intval($_GET['category_id']);
            }

            if (isset($_GET['in_stock_only']) && $_GET['in_stock_only'] === 'true') {
                $filters['status'] = 'active';
            }

            $products = $productModel->getByTenant($this->tenant['id'], $page, $perPage, $filters);
            $total = $productModel->countByTenant($this->tenant['id'], $filters);

            foreach ($products as &$product) {
                $stock = $stockModel->getProductStock($this->tenant['id'], $product['id']);
                $product['stock_by_warehouse'] = $stock;
                $product['total_stock'] = array_sum(array_column($stock, 'quantity'));
            }

            $this->jsonResponse([
                'products' => $products,
                'pagination' => [
                    'page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'total_pages' => ceil($total / $perPage)
                ]
            ]);
        }
    }

    /**
     * API documentation
     */
    public function index() {
        $this->jsonResponse([
            'name' => 'SplashInventory API',
            'version' => '1.0',
            'endpoints' => [
                [
                    'method' => 'POST',
                    'path' => '/api/stock-movement',
                    'description' => 'Create stock movements',
                    'authentication' => 'X-API-KEY header'
                ],
                [
                    'method' => 'GET',
                    'path' => '/api/products',
                    'description' => 'Get products and stock information',
                    'authentication' => 'X-API-KEY header'
                ]
            ]
        ]);
    }
}
