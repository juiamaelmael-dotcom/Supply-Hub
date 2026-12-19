<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireStudent();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf()) {
    redirectTo(basePath() . '/student/dashboard.php');
}

$pdo = getDB();
$action = $_POST['action'] ?? '';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($action === 'add_book') {
    $bookId = (int)($_POST['book_id'] ?? 0);
    $qty = max(1, (int)($_POST['quantity'] ?? 1));

    $stmt = $pdo->prepare("SELECT * FROM books WHERE id = ? AND status = 'active'");
    $stmt->execute([$bookId]);
    $book = $stmt->fetch();

    if (!$book) {
        setFlash('danger', 'Book not found.');
        redirectTo(basePath() . '/student/books.php');
    }

    $available = availableStock((int)$book['stock_quantity'], (int)$book['reserved_quantity']);
    // account for what's already in the cart for this book
    $inCart = 0;
    foreach ($_SESSION['cart'] as $c) {
        if ($c['item_type'] === 'book' && $c['item_id'] === $bookId) {
            $inCart += $c['quantity'];
        }
    }
    if ($qty + $inCart > $available) {
        setFlash('danger', 'Cannot reserve ' . $qty . ' - only ' . max(0, $available - $inCart) . ' more available for "' . $book['title'] . '".');
        redirectTo(basePath() . '/student/book_details.php?id=' . $bookId);
    }

    $_SESSION['cart'][] = [
        'item_type' => 'book',
        'item_id' => $bookId,
        'uniform_size_id' => null,
        'name' => $book['title'],
        'size_label' => null,
        'quantity' => $qty,
        'unit_price' => (float)$book['price'],
    ];
    setFlash('success', 'Added "' . $book['title'] . '" to your reservation cart.');
    redirectTo(basePath() . '/student/reserve.php');
}

if ($action === 'add_uniform') {
    $uniformId = (int)($_POST['uniform_id'] ?? 0);
    $sizeId = (int)($_POST['uniform_size_id'] ?? 0);
    $qty = max(1, (int)($_POST['quantity'] ?? 1));

    $stmt = $pdo->prepare("SELECT * FROM uniforms WHERE id = ? AND status = 'active'");
    $stmt->execute([$uniformId]);
    $uniform = $stmt->fetch();

    $sizeStmt = $pdo->prepare("SELECT * FROM uniform_sizes WHERE id = ? AND uniform_id = ? AND status = 'active'");
    $sizeStmt->execute([$sizeId, $uniformId]);
    $size = $sizeStmt->fetch();

    if (!$uniform || !$size) {
        setFlash('danger', 'Uniform or size not found.');
        redirectTo(basePath() . '/student/uniforms.php');
    }

    $available = availableStock((int)$size['stock_quantity'], (int)$size['reserved_quantity']);
    $inCart = 0;
    foreach ($_SESSION['cart'] as $c) {
        if ($c['item_type'] === 'uniform' && $c['uniform_size_id'] === $sizeId) {
            $inCart += $c['quantity'];
        }
    }
    if ($qty + $inCart > $available) {
        setFlash('danger', 'Cannot reserve ' . $qty . ' - only ' . max(0, $available - $inCart) . ' more available in size ' . $size['size'] . '.');
        redirectTo(basePath() . '/student/uniform_details.php?id=' . $uniformId);
    }

    $_SESSION['cart'][] = [
        'item_type' => 'uniform',
        'item_id' => $uniformId,
        'uniform_size_id' => $sizeId,
        'name' => $uniform['name'],
        'size_label' => $size['size'],
        'quantity' => $qty,
        'unit_price' => (float)$uniform['price'],
    ];
    setFlash('success', 'Added "' . $uniform['name'] . '" (Size ' . $size['size'] . ') to your reservation cart.');
    redirectTo(basePath() . '/student/reserve.php');
}

if ($action === 'remove') {
    $index = (int)($_POST['index'] ?? -1);
    if (isset($_SESSION['cart'][$index])) {
        unset($_SESSION['cart'][$index]);
        $_SESSION['cart'] = array_values($_SESSION['cart']);
        setFlash('success', 'Item removed from cart.');
    }
    redirectTo(basePath() . '/student/reserve.php');
}

redirectTo(basePath() . '/student/reserve.php');
