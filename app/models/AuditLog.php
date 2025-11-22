<?php
// FILE: /app/models/AuditLog.php

/**
 * SplashInventory - Audit Log Model
 * Tracks important user actions for security and compliance
 */

class AuditLog extends Model {
    protected $table = 'audit_logs';

    /**
     * Log an action
     */
    public function log($tenantId, $userId, $action, $entityType, $entityId, $details = null) {
        return $this->insert([
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'details' => is_array($details) ? json_encode($details) : $details,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);
    }

    /**
     * Get logs by tenant
     */
    public function getByTenant($tenantId, $page = 1, $perPage = 50, $filters = []) {
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT al.*, u.first_name, u.last_name, u.email
                FROM {$this->table} al
                LEFT JOIN users u ON al.user_id = u.id
                WHERE al.tenant_id = :tenant_id";

        $params = ['tenant_id' => $tenantId];

        if (!empty($filters['user_id'])) {
            $sql .= " AND al.user_id = :user_id";
            $params['user_id'] = $filters['user_id'];
        }

        if (!empty($filters['action'])) {
            $sql .= " AND al.action = :action";
            $params['action'] = $filters['action'];
        }

        if (!empty($filters['entity_type'])) {
            $sql .= " AND al.entity_type = :entity_type";
            $params['entity_type'] = $filters['entity_type'];
        }

        $sql .= " ORDER BY al.created_at DESC LIMIT :limit OFFSET :offset";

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
     * Get logs by entity
     */
    public function getByEntity($entityType, $entityId) {
        $sql = "SELECT al.*, u.first_name, u.last_name
                FROM {$this->table} al
                LEFT JOIN users u ON al.user_id = u.id
                WHERE al.entity_type = :entity_type
                AND al.entity_id = :entity_id
                ORDER BY al.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'entity_type' => $entityType,
            'entity_id' => $entityId
        ]);

        return $stmt->fetchAll();
    }
}
