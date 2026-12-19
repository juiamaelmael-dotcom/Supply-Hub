<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = getDB();
$search = trim($_GET['q'] ?? '');
$role = $_GET['role'] ?? '';
$sort = $_GET['sort'] ?? 'name';
$direction = strtoupper($_GET['direction'] ?? 'ASC') === 'DESC' ? 'DESC' : 'ASC';
$sortColumns = [
  'name' => 'name',
  'student_id' => 'student_id',
  'email' => 'email',
  'role' => 'role',
  'created_at' => 'created_at',
];
$sortColumn = $sortColumns[$sort] ?? 'name';

$where = [];
$params = [];
if ($search !== '') {
  $where[] = '(name LIKE ? OR email LIKE ? OR student_id LIKE ?)';
  $searchTerm = '%' . $search . '%';
  $params = [$searchTerm, $searchTerm, $searchTerm];
}
if (in_array($role, ['student', 'admin'], true)) {
  $where[] = 'role = ?';
  $params[] = $role;
} else {
  $role = '';
}

$sql = 'SELECT id, student_id, name, email, role, created_at, updated_at FROM users';
if ($where) {
  $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= " ORDER BY $sortColumn $direction, name ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Manage Accounts';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <div>
    <h5 class="mb-1">Manage Accounts</h5>
    <div class="text-muted small">Update student IDs, usernames, names, and passwords.</div>
  </div>
</div>

<form class="filter-bar mb-4" method="GET">
  <input type="search" name="q" class="form-control" placeholder="Search name, Student ID, or email..." value="<?= e($search) ?>">
  <select name="role" class="form-select">
    <option value="">All Roles</option>
    <option value="student" <?= $role === 'student' ? 'selected' : '' ?>>Students</option>
    <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admins</option>
  </select>
  <select name="sort" class="form-select">
    <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Sort: Name</option>
    <option value="student_id" <?= $sort === 'student_id' ? 'selected' : '' ?>>Sort: Student ID</option>
    <option value="email" <?= $sort === 'email' ? 'selected' : '' ?>>Sort: Email</option>
    <option value="role" <?= $sort === 'role' ? 'selected' : '' ?>>Sort: Role</option>
    <option value="created_at" <?= $sort === 'created_at' ? 'selected' : '' ?>>Sort: Date Added</option>
  </select>
  <select name="direction" class="form-select">
    <option value="ASC" <?= $direction === 'ASC' ? 'selected' : '' ?>>A to Z / Oldest</option>
    <option value="DESC" <?= $direction === 'DESC' ? 'selected' : '' ?>>Z to A / Newest</option>
  </select>
  <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Search</button>
  <?php if ($search !== '' || $role !== '' || $sort !== 'name' || $direction !== 'ASC'): ?>
    <a href="<?= basePath() ?>/admin/accounts.php" class="btn btn-outline-secondary">Clear</a>
  <?php endif; ?>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="table mb-0 align-middle account-table">
      <thead>
        <tr><th>Name</th><th>Student ID</th><th>Username / Email</th><th>Role</th><th>New Password</th><th>Update Account</th></tr>
      </thead>
      <tbody>
        <?php if (empty($users)): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">No accounts match your search.</td></tr>
        <?php endif; ?>
        <?php foreach ($users as $account): ?>
          <tr>
            <td>
              <form id="account-<?= (int)$account['id'] ?>" method="POST" action="<?= basePath() ?>/actions/account_action.php">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="id" value="<?= (int)$account['id'] ?>">
              </form>
              <input type="text" name="name" form="account-<?= (int)$account['id'] ?>" class="form-control form-control-sm" value="<?= e($account['name']) ?>" required>
            </td>
              <td>
                <?php if ($account['role'] === 'student'): ?>
                  <input type="text" name="student_id" form="account-<?= (int)$account['id'] ?>" class="form-control form-control-sm" value="<?= e($account['student_id'] ?? '') ?>" required>
                <?php else: ?>
                  <span class="text-muted">—</span>
                  <input type="hidden" name="student_id" form="account-<?= (int)$account['id'] ?>" value="">
                <?php endif; ?>
              </td>
              <td><input type="<?= $account['role'] === 'admin' ? 'text' : 'email' ?>" name="email" form="account-<?= (int)$account['id'] ?>" class="form-control form-control-sm" value="<?= e($account['email']) ?>" required></td>
              <td><span class="badge <?= $account['role'] === 'admin' ? 'bg-success' : 'bg-secondary' ?>"><?= ucfirst($account['role']) ?></span></td>
              <td><input type="password" name="password" form="account-<?= (int)$account['id'] ?>" class="form-control form-control-sm" placeholder="Leave blank to keep" minlength="6" autocomplete="new-password"></td>
              <td><button type="submit" form="account-<?= (int)$account['id'] ?>" class="btn btn-sm btn-outline-primary text-nowrap"><i class="bi bi-save me-1"></i>Update</button></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
