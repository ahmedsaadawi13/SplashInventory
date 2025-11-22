<?php
// FILE: /app/views/auth/login.php
// SplashInventory - Login Page
require_once APP_PATH . '/views/layout/header.php';
?>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-logo">
            <h1>SplashInventory</h1>
            <p>Inventory & Stock Tracking System</p>
        </div>

        <form action="<?php echo View::url('/auth/authenticate'); ?>" method="POST">
            <?php echo View::csrfField(); ?>

            <div class="form-group">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" required autofocus>
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>

            <div class="form-group">
                <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;">
                    Login
                </button>
            </div>

            <div class="text-center">
                <p>Don't have an account? <a href="<?php echo View::url('/auth/register'); ?>">Register</a></p>
            </div>

            <div class="text-center mt-3">
                <small style="color: #64748b;">
                    Demo credentials:<br>
                    <strong>admin@techvision.com</strong> / <strong>password</strong>
                </small>
            </div>
        </form>
    </div>
</div>

<?php require_once APP_PATH . '/views/layout/footer.php'; ?>
