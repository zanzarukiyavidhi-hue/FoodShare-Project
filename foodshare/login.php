<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
redirect_if_authenticated();

$pageTitle = 'Login — FoodShare';
$pageLayout = 'public';
$activePage = 'login';

require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
    <div class="container">
        <div class="auth-card">
            <span class="eyebrow">Welcome Back</span>
            <h1>Login to FoodShare</h1>
            <p>Access your Hotel, NGO, or Admin dashboard.</p>

            <form method="post" action="<?= e(url('actions/login-action.php')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" value="<?= old('email') ?>" required placeholder="you@organization.org">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-password-wrap">
                        <input type="password" id="password" name="password" required placeholder="Enter your password">
                        <button type="button" class="password-toggle" data-toggle-password="password">Show</button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Sign In</button>
            </form>

            <p style="margin-top: 18px; text-align: center; font-size: 0.92rem;">
                New Hotel or NGO? <a href="<?= e(url('register.php')) ?>"><strong>Register here</strong></a>
                &nbsp;·&nbsp;
                <a href="<?= e(url('admin/login.php')) ?>">Admin Login</a>
            </p>

            <div class="demo-box">
                <strong>Login Credentials</strong>
                <ul>
                    <li><strong>Admin (Fixed, No Register):</strong> <code>admin@gmail.com</code> / <code>admin123</code></li>
                    <li><strong>Hotel (Donor):</strong> <code>donor@foodshare.local</code> / <code>Password@123</code></li>
                    <li><strong>NGO (Receiver):</strong> <code>ngo@foodshare.local</code> / <code>Password@123</code></li>
                </ul>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
