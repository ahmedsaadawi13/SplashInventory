<?php
// FILE: /app/views/layout/header.php
// SplashInventory - Header Layout
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo View::escape($title ?? 'SplashInventory'); ?></title>
    <link rel="stylesheet" href="<?php echo View::asset('css/style.css'); ?>">
</head>
<body>
    <?php if (isset($_SESSION['user_id'])): ?>
    <nav class="navbar">
        <div class="container-fluid">
            <div class="d-flex justify-between align-center">
                <a href="<?php echo View::url('/dashboard'); ?>" class="navbar-brand">
                    SplashInventory
                </a>
                <ul class="navbar-nav">
                    <li><span>Welcome, <?php echo View::escape($_SESSION['user_name'] ?? 'User'); ?></span></li>
                    <li><span><?php echo View::escape($_SESSION['tenant_name'] ?? ''); ?></span></li>
                    <li><a href="<?php echo View::url('/auth/logout'); ?>">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="d-flex">
        <aside class="sidebar">
            <ul class="sidebar-menu">
                <li><a href="<?php echo View::url('/dashboard'); ?>" class="<?php echo View::isCurrentUrl('/dashboard') ? 'active' : ''; ?>">Dashboard</a></li>

                <?php if ($_SESSION['role'] !== 'platform_admin'): ?>
                <li><a href="<?php echo View::url('/products'); ?>">Products</a></li>
                <li><a href="<?php echo View::url('/categories'); ?>">Categories</a></li>
                <li><a href="<?php echo View::url('/warehouses'); ?>">Warehouses</a></li>

                <?php if (in_array($_SESSION['role'], ['tenant_admin', 'sales_clerk', 'accountant'])): ?>
                <li><a href="<?php echo View::url('/customers'); ?>">Customers</a></li>
                <li><a href="<?php echo View::url('/sales'); ?>">Sales</a></li>
                <li><a href="<?php echo View::url('/sales/pos'); ?>">POS</a></li>
                <?php endif; ?>

                <?php if (in_array($_SESSION['role'], ['tenant_admin', 'purchaser', 'inventory_manager'])): ?>
                <li><a href="<?php echo View::url('/suppliers'); ?>">Suppliers</a></li>
                <li><a href="<?php echo View::url('/purchases'); ?>">Purchases</a></li>
                <?php endif; ?>

                <?php if (in_array($_SESSION['role'], ['tenant_admin', 'inventory_manager'])): ?>
                <li><a href="<?php echo View::url('/stock/movements'); ?>">Stock Movements</a></li>
                <li><a href="<?php echo View::url('/stock/adjustments'); ?>">Adjustments</a></li>
                <li><a href="<?php echo View::url('/stock/transfers'); ?>">Transfers</a></li>
                <?php endif; ?>

                <li><a href="<?php echo View::url('/reports'); ?>">Reports</a></li>

                <?php if ($_SESSION['role'] === 'tenant_admin'): ?>
                <li><a href="<?php echo View::url('/users'); ?>">Users</a></li>
                <li><a href="<?php echo View::url('/settings'); ?>">Settings</a></li>
                <?php endif; ?>
                <?php endif; ?>

                <?php if ($_SESSION['role'] === 'platform_admin'): ?>
                <li><a href="<?php echo View::url('/admin/tenants'); ?>">Tenants</a></li>
                <li><a href="<?php echo View::url('/admin/subscriptions'); ?>">Subscriptions</a></li>
                <li><a href="<?php echo View::url('/admin/plans'); ?>">Plans</a></li>
                <?php endif; ?>
            </ul>
        </aside>

        <main class="main-content">
            <?php echo View::flash(); ?>
    <?php endif; ?>
