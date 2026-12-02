<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('ADMIN');
expire_old_donations($conn);

$pageTitle = 'Admin Dashboard — FoodShare';
$pageLayout = 'dashboard';
$activePage = 'dashboard';
$pageHeading = 'Admin Control Center';
$pageSubtitle = 'Monitor hotels, NGOs, donations, requests, and moderation reports.';

$stats = [
    'hotels' => 0,
    'ngos' => 0,
    'total_donations' => 0,
    'completed_donations' => 0,
    'portions_saved' => 0,
    'open_reports' => 0,
];

$resUsers = $conn->query("SELECT role, COUNT(*) AS cnt FROM users GROUP BY role");
while ($row = $resUsers->fetch_assoc()) {
    if ($row['role'] === 'DONOR') $stats['hotels'] = (int) $row['cnt'];
    if ($row['role'] === 'RECEIVER') $stats['ngos'] = (int) $row['cnt'];
}

$resDon = $conn->query("
    SELECT COUNT(*) AS total_don,
           SUM(CASE WHEN status = 'COMPLETED' THEN 1 ELSE 0 END) AS completed_don,
           COALESCE(SUM(CASE WHEN status = 'COMPLETED' THEN quantity ELSE 0 END), 0) AS portions_saved
    FROM donations
");
if ($row = $resDon->fetch_assoc()) {
    $stats['total_donations'] = (int) $row['total_don'];
    $stats['completed_donations'] = (int) ($row['completed_don'] ?? 0);
    $stats['portions_saved'] = (int) ($row['portions_saved'] ?? 0);
}

$resRep = $conn->query("SELECT COUNT(*) AS cnt FROM reports WHERE status = 'OPEN'");
$stats['open_reports'] = (int) ($resRep->fetch_assoc()['cnt'] ?? 0);

// Recent donations across platform
$recentDonations = $conn->query('
    SELECT d.donation_id, d.food_name, d.quantity, d.status, d.created_at, u.name AS donor_name
    FROM donations d
    INNER JOIN users u ON d.donor_id = u.user_id
    ORDER BY d.created_at DESC
    LIMIT 5
')->fetch_all(MYSQLI_ASSOC);

// Open reports
$openReports = $conn->query("
    SELECT rp.*, u.name AS reporter_name, d.food_name
    FROM reports rp
    INNER JOIN users u ON rp.reported_by = u.user_id
    INNER JOIN donations d ON rp.donation_id = d.donation_id
    WHERE rp.status = 'OPEN'
    ORDER BY rp.created_at DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-label">Total Hotels</div>
        <div class="stat-card-value"><?= $stats['hotels'] ?></div>
        <div class="stat-card-note">Registered donors</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">Total NGOs</div>
        <div class="stat-card-value"><?= $stats['ngos'] ?></div>
        <div class="stat-card-note">Registered receivers</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">Total Donations</div>
        <div class="stat-card-value"><?= $stats['total_donations'] ?></div>
        <div class="stat-card-note">All listings posted</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">Completed Donations</div>
        <div class="stat-card-value"><?= $stats['completed_donations'] ?></div>
        <div class="stat-card-note">Verified collections</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">Total Food Portions Saved</div>
        <div class="stat-card-value"><?= $stats['portions_saved'] ?></div>
        <div class="stat-card-note">Meals delivered to NGOs</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">Open Reports</div>
        <div class="stat-card-value"><?= $stats['open_reports'] ?></div>
        <div class="stat-card-note">Needs admin review</div>
    </div>
</div>

<div class="panel">
    <div class="panel-header">
        <h2>Open Reports</h2>
        <a href="<?= e(url('admin/reports.php')) ?>" class="btn btn-sm btn-secondary">Manage Reports</a>
    </div>
    <?php if (empty($openReports)): ?>
        <div class="empty-state">
            <h3>No open reports</h3>
            <p>All flagged listings have been resolved.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Reported Food</th>
                        <th>Reported By</th>
                        <th>Reason</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($openReports as $rep): ?>
                        <tr>
                            <td><strong><?= e($rep['food_name']) ?></strong></td>
                            <td><?= e($rep['reporter_name']) ?></td>
                            <td><?= e($rep['reason']) ?></td>
                            <td><?= e(format_datetime($rep['created_at'])) ?></td>
                            <td><a href="<?= e(url('admin/reports.php')) ?>" class="btn btn-sm btn-outline">Review</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-header">
        <h2>Latest Donations</h2>
        <a href="<?= e(url('admin/manage-donations.php')) ?>" class="btn btn-sm btn-secondary">Manage All</a>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Food Item</th>
                    <th>Hotel</th>
                    <th>Portions</th>
                    <th>Posted</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentDonations as $d): ?>
                    <tr>
                        <td><strong><?= e($d['food_name']) ?></strong></td>
                        <td><?= e($d['donor_name']) ?></td>
                        <td><?= (int) $d['quantity'] ?></td>
                        <td><?= e(format_datetime($d['created_at'])) ?></td>
                        <td><span class="badge <?= e(status_badge_class($d['status'])) ?>"><?= e($d['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
