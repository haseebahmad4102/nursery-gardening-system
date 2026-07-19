<?php
require_once __DIR__ . '/../config.php';
require_role('admin');
$pageTitle = 'Reports';
$pdo = db();

// Sales summary
$summary = $pdo->query("SELECT
        COUNT(*) AS total_orders,
        COALESCE(SUM(CASE WHEN status <> 'Cancelled' THEN total END), 0) AS revenue,
        COALESCE(AVG(CASE WHEN status <> 'Cancelled' THEN total END), 0) AS avg_order
    FROM orders")->fetch();

// Orders per status
$byStatus = $pdo->query('SELECT status, COUNT(*) AS cnt, COALESCE(SUM(total),0) AS amount FROM orders GROUP BY status')->fetchAll();

// Monthly sales - last 6 months
$monthly = $pdo->query("SELECT DATE_FORMAT(created_at, '%b %Y') AS month, DATE_FORMAT(created_at, '%Y-%m') AS ym,
        COUNT(*) AS cnt, COALESCE(SUM(CASE WHEN status <> 'Cancelled' THEN total END),0) AS amount
    FROM orders
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY ym, month ORDER BY ym")->fetchAll();

// Top selling products
$topProducts = $pdo->query("SELECT oi.product_name, SUM(oi.quantity) AS sold, SUM(oi.quantity * oi.price) AS amount
    FROM order_items oi
    JOIN orders o ON o.id = oi.order_id AND o.status <> 'Cancelled'
    GROUP BY oi.product_name ORDER BY sold DESC LIMIT 8")->fetchAll();

// Stock report
$stockReport = $pdo->query('SELECT category, COUNT(*) AS items, SUM(stock) AS units, SUM(stock * price) AS value
    FROM products WHERE is_active = 1 GROUP BY category ORDER BY category')->fetchAll();

$maxMonthly = 0;
foreach ($monthly as $m) {
    $maxMonthly = max($maxMonthly, (float)$m['amount']);
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h3 mb-0"><i class="bi bi-graph-up text-green"></i> Reports</h1>
  <button onclick="window.print()" class="btn btn-outline-success"><i class="bi bi-printer"></i> Print Report</button>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card text-center shadow-sm"><div class="card-body">
      <div class="fs-3 fw-bold text-green"><?php echo (int)$summary['total_orders']; ?></div>
      <div class="text-muted">Total Orders</div>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card text-center shadow-sm"><div class="card-body">
      <div class="fs-3 fw-bold text-green"><?php echo money($summary['revenue']); ?></div>
      <div class="text-muted">Total Revenue (excl. cancelled)</div>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card text-center shadow-sm"><div class="card-body">
      <div class="fs-3 fw-bold text-green"><?php echo money($summary['avg_order']); ?></div>
      <div class="text-muted">Average Order Value</div>
    </div></div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="card shadow-sm h-100">
      <div class="card-header bg-white fw-semibold"><i class="bi bi-bar-chart"></i> Monthly Sales (last 6 months)</div>
      <div class="card-body">
        <?php if (!$monthly): ?>
          <p class="text-muted mb-0">No sales data yet.</p>
        <?php else: ?>
          <?php foreach ($monthly as $m): ?>
            <div class="mb-3">
              <div class="d-flex justify-content-between small">
                <span class="fw-semibold"><?php echo e($m['month']); ?> (<?php echo (int)$m['cnt']; ?> orders)</span>
                <span><?php echo money($m['amount']); ?></span>
              </div>
              <div class="progress" style="height:10px">
                <div class="progress-bar bg-success" style="width:<?php echo $maxMonthly > 0 ? round($m['amount'] / $maxMonthly * 100) : 0; ?>%"></div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card shadow-sm h-100">
      <div class="card-header bg-white fw-semibold"><i class="bi bi-pie-chart"></i> Orders by Status</div>
      <div class="table-responsive">
        <table class="table mb-0 align-middle">
          <thead class="table-light"><tr><th>Status</th><th>Orders</th><th class="text-end">Amount</th></tr></thead>
          <tbody>
            <?php if (!$byStatus): ?>
              <tr><td colspan="3" class="text-center text-muted py-3">No orders yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($byStatus as $s): ?>
              <tr>
                <td><span class="badge bg-<?php echo status_badge($s['status']); ?>"><?php echo e($s['status']); ?></span></td>
                <td><?php echo (int)$s['cnt']; ?></td>
                <td class="text-end"><?php echo money($s['amount']); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card shadow-sm h-100">
      <div class="card-header bg-white fw-semibold"><i class="bi bi-trophy"></i> Top Selling Products</div>
      <div class="table-responsive">
        <table class="table mb-0 align-middle">
          <thead class="table-light"><tr><th>Product</th><th>Units Sold</th><th class="text-end">Revenue</th></tr></thead>
          <tbody>
            <?php if (!$topProducts): ?>
              <tr><td colspan="3" class="text-center text-muted py-3">No sales yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($topProducts as $t): ?>
              <tr>
                <td><?php echo e($t['product_name']); ?></td>
                <td><?php echo (int)$t['sold']; ?></td>
                <td class="text-end"><?php echo money($t['amount']); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card shadow-sm h-100">
      <div class="card-header bg-white fw-semibold"><i class="bi bi-boxes"></i> Inventory by Category</div>
      <div class="table-responsive">
        <table class="table mb-0 align-middle">
          <thead class="table-light"><tr><th>Category</th><th>Products</th><th>Units</th><th class="text-end">Stock Value</th></tr></thead>
          <tbody>
            <?php foreach ($stockReport as $s): ?>
              <tr>
                <td><?php echo e($s['category']); ?></td>
                <td><?php echo (int)$s['items']; ?></td>
                <td><?php echo (int)$s['units']; ?></td>
                <td class="text-end"><?php echo money($s['value']); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
