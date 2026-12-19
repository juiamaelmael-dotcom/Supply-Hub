<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf()) {
    redirectTo(basePath() . '/admin/inventory.php');
}

$pdo = getDB();
$type = $_POST['item_type'] ?? '';
$id = (int)($_POST['item_id'] ?? 0);
$newStock = max(0, (int)($_POST['stock_quantity'] ?? 0));
$returnTo = $_POST['return_to'] ?? (basePath() . '/admin/inventory.php');

if ($type === 'book') {
    $stmt = $pdo->prepare("SELECT reserved_quantity, title FROM books WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        setFlash('danger', 'Book not found.');
        redirectTo($returnTo);
    }
    if ($newStock < (int)$row['reserved_quantity']) {
        setFlash('danger', 'Stock cannot be set below the currently reserved quantity (' . $row['reserved_quantity'] . ') for "' . $row['title'] . '".');
        redirectTo($returnTo);
    }
    $pdo->prepare("UPDATE books SET stock_quantity = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$newStock, $id]);
    setFlash('success', 'Stock updated successfully.');
} elseif ($type === 'uniform_size') {
    $stmt = $pdo->prepare("SELECT reserved_quantity, size FROM uniform_sizes WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        setFlash('danger', 'Uniform size not found.');
        redirectTo($returnTo);
    }
    if ($newStock < (int)$row['reserved_quantity']) {
        setFlash('danger', 'Stock cannot be set below the currently reserved quantity (' . $row['reserved_quantity'] . ') for size ' . $row['size'] . '.');
        redirectTo($returnTo);
    }
    $pdo->prepare("UPDATE uniform_sizes SET stock_quantity = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$newStock, $id]);
    setFlash('success', 'Stock updated successfully.');
} else {
    setFlash('danger', 'Invalid item type.');
}

redirectTo($returnTo);
