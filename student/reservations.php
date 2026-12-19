<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireStudent();

$pdo = getDB();
$user = currentUser();
$statusFilter = trim($_GET['status'] ?? '');

$sql = "SELECT r.*, (SELECT COUNT(*) FROM reservation_items ri WHERE ri.reservation_id = r.id) AS item_count
        FROM reservations r WHERE r.user_id = ?";
$params = [$user['id']];
if ($statusFilter !== '') {
    $sql .= " AND r.status = ?";
    $params[] = $statusFilter;
}
$sql .= " ORDER BY r.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reservations = $stmt->fetchAll();

$pageTitle = 'My Reservations';
include __DIR__ . '/../includes/header.php';
?>

<form class="filter-bar mb-4" method="GET">
  <select name="status" class="form-select" onchange="this.form.submit()">
    <option value="">All Statuses</option>
    <?php foreach (['Pending','Approved','Ready for Pickup','Completed','Rejected','Cancelled'] as $s): ?>
      <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= $s ?></option>
    <?php endforeach; ?>
  </select>
  <?php if ($statusFilter): ?><a href="<?= basePath() ?>/student/reservations.php" class="btn btn-outline-secondary">Clear</a><?php endif; ?>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead><tr><th>Reservation Code</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php if (empty($reservations)): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">No reservations found.</td></tr>
        <?php else: foreach ($reservations as $r): ?>
          <tr>
            <td class="fw-semibold"><?= e($r['reservation_code']) ?></td>
            <td><?= date('M j, Y', strtotime($r['created_at'])) ?></td>
            <td><?= (int)$r['item_count'] ?> item(s)</td>
            <td><?= money((float)$r['total_amount']) ?></td>
            <td><span class="badge <?= reservationStatusClass($r['status']) ?>"><?= e($r['status']) ?></span></td>
            <td><a href="<?= basePath() ?>/student/reservation_details.php?id=<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline-primary">View Details</a></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
