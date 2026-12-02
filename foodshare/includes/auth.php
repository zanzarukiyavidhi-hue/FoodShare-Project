<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

/**
 * Check if a user is currently authenticated.
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['user']['user_id']) && !empty($_SESSION['user']['role']);
}

/**
 * Return the authenticated user array or null.
 */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/**
 * Require an authenticated and ACTIVE account.
 */
function require_login(): void
{
    global $conn;

    if (!is_logged_in()) {
        set_flash('warning', 'Please log in to continue.');
        redirect('login.php');
    }

    $userId = (int) $_SESSION['user']['user_id'];
    $stmt = $conn->prepare('SELECT user_id, name, email, role, status FROM users WHERE user_id = ? LIMIT 1');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user || $user['status'] !== 'ACTIVE') {
        unset($_SESSION['user']);
        set_flash('error', 'Your account is inactive or unavailable. Please contact support.');
        redirect('login.php');
    }

    $_SESSION['user']['name'] = $user['name'];
    $_SESSION['user']['email'] = $user['email'];
    $_SESSION['user']['role'] = $user['role'];
    $_SESSION['user']['status'] = $user['status'];
}

/**
 * Enforce strict role-based dashboard access.
 */
function require_role(string $expectedRole): void
{
    require_login();

    $actualRole = strtoupper((string) ($_SESSION['user']['role'] ?? ''));
    $expected = strtoupper($expectedRole);

    if ($actualRole !== $expected) {
        set_flash('error', 'Access denied: you cannot open another role\'s dashboard.');
        redirect(dashboard_path_for_role($actualRole));
    }
}

/**
 * Redirect already logged-in users away from guest-only pages.
 */
function redirect_if_authenticated(): void
{
    if (is_logged_in()) {
        redirect(dashboard_path_for_role((string) $_SESSION['user']['role']));
    }
}
