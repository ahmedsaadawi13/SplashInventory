<?php
// FILE: /app/core/Controller.php

/**
 * SplashInventory - Base Controller Class
 * Provides common functionality for all controllers
 */

class Controller {

    /**
     * Load model
     */
    public function model($model) {
        $modelPath = APP_PATH . '/models/' . $model . '.php';

        if (file_exists($modelPath)) {
            require_once $modelPath;
            return new $model();
        }

        die("Model {$model} not found");
    }

    /**
     * Load view
     */
    public function view($view, $data = []) {
        $viewPath = APP_PATH . '/views/' . $view . '.php';

        if (file_exists($viewPath)) {
            extract($data);
            require_once $viewPath;
        } else {
            die("View {$view} not found");
        }
    }

    /**
     * Redirect to URL
     */
    public function redirect($url) {
        header('Location: ' . APP_URL . '/' . ltrim($url, '/'));
        exit;
    }

    /**
     * Get current user from session
     */
    public function getCurrentUser() {
        if (isset($_SESSION['user_id'])) {
            $userModel = $this->model('User');
            return $userModel->findById($_SESSION['user_id']);
        }
        return null;
    }

    /**
     * Get current tenant ID from session
     */
    public function getCurrentTenantId() {
        return $_SESSION['tenant_id'] ?? null;
    }

    /**
     * Check if user is authenticated
     */
    public function isAuthenticated() {
        return isset($_SESSION['user_id']);
    }

    /**
     * Require authentication
     */
    public function requireAuth() {
        if (!$this->isAuthenticated()) {
            $this->redirect('/auth/login');
        }
    }

    /**
     * Check if user has role
     */
    public function hasRole($role) {
        return isset($_SESSION['role']) && $_SESSION['role'] === $role;
    }

    /**
     * Require specific role
     */
    public function requireRole($role) {
        $this->requireAuth();

        if (!$this->hasRole($role)) {
            $this->setFlash('error', 'Access denied. Insufficient permissions.');
            $this->redirect('/dashboard');
        }
    }

    /**
     * Check if user has any of the specified roles
     */
    public function hasAnyRole($roles) {
        if (!isset($_SESSION['role'])) {
            return false;
        }

        return in_array($_SESSION['role'], $roles);
    }

    /**
     * Require any of the specified roles
     */
    public function requireAnyRole($roles) {
        $this->requireAuth();

        if (!$this->hasAnyRole($roles)) {
            $this->setFlash('error', 'Access denied. Insufficient permissions.');
            $this->redirect('/dashboard');
        }
    }

    /**
     * Validate CSRF token
     */
    public function validateCsrfToken() {
        $token = $_POST[CSRF_TOKEN_NAME] ?? '';

        if (!isset($_SESSION[CSRF_TOKEN_NAME]) || $token !== $_SESSION[CSRF_TOKEN_NAME]) {
            die('CSRF token validation failed');
        }
    }

    /**
     * Generate CSRF token
     */
    public function generateCsrfToken() {
        if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
            $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
        }
        return $_SESSION[CSRF_TOKEN_NAME];
    }

    /**
     * Set flash message
     */
    public function setFlash($type, $message) {
        $_SESSION['flash'][$type] = $message;
    }

    /**
     * Get flash message
     */
    public function getFlash($type) {
        if (isset($_SESSION['flash'][$type])) {
            $message = $_SESSION['flash'][$type];
            unset($_SESSION['flash'][$type]);
            return $message;
        }
        return null;
    }

    /**
     * Sanitize input
     */
    public function sanitize($data) {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = $this->sanitize($value);
            }
            return $data;
        }

        return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Validate required fields
     */
    public function validateRequired($fields, $data) {
        $errors = [];

        foreach ($fields as $field) {
            if (!isset($data[$field]) || empty(trim($data[$field]))) {
                $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
            }
        }

        return $errors;
    }

    /**
     * Return JSON response
     */
    public function jsonResponse($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    /**
     * Check subscription quota
     */
    public function checkQuota($type) {
        $subscriptionModel = $this->model('Subscription');
        return $subscriptionModel->checkQuota($this->getCurrentTenantId(), $type);
    }

    /**
     * Log audit trail
     */
    public function logAudit($action, $entity_type, $entity_id, $details = null) {
        $auditModel = $this->model('AuditLog');
        $auditModel->log(
            $this->getCurrentTenantId(),
            $_SESSION['user_id'] ?? null,
            $action,
            $entity_type,
            $entity_id,
            $details
        );
    }
}
