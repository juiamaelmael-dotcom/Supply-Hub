<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireStudent();

$pdo = getDB();
$search = trim($_GET['q'] ?? '');

$rows = [];

$bookSql = "SELECT * FROM books WHERE status = 'active'";
$bookParams = [];
if ($search !== '') { $bookSql .= " AND title LIKE ?"; $bookParams[] = "%$search%"; }
$stmt = $pdo->prepare($bookSql);
$stmt->execute($bookParams);
foreach ($stmt->fetchAll() as $b) {
    $a = availableStock((int)$b['stock_quantity'], (int)$b['reserved_quantity']);
    $rows[] = [
        'supply' => $b['title'], 'category' => 'Book', 'level' => $b['grade_level'], 'size' => '—',
        'available' => $a, 'status' => stockStatusLabel($a),
        'link' => basePath() . '/student/book_details.php?id=' . $b['id'],
    ];
}

$uniSql = "SELECT * FROM uniforms WHERE status = 'active'";
$uniParams = [];
if ($search !== '') { $uniSql .= " AND name LIKE ?"; $uniParams[] = "%$search%"; }
$stmt = $pdo->prepare($uniSql);
$stmt->execute($uniParams);
$uniforms = $stmt->fetchAll();
$sizeStmt = $pdo->prepare("SELECT * FROM uniform_sizes WHERE uniform_id = ? AND status = 'active'");
foreach ($uniforms as $u) {
    $sizeStmt->execute([$u['id']]);
    $sizes = $sizeStmt->fetchAll();
    if (empty($sizes)) {
        $rows[] = [
            'supply' => $u['name'], 'category' => 'Uniform', 'level' => $u['school_level'], 'size' => '—',
            'available' => 0, 'status' => stockStatusLabel(0),
            'link' => basePath() . '/student/uniform_details.php?id=' . $u['id'],
        ];
        continue;
    }
    foreach ($sizes as $s) {
        $a = availableStock((int)$s['stock_quantity'], (int)$s['reserved_quantity']);
        $rows[] = [
            'supply' => $u['name'], 'category' => 'Uniform', 'level' => $u['school_level'], 'size' => $s['size'],
            'available' => $a, 'status' => stockStatusLabel($a),
            'link' => basePath() . '/student/uniform_details.php?id=' . $u['id'],
        ];
    }
}

$pageTitle = 'Check Availability';
include __DIR__ . '/../includes/header.php';
?>

<h5 class="mb-1">Check Supply Availability</h5>
<p class="text-muted">Search all books and uniforms to see current stock before reserving.</p>

<form class="filter-bar mb-4" method="GET">
  <input type="text" name="q" class="form-control" placeholder="Search all supplies..." value="<?= e($search) ?>">
  <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Search</button>
  <?php if ($search): ?><a href="<?= basePath() ?>/student/availability.php" class="btn btn-outline-secondary">Clear</a><?php endif; ?>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead>
        <tr><th>Supply</th><th>Category</th><th>School Level</th><th>Size</th><th>Available</th><th>Status</th><th></th></tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">No supplies found.</td></tr>
        <?php else: foreach ($rows as $r): ?>
          <tr>
            <td class="fw-semibold"><?= e($r['supply']) ?></td>
            <td><?= e($r['category']) ?></td>
            <td><?= e($r['level']) ?></td>
            <td><?= e($r['size']) ?></td>
            <td><?= $r['available'] ?></td>
            <td><span class="badge <?= $r['status']['class'] ?>"><?= $r['status']['label'] ?></span></td>
            <td><a href="<?= $r['link'] ?>" class="btn btn-sm btn-outline-primary">View</a></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
