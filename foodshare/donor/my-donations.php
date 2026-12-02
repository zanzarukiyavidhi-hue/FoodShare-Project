<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('DONOR');
expire_old_donations($conn);

$donorId = (int) $_SESSION['user']['user_id'];
$pageTitle = 'My Donations — FoodShare';
$pageLayout = 'dashboard';
$activePage = 'my-donations';
$pageHeading = 'My Donations';
$pageSubtitle = 'Track all food listings posted by your hotel.';

$statusFilter = strtoupper(trim((string) ($_GET['status'] ?? '')));
$search = trim((string) ($_GET['q'] ?? ''));

$sql = '
    SELECT d.*,
           (SELECT COUNT(*) FROM requests r WHERE r.donation_id = d.donation_id AND r.status = "PENDING") AS pending_count
    FROM donations d
    WHERE d.donor_id = ?
';
$types = 'i';
$params = [$donorId];

if (in_array($statusFilter, ['AVAILABLE', 'RESERVED', 'COMPLETED', 'EXPIRED', 'REMOVED'], true)) {
    $sql .= ' AND d.status = ?';
    $types .= 's';
    $params[] = $statusFilter;
}

if ($search !== '') {
    $sql .= ' AND (d.food_name LIKE ? OR d.pickup_location LIKE ?)';
    $like = '%' . $search . '%';
    $types .= 'ss';
    $params[] = $like;
    $params[] = $like;
}

$sql .= ' ORDER BY d.created_at DESC';
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$donations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="action-bar">
    <a href="<?= e(url('donor/add-donation.php')) ?>" class="btn btn-primary">+ Post New Donation</a>
</div>

<form method="get" class="filter-bar">
    <div class="filter-field">
        <label for="q">Search Food or Location</label>
        <input type="text" id="q" name="q" value="<?= e($search) ?>" placeholder="Search by food name...">
    </div>
    <div class="filter-field">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">All Statuses</option>
            <?php foreach (['AVAILABLE', 'RESERVED', 'COMPLETED', 'EXPIRED', 'REMOVED'] as $st): ?>
                <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filter-actions">
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <a href="<?= e(url('donor/my-donations.php')) ?>" class="btn btn-secondary btn-sm">Reset</a>
    </div>
</form>

<div class="panel">
    <div class="panel-header">
        <h2>Donation History (<?= count($donations) ?>)</h2>
    </div>
    <?php if (empty($donations)): ?>
        <div class="empty-state">
            <h3>No donations match your filter</h3>
            <p>Post extra food when available or clear your search filter.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Food</th>
                        <th>Category</th>
                        <th>Portions</th>
                        <th>Available Until</th>
                        <th>Pending Requests</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($donations as $d): ?>
                        <tr>
                            <td>
                                <strong><?= e($d['food_name']) ?></strong><br>
                                <small style="color: var(--slate-500);"><?= e($d['pickup_location']) ?></small>
                            </td>
                            <td><?= e($d['category']) ?></td>
                            <td><?= (int) $d['quantity'] ?></td>
                            <td><?= e(format_datetime($d['available_until'])) ?></td>
                            <td>
                                <?php if ((int) $d['pending_count'] > 0): ?>
                                    <span class="badge badge-warning"><?= (int) $d['pending_count'] ?> pending</span>
                                <?php else: ?>
                                    <span>0</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?= e(status_badge_class($d['status'])) ?>"><?= e($d['status']) ?></span></td>
                            <td>
                                <div class="table-actions">
                                    <a href="<?= e(url('donor/donation-details.php?id=' . (int) $d['donation_id'])) ?>" class="btn btn-sm btn-outline">Details</a>
                                    <?php if ($d['status'] === 'AVAILABLE'): ?>
                                        <form method="post" action="<?= e(url('actions/donation-action.php')) ?>" class="inline-form" data-confirm="Remove this food listing? Pending requests will be closed.">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="remove">
                                            <input type="hidden" name="donation_id" value="<?= (int) $d['donation_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Remove</button>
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
