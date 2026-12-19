<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireStudent();

$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM books WHERE id = ? AND status = 'active'");
$stmt->execute([$id]);
$book = $stmt->fetch();

if (!$book) {
    setFlash('danger', 'Book not found.');
    redirectTo(basePath() . '/student/books.php');
}

$avail = availableStock((int)$book['stock_quantity'], (int)$book['reserved_quantity']);
$status = stockStatusLabel($avail);

$pageTitle = $book['title'];
include __DIR__ . '/../includes/header.php';
?>

<a href="<?= basePath() ?>/student/books.php" class="btn btn-sm btn-outline-secondary mb-3"><i class="bi bi-arrow-left"></i> Back to Books</a>

<div class="card">
  <div class="row g-0">
    <div class="col-md-4">
      <img src="<?= bookImageUrl($book['image']) ?>" class="img-fluid rounded-start w-100 h-100 book-detail-img" alt="<?= e($book['title']) ?>">
    </div>
    <div class="col-md-8">
      <div class="card-body">
        <h4><?= e($book['title']) ?></h4>
        <div class="text-muted mb-2"><?= e($book['subject']) ?> &middot; <?= e($book['grade_level']) ?></div>
        <table class="table table-borderless table-sm w-auto mb-3">
          <tr><th class="text-muted">Author</th><td><?= e($book['author'] ?: '—') ?></td></tr>
          <tr><th class="text-muted">ISBN</th><td><?= e($book['isbn'] ?: '—') ?></td></tr>
          <tr><th class="text-muted">Price</th><td class="fw-semibold"><?= money((float)$book['price']) ?></td></tr>
          <tr><th class="text-muted">Availability</th><td><span class="badge <?= $status['class'] ?>"><?= $status['label'] ?></span> <?= $avail ?> available</td></tr>
        </table>
        <p><?= nl2br(e($book['description'])) ?></p>

        <div id="reserve" class="border-top pt-3">
          <?php if ($avail > 0): ?>
          <form method="POST" action="<?= basePath() ?>/actions/cart_action.php" class="row g-2 align-items-end">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add_book">
            <input type="hidden" name="book_id" value="<?= (int)$book['id'] ?>">
            <div class="col-auto">
              <label class="form-label small mb-1">Quantity</label>
              <input type="number" name="quantity" class="form-control" value="1" min="1" max="<?= $avail ?>" style="width:100px">
            </div>
            <div class="col-auto">
              <button type="submit" class="btn btn-primary"><i class="bi bi-cart-plus"></i> Reserve Book</button>
            </div>
          </form>
          <?php else: ?>
            <button class="btn btn-secondary" disabled>Out of Stock</button>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
