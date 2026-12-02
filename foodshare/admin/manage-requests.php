<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('ADMIN');

$statusFilter = strtoupper(trim((string) ($_GET['status'] ?? '')));

$sql = '
    SELECT r.*, d.food_name, donor.name AS donor_name, ngo.name AS ngo_name,
           p.pickup_code, p.pickup_status, p.collected_at
    FROM requests r
    INNER JOIN donations d ON r.donation_id = d.donation_id
    INNER JOIN users donor ON d.donor_id = donor.user_id
    INNER JOIN users ngo ON r.receiver_id = ngo.user_id
    LEFT JOIN pickups p ON r.request_id = p.request_id
    WHERE 1=1
';
$types = '';
$params = [];

if (in_array($statusFilter, ['PENDING', 'ACCEPTED', 'REJECTED', 'COMPLETED'], true)) {
    $sql .= ' AND r.status = ?';
    $types .= 's';
    $params[] = $statusFilter;
}

$sql .= ' ORDER BY r.requested_at DESC';
$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'Manage Requests — FoodShare';
$pageLayout = 'dashboard';
$activePage = 'manage-requests';
$pageHeading = 'Manage Requests & Pickups';
$pageSubtitle = 'Monitor NGO food claims and pickup verification records across the site.';

require_once __DIR__ . '/../includes/header.php';
?>

<form method="get" class="filter-bar">
    <div class="filter-field" style="max-width: 260px;">
        <label for="status">Request Status</label>
        <select id="status" name="status">
            <option value="">All Statuses</option>
            <?php foreach (['PENDING', 'ACCEPTED', 'REJECTED', 'COMPLETED'] as $st): ?>
                <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filter-actions">
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <a href="<?= e(url('admin/manage-requests.php')) ?>" class="btn btn-secondary btn-sm">Reset</a>
    </div>
</form>

<div class="panel">
    <div class="panel-header">
        <h2>All Requests (<?= count($requests) ?>)</h2>
    </div>
    <?php if (empty($requests)): ?>
        <div class="empty-state">
            <h3>No requests recorded</h3>
            <p>NGO requests will appear here as activity grows.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Food Item</th>
                        <th>Hotel (Donor)</th>
                        <th>NGO (Receiver)</th>
                        <th>Portions</th>
                        <th>Pickup Code</th>
                        <th>Pickup Status</th>
                        <th>Request Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $r): ?>
                        <tr>
                            <td>#<?= (int) $r['request_id'] ?></td>
                            <td><strong><?= e($r['food_name']) ?></strong><br><small><?= e(format_datetime($r['requested_at'])) ?></small></td>
                            <td><?= e($r['donor_name']) ?></td>
                            <td><?= e($r['ngo_name']) ?></td>
                            <td><?= (int) $r['quantity'] ?></td>
                            <td><?= !empty($r['pickup_code']) ? '<code>' . e($r['pickup_code']) . '</code>' : '—' ?></td>
                            <td>
                                <?php if (!empty($r['pickup_status'])): ?>
                                    <span class="badge <?= e(status_badge_class($r['pickup_status'])) ?>"><?= e($r['pickup_status']) ?></span>
                                <?php else: ?>
                                    <span>—</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?= e(status_badge_class($r['status'])) ?>"><?= e($r['status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
