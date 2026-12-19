<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT r.*, u.name AS student_name, u.student_id, u.email FROM reservations r JOIN users u ON u.id = r.user_id WHERE r.id = ?");
$stmt->execute([$id]);
$reservation = $stmt->fetch();

if (!$reservation) {
    setFlash('danger', 'Reservation not found.');
    redirectTo(basePath() . '/admin/reservations.php');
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

$pageTitle = 'Reservation Details';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
  <div>
    <h5 class="mb-0"><?= e($reservation['reservation_code']) ?></h5>
    <div class="text-muted small">Submitted <?= date('F j, Y g:i A', strtotime($reservation['created_at'])) ?></div>
  </div>
  <span class="badge <?= reservationStatusClass($reservation['status']) ?> fs-6"><?= e($reservation['status']) ?></span>
</div>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card mb-3">
      <div class="card-header">Student Information</div>
      <div class="card-body">
        <div class="row">
          <div class="col-sm-4"><span class="text-muted small">Name</span><div class="fw-semibold"><?= e($reservation['student_name']) ?></div></div>
          <div class="col-sm-4"><span class="text-muted small">Student ID</span><div class="fw-semibold"><?= e($reservation['student_id'] ?? '—') ?></div></div>
          <div class="col-sm-4"><span class="text-muted small">Email</span><div class="fw-semibold"><?= e($reservation['email']) ?></div></div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">Items</div>
      <div class="table-responsive">
        <table class="table mb-0 align-middle">
          <thead><tr><th>Item</th><th>Size</th><th>Quantity</th><th>Price</th><th>Subtotal</th></tr></thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <tr>
                <td><?= e($it['item_name']) ?></td>
                <td><?= e($it['size_label'] ?? '—') ?></td>
                <td><?= (int)$it['quantity'] ?></td>
                <td><?= money((float)$it['unit_price']) ?></td>
                <td><?= money((float)$it['subtotal']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php if (!empty($reservation['notes'])): ?>
      <div class="card mt-3"><div class="card-header">Notes</div><div class="card-body"><?= nl2br(e($reservation['notes'])) ?></div></div>
    <?php endif; ?>
  </div>

  <div class="col-lg-4">
    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between mb-3">
          <span class="fw-semibold">Total Amount</span>
          <span class="fw-bold fs-5"><?= money((float)$reservation['total_amount']) ?></span>
        </div>

        <a href="<?= basePath() ?>/student/print.php?id=<?= (int)$reservation['id'] ?>" target="_blank" class="btn btn-outline-secondary w-100 mb-3"><i class="bi bi-printer"></i> Print Reservation</a>

        <?php if ($reservation['status'] === 'Pending'): ?>
          <form method="POST" action="<?= basePath() ?>/actions/reservation_status_action.php" class="mb-2" onsubmit="return confirm('Approve this reservation?');">
            <?= csrfField() ?>
            <input type="hidden" name="reservation_id" value="<?= (int)$reservation['id'] ?>">
            <input type="hidden" name="status_action" value="approve">
            <button class="btn btn-success w-100"><i class="bi bi-check-lg"></i> Approve</button>
          </form>
          <form method="POST" action="<?= basePath() ?>/actions/reservation_status_action.php" onsubmit="return confirm('Reject this reservation? Reserved stock will be released.');">
            <?= csrfField() ?>
            <input type="hidden" name="reservation_id" value="<?= (int)$reservation['id'] ?>">
            <input type="hidden" name="status_action" value="reject">
            <button class="btn btn-outline-danger w-100"><i class="bi bi-x-lg"></i> Reject</button>
          </form>
        <?php elseif ($reservation['status'] === 'Approved'): ?>
          <form method="POST" action="<?= basePath() ?>/actions/reservation_status_action.php" onsubmit="return confirm('Mark this reservation as Ready for Pickup?');">
            <?= csrfField() ?>
            <input type="hidden" name="reservation_id" value="<?= (int)$reservation['id'] ?>">
            <input type="hidden" name="status_action" value="ready">
            <button class="btn btn-primary w-100"><i class="bi bi-bag-check"></i> Mark Ready for Pickup</button>
          </form>
        <?php elseif ($reservation['status'] === 'Ready for Pickup'): ?>
          <form method="POST" action="<?= basePath() ?>/actions/reservation_status_action.php" onsubmit="return confirm('Mark this reservation as Completed? This will reduce actual stock.');">
            <?= csrfField() ?>
            <input type="hidden" name="reservation_id" value="<?= (int)$reservation['id'] ?>">
            <input type="hidden" name="status_action" value="complete">
            <button class="btn btn-success w-100"><i class="bi bi-check2-all"></i> Mark Completed</button>
          </form>
        <?php else: ?>
          <div class="text-muted small text-center">No further actions available for this reservation.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
