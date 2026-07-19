<?php
require_once __DIR__ . '/config.php';
require_login();
$pageTitle = 'Checkout';
$user = current_user();

// Admin accounts manage the shop; they cannot shop themselves.
if ($user['role'] === 'admin') {
    flash('Shopping is disabled for admin accounts.', 'warning');
    header('Location: admin/index.php');
    exit;
}

$cart = $_SESSION['cart'] ?? [];
if (!$cart) {
    flash('Your cart is empty.', 'warning');
    header('Location: shop.php');
    exit;
}

// Load cart products
$ids = array_map('intval', array_keys($cart));
$in  = implode(',', array_fill(0, count($ids), '?'));
$stmt = db()->prepare("SELECT * FROM products WHERE id IN ($in) AND is_active = 1");
$stmt->execute($ids);
$products = [];
foreach ($stmt->fetchAll() as $p) {
    $products[$p['id']] = $p;
}

$items = [];
$total = 0;
foreach ($cart as $pid => $qty) {
    if (!isset($products[$pid])) {
        continue;
    }
    $qty = min((int)$qty, (int)$products[$pid]['stock']);
    if ($qty < 1) {
        continue;
    }
    $subtotal = $qty * (float)$products[$pid]['price'];
    $total += $subtotal;
    $items[] = ['product' => $products[$pid], 'qty' => $qty, 'subtotal' => $subtotal];
}
if (!$items) {
    flash('The items in your cart are no longer available.', 'warning');
    $_SESSION['cart'] = [];
    header('Location: shop.php');
    exit;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $address = trim($_POST['address'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');

    if ($address === '') {
        $errors[] = 'Delivery address is required.';
    }
    if ($phone === '') {
        $errors[] = 'Contact phone number is required.';
    }

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();

            // Re-verify stock inside the transaction
            foreach ($items as $item) {
                $check = $pdo->prepare('SELECT stock FROM products WHERE id = ? FOR UPDATE');
                $check->execute([$item['product']['id']]);
                if ((int)$check->fetchColumn() < $item['qty']) {
                    throw new RuntimeException('Sorry, "' . $item['product']['name'] . '" no longer has enough stock.');
                }
            }

            $pdo->prepare('INSERT INTO orders (user_id, total, status, address, phone, payment_method) VALUES (?,?,?,?,?,?)')
                ->execute([$user['id'], $total, 'Pending', $address, $phone, 'Cash on Delivery']);
            $orderId = (int)$pdo->lastInsertId();

            $itemStmt  = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, price, quantity) VALUES (?,?,?,?,?)');
            $stockStmt = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
            foreach ($items as $item) {
                $p = $item['product'];
                $itemStmt->execute([$orderId, $p['id'], $p['name'], $p['price'], $item['qty']]);
                $stockStmt->execute([$item['qty'], $p['id']]);
            }

            $pdo->commit();
            $_SESSION['cart'] = [];
            flash('Order #' . $orderId . ' placed successfully! You will pay on delivery.');
            header('Location: order_detail.php?id=' . $orderId);
            exit;
        } catch (Exception $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $ex->getMessage();
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-4"><i class="bi bi-bag-check text-green"></i> Checkout</h1>

<?php foreach ($errors as $err): ?>
  <div class="alert alert-danger"><?php echo e($err); ?></div>
<?php endforeach; ?>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card shadow-sm">
      <div class="card-header bg-white fw-semibold"><i class="bi bi-truck"></i> Delivery Details</div>
      <div class="card-body">
        <form method="post" action="checkout.php">
          <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input type="text" class="form-control" value="<?php echo e($user['name']); ?>" disabled>
          </div>
          <div class="mb-3">
            <label class="form-label">Delivery Address <span class="text-danger">*</span></label>
            <textarea name="address" class="form-control" rows="3" required><?php echo e($_POST['address'] ?? $user['address'] ?? ''); ?></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Phone Number <span class="text-danger">*</span></label>
            <input type="text" name="phone" class="form-control" required value="<?php echo e($_POST['phone'] ?? $user['phone'] ?? ''); ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Payment Method</label>
            <div class="border rounded p-2 bg-light">
              <i class="bi bi-cash-coin text-green"></i> <strong>Cash on Delivery</strong>
            </div>
            <div class="form-text">You pay when your plants arrive at your doorstep. 🌱</div>
          </div>
          <button class="btn btn-nursery btn-lg w-100"><i class="bi bi-check2-circle"></i> Place Order (<?php echo money($total); ?>)</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card shadow-sm">
      <div class="card-header bg-white fw-semibold"><i class="bi bi-receipt"></i> Order Summary</div>
      <ul class="list-group list-group-flush">
        <?php foreach ($items as $item): ?>
          <li class="list-group-item d-flex justify-content-between">
            <span><?php echo e($item['product']['image']); ?> <?php echo e($item['product']['name']); ?> × <?php echo $item['qty']; ?></span>
            <span class="fw-semibold"><?php echo money($item['subtotal']); ?></span>
          </li>
        <?php endforeach; ?>
        <li class="list-group-item d-flex justify-content-between fw-bold">
          <span>Total</span><span class="text-green"><?php echo money($total); ?></span>
        </li>
      </ul>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
