<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('RECEIVER');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('receiver/available-food.php');
}

verify_csrf('receiver/available-food.php');

$userId = (int) $_SESSION['user']['user_id'];
$donationId = (int) ($_POST['donation_id'] ?? 0);
$reason = trim((string) ($_POST['reason'] ?? ''));

if ($donationId <= 0 || $reason === '') {
    set_flash('error', 'Please enter a valid reason for reporting this listing.');
    redirect($donationId > 0 ? 'receiver/food-details.php?id=' . $donationId : 'receiver/available-food.php');
}

$check = $conn->prepare('SELECT donation_id FROM donations WHERE donation_id = ? LIMIT 1');
$check->bind_param('i', $donationId);
$check->execute();
if ($check->get_result()->num_rows === 0) {
    $check->close();
    set_flash('error', 'Donation not found.');
    redirect('receiver/available-food.php');
}
$check->close();

$stmt = $conn->prepare("INSERT INTO reports (reported_by, donation_id, reason, status) VALUES (?, ?, ?, 'OPEN')");
$stmt->bind_param('iis', $userId, $donationId, $reason);
$stmt->execute();
$stmt->close();

set_flash('success', 'Report submitted to the Admin team for review.');
redirect('receiver/food-details.php?id=' . $donationId);
