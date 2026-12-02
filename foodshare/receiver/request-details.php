<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('RECEIVER');

$receiverId = (int) $_SESSION['user']['user_id'];
$requestId = (int) ($_GET['id'] ?? 0);

$stmt = $conn->prepare('
    SELECT r.*, d.food_name, d.category, d.pickup_location, d.available_until, d.status AS donation_status,
           u.name AS donor_name, u.phone AS donor_phone, u.email AS donor_email,
           p.pickup_code, p.pickup_status, p.collected_at
    FROM requests r
    INNER JOIN donations d ON r.donation_id = d.donation_id
    INNER JOIN users u ON d.donor_id = u.user_id
    LEFT JOIN pickups p ON r.request_id = p.request_id
    WHERE r.request_id = ? AND r.receiver_id = ?
    LIMIT 1
');
$stmt->bind_param('ii', $requestId, $receiverId);
$stmt->execute();
$req = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$req) {
    set_flash('error', 'Request not found.');
    redirect('receiver/my-requests.php');
}

$pageTitle = 'Request Details — FoodShare';
$pageLayout = 'dashboard';
$activePage = 'my-requests';
$pageHeading = 'Request #' . (int) $req['request_id'];
$pageSubtitle = $req['food_name'] . ' from ' . $req['donor_name'];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="action-bar">
    <a href="<?= e(url('receiver/my-requests.php')) ?>" class="btn btn-secondary btn-sm">&larr; Back to My Requests</a>
</div>

<div class="detail-grid">
    <div class="panel">
        <div class="panel-header">
            <h2>Pickup &amp; Hotel Information</h2>
            <span class="badge <?= e(status_badge_class($req['status'])) ?>"><?= e($req['status']) ?></span>
        </div>
        <div class="panel-body">
            <dl class="detail-list">
                <div class="detail-row">
                    <dt>Food Item</dt>
                    <dd><strong><?= e($req['food_name']) ?></strong> (<?= e($req['category']) ?>)</dd>
                </div>
                <div class="detail-row">
                    <dt>Requested Portions</dt>
                    <dd><?= (int) $req['quantity'] ?> portions</dd>
                </div>
                <div class="detail-row">
                    <dt>Hotel / Donor</dt>
                    <dd><?= e($req['donor_name']) ?></dd>
                </div>
                <div class="detail-row">
                    <dt>Hotel Phone</dt>
                    <dd><?= e($req['donor_phone']) ?></dd>
                </div>
                <div class="detail-row">
                    <dt>Pickup Location</dt>
                    <dd><?= e($req['pickup_location']) ?></dd>
                </div>
                <div class="detail-row">
                    <dt>Available Until</dt>
                    <dd><?= e(format_datetime($req['available_until'])) ?></dd>
                </div>
                <div class="detail-row" style="border-bottom: 0;">
                    <dt>Requested At</dt>
                    <dd><?= e(format_datetime($req['requested_at'])) ?></dd>
                </div>
            </dl>
        </div>
    </div>

    <div class="panel">
        <div class="panel-header">
            <h2>Collection Status</h2>
        </div>
        <div class="panel-body">
            <?php if ($req['status'] === 'PENDING'): ?>
                <p style="margin-bottom: 0;">Your request is currently <strong>PENDING</strong>. Once the hotel accepts it, your unique pickup code will appear here.</p>

            <?php elseif ($req['status'] === 'ACCEPTED' && $req['pickup_status'] === 'PENDING'): ?>
                <div class="pickup-code-card">
                    <small>Show This Pickup Code at the Hotel</small>
                    <div class="pickup-code-value"><?= e($req['pickup_code']) ?></div>
                    <small>Pickup Status: <strong>PENDING</strong></small>
                </div>

                <p style="font-size: 0.9rem;">Visit <strong><?= e($req['pickup_location']) ?></strong> and provide this code to the hotel staff. Once handed over, confirm collection below:</p>

                <form method="post" action="<?= e(url('actions/complete-donation.php')) ?>" data-confirm="Confirm that your NGO has collected this food from the hotel?">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="request_id" value="<?= (int) $req['request_id'] ?>">
                    <input type="hidden" name="pickup_code" value="<?= e($req['pickup_code']) ?>">
                    <button type="submit" class="btn btn-primary btn-block">Mark Food as Collected</button>
                </form>

            <?php elseif ($req['status'] === 'COMPLETED' || $req['pickup_status'] === 'COLLECTED'): ?>
                <div class="pickup-code-card">
                    <span class="badge badge-success">COLLECTED</span>
                    <div class="pickup-code-value"><?= e($req['pickup_code']) ?></div>
                    <small>Collected on <?= e(format_datetime($req['collected_at'])) ?></small>
                </div>
                <p style="margin-bottom: 0;">Collection verified and completed. Thank you for reducing food waste!</p>

            <?php else: ?>
                <p style="margin-bottom: 0;">This request was marked as <strong><?= e($req['status']) ?></strong>.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
