<?php
// FILE: /app/views/layout/footer.php
// SplashInventory - Footer Layout
?>
        <?php if (isset($_SESSION['user_id'])): ?>
        </main>
    </div>
        <?php endif; ?>

    <script src="<?php echo View::asset('js/app.js'); ?>"></script>
</body>
</html>
