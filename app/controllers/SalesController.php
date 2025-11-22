<?php
// FILE: /app/controllers/SalesController.php

/**
 * SplashInventory - Sales Controller
 * Manages sales invoices and POS transactions
 */

class SalesController extends Controller {

    public function __construct() {
        $this->requireAuth();
        $this->requireAnyRole(['tenant_admin', 'sales_clerk', 'accountant', 'viewer']);
    }

    /**
     * List sales invoices
     */
    public function index() {
        $tenantId = $this->getCurrentTenantId();
        $salesModel = $this->model('SalesInvoice');

        $page = $_GET['page'] ?? 1;
        $status = $_GET['payment_status'] ?? '';

        $filters = array_filter(['payment_status' => $status]);

        $invoices = $salesModel->getByTenant($tenantId, $page, ITEMS_PER_PAGE, $filters);

        $data = [
            'title' => 'Sales Invoices - ' . APP_NAME,
            'invoices' => $invoices,
            'filters' => $filters
        ];

        $this->view('sales/index', $data);
    }

    /**
     * Show create invoice form
     */
    public function create() {
        $this->requireAnyRole(['tenant_admin', 'sales_clerk']);

        $tenantId = $this->getCurrentTenantId();
        $customerModel = $this->model('Customer');
        $warehouseModel = $this->model('Warehouse');

        $data = [
            'title' => 'Create Sales Invoice - ' . APP_NAME,
            'customers' => $customerModel->getActiveByTenant($tenantId),
            'warehouses' => $warehouseModel->getActiveByTenant($tenantId),
            'csrf_token' => $this->generateCsrfToken()
        ];

        $this->view('sales/create', $data);
    }

    /**
     * Store new invoice
     */
    public function store() {
        $this->requireAnyRole(['tenant_admin', 'sales_clerk']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/sales/create');
        }

        $this->validateCsrfToken();

        $tenantId = $this->getCurrentTenantId();

        $invoiceData = [
            'tenant_id' => $tenantId,
            'customer_id' => intval($_POST['customer_id']),
            'warehouse_id' => intval($_POST['warehouse_id']),
            'invoice_date' => $_POST['invoice_date'],
            'due_date' => $_POST['due_date'],
            'subtotal' => floatval($_POST['subtotal']),
            'discount_amount' => floatval($_POST['discount_amount'] ?? 0),
            'tax_amount' => floatval($_POST['tax_amount']),
            'total_amount' => floatval($_POST['total_amount']),
            'notes' => $this->sanitize($_POST['notes'] ?? ''),
            'created_by' => $_SESSION['user_id']
        ];

        $items = [];
        if (isset($_POST['items']) && is_array($_POST['items'])) {
            foreach ($_POST['items'] as $item) {
                $items[] = [
                    'product_id' => intval($item['product_id']),
                    'quantity' => floatval($item['quantity']),
                    'unit_price' => floatval($item['unit_price']),
                    'discount_percent' => floatval($item['discount_percent'] ?? 0),
                    'discount_amount' => floatval($item['discount_amount'] ?? 0),
                    'tax_rate' => floatval($item['tax_rate'] ?? 0),
                    'tax_amount' => floatval($item['tax_amount'] ?? 0),
                    'total_amount' => floatval($item['total_amount'])
                ];
            }
        }

        try {
            $salesModel = $this->model('SalesInvoice');
            $invoiceId = $salesModel->createWithItems($invoiceData, $items);

            $this->logAudit('create', 'sales_invoice', $invoiceId, 'Created sales invoice');

            $this->setFlash('success', 'Sales invoice created successfully');
            $this->redirect('/sales/view/' . $invoiceId);

        } catch (Exception $e) {
            $this->setFlash('error', 'Failed to create invoice: ' . $e->getMessage());
            $this->redirect('/sales/create');
        }
    }

    /**
     * View invoice
     */
    public function view($id) {
        $tenantId = $this->getCurrentTenantId();
        $salesModel = $this->model('SalesInvoice');

        $invoice = $salesModel->getWithItems($id, $tenantId);

        if (!$invoice) {
            $this->setFlash('error', 'Invoice not found');
            $this->redirect('/sales');
        }

        $data = [
            'title' => 'Invoice ' . $invoice['invoice_number'],
            'invoice' => $invoice
        ];

        $this->view('sales/view', $data);
    }

    /**
     * Print invoice
     */
    public function print($id) {
        $tenantId = $this->getCurrentTenantId();
        $salesModel = $this->model('SalesInvoice');

        $invoice = $salesModel->getWithItems($id, $tenantId);

        if (!$invoice) {
            $this->setFlash('error', 'Invoice not found');
            $this->redirect('/sales');
        }

        $tenantModel = $this->model('Tenant');
        $tenant = $tenantModel->findById($tenantId);

        $data = [
            'invoice' => $invoice,
            'tenant' => $tenant
        ];

        $this->view('sales/print', $data);
    }

    /**
     * POS interface
     */
    public function pos() {
        $this->requireAnyRole(['tenant_admin', 'sales_clerk']);

        $tenantId = $this->getCurrentTenantId();
        $warehouseModel = $this->model('Warehouse');
        $customerModel = $this->model('Customer');

        $data = [
            'title' => 'POS - ' . APP_NAME,
            'warehouses' => $warehouseModel->getActiveByTenant($tenantId),
            'walk_in_customer' => $customerModel->getByCode($tenantId, 'CUST-004'),
            'csrf_token' => $this->generateCsrfToken()
        ];

        $this->view('sales/pos', $data);
    }
}
