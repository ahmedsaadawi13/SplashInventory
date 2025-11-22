<?php
// FILE: /app/controllers/WarehouseController.php

/**
 * SplashInventory - Warehouse Controller
 * Manages warehouse/branch locations
 */

class WarehouseController extends Controller {

    public function __construct() {
        $this->requireAuth();
        $this->requireAnyRole(['tenant_admin', 'inventory_manager', 'viewer']);
    }

    /**
     * List warehouses
     */
    public function index() {
        $tenantId = $this->getCurrentTenantId();
        $warehouseModel = $this->model('Warehouse');

        $warehouses = $warehouseModel->getByTenant($tenantId);

        $data = [
            'title' => 'Warehouses - ' . APP_NAME,
            'warehouses' => $warehouses
        ];

        $this->view('warehouses/index', $data);
    }

    /**
     * Show create form
     */
    public function create() {
        $this->requireAnyRole(['tenant_admin', 'inventory_manager']);

        if (!$this->checkQuota('warehouses')['allowed']) {
            $this->setFlash('error', 'Warehouse quota exceeded. Please upgrade your plan.');
            $this->redirect('/warehouses');
        }

        $data = [
            'title' => 'Create Warehouse - ' . APP_NAME,
            'csrf_token' => $this->generateCsrfToken()
        ];

        $this->view('warehouses/create', $data);
    }

    /**
     * Store new warehouse
     */
    public function store() {
        $this->requireAnyRole(['tenant_admin', 'inventory_manager']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/warehouses/create');
        }

        $this->validateCsrfToken();

        $warehouseModel = $this->model('Warehouse');

        $data = [
            'tenant_id' => $this->getCurrentTenantId(),
            'code' => $this->sanitize($_POST['code']),
            'name' => $this->sanitize($_POST['name']),
            'type' => $_POST['type'] ?? 'warehouse',
            'address' => $this->sanitize($_POST['address'] ?? ''),
            'city' => $this->sanitize($_POST['city'] ?? ''),
            'state' => $this->sanitize($_POST['state'] ?? ''),
            'country' => $this->sanitize($_POST['country'] ?? ''),
            'postal_code' => $this->sanitize($_POST['postal_code'] ?? ''),
            'phone' => $this->sanitize($_POST['phone'] ?? ''),
            'email' => $this->sanitize($_POST['email'] ?? ''),
            'manager_name' => $this->sanitize($_POST['manager_name'] ?? ''),
            'status' => 'active'
        ];

        try {
            $warehouseId = $warehouseModel->insert($data);

            $this->logAudit('create', 'warehouse', $warehouseId, 'Created warehouse: ' . $data['name']);
            $this->setFlash('success', 'Warehouse created successfully');
            $this->redirect('/warehouses');

        } catch (Exception $e) {
            $this->setFlash('error', 'Failed to create warehouse: ' . $e->getMessage());
            $this->redirect('/warehouses/create');
        }
    }

    /**
     * View warehouse
     */
    public function view($id) {
        $tenantId = $this->getCurrentTenantId();
        $warehouseModel = $this->model('Warehouse');

        $warehouse = $warehouseModel->getWithStockSummary($id, $tenantId);

        if (!$warehouse) {
            $this->setFlash('error', 'Warehouse not found');
            $this->redirect('/warehouses');
        }

        $data = [
            'title' => $warehouse['name'] . ' - Warehouses',
            'warehouse' => $warehouse
        ];

        $this->view('warehouses/view', $data);
    }
}
