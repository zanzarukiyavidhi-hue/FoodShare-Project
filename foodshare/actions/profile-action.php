<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_login();

$user = current_user();
$role = strtoupper((string) $user['role']);
$userId = (int) $user['user_id'];

$profilePage = match ($role) {
    'DONOR' => 'donor/profile.php',
    'RECEIVER' => 'receiver/profile.php',
    'ADMIN' => 'admin/profile.php',
    default => 'index.php',
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($profilePage);
}

verify_csrf($profilePage);

$name = trim((string) ($_POST['name'] ?? ''));
$phone = trim((string) ($_POST['phone'] ?? ''));
$address = trim((string) ($_POST['address'] ?? ''));
$currentPassword = (string) ($_POST['current_password'] ?? '');
$newPassword = (string) ($_POST['new_password'] ?? '');

if ($name === '' || $phone === '' || $address === '') {
    set_flash('error', 'Name, phone number, and address are required.');
    redirect($profilePage);
}

if (strlen($phone) > 15) {
    set_flash('error', 'Phone number cannot exceed 15 characters.');
    redirect($profilePage);
}

if ($newPassword !== '') {
    if (strlen($newPassword) < 6) {
        set_flash('error', 'New password must be at least 6 characters.');
        redirect($profilePage);
    }

    $pwdStmt = $conn->prepare('SELECT password FROM users WHERE user_id = ? LIMIT 1');
    $pwdStmt->bind_param('i', $userId);
    $pwdStmt->execute();
    $row = $pwdStmt->get_result()->fetch_assoc();
    $pwdStmt->close();

    if (!$row || !password_verify($currentPassword, $row['password'])) {
        set_flash('error', 'Current password is incorrect.');
        redirect($profilePage);
    }

    $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
    $upd = $conn->prepare('UPDATE users SET name = ?, phone = ?, address = ?, password = ? WHERE user_id = ?');
    $upd->bind_param('ssssi', $name, $phone, $address, $newHash, $userId);
    $upd->execute();
    $upd->close();
} else {
    $upd = $conn->prepare('UPDATE users SET name = ?, phone = ?, address = ? WHERE user_id = ?');
    $upd->bind_param('sssi', $name, $phone, $address, $userId);
    $upd->execute();
    $upd->close();
}

$_SESSION['user']['name'] = $name;
set_flash('success', 'Profile updated successfully.');
redirect($profilePage);
