<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = getDB();
$tab = $_GET['tab'] ?? 'books';

$books = $pdo->query("SELECT * FROM books ORDER BY title")->fetchAll();
$sizes = $pdo->query("
    SELECT us.*, u.name AS uniform_name FROM uniform_sizes us
    JOIN uniforms u ON u.id = us.uniform_id ORDER BY u.name, us.id
")->fetchAll();

$pageTitle = 'Inventory';
include __DIR__ . '/../includes/header.php';
?>

<ul class="nav nav-tabs mb-3">
  <li class="nav-item"><a class="nav-link <?= $tab==='books'?'active':'' ?>" href="?tab=books">Books</a></li>
  <li class="nav-item"><a class="nav-link <?= $tab==='uniforms'?'active':'' ?>" href="?tab=uniforms">Size Availability</a></li>
</ul>

<?php if ($tab === 'books'): ?>
<div class="card">
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead><tr><th>Supply</th><th>Category</th><th>Stock</th><th>Reserved</th><th>Available</th><th>Status</th><th>Update Stock</th></tr></thead>
      <tbody>
        <?php foreach ($books as $b): $a = availableStock((int)$b['stock_quantity'], (int)$b['reserved_quantity']); $st = stockStatusLabel($a); ?>
          <tr>
            <td class="fw-semibold"><?= e($b['title']) ?></td>
            <td>Book</td>
            <td><?= (int)$b['stock_quantity'] ?></td>
            <td><?= (int)$b['reserved_quantity'] ?></td>
            <td><?= $a ?></td>
            <td><span class="badge <?= $st['class'] ?>"><?= $st['label'] ?></span></td>
            <td>
              <form method="POST" action="<?= basePath() ?>/actions/inventory_action.php" class="d-flex gap-2">
                <?= csrfField() ?>
                <input type="hidden" name="item_type" value="book">
                <input type="hidden" name="item_id" value="<?= (int)$b['id'] ?>">
                <input type="hidden" name="return_to" value="<?= basePath() ?>/admin/inventory.php?tab=books">
                <input type="number" min="<?= (int)$b['reserved_quantity'] ?>" name="stock_quantity" value="<?= (int)$b['stock_quantity'] ?>" class="form-control form-control-sm" style="width:100px;">
                <button class="btn btn-sm btn-outline-primary">Update</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php else: ?>
<div class="card">
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead><tr><th>Uniform</th><th>Size</th><th>Stock</th><th>Reserved</th><th>Available</th><th>Status</th><th>Update Stock</th></tr></thead>
      <tbody>
        <?php foreach ($sizes as $s): $a = availableStock((int)$s['stock_quantity'], (int)$s['reserved_quantity']); $st = stockStatusLabel($a); ?>
          <tr>
            <td class="fw-semibold"><?= e($s['uniform_name']) ?></td>
            <td><?= e($s['size']) ?></td>
            <td><?= (int)$s['stock_quantity'] ?></td>
            <td><?= (int)$s['reserved_quantity'] ?></td>
            <td><?= $a ?></td>
            <td><span class="badge <?= $st['class'] ?>"><?= $st['label'] ?></span></td>
            <td>
              <form method="POST" action="<?= basePath() ?>/actions/inventory_action.php" class="d-flex gap-2">
                <?= csrfField() ?>
                <input type="hidden" name="item_type" value="uniform_size">
                <input type="hidden" name="item_id" value="<?= (int)$s['id'] ?>">
                <input type="hidden" name="return_to" value="<?= basePath() ?>/admin/inventory.php?tab=uniforms">
                <input type="number" min="<?= (int)$s['reserved_quantity'] ?>" name="stock_quantity" value="<?= (int)$s['stock_quantity'] ?>" class="form-control form-control-sm" style="width:100px;">
                <button class="btn btn-sm btn-outline-primary">Update</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
