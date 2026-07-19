<?php
require_once __DIR__ . '/../config.php';
require_role('expert');
$pageTitle = 'Manage Articles';
$pdo = db();
$me = current_user();

$categories = ['Gardening Tips', 'Plant Care', 'Seasonal Guide'];

// ---- Save / delete ----
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM articles WHERE id = ? AND expert_id = ?')->execute([$id, $me['id']]);
        flash('Article deleted.');
        header('Location: articles.php');
        exit;
    }

    if ($action === 'save') {
        $id       = (int)($_POST['id'] ?? 0);
        $title    = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $content  = trim($_POST['content'] ?? '');

        if ($title === '') {
            $errors[] = 'Title is required.';
        }
        if (!in_array($category, $categories, true)) {
            $errors[] = 'Please choose a valid category.';
        }
        if ($content === '') {
            $errors[] = 'Article content is required.';
        }

        if (!$errors) {
            if ($id > 0) {
                $pdo->prepare('UPDATE articles SET title = ?, category = ?, content = ? WHERE id = ? AND expert_id = ?')
                    ->execute([$title, $category, $content, $id, $me['id']]);
                flash('Article updated successfully.');
            } else {
                $pdo->prepare('INSERT INTO articles (expert_id, title, category, content) VALUES (?,?,?,?)')
                    ->execute([$me['id'], $title, $category, $content]);
                flash('Article published successfully.');
            }
            header('Location: articles.php');
            exit;
        }
    }
}

// ---- Load article being edited ----
$editing = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM articles WHERE id = ? AND expert_id = ?');
    $stmt->execute([(int)$_GET['edit'], $me['id']]);
    $editing = $stmt->fetch() ?: null;
}
if ($errors) {
    $editing = [
        'id'       => (int)($_POST['id'] ?? 0),
        'title'    => $_POST['title'] ?? '',
        'category' => $_POST['category'] ?? '',
        'content'  => $_POST['content'] ?? '',
    ];
}

$stmt = $pdo->prepare('SELECT * FROM articles WHERE expert_id = ? ORDER BY created_at DESC');
$stmt->execute([$me['id']]);
$articles = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-4"><i class="bi bi-journal-plus text-green"></i> My Articles &amp; Guides</h1>

<div class="row g-4">
  <div class="col-lg-5">
    <div class="card shadow-sm">
      <div class="card-header bg-white fw-semibold">
        <?php echo $editing && !empty($editing['id']) ? '<i class="bi bi-pencil"></i> Edit Article' : '<i class="bi bi-plus-circle"></i> Write New Article'; ?>
      </div>
      <div class="card-body">
        <?php foreach ($errors as $err): ?>
          <div class="alert alert-danger py-2"><?php echo e($err); ?></div>
        <?php endforeach; ?>
        <form method="post" action="articles.php">
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="id" value="<?php echo (int)($editing['id'] ?? 0); ?>">
          <div class="mb-3">
            <label class="form-label">Title <span class="text-danger">*</span></label>
            <input type="text" name="title" class="form-control" required value="<?php echo e($editing['title'] ?? ''); ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Category <span class="text-danger">*</span></label>
            <select name="category" class="form-select" required>
              <option value="">Choose...</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?php echo e($c); ?>" <?php echo ($editing['category'] ?? '') === $c ? 'selected' : ''; ?>><?php echo e($c); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Content <span class="text-danger">*</span></label>
            <textarea name="content" class="form-control" rows="10" required><?php echo e($editing['content'] ?? ''); ?></textarea>
          </div>
          <div class="d-grid gap-2">
            <button class="btn btn-nursery"><i class="bi bi-save"></i> <?php echo $editing && !empty($editing['id']) ? 'Update Article' : 'Publish Article'; ?></button>
            <?php if ($editing && !empty($editing['id'])): ?>
              <a href="articles.php" class="btn btn-outline-secondary">Cancel Edit</a>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card shadow-sm">
      <div class="card-header bg-white fw-semibold"><i class="bi bi-list-ul"></i> Published Articles (<?php echo count($articles); ?>)</div>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead class="table-light"><tr><th>Title</th><th>Category</th><th>Published</th><th class="text-end">Actions</th></tr></thead>
          <tbody>
            <?php if (!$articles): ?>
              <tr><td colspan="4" class="text-center text-muted py-4">You have not published any articles yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($articles as $a): ?>
              <tr>
                <td class="fw-semibold"><?php echo e($a['title']); ?></td>
                <td><span class="badge bg-green-light text-green"><?php echo e($a['category']); ?></span></td>
                <td class="small"><?php echo e(date('d M Y', strtotime($a['created_at']))); ?></td>
                <td class="text-end text-nowrap">
                  <a href="../article.php?id=<?php echo (int)$a['id']; ?>" class="btn btn-sm btn-outline-secondary" title="View"><i class="bi bi-eye"></i></a>
                  <a href="articles.php?edit=<?php echo (int)$a['id']; ?>" class="btn btn-sm btn-outline-success" title="Edit"><i class="bi bi-pencil"></i></a>
                  <form method="post" action="articles.php" class="d-inline" onsubmit="return confirm('Delete this article?');">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?php echo (int)$a['id']; ?>">
                    <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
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
