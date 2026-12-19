<?php $current = basename($_SERVER['SCRIPT_NAME']); ?>
<nav class="sidebar" id="appSidebar">
  <div class="sidebar-brand">
    <img src="<?= schoolLogoUrl() ?>" alt="School Logo" class="sidebar-logo">
    <div>
      <div class="brand-name">SupplyHub</div>
      <div class="brand-sub">Supply Office Admin</div>
    </div>
  </div>
  <ul class="sidebar-nav">
    <li><a href="<?= basePath() ?>/admin/dashboard.php" class="<?= $current === 'dashboard.php' ? 'active' : '' ?>"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
    <li><a href="<?= basePath() ?>/admin/books.php" class="<?= in_array($current, ['books.php','book_add.php','book_edit.php']) ? 'active' : '' ?>"><i class="bi bi-book"></i> Manage Books</a></li>
    <li><a href="<?= basePath() ?>/admin/uniforms.php" class="<?= in_array($current, ['uniforms.php','uniform_add.php','uniform_edit.php']) ? 'active' : '' ?>"><i class="bi bi-person-vcard"></i> Manage Uniforms</a></li>
    <li><a href="<?= basePath() ?>/admin/uniform_sizes.php" class="<?= $current === 'uniform_sizes.php' ? 'active' : '' ?>"><i class="bi bi-rulers"></i> Size Availability</a></li>
    <li><a href="<?= basePath() ?>/admin/inventory.php" class="<?= $current === 'inventory.php' ? 'active' : '' ?>"><i class="bi bi-box-seam"></i> Inventory</a></li>
    <li><a href="<?= basePath() ?>/admin/reservations.php" class="<?= in_array($current, ['reservations.php','reservation_details.php']) ? 'active' : '' ?>"><i class="bi bi-clipboard-check"></i> Student Reservations</a></li>
    <li><a href="<?= basePath() ?>/admin/reports.php" class="<?= $current === 'reports.php' ? 'active' : '' ?>"><i class="bi bi-bar-chart"></i> Reports</a></li>
    <li><a href="<?= basePath() ?>/admin/accounts.php" class="<?= $current === 'accounts.php' ? 'active' : '' ?>"><i class="bi bi-people"></i> Manage Accounts</a></li>
    <li><a href="<?= basePath() ?>/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
  </ul>
</nav>
