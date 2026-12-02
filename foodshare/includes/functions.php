<?php
declare(strict_types=1);

/**
 * Escape output for safe HTML rendering.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Build an application URL relative to BASE_URL.
 */
function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    if ($clean === '') {
        return BASE_URL === '' ? '/' : BASE_URL . '/';
    }
    return BASE_URL . '/' . $clean;
}

/**
 * Redirect to a path inside the application and stop execution.
 */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/**
 * Store a one-time flash notification in the session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * Retrieve and clear the current flash notification.
 */
function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Generate or return the session CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate the CSRF token on POST submissions.
 */
function verify_csrf(?string $redirectOnFail = null): void
{
    $submitted = (string) ($_POST['csrf_token'] ?? '');
    $expected = (string) ($_SESSION['csrf_token'] ?? '');
    if ($expected === '' || !hash_equals($expected, $submitted)) {
        set_flash('error', 'Security verification failed. Please try submitting the form again.');
        redirect($redirectOnFail ?? 'index.php');
    }
}

/**
 * Save old form inputs into session before redirecting back on error.
 */
function set_old_input(array $input): void
{
    unset($input['password'], $input['confirm_password'], $input['current_password'], $input['new_password'], $input['csrf_token']);
    $_SESSION['old_input'] = $input;
}

/**
 * Read old form input value and escape it.
 */
function old(string $key, string $default = ''): string
{
    $val = $_SESSION['old_input'][$key] ?? $default;
    return e((string) $val);
}

/**
 * Clear stored old form inputs after rendering.
 */
function clear_old_input(): void
{
    unset($_SESSION['old_input']);
}

/**
 * Standard list of supported food categories.
 */
function food_categories(): array
{
    return [
        'Vegetarian',
        'Non-Vegetarian',
        'Bakery',
        'Packed Meals',
        'Beverages',
        'Fruits & Produce',
    ];
}

/**
 * Map a food category to its matching local SVG illustration.
 */
function category_image(?string $category): string
{
    $map = [
        'Vegetarian' => 'assets/images/food-veg.svg',
        'Non-Vegetarian' => 'assets/images/food-nonveg.svg',
        'Bakery' => 'assets/images/food-bakery.svg',
        'Packed Meals' => 'assets/images/food-packed.svg',
        'Beverages' => 'assets/images/food-beverage.svg',
        'Fruits & Produce' => 'assets/images/food-veg.svg',
    ];
    return url($map[$category ?? ''] ?? 'assets/images/food-packed.svg');
}

/**
 * Return CSS badge class for a status value.
 */
function status_badge_class(string $status): string
{
    return match (strtoupper($status)) {
        'AVAILABLE', 'ACTIVE', 'COMPLETED', 'COLLECTED', 'RESOLVED' => 'badge-success',
        'PENDING', 'OPEN', 'RESERVED', 'ACCEPTED' => 'badge-warning',
        'REJECTED', 'REMOVED', 'INACTIVE', 'EXPIRED' => 'badge-danger',
        default => 'badge-neutral',
    };
}

/**
 * Format MySQL DATETIME/TIMESTAMP nicely for UI display.
 */
function format_datetime(?string $datetime): string
{
    if (!$datetime) {
        return '—';
    }
    $ts = strtotime($datetime);
    return $ts ? date('d M Y, h:i A', $ts) : e($datetime);
}

/**
 * Format MySQL DATETIME/TIMESTAMP as date only.
 */
function format_date(?string $datetime): string
{
    if (!$datetime) {
        return '—';
    }
    $ts = strtotime($datetime);
    return $ts ? date('d M Y', $ts) : e($datetime);
}

/**
 * Return dashboard path for each user role.
 */
function dashboard_path_for_role(string $role): string
{
    return match (strtoupper($role)) {
        'DONOR' => 'donor/dashboard.php',
        'RECEIVER' => 'receiver/dashboard.php',
        'ADMIN' => 'admin/dashboard.php',
        default => 'index.php',
    };
}

/**
 * Return human-readable label for a role.
 */
function role_label(string $role): string
{
    return match (strtoupper($role)) {
        'DONOR' => 'Hotel / Donor',
        'RECEIVER' => 'NGO / Receiver',
        'ADMIN' => 'Administrator',
        default => 'Member',
    };
}

/**
 * Automatically transition past-due AVAILABLE donations to EXPIRED.
 */
function expire_old_donations(mysqli $conn): void
{
    $conn->query("UPDATE donations SET status = 'EXPIRED' WHERE status = 'AVAILABLE' AND available_until < NOW()");
}

/**
 * Generate a unique pickup verification code like FS4821.
 */
function generate_pickup_code(mysqli $conn): string
{
    $stmt = $conn->prepare('SELECT pickup_id FROM pickups WHERE pickup_code = ? LIMIT 1');
    for ($i = 0; $i < 20; $i++) {
        $code = 'FS' . random_int(1000, 9999);
        $stmt->bind_param('s', $code);
        $stmt->execute();
        if ($stmt->get_result()->num_rows === 0) {
            $stmt->close();
            return $code;
        }
    }
    $stmt->close();
    return 'FS' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
}
