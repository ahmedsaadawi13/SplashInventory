<?php
// FILE: /app/controllers/DashboardController.php

/**
 * SplashInventory - Dashboard Controller
 * Displays role-based dashboards with key metrics
 */

class DashboardController extends Controller {

    /**
     * Show dashboard
     */
    public function index() {
        $this->requireAuth();

        $tenantId = $this->getCurrentTenantId();
        $role = $_SESSION['role'];

        $data = [
            'title' => 'Dashboard - ' . APP_NAME,
            'role' => $role
        ];

        if ($role === 'platform_admin') {
            $data = array_merge($data, $this->getPlatformAdminData());
        } else {
            $data = array_merge($data, $this->getTenantData($tenantId, $role));
        }

        $this->view('dashboard/index', $data);
    }

    /**
     * Get platform admin dashboard data
     */
    private function getPlatformAdminData() {
        $tenantModel = $this->model('Tenant');
        $userModel = $this->model('User');

        return [
            'total_tenants' => $tenantModel->count(),
            'active_tenants' => $tenantModel->count(['status' => 'active']),
            'total_users' => $userModel->count(),
            'recent_tenants' => $tenantModel->findAll([], 'created_at DESC', 5)
        ];
    }

    /**
     * Get tenant dashboard data
     */
    private function getTenantData($tenantId, $role) {
        $productModel = $this->model('Product');
        $supplierModel = $this->model('Supplier');
        $customerModel = $this->model('Customer');
        $warehouseModel = $this->model('Warehouse');
        $salesModel = $this->model('SalesInvoice');
        $stockModel = $this->model('StockOnHand');
        $movementModel = $this->model('StockMovement');

        $today = date('Y-m-d');
        $lastMonth = date('Y-m-d', strtotime('-30 days'));

        $data = [
            'total_products' => $productModel->count(['tenant_id' => $tenantId]),
            'total_suppliers' => $supplierModel->count(['tenant_id' => $tenantId, 'status' => 'active']),
            'total_customers' => $customerModel->count(['tenant_id' => $tenantId, 'status' => 'active']),
            'total_warehouses' => $warehouseModel->count(['tenant_id' => $tenantId, 'status' => 'active']),
            'low_stock_products' => $productModel->getLowStock($tenantId),
            'recent_movements' => $movementModel->getRecent($tenantId, 10),
            'stock_value' => $stockModel->getTotalValue($tenantId)
        ];

        $salesData = $salesModel->getSalesByDateRange($tenantId, $lastMonth, $today);
        $totalSales = 0;
        $totalTax = 0;

        foreach ($salesData as $sale) {
            $totalSales += $sale['total_sales'];
            $totalTax += $sale['total_tax'];
        }

        $data['sales_last_30_days'] = $totalSales;
        $data['tax_last_30_days'] = $totalTax;
        $data['sales_chart_data'] = $salesData;

        if (in_array($role, ['tenant_admin', 'accountant'])) {
            $data['overdue_invoices'] = $salesModel->getOverdueInvoices($tenantId);
            $data['top_customers'] = $customerModel->getTopCustomers($tenantId, 5, $lastMonth, $today);
        }

        return $data;
    }
}
