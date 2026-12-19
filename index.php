<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    redirectTo(basePath() . (isAdmin() ? '/admin/dashboard.php' : '/student/dashboard.php'));
}

$pageTitle = 'Welcome';
$hideSidebar = true;
include __DIR__ . '/includes/header.php';
?>

<div class="landing-hero">
  <div class="container">
    <div class="landing-header">
      <img src="<?= schoolLogoUrl() ?>" alt="School Logo" class="landing-logo">
      <div>
        <div class="landing-brand">SupplyHub</div>
        <div class="landing-brand-sub">School Supply Reservation System</div>
      </div>
    </div>

    <h1 class="landing-tagline">Check. Reserve. Prepare.</h1>
    <p class="landing-subtitle">Check school supply availability, reserve books and uniforms, and submit your uniform size online.</p>

    <div class="landing-actions">
      <a href="<?= basePath() ?>/login.php" class="btn btn-primary btn-lg"><i class="bi bi-box-arrow-in-right"></i> Student Login</a>
      <a href="<?= basePath() ?>/login.php?check=1" class="btn btn-outline-primary btn-lg"><i class="bi bi-search"></i> Check Supplies</a>
    </div>
  </div>
</div>

<div class="container my-5">
  <div class="row g-4 text-center">
    <div class="col-6 col-md-2-4 col-lg">
      <div class="feature-card">
        <div class="feature-icon">📚</div>
        <div class="feature-label">Books</div>
      </div>
    </div>
    <div class="col-6 col-lg">
      <div class="feature-card">
        <div class="feature-icon">👕</div>
        <div class="feature-label">Uniforms</div>
      </div>
    </div>
    <div class="col-6 col-lg">
      <div class="feature-card">
        <div class="feature-icon">📏</div>
        <div class="feature-label">Uniform Sizes</div>
      </div>
    </div>
    <div class="col-6 col-lg">
      <div class="feature-card">
        <div class="feature-icon">📋</div>
        <div class="feature-label">Reservations</div>
      </div>
    </div>
    <div class="col-6 col-lg">
      <div class="feature-card">
        <div class="feature-icon">🔔</div>
        <div class="feature-label">Status Tracking</div>
      </div>
    </div>
  </div>
</div>

<div class="container my-5">
  <h2 class="text-center mb-4">How SupplyHub Works</h2>
  <div class="row g-4">
    <div class="col-md-4 col-lg">
      <div class="how-step"><div class="how-number">1</div><div>Browse Supplies</div></div>
    </div>
    <div class="col-md-4 col-lg">
      <div class="how-step"><div class="how-number">2</div><div>Check Availability</div></div>
    </div>
    <div class="col-md-4 col-lg">
      <div class="how-step"><div class="how-number">3</div><div>Reserve</div></div>
    </div>
    <div class="col-md-4 col-lg">
      <div class="how-step"><div class="how-number">4</div><div>Wait for Approval</div></div>
    </div>
    <div class="col-md-4 col-lg">
      <div class="how-step"><div class="how-number">5</div><div>Pick Up at the School Supply Office</div></div>
    </div>
  </div>
</div>

<footer class="landing-footer text-center text-muted py-4">
  &copy; <?= date('Y') ?> SupplyHub &middot; School Supply Office
</footer>

<?php include __DIR__ . '/includes/footer.php'; ?>
