<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('ADMIN');

$search = trim((string) ($_GET['q'] ?? ''));

$sql = "
    SELECT u.*,
           (SELECT COUNT(*) FROM requests r WHERE r.receiver_id = u.user_id) AS request_count
    FROM users u
    WHERE u.role = 'RECEIVER'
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
$ngos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'Manage NGOs — FoodShare';
$pageLayout = 'dashboard';
$activePage = 'manage-ngos';
$pageHeading = 'Manage NGOs / Receivers';
$pageSubtitle = 'Verify NGO accounts and manage access permissions.';

require_once __DIR__ . '/../includes/header.php';
?>

<form method="get" class="filter-bar">
    <div class="filter-field">
        <label for="q">Search NGOs</label>
        <input type="text" id="q" name="q" value="<?= e($search) ?>" placeholder="Search by NGO name, email, or address...">
    </div>
    <div class="filter-actions">
        <button type="submit" class="btn btn-primary btn-sm">Search</button>
        <a href="<?= e(url('admin/manage-ngos.php')) ?>" class="btn btn-secondary btn-sm">Reset</a>
    </div>
</form>

<div class="panel">
    <div class="panel-header">
        <h2>Registered NGOs (<?= count($ngos) ?>)</h2>
    </div>
    <?php if (empty($ngos)): ?>
        <div class="empty-state">
            <h3>No NGOs found</h3>
            <p>No receiver accounts match your search.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>NGO Name</th>
                        <th>Contact</th>
                        <th>Address</th>
                        <th>Requests</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ngos as $ngo):
                        $nextStatus = $ngo['status'] === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE';
                    ?>
                        <tr>
                            <td><strong><?= e($ngo['name']) ?></strong><br><small>Joined <?= e(format_date($ngo['created_at'])) ?></small></td>
                            <td><?= e($ngo['email']) ?><br><small><?= e($ngo['phone']) ?></small></td>
                            <td><?= e($ngo['address']) ?></td>
                            <td><?= (int) $ngo['request_count'] ?></td>
                            <td><span class="badge <?= e(status_badge_class($ngo['status'])) ?>"><?= e($ngo['status']) ?></span></td>
                            <td>
                                <form method="post" action="<?= e(url('actions/admin-action.php')) ?>" class="inline-form">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="toggle_user_status">
                                    <input type="hidden" name="user_id" value="<?= (int) $ngo['user_id'] ?>">
                                    <input type="hidden" name="status" value="<?= e($nextStatus) ?>">
                                    <input type="hidden" name="redirect_to" value="admin/manage-ngos.php">
                                    <button type="submit" class="btn btn-sm <?= $ngo['status'] === 'ACTIVE' ? 'btn-danger' : 'btn-primary' ?>">
                                        <?= $ngo['status'] === 'ACTIVE' ? 'Deactivate' : 'Activate' ?>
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
