<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
$stmt->execute([$id]);
$book = $stmt->fetch();

if (!$book) {
    setFlash('danger', 'Book not found.');
    redirectTo(basePath() . '/admin/books.php');
}

$formAction = 'update';
$pageTitle = 'Edit Book';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/book_form.php';
include __DIR__ . '/../includes/footer.php';
