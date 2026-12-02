<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('RECEIVER');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('receiver/available-food.php');
}

verify_csrf('receiver/available-food.php');

$receiverId = (int) $_SESSION['user']['user_id'];
$donationId = (int) ($_POST['donation_id'] ?? 0);
$quantity = (int) ($_POST['quantity'] ?? 0);

if ($donationId <= 0 || $quantity <= 0) {
    set_flash('error', 'Please enter a valid portion quantity.');
    redirect($donationId > 0 ? 'receiver/food-details.php?id=' . $donationId : 'receiver/available-food.php');
}

$conn->begin_transaction();
try {
    $stmt = $conn->prepare('
        SELECT d.donation_id, d.quantity, d.status, d.available_until, u.status AS donor_status
        FROM donations d
        INNER JOIN users u ON d.donor_id = u.user_id
        WHERE d.donation_id = ?
        FOR UPDATE
    ');
    $stmt->bind_param('i', $donationId);
    $stmt->execute();
    $donation = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$donation || $donation['donor_status'] !== 'ACTIVE') {
        throw new RuntimeException('This donation is no longer available.');
    }

    if ($donation['status'] !== 'AVAILABLE') {
        throw new RuntimeException('This food listing has already been reserved or closed.');
    }

    if (strtotime((string) $donation['available_until']) <= time()) {
        $exp = $conn->prepare("UPDATE donations SET status = 'EXPIRED' WHERE donation_id = ?");
        $exp->bind_param('i', $donationId);
        $exp->execute();
        $exp->close();
        $conn->commit();
        set_flash('error', 'Sorry, this donation has expired.');
        redirect('receiver/available-food.php');
    }

    if ($quantity > (int) $donation['quantity']) {
        throw new RuntimeException('Requested portions cannot exceed available portions (' . (int) $donation['quantity'] . ').');
    }

    // Prevent duplicate active request from same NGO
    $dupStmt = $conn->prepare("SELECT request_id FROM requests WHERE donation_id = ? AND receiver_id = ? AND status IN ('PENDING', 'ACCEPTED') LIMIT 1");
    $dupStmt->bind_param('ii', $donationId, $receiverId);
    $dupStmt->execute();
    if ($dupStmt->get_result()->num_rows > 0) {
        $dupStmt->close();
        throw new RuntimeException('You have already submitted an active request for this donation.');
    }
    $dupStmt->close();

    $ins = $conn->prepare("INSERT INTO requests (donation_id, receiver_id, quantity, status) VALUES (?, ?, ?, 'PENDING')");
    $ins->bind_param('iii', $donationId, $receiverId, $quantity);
    $ins->execute();
    $newReqId = (int) $ins->insert_id;
    $ins->close();

    $conn->commit();
    set_flash('success', 'Food request submitted! Waiting for the hotel to accept.');
    redirect('receiver/request-details.php?id=' . $newReqId);
} catch (Throwable $e) {
    $conn->rollback();
    set_flash('error', $e->getMessage());
    redirect('receiver/food-details.php?id=' . $donationId);
}
