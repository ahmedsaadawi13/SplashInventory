<?php
// FILE: /app/models/StockOnHand.php

/**
 * SplashInventory - Stock On Hand Model
 * Manages current stock quantities per product per warehouse
 */

class StockOnHand extends Model {
    protected $table = 'stock_on_hand';

    /**
     * Get stock for product in warehouse
     */
    public function getStock($tenantId, $productId, $warehouseId) {
        return $this->findOne([
            'tenant_id' => $tenantId,
            'product_id' => $productId,
            'warehouse_id' => $warehouseId
        ]);
    }

    /**
     * Get all stock for a product across warehouses
     */
    public function getProductStock($tenantId, $productId) {
        $sql = "SELECT s.*, w.name as warehouse_name, w.code as warehouse_code
                FROM {$this->table} s
                JOIN warehouses w ON s.warehouse_id = w.id
                WHERE s.tenant_id = :tenant_id AND s.product_id = :product_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'tenant_id' => $tenantId,
            'product_id' => $productId
        ]);

        return $stmt->fetchAll();
    }

    /**
     * Update or create stock record
     */
    public function updateStock($tenantId, $productId, $warehouseId, $quantityChange, $newAverageCost = null) {
        $existing = $this->getStock($tenantId, $productId, $warehouseId);

        if ($existing) {
            $newQuantity = $existing['quantity'] + $quantityChange;

            $updateData = [
                'quantity' => max(0, $newQuantity),
                'last_movement_date' => date('Y-m-d H:i:s')
            ];

            if ($newAverageCost !== null) {
                $updateData['average_cost'] = $newAverageCost;
            }

            return $this->update($existing['id'], $updateData);
        } else {
            return $this->insert([
                'tenant_id' => $tenantId,
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
                'quantity' => max(0, $quantityChange),
                'average_cost' => $newAverageCost ?? 0,
                'last_movement_date' => date('Y-m-d H:i:s')
            ]);
        }
    }

    /**
     * Get stock valuation by warehouse
     */
    public function getValuation($tenantId, $warehouseId = null) {
        $sql = "SELECT s.*, p.name as product_name, p.sku, w.name as warehouse_name,
                       (s.quantity * s.average_cost) as valuation
                FROM {$this->table} s
                JOIN products p ON s.product_id = p.id
                JOIN warehouses w ON s.warehouse_id = w.id
                WHERE s.tenant_id = :tenant_id";

        $params = ['tenant_id' => $tenantId];

        if ($warehouseId) {
            $sql .= " AND s.warehouse_id = :warehouse_id";
            $params['warehouse_id'] = $warehouseId;
        }

        $sql .= " ORDER BY valuation DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Get total stock value
     */
    public function getTotalValue($tenantId, $warehouseId = null) {
        $sql = "SELECT SUM(quantity * average_cost) as total_value
                FROM {$this->table}
                WHERE tenant_id = :tenant_id";

        $params = ['tenant_id' => $tenantId];

        if ($warehouseId) {
            $sql .= " AND warehouse_id = :warehouse_id";
            $params['warehouse_id'] = $warehouseId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();

        return $result['total_value'] ?? 0;
    }
}
