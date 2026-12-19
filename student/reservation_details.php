<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireStudent();

$pdo = getDB();
$user = currentUser();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM reservations WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $user['id']]);
$reservation = $stmt->fetch();

if (!$reservation) {
    setFlash('danger', 'Reservation not found.');
    redirectTo(basePath() . '/student/reservations.php');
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

$timelineSteps = ['Pending', 'Approved', 'Ready for Pickup', 'Completed'];
$currentIndex = array_search($reservation['status'], $timelineSteps, true);

$pageTitle = 'Reservation Details';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
  <div>
    <h5 class="mb-0"><?= e($reservation['reservation_code']) ?></h5>
    <div class="text-muted small">Submitted <?= date('F j, Y g:i A', strtotime($reservation['created_at'])) ?></div>
  </div>
  <div>
    <span class="badge <?= reservationStatusClass($reservation['status']) ?> fs-6"><?= e($reservation['status']) ?></span>
  </div>
</div>

<?php if (in_array($reservation['status'], ['Pending','Approved','Ready for Pickup','Completed'], true)): ?>
<div class="card mb-4">
  <div class="card-body">
    <div class="status-timeline">
      <?php foreach ($timelineSteps as $i => $step): ?>
        <div class="timeline-step <?= $i <= $currentIndex ? 'done' : '' ?> <?= $i === $currentIndex ? 'current' : '' ?>">
          <div class="timeline-dot"><?= $i < $currentIndex ? '<i class="bi bi-check"></i>' : ($i+1) ?></div>
          <div class="timeline-label"><?= $step ?></div>
        </div>
        <?php if ($i < count($timelineSteps) - 1): ?><div class="timeline-line <?= $i < $currentIndex ? 'done' : '' ?>"></div><?php endif; ?>
      <?php endforeach; ?>
    </div>
    <?php if ($reservation['status'] === 'Ready for Pickup'): ?>
      <div class="alert alert-primary mt-3 mb-0">Your reservation is ready for pickup at the School Supply Office.</div>
    <?php endif; ?>
  </div>
</div>
<?php elseif ($reservation['status'] === 'Rejected'): ?>
  <div class="alert alert-danger">This reservation was rejected by the School Supply Office.</div>
<?php elseif ($reservation['status'] === 'Cancelled'): ?>
  <div class="alert alert-secondary">This reservation was cancelled.</div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card mb-3">
      <div class="card-header">Student Information</div>
      <div class="card-body">
        <div class="row">
          <div class="col-sm-6"><span class="text-muted small">Name</span><div class="fw-semibold"><?= e($user['name']) ?></div></div>
          <div class="col-sm-6"><span class="text-muted small">Student ID</span><div class="fw-semibold"><?= e($user['student_id'] ?? '—') ?></div></div>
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

        <a href="<?= basePath() ?>/student/print.php?id=<?= (int)$reservation['id'] ?>" target="_blank" class="btn btn-outline-secondary w-100 mb-2"><i class="bi bi-printer"></i> Print Reservation</a>

        <?php if (in_array($reservation['status'], ['Pending','Approved'], true)): ?>
          <form method="POST" action="<?= basePath() ?>/actions/reservation_status_action.php" onsubmit="return confirm('Cancel this reservation?');">
            <?= csrfField() ?>
            <input type="hidden" name="reservation_id" value="<?= (int)$reservation['id'] ?>">
            <input type="hidden" name="status_action" value="cancel">
            <button type="submit" class="btn btn-outline-danger w-100"><i class="bi bi-x-circle"></i> Cancel Reservation</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
