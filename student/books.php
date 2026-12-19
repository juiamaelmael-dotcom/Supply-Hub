<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireStudent();

$pdo = getDB();

$search = trim($_GET['q'] ?? '');
$subject = trim($_GET['subject'] ?? '');
$grade = trim($_GET['grade_level'] ?? '');
$availability = trim($_GET['availability'] ?? '');

$sql = "SELECT * FROM books WHERE status = 'active'";
$params = [];

if ($search !== '') {
    $sql .= " AND (title LIKE ? OR author LIKE ? OR isbn LIKE ?)";
    $like = "%$search%";
    array_push($params, $like, $like, $like);
}
if ($subject !== '') {
    $sql .= " AND subject = ?";
    $params[] = $subject;
}
if ($grade !== '') {
    $sql .= " AND grade_level = ?";
    $params[] = $grade;
}
$sql .= " ORDER BY title ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

if ($availability !== '') {
    $books = array_values(array_filter($books, function ($b) use ($availability) {
        $avail = availableStock((int)$b['stock_quantity'], (int)$b['reserved_quantity']);
        $status = stockStatusLabel($avail)['label'];
        return $status === $availability;
    }));
}

$subjects = $pdo->query("SELECT DISTINCT subject FROM books WHERE status='active' AND subject IS NOT NULL AND subject <> '' ORDER BY subject")->fetchAll(PDO::FETCH_COLUMN);
$grades = $pdo->query("SELECT DISTINCT grade_level FROM books WHERE status='active' AND grade_level IS NOT NULL AND grade_level <> '' ORDER BY grade_level")->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Books';
include __DIR__ . '/../includes/header.php';
?>

<form class="filter-bar mb-4" method="GET">
  <input type="text" name="q" class="form-control" placeholder="Search books..." value="<?= e($search) ?>">
  <select name="subject" class="form-select">
    <option value="">All Subjects</option>
    <?php foreach ($subjects as $s): ?>
      <option value="<?= e($s) ?>" <?= $subject === $s ? 'selected' : '' ?>><?= e($s) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="grade_level" class="form-select">
    <option value="">All Grade Levels</option>
    <?php foreach ($grades as $g): ?>
      <option value="<?= e($g) ?>" <?= $grade === $g ? 'selected' : '' ?>><?= e($g) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="availability" class="form-select">
    <option value="">All Availability</option>
    <option value="Available" <?= $availability === 'Available' ? 'selected' : '' ?>>Available</option>
    <option value="Low Stock" <?= $availability === 'Low Stock' ? 'selected' : '' ?>>Low Stock</option>
    <option value="Out of Stock" <?= $availability === 'Out of Stock' ? 'selected' : '' ?>>Out of Stock</option>
  </select>
  <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Filter</button>
  <?php if ($search || $subject || $grade || $availability): ?>
    <a href="<?= basePath() ?>/student/books.php" class="btn btn-outline-secondary">Clear</a>
  <?php endif; ?>
</form>

<div class="row g-4">
  <?php if (empty($books)): ?>
    <div class="col-12"><div class="empty-state">No books match your search.</div></div>
  <?php endif; ?>
  <?php foreach ($books as $b): $avail = availableStock((int)$b['stock_quantity'], (int)$b['reserved_quantity']); $status = stockStatusLabel($avail); ?>
    <div class="col-sm-6 col-lg-4 col-xl-3">
      <div class="card h-100 book-card">
        <img src="<?= bookImageUrl($b['image']) ?>" class="card-img-top book-card-img" alt="<?= e($b['title']) ?>">
        <div class="card-body d-flex flex-column">
          <h6 class="card-title"><?= e($b['title']) ?></h6>
          <div class="text-muted small mb-1"><?= e($b['subject']) ?> &middot; <?= e($b['grade_level']) ?></div>
          <div class="fw-semibold mb-2"><?= money((float)$b['price']) ?></div>
          <div class="mb-2">
            <span class="badge <?= $status['class'] ?>"><?= $status['label'] ?></span>
            <span class="text-muted small ms-1"><?= $avail ?> available</span>
          </div>
          <div class="mt-auto d-flex gap-2">
            <a href="<?= basePath() ?>/student/book_details.php?id=<?= (int)$b['id'] ?>" class="btn btn-outline-primary btn-sm flex-fill">View Details</a>
            <a href="<?= basePath() ?>/student/book_details.php?id=<?= (int)$b['id'] ?>#reserve" class="btn btn-primary btn-sm flex-fill <?= $avail <= 0 ? 'disabled' : '' ?>">Reserve</a>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
