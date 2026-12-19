<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = getDB();
$uniforms = $pdo->query("SELECT * FROM uniforms ORDER BY school_level, name")->fetchAll();

$selectedId = (int)($_GET['uniform_id'] ?? ($uniforms[0]['id'] ?? 0));
$selected = null;
foreach ($uniforms as $u) {
    if ((int)$u['id'] === $selectedId) { $selected = $u; break; }
}

$sizes = [];
if ($selected) {
    $stmt = $pdo->prepare("SELECT * FROM uniform_sizes WHERE uniform_id = ? ORDER BY id");
    $stmt->execute([$selectedId]);
    $sizes = $stmt->fetchAll();
}

$pageTitle = 'Size Availability';
include __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
  <div class="col-md-4">
    <div class="card">
      <div class="card-header">Select Uniform</div>
      <div class="list-group list-group-flush">
        <?php foreach ($uniforms as $u): ?>
          <a href="<?= basePath() ?>/admin/uniform_sizes.php?uniform_id=<?= (int)$u['id'] ?>"
             class="list-group-item list-group-item-action <?= (int)$u['id'] === $selectedId ? 'active' : '' ?>">
            <?= e($u['name']) ?>
            <div class="small <?= (int)$u['id'] === $selectedId ? '' : 'text-muted' ?>"><?= e($u['school_level']) ?> &middot; <?= e($u['type']) ?></div>
          </a>
        <?php endforeach; ?>
        <?php if (empty($uniforms)): ?>
          <div class="list-group-item text-muted">No uniforms yet. <a href="<?= basePath() ?>/admin/uniform_add.php">Add one</a>.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-md-8">
    <?php if ($selected): ?>
    <div class="card mb-3">
      <div class="card-header"><?= e($selected['name']) ?> — Size Availability</div>
      <div class="table-responsive">
        <table class="table mb-0 align-middle">
          <thead><tr><th>Size</th><th>Stock</th><th>Reserved</th><th>Available</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php if (empty($sizes)): ?>
              <tr><td colspan="6" class="text-center text-muted py-3">No sizes yet. Add one below.</td></tr>
            <?php else: foreach ($sizes as $s): $a = availableStock((int)$s['stock_quantity'], (int)$s['reserved_quantity']); $st = stockStatusLabel($a); $fid = 'size-form-' . (int)$s['id']; $did = 'size-del-' . (int)$s['id']; ?>
              <tr>
                  <td class="fw-semibold"><?= e($s['size']) ?></td>
                  <td style="max-width:110px;"><input type="number" min="<?= (int)$s['reserved_quantity'] ?>" name="stock_quantity" form="<?= $fid ?>" value="<?= (int)$s['stock_quantity'] ?>" class="form-control form-control-sm"></td>
                  <td><?= (int)$s['reserved_quantity'] ?></td>
                  <td><?= $a ?></td>
                  <td>
                    <select name="status" form="<?= $fid ?>" class="form-select form-select-sm" style="width:110px;">
                      <option value="active" <?= $s['status']==='active'?'selected':'' ?>>Active</option>
                      <option value="inactive" <?= $s['status']==='inactive'?'selected':'' ?>>Inactive</option>
                    </select>
                  </td>
                  <td class="text-nowrap">
                    <form id="<?= $fid ?>" method="POST" action="<?= basePath() ?>/actions/uniform_size_crud_action.php" class="d-inline">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="update">
                      <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                      <input type="hidden" name="uniform_id" value="<?= $selectedId ?>">
                    </form>
                    <button class="btn btn-sm btn-outline-primary" form="<?= $fid ?>" title="Save"><i class="bi bi-check-lg"></i></button>
                    <form id="<?= $did ?>" method="POST" action="<?= basePath() ?>/actions/uniform_size_crud_action.php" class="d-inline" onsubmit="return confirm('Delete this size?');">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                      <input type="hidden" name="uniform_id" value="<?= $selectedId ?>">
                      <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                    </form>
                  </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-header">Add Size Availability</div>
      <div class="card-body">
        <form method="POST" action="<?= basePath() ?>/actions/uniform_size_crud_action.php" class="row g-2 align-items-end">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="add">
          <input type="hidden" name="uniform_id" value="<?= $selectedId ?>">
          <div class="col-auto">
            <label class="form-label small mb-1">Size</label>
            <select name="size" class="form-select">
              <?php foreach (['XS','S','M','L','XL','2XL','3XL'] as $sz): ?><option value="<?= $sz ?>"><?= $sz ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-auto">
            <label class="form-label small mb-1">Initial Stock</label>
            <input type="number" name="stock_quantity" min="0" value="0" class="form-control" style="width:120px;">
          </div>
          <div class="col-auto">
            <button class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add Size</button>
          </div>
        </form>
      </div>
    </div>
    <?php else: ?>
      <div class="empty-state">Select a uniform on the left to manage its sizes.</div>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
