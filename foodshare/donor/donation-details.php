<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('DONOR');
expire_old_donations($conn);

$donorId = (int) $_SESSION['user']['user_id'];
$donationId = (int) ($_GET['id'] ?? 0);

$stmt = $conn->prepare('SELECT * FROM donations WHERE donation_id = ? AND donor_id = ? LIMIT 1');
$stmt->bind_param('ii', $donationId, $donorId);
$stmt->execute();
$donation = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$donation) {
    set_flash('error', 'Donation not found.');
    redirect('donor/my-donations.php');
}

$reqStmt = $conn->prepare('
    SELECT r.*, u.name AS ngo_name, u.phone AS ngo_phone, u.email AS ngo_email, p.pickup_code, p.pickup_status
    FROM requests r
    INNER JOIN users u ON r.receiver_id = u.user_id
    LEFT JOIN pickups p ON r.request_id = p.request_id
    WHERE r.donation_id = ?
    ORDER BY r.requested_at DESC
');
$reqStmt->bind_param('i', $donationId);
$reqStmt->execute();
$requests = $reqStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$reqStmt->close();

$pageTitle = 'Donation Details — FoodShare';
$pageLayout = 'dashboard';
$activePage = 'my-donations';
$pageHeading = $donation['food_name'];
$pageSubtitle = 'Donation #' . (int) $donation['donation_id'] . ' details and NGO requests.';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="action-bar">
    <a href="<?= e(url('donor/my-donations.php')) ?>" class="btn btn-secondary btn-sm">&larr; Back to My Donations</a>
    <?php if ($donation['status'] === 'AVAILABLE'): ?>
        <form method="post" action="<?= e(url('actions/donation-action.php')) ?>" class="inline-form" data-confirm="Remove this donation listing?">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="remove">
            <input type="hidden" name="donation_id" value="<?= (int) $donation['donation_id'] ?>">
            <button type="submit" class="btn btn-danger btn-sm">Remove Listing</button>
        </form>
    <?php endif; ?>
</div>

<div class="detail-grid">
    <div class="panel">
        <div class="panel-header">
            <h2>Food Information</h2>
            <span class="badge <?= e(status_badge_class($donation['status'])) ?>"><?= e($donation['status']) ?></span>
        </div>
        <div class="panel-body">
            <dl class="detail-list">
                <div class="detail-row">
                    <dt>Food Name</dt>
                    <dd><?= e($donation['food_name']) ?></dd>
                </div>
                <div class="detail-row">
                    <dt>Category</dt>
                    <dd><?= e($donation['category']) ?></dd>
                </div>
                <div class="detail-row">
                    <dt>Quantity</dt>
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
                <div class="detail-row">
                    <dt>Posted On</dt>
                    <dd><?= e(format_datetime($donation['created_at'])) ?></dd>
                </div>
                <div class="detail-row" style="border-bottom: 0;">
                    <dt>Description</dt>
                    <dd><?= nl2br(e($donation['description'] ?: 'No additional notes provided.')) ?></dd>
                </div>
            </dl>
        </div>
    </div>

    <div class="panel">
        <div class="panel-header">
            <h2>Category Preview</h2>
        </div>
        <div class="panel-body">
            <img src="<?= e(category_image($donation['category'])) ?>" alt="<?= e($donation['category']) ?>" style="border-radius: 12px; width: 100%; margin-bottom: 14px;">
            <p style="font-size: 0.9rem; margin-bottom: 0;">Only one NGO request can be accepted per donation. Accepting one automatically rejects other pending requests and issues a pickup code.</p>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-header">
        <h2>NGO Requests for This Donation (<?= count($requests) ?>)</h2>
    </div>
    <?php if (empty($requests)): ?>
        <div class="empty-state">
            <h3>No requests yet</h3>
            <p>NGOs browsing Available Food will see this listing until its expiry time.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>NGO Name</th>
                        <th>Contact</th>
                        <th>Requested Qty</th>
                        <th>Requested At</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $req): ?>
                        <tr>
                            <td><strong><?= e($req['ngo_name']) ?></strong></td>
                            <td><?= e($req['ngo_phone']) ?><br><small><?= e($req['ngo_email']) ?></small></td>
                            <td><?= (int) $req['quantity'] ?> portions</td>
                            <td><?= e(format_datetime($req['requested_at'])) ?></td>
                            <td><span class="badge <?= e(status_badge_class($req['status'])) ?>"><?= e($req['status']) ?></span></td>
                            <td>
                                <div class="table-actions">
                                    <a href="<?= e(url('donor/request-details.php?id=' . (int) $req['request_id'])) ?>" class="btn btn-sm btn-secondary">View</a>
                                    <?php if ($req['status'] === 'PENDING' && $donation['status'] === 'AVAILABLE'): ?>
                                        <form method="post" action="<?= e(url('actions/accept-request.php')) ?>" class="inline-form" data-confirm="Accept this NGO request and generate pickup code?">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="request_id" value="<?= (int) $req['request_id'] ?>">
                                            <input type="hidden" name="return_to" value="donation">
                                            <button type="submit" class="btn btn-sm btn-primary">Accept</button>
                                        </form>
                                        <form method="post" action="<?= e(url('actions/reject-request.php')) ?>" class="inline-form" data-confirm="Reject this NGO request?">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="request_id" value="<?= (int) $req['request_id'] ?>">
                                            <input type="hidden" name="return_to" value="donation">
                                            <button type="submit" class="btn btn-sm btn-danger">Reject</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
