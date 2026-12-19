<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = getDB();

$totalBooks = (int)$pdo->query("SELECT COUNT(*) c FROM books WHERE status='active'")->fetch()['c'];
$totalUniforms = (int)$pdo->query("SELECT COUNT(*) c FROM uniforms WHERE status='active'")->fetch()['c'];

$lowStockBooks = 0; $outStockBooks = 0;
foreach ($pdo->query("SELECT stock_quantity, reserved_quantity FROM books WHERE status='active'") as $b) {
    $a = availableStock((int)$b['stock_quantity'], (int)$b['reserved_quantity']);
    if ($a <= 0) $outStockBooks++; elseif ($a <= 5) $lowStockBooks++;
}
$lowStockSizes = 0; $outStockSizes = 0;
foreach ($pdo->query("SELECT stock_quantity, reserved_quantity FROM uniform_sizes WHERE status='active'") as $s) {
    $a = availableStock((int)$s['stock_quantity'], (int)$s['reserved_quantity']);
    if ($a <= 0) $outStockSizes++; elseif ($a <= 5) $lowStockSizes++;
}

$statusCounts = array_fill_keys(['Pending','Approved','Ready for Pickup','Completed','Rejected','Cancelled'], 0);
foreach ($pdo->query("SELECT status, COUNT(*) c FROM reservations GROUP BY status") as $row) {
    $statusCounts[$row['status']] = (int)$row['c'];
}

$recent = $pdo->query("
    SELECT r.*, u.name AS student_name, (SELECT COUNT(*) FROM reservation_items ri WHERE ri.reservation_id = r.id) AS item_count
    FROM reservations r JOIN users u ON u.id = r.user_id
    ORDER BY r.created_at DESC LIMIT 8
")->fetchAll();

$pageTitle = 'Admin Dashboard';
include __DIR__ . '/../includes/header.php';
?>

<div class="row g-3 mb-3">
  <div class="col-6 col-md-3">
    <div class="stat-card"><div class="stat-icon text-primary"><i class="bi bi-book"></i></div><div class="stat-value"><?= $totalBooks ?></div><div class="stat-label">Total Books</div></div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card"><div class="stat-icon text-primary"><i class="bi bi-person-vcard"></i></div><div class="stat-value"><?= $totalUniforms ?></div><div class="stat-label">Total Uniforms</div></div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card"><div class="stat-icon text-warning"><i class="bi bi-exclamation-triangle"></i></div><div class="stat-value"><?= $lowStockBooks + $lowStockSizes ?></div><div class="stat-label">Low Stock</div></div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card"><div class="stat-icon text-danger"><i class="bi bi-x-octagon"></i></div><div class="stat-value"><?= $outStockBooks + $outStockSizes ?></div><div class="stat-label">Out of Stock</div></div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="stat-card"><div class="stat-icon text-secondary"><i class="bi bi-hourglass-split"></i></div><div class="stat-value"><?= $statusCounts['Pending'] ?></div><div class="stat-label">Pending Reservations</div></div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card"><div class="stat-icon text-info"><i class="bi bi-check2-circle"></i></div><div class="stat-value"><?= $statusCounts['Approved'] ?></div><div class="stat-label">Approved Reservations</div></div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card"><div class="stat-icon text-primary"><i class="bi bi-bag-check"></i></div><div class="stat-value"><?= $statusCounts['Ready for Pickup'] ?></div><div class="stat-label">Ready for Pickup</div></div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card"><div class="stat-icon text-success"><i class="bi bi-check-circle"></i></div><div class="stat-value"><?= $statusCounts['Completed'] ?></div><div class="stat-label">Completed</div></div>
  </div>
</div>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>Recent Reservations</span>
    <a href="<?= basePath() ?>/admin/reservations.php" class="small">View all</a>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead><tr><th>Reservation Code</th><th>Student</th><th>Items</th><th>Date</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php if (empty($recent)): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">No reservations yet.</td></tr>
        <?php else: foreach ($recent as $r): ?>
          <tr>
            <td class="fw-semibold"><?= e($r['reservation_code']) ?></td>
            <td><?= e($r['student_name']) ?></td>
            <td><?= (int)$r['item_count'] ?> item(s)</td>
            <td><?= date('M j, Y', strtotime($r['created_at'])) ?></td>
            <td><span class="badge <?= reservationStatusClass($r['status']) ?>"><?= e($r['status']) ?></span></td>
            <td><a href="<?= basePath() ?>/admin/reservation_details.php?id=<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline-primary">View</a></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
