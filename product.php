<?php
require_once __DIR__ . '/config.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM products WHERE id = ? AND is_active = 1');
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    flash('Product not found.', 'warning');
    header('Location: shop.php');
    exit;
}
$pageTitle = $product['name'];

$related = db()->prepare('SELECT * FROM products WHERE category = ? AND id <> ? AND is_active = 1 LIMIT 4');
$related->execute([$product['category'], $id]);
$related = $related->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<nav aria-label="breadcrumb">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="index.php" class="text-green">Home</a></li>
    <li class="breadcrumb-item"><a href="shop.php" class="text-green">Shop</a></li>
    <li class="breadcrumb-item active"><?php echo e($product['name']); ?></li>
  </ol>
</nav>

<div class="card shadow-sm mb-5">
  <div class="card-body p-4">
    <div class="row g-4 align-items-center">
      <div class="col-md-4 text-center">
        <div style="font-size:9rem"><?php echo e($product['image']); ?></div>
      </div>
      <div class="col-md-8">
        <span class="badge bg-green-light text-green mb-2"><?php echo e($product['category']); ?></span>
        <h1 class="h3"><?php echo e($product['name']); ?></h1>
        <p class="fs-3 fw-bold text-green"><?php echo money($product['price']); ?></p>
        <p><?php echo nl2br(e($product['description'])); ?></p>
        <?php $me = current_user(); $canShop = !$me || $me['role'] !== 'admin'; ?>
        <?php if ((int)$product['stock'] > 0): ?>
          <p class="text-success"><i class="bi bi-check-circle"></i> In stock (<?php echo (int)$product['stock']; ?> available)</p>
          <?php if ($canShop): ?>
          <form method="post" action="cart.php" class="row g-2" style="max-width:320px">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">
            <div class="col-4">
              <input type="number" name="qty" class="form-control" value="1" min="1" max="<?php echo (int)$product['stock']; ?>">
            </div>
            <div class="col-8">
              <button class="btn btn-nursery w-100"><i class="bi bi-cart-plus"></i> Add to Cart</button>
            </div>
          </form>
          <?php endif; ?>
        <?php else: ?>
          <p class="text-danger fs-5"><i class="bi bi-x-circle"></i> Currently out of stock</p>
        <?php endif; ?>
      </div>
    </div>
    <?php if (!empty($product['care_guide'])): ?>
      <hr>
      <h2 class="h5"><i class="bi bi-journal-check text-green"></i> Plant Care Guide</h2>
      <p class="mb-0 text-muted"><?php echo nl2br(e($product['care_guide'])); ?></p>
    <?php endif; ?>
  </div>
</div>

<?php if ($related): ?>
  <h2 class="h4 mb-3">Related Products</h2>
  <div class="row g-4">
    <?php foreach ($related as $p): ?>
      <div class="col-6 col-md-3">
        <div class="card card-product h-100 shadow-sm text-center">
          <div class="card-body">
            <div class="product-emoji mb-2"><?php echo e($p['image']); ?></div>
            <h6 class="card-title"><?php echo e($p['name']); ?></h6>
            <p class="fw-bold text-green mb-2"><?php echo money($p['price']); ?></p>
            <a href="product.php?id=<?php echo (int)$p['id']; ?>" class="btn btn-sm btn-outline-success w-100">View Details</a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
