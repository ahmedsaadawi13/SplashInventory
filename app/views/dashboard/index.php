<?php
// FILE: /app/views/dashboard/index.php
// SplashInventory - Dashboard
require_once APP_PATH . '/views/layout/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2>Dashboard</h2>
    </div>
</div>

<?php if ($role === 'platform_admin'): ?>
<!-- Platform Admin Dashboard -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-title">Total Tenants</div>
        <div class="stat-card-value"><?php echo View::number($total_tenants, 0); ?></div>
    </div>
    <div class="stat-card success">
        <div class="stat-card-title">Active Tenants</div>
        <div class="stat-card-value"><?php echo View::number($active_tenants, 0); ?></div>
    </div>
    <div class="stat-card warning">
        <div class="stat-card-title">Total Users</div>
        <div class="stat-card-value"><?php echo View::number($total_users, 0); ?></div>
    </div>
</div>

<div class="card">
    <div class="card-header">Recent Tenants</div>
    <div class="card-body">
        <table class="table">
            <thead>
                <tr>
                    <th>Company</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent_tenants as $tenant): ?>
                <tr>
                    <td><?php echo View::escape($tenant['name']); ?></td>
                    <td><?php echo View::escape($tenant['email']); ?></td>
                    <td><?php echo View::statusBadge($tenant['status']); ?></td>
                    <td><?php echo View::date($tenant['created_at']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php else: ?>
<!-- Tenant Dashboard -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-title">Total Products</div>
        <div class="stat-card-value"><?php echo View::number($total_products, 0); ?></div>
    </div>
    <div class="stat-card success">
        <div class="stat-card-title">Active Customers</div>
        <div class="stat-card-value"><?php echo View::number($total_customers, 0); ?></div>
    </div>
    <div class="stat-card warning">
        <div class="stat-card-title">Low Stock Items</div>
        <div class="stat-card-value"><?php echo count($low_stock_products); ?></div>
    </div>
    <div class="stat-card danger">
        <div class="stat-card-title">Stock Value</div>
        <div class="stat-card-value"><?php echo View::currency($stock_value); ?></div>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card success">
        <div class="stat-card-title">Sales (Last 30 Days)</div>
        <div class="stat-card-value"><?php echo View::currency($sales_last_30_days); ?></div>
    </div>
    <div class="stat-card warning">
        <div class="stat-card-title">VAT Collected</div>
        <div class="stat-card-value"><?php echo View::currency($tax_last_30_days); ?></div>
    </div>
</div>

<?php if (!empty($low_stock_products)): ?>
<div class="card">
    <div class="card-header">
        Low Stock Alert
        <a href="<?php echo View::url('/reports/low-stock'); ?>" class="btn btn-sm btn-primary" style="float: right;">View All</a>
    </div>
    <div class="card-body">
        <table class="table">
            <thead>
                <tr>
                    <th>SKU</th>
                    <th>Product</th>
                    <th>Stock</th>
                    <th>Reorder Level</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (array_slice($low_stock_products, 0, 5) as $product): ?>
                <tr>
                    <td><?php echo View::escape($product['sku']); ?></td>
                    <td><?php echo View::escape($product['name']); ?></td>
                    <td><span class="badge badge-danger"><?php echo View::number($product['total_stock'] ?? 0); ?></span></td>
                    <td><?php echo View::number($product['reorder_level']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">Recent Stock Movements</div>
    <div class="card-body">
        <table class="table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Product</th>
                    <th>Warehouse</th>
                    <th>Type</th>
                    <th>Quantity</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent_movements as $movement): ?>
                <tr>
                    <td><?php echo View::date($movement['movement_date']); ?></td>
                    <td><?php echo View::escape($movement['product_name']); ?></td>
                    <td><?php echo View::escape($movement['warehouse_name']); ?></td>
                    <td><?php echo str_replace('_', ' ', ucwords($movement['movement_type'], '_')); ?></td>
                    <td><?php echo View::number($movement['quantity']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php endif; ?>

<?php require_once APP_PATH . '/views/layout/footer.php'; ?>
