<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf()) {
    redirectTo(basePath() . '/admin/accounts.php');
}

$pdo = getDB();
$action = $_POST['action'] ?? '';

try {
    if ($action !== 'update') {
        throw new RuntimeException('Unknown account action.');
    }

    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $studentId = trim($_POST['student_id'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT id, student_id, name, email, role, password FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $account = $stmt->fetch();
    if (!$account) {
        throw new RuntimeException('Account not found.');
    }
    if ($name === '') {
        throw new RuntimeException('Name is required.');
    }
    if ($account['role'] === 'student' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Please provide a valid student email address.');
    }
    if ($account['role'] === 'admin' && !preg_match('/^[A-Za-z0-9._-]{3,50}$/', $email)) {
        throw new RuntimeException('Admin usernames must be 3-50 characters and use only letters, numbers, dots, underscores, or hyphens.');
    }
    if ($account['role'] === 'student' && $studentId === '') {
        throw new RuntimeException('Student ID is required for student accounts.');
    }
    if ($password !== '' && strlen($password) < 6) {
        throw new RuntimeException('New passwords must be at least 6 characters.');
    }

    $duplicate = $pdo->prepare('SELECT id FROM users WHERE (email = ? OR (student_id IS NOT NULL AND student_id = ?)) AND id <> ? LIMIT 1');
    $duplicate->execute([$email, $studentId !== '' ? $studentId : null, $id]);
    if ($duplicate->fetch()) {
        throw new RuntimeException('That email or student ID is already in use.');
    }

    if ($account['role'] === 'admin') {
        $studentId = null;
    }
    if ($password !== '') {
        $stmt = $pdo->prepare('UPDATE users SET name = ?, email = ?, student_id = ?, password = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
        $stmt->execute([$name, $email, $studentId, password_hash($password, PASSWORD_DEFAULT), $id]);
    } else {
        $stmt = $pdo->prepare('UPDATE users SET name = ?, email = ?, student_id = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
        $stmt->execute([$name, $email, $studentId, $id]);
    }

    $currentUser = currentUser();
    if ($currentUser && (int)$currentUser['id'] === $id) {
        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['email'] = $email;
        $_SESSION['user']['student_id'] = $studentId;
    }

    setFlash('success', $account['role'] === 'admin' ? 'Admin account updated successfully.' : 'Student account updated successfully.');
} catch (Throwable $e) {
    setFlash('danger', $e->getMessage());
}

redirectTo(basePath() . '/admin/accounts.php');
