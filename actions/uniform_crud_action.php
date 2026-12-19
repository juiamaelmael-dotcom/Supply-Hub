<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf()) {
    redirectTo(basePath() . '/admin/uniforms.php');
}

$pdo = getDB();
$action = $_POST['action'] ?? '';

function handleUniformImageUpload(): ?string {
    if (empty($_FILES['image']['name']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed.');
    }
    $allowed = ['jpg' => 1, 'jpeg' => 1, 'png' => 1, 'webp' => 1];
    $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    if (!isset($allowed[$ext])) {
        throw new RuntimeException('Only JPG, PNG, or WEBP images are allowed.');
    }
    $destDir = __DIR__ . '/../uploads/uniforms/';
    if (!is_dir($destDir)) mkdir($destDir, 0775, true);
    $filename = 'uniform_' . uniqid() . '.' . $ext;
    if (!move_uploaded_file($_FILES['image']['tmp_name'], $destDir . $filename)) {
        throw new RuntimeException('Unable to save uploaded image.');
    }
    return $filename;
}

$validLevels = ['College', 'Senior High School', 'Junior High School', 'Elementary'];
$validGenders = ['Male', 'Female', 'Unisex'];
$validTypes = ['Regular Uniform', 'PE Uniform'];

try {
    if ($action === 'create' || $action === 'update') {
        $name = trim($_POST['name'] ?? '');
        $level = $_POST['school_level'] ?? '';
        $gender = $_POST['gender'] ?? '';
        $type = $_POST['type'] ?? '';
        $price = (float)($_POST['price'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($name === '' || !in_array($level, $validLevels, true) || !in_array($gender, $validGenders, true) || !in_array($type, $validTypes, true)) {
            throw new RuntimeException('Please complete all required uniform fields correctly.');
        }

        $image = handleUniformImageUpload();

        if ($action === 'create') {
            $stmt = $pdo->prepare("INSERT INTO uniforms (name, school_level, gender, type, price, description, image, status) VALUES (?,?,?,?,?,?,?,?)");
            $stmt->execute([$name, $level, $gender, $type, $price, $description, $image, $status]);
            $newId = (int)$pdo->lastInsertId();
            setFlash('success', 'Uniform added successfully. Now add its available sizes.');
            redirectTo(basePath() . '/admin/uniform_sizes.php?uniform_id=' . $newId);
        } else {
            $id = (int)($_POST['id'] ?? 0);
            if ($image) {
                $pdo->prepare("UPDATE uniforms SET name=?, school_level=?, gender=?, type=?, price=?, description=?, image=?, status=?, updated_at=CURRENT_TIMESTAMP WHERE id=?")
                    ->execute([$name, $level, $gender, $type, $price, $description, $image, $status, $id]);
            } else {
                $pdo->prepare("UPDATE uniforms SET name=?, school_level=?, gender=?, type=?, price=?, description=?, status=?, updated_at=CURRENT_TIMESTAMP WHERE id=?")
                    ->execute([$name, $level, $gender, $type, $price, $description, $status, $id]);
            }
            setFlash('success', 'Uniform updated successfully.');
            redirectTo(basePath() . '/admin/uniforms.php');
        }
    }

    if ($action === 'toggle_status') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT status FROM uniforms WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            $newStatus = $row['status'] === 'active' ? 'inactive' : 'active';
            $pdo->prepare("UPDATE uniforms SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$newStatus, $id]);
            setFlash('success', 'Uniform ' . ($newStatus === 'active' ? 'activated' : 'deactivated') . '.');
        }
        redirectTo(basePath() . '/admin/uniforms.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $refCheck = $pdo->prepare("SELECT COUNT(*) c FROM reservation_items WHERE item_type = 'uniform' AND item_id = ?");
        $refCheck->execute([$id]);
        if ((int)$refCheck->fetch()['c'] > 0) {
            $pdo->prepare("UPDATE uniforms SET status = 'inactive', updated_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$id]);
            setFlash('info', 'This uniform has reservation history, so it was deactivated instead of deleted to preserve records.');
        } else {
            $pdo->prepare("DELETE FROM uniforms WHERE id = ?")->execute([$id]);
            setFlash('success', 'Uniform deleted successfully.');
        }
        redirectTo(basePath() . '/admin/uniforms.php');
    }

    setFlash('danger', 'Unknown action.');
    redirectTo(basePath() . '/admin/uniforms.php');
} catch (Throwable $e) {
    setFlash('danger', $e->getMessage());
    redirectTo(basePath() . '/admin/uniforms.php');
}
