<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn()) {
    redirectTo(basePath() . '/login.php');
}

$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);
$user = currentUser();

if (isAdmin()) {
    $stmt = $pdo->prepare("SELECT r.*, u.name AS student_name, u.student_id FROM reservations r JOIN users u ON u.id = r.user_id WHERE r.id = ?");
    $stmt->execute([$id]);
} else {
    $stmt = $pdo->prepare("SELECT r.*, u.name AS student_name, u.student_id FROM reservations r JOIN users u ON u.id = r.user_id WHERE r.id = ? AND r.user_id = ?");
    $stmt->execute([$id, $user['id']]);
}
$reservation = $stmt->fetch();

if (!$reservation) {
    die('Reservation not found.');
}

$itemsStmt = $pdo->prepare("
    SELECT ri.*,
      CASE WHEN ri.item_type='book' THEN (SELECT title FROM books WHERE id = ri.item_id)
           ELSE (SELECT name FROM uniforms WHERE id = ri.item_id) END AS item_name,
      (SELECT size FROM uniform_sizes WHERE id = ri.uniform_size_id) AS size_label
    FROM reservation_items ri WHERE ri.reservation_id = ?
");
$itemsStmt->execute([$id]);
$items = $itemsStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reservation <?= e($reservation['reservation_code']) ?> · SupplyHub</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= basePath() ?>/assets/css/style.css" rel="stylesheet">
<style>
  @media print { .no-print { display: none !important; } body { padding: 0; } }
  body { padding: 30px; }
  .print-sheet { max-width: 720px; margin: 0 auto; border: 1px solid #dee2e6; padding: 32px; }
</style>
</head>
<body>
<div class="text-center mb-3 no-print">
  <button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
</div>
<div class="print-sheet">
  <div class="d-flex align-items-center gap-3 mb-4 border-bottom pb-3">
    <img src="<?= schoolLogoUrl() ?>" alt="School Logo" style="height:60px;">
    <div>
      <div class="fw-bold fs-4">SupplyHub</div>
      <div class="text-muted">School Supply Reservation</div>
    </div>
  </div>

  <div class="row mb-3">
    <div class="col-6">
      <div class="text-muted small">Reservation Code</div>
      <div class="fw-bold fs-5"><?= e($reservation['reservation_code']) ?></div>
    </div>
    <div class="col-6 text-end">
      <div class="text-muted small">Status</div>
      <span class="badge <?= reservationStatusClass($reservation['status']) ?> fs-6"><?= e($reservation['status']) ?></span>
    </div>
  </div>

  <div class="row mb-3">
    <div class="col-4"><div class="text-muted small">Student Name</div><div class="fw-semibold"><?= e($reservation['student_name']) ?></div></div>
    <div class="col-4"><div class="text-muted small">Student ID</div><div class="fw-semibold"><?= e($reservation['student_id'] ?? '—') ?></div></div>
    <div class="col-4"><div class="text-muted small">Date</div><div class="fw-semibold"><?= date('F j, Y', strtotime($reservation['created_at'])) ?></div></div>
  </div>

  <table class="table table-sm table-bordered mt-3">
    <thead><tr><th>Item</th><th>Size</th><th>Quantity</th><th>Total</th></tr></thead>
    <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><?= e($it['item_name']) ?></td>
          <td><?= e($it['size_label'] ?? '—') ?></td>
          <td><?= (int)$it['quantity'] ?></td>
          <td><?= money((float)$it['subtotal']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <div class="text-end fw-bold fs-5 mb-4">Total: <?= money((float)$reservation['total_amount']) ?></div>

  <div class="border-top pt-3 text-center text-muted small">
    Please present this reservation slip at the School Supply Office.
  </div>
</div>
</body>
</html>
