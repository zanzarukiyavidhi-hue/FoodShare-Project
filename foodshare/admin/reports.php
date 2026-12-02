<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('ADMIN');

$statusFilter = strtoupper(trim((string) ($_GET['status'] ?? '')));

$sql = '
    SELECT rp.*, reporter.name AS reporter_name, reporter.role AS reporter_role,
           d.food_name, d.status AS donation_status, donor.name AS donor_name
    FROM reports rp
    INNER JOIN users reporter ON rp.reported_by = reporter.user_id
    INNER JOIN donations d ON rp.donation_id = d.donation_id
    INNER JOIN users donor ON d.donor_id = donor.user_id
    WHERE 1=1
';
$types = '';
$params = [];

if (in_array($statusFilter, ['OPEN', 'RESOLVED'], true)) {
    $sql .= ' AND rp.status = ?';
    $types .= 's';
    $params[] = $statusFilter;
}

$sql .= ' ORDER BY rp.status ASC, rp.created_at DESC';
$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$reports = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'Reports — FoodShare';
$pageLayout = 'dashboard';
$activePage = 'reports';
$pageHeading = 'Listing Reports & Complaints';
$pageSubtitle = 'Investigate suspicious food listings and resolve NGO reports.';

require_once __DIR__ . '/../includes/header.php';
?>

<form method="get" class="filter-bar">
    <div class="filter-field" style="max-width: 240px;">
        <label for="status">Report Status</label>
        <select id="status" name="status">
            <option value="">All Reports</option>
            <option value="OPEN" <?= $statusFilter === 'OPEN' ? 'selected' : '' ?>>OPEN</option>
            <option value="RESOLVED" <?= $statusFilter === 'RESOLVED' ? 'selected' : '' ?>>RESOLVED</option>
        </select>
    </div>
    <div class="filter-actions">
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <a href="<?= e(url('admin/reports.php')) ?>" class="btn btn-secondary btn-sm">Reset</a>
    </div>
</form>

<div class="panel">
    <div class="panel-header">
        <h2>Submitted Reports (<?= count($reports) ?>)</h2>
    </div>
    <?php if (empty($reports)): ?>
        <div class="empty-state">
            <h3>No reports found</h3>
            <p>Everything looks healthy across the platform.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Donation &amp; Hotel</th>
                        <th>Reported By</th>
                        <th>Reason</th>
                        <th>Report Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reports as $rep): ?>
                        <tr>
                            <td>#<?= (int) $rep['report_id'] ?></td>
                            <td>
                                <strong><?= e($rep['food_name']) ?></strong><br>
                                <small>Hotel: <?= e($rep['donor_name']) ?> · <span class="badge <?= e(status_badge_class($rep['donation_status'])) ?>"><?= e($rep['donation_status']) ?></span></small>
                            </td>
                            <td><?= e($rep['reporter_name']) ?><br><small><?= e(format_datetime($rep['created_at'])) ?></small></td>
                            <td style="max-width: 300px;"><?= e($rep['reason']) ?></td>
                            <td><span class="badge <?= e(status_badge_class($rep['status'])) ?>"><?= e($rep['status']) ?></span></td>
                            <td>
                                <?php if ($rep['status'] === 'OPEN'): ?>
                                    <div class="table-actions">
                                        <form method="post" action="<?= e(url('actions/admin-action.php')) ?>" class="inline-form">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="resolve_report">
                                            <input type="hidden" name="report_id" value="<?= (int) $rep['report_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-primary">Mark Resolved</button>
                                        </form>
                                        <?php if ($rep['donation_status'] !== 'REMOVED' && $rep['donation_status'] !== 'COMPLETED'): ?>
                                            <form method="post" action="<?= e(url('actions/admin-action.php')) ?>" class="inline-form" data-confirm="Resolve report AND remove the flagged donation?">
                                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                                <input type="hidden" name="action" value="resolve_report">
                                                <input type="hidden" name="report_id" value="<?= (int) $rep['report_id'] ?>">
                                                <input type="hidden" name="remove_donation" value="1">
                                                <button type="submit" class="btn btn-sm btn-danger">Resolve &amp; Remove Food</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <span>Completed</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
