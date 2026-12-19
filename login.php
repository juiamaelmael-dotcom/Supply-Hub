<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    redirectTo(basePath() . (isAdmin() ? '/admin/dashboard.php' : '/student/dashboard.php'));
}

$errors = $_SESSION['login_errors'] ?? [];
$old = $_SESSION['login_old'] ?? [];
unset($_SESSION['login_errors'], $_SESSION['login_old']);

$pageTitle = 'Login';
$hideSidebar = true;
include __DIR__ . '/includes/header.php';
?>

<div class="auth-wrap">
  <div class="auth-layout">
    <div class="auth-brand-panel">
      <img src="<?= schoolLogoUrl() ?>" alt="Notre Dame of Midsayap College seal" class="auth-logo">
    </div>

    <div class="auth-card">
      <div class="auth-heading">
        <div class="auth-kicker">Notre Dame of Midsayap College</div>
        <h1>Welcome!</h1>
        <p>Sign in to reserve your school supplies.</p>
      </div>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
          <ul class="mb-0 ps-3">
            <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="POST" action="<?= basePath() ?>/actions/login_action.php">
        <?= csrfField() ?>
        <div class="auth-field">
          <label for="identifier">Username</label>
          <input type="text" id="identifier" name="identifier" class="form-control" placeholder="Username" value="<?= e($old['identifier'] ?? '') ?>" required autofocus>
        </div>
        <div class="auth-field auth-password-field">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" class="form-control" placeholder="Password" required>
          <button type="button" class="auth-password-toggle" aria-label="Show password" data-password-toggle="password"><i class="bi bi-eye"></i></button>
        </div>
        <button type="submit" class="btn btn-primary auth-submit">Login</button>
      </form>

      <div class="auth-links">
        <a href="<?= basePath() ?>/login.php">Forgot Password?</a>
        <span>By logging in, you agree with our <a href="<?= basePath() ?>/index.php">Terms and Conditions</a></span>
      </div>

      <div class="auth-back-link">
        <a href="<?= basePath() ?>/index.php">&larr; Back to home</a>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
