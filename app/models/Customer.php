<?php
// FILE: /app/models/Customer.php

/**
 * SplashInventory - Customer Model
 * Manages customer data and balances
 */

class Customer extends Model {
    protected $table = 'customers';

    /**
     * Get customers by tenant with pagination
     */
    public function getByTenant($tenantId, $page = 1, $perPage = 20, $filters = []) {
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT * FROM {$this->table} WHERE tenant_id = :tenant_id";
        $params = ['tenant_id' => $tenantId];

        if (!empty($filters['search'])) {
            $sql .= " AND (name LIKE :search OR code LIKE :search OR email LIKE :search)";
            $params['search'] = '%' . $filters['search'] . '%';
        }

        if (!empty($filters['status'])) {
            $sql .= " AND status = :status";
            $params['status'] = $filters['status'];
        }

        $sql .= " ORDER BY name ASC LIMIT :limit OFFSET :offset";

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
     * Get active customers by tenant
     */
    public function getActiveByTenant($tenantId) {
        return $this->findAll([
            'tenant_id' => $tenantId,
            'status' => 'active'
        ], 'name ASC');
    }

    /**
     * Get customer by code
     */
    public function getByCode($tenantId, $code) {
        return $this->findOne([
            'tenant_id' => $tenantId,
            'code' => $code
        ]);
    }

    /**
     * Update customer balance
     */
    public function updateBalance($customerId, $amount) {
        $sql = "UPDATE {$this->table}
                SET current_balance = current_balance + :amount
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'amount' => $amount,
            'id' => $customerId
        ]);
    }

    /**
     * Get customers with outstanding balances
     */
    public function getWithOutstandingBalances($tenantId) {
        $sql = "SELECT * FROM {$this->table}
                WHERE tenant_id = :tenant_id
                AND current_balance > 0
                ORDER BY current_balance DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['tenant_id' => $tenantId]);

        return $stmt->fetchAll();
    }

    /**
     * Get top customers by sales
     */
    public function getTopCustomers($tenantId, $limit = 10, $startDate = null, $endDate = null) {
        $sql = "SELECT c.*, SUM(si.total_amount) as total_sales, COUNT(si.id) as invoice_count
                FROM {$this->table} c
                JOIN sales_invoices si ON c.id = si.customer_id
                WHERE c.tenant_id = :tenant_id";

        $params = ['tenant_id' => $tenantId];

        if ($startDate && $endDate) {
            $sql .= " AND si.invoice_date BETWEEN :start_date AND :end_date";
            $params['start_date'] = $startDate;
            $params['end_date'] = $endDate;
        }

        $sql .= " GROUP BY c.id ORDER BY total_sales DESC LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
