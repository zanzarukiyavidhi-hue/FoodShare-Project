<?php
declare(strict_types=1);

$pageLayout = $pageLayout ?? 'public';
?>

<?php if ($pageLayout === 'dashboard'): ?>
            </main>
        </div>
    </div>
<?php else: ?>
    <footer class="site-footer">
        <div class="container footer-grid">
            <div class="footer-brand">
                <a href="<?= e(url('index.php')) ?>" class="brand-logo footer-logo">
                    <img src="<?= e(url('assets/images/logo.svg')) ?>" alt="FoodShare Logo" width="32" height="32">
                    <span>Food<strong>Share</strong></span>
                </a>
                <p>Don't Waste Food. Share It. Connecting hotels and restaurants with verified NGOs to turn surplus food into community nourishment.</p>
            </div>

            <div>
                <h4>Explore</h4>
                <ul class="footer-links">
                    <li><a href="<?= e(url('index.php')) ?>">Home</a></li>
                    <li><a href="<?= e(url('about.php')) ?>">About FoodShare</a></li>
                    <li><a href="<?= e(url('how-it-works.php')) ?>">How It Works</a></li>
                    <li><a href="<?= e(url('contact.php')) ?>">Contact Us</a></li>
                </ul>
            </div>

            <div>
                <h4>Portals</h4>
                <ul class="footer-links">
                    <li><a href="<?= e(url('register.php?role=DONOR')) ?>">Hotel / Restaurant Signup</a></li>
                    <li><a href="<?= e(url('register.php?role=RECEIVER')) ?>">NGO / Receiver Signup</a></li>
                    <li><a href="<?= e(url('login.php')) ?>">Common Login</a></li>
                </ul>
            </div>

            <div>
                <h4>Platform Note</h4>
                <p class="footer-note">FoodShare connects surplus food donors with NGOs directly. Pickup and transport are coordinated directly between the hotel and NGO using a verified pickup code.</p>
            </div>
        </div>

        <div class="footer-bottom">
            <div class="container footer-bottom-inner">
                <span>&copy; <?= date('Y') ?> FoodShare. Built with PHP &amp; MySQL.</span>
                <span>Zero Food Waste Initiative</span>
            </div>
        </div>
    </footer>
<?php endif; ?>

<script src="<?= e(url('assets/js/script.js')) ?>"></script>
</body>
</html>
<?php clear_old_input(); ?>
