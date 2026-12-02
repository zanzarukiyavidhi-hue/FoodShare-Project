<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('RECEIVER');
expire_old_donations($conn);

$receiverId = (int) $_SESSION['user']['user_id'];
$pageTitle = 'NGO Dashboard — FoodShare';
$pageLayout = 'dashboard';
$activePage = 'dashboard';
$pageHeading = 'NGO / Receiver Dashboard';
$pageSubtitle = 'Find available surplus food from hotels and manage your pickups.';

$stats = ['available' => 0, 'my_requests' => 0, 'accepted' => 0, 'completed' => 0];

$availRes = $conn->query("
    SELECT COUNT(*) AS cnt
    FROM donations d
    INNER JOIN users u ON d.donor_id = u.user_id
    WHERE d.status = 'AVAILABLE' AND d.available_until >= NOW() AND u.status = 'ACTIVE'
");
$stats['available'] = (int) ($availRes->fetch_assoc()['cnt'] ?? 0);

$reqStatStmt = $conn->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'ACCEPTED' THEN 1 ELSE 0 END) AS accepted,
        SUM(CASE WHEN status = 'COMPLETED' THEN 1 ELSE 0 END) AS completed
    FROM requests
    WHERE receiver_id = ?
");
$reqStatStmt->bind_param('i', $receiverId);
$reqStatStmt->execute();
if ($row = $reqStatStmt->get_result()->fetch_assoc()) {
    $stats['my_requests'] = (int) $row['total'];
    $stats['accepted'] = (int) ($row['accepted'] ?? 0);
    $stats['completed'] = (int) ($row['completed'] ?? 0);
}
$reqStatStmt->close();

// Available food preview
$availStmt = $conn->prepare("
    SELECT d.*, u.name AS donor_name
    FROM donations d
    INNER JOIN users u ON d.donor_id = u.user_id
    WHERE d.status = 'AVAILABLE' AND d.available_until >= NOW() AND u.status = 'ACTIVE'
    ORDER BY d.available_until ASC
    LIMIT 3
");
$availStmt->execute();
$availableFood = $availStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$availStmt->close();

// Accepted / active pickups
$pickStmt = $conn->prepare("
    SELECT r.request_id, r.quantity, r.status, d.food_name, d.pickup_location, u.name AS donor_name,
           p.pickup_code, p.pickup_status
    FROM requests r
    INNER JOIN donations d ON r.donation_id = d.donation_id
    INNER JOIN users u ON d.donor_id = u.user_id
    LEFT JOIN pickups p ON r.request_id = p.request_id
    WHERE r.receiver_id = ? AND r.status IN ('ACCEPTED', 'PENDING')
    ORDER BY r.requested_at DESC
    LIMIT 5
");
$pickStmt->bind_param('i', $receiverId);
$pickStmt->execute();
$activeRequests = $pickStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$pickStmt->close();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="action-bar">
    <div>
        <a href="<?= e(url('receiver/available-food.php')) ?>" class="btn btn-primary">Browse Available Food</a>
        <a href="<?= e(url('receiver/my-requests.php')) ?>" class="btn btn-secondary">My Requests</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-label">Available Donations</div>
        <div class="stat-card-value"><?= $stats['available'] ?></div>
        <div class="stat-card-note">Ready to request now</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">My Requests</div>
        <div class="stat-card-value"><?= $stats['my_requests'] ?></div>
        <div class="stat-card-note">Total requests sent</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">Accepted Requests</div>
        <div class="stat-card-value"><?= $stats['accepted'] ?></div>
        <div class="stat-card-note">Ready for hotel pickup</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">Completed Collections</div>
        <div class="stat-card-value"><?= $stats['completed'] ?></div>
        <div class="stat-card-note">Meals safely collected</div>
    </div>
</div>

<div class="panel">
    <div class="panel-header">
        <h2>Active Requests &amp; Pickup Codes</h2>
        <a href="<?= e(url('receiver/my-requests.php')) ?>" class="btn btn-sm btn-secondary">All Requests</a>
    </div>
    <?php if (empty($activeRequests)): ?>
        <div class="empty-state">
            <h3>No active requests</h3>
            <p>Browse available food donations from partner hotels to submit a pickup request.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Food Item</th>
                        <th>Hotel</th>
                        <th>Portions</th>
                        <th>Pickup Code</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($activeRequests as $r): ?>
                        <tr>
                            <td><strong><?= e($r['food_name']) ?></strong><br><small><?= e($r['pickup_location']) ?></small></td>
                            <td><?= e($r['donor_name']) ?></td>
                            <td><?= (int) $r['quantity'] ?></td>
                            <td>
                                <?php if (!empty($r['pickup_code'])): ?>
                                    <code style="font-weight: 700; font-size: 0.95rem; color: var(--green-900);"><?= e($r['pickup_code']) ?></code>
                                <?php else: ?>
                                    <span>Pending approval</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?= e(status_badge_class($r['status'])) ?>"><?= e($r['status']) ?></span></td>
                            <td><a href="<?= e(url('receiver/request-details.php?id=' . (int) $r['request_id'])) ?>" class="btn btn-sm btn-outline">View</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-header">
        <h2>Available Donations</h2>
        <a href="<?= e(url('receiver/available-food.php')) ?>" class="btn btn-sm btn-secondary">Search All</a>
    </div>
    <div class="panel-body">
        <?php if (empty($availableFood)): ?>
            <div class="empty-state">
                <h3>No food available right now</h3>
                <p>Check back soon as partner hotels post new surplus meals.</p>
            </div>
        <?php else: ?>
            <div class="grid-3">
                <?php foreach ($availableFood as $item): ?>
                    <article class="food-card">
                        <div class="food-card-img">
                            <img src="<?= e(category_image($item['category'])) ?>" alt="<?= e($item['category']) ?>">
                        </div>
                        <div class="food-card-body">
                            <div class="food-card-top">
                                <span class="badge badge-success">Available</span>
                                <small><?= e($item['category']) ?></small>
                            </div>
                            <h3><?= e($item['food_name']) ?></h3>
                            <ul class="food-card-meta">
                                <li><strong>Hotel:</strong> <?= e($item['donor_name']) ?></li>
                                <li><strong>Portions:</strong> <?= (int) $item['quantity'] ?></li>
                                <li><strong>Location:</strong> <?= e($item['pickup_location']) ?></li>
                                <li><strong>Until:</strong> <?= e(format_datetime($item['available_until'])) ?></li>
                            </ul>
                            <div class="food-card-footer">
                                <a href="<?= e(url('receiver/food-details.php?id=' . (int) $item['donation_id'])) ?>" class="btn btn-primary btn-sm btn-block">View &amp; Request</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
