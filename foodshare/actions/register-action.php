<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('register.php');
}

verify_csrf('register.php');

$role = strtoupper(trim((string) ($_POST['role'] ?? '')));
$name = trim((string) ($_POST['name'] ?? ''));
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$phone = trim((string) ($_POST['phone'] ?? ''));
$address = trim((string) ($_POST['address'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$confirmPassword = (string) ($_POST['confirm_password'] ?? '');

// Public registration only allows DONOR (Hotel) or RECEIVER (NGO)
if (!in_array($role, ['DONOR', 'RECEIVER'], true)) {
    set_old_input($_POST);
    set_flash('error', 'Please choose a valid account role (Hotel or NGO).');
    redirect('register.php');
}

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '' || $address === '') {
    set_old_input($_POST);
    set_flash('error', 'All profile fields are required with a valid email address.');
    redirect('register.php');
}

if (strlen($phone) > 15) {
    set_old_input($_POST);
    set_flash('error', 'Phone number cannot exceed 15 characters.');
    redirect('register.php');
}

if (strlen($password) < 6) {
    set_old_input($_POST);
    set_flash('error', 'Password must be at least 6 characters long.');
    redirect('register.php');
}

if ($password !== $confirmPassword) {
    set_old_input($_POST);
    set_flash('error', 'Password and Confirm Password do not match.');
    redirect('register.php');
}

// Check duplicate email
$checkStmt = $conn->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
$checkStmt->bind_param('s', $email);
$checkStmt->execute();
if ($checkStmt->get_result()->num_rows > 0) {
    $checkStmt->close();
    set_old_input($_POST);
    set_flash('error', 'An account with that email already exists. Please log in instead.');
    redirect('register.php');
}
$checkStmt->close();

$hashedPassword = password_hash($password, PASSWORD_BCRYPT);
$status = 'ACTIVE';

$insertStmt = $conn->prepare('INSERT INTO users (name, email, password, phone, address, role, status) VALUES (?, ?, ?, ?, ?, ?, ?)');
$insertStmt->bind_param('sssssss', $name, $email, $hashedPassword, $phone, $address, $role, $status);
$insertStmt->execute();
$newUserId = (int) $insertStmt->insert_id;
$insertStmt->close();

session_regenerate_id(true);
$_SESSION['user'] = [
    'user_id' => $newUserId,
    'name' => $name,
    'email' => $email,
    'role' => $role,
    'status' => $status,
];

clear_old_input();
set_flash('success', 'Registration successful! Welcome to your FoodShare dashboard.');
redirect(dashboard_path_for_role($role));
