<?php
require_once __DIR__ . '/../config.php';
require_role('admin');
$pageTitle = 'Manage Orders';
$pdo = db();

$statuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];

// ---- Update order status ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'status') {
    $id     = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    if (in_array($status, $statuses, true)) {
        $stmt = $pdo->prepare('SELECT status FROM orders WHERE id = ?');
        $stmt->execute([$id]);
        $old = $stmt->fetchColumn();
        if ($old !== false && $old !== $status) {
            // Return items to stock when an order is cancelled; deduct again if it is un-cancelled.
            if ($status === 'Cancelled' && $old !== 'Cancelled') {
                $items = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ? AND product_id IS NOT NULL');
                $items->execute([$id]);
                $restock = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
                foreach ($items->fetchAll() as $it) {
                    $restock->execute([(int)$it['quantity'], (int)$it['product_id']]);
                }
            } elseif ($old === 'Cancelled' && $status !== 'Cancelled') {
                $items = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ? AND product_id IS NOT NULL');
                $items->execute([$id]);
                $deduct = $pdo->prepare('UPDATE products SET stock = GREATEST(stock - ?, 0) WHERE id = ?');
                foreach ($items->fetchAll() as $it) {
                    $deduct->execute([(int)$it['quantity'], (int)$it['product_id']]);
                }
            }
            $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, $id]);
            flash('Order #' . $id . ' marked as ' . $status . '.');
        }
    }
    header('Location: orders.php' . (isset($_POST['filter']) && $_POST['filter'] !== '' ? '?status=' . urlencode($_POST['filter']) : ''));
    exit;
}

// ---- List orders (optional status filter) ----
$filter = trim($_GET['status'] ?? '');
if ($filter !== '' && in_array($filter, $statuses, true)) {
    $stmt = $pdo->prepare('SELECT o.*, u.name AS customer, u.email FROM orders o JOIN users u ON u.id = o.user_id WHERE o.status = ? ORDER BY o.created_at DESC');
    $stmt->execute([$filter]);
} else {
    $filter = '';
    $stmt = $pdo->query('SELECT o.*, u.name AS customer, u.email FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.created_at DESC');
}
$orders = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-4"><i class="bi bi-box-seam text-green"></i> Manage Orders</h1>

<div class="mb-4">
  <a href="orders.php" class="btn btn-sm <?php echo $filter === '' ? 'btn-nursery' : 'btn-outline-success'; ?>">All</a>
  <?php foreach ($statuses as $s): ?>
    <a href="orders.php?status=<?php echo urlencode($s); ?>"
       class="btn btn-sm <?php echo $filter === $s ? 'btn-nursery' : 'btn-outline-success'; ?>"><?php echo e($s); ?></a>
  <?php endforeach; ?>
</div>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light">
        <tr><th>#</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th><th style="min-width:220px">Change Status</th><th></th></tr>
      </thead>
      <tbody>
        <?php if (!$orders): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">No orders found<?php echo $filter ? ' with status "' . e($filter) . '"' : ''; ?>.</td></tr>
        <?php endif; ?>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td class="fw-semibold">#<?php echo (int)$o['id']; ?></td>
            <td>
              <?php echo e($o['customer']); ?><br>
              <span class="small text-muted"><?php echo e($o['email']); ?></span>
            </td>
            <td class="small"><?php echo e(date('d M Y, h:i A', strtotime($o['created_at']))); ?></td>
            <td class="fw-semibold"><?php echo money($o['total']); ?></td>
            <td><span class="badge bg-<?php echo status_badge($o['status']); ?>"><?php echo e($o['status']); ?></span></td>
            <td>
              <form method="post" action="orders.php" class="d-flex gap-1">
                <input type="hidden" name="action" value="status">
                <input type="hidden" name="id" value="<?php echo (int)$o['id']; ?>">
                <input type="hidden" name="filter" value="<?php echo e($filter); ?>">
                <select name="status" class="form-select form-select-sm">
                  <?php foreach ($statuses as $s): ?>
                    <option value="<?php echo e($s); ?>" <?php echo $o['status'] === $s ? 'selected' : ''; ?>><?php echo e($s); ?></option>
                  <?php endforeach; ?>
                </select>
                <button class="btn btn-sm btn-nursery">Save</button>
              </form>
            </td>
            <td><a href="../order_detail.php?id=<?php echo (int)$o['id']; ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-eye"></i></a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
