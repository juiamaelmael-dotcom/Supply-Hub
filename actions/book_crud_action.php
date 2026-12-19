<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf()) {
    redirectTo(basePath() . '/admin/books.php');
}

$pdo = getDB();
$action = $_POST['action'] ?? '';

function handleBookImageUpload(): ?string {
    if (empty($_FILES['image']['name']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed.');
    }
    $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
    $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    if (!isset($allowed[$ext])) {
        throw new RuntimeException('Only JPG, PNG, or WEBP images are allowed.');
    }
    $destDir = __DIR__ . '/../uploads/books/';
    if (!is_dir($destDir)) mkdir($destDir, 0775, true);
    $filename = 'book_' . uniqid() . '.' . $ext;
    if (!move_uploaded_file($_FILES['image']['tmp_name'], $destDir . $filename)) {
        throw new RuntimeException('Unable to save uploaded image.');
    }
    return $filename;
}

try {
    if ($action === 'create' || $action === 'update') {
        $title = trim($_POST['title'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $grade = trim($_POST['grade_level'] ?? '');
        $author = trim($_POST['author'] ?? '');
        $isbn = trim($_POST['isbn'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $stock = max(0, (int)($_POST['stock_quantity'] ?? 0));
        $description = trim($_POST['description'] ?? '');
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($title === '') {
            throw new RuntimeException('Book title is required.');
        }

        $image = handleBookImageUpload();

        if ($action === 'create') {
            $stmt = $pdo->prepare("INSERT INTO books (title, subject, grade_level, author, isbn, price, stock_quantity, reserved_quantity, description, image, status)
                VALUES (?,?,?,?,?,?,?,0,?,?,?)");
            $stmt->execute([$title, $subject, $grade, $author, $isbn, $price, $stock, $description, $image, $status]);
            setFlash('success', 'Book added successfully.');
        } else {
            $id = (int)($_POST['id'] ?? 0);
            $existing = $pdo->prepare("SELECT reserved_quantity FROM books WHERE id = ?");
            $existing->execute([$id]);
            $row = $existing->fetch();
            if (!$row) throw new RuntimeException('Book not found.');
            if ($stock < (int)$row['reserved_quantity']) {
                throw new RuntimeException('Stock cannot be less than the currently reserved quantity (' . $row['reserved_quantity'] . ').');
            }
            if ($image) {
                $pdo->prepare("UPDATE books SET title=?, subject=?, grade_level=?, author=?, isbn=?, price=?, stock_quantity=?, description=?, image=?, status=?, updated_at=CURRENT_TIMESTAMP WHERE id=?")
                    ->execute([$title, $subject, $grade, $author, $isbn, $price, $stock, $description, $image, $status, $id]);
            } else {
                $pdo->prepare("UPDATE books SET title=?, subject=?, grade_level=?, author=?, isbn=?, price=?, stock_quantity=?, description=?, status=?, updated_at=CURRENT_TIMESTAMP WHERE id=?")
                    ->execute([$title, $subject, $grade, $author, $isbn, $price, $stock, $description, $status, $id]);
            }
            setFlash('success', 'Book updated successfully.');
        }
        redirectTo(basePath() . '/admin/books.php');
    }

    if ($action === 'toggle_status') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT status FROM books WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            $newStatus = $row['status'] === 'active' ? 'inactive' : 'active';
            $pdo->prepare("UPDATE books SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$newStatus, $id]);
            setFlash('success', 'Book ' . ($newStatus === 'active' ? 'activated' : 'deactivated') . '.');
        }
        redirectTo(basePath() . '/admin/books.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $refCheck = $pdo->prepare("SELECT COUNT(*) c FROM reservation_items WHERE item_type = 'book' AND item_id = ?");
        $refCheck->execute([$id]);
        if ((int)$refCheck->fetch()['c'] > 0) {
            $pdo->prepare("UPDATE books SET status = 'inactive', updated_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$id]);
            setFlash('info', 'This book has reservation history, so it was deactivated instead of deleted to preserve records.');
        } else {
            $pdo->prepare("DELETE FROM books WHERE id = ?")->execute([$id]);
            setFlash('success', 'Book deleted successfully.');
        }
        redirectTo(basePath() . '/admin/books.php');
    }

    setFlash('danger', 'Unknown action.');
    redirectTo(basePath() . '/admin/books.php');
} catch (Throwable $e) {
    setFlash('danger', $e->getMessage());
    redirectTo(basePath() . '/admin/books.php');
}
