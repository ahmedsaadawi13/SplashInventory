<?php
// FILE: /app/models/StockMovement.php

/**
 * SplashInventory - Stock Movement Model
 * Tracks all stock movements (in/out)
 */

class StockMovement extends Model {
    protected $table = 'stock_movements';

    /**
     * Create stock movement and update stock on hand
     */
    public function createMovement($data) {
        $this->beginTransaction();

        try {
            $movementId = $this->insert($data);

            $stockModel = new StockOnHand();
            $currentStock = $stockModel->getStock(
                $data['tenant_id'],
                $data['product_id'],
                $data['warehouse_id']
            );

            $quantityChange = $this->getQuantityChange($data['movement_type'], $data['quantity']);

            if ($currentStock) {
                $newAverageCost = $this->calculateNewAverageCost(
                    $currentStock,
                    $data['movement_type'],
                    $data['quantity'],
                    $data['unit_cost']
                );
            } else {
                $newAverageCost = $data['unit_cost'];
            }

            $stockModel->updateStock(
                $data['tenant_id'],
                $data['product_id'],
                $data['warehouse_id'],
                $quantityChange,
                $newAverageCost
            );

            $this->commit();
            return $movementId;

        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }

    /**
     * Get quantity change based on movement type
     */
    private function getQuantityChange($movementType, $quantity) {
        $increaseTypes = [
            'initial_balance',
            'purchase_receive',
            'sales_return',
            'adjustment_increase',
            'transfer_in'
        ];

        return in_array($movementType, $increaseTypes) ? $quantity : -$quantity;
    }

    /**
     * Calculate new average cost using moving average method
     */
    private function calculateNewAverageCost($currentStock, $movementType, $quantity, $unitCost) {
        $increaseTypes = ['purchase_receive', 'initial_balance'];

        if (!in_array($movementType, $increaseTypes)) {
            return $currentStock['average_cost'];
        }

        return calculateMovingAverageCost(
            $currentStock['quantity'],
            $currentStock['average_cost'],
            $quantity,
            $unitCost
        );
    }

    /**
     * Get movements by product
     */
    public function getByProduct($tenantId, $productId, $warehouseId = null, $limit = 100) {
        $sql = "SELECT m.*, p.name as product_name, p.sku, w.name as warehouse_name,
                       u.first_name, u.last_name
                FROM {$this->table} m
                JOIN products p ON m.product_id = p.id
                JOIN warehouses w ON m.warehouse_id = w.id
                LEFT JOIN users u ON m.created_by = u.id
                WHERE m.tenant_id = :tenant_id AND m.product_id = :product_id";

        $params = [
            'tenant_id' => $tenantId,
            'product_id' => $productId
        ];

        if ($warehouseId) {
            $sql .= " AND m.warehouse_id = :warehouse_id";
            $params['warehouse_id'] = $warehouseId;
        }

        $sql .= " ORDER BY m.movement_date DESC, m.created_at DESC LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get recent movements
     */
    public function getRecent($tenantId, $limit = 50) {
        $sql = "SELECT m.*, p.name as product_name, p.sku, w.name as warehouse_name
                FROM {$this->table} m
                JOIN products p ON m.product_id = p.id
                JOIN warehouses w ON m.warehouse_id = w.id
                WHERE m.tenant_id = :tenant_id
                ORDER BY m.created_at DESC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tenant_id', $tenantId);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get movements by date range
     */
    public function getByDateRange($tenantId, $startDate, $endDate, $filters = []) {
        $sql = "SELECT m.*, p.name as product_name, p.sku, w.name as warehouse_name
                FROM {$this->table} m
                JOIN products p ON m.product_id = p.id
                JOIN warehouses w ON m.warehouse_id = w.id
                WHERE m.tenant_id = :tenant_id
                AND m.movement_date BETWEEN :start_date AND :end_date";

        $params = [
            'tenant_id' => $tenantId,
            'start_date' => $startDate,
            'end_date' => $endDate
        ];

        if (!empty($filters['warehouse_id'])) {
            $sql .= " AND m.warehouse_id = :warehouse_id";
            $params['warehouse_id'] = $filters['warehouse_id'];
        }

        if (!empty($filters['movement_type'])) {
            $sql .= " AND m.movement_type = :movement_type";
            $params['movement_type'] = $filters['movement_type'];
        }

        $sql .= " ORDER BY m.movement_date DESC, m.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }
}
