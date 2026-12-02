<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('RECEIVER');
expire_old_donations($conn);

$searchName = trim((string) ($_GET['q'] ?? ''));
$categoryFilter = trim((string) ($_GET['category'] ?? ''));
$locationFilter = trim((string) ($_GET['location'] ?? ''));

$sql = "
    SELECT d.*, u.name AS donor_name, u.phone AS donor_phone
    FROM donations d
    INNER JOIN users u ON d.donor_id = u.user_id
    WHERE d.status = 'AVAILABLE' AND d.available_until >= NOW() AND u.status = 'ACTIVE'
";
$types = '';
$params = [];

if ($searchName !== '') {
    $sql .= ' AND (d.food_name LIKE ? OR d.description LIKE ? OR u.name LIKE ?)';
    $like = '%' . $searchName . '%';
    $types .= 'sss';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($categoryFilter !== '' && in_array($categoryFilter, food_categories(), true)) {
    $sql .= ' AND d.category = ?';
    $types .= 's';
    $params[] = $categoryFilter;
}

if ($locationFilter !== '') {
    $sql .= ' AND d.pickup_location LIKE ?';
    $types .= 's';
    $params[] = '%' . $locationFilter . '%';
}

$sql .= ' ORDER BY d.available_until ASC';

$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$donations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'Available Food — FoodShare';
$pageLayout = 'dashboard';
$activePage = 'available-food';
$pageHeading = 'Available Food Donations';
$pageSubtitle = 'Search surplus food by food name, category, or pickup location.';

require_once __DIR__ . '/../includes/header.php';
?>

<form method="get" class="filter-bar">
    <div class="filter-field">
        <label for="q">Food Name / Hotel</label>
        <input type="text" id="q" name="q" value="<?= e($searchName) ?>" placeholder="e.g. Veg Pulao, Bakery...">
    </div>
    <div class="filter-field">
        <label for="category">Category</label>
        <select id="category" name="category">
            <option value="">All Categories</option>
            <?php foreach (food_categories() as $cat): ?>
                <option value="<?= e($cat) ?>" <?= $categoryFilter === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filter-field">
        <label for="location">Pickup Location</label>
        <input type="text" id="location" name="location" value="<?= e($locationFilter) ?>" placeholder="e.g. Residency Road, Indiranagar...">
    </div>
    <div class="filter-actions">
        <button type="submit" class="btn btn-primary btn-sm">Search</button>
        <a href="<?= e(url('receiver/available-food.php')) ?>" class="btn btn-secondary btn-sm">Reset</a>
    </div>
</form>

<?php if (empty($donations)): ?>
    <div class="panel">
        <div class="empty-state">
            <h3>No available food listings found</h3>
            <p>Try adjusting your search keywords, category, or location filters.</p>
        </div>
    </div>
<?php else: ?>
    <div class="grid-3">
        <?php foreach ($donations as $item): ?>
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
                        <li><strong>Quantity:</strong> <?= (int) $item['quantity'] ?> portions</li>
                        <li><strong>Pickup:</strong> <?= e($item['pickup_location']) ?></li>
                        <li><strong>Valid Until:</strong> <?= e(format_datetime($item['available_until'])) ?></li>
                    </ul>
                    <div class="food-card-footer">
                        <a href="<?= e(url('receiver/food-details.php?id=' . (int) $item['donation_id'])) ?>" class="btn btn-primary btn-sm btn-block">View &amp; Request Food</a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
