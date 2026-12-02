<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('DONOR');

$userId = (int) $_SESSION['user']['user_id'];
$stmt = $conn->prepare('SELECT user_id, name, email, phone, address, created_at FROM users WHERE user_id = ? LIMIT 1');
$stmt->bind_param('i', $userId);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();
$stmt->close();

$pageTitle = 'Hotel Profile — FoodShare';
$pageLayout = 'dashboard';
$activePage = 'profile';
$pageHeading = 'Hotel / Restaurant Profile';
$pageSubtitle = 'Keep your contact details and default pickup address up to date.';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="panel" style="max-width: 720px;">
    <div class="panel-header">
        <h2>Account Settings</h2>
        <span class="badge badge-success">DONOR</span>
    </div>
    <div class="panel-body">
        <form method="post" action="<?= e(url('actions/profile-action.php')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="form-row">
                <div class="form-group">
                    <label for="name">Hotel / Restaurant Name</label>
                    <input type="text" id="name" name="name" value="<?= e($profile['name']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="email">Email (Login ID)</label>
                    <input type="email" id="email" value="<?= e($profile['email']) ?>" disabled>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="phone">Contact Phone</label>
                    <input type="tel" id="phone" name="phone" value="<?= e($profile['phone']) ?>" required maxlength="15">
                </div>
                <div class="form-group">
                    <label>Member Since</label>
                    <input type="text" value="<?= e(format_date($profile['created_at'])) ?>" disabled>
                </div>
            </div>

            <div class="form-group">
                <label for="address">Default Pickup Address</label>
                <textarea id="address" name="address" required><?= e($profile['address']) ?></textarea>
            </div>

            <hr style="border: 0; border-top: 1px solid var(--slate-200); margin: 24px 0;">
            <h3 style="margin-bottom: 12px;">Change Password (Optional)</h3>

            <div class="form-row">
                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password" placeholder="Required only if changing password">
                </div>
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" minlength="6" placeholder="Min 6 characters">
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Save Profile Changes</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
