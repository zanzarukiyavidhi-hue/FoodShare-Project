<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('DONOR');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('donor/my-donations.php');
}

verify_csrf('donor/my-donations.php');

$donorId = (int) $_SESSION['user']['user_id'];
$action = (string) ($_POST['action'] ?? 'create');

if ($action === 'remove') {
    $donationId = (int) ($_POST['donation_id'] ?? 0);
    if ($donationId <= 0) {
        set_flash('error', 'Invalid donation selected.');
        redirect('donor/my-donations.php');
    }

    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare('SELECT status FROM donations WHERE donation_id = ? AND donor_id = ? FOR UPDATE');
        $stmt->bind_param('ii', $donationId, $donorId);
        $stmt->execute();
        $donation = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$donation) {
            throw new RuntimeException('Donation not found.');
        }

        if ($donation['status'] !== 'AVAILABLE') {
            throw new RuntimeException('Only AVAILABLE donations can be removed.');
        }

        $upd = $conn->prepare("UPDATE donations SET status = 'REMOVED' WHERE donation_id = ?");
        $upd->bind_param('i', $donationId);
        $upd->execute();
        $upd->close();

        $rej = $conn->prepare("UPDATE requests SET status = 'REJECTED' WHERE donation_id = ? AND status = 'PENDING'");
        $rej->bind_param('i', $donationId);
        $rej->execute();
        $rej->close();

        $conn->commit();
        set_flash('success', 'Donation listing removed and pending requests closed.');
    } catch (Throwable $e) {
        $conn->rollback();
        set_flash('error', $e->getMessage());
    }

    redirect('donor/my-donations.php');
}

// Create new donation
$foodName = trim((string) ($_POST['food_name'] ?? ''));
$quantity = (int) ($_POST['quantity'] ?? 0);
$category = trim((string) ($_POST['category'] ?? ''));
$description = trim((string) ($_POST['description'] ?? ''));
$pickupLocation = trim((string) ($_POST['pickup_location'] ?? ''));
$availableUntilRaw = trim((string) ($_POST['available_until'] ?? ''));

if ($foodName === '' || $quantity <= 0 || $category === '' || $pickupLocation === '' || $availableUntilRaw === '') {
    set_old_input($_POST);
    set_flash('error', 'Please fill in all required donation fields with a valid portion quantity.');
    redirect('donor/add-donation.php');
}

if (!in_array($category, food_categories(), true)) {
    set_old_input($_POST);
    set_flash('error', 'Please select a valid food category.');
    redirect('donor/add-donation.php');
}

$dt = DateTime::createFromFormat('Y-m-d\TH:i', $availableUntilRaw) ?: date_create($availableUntilRaw);
if (!$dt) {
    set_old_input($_POST);
    set_flash('error', 'Please enter a valid Available Until date and time.');
    redirect('donor/add-donation.php');
}

if ($dt <= new DateTime('now')) {
    set_old_input($_POST);
    set_flash('error', 'Available Until time must be in the future.');
    redirect('donor/add-donation.php');
}

$availableUntilSql = $dt->format('Y-m-d H:i:s');

$stmt = $conn->prepare('
    INSERT INTO donations (donor_id, food_name, quantity, category, description, pickup_location, available_until, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, "AVAILABLE")
');
$stmt->bind_param('isissss', $donorId, $foodName, $quantity, $category, $description, $pickupLocation, $availableUntilSql);
$stmt->execute();
$newDonationId = (int) $stmt->insert_id;
$stmt->close();

clear_old_input();
set_flash('success', 'Food donation posted successfully! NGOs can now view and request it.');
redirect('donor/donation-details.php?id=' . $newDonationId);
