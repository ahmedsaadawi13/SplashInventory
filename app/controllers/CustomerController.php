<?php
// FILE: /app/controllers/CustomerController.php

/**
 * SplashInventory - Customer Controller
 * Manages customer data
 */

class CustomerController extends Controller {

    public function __construct() {
        $this->requireAuth();
        $this->requireAnyRole(['tenant_admin', 'sales_clerk', 'accountant', 'viewer']);
    }

    /**
     * List customers
     */
    public function index() {
        $tenantId = $this->getCurrentTenantId();
        $customerModel = $this->model('Customer');

        $page = $_GET['page'] ?? 1;
        $search = $_GET['search'] ?? '';

        $filters = array_filter(['search' => $search]);

        $customers = $customerModel->getByTenant($tenantId, $page, ITEMS_PER_PAGE, $filters);

        $data = [
            'title' => 'Customers - ' . APP_NAME,
            'customers' => $customers,
            'filters' => $filters
        ];

        $this->view('customers/index', $data);
    }

    /**
     * Show create form
     */
    public function create() {
        $this->requireAnyRole(['tenant_admin', 'sales_clerk']);

        $data = [
            'title' => 'Create Customer - ' . APP_NAME,
            'csrf_token' => $this->generateCsrfToken()
        ];

        $this->view('customers/create', $data);
    }

    /**
     * Store new customer
     */
    public function store() {
        $this->requireAnyRole(['tenant_admin', 'sales_clerk']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/customers/create');
        }

        $this->validateCsrfToken();

        $customerModel = $this->model('Customer');

        $code = $_POST['code'] ?? 'CUST-' . strtoupper(substr(uniqid(), -6));

        $data = [
            'tenant_id' => $this->getCurrentTenantId(),
            'code' => $code,
            'name' => $this->sanitize($_POST['name']),
            'contact_person' => $this->sanitize($_POST['contact_person'] ?? ''),
            'email' => $this->sanitize($_POST['email'] ?? ''),
            'phone' => $this->sanitize($_POST['phone'] ?? ''),
            'mobile' => $this->sanitize($_POST['mobile'] ?? ''),
            'address' => $this->sanitize($_POST['address'] ?? ''),
            'city' => $this->sanitize($_POST['city'] ?? ''),
            'state' => $this->sanitize($_POST['state'] ?? ''),
            'country' => $this->sanitize($_POST['country'] ?? ''),
            'postal_code' => $this->sanitize($_POST['postal_code'] ?? ''),
            'tax_number' => $this->sanitize($_POST['tax_number'] ?? ''),
            'payment_terms' => $this->sanitize($_POST['payment_terms'] ?? ''),
            'credit_limit' => floatval($_POST['credit_limit'] ?? 0),
            'status' => 'active'
        ];

        try {
            $customerId = $customerModel->insert($data);

            $this->logAudit('create', 'customer', $customerId, 'Created customer: ' . $data['name']);
            $this->setFlash('success', 'Customer created successfully');
            $this->redirect('/customers');

        } catch (Exception $e) {
            $this->setFlash('error', 'Failed to create customer: ' . $e->getMessage());
            $this->redirect('/customers/create');
        }
    }
}
