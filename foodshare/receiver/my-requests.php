<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('RECEIVER');

$receiverId = (int) $_SESSION['user']['user_id'];
$statusFilter = strtoupper(trim((string) ($_GET['status'] ?? '')));

$sql = '
    SELECT r.*, d.food_name, d.pickup_location, d.available_until, d.category,
           u.name AS donor_name,
           p.pickup_code, p.pickup_status
    FROM requests r
    INNER JOIN donations d ON r.donation_id = d.donation_id
    INNER JOIN users u ON d.donor_id = u.user_id
    LEFT JOIN pickups p ON r.request_id = p.request_id
    WHERE r.receiver_id = ?
';
$types = 'i';
$params = [$receiverId];

if (in_array($statusFilter, ['PENDING', 'ACCEPTED', 'REJECTED', 'COMPLETED'], true)) {
    $sql .= ' AND r.status = ?';
    $types .= 's';
    $params[] = $statusFilter;
}

$sql .= ' ORDER BY r.requested_at DESC';
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'My Requests — FoodShare';
$pageLayout = 'dashboard';
$activePage = 'my-requests';
$pageHeading = 'My Food Requests';
$pageSubtitle = 'Track approval status, pickup codes, and completed collections.';

require_once __DIR__ . '/../includes/header.php';
?>

<form method="get" class="filter-bar">
    <div class="filter-field" style="max-width: 260px;">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">All Statuses</option>
            <?php foreach (['PENDING', 'ACCEPTED', 'REJECTED', 'COMPLETED'] as $st): ?>
                <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filter-actions">
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <a href="<?= e(url('receiver/my-requests.php')) ?>" class="btn btn-secondary btn-sm">Reset</a>
    </div>
</form>

<div class="panel">
    <div class="panel-header">
        <h2>Request History (<?= count($requests) ?>)</h2>
        <a href="<?= e(url('receiver/available-food.php')) ?>" class="btn btn-sm btn-primary">Find More Food</a>
    </div>
    <?php if (empty($requests)): ?>
        <div class="empty-state">
            <h3>No food requests yet</h3>
            <p>Browse available surplus meals from partner hotels to request a pickup.</p>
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
                        <th>Pickup Status</th>
                        <th>Request Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $req): ?>
                        <tr>
                            <td><strong><?= e($req['food_name']) ?></strong><br><small><?= e($req['pickup_location']) ?></small></td>
                            <td><?= e($req['donor_name']) ?></td>
                            <td><?= (int) $req['quantity'] ?></td>
                            <td>
                                <?php if (!empty($req['pickup_code'])): ?>
                                    <code style="font-weight: 700; color: var(--green-900);"><?= e($req['pickup_code']) ?></code>
                                <?php else: ?>
                                    <span>—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($req['pickup_status'])): ?>
                                    <span class="badge <?= e(status_badge_class($req['pickup_status'])) ?>"><?= e($req['pickup_status']) ?></span>
                                <?php else: ?>
                                    <span>—</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?= e(status_badge_class($req['status'])) ?>"><?= e($req['status']) ?></span></td>
                            <td>
                                <a href="<?= e(url('receiver/request-details.php?id=' . (int) $req['request_id'])) ?>" class="btn btn-sm btn-outline">Details</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
