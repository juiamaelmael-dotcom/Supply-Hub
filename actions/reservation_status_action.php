<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn()) {
    redirectTo(basePath() . '/login.php');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf()) {
    redirectTo(basePath() . '/login.php');
}

$pdo = getDB();
$reservationId = (int)($_POST['reservation_id'] ?? 0);
$newAction = $_POST['status_action'] ?? '';
$user = currentUser();

$stmt = $pdo->prepare("SELECT * FROM reservations WHERE id = ?");
$stmt->execute([$reservationId]);
$reservation = $stmt->fetch();

if (!$reservation) {
    setFlash('danger', 'Reservation not found.');
    redirectTo(basePath() . (isAdmin() ? '/admin/reservations.php' : '/student/reservations.php'));
}

$returnUrl = isAdmin()
    ? basePath() . '/admin/reservation_details.php?id=' . $reservationId
    : basePath() . '/student/reservation_details.php?id=' . $reservationId;

function releaseReservedStock(PDO $pdo, int $reservationId): void {
    $items = $pdo->prepare("SELECT * FROM reservation_items WHERE reservation_id = ?");
    $items->execute([$reservationId]);
    foreach ($items->fetchAll() as $item) {
        if ($item['item_type'] === 'book') {
            $pdo->prepare("UPDATE books SET reserved_quantity = MAX(0, reserved_quantity - ?) WHERE id = ?")
                ->execute([$item['quantity'], $item['item_id']]);
        } else {
            $pdo->prepare("UPDATE uniform_sizes SET reserved_quantity = MAX(0, reserved_quantity - ?) WHERE id = ?")
                ->execute([$item['quantity'], $item['uniform_size_id']]);
        }
    }
}

// ---------- STUDENT: cancel ----------
if ($newAction === 'cancel') {
    if (!isStudent() || (int)$reservation['user_id'] !== (int)$user['id']) {
        setFlash('danger', 'You are not allowed to cancel this reservation.');
        redirectTo($returnUrl);
    }
    if (!in_array($reservation['status'], ['Pending', 'Approved'], true)) {
        setFlash('danger', 'This reservation can no longer be cancelled.');
        redirectTo($returnUrl);
    }
    $pdo->beginTransaction();
    try {
        releaseReservedStock($pdo, $reservationId);
        $pdo->prepare("UPDATE reservations SET status = 'Cancelled', updated_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$reservationId]);
        $pdo->commit();
        setFlash('success', 'Reservation cancelled.');
    } catch (Throwable $e) {
        $pdo->rollBack();
        setFlash('danger', 'Unable to cancel reservation.');
    }
    redirectTo($returnUrl);
}

// Everything below is admin-only
if (!isAdmin()) {
    setFlash('danger', 'You are not allowed to perform this action.');
    redirectTo($returnUrl);
}

if ($newAction === 'approve') {
    if ($reservation['status'] !== 'Pending') {
        setFlash('danger', 'Only pending reservations can be approved.');
        redirectTo($returnUrl);
    }

    // Re-check stock for every item before approving
    $items = $pdo->prepare("SELECT * FROM reservation_items WHERE reservation_id = ?");
    $items->execute([$reservationId]);
    $rows = $items->fetchAll();

    $canApprove = true;
    foreach ($rows as $item) {
        if ($item['item_type'] === 'book') {
            $b = $pdo->prepare("SELECT * FROM books WHERE id = ?");
            $b->execute([$item['item_id']]);
            $book = $b->fetch();
            // reserved_quantity already includes this item's qty since it was added at submission time
            if (!$book || (int)$book['stock_quantity'] < (int)$book['reserved_quantity']) {
                $canApprove = false;
                break;
            }
        } else {
            $s = $pdo->prepare("SELECT * FROM uniform_sizes WHERE id = ?");
            $s->execute([$item['uniform_size_id']]);
            $size = $s->fetch();
            if (!$size || (int)$size['stock_quantity'] < (int)$size['reserved_quantity']) {
                $canApprove = false;
                break;
            }
        }
    }

    if (!$canApprove) {
        setFlash('danger', 'Unable to approve reservation because one or more items are no longer available.');
        redirectTo($returnUrl);
    }

    $pdo->prepare("UPDATE reservations SET status = 'Approved', updated_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$reservationId]);
    setFlash('success', 'Reservation approved.');
    redirectTo($returnUrl);
}

if ($newAction === 'reject') {
    if ($reservation['status'] !== 'Pending') {
        setFlash('danger', 'Only pending reservations can be rejected.');
        redirectTo($returnUrl);
    }
    $pdo->beginTransaction();
    try {
        releaseReservedStock($pdo, $reservationId);
        $pdo->prepare("UPDATE reservations SET status = 'Rejected', updated_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$reservationId]);
        $pdo->commit();
        setFlash('success', 'Reservation rejected.');
    } catch (Throwable $e) {
        $pdo->rollBack();
        setFlash('danger', 'Unable to reject reservation.');
    }
    redirectTo($returnUrl);
}

if ($newAction === 'ready') {
    if ($reservation['status'] !== 'Approved') {
        setFlash('danger', 'Only approved reservations can be marked ready for pickup.');
        redirectTo($returnUrl);
    }
    $pdo->prepare("UPDATE reservations SET status = 'Ready for Pickup', updated_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$reservationId]);
    setFlash('success', 'Reservation marked as ready for pickup.');
    redirectTo($returnUrl);
}

if ($newAction === 'complete') {
    if ($reservation['status'] !== 'Ready for Pickup') {
        setFlash('danger', 'Only reservations that are ready for pickup can be completed.');
        redirectTo($returnUrl);
    }
    $pdo->beginTransaction();
    try {
        $items = $pdo->prepare("SELECT * FROM reservation_items WHERE reservation_id = ?");
        $items->execute([$reservationId]);
        foreach ($items->fetchAll() as $item) {
            if ($item['item_type'] === 'book') {
                $pdo->prepare("UPDATE books SET stock_quantity = MAX(0, stock_quantity - ?), reserved_quantity = MAX(0, reserved_quantity - ?) WHERE id = ?")
                    ->execute([$item['quantity'], $item['quantity'], $item['item_id']]);
            } else {
                $pdo->prepare("UPDATE uniform_sizes SET stock_quantity = MAX(0, stock_quantity - ?), reserved_quantity = MAX(0, reserved_quantity - ?) WHERE id = ?")
                    ->execute([$item['quantity'], $item['quantity'], $item['uniform_size_id']]);
            }
        }
        $pdo->prepare("UPDATE reservations SET status = 'Completed', updated_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$reservationId]);
        $pdo->commit();
        setFlash('success', 'Reservation marked as completed. Inventory updated.');
    } catch (Throwable $e) {
        $pdo->rollBack();
        setFlash('danger', 'Unable to complete reservation.');
    }
    redirectTo($returnUrl);
}

setFlash('danger', 'Unknown action.');
redirectTo($returnUrl);
