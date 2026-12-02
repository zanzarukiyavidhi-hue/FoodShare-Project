<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
redirect_if_authenticated();

$pageTitle = 'Register — FoodShare';
$pageLayout = 'public';
$activePage = 'register';

$requestedRole = strtoupper((string) ($_GET['role'] ?? ''));
$defaultRole = in_array($requestedRole, ['DONOR', 'RECEIVER'], true) ? $requestedRole : '';
$selectedRole = old('role', $defaultRole);

$isDonor = $selectedRole === 'DONOR';
$isReceiver = $selectedRole === 'RECEIVER';

require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
    <div class="container">
        <div class="auth-card auth-card-wide">
            <span class="eyebrow">Join the Network</span>
            <h1>Create a FoodShare Account</h1>
            <p>Select your role below to register as a <strong>Donor (Hotel)</strong> or <strong>Receiver (NGO)</strong>.</p>

            <form method="post" action="<?= e(url('actions/register-action.php')) ?>" id="registerForm">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                <div class="form-group">
                    <label for="roleSelect">Register As</label>
                    <select id="roleSelect" name="role" required>
                        <option value="">-- Select Role --</option>
                        <option value="DONOR" <?= $isDonor ? 'selected' : '' ?>>Donor (Hotel / Restaurant)</option>
                        <option value="RECEIVER" <?= $isReceiver ? 'selected' : '' ?>>Receiver (NGO)</option>
                    </select>
                </div>

                <div id="rolePrompt" class="demo-box" style="<?= ($isDonor || $isReceiver) ? 'display:none;' : '' ?> margin-top: 8px; margin-bottom: 18px;">
                    Please choose <strong>Donor (Hotel / Restaurant)</strong> or <strong>Receiver (NGO)</strong> from the dropdown list to continue.
                </div>

                <!-- DONOR (HOTEL) REGISTRATION INFO ONLY -->
                <div id="donorFields" style="<?= $isDonor ? '' : 'display:none;' ?>">
                    <h3 style="margin: 18px 0 14px; color: var(--green-900);">Donor (Hotel / Restaurant) Information</h3>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="donor_name">Hotel / Restaurant Name</label>
                            <input type="text" id="donor_name" name="name" value="<?= $isDonor ? old('name') : '' ?>" required placeholder="e.g. Grand Horizon Hotel" <?= $isDonor ? '' : 'disabled' ?>>
                        </div>

                        <div class="form-group">
                            <label for="donor_email">Hotel Email</label>
                            <input type="email" id="donor_email" name="email" value="<?= $isDonor ? old('email') : '' ?>" required placeholder="hotel@example.com" <?= $isDonor ? '' : 'disabled' ?>>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="donor_phone">Hotel Contact Number</label>
                            <input type="tel" id="donor_phone" name="phone" value="<?= $isDonor ? old('phone') : '' ?>" required placeholder="e.g. 9876543210" maxlength="15" <?= $isDonor ? '' : 'disabled' ?>>
                        </div>

                        <div class="form-group">
                            <label for="donor_address">Hotel Pickup Address</label>
                            <input type="text" id="donor_address" name="address" value="<?= $isDonor ? old('address') : '' ?>" required placeholder="Hotel street, area, city" <?= $isDonor ? '' : 'disabled' ?>>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="donor_password">Password (min 6 chars)</label>
                            <div class="input-password-wrap">
                                <input type="password" id="donor_password" name="password" required minlength="6" placeholder="Create a password" <?= $isDonor ? '' : 'disabled' ?>>
                                <button type="button" class="password-toggle" data-toggle-password="donor_password">Show</button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="donor_confirm_password">Confirm Password</label>
                            <div class="input-password-wrap">
                                <input type="password" id="donor_confirm_password" name="confirm_password" required minlength="6" placeholder="Re-enter password" <?= $isDonor ? '' : 'disabled' ?>>
                                <button type="button" class="password-toggle" data-toggle-password="donor_confirm_password">Show</button>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Register as Donor (Hotel)</button>
                </div>

                <!-- RECEIVER (NGO) REGISTRATION INFO ONLY -->
                <div id="receiverFields" style="<?= $isReceiver ? '' : 'display:none;' ?>">
                    <h3 style="margin: 18px 0 14px; color: var(--green-900);">Receiver (NGO) Information</h3>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="receiver_name">NGO Organization Name</label>
                            <input type="text" id="receiver_name" name="name" value="<?= $isReceiver ? old('name') : '' ?>" required placeholder="e.g. HopeHands NGO" <?= $isReceiver ? '' : 'disabled' ?>>
                        </div>

                        <div class="form-group">
                            <label for="receiver_email">NGO Official Email</label>
                            <input type="email" id="receiver_email" name="email" value="<?= $isReceiver ? old('email') : '' ?>" required placeholder="ngo@example.org" <?= $isReceiver ? '' : 'disabled' ?>>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="receiver_phone">NGO Contact Number</label>
                            <input type="tel" id="receiver_phone" name="phone" value="<?= $isReceiver ? old('phone') : '' ?>" required placeholder="e.g. 9123456780" maxlength="15" <?= $isReceiver ? '' : 'disabled' ?>>
                        </div>

                        <div class="form-group">
                            <label for="receiver_address">NGO Office / Service Address</label>
                            <input type="text" id="receiver_address" name="address" value="<?= $isReceiver ? old('address') : '' ?>" required placeholder="NGO street, area, city" <?= $isReceiver ? '' : 'disabled' ?>>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="receiver_password">Password (min 6 chars)</label>
                            <div class="input-password-wrap">
                                <input type="password" id="receiver_password" name="password" required minlength="6" placeholder="Create a password" <?= $isReceiver ? '' : 'disabled' ?>>
                                <button type="button" class="password-toggle" data-toggle-password="receiver_password">Show</button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="receiver_confirm_password">Confirm Password</label>
                            <div class="input-password-wrap">
                                <input type="password" id="receiver_confirm_password" name="confirm_password" required minlength="6" placeholder="Re-enter password" <?= $isReceiver ? '' : 'disabled' ?>>
                                <button type="button" class="password-toggle" data-toggle-password="receiver_confirm_password">Show</button>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Register as Receiver (NGO)</button>
                </div>
            </form>

            <p style="margin-top: 18px; text-align: center; font-size: 0.92rem;">
                Already registered? <a href="<?= e(url('login.php')) ?>"><strong>Sign in here</strong></a>
            </p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
