<?php
// FILE: /app/models/Supplier.php

/**
 * SplashInventory - Supplier Model
 * Manages supplier data and balances
 */

class Supplier extends Model {
    protected $table = 'suppliers';

    /**
     * Get suppliers by tenant with pagination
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
     * Get active suppliers by tenant
     */
    public function getActiveByTenant($tenantId) {
        return $this->findAll([
            'tenant_id' => $tenantId,
            'status' => 'active'
        ], 'name ASC');
    }

    /**
     * Get supplier by code
     */
    public function getByCode($tenantId, $code) {
        return $this->findOne([
            'tenant_id' => $tenantId,
            'code' => $code
        ]);
    }

    /**
     * Update supplier balance
     */
    public function updateBalance($supplierId, $amount) {
        $sql = "UPDATE {$this->table}
                SET current_balance = current_balance + :amount
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'amount' => $amount,
            'id' => $supplierId
        ]);
    }

    /**
     * Get suppliers with outstanding balances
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
}
