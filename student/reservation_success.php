<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireStudent();

$pdo = getDB();
$user = currentUser();
$code = $_GET['code'] ?? '';

$stmt = $pdo->prepare("SELECT * FROM reservations WHERE reservation_code = ? AND user_id = ?");
$stmt->execute([$code, $user['id']]);
$reservation = $stmt->fetch();

if (!$reservation) {
    redirectTo(basePath() . '/student/reservations.php');
}

$itemsStmt = $pdo->prepare("SELECT * FROM reservation_items WHERE reservation_id = ?");
$itemsStmt->execute([$reservation['id']]);
$items = $itemsStmt->fetchAll();

$pageTitle = 'Reservation Submitted';
include __DIR__ . '/../includes/header.php';
?>

<div class="text-center py-4">
  <div class="success-check"><i class="bi bi-check-circle-fill"></i></div>
  <h4 class="mt-3">Reservation Submitted Successfully</h4>
  <div class="text-muted">Reservation Code</div>
  <div class="fs-3 fw-bold text-primary"><?= e($reservation['reservation_code']) ?></div>
  <span class="badge <?= reservationStatusClass($reservation['status']) ?> mt-2"><?= e($reservation['status']) ?></span>
</div>

<div class="card mx-auto" style="max-width: 640px;">
  <div class="card-body">
    <div class="row mb-3">
      <div class="col-6"><span class="text-muted small">Date</span><div class="fw-semibold"><?= date('F j, Y g:i A', strtotime($reservation['created_at'])) ?></div></div>
      <div class="col-6"><span class="text-muted small">Student</span><div class="fw-semibold"><?= e($user['name']) ?></div></div>
    </div>
    <table class="table table-sm">
      <thead><tr><th>Item</th><th>Size</th><th>Qty</th><th>Total</th></tr></thead>
      <tbody>
        <?php foreach ($items as $it): ?>
          <tr>
            <td><?= e(itemLabel($pdo, $it)) ?></td>
            <td><?= e($it['uniform_size_id'] ? sizeLabel($pdo, $it['uniform_size_id']) : '—') ?></td>
            <td><?= (int)$it['quantity'] ?></td>
            <td><?= money((float)$it['subtotal']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <div class="text-end fw-bold fs-5">Total: <?= money((float)$reservation['total_amount']) ?></div>
  </div>
</div>

<div class="text-center mt-4 d-flex justify-content-center gap-2">
  <a href="<?= basePath() ?>/student/reservations.php" class="btn btn-primary">View My Reservations</a>
  <a href="<?= basePath() ?>/student/print.php?id=<?= (int)$reservation['id'] ?>" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Print Reservation</a>
</div>

<?php
function itemLabel(PDO $pdo, array $item): string {
    if ($item['item_type'] === 'book') {
        $s = $pdo->prepare("SELECT title FROM books WHERE id = ?");
        $s->execute([$item['item_id']]);
        return $s->fetchColumn() ?: 'Book';
    }
    $s = $pdo->prepare("SELECT name FROM uniforms WHERE id = ?");
    $s->execute([$item['item_id']]);
    return $s->fetchColumn() ?: 'Uniform';
}
function sizeLabel(PDO $pdo, int $sizeId): string {
    $s = $pdo->prepare("SELECT size FROM uniform_sizes WHERE id = ?");
    $s->execute([$sizeId]);
    return $s->fetchColumn() ?: '—';
}
include __DIR__ . '/../includes/footer.php';
?>
