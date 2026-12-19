<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = getDB();
$search = trim($_GET['q'] ?? '');

$sql = "SELECT * FROM uniforms WHERE 1=1";
$params = [];
if ($search !== '') { $sql .= " AND name LIKE ?"; $params[] = "%$search%"; }
$sql .= " ORDER BY school_level, name";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$uniforms = $stmt->fetchAll();

$sizeCountStmt = $pdo->prepare("SELECT COUNT(*) c, COALESCE(SUM(stock_quantity - reserved_quantity),0) a FROM uniform_sizes WHERE uniform_id = ? AND status='active'");

$pageTitle = 'Manage Uniforms';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <form class="filter-bar mb-0" method="GET">
    <input type="text" name="q" class="form-control" placeholder="Search uniforms..." value="<?= e($search) ?>">
    <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i></button>
  </form>
  <a href="<?= basePath() ?>/admin/uniform_add.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add Uniform</a>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead><tr><th>Uniform</th><th>Level</th><th>Gender</th><th>Type</th><th>Price</th><th>Sizes</th><th>Available</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php if (empty($uniforms)): ?>
          <tr><td colspan="9" class="text-center text-muted py-4">No uniforms found.</td></tr>
        <?php else: foreach ($uniforms as $u): $sizeCountStmt->execute([$u['id']]); $sc = $sizeCountStmt->fetch(); ?>
          <tr>
            <td class="d-flex align-items-center gap-2">
              <img src="<?= uniformImageUrl($u['image']) ?>" class="table-thumb" alt="">
              <span class="fw-semibold"><?= e($u['name']) ?></span>
            </td>
            <td><?= e($u['school_level']) ?></td>
            <td><?= e($u['gender']) ?></td>
            <td><?= e($u['type']) ?></td>
            <td><?= money((float)$u['price']) ?></td>
            <td><?= (int)$sc['c'] ?></td>
            <td><?= (int)$sc['a'] ?></td>
            <td><span class="badge <?= $u['status'] === 'active' ? 'bg-success' : 'bg-secondary' ?>"><?= ucfirst($u['status']) ?></span></td>
            <td class="text-nowrap">
              <a href="<?= basePath() ?>/admin/uniform_sizes.php?uniform_id=<?= (int)$u['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Sizes"><i class="bi bi-rulers"></i></a>
              <a href="<?= basePath() ?>/admin/uniform_edit.php?id=<?= (int)$u['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
              <form method="POST" action="<?= basePath() ?>/actions/uniform_crud_action.php" class="d-inline">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="toggle_status">
                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                <button class="btn btn-sm btn-outline-secondary" title="<?= $u['status']==='active'?'Deactivate':'Activate' ?>"><i class="bi bi-toggle2-<?= $u['status']==='active'?'on':'off' ?>"></i></button>
              </form>
              <form method="POST" action="<?= basePath() ?>/actions/uniform_crud_action.php" class="d-inline" onsubmit="return confirm('Delete this uniform? If it has reservation history it will be deactivated instead.');">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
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
