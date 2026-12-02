<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
expire_old_donations($conn);

$pageTitle = 'FoodShare — Don\'t Waste Food. Share It.';
$pageLayout = 'public';
$activePage = 'home';

// Fetch live platform statistics
$stats = [
    'hotels' => 0,
    'ngos' => 0,
    'completed_donations' => 0,
    'portions_saved' => 0,
];

$res = $conn->query("SELECT role, COUNT(*) AS cnt FROM users WHERE status = 'ACTIVE' GROUP BY role");
while ($row = $res->fetch_assoc()) {
    if ($row['role'] === 'DONOR') {
        $stats['hotels'] = (int) $row['cnt'];
    } elseif ($row['role'] === 'RECEIVER') {
        $stats['ngos'] = (int) $row['cnt'];
    }
}

$res2 = $conn->query("SELECT COUNT(*) AS completed_cnt, COALESCE(SUM(quantity), 0) AS total_portions FROM donations WHERE status = 'COMPLETED'");
if ($row2 = $res2->fetch_assoc()) {
    $stats['completed_donations'] = (int) $row2['completed_cnt'];
    $stats['portions_saved'] = (int) $row2['total_portions'];
}

// Fetch up to 3 latest available donations for public preview
$stmt = $conn->prepare("
    SELECT d.donation_id, d.food_name, d.quantity, d.category, d.pickup_location, d.available_until, u.name AS donor_name
    FROM donations d
    INNER JOIN users u ON d.donor_id = u.user_id
    WHERE d.status = 'AVAILABLE' AND d.available_until >= NOW() AND u.status = 'ACTIVE'
    ORDER BY d.created_at DESC
    LIMIT 3
");
$stmt->execute();
$latestDonations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$user = current_user();
$donateHref = ($user && $user['role'] === 'DONOR') ? 'donor/add-donation.php' : 'register.php?role=DONOR';
$findHref = ($user && $user['role'] === 'RECEIVER') ? 'receiver/available-food.php' : 'register.php?role=RECEIVER';

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero-section">
    <div class="container hero-grid">
        <div>
            <span class="eyebrow">Zero Waste · Community Impact</span>
            <h1 class="hero-title">Don't Waste Food. <span>Share It.</span></h1>
            <p class="hero-lead">
                FoodShare bridges the gap between hotels and restaurants with surplus meals and verified NGOs serving local communities—fast, safe, and transparent.
            </p>
            <div class="hero-cta">
                <a href="<?= e(url($donateHref)) ?>" class="btn btn-primary">Donate Food (Hotels)</a>
                <a href="<?= e(url($findHref)) ?>" class="btn btn-outline">Find Food (NGOs)</a>
            </div>
            <div class="hero-trust">
                <span>✓ Role-Based Dashboards</span>
                <span>✓ Pickup Code Verification</span>
                <span>✓ Real-Time Availability</span>
            </div>
        </div>
        <div class="hero-visual">
            <img src="<?= e(url('assets/images/hero-foodshare.svg')) ?>" alt="FoodShare hotel to NGO donation flow">
        </div>
    </div>
</section>

<section class="section section-white" id="about-preview">
    <div class="container">
        <div class="section-header">
            <h2>About FoodShare</h2>
            <p>Every evening, quality surplus food from banquets, buffets, and kitchens goes untouched while nearby shelters work tirelessly to feed families.</p>
        </div>

        <div class="grid-3">
            <article class="card">
                <div class="step-badge">01</div>
                <h3>Hotels &amp; Restaurants (Donors)</h3>
                <p>Post surplus prepared meals or packed food in under a minute with portion counts, pickup location, and freshness deadline.</p>
            </article>
            <article class="card">
                <div class="step-badge">02</div>
                <h3>NGOs &amp; Shelters (Receivers)</h3>
                <p>Search available food by name, category, or neighborhood, submit a pickup request, and receive a unique verification code.</p>
            </article>
            <article class="card">
                <div class="step-badge">03</div>
                <h3>Verified Handover</h3>
                <p>Only one NGO request is accepted per donation. At collection, the hotel verifies the pickup code so every meal is safely tracked.</p>
            </article>
        </div>
    </div>
</section>

<section class="section" id="awareness">
    <div class="container">
        <div class="section-header">
            <h2>Why Reducing Food Waste Matters</h2>
            <p>FoodShare focuses on direct hotel-to-NGO coordination without middlemen or delivery delays.</p>
        </div>

        <div class="grid-2">
            <div class="card">
                <h3>The Hospitality Surplus Challenge</h3>
                <p>Events, buffets, and daily kitchen prep regularly produce wholesome surplus food. Without an organized channel, fresh meals are discarded within hours.</p>
                <p>FoodShare gives hospitality teams a structured dashboard to list excess food before it expires and track every completed donation.</p>
            </div>
            <div class="card">
                <h3>Direct &amp; Accountable Pickup</h3>
                <p>NGOs coordinate pickup directly with the hotel reception or service gate. Our built-in pickup code system prevents duplicate claims and ensures only the approved NGO collects the food.</p>
                <a href="<?= e(url('how-it-works.php')) ?>" class="btn btn-secondary btn-sm">Explore Full Workflow &rarr;</a>
            </div>
        </div>
    </div>
</section>

<?php if (!empty($latestDonations)): ?>
<section class="section section-white">
    <div class="container">
        <div class="section-header">
            <h2>Currently Available Food</h2>
            <p>Live surplus listings posted by partner hotels. Log in as an NGO to request pickup.</p>
        </div>

        <div class="grid-3">
            <?php foreach ($latestDonations as $item): ?>
                <article class="food-card">
                    <div class="food-card-img">
                        <img src="<?= e(category_image($item['category'])) ?>" alt="<?= e($item['category'] ?? 'Food') ?>">
                    </div>
                    <div class="food-card-body">
                        <div class="food-card-top">
                            <span class="badge badge-success">Available</span>
                            <small><?= e($item['category'] ?: 'General') ?></small>
                        </div>
                        <h3><?= e($item['food_name']) ?></h3>
                        <ul class="food-card-meta">
                            <li><strong>Donor:</strong> <?= e($item['donor_name']) ?></li>
                            <li><strong>Portions:</strong> <?= (int) $item['quantity'] ?></li>
                            <li><strong>Pickup:</strong> <?= e($item['pickup_location']) ?></li>
                            <li><strong>Valid Until:</strong> <?= e(format_datetime($item['available_until'])) ?></li>
                        </ul>
                        <div class="food-card-footer">
                            <a href="<?= e(url($user && $user['role'] === 'RECEIVER' ? 'receiver/food-details.php?id=' . (int) $item['donation_id'] : 'login.php')) ?>" class="btn btn-primary btn-sm btn-block">
                                <?= ($user && $user['role'] === 'RECEIVER') ? 'View &amp; Request' : 'NGO Login to Request' ?>
                            </a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section section-green">
    <div class="container">
        <div class="section-header">
            <h2>Live Platform Impact</h2>
            <p>Real-time statistics powered directly by our FoodShare MySQL database.</p>
        </div>

        <div class="grid-4">
            <div class="stat-tile">
                <div class="stat-value"><?= $stats['hotels'] ?></div>
                <div class="stat-label">Active Partner Hotels</div>
            </div>
            <div class="stat-tile">
                <div class="stat-value"><?= $stats['ngos'] ?></div>
                <div class="stat-label">Verified NGOs</div>
            </div>
            <div class="stat-tile">
                <div class="stat-value"><?= $stats['completed_donations'] ?></div>
                <div class="stat-label">Completed Donations</div>
            </div>
            <div class="stat-tile">
                <div class="stat-value"><?= $stats['portions_saved'] ?></div>
                <div class="stat-label">Food Portions Saved</div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
