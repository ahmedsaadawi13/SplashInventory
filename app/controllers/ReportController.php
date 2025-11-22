<?php
// FILE: /app/controllers/ReportController.php

/**
 * SplashInventory - Report Controller
 * Generates various inventory and financial reports
 */

class ReportController extends Controller {

    public function __construct() {
        $this->requireAuth();
        $this->requireAnyRole(['tenant_admin', 'inventory_manager', 'accountant', 'viewer']);
    }

    /**
     * Report dashboard
     */
    public function index() {
        $data = [
            'title' => 'Reports - ' . APP_NAME
        ];

        $this->view('reports/index', $data);
    }

    /**
     * Stock valuation report
     */
    public function stockValuation() {
        $tenantId = $this->getCurrentTenantId();
        $warehouseId = $_GET['warehouse_id'] ?? null;

        $stockModel = $this->model('StockOnHand');
        $warehouseModel = $this->model('Warehouse');

        $valuation = $stockModel->getValuation($tenantId, $warehouseId);
        $totalValue = array_sum(array_column($valuation, 'valuation'));

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $headers = ['Product', 'SKU', 'Warehouse', 'Quantity', 'Avg Cost', 'Valuation'];
            $rows = [];

            foreach ($valuation as $item) {
                $rows[] = [
                    $item['product_name'],
                    $item['sku'],
                    $item['warehouse_name'],
                    $item['quantity'],
                    $item['average_cost'],
                    $item['valuation']
                ];
            }

            exportToCSV('stock_valuation_' . date('Y-m-d') . '.csv', $rows, $headers);
        }

        $data = [
            'title' => 'Stock Valuation Report - ' . APP_NAME,
            'valuation' => $valuation,
            'total_value' => $totalValue,
            'warehouses' => $warehouseModel->getActiveByTenant($tenantId),
            'selected_warehouse' => $warehouseId
        ];

        $this->view('reports/stock_valuation', $data);
    }

    /**
     * VAT/Tax report
     */
    public function vatReport() {
        $tenantId = $this->getCurrentTenantId();

        $startDate = $_GET['start_date'] ?? date('Y-m-01');
        $endDate = $_GET['end_date'] ?? date('Y-m-t');

        $salesModel = $this->model('SalesInvoice');

        $sql = "SELECT
                    SUM(subtotal) as sales_subtotal,
                    SUM(tax_amount) as sales_tax,
                    SUM(total_amount) as sales_total
                FROM sales_invoices
                WHERE tenant_id = :tenant_id
                AND invoice_date BETWEEN :start_date AND :end_date";

        $stmt = $salesModel->query($sql, [
            'tenant_id' => $tenantId,
            'start_date' => $startDate,
            'end_date' => $endDate
        ]);

        $salesData = $stmt->fetch();

        $purchasesSql = "SELECT
                            SUM(subtotal) as purchase_subtotal,
                            SUM(tax_amount) as purchase_tax,
                            SUM(total_amount) as purchase_total
                        FROM supplier_invoices
                        WHERE tenant_id = :tenant_id
                        AND invoice_date BETWEEN :start_date AND :end_date";

        $stmt = $salesModel->query($purchasesSql, [
            'tenant_id' => $tenantId,
            'start_date' => $startDate,
            'end_date' => $endDate
        ]);

        $purchaseData = $stmt->fetch();

        $netVat = ($salesData['sales_tax'] ?? 0) - ($purchaseData['purchase_tax'] ?? 0);

        $data = [
            'title' => 'VAT Report - ' . APP_NAME,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'sales' => $salesData,
            'purchases' => $purchaseData,
            'net_vat' => $netVat
        ];

        $this->view('reports/vat_report', $data);
    }

    /**
     * Sales report
     */
    public function salesReport() {
        $tenantId = $this->getCurrentTenantId();

        $startDate = $_GET['start_date'] ?? date('Y-m-01');
        $endDate = $_GET['end_date'] ?? date('Y-m-t');

        $salesModel = $this->model('SalesInvoice');
        $salesData = $salesModel->getSalesByDateRange($tenantId, $startDate, $endDate);

        $totalSales = array_sum(array_column($salesData, 'total_sales'));
        $totalInvoices = array_sum(array_column($salesData, 'invoice_count'));

        $data = [
            'title' => 'Sales Report - ' . APP_NAME,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'sales_data' => $salesData,
            'total_sales' => $totalSales,
            'total_invoices' => $totalInvoices
        ];

        $this->view('reports/sales_report', $data);
    }

    /**
     * Low stock report
     */
    public function lowStock() {
        $tenantId = $this->getCurrentTenantId();
        $productModel = $this->model('Product');

        $lowStockProducts = $productModel->getLowStock($tenantId);

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $headers = ['SKU', 'Product', 'Total Stock', 'Reorder Level', 'Status'];
            $rows = [];

            foreach ($lowStockProducts as $product) {
                $rows[] = [
                    $product['sku'],
                    $product['name'],
                    $product['total_stock'] ?? 0,
                    $product['reorder_level'],
                    $product['total_stock'] <= 0 ? 'Out of Stock' : 'Low Stock'
                ];
            }

            exportToCSV('low_stock_' . date('Y-m-d') . '.csv', $rows, $headers);
        }

        $data = [
            'title' => 'Low Stock Report - ' . APP_NAME,
            'products' => $lowStockProducts
        ];

        $this->view('reports/low_stock', $data);
    }
}
