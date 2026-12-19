<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireStudent();

$user = currentUser();
$cart = $_SESSION['cart'] ?? [];
$total = 0;
foreach ($cart as $line) {
    $total += $line['unit_price'] * $line['quantity'];
}

$pageTitle = 'Review Reservation';
include __DIR__ . '/../includes/header.php';
?>

<h5 class="mb-3">Review Reservation</h5>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card mb-3">
      <div class="card-header">Student Information</div>
      <div class="card-body">
        <div class="row">
          <div class="col-sm-6"><span class="text-muted small">Name</span><div class="fw-semibold"><?= e($user['name']) ?></div></div>
          <div class="col-sm-6"><span class="text-muted small">Student ID</span><div class="fw-semibold"><?= e($user['student_id'] ?? '—') ?></div></div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">Reserved Items</div>
      <div class="table-responsive">
        <table class="table mb-0 align-middle">
          <thead><tr><th>Item</th><th>Size</th><th>Quantity</th><th>Price</th><th>Subtotal</th><th></th></tr></thead>
          <tbody>
            <?php if (empty($cart)): ?>
              <tr><td colspan="6" class="text-center text-muted py-4">Your cart is empty. Browse <a href="<?= basePath() ?>/student/books.php">books</a> or <a href="<?= basePath() ?>/student/uniforms.php">uniforms</a> to add items.</td></tr>
            <?php else: foreach ($cart as $i => $line): ?>
              <tr>
                <td><?= e($line['name']) ?><div class="text-muted small text-capitalize"><?= e($line['item_type']) ?></div></td>
                <td><?= e($line['size_label'] ?? '—') ?></td>
                <td><?= (int)$line['quantity'] ?></td>
                <td><?= money($line['unit_price']) ?></td>
                <td><?= money($line['unit_price'] * $line['quantity']) ?></td>
                <td>
                  <form method="POST" action="<?= basePath() ?>/actions/cart_action.php">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="index" value="<?= $i ?>">
                    <button class="btn btn-sm btn-outline-danger" title="Remove"><i class="bi bi-trash"></i></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between mb-3">
          <span class="fw-semibold">Total Amount</span>
          <span class="fw-bold fs-5"><?= money($total) ?></span>
        </div>
        <?php if (!empty($cart)): ?>
        <form method="POST" action="<?= basePath() ?>/actions/reservation_action.php">
          <?= csrfField() ?>
          <div class="mb-3">
            <label class="form-label">Notes (optional)</label>
            <textarea name="notes" class="form-control" rows="3" placeholder="Any additional notes for the School Supply Office..."></textarea>
          </div>
          <button type="submit" class="btn btn-primary w-100">Confirm Reservation</button>
        </form>
        <?php else: ?>
          <a href="<?= basePath() ?>/student/books.php" class="btn btn-outline-primary w-100">Browse Supplies</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
