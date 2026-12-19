<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireStudent();

$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM uniforms WHERE id = ? AND status = 'active'");
$stmt->execute([$id]);
$uniform = $stmt->fetch();

if (!$uniform) {
    setFlash('danger', 'Uniform not found.');
    redirectTo(basePath() . '/student/uniforms.php');
}

$sizeStmt = $pdo->prepare("SELECT * FROM uniform_sizes WHERE uniform_id = ? AND status = 'active' ORDER BY id");
$sizeStmt->execute([$id]);
$sizes = $sizeStmt->fetchAll();

$pageTitle = $uniform['name'];
include __DIR__ . '/../includes/header.php';
?>

<a href="<?= basePath() ?>/student/uniforms.php" class="btn btn-sm btn-outline-secondary mb-3"><i class="bi bi-arrow-left"></i> Back to Uniforms</a>

<div class="card">
  <div class="row g-0">
    <div class="col-md-5">
      <img src="<?= uniformImageUrl($uniform['image']) ?>" class="img-fluid rounded-start w-100 h-100 uniform-detail-img" alt="<?= e($uniform['name']) ?>">
    </div>
    <div class="col-md-7">
      <div class="card-body">
        <h4><?= e($uniform['name']) ?></h4>
        <div class="text-muted mb-3"><?= e($uniform['school_level']) ?> &middot; <?= e($uniform['gender']) ?> &middot; <?= e($uniform['type']) ?></div>
        <p><?= nl2br(e($uniform['description'])) ?></p>
        <div class="fw-semibold fs-5 mb-3"><?= money((float)$uniform['price']) ?></div>

        <h6>Available Sizes</h6>
        <div class="table-responsive mb-3">
          <table class="table table-sm">
            <thead><tr><th>Size</th><th>Available</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($sizes as $s): $a = availableStock((int)$s['stock_quantity'], (int)$s['reserved_quantity']); $st = stockStatusLabel($a); ?>
                <tr>
                  <td class="fw-semibold"><?= e($s['size']) ?></td>
                  <td><?= $a ?></td>
                  <td><span class="badge <?= $st['class'] ?>"><?= $st['label'] ?></span></td>
                </tr>
              <?php endforeach; ?>
              <?php if (empty($sizes)): ?>
                <tr><td colspan="3" class="text-muted">No sizes configured yet.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div id="reserve" class="border-top pt-3">
          <form method="POST" action="<?= basePath() ?>/actions/cart_action.php" class="row g-2 align-items-end">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add_uniform">
            <input type="hidden" name="uniform_id" value="<?= (int)$uniform['id'] ?>">
            <div class="col-auto">
              <label class="form-label small mb-1">Size</label>
              <select name="uniform_size_id" class="form-select" required>
                <option value="">Choose size</option>
                <?php foreach ($sizes as $s): $a = availableStock((int)$s['stock_quantity'], (int)$s['reserved_quantity']); ?>
                  <option value="<?= (int)$s['id'] ?>" <?= $a <= 0 ? 'disabled' : '' ?>>
                    <?= e($s['size']) ?> — <?= $a > 0 ? "$a available" : 'Out of Stock' ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-auto">
              <label class="form-label small mb-1">Quantity</label>
              <input type="number" name="quantity" class="form-control" value="1" min="1" style="width:100px">
            </div>
            <div class="col-auto">
              <button type="submit" class="btn btn-primary"><i class="bi bi-cart-plus"></i> Reserve Uniform</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
