<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'About FoodShare — Our Mission';
$pageLayout = 'public';
$activePage = 'about';

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <span class="eyebrow">About Us</span>
        <h1>Turning Hotel Surplus Into Shared Meals</h1>
        <p>FoodShare is a structured web platform built to eliminate preventable food waste in hospitality and empower NGOs with timely, verified food pickups.</p>
    </div>
</section>

<section class="section">
    <div class="container grid-2">
        <div class="card">
            <h2>Our Mission</h2>
            <p>Every day, hotels, banquet halls, and restaurants finish service with safe, untouched food that often gets thrown away simply because there is no fast coordination channel.</p>
            <p>FoodShare provides a dedicated digital bridge where donors post surplus meals with clear expiry windows and NGOs claim them immediately for local distribution.</p>
        </div>
        <div class="card">
            <h2>Three Dedicated Roles</h2>
            <p><strong>Donors (Hotels &amp; Restaurants):</strong> Post donations, inspect NGO requests, approve one receiver, and verify pickup codes at handover.</p>
            <p><strong>Receivers (NGOs):</strong> Search available food by location and category, request portions, and collect directly from the hotel.</p>
            <p><strong>Admin:</strong> Monitors hotels, NGOs, donations, requests, and user reports to keep the community safe and reliable.</p>
        </div>
    </div>
</section>

<section class="section section-white">
    <div class="container">
        <div class="section-header">
            <h2>Platform Principles</h2>
            <p>Clear boundaries keep FoodShare fast, lightweight, and reliable for every participant.</p>
        </div>
        <div class="grid-3">
            <div class="card">
                <h3>Direct Self-Pickup</h3>
                <p>FoodShare connects hotels and NGOs directly. The platform does not operate delivery vehicles; NGOs collect food directly from the donor's specified pickup gate.</p>
            </div>
            <div class="card">
                <h3>Single-Claim Protection</h3>
                <p>Once a hotel accepts an NGO's request, other pending requests for that donation are automatically closed and a unique pickup code is issued.</p>
            </div>
            <div class="card">
                <h3>Quality &amp; Safety</h3>
                <p>Every listing includes an availability deadline, and NGOs can flag suspicious or expired listings for immediate admin review.</p>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
