<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('RECEIVER');
expire_old_donations($conn);

$receiverId = (int) $_SESSION['user']['user_id'];
$donationId = (int) ($_GET['id'] ?? 0);

$stmt = $conn->prepare('
    SELECT d.*, u.name AS donor_name, u.phone AS donor_phone, u.email AS donor_email, u.address AS donor_address
    FROM donations d
    INNER JOIN users u ON d.donor_id = u.user_id
    WHERE d.donation_id = ?
    LIMIT 1
');
$stmt->bind_param('i', $donationId);
$stmt->execute();
$donation = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$donation) {
    set_flash('error', 'Food listing not found.');
    redirect('receiver/available-food.php');
}

// Check if this NGO already has a request on this donation
$existingStmt = $conn->prepare('SELECT request_id, status FROM requests WHERE donation_id = ? AND receiver_id = ? ORDER BY requested_at DESC LIMIT 1');
$existingStmt->bind_param('ii', $donationId, $receiverId);
$existingStmt->execute();
$existingReq = $existingStmt->get_result()->fetch_assoc();
$existingStmt->close();

$pageTitle = 'Food Details — FoodShare';
$pageLayout = 'dashboard';
$activePage = 'available-food';
$pageHeading = $donation['food_name'];
$pageSubtitle = 'Provided by ' . $donation['donor_name'];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="action-bar">
    <a href="<?= e(url('receiver/available-food.php')) ?>" class="btn btn-secondary btn-sm">&larr; Back to Available Food</a>
</div>

<div class="detail-grid">
    <div class="panel">
        <div class="panel-header">
            <h2>Food &amp; Pickup Details</h2>
            <span class="badge <?= e(status_badge_class($donation['status'])) ?>"><?= e($donation['status']) ?></span>
        </div>
        <div class="panel-body">
            <img src="<?= e(category_image($donation['category'])) ?>" alt="<?= e($donation['category']) ?>" style="border-radius: 12px; width: 100%; max-height: 210px; object-fit: cover; margin-bottom: 18px;">
            <dl class="detail-list">
                <div class="detail-row">
                    <dt>Hotel / Donor</dt>
                    <dd><strong><?= e($donation['donor_name']) ?></strong></dd>
                </div>
                <div class="detail-row">
                    <dt>Donor Phone</dt>
                    <dd><?= e($donation['donor_phone']) ?></dd>
                </div>
                <div class="detail-row">
                    <dt>Category</dt>
                    <dd><?= e($donation['category']) ?></dd>
                </div>
                <div class="detail-row">
                    <dt>Available Portions</dt>
                    <dd><?= (int) $donation['quantity'] ?> portions</dd>
                </div>
                <div class="detail-row">
                    <dt>Pickup Location</dt>
                    <dd><?= e($donation['pickup_location']) ?></dd>
                </div>
                <div class="detail-row">
                    <dt>Available Until</dt>
                    <dd><?= e(format_datetime($donation['available_until'])) ?></dd>
                </div>
                <div class="detail-row" style="border-bottom: 0;">
                    <dt>Notes</dt>
                    <dd><?= nl2br(e($donation['description'] ?: 'No extra notes provided.')) ?></dd>
                </div>
            </dl>
        </div>
    </div>

    <div>
        <div class="panel">
            <div class="panel-header">
                <h2>Request This Food</h2>
            </div>
            <div class="panel-body">
                <?php if ($existingReq && in_array($existingReq['status'], ['PENDING', 'ACCEPTED', 'COMPLETED'], true)): ?>
                    <p>You already have a request (<strong><?= e($existingReq['status']) ?></strong>) for this donation.</p>
                    <a href="<?= e(url('receiver/request-details.php?id=' . (int) $existingReq['request_id'])) ?>" class="btn btn-primary btn-block">View My Request</a>
                <?php elseif ($donation['status'] !== 'AVAILABLE'): ?>
                    <p style="margin-bottom: 0;">This donation is currently <strong><?= e($donation['status']) ?></strong> and cannot be requested.</p>
                <?php else: ?>
                    <form method="post" action="<?= e(url('actions/request-action.php')) ?>">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="donation_id" value="<?= (int) $donation['donation_id'] ?>">

                        <div class="form-group">
                            <label for="quantity">Portions Needed (Max <?= (int) $donation['quantity'] ?>)</label>
                            <input type="number" id="quantity" name="quantity" min="1" max="<?= (int) $donation['quantity'] ?>" value="<?= (int) $donation['quantity'] ?>" required>
                        </div>

                        <p style="font-size: 0.85rem;">Note: Our NGO arranges direct pickup from <strong><?= e($donation['pickup_location']) ?></strong>.</p>
                        <button type="submit" class="btn btn-primary btn-block">Submit Food Request</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <h3>Report Listing</h3>
            </div>
            <div class="panel-body">
                <form method="post" action="<?= e(url('actions/report-action.php')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="donation_id" value="<?= (int) $donation['donation_id'] ?>">
                    <div class="form-group">
                        <label for="reason">Concern or Suspicious Listing Details</label>
                        <textarea id="reason" name="reason" required placeholder="Explain why this listing needs admin review..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-secondary btn-sm btn-block">Submit Report to Admin</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
