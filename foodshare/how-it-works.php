<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'How FoodShare Works';
$pageLayout = 'public';
$activePage = 'how-it-works';

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <span class="eyebrow">Step-by-Step Guide</span>
        <h1>How FoodShare Connects Hotels &amp; NGOs</h1>
        <p>From posting extra meals to verifying the pickup code at the hotel gate, every step is tracked cleanly.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="grid-3">
            <div class="card">
                <div class="step-badge">1</div>
                <h3>Hotel Registers &amp; Posts</h3>
                <p>A hotel or restaurant signs up as a <strong>Donor</strong> and fills out the Add Donation form with food name, portions, category, pickup gate, and valid-until time.</p>
            </div>
            <div class="card">
                <div class="step-badge">2</div>
                <h3>NGO Searches &amp; Requests</h3>
                <p>A verified <strong>NGO (Receiver)</strong> filters available food by name, category, or city area and submits a pickup request.</p>
            </div>
            <div class="card">
                <div class="step-badge">3</div>
                <h3>Hotel Accepts Request</h3>
                <p>The hotel reviews incoming requests and clicks <strong>Accept</strong>. FoodShare generates a unique pickup code (e.g., <code>FS4821</code>) and rejects duplicate pending requests.</p>
            </div>
            <div class="card">
                <div class="step-badge">4</div>
                <h3>NGO Collects Food</h3>
                <p>The NGO visits the hotel's pickup location before the expiry time and presents the pickup code to the hotel staff.</p>
            </div>
            <div class="card">
                <div class="step-badge">5</div>
                <h3>Code Verified &amp; Completed</h3>
                <p>The hotel verifies the pickup code in their dashboard (or the NGO confirms collection with the code), marking both the donation and pickup as <strong>COMPLETED</strong>.</p>
            </div>
            <div class="card">
                <div class="step-badge">6</div>
                <h3>Admin Oversight</h3>
                <p>The Admin monitors platform metrics, manages hotel/NGO account status, reviews reports, and removes suspicious listings.</p>
            </div>
        </div>

        <div style="text-align: center; margin-top: 38px;">
            <a href="<?= e(url('register.php')) ?>" class="btn btn-primary">Create Your Account</a>
            <a href="<?= e(url('login.php')) ?>" class="btn btn-outline" style="margin-left: 10px;">Login to Dashboard</a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
