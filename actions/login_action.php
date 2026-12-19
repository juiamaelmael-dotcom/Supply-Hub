<?php
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf()) {
    redirectTo(basePath() . '/login.php');
}

$identifier = trim($_POST['identifier'] ?? '');
$password = $_POST['password'] ?? '';
$errors = [];

if ($identifier === '' || $password === '') {
    $errors[] = 'Please enter both your Student ID / Email and password.';
}

if (empty($errors)) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR student_id = ? LIMIT 1");
    $stmt->execute([$identifier, $identifier]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        $errors[] = 'Invalid credentials. Please check your ID/email and password.';
    }
}

if (!empty($errors)) {
    $_SESSION['login_errors'] = $errors;
    $_SESSION['login_old'] = ['identifier' => $identifier];
    redirectTo(basePath() . '/login.php');
}

$_SESSION['user'] = [
    'id' => (int)$user['id'],
    'name' => $user['name'],
    'email' => $user['email'],
    'student_id' => $user['student_id'],
    'role' => $user['role'],
];

setFlash('success', 'Welcome back, ' . $user['name'] . '!');
redirectTo(basePath() . ($user['role'] === 'admin' ? '/admin/dashboard.php' : '/student/dashboard.php'));
