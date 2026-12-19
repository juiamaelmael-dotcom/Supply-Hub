<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireStudent();

$pdo = getDB();

$search = trim($_GET['q'] ?? '');
$level = trim($_GET['school_level'] ?? '');
$type = trim($_GET['type'] ?? '');
$gender = trim($_GET['gender'] ?? '');
$availability = trim($_GET['availability'] ?? '');

$sql = "SELECT * FROM uniforms WHERE status = 'active'";
$params = [];
if ($search !== '') { $sql .= " AND name LIKE ?"; $params[] = "%$search%"; }
if ($level !== '') { $sql .= " AND school_level = ?"; $params[] = $level; }
if ($type !== '') { $sql .= " AND type = ?"; $params[] = $type; }
if ($gender !== '') { $sql .= " AND gender = ?"; $params[] = $gender; }
$sql .= " ORDER BY school_level, name";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$uniforms = $stmt->fetchAll();

// Compute total available stock per uniform (sum across sizes) for filtering/display
$sizeStmt = $pdo->prepare("SELECT * FROM uniform_sizes WHERE uniform_id = ? AND status = 'active'");
$uniformData = [];
foreach ($uniforms as $u) {
    $sizeStmt->execute([$u['id']]);
    $sizes = $sizeStmt->fetchAll();
    $totalAvail = 0;
    foreach ($sizes as $s) {
        $totalAvail += availableStock((int)$s['stock_quantity'], (int)$s['reserved_quantity']);
    }
    $statusInfo = stockStatusLabel($totalAvail, 10);
    if ($availability !== '' && $statusInfo['label'] !== $availability) {
        continue;
    }
    $uniformData[] = ['uniform' => $u, 'sizes' => $sizes, 'available' => $totalAvail, 'status' => $statusInfo];
}

$pageTitle = 'Uniforms';
include __DIR__ . '/../includes/header.php';
?>

<form class="filter-bar mb-4" method="GET">
  <input type="text" name="q" class="form-control" placeholder="Search uniforms..." value="<?= e($search) ?>">
  <select name="school_level" class="form-select">
    <option value="">All School Levels</option>
    <?php foreach (['College','Senior High School','Junior High School','Elementary'] as $lv): ?>
      <option value="<?= $lv ?>" <?= $level === $lv ? 'selected' : '' ?>><?= $lv ?></option>
    <?php endforeach; ?>
  </select>
  <select name="type" class="form-select">
    <option value="">All Types</option>
    <option value="Regular Uniform" <?= $type === 'Regular Uniform' ? 'selected' : '' ?>>Regular Uniform</option>
    <option value="PE Uniform" <?= $type === 'PE Uniform' ? 'selected' : '' ?>>PE Uniform</option>
  </select>
  <select name="gender" class="form-select">
    <option value="">All Genders</option>
    <option value="Male" <?= $gender === 'Male' ? 'selected' : '' ?>>Male</option>
    <option value="Female" <?= $gender === 'Female' ? 'selected' : '' ?>>Female</option>
    <option value="Unisex" <?= $gender === 'Unisex' ? 'selected' : '' ?>>Unisex</option>
  </select>
  <select name="availability" class="form-select">
    <option value="">All Availability</option>
    <option value="Available" <?= $availability === 'Available' ? 'selected' : '' ?>>Available</option>
    <option value="Low Stock" <?= $availability === 'Low Stock' ? 'selected' : '' ?>>Low Stock</option>
    <option value="Out of Stock" <?= $availability === 'Out of Stock' ? 'selected' : '' ?>>Out of Stock</option>
  </select>
  <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Filter</button>
  <?php if ($search || $level || $type || $gender || $availability): ?>
    <a href="<?= basePath() ?>/student/uniforms.php" class="btn btn-outline-secondary">Clear</a>
  <?php endif; ?>
</form>

<div class="row g-4">
  <?php if (empty($uniformData)): ?>
    <div class="col-12"><div class="empty-state">No uniforms match your search.</div></div>
  <?php endif; ?>
  <?php foreach ($uniformData as $ud): $u = $ud['uniform']; ?>
    <div class="col-sm-6 col-lg-4 col-xl-3">
      <div class="card h-100 uniform-card">
        <img src="<?= uniformImageUrl($u['image']) ?>" class="card-img-top uniform-card-img" alt="<?= e($u['name']) ?>">
        <div class="card-body d-flex flex-column">
          <h6 class="card-title"><?= e($u['name']) ?></h6>
          <div class="text-muted small mb-1"><?= e($u['school_level']) ?> &middot; <?= e($u['gender']) ?></div>
          <div class="text-muted small mb-2"><?= e($u['type']) ?></div>
          <div class="fw-semibold mb-2"><?= money((float)$u['price']) ?></div>
          <div class="mb-2">
            <span class="badge <?= $ud['status']['class'] ?>"><?= $ud['status']['label'] ?></span>
            <span class="text-muted small ms-1"><?= count(array_filter($ud['sizes'], fn($s) => availableStock((int)$s['stock_quantity'],(int)$s['reserved_quantity']) > 0)) ?> size(s) in stock</span>
          </div>
          <div class="mt-auto d-flex gap-2">
            <a href="<?= basePath() ?>/student/uniform_details.php?id=<?= (int)$u['id'] ?>" class="btn btn-outline-primary btn-sm flex-fill">View Details</a>
            <a href="<?= basePath() ?>/student/uniform_details.php?id=<?= (int)$u['id'] ?>#reserve" class="btn btn-primary btn-sm flex-fill">Reserve</a>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
