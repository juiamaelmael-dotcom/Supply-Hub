<?php $current = basename($_SERVER['SCRIPT_NAME']); ?>
<nav class="sidebar" id="appSidebar">
  <div class="sidebar-brand">
    <img src="<?= schoolLogoUrl() ?>" alt="School Logo" class="sidebar-logo">
    <div>
      <div class="brand-name">SupplyHub</div>
      <div class="brand-sub">Student Portal</div>
    </div>
  </div>
  <ul class="sidebar-nav">
    <li><a href="<?= basePath() ?>/student/dashboard.php" class="<?= $current === 'dashboard.php' ? 'active' : '' ?>"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
    <li><a href="<?= basePath() ?>/student/books.php" class="<?= $current === 'books.php' ? 'active' : '' ?>"><i class="bi bi-book"></i> Books</a></li>
    <li><a href="<?= basePath() ?>/student/uniforms.php" class="<?= in_array($current, ['uniforms.php','uniform_details.php']) ? 'active' : '' ?>"><i class="bi bi-person-vcard"></i> Uniforms</a></li>
    <li><a href="<?= basePath() ?>/student/reservations.php" class="<?= in_array($current, ['reservations.php','reservation_details.php']) ? 'active' : '' ?>"><i class="bi bi-clipboard-check"></i> My Reservations</a></li>
    <li><a href="<?= basePath() ?>/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
  </ul>
</nav>
