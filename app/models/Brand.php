<?php
// FILE: /app/models/Brand.php

/**
 * SplashInventory - Brand Model
 * Manages product brands
 */

class Brand extends Model {
    protected $table = 'brands';

    /**
     * Get brands by tenant
     */
    public function getByTenant($tenantId) {
        return $this->findAll(['tenant_id' => $tenantId], 'name ASC');
    }

    /**
     * Get active brands by tenant
     */
    public function getActiveByTenant($tenantId) {
        return $this->findAll([
            'tenant_id' => $tenantId,
            'status' => 'active'
        ], 'name ASC');
    }
}
