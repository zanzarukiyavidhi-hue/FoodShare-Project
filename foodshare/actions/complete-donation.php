<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_login();

$user = current_user();
$role = strtoupper((string) ($user['role'] ?? ''));
$userId = (int) ($user['user_id'] ?? 0);

if (!in_array($role, ['DONOR', 'RECEIVER'], true)) {
    set_flash('error', 'Unauthorized action.');
    redirect(dashboard_path_for_role($role));
}

$fallback = $role === 'DONOR' ? 'donor/requests.php' : 'receiver/my-requests.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($fallback);
}

verify_csrf($fallback);

$requestId = (int) ($_POST['request_id'] ?? 0);
$enteredCode = strtoupper(trim((string) ($_POST['pickup_code'] ?? '')));
$detailPage = ($role === 'DONOR' ? 'donor/request-details.php?id=' : 'receiver/request-details.php?id=') . $requestId;

if ($requestId <= 0 || $enteredCode === '') {
    set_flash('error', 'Please enter the pickup code to confirm collection.');
    redirect($requestId > 0 ? $detailPage : $fallback);
}

$conn->begin_transaction();
try {
    $stmt = $conn->prepare('
        SELECT r.request_id, r.donation_id, r.receiver_id, r.status AS request_status,
               d.donor_id, d.status AS donation_status,
               p.pickup_id, p.pickup_code, p.pickup_status
        FROM requests r
        INNER JOIN donations d ON r.donation_id = d.donation_id
        INNER JOIN pickups p ON r.request_id = p.request_id
        WHERE r.request_id = ?
        FOR UPDATE
    ');
    $stmt->bind_param('i', $requestId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        throw new RuntimeException('Pickup record not found.');
    }

    if ($role === 'DONOR' && (int) $row['donor_id'] !== $userId) {
        throw new RuntimeException('Access denied for this pickup.');
    }
    if ($role === 'RECEIVER' && (int) $row['receiver_id'] !== $userId) {
        throw new RuntimeException('Access denied for this pickup.');
    }

    if ($row['pickup_status'] === 'COLLECTED' || $row['request_status'] === 'COMPLETED') {
        $conn->commit();
        set_flash('info', 'This donation has already been marked as completed.');
        redirect($detailPage);
    }

    if ($row['request_status'] !== 'ACCEPTED') {
        throw new RuntimeException('Only accepted requests can be completed.');
    }

    if (strtoupper((string) $row['pickup_code']) !== $enteredCode) {
        throw new RuntimeException('Invalid pickup code. Please check the code and try again.');
    }

    $updPickup = $conn->prepare("UPDATE pickups SET pickup_status = 'COLLECTED', collected_at = NOW() WHERE pickup_id = ?");
    $updPickup->bind_param('i', $row['pickup_id']);
    $updPickup->execute();
    $updPickup->close();

    $updReq = $conn->prepare("UPDATE requests SET status = 'COMPLETED' WHERE request_id = ?");
    $updReq->bind_param('i', $requestId);
    $updReq->execute();
    $updReq->close();

    $updDon = $conn->prepare("UPDATE donations SET status = 'COMPLETED' WHERE donation_id = ?");
    $updDon->bind_param('i', $row['donation_id']);
    $updDon->execute();
    $updDon->close();

    $conn->commit();
    set_flash('success', 'Pickup verified! Donation is now marked as COMPLETED.');
} catch (Throwable $e) {
    $conn->rollback();
    set_flash('error', $e->getMessage());
}

redirect($detailPage);
