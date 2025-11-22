<?php
// FILE: /app/models/Tenant.php

/**
 * SplashInventory - Tenant Model
 * Manages tenant (company) data and operations
 */

class Tenant extends Model {
    protected $table = 'tenants';

    /**
     * Get tenant by slug
     */
    public function getBySlug($slug) {
        return $this->findOne(['slug' => $slug]);
    }

    /**
     * Get tenant by API key
     */
    public function getByApiKey($apiKey) {
        return $this->findOne(['api_key' => $apiKey]);
    }

    /**
     * Create new tenant
     */
    public function create($data) {
        $data['slug'] = $this->generateSlug($data['name']);
        $data['api_key'] = bin2hex(random_bytes(32));
        $data['created_at'] = date('Y-m-d H:i:s');

        return $this->insert($data);
    }

    /**
     * Generate unique slug
     */
    private function generateSlug($name) {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));

        $original = $slug;
        $counter = 1;

        while ($this->getBySlug($slug)) {
            $slug = $original . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Get active tenants
     */
    public function getActive() {
        return $this->findAll(['status' => 'active']);
    }

    /**
     * Update tenant settings
     */
    public function updateSettings($id, $data) {
        return $this->update($id, $data);
    }

    /**
     * Regenerate API key
     */
    public function regenerateApiKey($id) {
        $apiKey = bin2hex(random_bytes(32));
        return $this->update($id, ['api_key' => $apiKey]);
    }
}
