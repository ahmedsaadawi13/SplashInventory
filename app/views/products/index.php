<?php
// FILE: /app/views/products/index.php
// SplashInventory - Products List
require_once APP_PATH . '/views/layout/header.php';
?>

<div class="card">
    <div class="card-header d-flex justify-between align-center">
        <h2>Products</h2>
        <?php if (in_array($_SESSION['role'], ['tenant_admin', 'inventory_manager'])): ?>
        <a href="<?php echo View::url('/products/create'); ?>" class="btn btn-primary">Add Product</a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <form method="GET" class="mb-3">
            <div class="d-flex gap-2">
                <input type="text" name="search" class="form-control" placeholder="Search products..." value="<?php echo View::escape($filters['search'] ?? ''); ?>" style="max-width: 300px;">

                <select name="category_id" class="form-control" style="max-width: 200px;">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>" <?php echo ($filters['category_id'] ?? '') == $category['id'] ? 'selected' : ''; ?>>
                        <?php echo View::escape($category['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>

                <select name="status" class="form-control" style="max-width: 150px;">
                    <option value="">All Status</option>
                    <option value="active" <?php echo ($filters['status'] ?? '') == 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo ($filters['status'] ?? '') == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>

                <button type="submit" class="btn btn-secondary">Filter</button>
                <a href="<?php echo View::url('/products'); ?>" class="btn btn-secondary">Clear</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Cost Price</th>
                        <th>Selling Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                    <tr>
                        <td><?php echo View::escape($product['sku']); ?></td>
                        <td><?php echo View::escape($product['name']); ?></td>
                        <td><?php echo View::escape($product['category_name'] ?? '-'); ?></td>
                        <td><?php echo View::currency($product['cost_price']); ?></td>
                        <td><?php echo View::currency($product['selling_price']); ?></td>
                        <td><?php echo View::number($product['total_stock'] ?? 0); ?></td>
                        <td><?php echo View::statusBadge($product['status']); ?></td>
                        <td>
                            <a href="<?php echo View::url('/products/view/' . $product['id']); ?>" class="btn btn-sm btn-secondary">View</a>
                            <?php if (in_array($_SESSION['role'], ['tenant_admin', 'inventory_manager'])): ?>
                            <a href="<?php echo View::url('/products/edit/' . $product['id']); ?>" class="btn btn-sm btn-warning">Edit</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_pages > 1): ?>
        <?php echo View::pagination($current_page, $total_pages, View::url('/products')); ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once APP_PATH . '/views/layout/footer.php'; ?>
