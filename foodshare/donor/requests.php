<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('DONOR');
expire_old_donations($conn);

$donorId = (int) $_SESSION['user']['user_id'];
$statusFilter = strtoupper(trim((string) ($_GET['status'] ?? '')));

$sql = '
    SELECT r.*, d.food_name, d.status AS donation_status, d.pickup_location,
           u.name AS ngo_name, u.phone AS ngo_phone,
           p.pickup_code, p.pickup_status
    FROM requests r
    INNER JOIN donations d ON r.donation_id = d.donation_id
    INNER JOIN users u ON r.receiver_id = u.user_id
    LEFT JOIN pickups p ON r.request_id = p.request_id
    WHERE d.donor_id = ?
';
$types = 'i';
$params = [$donorId];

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

$pageTitle = 'Received Requests — FoodShare';
$pageLayout = 'dashboard';
$activePage = 'requests';
$pageHeading = 'Received NGO Requests';
$pageSubtitle = 'Accept or reject NGO food requests and verify pickup codes.';

require_once __DIR__ . '/../includes/header.php';
?>

<form method="get" class="filter-bar">
    <div class="filter-field" style="max-width: 260px;">
        <label for="status">Filter by Request Status</label>
        <select id="status" name="status">
            <option value="">All Requests</option>
            <?php foreach (['PENDING', 'ACCEPTED', 'REJECTED', 'COMPLETED'] as $st): ?>
                <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filter-actions">
        <button type="submit" class="btn btn-primary btn-sm">Apply</button>
        <a href="<?= e(url('donor/requests.php')) ?>" class="btn btn-secondary btn-sm">Reset</a>
    </div>
</form>

<div class="panel">
    <div class="panel-header">
        <h2>Incoming Requests (<?= count($requests) ?>)</h2>
    </div>
    <?php if (empty($requests)): ?>
        <div class="empty-state">
            <h3>No requests found</h3>
            <p>Incoming requests from NGOs will appear here.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>NGO</th>
                        <th>Food Item</th>
                        <th>Requested Qty</th>
                        <th>Pickup Status</th>
                        <th>Request Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $req): ?>
                        <tr>
                            <td>
                                <strong><?= e($req['ngo_name']) ?></strong><br>
                                <small><?= e($req['ngo_phone']) ?></small>
                            </td>
                            <td>
                                <?= e($req['food_name']) ?><br>
                                <small style="color: var(--slate-500);"><?= e(format_datetime($req['requested_at'])) ?></small>
                            </td>
                            <td><?= (int) $req['quantity'] ?> portions</td>
                            <td>
                                <?php if (!empty($req['pickup_status'])): ?>
                                    <span class="badge <?= e(status_badge_class($req['pickup_status'])) ?>"><?= e($req['pickup_status']) ?></span>
                                <?php else: ?>
                                    <span>—</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?= e(status_badge_class($req['status'])) ?>"><?= e($req['status']) ?></span></td>
                            <td>
                                <div class="table-actions">
                                    <a href="<?= e(url('donor/request-details.php?id=' . (int) $req['request_id'])) ?>" class="btn btn-sm btn-outline">
                                        <?= $req['status'] === 'ACCEPTED' ? 'Verify Pickup' : 'Details' ?>
                                    </a>
                                    <?php if ($req['status'] === 'PENDING' && $req['donation_status'] === 'AVAILABLE'): ?>
                                        <form method="post" action="<?= e(url('actions/accept-request.php')) ?>" class="inline-form" data-confirm="Accept this request?">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="request_id" value="<?= (int) $req['request_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-primary">Accept</button>
                                        </form>
                                        <form method="post" action="<?= e(url('actions/reject-request.php')) ?>" class="inline-form" data-confirm="Reject this request?">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="request_id" value="<?= (int) $req['request_id'] ?>">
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
