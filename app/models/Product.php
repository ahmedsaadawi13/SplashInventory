<?php
// FILE: /app/models/Product.php

/**
 * SplashInventory - Product Model
 * Manages product data and operations
 */

class Product extends Model {
    protected $table = 'products';

    /**
     * Get products by tenant with pagination
     */
    public function getByTenant($tenantId, $page = 1, $perPage = 20, $filters = []) {
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT p.*, c.name as category_name, b.name as brand_name
                FROM {$this->table} p
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN brands b ON p.brand_id = b.id
                WHERE p.tenant_id = :tenant_id";

        $params = ['tenant_id' => $tenantId];

        if (!empty($filters['search'])) {
            $sql .= " AND (p.name LIKE :search OR p.sku LIKE :search OR p.barcode LIKE :search)";
            $params['search'] = '%' . $filters['search'] . '%';
        }

        if (!empty($filters['category_id'])) {
            $sql .= " AND p.category_id = :category_id";
            $params['category_id'] = $filters['category_id'];
        }

        if (!empty($filters['brand_id'])) {
            $sql .= " AND p.brand_id = :brand_id";
            $params['brand_id'] = $filters['brand_id'];
        }

        if (!empty($filters['status'])) {
            $sql .= " AND p.status = :status";
            $params['status'] = $filters['status'];
        }

        $sql .= " ORDER BY p.name ASC LIMIT :limit OFFSET :offset";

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
     * Count products by tenant
     */
    public function countByTenant($tenantId, $filters = []) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE tenant_id = :tenant_id";
        $params = ['tenant_id' => $tenantId];

        if (!empty($filters['search'])) {
            $sql .= " AND (name LIKE :search OR sku LIKE :search OR barcode LIKE :search)";
            $params['search'] = '%' . $filters['search'] . '%';
        }

        if (!empty($filters['category_id'])) {
            $sql .= " AND category_id = :category_id";
            $params['category_id'] = $filters['category_id'];
        }

        if (!empty($filters['status'])) {
            $sql .= " AND status = :status";
            $params['status'] = $filters['status'];
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();

        return $result['total'];
    }

    /**
     * Get product by SKU
     */
    public function getBySKU($tenantId, $sku) {
        return $this->findOne(['tenant_id' => $tenantId, 'sku' => $sku]);
    }

    /**
     * Get product by barcode
     */
    public function getByBarcode($tenantId, $barcode) {
        return $this->findOne(['tenant_id' => $tenantId, 'barcode' => $barcode]);
    }

    /**
     * Get product with stock levels
     */
    public function getWithStock($productId, $tenantId) {
        $sql = "SELECT p.*,
                       SUM(s.quantity) as total_stock,
                       GROUP_CONCAT(CONCAT(w.name, ':', s.quantity) SEPARATOR '|') as stock_by_warehouse
                FROM {$this->table} p
                LEFT JOIN stock_on_hand s ON p.id = s.product_id
                LEFT JOIN warehouses w ON s.warehouse_id = w.id
                WHERE p.id = :id AND p.tenant_id = :tenant_id
                GROUP BY p.id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $productId, 'tenant_id' => $tenantId]);

        return $stmt->fetch();
    }

    /**
     * Get low stock products
     */
    public function getLowStock($tenantId) {
        $sql = "SELECT p.*, SUM(s.quantity) as total_stock
                FROM {$this->table} p
                LEFT JOIN stock_on_hand s ON p.id = s.product_id
                WHERE p.tenant_id = :tenant_id AND p.status = 'active'
                GROUP BY p.id
                HAVING total_stock <= p.reorder_level
                ORDER BY total_stock ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['tenant_id' => $tenantId]);

        return $stmt->fetchAll();
    }

    /**
     * Create product with unique SKU check
     */
    public function createProduct($data) {
        if (empty($data['sku'])) {
            $data['sku'] = generateSKU();
        }

        if (empty($data['barcode'])) {
            $data['barcode'] = generateBarcode();
        }

        return $this->insert($data);
    }

    /**
     * Search products for API/AJAX
     */
    public function search($tenantId, $query, $limit = 10) {
        $sql = "SELECT * FROM {$this->table}
                WHERE tenant_id = :tenant_id
                AND (name LIKE :query OR sku LIKE :query OR barcode LIKE :query)
                AND status = 'active'
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tenant_id', $tenantId);
        $stmt->bindValue(':query', '%' . $query . '%');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
