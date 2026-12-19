<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf()) {
    redirectTo(basePath() . '/admin/uniform_sizes.php');
}

$pdo = getDB();
$action = $_POST['action'] ?? '';
$uniformId = (int)($_POST['uniform_id'] ?? 0);
$returnTo = basePath() . '/admin/uniform_sizes.php?uniform_id=' . $uniformId;

try {
    if ($action === 'add') {
        $size = trim($_POST['size'] ?? '');
        $stock = max(0, (int)($_POST['stock_quantity'] ?? 0));
        if ($size === '') {
            throw new RuntimeException('Size label is required.');
        }
        $dup = $pdo->prepare("SELECT COUNT(*) c FROM uniform_sizes WHERE uniform_id = ? AND size = ?");
        $dup->execute([$uniformId, $size]);
        if ((int)$dup->fetch()['c'] > 0) {
            throw new RuntimeException('That size already exists for this uniform.');
        }
        $pdo->prepare("INSERT INTO uniform_sizes (uniform_id, size, stock_quantity, reserved_quantity, status) VALUES (?,?,?,0,'active')")
            ->execute([$uniformId, $size, $stock]);
        setFlash('success', 'Size added successfully.');
    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $stock = max(0, (int)($_POST['stock_quantity'] ?? 0));
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        $existing = $pdo->prepare("SELECT reserved_quantity FROM uniform_sizes WHERE id = ?");
        $existing->execute([$id]);
        $row = $existing->fetch();
        if (!$row) throw new RuntimeException('Size not found.');
        if ($stock < (int)$row['reserved_quantity']) {
            throw new RuntimeException('Stock cannot be less than the currently reserved quantity (' . $row['reserved_quantity'] . ').');
        }
        $pdo->prepare("UPDATE uniform_sizes SET stock_quantity = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?")
            ->execute([$stock, $status, $id]);
        setFlash('success', 'Size updated successfully.');
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $refCheck = $pdo->prepare("SELECT COUNT(*) c FROM reservation_items WHERE uniform_size_id = ?");
        $refCheck->execute([$id]);
        if ((int)$refCheck->fetch()['c'] > 0) {
            $pdo->prepare("UPDATE uniform_sizes SET status = 'inactive', updated_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$id]);
            setFlash('info', 'This size has reservation history, so it was deactivated instead of deleted.');
        } else {
            $pdo->prepare("DELETE FROM uniform_sizes WHERE id = ?")->execute([$id]);
            setFlash('success', 'Size deleted successfully.');
        }
    } else {
        throw new RuntimeException('Unknown action.');
    }
} catch (Throwable $e) {
    setFlash('danger', $e->getMessage());
}

redirectTo($returnTo);
