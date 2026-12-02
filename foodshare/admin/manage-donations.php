<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('ADMIN');
expire_old_donations($conn);

$statusFilter = strtoupper(trim((string) ($_GET['status'] ?? '')));
$search = trim((string) ($_GET['q'] ?? ''));

$sql = '
    SELECT d.*, u.name AS donor_name
    FROM donations d
    INNER JOIN users u ON d.donor_id = u.user_id
    WHERE 1=1
';
$types = '';
$params = [];

if (in_array($statusFilter, ['AVAILABLE', 'RESERVED', 'COMPLETED', 'EXPIRED', 'REMOVED'], true)) {
    $sql .= ' AND d.status = ?';
    $types .= 's';
    $params[] = $statusFilter;
}

if ($search !== '') {
    $sql .= ' AND (d.food_name LIKE ? OR u.name LIKE ? OR d.pickup_location LIKE ?)';
    $like = '%' . $search . '%';
    $types .= 'sss';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= ' ORDER BY d.created_at DESC';
$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$donations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'Manage Donations — FoodShare';
$pageLayout = 'dashboard';
$activePage = 'manage-donations';
$pageHeading = 'Manage Donations';
$pageSubtitle = 'Review all hotel food listings and approve or remove suspicious posts.';

require_once __DIR__ . '/../includes/header.php';
?>

<form method="get" class="filter-bar">
    <div class="filter-field">
        <label for="q">Search Food or Hotel</label>
        <input type="text" id="q" name="q" value="<?= e($search) ?>" placeholder="Food name, hotel, or pickup area...">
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
        <a href="<?= e(url('admin/manage-donations.php')) ?>" class="btn btn-secondary btn-sm">Reset</a>
    </div>
</form>

<div class="panel">
    <div class="panel-header">
        <h2>All Platform Donations (<?= count($donations) ?>)</h2>
    </div>
    <?php if (empty($donations)): ?>
        <div class="empty-state">
            <h3>No donations found</h3>
            <p>Try clearing your filter criteria.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Food &amp; Category</th>
                        <th>Hotel</th>
                        <th>Portions</th>
                        <th>Valid Until</th>
                        <th>Status</th>
                        <th>Moderation</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($donations as $d): ?>
                        <tr>
                            <td>#<?= (int) $d['donation_id'] ?></td>
                            <td>
                                <strong><?= e($d['food_name']) ?></strong><br>
                                <small><?= e($d['category']) ?> · <?= e($d['pickup_location']) ?></small>
                            </td>
                            <td><?= e($d['donor_name']) ?></td>
                            <td><?= (int) $d['quantity'] ?></td>
                            <td><?= e(format_datetime($d['available_until'])) ?></td>
                            <td><span class="badge <?= e(status_badge_class($d['status'])) ?>"><?= e($d['status']) ?></span></td>
                            <td>
                                <div class="table-actions">
                                    <?php if ($d['status'] !== 'REMOVED' && $d['status'] !== 'COMPLETED'): ?>
                                        <form method="post" action="<?= e(url('actions/admin-action.php')) ?>" class="inline-form" data-confirm="Remove this suspicious or invalid listing?">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="moderate_donation">
                                            <input type="hidden" name="donation_id" value="<?= (int) $d['donation_id'] ?>">
                                            <input type="hidden" name="status" value="REMOVED">
                                            <button type="submit" class="btn btn-sm btn-danger">Remove</button>
                                        </form>
                                    <?php elseif ($d['status'] === 'REMOVED'): ?>
                                        <form method="post" action="<?= e(url('actions/admin-action.php')) ?>" class="inline-form">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="moderate_donation">
                                            <input type="hidden" name="donation_id" value="<?= (int) $d['donation_id'] ?>">
                                            <input type="hidden" name="status" value="AVAILABLE">
                                            <button type="submit" class="btn btn-sm btn-primary">Approve / Restore</button>
                                        </form>
                                    <?php else: ?>
                                        <span>Locked</span>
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
