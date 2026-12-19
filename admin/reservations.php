<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = getDB();
$status = trim($_GET['status'] ?? '');
$code = trim($_GET['code'] ?? '');
$student = trim($_GET['student'] ?? '');
$date = trim($_GET['date'] ?? '');

$sql = "SELECT r.*, u.name AS student_name, u.student_id,
        (SELECT COUNT(*) FROM reservation_items ri WHERE ri.reservation_id = r.id) AS item_count
        FROM reservations r JOIN users u ON u.id = r.user_id WHERE 1=1";
$params = [];
if ($status !== '') { $sql .= " AND r.status = ?"; $params[] = $status; }
if ($code !== '') { $sql .= " AND r.reservation_code LIKE ?"; $params[] = "%$code%"; }
if ($student !== '') { $sql .= " AND (u.name LIKE ? OR u.student_id LIKE ?)"; array_push($params, "%$student%", "%$student%"); }
if ($date !== '') { $sql .= " AND DATE(r.created_at) = ?"; $params[] = $date; }
$sql .= " ORDER BY r.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reservations = $stmt->fetchAll();

$pageTitle = 'Student Reservations';
include __DIR__ . '/../includes/header.php';
?>

<form class="filter-bar mb-4 flex-wrap" method="GET">
  <input type="text" name="code" class="form-control" placeholder="Reservation code..." value="<?= e($code) ?>" style="max-width:180px;">
  <input type="text" name="student" class="form-control" placeholder="Student name or ID..." value="<?= e($student) ?>" style="max-width:200px;">
  <input type="date" name="date" class="form-control" value="<?= e($date) ?>" style="max-width:170px;">
  <select name="status" class="form-select" style="max-width:180px;">
    <option value="">All Statuses</option>
    <?php foreach (['Pending','Approved','Ready for Pickup','Completed','Rejected','Cancelled'] as $s): ?>
      <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Filter</button>
  <?php if ($status || $code || $student || $date): ?>
    <a href="<?= basePath() ?>/admin/reservations.php" class="btn btn-outline-secondary">Clear</a>
  <?php endif; ?>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
      <thead><tr><th>Code</th><th>Student</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php if (empty($reservations)): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">No reservations found.</td></tr>
        <?php else: foreach ($reservations as $r): ?>
          <tr>
            <td class="fw-semibold"><?= e($r['reservation_code']) ?></td>
            <td><?= e($r['student_name']) ?><div class="text-muted small"><?= e($r['student_id'] ?? '') ?></div></td>
            <td><?= date('M j, Y', strtotime($r['created_at'])) ?></td>
            <td><?= (int)$r['item_count'] ?> item(s)</td>
            <td><?= money((float)$r['total_amount']) ?></td>
            <td><span class="badge <?= reservationStatusClass($r['status']) ?>"><?= e($r['status']) ?></span></td>
            <td><a href="<?= basePath() ?>/admin/reservation_details.php?id=<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline-primary">View</a></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
