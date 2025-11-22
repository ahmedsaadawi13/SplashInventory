<?php
// FILE: /app/models/User.php

/**
 * SplashInventory - User Model
 * Manages user authentication and user data
 */

class User extends Model {
    protected $table = 'users';

    /**
     * Find user by email
     */
    public function findByEmail($email) {
        return $this->findOne(['email' => $email]);
    }

    /**
     * Create new user
     */
    public function createUser($data) {
        if (isset($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        return $this->insert($data);
    }

    /**
     * Verify user credentials
     */
    public function verifyCredentials($email, $password) {
        $user = $this->findByEmail($email);

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] !== 'active') {
                return false;
            }

            return $user;
        }

        return false;
    }

    /**
     * Get users by tenant
     */
    public function getByTenant($tenantId) {
        return $this->findAll(['tenant_id' => $tenantId], 'first_name ASC');
    }

    /**
     * Get users by tenant and role
     */
    public function getByTenantAndRole($tenantId, $role) {
        return $this->findAll(['tenant_id' => $tenantId, 'role' => $role]);
    }

    /**
     * Update last login
     */
    public function updateLastLogin($userId) {
        $sql = "UPDATE {$this->table} SET last_login = NOW() WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $userId]);
    }

    /**
     * Change password
     */
    public function changePassword($userId, $newPassword) {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        return $this->update($userId, ['password' => $hashedPassword]);
    }

    /**
     * Update user profile
     */
    public function updateProfile($userId, $data) {
        unset($data['password']);
        unset($data['email']);

        return $this->update($userId, $data);
    }

    /**
     * Get platform admins
     */
    public function getPlatformAdmins() {
        return $this->findAll(['role' => 'platform_admin']);
    }
}
