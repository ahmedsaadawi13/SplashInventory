<?php
// FILE: /app/views/auth/register.php
// SplashInventory - Registration Page
require_once APP_PATH . '/views/layout/header.php';
?>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-logo">
            <h1>SplashInventory</h1>
            <p>Create Your Account</p>
        </div>

        <form action="<?php echo View::url('/auth/processRegister'); ?>" method="POST">
            <?php echo View::csrfField(); ?>

            <div class="form-group">
                <label class="form-label">Company Name *</label>
                <input type="text" name="company_name" class="form-control" required>
            </div>

            <div class="form-group">
                <label class="form-label">First Name *</label>
                <input type="text" name="first_name" class="form-control" required>
            </div>

            <div class="form-group">
                <label class="form-label">Last Name *</label>
                <input type="text" name="last_name" class="form-control" required>
            </div>

            <div class="form-group">
                <label class="form-label">Email Address *</label>
                <input type="email" name="email" class="form-control" required>
            </div>

            <div class="form-group">
                <label class="form-label">Password *</label>
                <input type="password" name="password" class="form-control" required minlength="6">
            </div>

            <div class="form-group">
                <label class="form-label">Phone</label>
                <input type="tel" name="phone" class="form-control">
            </div>

            <div class="form-group">
                <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;">
                    Register
                </button>
            </div>

            <div class="text-center">
                <p>Already have an account? <a href="<?php echo View::url('/auth/login'); ?>">Login</a></p>
            </div>
        </form>
    </div>
</div>

<?php require_once APP_PATH . '/views/layout/footer.php'; ?>
