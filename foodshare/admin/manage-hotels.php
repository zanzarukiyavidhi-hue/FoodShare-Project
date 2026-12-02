<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('ADMIN');

$search = trim((string) ($_GET['q'] ?? ''));

$sql = "
    SELECT u.*,
           (SELECT COUNT(*) FROM donations d WHERE d.donor_id = u.user_id) AS donation_count
    FROM users u
    WHERE u.role = 'DONOR'
";
$types = '';
$params = [];

if ($search !== '') {
    $sql .= ' AND (u.name LIKE ? OR u.email LIKE ? OR u.address LIKE ?)';
    $like = '%' . $search . '%';
    $types .= 'sss';
    $params = [$like, $like, $like];
}

$sql .= ' ORDER BY u.created_at DESC';
$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$hotels = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'Manage Hotels — FoodShare';
$pageLayout = 'dashboard';
$activePage = 'manage-hotels';
$pageHeading = 'Manage Hotels / Donors';
$pageSubtitle = 'View registered hotels and activate or deactivate accounts.';

require_once __DIR__ . '/../includes/header.php';
?>

<form method="get" class="filter-bar">
    <div class="filter-field">
        <label for="q">Search Hotels</label>
        <input type="text" id="q" name="q" value="<?= e($search) ?>" placeholder="Search by hotel name, email, or address...">
    </div>
    <div class="filter-actions">
        <button type="submit" class="btn btn-primary btn-sm">Search</button>
        <a href="<?= e(url('admin/manage-hotels.php')) ?>" class="btn btn-secondary btn-sm">Reset</a>
    </div>
</form>

<div class="panel">
    <div class="panel-header">
        <h2>Registered Hotels (<?= count($hotels) ?>)</h2>
    </div>
    <?php if (empty($hotels)): ?>
        <div class="empty-state">
            <h3>No hotels found</h3>
            <p>No donor accounts match your search.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Hotel Name</th>
                        <th>Contact</th>
                        <th>Address</th>
                        <th>Donations</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($hotels as $h):
                        $nextStatus = $h['status'] === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE';
                    ?>
                        <tr>
                            <td><strong><?= e($h['name']) ?></strong><br><small>Joined <?= e(format_date($h['created_at'])) ?></small></td>
                            <td><?= e($h['email']) ?><br><small><?= e($h['phone']) ?></small></td>
                            <td><?= e($h['address']) ?></td>
                            <td><?= (int) $h['donation_count'] ?></td>
                            <td><span class="badge <?= e(status_badge_class($h['status'])) ?>"><?= e($h['status']) ?></span></td>
                            <td>
                                <form method="post" action="<?= e(url('actions/admin-action.php')) ?>" class="inline-form">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="toggle_user_status">
                                    <input type="hidden" name="user_id" value="<?= (int) $h['user_id'] ?>">
                                    <input type="hidden" name="status" value="<?= e($nextStatus) ?>">
                                    <input type="hidden" name="redirect_to" value="admin/manage-hotels.php">
                                    <button type="submit" class="btn btn-sm <?= $h['status'] === 'ACTIVE' ? 'btn-danger' : 'btn-primary' ?>">
                                        <?= $h['status'] === 'ACTIVE' ? 'Deactivate' : 'Activate' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
