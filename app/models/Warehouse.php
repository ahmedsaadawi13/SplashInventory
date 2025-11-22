<?php
// FILE: /app/models/Warehouse.php

/**
 * SplashInventory - Warehouse Model
 * Manages warehouse/branch locations
 */

class Warehouse extends Model {
    protected $table = 'warehouses';

    /**
     * Get warehouses by tenant
     */
    public function getByTenant($tenantId) {
        return $this->findAll(['tenant_id' => $tenantId], 'name ASC');
    }

    /**
     * Get active warehouses by tenant
     */
    public function getActiveByTenant($tenantId) {
        return $this->findAll([
            'tenant_id' => $tenantId,
            'status' => 'active'
        ], 'name ASC');
    }

    /**
     * Get warehouse by code
     */
    public function getByCode($tenantId, $code) {
        return $this->findOne([
            'tenant_id' => $tenantId,
            'code' => $code
        ]);
    }

    /**
     * Get warehouse with stock summary
     */
    public function getWithStockSummary($warehouseId, $tenantId) {
        $sql = "SELECT w.*,
                       COUNT(DISTINCT s.product_id) as total_products,
                       SUM(s.quantity) as total_quantity,
                       SUM(s.quantity * s.average_cost) as total_value
                FROM {$this->table} w
                LEFT JOIN stock_on_hand s ON w.id = s.warehouse_id
                WHERE w.id = :id AND w.tenant_id = :tenant_id
                GROUP BY w.id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $warehouseId, 'tenant_id' => $tenantId]);

        return $stmt->fetch();
    }
}
