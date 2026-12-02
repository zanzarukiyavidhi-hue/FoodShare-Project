<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('DONOR');

$donorId = (int) $_SESSION['user']['user_id'];
$pageTitle = 'Add Donation — FoodShare';
$pageLayout = 'dashboard';
$activePage = 'add-donation';
$pageHeading = 'Add Food Donation';
$pageSubtitle = 'Post surplus prepared food so nearby NGOs can request and collect it.';

$stmt = $conn->prepare('SELECT address FROM users WHERE user_id = ? LIMIT 1');
$stmt->bind_param('i', $donorId);
$stmt->execute();
$userRow = $stmt->get_result()->fetch_assoc();
$stmt->close();

$defaultLocation = old('pickup_location', (string) ($userRow['address'] ?? ''));

require_once __DIR__ . '/../includes/header.php';
?>

<div class="panel" style="max-width: 780px;">
    <div class="panel-header">
        <h2>New Surplus Food Listing</h2>
        <a href="<?= e(url('donor/my-donations.php')) ?>" class="btn btn-sm btn-secondary">Back to My Donations</a>
    </div>
    <div class="panel-body">
        <form method="post" action="<?= e(url('actions/donation-action.php')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="create">

            <div class="form-row">
                <div class="form-group">
                    <label for="food_name">Food Name</label>
                    <input type="text" id="food_name" name="food_name" value="<?= old('food_name') ?>" required placeholder="e.g. Veg Pulao & Raita">
                </div>
                <div class="form-group">
                    <label for="quantity">Quantity (Portions)</label>
                    <input type="number" id="quantity" name="quantity" value="<?= old('quantity', '20') ?>" min="1" max="10000" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="category">Category</label>
                    <select id="category" name="category" required>
                        <option value="">Select category...</option>
                        <?php $selectedCat = old('category'); ?>
                        <?php foreach (food_categories() as $cat): ?>
                            <option value="<?= e($cat) ?>" <?= $selectedCat === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="available_until">Available Until</label>
                    <input type="datetime-local" id="available_until" name="available_until" value="<?= old('available_until') ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label for="pickup_location">Pickup Location</label>
                <input type="text" id="pickup_location" name="pickup_location" value="<?= $defaultLocation ?>" required placeholder="e.g. Hotel ABC Reception / Banquet Service Gate">
            </div>

            <div class="form-group">
                <label for="description">Description &amp; Packaging Notes</label>
                <textarea id="description" name="description" placeholder="Mention freshness, allergen notes, or container instructions..."><?= old('description') ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary">Post Donation</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
