<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireStudent();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf()) {
    redirectTo(basePath() . '/student/reserve.php');
}

$cart = $_SESSION['cart'] ?? [];
if (empty($cart)) {
    setFlash('danger', 'Your reservation cart is empty.');
    redirectTo(basePath() . '/student/reserve.php');
}

$notes = trim($_POST['notes'] ?? '');
$user = currentUser();
$pdo = getDB();

$pdo->beginTransaction();
try {
    // Re-verify stock for every cart line against the live database (never trust JS/session amounts alone)
    foreach ($cart as $line) {
        if ($line['item_type'] === 'book') {
            $stmt = $pdo->prepare("SELECT * FROM books WHERE id = ? AND status = 'active'");
            $stmt->execute([$line['item_id']]);
            $row = $stmt->fetch();
            if (!$row) {
                throw new RuntimeException('One of the books in your cart is no longer available.');
            }
            $available = availableStock((int)$row['stock_quantity'], (int)$row['reserved_quantity']);
            if ($line['quantity'] > $available) {
                throw new RuntimeException('"' . $row['title'] . '" no longer has enough stock (only ' . $available . ' left).');
            }
        } else {
            $stmt = $pdo->prepare("SELECT * FROM uniform_sizes WHERE id = ? AND status = 'active'");
            $stmt->execute([$line['uniform_size_id']]);
            $row = $stmt->fetch();
            if (!$row) {
                throw new RuntimeException('One of the uniform sizes in your cart is no longer available.');
            }
            $available = availableStock((int)$row['stock_quantity'], (int)$row['reserved_quantity']);
            if ($line['quantity'] > $available) {
                throw new RuntimeException('"' . $line['name'] . '" size ' . $line['size_label'] . ' no longer has enough stock (only ' . $available . ' left).');
            }
        }
    }

    $total = 0;
    foreach ($cart as $line) {
        $total += $line['unit_price'] * $line['quantity'];
    }

    $code = generateReservationCode($pdo);
    $stmt = $pdo->prepare("INSERT INTO reservations (reservation_code, user_id, status, total_amount, notes) VALUES (?, ?, 'Pending', ?, ?)");
    $stmt->execute([$code, $user['id'], $total, $notes !== '' ? $notes : null]);
    $reservationId = (int)$pdo->lastInsertId();

    $itemStmt = $pdo->prepare("INSERT INTO reservation_items (reservation_id, item_type, item_id, uniform_size_id, quantity, unit_price, subtotal) VALUES (?,?,?,?,?,?,?)");

    foreach ($cart as $line) {
        $subtotal = $line['unit_price'] * $line['quantity'];
        $itemStmt->execute([
            $reservationId,
            $line['item_type'],
            $line['item_id'],
            $line['uniform_size_id'],
            $line['quantity'],
            $line['unit_price'],
            $subtotal,
        ]);

        if ($line['item_type'] === 'book') {
            $upd = $pdo->prepare("UPDATE books SET reserved_quantity = reserved_quantity + ? WHERE id = ?");
            $upd->execute([$line['quantity'], $line['item_id']]);
        } else {
            $upd = $pdo->prepare("UPDATE uniform_sizes SET reserved_quantity = reserved_quantity + ? WHERE id = ?");
            $upd->execute([$line['quantity'], $line['uniform_size_id']]);
        }
    }

    $pdo->commit();
    unset($_SESSION['cart']);
    setFlash('success', 'Reservation submitted successfully.');
    redirectTo(basePath() . '/student/reservation_success.php?code=' . urlencode($code));
} catch (Throwable $e) {
    $pdo->rollBack();
    setFlash('danger', $e->getMessage() ?: 'Unable to submit reservation. Please try again.');
    redirectTo(basePath() . '/student/reserve.php');
}
