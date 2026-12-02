<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('DONOR');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('donor/requests.php');
}

verify_csrf('donor/requests.php');

$donorId = (int) $_SESSION['user']['user_id'];
$requestId = (int) ($_POST['request_id'] ?? 0);
$returnTo = (string) ($_POST['return_to'] ?? '');

if ($requestId <= 0) {
    set_flash('error', 'Invalid request selected.');
    redirect('donor/requests.php');
}

$stmt = $conn->prepare('
    SELECT r.request_id, r.donation_id, r.status
    FROM requests r
    INNER JOIN donations d ON r.donation_id = d.donation_id
    WHERE r.request_id = ? AND d.donor_id = ?
    LIMIT 1
');
$stmt->bind_param('ii', $requestId, $donorId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    set_flash('error', 'Request not found.');
    redirect('donor/requests.php');
}

if ($row['status'] !== 'PENDING') {
    set_flash('warning', 'Only pending requests can be rejected.');
    redirect('donor/requests.php');
}

$upd = $conn->prepare("UPDATE requests SET status = 'REJECTED' WHERE request_id = ?");
$upd->bind_param('i', $requestId);
$upd->execute();
$upd->close();

set_flash('success', 'Request rejected.');

if ($returnTo === 'donation') {
    redirect('donor/donation-details.php?id=' . (int) $row['donation_id']);
}
redirect('donor/requests.php');
