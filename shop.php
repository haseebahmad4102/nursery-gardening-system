<?php
require_once __DIR__ . '/config.php';
$pageTitle = 'Shop';

$search   = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');

$categories = db()->query('SELECT DISTINCT category FROM products WHERE is_active = 1 ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);

$sql = 'SELECT * FROM products WHERE is_active = 1';
$params = [];
if ($search !== '') {
    $sql .= ' AND (name LIKE ? OR description LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($category !== '') {
    $sql .= ' AND category = ?';
    $params[] = $category;
}
$sql .= ' ORDER BY name';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$me = current_user();
$canShop = !$me || $me['role'] !== 'admin';

require_once __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-4"><i class="bi bi-shop text-green"></i> Shop Plants &amp; Seeds</h1>

<form class="row g-2 mb-4" method="get" action="shop.php">
  <div class="col-md-5">
    <input type="text" name="q" class="form-control" placeholder="Search plants, seeds, tools..." value="<?php echo e($search); ?>">
  </div>
  <div class="col-md-4">
    <select name="category" class="form-select">
      <option value="">All Categories</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?php echo e($c); ?>" <?php echo $c === $category ? 'selected' : ''; ?>><?php echo e($c); ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-3 d-flex gap-2">
    <button class="btn btn-nursery flex-fill"><i class="bi bi-search"></i> Search</button>
    <a href="shop.php" class="btn btn-outline-secondary">Reset</a>
  </div>
</form>

<?php if (!$products): ?>
  <div class="alert alert-info">No products found. Try a different search or category.</div>
<?php endif; ?>

<div class="row g-4">
  <?php foreach ($products as $p): ?>
    <div class="col-6 col-md-4 col-lg-3">
      <div class="card card-product h-100 shadow-sm text-center">
        <div class="card-body d-flex flex-column">
          <div class="product-emoji mb-2"><?php echo e($p['image']); ?></div>
          <span class="badge bg-green-light text-green mb-2 align-self-center"><?php echo e($p['category']); ?></span>
          <h6 class="card-title"><?php echo e($p['name']); ?></h6>
          <p class="fw-bold text-green mb-2"><?php echo money($p['price']); ?></p>
          <?php if ((int)$p['stock'] > 0): ?>
            <p class="small text-muted mb-3"><i class="bi bi-box-seam"></i> <?php echo (int)$p['stock']; ?> in stock</p>
          <?php else: ?>
            <p class="small text-danger mb-3">Out of stock</p>
          <?php endif; ?>
          <div class="mt-auto d-grid gap-2">
            <a href="product.php?id=<?php echo (int)$p['id']; ?>" class="btn btn-sm btn-outline-success">Details</a>
            <?php if ($canShop && (int)$p['stock'] > 0): ?>
              <form method="post" action="cart.php">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?php echo (int)$p['id']; ?>">
                <input type="hidden" name="qty" value="1">
                <button class="btn btn-sm btn-nursery w-100"><i class="bi bi-cart-plus"></i> Add to Cart</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
