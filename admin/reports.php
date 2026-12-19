<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = getDB();

$statusCounts = array_fill_keys(['Pending','Approved','Ready for Pickup','Completed','Rejected','Cancelled'], 0);
foreach ($pdo->query("SELECT status, COUNT(*) c FROM reservations GROUP BY status") as $row) {
    $statusCounts[$row['status']] = (int)$row['c'];
}
$totalReservations = array_sum($statusCounts);

$totalBooks = (int)$pdo->query("SELECT COUNT(*) c FROM books")->fetch()['c'];
$totalUniforms = (int)$pdo->query("SELECT COUNT(*) c FROM uniforms")->fetch()['c'];
$lowStock = 0; $outStock = 0;
foreach ($pdo->query("SELECT stock_quantity, reserved_quantity FROM books WHERE status='active'") as $b) {
    $a = availableStock((int)$b['stock_quantity'], (int)$b['reserved_quantity']);
    if ($a <= 0) $outStock++; elseif ($a <= 5) $lowStock++;
}
foreach ($pdo->query("SELECT stock_quantity, reserved_quantity FROM uniform_sizes WHERE status='active'") as $s) {
    $a = availableStock((int)$s['stock_quantity'], (int)$s['reserved_quantity']);
    if ($a <= 0) $outStock++; elseif ($a <= 5) $lowStock++;
}

$mostReserved = $pdo->query("
    SELECT
      CASE WHEN ri.item_type='book' THEN (SELECT title FROM books WHERE id = ri.item_id)
           ELSE (SELECT name FROM uniforms WHERE id = ri.item_id) END AS supply_name,
      ri.item_type,
      SUM(ri.quantity) AS total_qty,
      COUNT(DISTINCT ri.reservation_id) AS reservation_count
    FROM reservation_items ri
    GROUP BY ri.item_type, ri.item_id
    ORDER BY total_qty DESC
    LIMIT 10
")->fetchAll();

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="supplyhub_report_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['SupplyHub Report', date('F j, Y')]);
    fputcsv($out, []);
    fputcsv($out, ['Reservation Summary']);
    foreach ($statusCounts as $k => $v) fputcsv($out, [$k, $v]);
    fputcsv($out, ['Total', $totalReservations]);
    fputcsv($out, []);
    fputcsv($out, ['Supply Summary']);
    fputcsv($out, ['Total Books', $totalBooks]);
    fputcsv($out, ['Total Uniforms', $totalUniforms]);
    fputcsv($out, ['Low Stock Items', $lowStock]);
    fputcsv($out, ['Out of Stock Items', $outStock]);
    fputcsv($out, []);
    fputcsv($out, ['Most Reserved Supplies']);
    fputcsv($out, ['Supply', 'Type', 'Total Quantity Reserved', 'Number of Reservations']);
    foreach ($mostReserved as $m) fputcsv($out, [$m['supply_name'], ucfirst($m['item_type']), $m['total_qty'], $m['reservation_count']]);
    fclose($out);
    exit;
}

$pageTitle = 'Reports';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
  <h5 class="mb-0">Reports</h5>
  <div class="d-flex gap-2">
    <a href="?export=csv" class="btn btn-outline-secondary"><i class="bi bi-download"></i> Export CSV</a>
    <button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> Print Report</button>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">Reservation Summary</div>
      <div class="card-body">
        <table class="table table-sm mb-0">
          <tbody>
            <tr><th>Total Reservations</th><td class="text-end fw-semibold"><?= $totalReservations ?></td></tr>
            <?php foreach ($statusCounts as $k => $v): ?>
              <tr><td class="ps-3 text-muted"><?= $k ?></td><td class="text-end"><?= $v ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">Supply Summary</div>
      <div class="card-body">
        <table class="table table-sm mb-0">
          <tbody>
            <tr><th>Total Books</th><td class="text-end fw-semibold"><?= $totalBooks ?></td></tr>
            <tr><th>Total Uniforms</th><td class="text-end fw-semibold"><?= $totalUniforms ?></td></tr>
            <tr><th>Low Stock</th><td class="text-end fw-semibold text-warning"><?= $lowStock ?></td></tr>
            <tr><th>Out of Stock</th><td class="text-end fw-semibold text-danger"><?= $outStock ?></td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">Most Reserved Supplies</div>
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead><tr><th>Supply</th><th>Type</th><th>Total Quantity Reserved</th><th># Reservations</th></tr></thead>
      <tbody>
        <?php if (empty($mostReserved)): ?>
          <tr><td colspan="4" class="text-center text-muted py-4">No reservation data yet.</td></tr>
        <?php else: foreach ($mostReserved as $m): ?>
          <tr>
            <td class="fw-semibold"><?= e($m['supply_name']) ?></td>
            <td><?= ucfirst($m['item_type']) ?></td>
            <td><?= (int)$m['total_qty'] ?></td>
            <td><?= (int)$m['reservation_count'] ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
