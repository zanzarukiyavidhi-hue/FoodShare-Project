<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$pageTitle = $pageTitle ?? 'FoodShare — Don\'t Waste Food. Share It.';
$pageLayout = $pageLayout ?? 'public'; // 'public' | 'dashboard'
$activePage = $activePage ?? '';
$flash = get_flash();
$user = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <?php if ($pageLayout === 'dashboard'): ?>
        <link rel="stylesheet" href="<?= e(url('assets/css/dashboard.css')) ?>">
    <?php endif; ?>
</head>
<body class="<?= $pageLayout === 'dashboard' ? 'dashboard-body' : 'public-body' ?>">

<?php if ($pageLayout === 'public'): ?>
    <header class="site-header">
        <div class="container nav-container">
            <a href="<?= e(url('index.php')) ?>" class="brand-logo">
                <img src="<?= e(url('assets/images/logo.svg')) ?>" alt="FoodShare Logo" width="36" height="36">
                <span>Food<strong>Share</strong></span>
            </a>

            <button class="mobile-nav-toggle" id="mobileNavToggle" type="button" aria-label="Toggle navigation" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>

            <nav class="main-nav" id="mainNav">
                <a href="<?= e(url('index.php')) ?>" class="nav-link <?= $activePage === 'home' ? 'active' : '' ?>">Home</a>
                <a href="<?= e(url('about.php')) ?>" class="nav-link <?= $activePage === 'about' ? 'active' : '' ?>">About</a>
                <a href="<?= e(url('how-it-works.php')) ?>" class="nav-link <?= $activePage === 'how-it-works' ? 'active' : '' ?>">How It Works</a>
                <a href="<?= e(url('contact.php')) ?>" class="nav-link <?= $activePage === 'contact' ? 'active' : '' ?>">Contact</a>

                <div class="nav-actions">
                    <?php if ($user): ?>
                        <a href="<?= e(url(dashboard_path_for_role((string) $user['role']))) ?>" class="btn btn-primary btn-sm">
                            Dashboard
                        </a>
                        <a href="<?= e(url('actions/logout.php')) ?>" class="btn btn-outline btn-sm">Logout</a>
                    <?php else: ?>
                        <a href="<?= e(url('login.php')) ?>" class="nav-link <?= $activePage === 'login' ? 'active' : '' ?>">Login</a>
                        <a href="<?= e(url('register.php')) ?>" class="btn btn-primary btn-sm">Join FoodShare</a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>

    <?php if ($flash): ?>
        <div class="container flash-wrap">
            <div class="alert alert-<?= e($flash['type']) ?>" data-auto-dismiss="true">
                <span><?= e($flash['message']) ?></span>
                <button type="button" class="alert-close" aria-label="Close">&times;</button>
            </div>
        </div>
    <?php endif; ?>

<?php else:
    $role = strtoupper((string) ($user['role'] ?? ''));
    $navItems = [];
    if ($role === 'DONOR') {
        $navItems = [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => 'donor/dashboard.php', 'icon' => 'grid'],
            ['key' => 'add-donation', 'label' => 'Add Donation', 'href' => 'donor/add-donation.php', 'icon' => 'plus'],
            ['key' => 'my-donations', 'label' => 'My Donations', 'href' => 'donor/my-donations.php', 'icon' => 'box'],
            ['key' => 'requests', 'label' => 'Received Requests', 'href' => 'donor/requests.php', 'icon' => 'inbox'],
            ['key' => 'profile', 'label' => 'Hotel Profile', 'href' => 'donor/profile.php', 'icon' => 'user'],
        ];
    } elseif ($role === 'RECEIVER') {
        $navItems = [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => 'receiver/dashboard.php', 'icon' => 'grid'],
            ['key' => 'available-food', 'label' => 'Available Food', 'href' => 'receiver/available-food.php', 'icon' => 'search'],
            ['key' => 'my-requests', 'label' => 'My Requests', 'href' => 'receiver/my-requests.php', 'icon' => 'inbox'],
            ['key' => 'profile', 'label' => 'NGO Profile', 'href' => 'receiver/profile.php', 'icon' => 'user'],
        ];
    } elseif ($role === 'ADMIN') {
        $navItems = [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => 'admin/dashboard.php', 'icon' => 'grid'],
            ['key' => 'manage-hotels', 'label' => 'Manage Hotels', 'href' => 'admin/manage-hotels.php', 'icon' => 'building'],
            ['key' => 'manage-ngos', 'label' => 'Manage NGOs', 'href' => 'admin/manage-ngos.php', 'icon' => 'users'],
            ['key' => 'manage-donations', 'label' => 'Manage Donations', 'href' => 'admin/manage-donations.php', 'icon' => 'box'],
            ['key' => 'manage-requests', 'label' => 'Manage Requests', 'href' => 'admin/manage-requests.php', 'icon' => 'inbox'],
            ['key' => 'reports', 'label' => 'Reports', 'href' => 'admin/reports.php', 'icon' => 'flag'],
            ['key' => 'profile', 'label' => 'Admin Profile', 'href' => 'admin/profile.php', 'icon' => 'user'],
        ];
    }
?>
    <div class="dashboard-shell">
        <aside class="sidebar" id="dashboardSidebar">
            <div class="sidebar-header">
                <a href="<?= e(url('index.php')) ?>" class="brand-logo">
                    <img src="<?= e(url('assets/images/logo.svg')) ?>" alt="FoodShare Logo" width="34" height="34">
                    <span>Food<strong>Share</strong></span>
                </a>
                <button type="button" class="sidebar-close" id="sidebarClose" aria-label="Close menu">&times;</button>
            </div>

            <div class="sidebar-role-pill">
                <span class="role-dot"></span>
                <span><?= e(role_label($role)) ?></span>
            </div>

            <nav class="sidebar-nav">
                <?php foreach ($navItems as $item): ?>
                    <a href="<?= e(url($item['href'])) ?>" class="sidebar-link <?= $activePage === $item['key'] ? 'active' : '' ?>">
                        <span class="sidebar-icon" data-icon="<?= e($item['icon']) ?>"></span>
                        <span><?= e($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="sidebar-footer">
                <a href="<?= e(url('index.php')) ?>" class="sidebar-link">
                    <span class="sidebar-icon" data-icon="home"></span>
                    <span>Public Website</span>
                </a>
                <a href="<?= e(url('actions/logout.php')) ?>" class="sidebar-link sidebar-logout">
                    <span class="sidebar-icon" data-icon="logout"></span>
                    <span>Logout</span>
                </a>
            </div>
        </aside>

        <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

        <div class="dashboard-main">
            <header class="topbar">
                <div class="topbar-left">
                    <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Open sidebar">
                        <span></span><span></span><span></span>
                    </button>
                    <div>
                        <h1 class="topbar-title"><?= e($pageHeading ?? 'Dashboard') ?></h1>
                        <?php if (!empty($pageSubtitle)): ?>
                            <p class="topbar-subtitle"><?= e($pageSubtitle) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="topbar-right">
                    <div class="user-chip">
                        <span class="user-avatar"><?= e(strtoupper(substr((string) ($user['name'] ?? 'U'), 0, 1))) ?></span>
                        <div class="user-meta">
                            <strong><?= e($user['name'] ?? '') ?></strong>
                            <small><?= e($user['email'] ?? '') ?></small>
                        </div>
                    </div>
                </div>
            </header>

            <main class="dashboard-content">
                <?php if ($flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?>" data-auto-dismiss="true">
                        <span><?= e($flash['message']) ?></span>
                        <button type="button" class="alert-close" aria-label="Close">&times;</button>
                    </div>
                <?php endif; ?>
<?php endif; ?>
