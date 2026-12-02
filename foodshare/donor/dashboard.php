<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('DONOR');
expire_old_donations($conn);

$donorId = (int) $_SESSION['user']['user_id'];
$pageTitle = 'Hotel Dashboard — FoodShare';
$pageLayout = 'dashboard';
$activePage = 'dashboard';
$pageHeading = 'Hotel / Donor Dashboard';
$pageSubtitle = 'Manage your surplus food listings and incoming NGO pickup requests.';

// Stats
$stats = ['total' => 0, 'available' => 0, 'pending_requests' => 0, 'completed' => 0];

$stmt = $conn->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'AVAILABLE' THEN 1 ELSE 0 END) AS available,
        SUM(CASE WHEN status = 'COMPLETED' THEN 1 ELSE 0 END) AS completed
    FROM donations
    WHERE donor_id = ?
");
$stmt->bind_param('i', $donorId);
$stmt->execute();
if ($row = $stmt->get_result()->fetch_assoc()) {
    $stats['total'] = (int) $row['total'];
    $stats['available'] = (int) ($row['available'] ?? 0);
    $stats['completed'] = (int) ($row['completed'] ?? 0);
}
$stmt->close();

$reqStatStmt = $conn->prepare("
    SELECT COUNT(*) AS cnt
    FROM requests r
    INNER JOIN donations d ON r.donation_id = d.donation_id
    WHERE d.donor_id = ? AND r.status = 'PENDING'
");
$reqStatStmt->bind_param('i', $donorId);
$reqStatStmt->execute();
$stats['pending_requests'] = (int) ($reqStatStmt->get_result()->fetch_assoc()['cnt'] ?? 0);
$reqStatStmt->close();

// Recent donations
$donStmt = $conn->prepare('
    SELECT donation_id, food_name, quantity, category, available_until, status
    FROM donations
    WHERE donor_id = ?
    ORDER BY created_at DESC
    LIMIT 5
');
$donStmt->bind_param('i', $donorId);
$donStmt->execute();
$recentDonations = $donStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$donStmt->close();

// Recent incoming requests
$reqStmt = $conn->prepare('
    SELECT r.request_id, r.quantity, r.status, r.requested_at, d.food_name, u.name AS ngo_name
    FROM requests r
    INNER JOIN donations d ON r.donation_id = d.donation_id
    INNER JOIN users u ON r.receiver_id = u.user_id
    WHERE d.donor_id = ?
    ORDER BY r.requested_at DESC
    LIMIT 5
');
$reqStmt->bind_param('i', $donorId);
$reqStmt->execute();
$recentRequests = $reqStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$reqStmt->close();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="action-bar">
    <div>
        <a href="<?= e(url('donor/add-donation.php')) ?>" class="btn btn-primary">+ Donate Food</a>
        <a href="<?= e(url('donor/my-donations.php')) ?>" class="btn btn-secondary">My Donations</a>
        <a href="<?= e(url('donor/requests.php')) ?>" class="btn btn-outline">Received Requests (<?= $stats['pending_requests'] ?>)</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-label">Total Donations</div>
        <div class="stat-card-value"><?= $stats['total'] ?></div>
        <div class="stat-card-note">All food posts created</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">Available Food</div>
        <div class="stat-card-value"><?= $stats['available'] ?></div>
        <div class="stat-card-note">Currently visible to NGOs</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">Pending Requests</div>
        <div class="stat-card-value"><?= $stats['pending_requests'] ?></div>
        <div class="stat-card-note">Awaiting your approval</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">Completed Donations</div>
        <div class="stat-card-value"><?= $stats['completed'] ?></div>
        <div class="stat-card-note">Verified &amp; collected</div>
    </div>
</div>

<div class="panel">
    <div class="panel-header">
        <h2>Recent Incoming NGO Requests</h2>
        <a href="<?= e(url('donor/requests.php')) ?>" class="btn btn-sm btn-secondary">View All</a>
    </div>
    <?php if (empty($recentRequests)): ?>
        <div class="empty-state">
            <h3>No NGO requests yet</h3>
            <p>Once NGOs request your available food posts, they will appear here.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>NGO</th>
                        <th>Food Item</th>
                        <th>Requested Qty</th>
                        <th>Requested At</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentRequests as $req): ?>
                        <tr>
                            <td><strong><?= e($req['ngo_name']) ?></strong></td>
                            <td><?= e($req['food_name']) ?></td>
                            <td><?= (int) $req['quantity'] ?> portions</td>
                            <td><?= e(format_datetime($req['requested_at'])) ?></td>
                            <td><span class="badge <?= e(status_badge_class($req['status'])) ?>"><?= e($req['status']) ?></span></td>
                            <td>
                                <a href="<?= e(url('donor/request-details.php?id=' . (int) $req['request_id'])) ?>" class="btn btn-sm btn-outline">Manage</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-header">
        <h2>Recent Food Donations</h2>
        <a href="<?= e(url('donor/my-donations.php')) ?>" class="btn btn-sm btn-secondary">View All</a>
    </div>
    <?php if (empty($recentDonations)): ?>
        <div class="empty-state">
            <h3>No donations posted yet</h3>
            <p>Share your first surplus meal listing with nearby NGOs.</p>
            <a href="<?= e(url('donor/add-donation.php')) ?>" class="btn btn-primary btn-sm">Add Donation</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Food Name</th>
                        <th>Category</th>
                        <th>Quantity</th>
                        <th>Available Until</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentDonations as $don): ?>
                        <tr>
                            <td><strong><?= e($don['food_name']) ?></strong></td>
                            <td><?= e($don['category']) ?></td>
                            <td><?= (int) $don['quantity'] ?> portions</td>
                            <td><?= e(format_datetime($don['available_until'])) ?></td>
                            <td><span class="badge <?= e(status_badge_class($don['status'])) ?>"><?= e($don['status']) ?></span></td>
                            <td>
                                <a href="<?= e(url('donor/donation-details.php?id=' . (int) $don['donation_id'])) ?>" class="btn btn-sm btn-outline">Details</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
