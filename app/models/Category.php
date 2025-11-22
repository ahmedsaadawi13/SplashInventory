<?php
// FILE: /app/models/Category.php

/**
 * SplashInventory - Category Model
 * Manages product categories
 */

class Category extends Model {
    protected $table = 'categories';

    /**
     * Get categories by tenant
     */
    public function getByTenant($tenantId) {
        return $this->findAll(['tenant_id' => $tenantId], 'name ASC');
    }

    /**
     * Get active categories by tenant
     */
    public function getActiveByTenant($tenantId) {
        return $this->findAll(['tenant_id' => $tenantId, 'status' => 'active'], 'name ASC');
    }

    /**
     * Get category tree (hierarchical)
     */
    public function getCategoryTree($tenantId) {
        $sql = "SELECT c.*, parent.name as parent_name
                FROM {$this->table} c
                LEFT JOIN {$this->table} parent ON c.parent_id = parent.id
                WHERE c.tenant_id = :tenant_id
                ORDER BY parent.name, c.name";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['tenant_id' => $tenantId]);

        return $stmt->fetchAll();
    }

    /**
     * Get parent categories
     */
    public function getParentCategories($tenantId) {
        return $this->findAll([
            'tenant_id' => $tenantId,
            'parent_id' => null
        ], 'name ASC');
    }
}
