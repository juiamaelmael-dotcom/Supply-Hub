<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireStudent();

$pdo = getDB();
$user = currentUser();

$availableBooks = (int)$pdo->query("SELECT COUNT(*) c FROM books WHERE status='active' AND (stock_quantity - reserved_quantity) > 0")->fetch()['c'];
$availableUniforms = (int)$pdo->query("SELECT COUNT(*) c FROM uniforms WHERE status='active'")->fetch()['c'];

$countStmt = $pdo->prepare("SELECT status, COUNT(*) c FROM reservations WHERE user_id = ? GROUP BY status");
$countStmt->execute([$user['id']]);
$statusCounts = array_fill_keys(['Pending','Approved','Ready for Pickup','Completed','Rejected','Cancelled'], 0);
foreach ($countStmt->fetchAll() as $row) {
    $statusCounts[$row['status']] = (int)$row['c'];
}

$recentStmt = $pdo->prepare("
    SELECT r.*, (SELECT COUNT(*) FROM reservation_items ri WHERE ri.reservation_id = r.id) AS item_count
    FROM reservations r WHERE r.user_id = ? ORDER BY r.created_at DESC LIMIT 5
");
$recentStmt->execute([$user['id']]);
$recent = $recentStmt->fetchAll();

$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/header.php';
?>

<h5 class="mb-3">Welcome, <?= e($user['name']) ?></h5>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-4 col-lg-2-4">
    <div class="stat-card">
      <div class="stat-icon text-primary"><i class="bi bi-journal-bookmark"></i></div>
      <div class="stat-value"><?= $availableBooks ?></div>
      <div class="stat-label">Available Books</div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-lg-2-4">
    <div class="stat-card">
      <div class="stat-icon text-primary"><i class="bi bi-person-vcard"></i></div>
      <div class="stat-value"><?= $availableUniforms ?></div>
      <div class="stat-label">Available Uniforms</div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-lg-2-4">
    <div class="stat-card">
      <div class="stat-icon text-secondary"><i class="bi bi-hourglass-split"></i></div>
      <div class="stat-value"><?= $statusCounts['Pending'] ?></div>
      <div class="stat-label">Pending Reservations</div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-lg-2-4">
    <div class="stat-card">
      <div class="stat-icon text-info"><i class="bi bi-check2-circle"></i></div>
      <div class="stat-value"><?= $statusCounts['Approved'] ?></div>
      <div class="stat-label">Approved Reservations</div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-lg-2-4">
    <div class="stat-card">
      <div class="stat-icon text-primary"><i class="bi bi-bag-check"></i></div>
      <div class="stat-value"><?= $statusCounts['Ready for Pickup'] ?></div>
      <div class="stat-label">Ready for Pickup</div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-6">
    <a href="<?= basePath() ?>/student/books.php" class="quick-action-card">
      <i class="bi bi-book"></i>
      <div>
        <div class="fw-semibold">Browse Books</div>
        <div class="text-muted small">Check availability and reserve textbooks</div>
      </div>
    </a>
  </div>
  <div class="col-md-6">
    <a href="<?= basePath() ?>/student/uniforms.php" class="quick-action-card">
      <i class="bi bi-person-vcard"></i>
      <div>
        <div class="fw-semibold">Browse Uniforms</div>
        <div class="text-muted small">Select size and reserve uniforms</div>
      </div>
    </a>
  </div>
</div>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>Recent Reservations</span>
    <a href="<?= basePath() ?>/student/reservations.php" class="small">View all</a>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead>
        <tr><th>Reservation Code</th><th>Date</th><th>Items</th><th>Status</th><th></th></tr>
      </thead>
      <tbody>
        <?php if (empty($recent)): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">No reservations yet. Start by browsing books or uniforms.</td></tr>
        <?php else: foreach ($recent as $r): ?>
          <tr>
            <td class="fw-semibold"><?= e($r['reservation_code']) ?></td>
            <td><?= date('M j, Y', strtotime($r['created_at'])) ?></td>
            <td><?= (int)$r['item_count'] ?> item(s)</td>
            <td><span class="badge <?= reservationStatusClass($r['status']) ?>"><?= e($r['status']) ?></span></td>
            <td><a href="<?= basePath() ?>/student/reservation_details.php?id=<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline-primary">View</a></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
