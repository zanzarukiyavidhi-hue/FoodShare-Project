<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
redirect_if_authenticated();

$pageTitle = 'Admin Login — FoodShare';
$pageLayout = 'public';
$activePage = 'login';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="auth-section">
    <div class="container">
        <div class="auth-card">
            <span class="eyebrow">Restricted Access</span>
            <h1>Admin Login</h1>
            <p>Sign in with the fixed administrator credentials. Public registration is disabled for Admin.</p>

            <form method="post" action="<?= e(url('actions/login-action.php')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="login_source" value="admin">

                <div class="form-group">
                    <label for="email">Admin Username (Email)</label>
                    <input type="email" id="email" name="email" value="<?= old('email') ?>" required placeholder="admin@gmail.com">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-password-wrap">
                        <input type="password" id="password" name="password" required placeholder="Enter admin password">
                        <button type="button" class="password-toggle" data-toggle-password="password">Show</button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Login as Admin</button>
            </form>

            <div class="demo-box">
                <strong>Fixed Admin Credentials</strong>
                <ul>
                    <li><strong>Username:</strong> <code>admin@gmail.com</code></li>
                    <li><strong>Password:</strong> <code>admin123</code></li>
                </ul>
            </div>

            <p style="margin-top: 16px; text-align: center; font-size: 0.9rem;">
                Hotel or NGO user? <a href="<?= e(url('login.php')) ?>"><strong>Go to User Login</strong></a>
            </p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
