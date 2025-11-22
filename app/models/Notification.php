<?php
// FILE: /app/models/Notification.php

/**
 * SplashInventory - Notification Model
 * Manages system notifications
 */

class Notification extends Model {
    protected $table = 'notifications';

    /**
     * Create notification
     */
    public function createNotification($tenantId, $userId, $type, $title, $message, $link = null) {
        return $this->insert([
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'link' => $link,
            'is_read' => 0
        ]);
    }

    /**
     * Get unread notifications for user
     */
    public function getUnreadForUser($userId, $limit = 10) {
        $sql = "SELECT * FROM {$this->table}
                WHERE user_id = :user_id AND is_read = 0
                ORDER BY created_at DESC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':user_id', $userId);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Mark as read
     */
    public function markAsRead($id) {
        return $this->update($id, ['is_read' => 1]);
    }

    /**
     * Mark all as read for user
     */
    public function markAllAsReadForUser($userId) {
        $sql = "UPDATE {$this->table} SET is_read = 1 WHERE user_id = :user_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['user_id' => $userId]);
    }

    /**
     * Get unread count for user
     */
    public function getUnreadCount($userId) {
        return $this->count(['user_id' => $userId, 'is_read' => 0]);
    }
}
