<?php
// FILE: /app/models/PurchaseOrder.php

/**
 * SplashInventory - Purchase Order Model
 * Manages purchase orders and their items
 */

class PurchaseOrder extends Model {
    protected $table = 'purchase_orders';

    /**
     * Get purchase orders by tenant with pagination
     */
    public function getByTenant($tenantId, $page = 1, $perPage = 20, $filters = []) {
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT po.*, s.name as supplier_name, w.name as warehouse_name,
                       u.first_name, u.last_name
                FROM {$this->table} po
                JOIN suppliers s ON po.supplier_id = s.id
                JOIN warehouses w ON po.warehouse_id = w.id
                LEFT JOIN users u ON po.created_by = u.id
                WHERE po.tenant_id = :tenant_id";

        $params = ['tenant_id' => $tenantId];

        if (!empty($filters['status'])) {
            $sql .= " AND po.status = :status";
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['supplier_id'])) {
            $sql .= " AND po.supplier_id = :supplier_id";
            $params['supplier_id'] = $filters['supplier_id'];
        }

        $sql .= " ORDER BY po.created_at DESC LIMIT :limit OFFSET :offset";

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
     * Get PO with items
     */
    public function getWithItems($id, $tenantId) {
        $po = $this->query(
            "SELECT po.*, s.name as supplier_name, s.email as supplier_email,
                    w.name as warehouse_name
             FROM {$this->table} po
             JOIN suppliers s ON po.supplier_id = s.id
             JOIN warehouses w ON po.warehouse_id = w.id
             WHERE po.id = :id AND po.tenant_id = :tenant_id",
            ['id' => $id, 'tenant_id' => $tenantId]
        )->fetch();

        if ($po) {
            $po['items'] = $this->query(
                "SELECT poi.*, p.name as product_name, p.sku
                 FROM purchase_order_items poi
                 JOIN products p ON poi.product_id = p.id
                 WHERE poi.po_id = :po_id",
                ['po_id' => $id]
            )->fetchAll();
        }

        return $po;
    }

    /**
     * Create PO with items
     */
    public function createWithItems($poData, $items) {
        $this->beginTransaction();

        try {
            $poData['po_number'] = generateDocumentNumber('purchase_order', $poData['tenant_id']);

            $poId = $this->insert($poData);

            foreach ($items as $item) {
                $item['po_id'] = $poId;
                $this->query(
                    "INSERT INTO purchase_order_items (po_id, product_id, quantity, unit_price, discount_percent,
                     discount_amount, tax_rate, tax_amount, total_amount)
                     VALUES (:po_id, :product_id, :quantity, :unit_price, :discount_percent, :discount_amount,
                     :tax_rate, :tax_amount, :total_amount)",
                    $item
                );
            }

            $this->commit();
            return $poId;

        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }

    /**
     * Update PO status
     */
    public function updateStatus($id, $status) {
        return $this->update($id, ['status' => $status]);
    }
}
