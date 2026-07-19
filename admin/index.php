<?php
require_once __DIR__ . '/../config.php';
require_role('admin');
$pageTitle = 'Admin Dashboard';

$pdo = db();
$stats = [
    'products'  => (int)$pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1')->fetchColumn(),
    'customers' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn(),
    'orders'    => (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'pending'   => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Pending'")->fetchColumn(),
    'revenue'   => (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status <> 'Cancelled'")->fetchColumn(),
    'questions' => (int)$pdo->query('SELECT COUNT(*) FROM questions WHERE answer IS NULL')->fetchColumn(),
];
$recentOrders = $pdo->query('SELECT o.*, u.name AS customer FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.created_at DESC LIMIT 6')->fetchAll();
$lowStock = $pdo->query('SELECT * FROM products WHERE is_active = 1 AND stock <= 5 ORDER BY stock ASC LIMIT 6')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-4"><i class="bi bi-speedometer2 text-green"></i> Admin Dashboard</h1>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-4 col-xl-2">
    <div class="card text-center shadow-sm h-100"><div class="card-body">
      <div class="fs-2">🪴</div><div class="fs-4 fw-bold"><?php echo $stats['products']; ?></div>
      <div class="small text-muted">Active Products</div>
    </div></div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="card text-center shadow-sm h-100"><div class="card-body">
      <div class="fs-2">👥</div><div class="fs-4 fw-bold"><?php echo $stats['customers']; ?></div>
      <div class="small text-muted">Customers</div>
    </div></div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="card text-center shadow-sm h-100"><div class="card-body">
      <div class="fs-2">📦</div><div class="fs-4 fw-bold"><?php echo $stats['orders']; ?></div>
      <div class="small text-muted">Total Orders</div>
    </div></div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="card text-center shadow-sm h-100"><div class="card-body">
      <div class="fs-2">⏳</div><div class="fs-4 fw-bold"><?php echo $stats['pending']; ?></div>
      <div class="small text-muted">Pending Orders</div>
    </div></div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="card text-center shadow-sm h-100"><div class="card-body">
      <div class="fs-2">💰</div><div class="fs-6 fw-bold"><?php echo money($stats['revenue']); ?></div>
      <div class="small text-muted">Total Revenue</div>
    </div></div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="card text-center shadow-sm h-100"><div class="card-body">
      <div class="fs-2">❓</div><div class="fs-4 fw-bold"><?php echo $stats['questions']; ?></div>
      <div class="small text-muted">Open Questions</div>
    </div></div>
  </div>
</div>

<div class="mb-4">
  <a href="products.php" class="btn btn-nursery me-1 mb-1"><i class="bi bi-flower1"></i> Manage Products</a>
  <a href="orders.php" class="btn btn-nursery me-1 mb-1"><i class="bi bi-box-seam"></i> Manage Orders</a>
  <a href="users.php" class="btn btn-nursery me-1 mb-1"><i class="bi bi-people"></i> Manage Users</a>
  <a href="reports.php" class="btn btn-nursery mb-1"><i class="bi bi-graph-up"></i> Reports</a>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card shadow-sm">
      <div class="card-header bg-white fw-semibold"><i class="bi bi-clock-history"></i> Recent Orders</div>
      <div class="table-responsive">
        <table class="table mb-0 align-middle">
          <thead class="table-light"><tr><th>#</th><th>Customer</th><th>Total</th><th>Status</th><th>Date</th></tr></thead>
          <tbody>
            <?php if (!$recentOrders): ?>
              <tr><td colspan="5" class="text-center text-muted py-3">No orders yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($recentOrders as $o): ?>
              <tr>
                <td><a href="../order_detail.php?id=<?php echo (int)$o['id']; ?>" class="text-green fw-semibold">#<?php echo (int)$o['id']; ?></a></td>
                <td><?php echo e($o['customer']); ?></td>
                <td><?php echo money($o['total']); ?></td>
                <td><span class="badge bg-<?php echo status_badge($o['status']); ?>"><?php echo e($o['status']); ?></span></td>
                <td class="small text-muted"><?php echo e(date('d M Y', strtotime($o['created_at']))); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card shadow-sm">
      <div class="card-header bg-white fw-semibold"><i class="bi bi-exclamation-triangle text-warning"></i> Low Stock Alert (≤ 5)</div>
      <div class="table-responsive">
        <table class="table mb-0 align-middle">
          <thead class="table-light"><tr><th>Product</th><th>Stock</th></tr></thead>
          <tbody>
            <?php if (!$lowStock): ?>
              <tr><td colspan="2" class="text-center text-muted py-3">All products are well stocked. 🎉</td></tr>
            <?php endif; ?>
            <?php foreach ($lowStock as $p): ?>
              <tr>
                <td><?php echo e($p['image']); ?> <?php echo e($p['name']); ?></td>
                <td><span class="badge bg-<?php echo (int)$p['stock'] === 0 ? 'danger' : 'warning text-dark'; ?>"><?php echo (int)$p['stock']; ?> left</span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
