<?php
require_once __DIR__ . '/config.php';
require_login();
$user = current_user();

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->execute([$id]);
$order = $stmt->fetch();

// Customers may only see their own orders; admins may see all.
if (!$order || ($order['user_id'] != $user['id'] && $user['role'] !== 'admin')) {
    flash('Order not found.', 'warning');
    header('Location: orders.php');
    exit;
}

// The owner can edit quantities or cancel while the order is still Pending.
$isOwner   = (int)$order['user_id'] === (int)$user['id'];
$canModify = $isOwner && $order['status'] === 'Pending';

// ---- Handle customer edit / cancel ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canModify) {
    $action = $_POST['action'] ?? '';
    $pdo = db();

    if ($action === 'cancel') {
        try {
            $pdo->beginTransaction();
            $items = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ? AND product_id IS NOT NULL');
            $items->execute([$id]);
            $restock = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
            foreach ($items->fetchAll() as $it) {
                $restock->execute([(int)$it['quantity'], (int)$it['product_id']]);
            }
            $pdo->prepare("UPDATE orders SET status = 'Cancelled' WHERE id = ?")->execute([$id]);
            $pdo->commit();
            flash('Order #' . $id . ' has been cancelled. Any reserved stock was released.');
        } catch (Exception $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash('Could not cancel the order: ' . $ex->getMessage(), 'danger');
        }
        header('Location: order_detail.php?id=' . $id);
        exit;
    }

    if ($action === 'update') {
        try {
            $pdo->beginTransaction();
            $itemStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? FOR UPDATE');
            $itemStmt->execute([$id]);
            $currentItems = $itemStmt->fetchAll();

            foreach ($currentItems as $it) {
                $itemId = (int)$it['id'];
                if (!isset($_POST['qty'][$itemId])) {
                    continue;
                }
                $newQty = max(0, (int)$_POST['qty'][$itemId]);
                $diff = $newQty - (int)$it['quantity'];
                if ($diff === 0) {
                    continue;
                }

                if ($it['product_id'] !== null) {
                    if ($diff > 0) {
                        $check = $pdo->prepare('SELECT stock FROM products WHERE id = ? FOR UPDATE');
                        $check->execute([$it['product_id']]);
                        if ((int)$check->fetchColumn() < $diff) {
                            throw new RuntimeException('Not enough stock to increase "' . $it['product_name'] . '".');
                        }
                    }
                    $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?')
                        ->execute([$diff, $it['product_id']]);
                }

                if ($newQty === 0) {
                    $pdo->prepare('DELETE FROM order_items WHERE id = ?')->execute([$itemId]);
                } else {
                    $pdo->prepare('UPDATE order_items SET quantity = ? WHERE id = ?')->execute([$newQty, $itemId]);
                }
            }

            // Recalculate the total; cancel the order if nothing is left.
            $sum = $pdo->prepare('SELECT COALESCE(SUM(price * quantity), 0) FROM order_items WHERE order_id = ?');
            $sum->execute([$id]);
            $newTotal = (float)$sum->fetchColumn();

            if ($newTotal <= 0) {
                $pdo->prepare("UPDATE orders SET total = 0, status = 'Cancelled' WHERE id = ?")->execute([$id]);
                $pdo->commit();
                flash('All items were removed, so order #' . $id . ' has been cancelled.');
            } else {
                $pdo->prepare('UPDATE orders SET total = ? WHERE id = ?')->execute([$newTotal, $id]);
                $pdo->commit();
                flash('Order #' . $id . ' updated successfully.');
            }
        } catch (Exception $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash('Could not update the order: ' . $ex->getMessage(), 'danger');
        }
        header('Location: order_detail.php?id=' . $id);
        exit;
    }
}

// ---- Reload order and items for display ----
$stmt = db()->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->execute([$id]);
$order = $stmt->fetch();
$canModify = $isOwner && $order['status'] === 'Pending';
$pageTitle = 'Order #' . $order['id'];

$stmt = db()->prepare('SELECT * FROM order_items WHERE order_id = ?');
$stmt->execute([$id]);
$items = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h3 mb-0"><i class="bi bi-receipt text-green"></i> Order #<?php echo (int)$order['id']; ?></h1>
  <span class="badge fs-6 bg-<?php echo status_badge($order['status']); ?>"><?php echo e($order['status']); ?></span>
</div>

<?php if ($canModify): ?>
  <div class="alert alert-info">
    <i class="bi bi-info-circle"></i> This order is still <strong>Pending</strong> — you can change quantities or cancel it below.
    Once we start processing it, it can no longer be changed.
  </div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card shadow-sm">
      <div class="card-header bg-white fw-semibold">Items</div>
      <form method="post" action="order_detail.php?id=<?php echo (int)$order['id']; ?>">
        <input type="hidden" name="action" value="update">
        <div class="table-responsive">
          <table class="table mb-0 align-middle">
            <thead class="table-light"><tr><th>Product</th><th>Price</th><th style="width:110px">Qty</th><th class="text-end">Subtotal</th></tr></thead>
            <tbody>
              <?php foreach ($items as $it): ?>
                <tr>
                  <td><?php echo e($it['product_name']); ?></td>
                  <td><?php echo money($it['price']); ?></td>
                  <td>
                    <?php if ($canModify): ?>
                      <input type="number" name="qty[<?php echo (int)$it['id']; ?>]" class="form-control form-control-sm"
                             value="<?php echo (int)$it['quantity']; ?>" min="0">
                    <?php else: ?>
                      <?php echo (int)$it['quantity']; ?>
                    <?php endif; ?>
                  </td>
                  <td class="text-end"><?php echo money($it['price'] * $it['quantity']); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr class="table-light fw-bold"><td colspan="3" class="text-end">Total</td>
                <td class="text-end text-green"><?php echo money($order['total']); ?></td></tr>
            </tfoot>
          </table>
        </div>
        <?php if ($canModify): ?>
          <div class="card-footer bg-white d-flex flex-wrap gap-2 justify-content-between">
            <span class="small text-muted align-self-center">Set a quantity to 0 to remove that item.</span>
            <button type="submit" class="btn btn-sm btn-nursery"><i class="bi bi-arrow-repeat"></i> Update Order</button>
          </div>
        <?php endif; ?>
      </form>
    </div>

    <?php if ($canModify): ?>
      <form method="post" action="order_detail.php?id=<?php echo (int)$order['id']; ?>" class="mt-3"
            onsubmit="return confirm('Are you sure you want to cancel this entire order?');">
        <input type="hidden" name="action" value="cancel">
        <button type="submit" class="btn btn-outline-danger"><i class="bi bi-x-circle"></i> Cancel This Order</button>
      </form>
    <?php endif; ?>
  </div>

  <div class="col-lg-4">
    <div class="card shadow-sm">
      <div class="card-header bg-white fw-semibold">Delivery &amp; Payment Information</div>
      <div class="card-body small">
        <p class="mb-2"><i class="bi bi-calendar3 text-green"></i> <strong>Placed:</strong><br><?php echo e(date('d M Y, h:i A', strtotime($order['created_at']))); ?></p>
        <p class="mb-2"><i class="bi bi-geo-alt text-green"></i> <strong>Delivery Address:</strong><br><?php echo nl2br(e($order['address'])); ?></p>
        <p class="mb-2"><i class="bi bi-telephone text-green"></i> <strong>Phone:</strong><br><?php echo e($order['phone']); ?></p>
        <hr>
        <p class="mb-2"><i class="bi bi-credit-card text-green"></i> <strong>Payment Method:</strong><br>
          <span class="badge bg-success fs-6 mt-1"><?php echo e($order['payment_method'] ?: 'Cash on Delivery'); ?></span>
        </p>
        <p class="mb-0"><i class="bi bi-cash-stack text-green"></i> <strong>Amount to Pay:</strong><br>
          <span class="fs-5 fw-bold text-green"><?php echo money($order['total']); ?></span>
          <?php if ($order['status'] === 'Cancelled'): ?>
            <span class="badge bg-danger">Cancelled — nothing to pay</span>
          <?php endif; ?>
        </p>
      </div>
    </div>
    <a href="<?php echo $user['role'] === 'admin' ? 'admin/orders.php' : 'orders.php'; ?>" class="btn btn-outline-secondary mt-3 w-100">
      <i class="bi bi-arrow-left"></i> Back to Orders
    </a>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
