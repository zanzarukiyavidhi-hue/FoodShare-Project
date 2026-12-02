<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('ADMIN');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/dashboard.php');
}

verify_csrf('admin/dashboard.php');

$action = (string) ($_POST['action'] ?? '');

if ($action === 'toggle_user_status') {
    $targetUserId = (int) ($_POST['user_id'] ?? 0);
    $newStatus = strtoupper(trim((string) ($_POST['status'] ?? '')));
    $redirectTo = (string) ($_POST['redirect_to'] ?? 'admin/manage-hotels.php');

    if ($targetUserId <= 0 || !in_array($newStatus, ['ACTIVE', 'INACTIVE'], true)) {
        set_flash('error', 'Invalid user update request.');
        redirect($redirectTo);
    }

    if ($targetUserId === (int) $_SESSION['user']['user_id']) {
        set_flash('error', 'You cannot deactivate your own admin account.');
        redirect('admin/dashboard.php');
    }

    $stmt = $conn->prepare("UPDATE users SET status = ? WHERE user_id = ? AND role IN ('DONOR', 'RECEIVER')");
    $stmt->bind_param('si', $newStatus, $targetUserId);
    $stmt->execute();
    $stmt->close();

    set_flash('success', 'Account status updated to ' . $newStatus . '.');
    redirect($redirectTo);
}

if ($action === 'moderate_donation') {
    $donationId = (int) ($_POST['donation_id'] ?? 0);
    $newStatus = strtoupper(trim((string) ($_POST['status'] ?? '')));

    if ($donationId <= 0 || !in_array($newStatus, ['AVAILABLE', 'REMOVED'], true)) {
        set_flash('error', 'Invalid donation moderation action.');
        redirect('admin/manage-donations.php');
    }

    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare('UPDATE donations SET status = ? WHERE donation_id = ?');
        $stmt->bind_param('si', $newStatus, $donationId);
        $stmt->execute();
        $stmt->close();

        if ($newStatus === 'REMOVED') {
            $rej = $conn->prepare("UPDATE requests SET status = 'REJECTED' WHERE donation_id = ? AND status = 'PENDING'");
            $rej->bind_param('i', $donationId);
            $rej->execute();
            $rej->close();
        }

        $conn->commit();
        set_flash('success', 'Donation status updated to ' . $newStatus . '.');
    } catch (Throwable $e) {
        $conn->rollback();
        set_flash('error', 'Could not update donation status.');
    }

    redirect('admin/manage-donations.php');
}

if ($action === 'resolve_report') {
    $reportId = (int) ($_POST['report_id'] ?? 0);
    $removeDonation = !empty($_POST['remove_donation']);

    if ($reportId <= 0) {
        set_flash('error', 'Invalid report selected.');
        redirect('admin/reports.php');
    }

    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare('SELECT donation_id FROM reports WHERE report_id = ? LIMIT 1');
        $stmt->bind_param('i', $reportId);
        $stmt->execute();
        $rep = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$rep) {
            throw new RuntimeException('Report not found.');
        }

        $upd = $conn->prepare("UPDATE reports SET status = 'RESOLVED' WHERE report_id = ?");
        $upd->bind_param('i', $reportId);
        $upd->execute();
        $upd->close();

        if ($removeDonation) {
            $rem = $conn->prepare("UPDATE donations SET status = 'REMOVED' WHERE donation_id = ?");
            $rem->bind_param('i', $rep['donation_id']);
            $rem->execute();
            $rem->close();

            $rej = $conn->prepare("UPDATE requests SET status = 'REJECTED' WHERE donation_id = ? AND status = 'PENDING'");
            $rej->bind_param('i', $rep['donation_id']);
            $rej->execute();
            $rej->close();
        }

        $conn->commit();
        set_flash('success', $removeDonation ? 'Report resolved and flagged donation removed.' : 'Report marked as RESOLVED.');
    } catch (Throwable $e) {
        $conn->rollback();
        set_flash('error', $e->getMessage());
    }

    redirect('admin/reports.php');
}

set_flash('error', 'Unknown admin action.');
redirect('admin/dashboard.php');
