<?php
// Expects $pageTitle to be set before include. Optional $hideSidebar = true.
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? 'SupplyHub';
$hideSidebar = $hideSidebar ?? false;
$user = currentUser();
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> · SupplyHub</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="<?= basePath() ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="<?= $hideSidebar ? 'no-sidebar' : '' ?>">

<?php if (!$hideSidebar && $user): ?>
<div class="app-shell">
  <button class="sidebar-toggle d-lg-none" id="sidebarToggle" aria-label="Toggle navigation">
    <i class="bi bi-list"></i>
  </button>

  <?php if ($user['role'] === 'admin'): ?>
    <?php include __DIR__ . '/admin_sidebar.php'; ?>
  <?php else: ?>
    <?php include __DIR__ . '/student_sidebar.php'; ?>
  <?php endif; ?>

  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

  <main class="app-main">
    <div class="topbar">
      <div class="topbar-title"><?= e($pageTitle) ?></div>
      <div class="topbar-user">
        <span class="d-none d-sm-inline"><?= e($user['name']) ?></span>
        <span class="badge text-bg-light border"><?= e(ucfirst($user['role'])) ?></span>
      </div>
    </div>
    <div class="app-content">
      <?php foreach (getFlashes() as $flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
          <?= e($flash['message']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endforeach; ?>
<?php else: ?>
  <?php foreach (getFlashes() as $flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show m-3" role="alert">
      <?= e($flash['message']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endforeach; ?>
<?php endif; ?>
