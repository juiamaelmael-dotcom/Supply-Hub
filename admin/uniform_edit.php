<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM uniforms WHERE id = ?");
$stmt->execute([$id]);
$uniform = $stmt->fetch();

if (!$uniform) {
    setFlash('danger', 'Uniform not found.');
    redirectTo(basePath() . '/admin/uniforms.php');
}

$formAction = 'update';
$pageTitle = 'Edit Uniform';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/uniform_form.php';
include __DIR__ . '/../includes/footer.php';
