<?php
require_once __DIR__ . '/config.php';
$pageTitle = 'Shopping Cart';

// Admin accounts manage the shop; they cannot shop themselves.
$me = current_user();
if ($me && $me['role'] === 'admin') {
    flash('Shopping is disabled for admin accounts.', 'warning');
    header('Location: admin/index.php');
    exit;
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// ---- Handle cart actions (add / update / remove / clear) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $pid = (int)($_POST['product_id'] ?? 0);
        $qty = max(1, (int)($_POST['qty'] ?? 1));
        $stmt = db()->prepare('SELECT * FROM products WHERE id = ? AND is_active = 1');
        $stmt->execute([$pid]);
        $product = $stmt->fetch();
        if (!$product) {
            flash('Product not found.', 'warning');
        } else {
            $newQty = ($_SESSION['cart'][$pid] ?? 0) + $qty;
            if ($newQty > (int)$product['stock']) {
                $newQty = (int)$product['stock'];
                flash('Quantity limited to available stock (' . $product['stock'] . ').', 'warning');
            }
            if ($newQty > 0) {
                $_SESSION['cart'][$pid] = $newQty;
                flash('"' . $product['name'] . '" added to your cart.');
            } else {
                flash('This product is out of stock.', 'warning');
            }
        }
    } elseif ($action === 'update') {
        foreach (($_POST['qty'] ?? []) as $pid => $qty) {
            $pid = (int)$pid;
            $qty = (int)$qty;
            if (!isset($_SESSION['cart'][$pid])) {
                continue;
            }
            if ($qty <= 0) {
                unset($_SESSION['cart'][$pid]);
                continue;
            }
            $stmt = db()->prepare('SELECT stock FROM products WHERE id = ?');
            $stmt->execute([$pid]);
            $stock = (int)$stmt->fetchColumn();
            $_SESSION['cart'][$pid] = min($qty, max($stock, 1));
        }
        flash('Cart updated.');
    } elseif ($action === 'remove') {
        $pid = (int)($_POST['product_id'] ?? 0);
        unset($_SESSION['cart'][$pid]);
        flash('Item removed from cart.');
    } elseif ($action === 'clear') {
        $_SESSION['cart'] = [];
        flash('Cart cleared.');
    }
    header('Location: cart.php');
    exit;
}

// ---- Load cart items ----
$items = [];
$total = 0;
if ($_SESSION['cart']) {
    $ids = array_map('intval', array_keys($_SESSION['cart']));
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare("SELECT * FROM products WHERE id IN ($in)");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $p) {
        $qty = (int)$_SESSION['cart'][$p['id']];
        $subtotal = $qty * (float)$p['price'];
        $total += $subtotal;
        $items[] = ['product' => $p, 'qty' => $qty, 'subtotal' => $subtotal];
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-4"><i class="bi bi-cart3 text-green"></i> Shopping Cart</h1>

<?php if (!$items): ?>
  <div class="text-center py-5">
    <div style="font-size:5rem">🛒</div>
    <p class="lead text-muted">Your cart is empty.</p>
    <a href="shop.php" class="btn btn-nursery"><i class="bi bi-shop"></i> Continue Shopping</a>
  </div>
<?php else: ?>
  <form method="post" action="cart.php">
    <input type="hidden" name="action" value="update">
    <div class="table-responsive">
      <table class="table align-middle bg-white shadow-sm rounded">
        <thead class="table-light">
          <tr><th>Product</th><th>Price</th><th style="width:120px">Quantity</th><th>Subtotal</th><th></th></tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): $p = $item['product']; ?>
            <tr>
              <td>
                <span class="fs-3 me-2"><?php echo e($p['image']); ?></span>
                <a href="product.php?id=<?php echo (int)$p['id']; ?>" class="text-decoration-none text-dark fw-semibold"><?php echo e($p['name']); ?></a>
              </td>
              <td><?php echo money($p['price']); ?></td>
              <td>
                <input type="number" class="form-control form-control-sm" name="qty[<?php echo (int)$p['id']; ?>]"
                       value="<?php echo $item['qty']; ?>" min="0" max="<?php echo (int)$p['stock']; ?>">
              </td>
              <td class="fw-semibold"><?php echo money($item['subtotal']); ?></td>
              <td class="text-end">
                <button type="submit" form="remove-<?php echo (int)$p['id']; ?>" class="btn btn-sm btn-outline-danger" title="Remove">
                  <i class="bi bi-trash"></i>
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr class="table-light">
            <td colspan="3" class="text-end fw-bold">Total:</td>
            <td colspan="2" class="fw-bold text-green fs-5"><?php echo money($total); ?></td>
          </tr>
        </tfoot>
      </table>
    </div>
    <div class="d-flex flex-wrap gap-2 justify-content-between">
      <div>
        <a href="shop.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Continue Shopping</a>
        <button type="submit" class="btn btn-outline-success"><i class="bi bi-arrow-repeat"></i> Update Cart</button>
      </div>
      <a href="checkout.php" class="btn btn-nursery btn-lg"><i class="bi bi-bag-check"></i> Proceed to Checkout</a>
    </div>
  </form>
  <?php foreach ($items as $item): ?>
    <form id="remove-<?php echo (int)$item['product']['id']; ?>" method="post" action="cart.php">
      <input type="hidden" name="action" value="remove">
      <input type="hidden" name="product_id" value="<?php echo (int)$item['product']['id']; ?>">
    </form>
  <?php endforeach; ?>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
