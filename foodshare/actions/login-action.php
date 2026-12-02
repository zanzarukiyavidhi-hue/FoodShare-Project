<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php');
}

$loginSource = (string) ($_POST['login_source'] ?? 'public');
$redirectBack = $loginSource === 'admin' ? 'admin/login.php' : 'login.php';

verify_csrf($redirectBack);

$email = trim((string) ($_POST['email'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    set_old_input(['email' => $email]);
    set_flash('error', 'Please enter a valid email address and password.');
    redirect($redirectBack);
}

$stmt = $conn->prepare('SELECT user_id, name, email, password, role, status FROM users WHERE email = ? LIMIT 1');
$stmt->bind_param('s', $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user || !password_verify($password, $user['password'])) {
    set_old_input(['email' => $email]);
    set_flash('error', 'Invalid email or password.');
    redirect($redirectBack);
}

if ($loginSource === 'admin' && ($user['role'] !== 'ADMIN' || strtolower($user['email']) !== 'admin@gmail.com')) {
    set_old_input(['email' => $email]);
    set_flash('error', 'This login page is restricted to the fixed Admin account only.');
    redirect('admin/login.php');
}

if ($user['status'] !== 'ACTIVE') {
    set_old_input(['email' => $email]);
    set_flash('error', 'Your account is currently inactive. Please contact the administrator.');
    redirect($redirectBack);
}

session_regenerate_id(true);
$_SESSION['user'] = [
    'user_id' => (int) $user['user_id'],
    'name' => $user['name'],
    'email' => $user['email'],
    'role' => $user['role'],
    'status' => $user['status'],
];

clear_old_input();
set_flash('success', 'Welcome back, ' . $user['name'] . '!');
redirect(dashboard_path_for_role((string) $user['role']));
