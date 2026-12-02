<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('DONOR');

$donorId = (int) $_SESSION['user']['user_id'];
$requestId = (int) ($_GET['id'] ?? 0);

$stmt = $conn->prepare('
    SELECT r.*, d.food_name, d.quantity AS donation_qty, d.category, d.pickup_location, d.available_until, d.status AS donation_status,
           u.name AS ngo_name, u.email AS ngo_email, u.phone AS ngo_phone, u.address AS ngo_address,
           p.pickup_code, p.pickup_status, p.collected_at
    FROM requests r
    INNER JOIN donations d ON r.donation_id = d.donation_id
    INNER JOIN users u ON r.receiver_id = u.user_id
    LEFT JOIN pickups p ON r.request_id = p.request_id
    WHERE r.request_id = ? AND d.donor_id = ?
    LIMIT 1
');
$stmt->bind_param('ii', $requestId, $donorId);
$stmt->execute();
$req = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$req) {
    set_flash('error', 'Request not found.');
    redirect('donor/requests.php');
}

$pageTitle = 'Request Details — FoodShare';
$pageLayout = 'dashboard';
$activePage = 'requests';
$pageHeading = 'Request #' . (int) $req['request_id'];
$pageSubtitle = $req['food_name'] . ' — requested by ' . $req['ngo_name'];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="action-bar">
    <a href="<?= e(url('donor/requests.php')) ?>" class="btn btn-secondary btn-sm">&larr; Back to Received Requests</a>
    <a href="<?= e(url('donor/donation-details.php?id=' . (int) $req['donation_id'])) ?>" class="btn btn-outline btn-sm">View Parent Donation</a>
</div>

<div class="detail-grid">
    <div class="panel">
        <div class="panel-header">
            <h2>Request &amp; NGO Information</h2>
            <span class="badge <?= e(status_badge_class($req['status'])) ?>"><?= e($req['status']) ?></span>
        </div>
        <div class="panel-body">
            <dl class="detail-list">
                <div class="detail-row">
                    <dt>NGO Organization</dt>
                    <dd><strong><?= e($req['ngo_name']) ?></strong></dd>
                </div>
                <div class="detail-row">
                    <dt>NGO Phone</dt>
                    <dd><?= e($req['ngo_phone']) ?></dd>
                </div>
                <div class="detail-row">
                    <dt>NGO Email</dt>
                    <dd><?= e($req['ngo_email']) ?></dd>
                </div>
                <div class="detail-row">
                    <dt>NGO Address</dt>
                    <dd><?= e($req['ngo_address']) ?></dd>
                </div>
                <div class="detail-row">
                    <dt>Food Requested</dt>
                    <dd><?= e($req['food_name']) ?> (<?= e($req['category']) ?>)</dd>
                </div>
                <div class="detail-row">
                    <dt>Requested Portions</dt>
                    <dd><?= (int) $req['quantity'] ?> of <?= (int) $req['donation_qty'] ?> portions</dd>
                </div>
                <div class="detail-row">
                    <dt>Pickup Location</dt>
                    <dd><?= e($req['pickup_location']) ?></dd>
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
            <h2>Pickup &amp; Handover</h2>
        </div>
        <div class="panel-body">
            <?php if ($req['status'] === 'PENDING' && $req['donation_status'] === 'AVAILABLE'): ?>
                <p>Accepting this request will generate a pickup verification code for <strong><?= e($req['ngo_name']) ?></strong> and automatically reject other pending requests for this food item.</p>
                <div style="display: grid; gap: 10px;">
                    <form method="post" action="<?= e(url('actions/accept-request.php')) ?>" data-confirm="Accept this request and reserve the donation?">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="request_id" value="<?= (int) $req['request_id'] ?>">
                        <button type="submit" class="btn btn-primary btn-block">Accept Request</button>
                    </form>
                    <form method="post" action="<?= e(url('actions/reject-request.php')) ?>" data-confirm="Reject this NGO request?">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="request_id" value="<?= (int) $req['request_id'] ?>">
                        <button type="submit" class="btn btn-danger btn-block">Reject Request</button>
                    </form>
                </div>

            <?php elseif ($req['status'] === 'ACCEPTED' && $req['pickup_status'] === 'PENDING'): ?>
                <div class="pickup-code-card">
                    <small>Awaiting NGO Collection</small>
                    <div class="pickup-code-value">FS****</div>
                    <small>Ask the NGO representative for their 6-character pickup code at handover.</small>
                </div>

                <form method="post" action="<?= e(url('actions/complete-donation.php')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="request_id" value="<?= (int) $req['request_id'] ?>">
                    <div class="form-group">
                        <label for="pickup_code">Enter NGO Pickup Code</label>
                        <input type="text" id="pickup_code" name="pickup_code" required placeholder="e.g. FS4821" style="text-transform: uppercase;">
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Verify Code &amp; Complete Donation</button>
                </form>

            <?php elseif ($req['status'] === 'COMPLETED' || $req['pickup_status'] === 'COLLECTED'): ?>
                <div class="pickup-code-card">
                    <span class="badge badge-success">COLLECTED</span>
                    <div class="pickup-code-value"><?= e($req['pickup_code']) ?></div>
                    <small>Collected at <?= e(format_datetime($req['collected_at'])) ?></small>
                </div>
                <p style="margin-bottom: 0;">This donation has been verified and completed.</p>

            <?php else: ?>
                <p style="margin-bottom: 0;">This request is currently marked as <strong><?= e($req['status']) ?></strong>.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
