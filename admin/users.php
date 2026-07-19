<?php
require_once __DIR__ . '/../config.php';
require_role('admin');
$pageTitle = 'Manage Users';
$pdo = db();
$me = current_user();

// ---- Delete user / change role ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($id === (int)$me['id']) {
        flash('You cannot modify your own account from here.', 'warning');
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM users WHERE id = ? AND role <> "admin"')->execute([$id]);
        flash('User deleted successfully.');
    } elseif ($action === 'role') {
        $role = $_POST['role'] ?? '';
        if (in_array($role, ['customer', 'expert', 'admin'], true)) {
            $pdo->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $id]);
            flash('User role updated.');
        }
    }
    header('Location: users.php');
    exit;
}

$roleFilter = trim($_GET['role'] ?? '');
if (in_array($roleFilter, ['customer', 'expert', 'admin'], true)) {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE role = ? ORDER BY created_at DESC');
    $stmt->execute([$roleFilter]);
} else {
    $roleFilter = '';
    $stmt = $pdo->query('SELECT * FROM users ORDER BY created_at DESC');
}
$users = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-4"><i class="bi bi-people text-green"></i> Manage Users</h1>

<div class="mb-4">
  <a href="users.php" class="btn btn-sm <?php echo $roleFilter === '' ? 'btn-nursery' : 'btn-outline-success'; ?>">All</a>
  <?php foreach (['customer' => 'Customers', 'expert' => 'Experts', 'admin' => 'Admins'] as $r => $label): ?>
    <a href="users.php?role=<?php echo $r; ?>" class="btn btn-sm <?php echo $roleFilter === $r ? 'btn-nursery' : 'btn-outline-success'; ?>"><?php echo $label; ?></a>
  <?php endforeach; ?>
</div>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light">
        <tr><th>Name</th><th>Email</th><th>Phone</th><th>Joined</th><th style="min-width:200px">Role</th><th class="text-end">Actions</th></tr>
      </thead>
      <tbody>
        <?php if (!$users): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">No users found.</td></tr>
        <?php endif; ?>
        <?php foreach ($users as $u): ?>
          <tr>
            <td class="fw-semibold">
              <?php echo e($u['name']); ?>
              <?php if ((int)$u['id'] === (int)$me['id']): ?><span class="badge bg-secondary">You</span><?php endif; ?>
            </td>
            <td><?php echo e($u['email']); ?></td>
            <td><?php echo e($u['phone'] ?: '-'); ?></td>
            <td class="small"><?php echo e(date('d M Y', strtotime($u['created_at']))); ?></td>
            <td>
              <?php if ((int)$u['id'] === (int)$me['id']): ?>
                <span class="badge bg-dark"><?php echo e(ucfirst($u['role'])); ?></span>
              <?php else: ?>
                <form method="post" action="users.php" class="d-flex gap-1">
                  <input type="hidden" name="action" value="role">
                  <input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>">
                  <select name="role" class="form-select form-select-sm">
                    <?php foreach (['customer', 'expert', 'admin'] as $r): ?>
                      <option value="<?php echo $r; ?>" <?php echo $u['role'] === $r ? 'selected' : ''; ?>><?php echo ucfirst($r); ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button class="btn btn-sm btn-nursery">Save</button>
                </form>
              <?php endif; ?>
            </td>
            <td class="text-end">
              <?php if ((int)$u['id'] !== (int)$me['id'] && $u['role'] !== 'admin'): ?>
                <form method="post" action="users.php" class="d-inline"
                      onsubmit="return confirm('Delete this user and all their orders/questions?');">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>">
                  <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
