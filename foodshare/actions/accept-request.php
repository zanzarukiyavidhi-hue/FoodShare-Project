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

$conn->begin_transaction();
try {
    // Lock request and its parent donation row
    $stmt = $conn->prepare('
        SELECT r.request_id, r.donation_id, r.status AS request_status, d.donor_id, d.status AS donation_status, d.available_until
        FROM requests r
        INNER JOIN donations d ON r.donation_id = d.donation_id
        WHERE r.request_id = ? AND d.donor_id = ?
        FOR UPDATE
    ');
    $stmt->bind_param('ii', $requestId, $donorId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        throw new RuntimeException('Request not found or does not belong to your hotel.');
    }

    if ($row['request_status'] !== 'PENDING') {
        throw new RuntimeException('This request has already been processed.');
    }

    if ($row['donation_status'] !== 'AVAILABLE') {
        throw new RuntimeException('This donation is no longer available to accept.');
    }

    if (strtotime((string) $row['available_until']) <= time()) {
        $expStmt = $conn->prepare("UPDATE donations SET status = 'EXPIRED' WHERE donation_id = ?");
        $expStmt->bind_param('i', $row['donation_id']);
        $expStmt->execute();
        $expStmt->close();
        $conn->commit();
        set_flash('error', 'This donation has already expired.');
        redirect('donor/requests.php');
    }

    $donationId = (int) $row['donation_id'];

    // 1. Accept chosen request
    $accStmt = $conn->prepare("UPDATE requests SET status = 'ACCEPTED' WHERE request_id = ?");
    $accStmt->bind_param('i', $requestId);
    $accStmt->execute();
    $accStmt->close();

    // 2. Reject all other pending requests for the same donation
    $rejStmt = $conn->prepare("UPDATE requests SET status = 'REJECTED' WHERE donation_id = ? AND request_id <> ? AND status = 'PENDING'");
    $rejStmt->bind_param('ii', $donationId, $requestId);
    $rejStmt->execute();
    $rejStmt->close();

    // 3. Reserve the donation
    $donStmt = $conn->prepare("UPDATE donations SET status = 'RESERVED' WHERE donation_id = ?");
    $donStmt->bind_param('i', $donationId);
    $donStmt->execute();
    $donStmt->close();

    // 4. Create unique pickup code record
    $pickupCode = generate_pickup_code($conn);
    $pickStmt = $conn->prepare("INSERT INTO pickups (request_id, pickup_code, pickup_status) VALUES (?, ?, 'PENDING')");
    $pickStmt->bind_param('is', $requestId, $pickupCode);
    $pickStmt->execute();
    $pickStmt->close();

    $conn->commit();
    set_flash('success', 'Request accepted! Pickup code ' . $pickupCode . ' has been generated and other pending requests were closed.');
} catch (Throwable $e) {
    $conn->rollback();
    set_flash('error', $e->getMessage());
}

if ($returnTo === 'donation' && !empty($row['donation_id'])) {
    redirect('donor/donation-details.php?id=' . (int) $row['donation_id']);
}
redirect('donor/request-details.php?id=' . $requestId);
