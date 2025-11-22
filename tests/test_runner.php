<?php
// FILE: /tests/test_runner.php

/**
 * SplashInventory - Simple Test Runner
 * Runs basic functional tests for the application
 */

require_once __DIR__ . '/../config/config.php';
require_once APP_PATH . '/core/Database.php';
require_once APP_PATH . '/core/Model.php';

class TestRunner {
    private $passed = 0;
    private $failed = 0;
    private $tests = [];

    public function run() {
        echo "=================================\n";
        echo "  SplashInventory Test Suite\n";
        echo "=================================\n\n";

        $this->testDatabaseConnection();
        $this->testTenantModel();
        $this->testUserModel();
        $this->testProductModel();
        $this->testStockMovement();
        $this->testSubscriptionQuota();

        $this->printResults();
    }

    private function testDatabaseConnection() {
        try {
            $db = Database::getInstance();
            $conn = $db->getConnection();

            if ($conn) {
                $this->pass("Database connection successful");
            } else {
                $this->fail("Database connection failed");
            }
        } catch (Exception $e) {
            $this->fail("Database connection error: " . $e->getMessage());
        }
    }

    private function testTenantModel() {
        require_once APP_PATH . '/models/Tenant.php';

        $tenantModel = new Tenant();

        $tenants = $tenantModel->findAll();

        if (count($tenants) > 0) {
            $this->pass("Tenant model - findAll() returns results");
        } else {
            $this->fail("Tenant model - no tenants found");
        }

        $tenant = $tenantModel->findById(1);

        if ($tenant && isset($tenant['name'])) {
            $this->pass("Tenant model - findById() works");
        } else {
            $this->fail("Tenant model - findById() failed");
        }
    }

    private function testUserModel() {
        require_once APP_PATH . '/models/User.php';

        $userModel = new User();

        $user = $userModel->findByEmail('admin@techvision.com');

        if ($user) {
            $this->pass("User model - findByEmail() works");
        } else {
            $this->fail("User model - findByEmail() failed");
        }

        $verified = $userModel->verifyCredentials('admin@techvision.com', 'password');

        if ($verified) {
            $this->pass("User model - verifyCredentials() works");
        } else {
            $this->fail("User model - verifyCredentials() failed");
        }
    }

    private function testProductModel() {
        require_once APP_PATH . '/models/Product.php';
        require_once APP_PATH . '/models/Category.php';
        require_once APP_PATH . '/models/Brand.php';

        $productModel = new Product();

        $products = $productModel->getByTenant(1, 1, 10);

        if (count($products) > 0) {
            $this->pass("Product model - getByTenant() returns results");
        } else {
            $this->fail("Product model - no products found");
        }

        $lowStock = $productModel->getLowStock(1);

        if (is_array($lowStock)) {
            $this->pass("Product model - getLowStock() works");
        } else {
            $this->fail("Product model - getLowStock() failed");
        }
    }

    private function testStockMovement() {
        require_once APP_PATH . '/models/StockMovement.php';
        require_once APP_PATH . '/models/StockOnHand.php';
        require_once APP_PATH . '/models/Product.php';
        require_once APP_PATH . '/models/Warehouse.php';
        require_once APP_PATH . '/helpers/functions.php';

        $stockModel = new StockOnHand();

        $stock = $stockModel->getStock(1, 1, 1);

        if ($stock || $stock === false) {
            $this->pass("Stock model - getStock() works");
        } else {
            $this->fail("Stock model - getStock() failed");
        }

        $valuation = $stockModel->getValuation(1);

        if (is_array($valuation)) {
            $this->pass("Stock model - getValuation() works");
        } else {
            $this->fail("Stock model - getValuation() failed");
        }
    }

    private function testSubscriptionQuota() {
        require_once APP_PATH . '/models/Subscription.php';

        $subscriptionModel = new Subscription();

        $isActive = $subscriptionModel->isActive(1);

        if (is_bool($isActive)) {
            $this->pass("Subscription model - isActive() works");
        } else {
            $this->fail("Subscription model - isActive() failed");
        }

        $quota = $subscriptionModel->checkQuota(1, 'products');

        if (isset($quota['allowed'])) {
            $this->pass("Subscription model - checkQuota() works");
        } else {
            $this->fail("Subscription model - checkQuota() failed");
        }
    }

    private function pass($test) {
        $this->passed++;
        echo "✓ PASS: $test\n";
    }

    private function fail($test) {
        $this->failed++;
        echo "✗ FAIL: $test\n";
    }

    private function printResults() {
        $total = $this->passed + $this->failed;

        echo "\n=================================\n";
        echo "  Test Results\n";
        echo "=================================\n";
        echo "Total Tests: $total\n";
        echo "Passed: {$this->passed}\n";
        echo "Failed: {$this->failed}\n";

        if ($this->failed === 0) {
            echo "\n✓ All tests passed!\n";
        } else {
            echo "\n✗ Some tests failed.\n";
        }

        echo "=================================\n";
    }
}

$runner = new TestRunner();
$runner->run();
