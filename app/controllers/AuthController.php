<?php
// FILE: /app/controllers/AuthController.php

/**
 * SplashInventory - Authentication Controller
 * Handles user login, logout, and registration
 */

class AuthController extends Controller {

    /**
     * Show login form
     */
    public function login() {
        if ($this->isAuthenticated()) {
            $this->redirect('/dashboard');
        }

        $data = [
            'title' => 'Login - ' . APP_NAME,
            'csrf_token' => $this->generateCsrfToken()
        ];

        $this->view('auth/login', $data);
    }

    /**
     * Process login
     */
    public function authenticate() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/auth/login');
        }

        $this->validateCsrfToken();

        $email = $this->sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $this->setFlash('error', 'Email and password are required');
            $this->redirect('/auth/login');
        }

        $userModel = $this->model('User');
        $user = $userModel->verifyCredentials($email, $password);

        if (!$user) {
            $this->setFlash('error', 'Invalid email or password');
            $this->redirect('/auth/login');
        }

        $tenantModel = $this->model('Tenant');
        $tenant = $tenantModel->findById($user['tenant_id']);

        if ($user['role'] !== 'platform_admin') {
            if (!$tenant || $tenant['status'] !== 'active') {
                $this->setFlash('error', 'Your account is inactive. Please contact support.');
                $this->redirect('/auth/login');
            }

            $subscriptionModel = $this->model('Subscription');
            if (!$subscriptionModel->isActive($user['tenant_id'])) {
                $this->setFlash('error', 'Your subscription has expired. Please renew.');
                $this->redirect('/auth/login');
            }
        }

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['tenant_id'] = $user['tenant_id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
        $_SESSION['tenant_currency'] = $tenant['default_currency'] ?? 'USD';
        $_SESSION['tenant_name'] = $tenant['name'] ?? 'Platform';

        $userModel->updateLastLogin($user['id']);

        $this->setFlash('success', 'Welcome back, ' . $user['first_name'] . '!');
        $this->redirect('/dashboard');
    }

    /**
     * Logout
     */
    public function logout() {
        session_destroy();
        $this->redirect('/auth/login');
    }

    /**
     * Show registration form (for platform admin to create tenants)
     */
    public function register() {
        $data = [
            'title' => 'Register - ' . APP_NAME,
            'csrf_token' => $this->generateCsrfToken()
        ];

        $this->view('auth/register', $data);
    }

    /**
     * Process registration
     */
    public function processRegister() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/auth/register');
        }

        $this->validateCsrfToken();

        $requiredFields = ['company_name', 'first_name', 'last_name', 'email', 'password'];
        $errors = $this->validateRequired($requiredFields, $_POST);

        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            $_SESSION['old'] = $_POST;
            $this->redirect('/auth/register');
        }

        $tenantModel = $this->model('Tenant');
        $userModel = $this->model('User');

        if ($userModel->findByEmail($_POST['email'])) {
            $this->setFlash('error', 'Email already registered');
            $this->redirect('/auth/register');
        }

        try {
            $tenantModel->beginTransaction();

            $tenantId = $tenantModel->create([
                'name' => $this->sanitize($_POST['company_name']),
                'email' => $this->sanitize($_POST['email']),
                'phone' => $this->sanitize($_POST['phone'] ?? ''),
                'country' => $this->sanitize($_POST['country'] ?? 'USA'),
                'default_currency' => 'USD',
                'default_tax_rate' => 10.00,
                'status' => 'active'
            ]);

            $userId = $userModel->createUser([
                'tenant_id' => $tenantId,
                'email' => $this->sanitize($_POST['email']),
                'password' => $_POST['password'],
                'first_name' => $this->sanitize($_POST['first_name']),
                'last_name' => $this->sanitize($_POST['last_name']),
                'phone' => $this->sanitize($_POST['phone'] ?? ''),
                'role' => 'tenant_admin',
                'status' => 'active'
            ]);

            $subscriptionModel = $this->model('Subscription');
            $subscriptionModel->createSubscription($tenantId, 1, 'monthly');

            $tenantModel->commit();

            $this->setFlash('success', 'Registration successful! Please login.');
            $this->redirect('/auth/login');

        } catch (Exception $e) {
            $tenantModel->rollback();
            $this->setFlash('error', 'Registration failed. Please try again.');
            $this->redirect('/auth/register');
        }
    }
}
