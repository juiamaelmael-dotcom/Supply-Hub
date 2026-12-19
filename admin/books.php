<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = getDB();
$search = trim($_GET['q'] ?? '');

$sql = "SELECT * FROM books WHERE 1=1";
$params = [];
if ($search !== '') {
    $sql .= " AND (title LIKE ? OR author LIKE ? OR isbn LIKE ?)";
    $like = "%$search%";
    array_push($params, $like, $like, $like);
}
$sql .= " ORDER BY title";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

$pageTitle = 'Manage Books';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <form class="filter-bar mb-0" method="GET">
    <input type="text" name="q" class="form-control" placeholder="Search books..." value="<?= e($search) ?>">
    <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i></button>
  </form>
  <a href="<?= basePath() ?>/admin/book_add.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add Book</a>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead><tr><th>Book</th><th>Subject</th><th>Grade</th><th>Price</th><th>Stock</th><th>Reserved</th><th>Available</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php if (empty($books)): ?>
          <tr><td colspan="9" class="text-center text-muted py-4">No books found.</td></tr>
        <?php else: foreach ($books as $b): $a = availableStock((int)$b['stock_quantity'], (int)$b['reserved_quantity']); ?>
          <tr>
            <td class="d-flex align-items-center gap-2">
              <img src="<?= bookImageUrl($b['image']) ?>" class="table-thumb" alt="">
              <span class="fw-semibold"><?= e($b['title']) ?></span>
            </td>
            <td><?= e($b['subject']) ?></td>
            <td><?= e($b['grade_level']) ?></td>
            <td><?= money((float)$b['price']) ?></td>
            <td><?= (int)$b['stock_quantity'] ?></td>
            <td><?= (int)$b['reserved_quantity'] ?></td>
            <td><?= $a ?></td>
            <td><span class="badge <?= $b['status'] === 'active' ? 'bg-success' : 'bg-secondary' ?>"><?= ucfirst($b['status']) ?></span></td>
            <td class="text-nowrap">
              <a href="<?= basePath() ?>/admin/book_edit.php?id=<?= (int)$b['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
              <form method="POST" action="<?= basePath() ?>/actions/book_crud_action.php" class="d-inline">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="toggle_status">
                <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                <button class="btn btn-sm btn-outline-secondary" title="<?= $b['status']==='active'?'Deactivate':'Activate' ?>"><i class="bi bi-toggle2-<?= $b['status']==='active'?'on':'off' ?>"></i></button>
              </form>
              <form method="POST" action="<?= basePath() ?>/actions/book_crud_action.php" class="d-inline" onsubmit="return confirm('Delete this book? If it has reservation history it will be deactivated instead.');">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
              </form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
