<?php
require_once __DIR__ . '/config.php';
require_login();
$pageTitle = 'My Orders';
$user = current_user();

$stmt = db()->prepare('SELECT o.*, (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
                       FROM orders o WHERE o.user_id = ? ORDER BY o.created_at DESC');
$stmt->execute([$user['id']]);
$orders = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-4"><i class="bi bi-box-seam text-green"></i> My Orders</h1>

<?php if (!$orders): ?>
  <div class="text-center py-5">
    <div style="font-size:5rem">📦</div>
    <p class="lead text-muted">You have not placed any orders yet.</p>
    <a href="shop.php" class="btn btn-nursery"><i class="bi bi-shop"></i> Start Shopping</a>
  </div>
<?php else: ?>
  <div class="table-responsive">
    <table class="table align-middle bg-white shadow-sm">
      <thead class="table-light">
        <tr><th>Order #</th><th>Date</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td class="fw-semibold">#<?php echo (int)$o['id']; ?></td>
            <td><?php echo e(date('d M Y, h:i A', strtotime($o['created_at']))); ?></td>
            <td><?php echo (int)$o['item_count']; ?> item(s)</td>
            <td class="fw-semibold"><?php echo money($o['total']); ?></td>
            <td><span class="badge bg-light text-dark border"><?php echo e($o['payment_method'] ?: 'Cash on Delivery'); ?></span></td>
            <td><span class="badge bg-<?php echo status_badge($o['status']); ?>"><?php echo e($o['status']); ?></span></td>
            <td class="text-nowrap">
              <a href="order_detail.php?id=<?php echo (int)$o['id']; ?>" class="btn btn-sm btn-outline-success">View</a>
              <?php if ($o['status'] === 'Pending'): ?>
                <a href="order_detail.php?id=<?php echo (int)$o['id']; ?>" class="btn btn-sm btn-outline-danger">Edit / Cancel</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
