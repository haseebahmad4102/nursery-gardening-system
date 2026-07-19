<?php
require_once __DIR__ . '/../config.php';
require_role('admin');
$pageTitle = 'Manage Products';
$pdo = db();

$categories = ['Indoor Plants', 'Outdoor Plants', 'Flowering Plants', 'Seeds', 'Herbs', 'Gardening Tools'];

// ---- Handle save / delete ----
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE products SET is_active = 0 WHERE id = ?')->execute([$id]);
        flash('Product removed from the shop.');
        header('Location: products.php');
        exit;
    }

    if ($action === 'save') {
        $id          = (int)($_POST['id'] ?? 0);
        $name        = trim($_POST['name'] ?? '');
        $category    = trim($_POST['category'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $care        = trim($_POST['care_guide'] ?? '');
        $price       = (float)($_POST['price'] ?? 0);
        $stock       = (int)($_POST['stock'] ?? 0);
        $image       = trim($_POST['image'] ?? '');
        if ($image === '') {
            $image = '🌱';
        }

        if ($name === '') {
            $errors[] = 'Product name is required.';
        }
        if (!in_array($category, $categories, true)) {
            $errors[] = 'Please choose a valid category.';
        }
        if ($price <= 0) {
            $errors[] = 'Price must be greater than zero.';
        }
        if ($stock < 0) {
            $errors[] = 'Stock cannot be negative.';
        }

        if (!$errors) {
            if ($id > 0) {
                $pdo->prepare('UPDATE products SET name=?, category=?, description=?, care_guide=?, price=?, stock=?, image=? WHERE id=?')
                    ->execute([$name, $category, $description, $care, $price, $stock, $image, $id]);
                flash('Product updated successfully.');
            } else {
                $pdo->prepare('INSERT INTO products (name, category, description, care_guide, price, stock, image) VALUES (?,?,?,?,?,?,?)')
                    ->execute([$name, $category, $description, $care, $price, $stock, $image]);
                flash('Product added successfully.');
            }
            header('Location: products.php');
            exit;
        }
    }
}

// ---- Load product being edited (if any) ----
$editing = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}
// Keep submitted values on validation error
if ($errors) {
    $editing = [
        'id'          => (int)($_POST['id'] ?? 0),
        'name'        => $_POST['name'] ?? '',
        'category'    => $_POST['category'] ?? '',
        'description' => $_POST['description'] ?? '',
        'care_guide'  => $_POST['care_guide'] ?? '',
        'price'       => $_POST['price'] ?? '',
        'stock'       => $_POST['stock'] ?? '',
        'image'       => $_POST['image'] ?? '',
    ];
}

$products = $pdo->query('SELECT * FROM products WHERE is_active = 1 ORDER BY category, name')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-4"><i class="bi bi-flower1 text-green"></i> Manage Products</h1>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card shadow-sm">
      <div class="card-header bg-white fw-semibold">
        <?php echo $editing && !empty($editing['id']) ? '<i class="bi bi-pencil"></i> Edit Product' : '<i class="bi bi-plus-circle"></i> Add New Product'; ?>
      </div>
      <div class="card-body">
        <?php foreach ($errors as $err): ?>
          <div class="alert alert-danger py-2"><?php echo e($err); ?></div>
        <?php endforeach; ?>
        <form method="post" action="products.php">
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="id" value="<?php echo (int)($editing['id'] ?? 0); ?>">
          <div class="mb-3">
            <label class="form-label">Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" required value="<?php echo e($editing['name'] ?? ''); ?>">
          </div>
          <div class="row">
            <div class="col-7 mb-3">
              <label class="form-label">Category <span class="text-danger">*</span></label>
              <select name="category" class="form-select" required>
                <option value="">Choose...</option>
                <?php foreach ($categories as $c): ?>
                  <option value="<?php echo e($c); ?>" <?php echo ($editing['category'] ?? '') === $c ? 'selected' : ''; ?>><?php echo e($c); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-5 mb-3">
              <label class="form-label">Emoji Icon</label>
              <input type="text" name="image" class="form-control" maxlength="10" placeholder="🌱" value="<?php echo e($editing['image'] ?? ''); ?>">
            </div>
          </div>
          <div class="row">
            <div class="col-6 mb-3">
              <label class="form-label">Price (Rs.) <span class="text-danger">*</span></label>
              <input type="number" name="price" class="form-control" min="1" step="0.01" required value="<?php echo e($editing['price'] ?? ''); ?>">
            </div>
            <div class="col-6 mb-3">
              <label class="form-label">Stock <span class="text-danger">*</span></label>
              <input type="number" name="stock" class="form-control" min="0" required value="<?php echo e($editing['stock'] ?? ''); ?>">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="3"><?php echo e($editing['description'] ?? ''); ?></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Care Guide</label>
            <textarea name="care_guide" class="form-control" rows="3"><?php echo e($editing['care_guide'] ?? ''); ?></textarea>
          </div>
          <div class="d-grid gap-2">
            <button class="btn btn-nursery"><i class="bi bi-save"></i> <?php echo $editing && !empty($editing['id']) ? 'Update Product' : 'Add Product'; ?></button>
            <?php if ($editing && !empty($editing['id'])): ?>
              <a href="products.php" class="btn btn-outline-secondary">Cancel Edit</a>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card shadow-sm">
      <div class="card-header bg-white fw-semibold"><i class="bi bi-list-ul"></i> Product List (<?php echo count($products); ?>)</div>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead class="table-light">
            <tr><th></th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th class="text-end">Actions</th></tr>
          </thead>
          <tbody>
            <?php if (!$products): ?>
              <tr><td colspan="6" class="text-center text-muted py-4">No products yet. Add your first product!</td></tr>
            <?php endif; ?>
            <?php foreach ($products as $p): ?>
              <tr>
                <td class="fs-4"><?php echo e($p['image']); ?></td>
                <td class="fw-semibold"><?php echo e($p['name']); ?></td>
                <td><span class="badge bg-green-light text-green"><?php echo e($p['category']); ?></span></td>
                <td><?php echo money($p['price']); ?></td>
                <td>
                  <span class="badge bg-<?php echo (int)$p['stock'] === 0 ? 'danger' : ((int)$p['stock'] <= 5 ? 'warning text-dark' : 'success'); ?>">
                    <?php echo (int)$p['stock']; ?>
                  </span>
                </td>
                <td class="text-end">
                  <a href="products.php?edit=<?php echo (int)$p['id']; ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-pencil"></i></a>
                  <form method="post" action="products.php" class="d-inline" onsubmit="return confirm('Remove this product from the shop?');">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>">
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
