<?php
// FILE: /app/models/SalesInvoice.php

/**
 * SplashInventory - Sales Invoice Model
 * Manages sales invoices and creates stock movements
 */

class SalesInvoice extends Model {
    protected $table = 'sales_invoices';

    /**
     * Get sales invoices by tenant with pagination
     */
    public function getByTenant($tenantId, $page = 1, $perPage = 20, $filters = []) {
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT si.*, c.name as customer_name, w.name as warehouse_name,
                       u.first_name, u.last_name
                FROM {$this->table} si
                JOIN customers c ON si.customer_id = c.id
                JOIN warehouses w ON si.warehouse_id = w.id
                LEFT JOIN users u ON si.created_by = u.id
                WHERE si.tenant_id = :tenant_id";

        $params = ['tenant_id' => $tenantId];

        if (!empty($filters['payment_status'])) {
            $sql .= " AND si.payment_status = :payment_status";
            $params['payment_status'] = $filters['payment_status'];
        }

        if (!empty($filters['customer_id'])) {
            $sql .= " AND si.customer_id = :customer_id";
            $params['customer_id'] = $filters['customer_id'];
        }

        $sql .= " ORDER BY si.created_at DESC LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get invoice with items
     */
    public function getWithItems($id, $tenantId) {
        $invoice = $this->query(
            "SELECT si.*, c.name as customer_name, c.email as customer_email,
                    c.address, c.city, c.state, c.postal_code,
                    w.name as warehouse_name
             FROM {$this->table} si
             JOIN customers c ON si.customer_id = c.id
             JOIN warehouses w ON si.warehouse_id = w.id
             WHERE si.id = :id AND si.tenant_id = :tenant_id",
            ['id' => $id, 'tenant_id' => $tenantId]
        )->fetch();

        if ($invoice) {
            $invoice['items'] = $this->query(
                "SELECT sii.*, p.name as product_name, p.sku
                 FROM sales_invoice_items sii
                 JOIN products p ON sii.product_id = p.id
                 WHERE sii.invoice_id = :invoice_id",
                ['invoice_id' => $id]
            )->fetchAll();
        }

        return $invoice;
    }

    /**
     * Create invoice with items and stock movements
     */
    public function createWithItems($invoiceData, $items) {
        $this->beginTransaction();

        try {
            $invoiceData['invoice_number'] = generateInvoiceNumber('INV', $invoiceData['tenant_id']);

            $invoiceId = $this->insert($invoiceData);

            $stockMovement = new StockMovement();

            foreach ($items as $item) {
                $item['invoice_id'] = $invoiceId;

                $this->query(
                    "INSERT INTO sales_invoice_items (invoice_id, product_id, quantity, unit_price,
                     discount_percent, discount_amount, tax_rate, tax_amount, total_amount)
                     VALUES (:invoice_id, :product_id, :quantity, :unit_price, :discount_percent,
                     :discount_amount, :tax_rate, :tax_amount, :total_amount)",
                    $item
                );

                $stockMovement->createMovement([
                    'tenant_id' => $invoiceData['tenant_id'],
                    'product_id' => $item['product_id'],
                    'warehouse_id' => $invoiceData['warehouse_id'],
                    'movement_type' => 'sales_issue',
                    'reference_type' => 'sales_invoice',
                    'reference_id' => $invoiceId,
                    'reference_number' => $invoiceData['invoice_number'],
                    'quantity' => $item['quantity'],
                    'unit_cost' => 0,
                    'movement_date' => $invoiceData['invoice_date'],
                    'created_by' => $invoiceData['created_by'] ?? null
                ]);
            }

            $this->commit();
            return $invoiceId;

        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }

    /**
     * Update payment status
     */
    public function updatePaymentStatus($id) {
        $invoice = $this->findById($id);

        if ($invoice['paid_amount'] >= $invoice['total_amount']) {
            $status = 'paid';
        } elseif ($invoice['paid_amount'] > 0) {
            $status = 'partial';
        } else {
            $status = 'unpaid';
        }

        return $this->update($id, ['payment_status' => $status]);
    }

    /**
     * Record payment
     */
    public function recordPayment($id, $amount) {
        $sql = "UPDATE {$this->table}
                SET paid_amount = paid_amount + :amount
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute(['amount' => $amount, 'id' => $id]);

        if ($result) {
            $this->updatePaymentStatus($id);
        }

        return $result;
    }

    /**
     * Get sales by date range
     */
    public function getSalesByDateRange($tenantId, $startDate, $endDate) {
        $sql = "SELECT DATE(invoice_date) as date,
                       COUNT(*) as invoice_count,
                       SUM(total_amount) as total_sales,
                       SUM(tax_amount) as total_tax
                FROM {$this->table}
                WHERE tenant_id = :tenant_id
                AND invoice_date BETWEEN :start_date AND :end_date
                GROUP BY DATE(invoice_date)
                ORDER BY date ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'tenant_id' => $tenantId,
            'start_date' => $startDate,
            'end_date' => $endDate
        ]);

        return $stmt->fetchAll();
    }

    /**
     * Get overdue invoices
     */
    public function getOverdueInvoices($tenantId) {
        $sql = "SELECT si.*, c.name as customer_name
                FROM {$this->table} si
                JOIN customers c ON si.customer_id = c.id
                WHERE si.tenant_id = :tenant_id
                AND si.payment_status != 'paid'
                AND si.due_date < CURDATE()
                ORDER BY si.due_date ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['tenant_id' => $tenantId]);

        return $stmt->fetchAll();
    }
}
