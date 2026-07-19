<?php
require_once __DIR__ . '/config.php';
$pageTitle = 'Gardening Tips';

$category = trim($_GET['category'] ?? '');
$categories = db()->query('SELECT DISTINCT category FROM articles ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);

if ($category !== '') {
    $stmt = db()->prepare('SELECT a.*, u.name AS expert_name FROM articles a LEFT JOIN users u ON u.id = a.expert_id WHERE a.category = ? ORDER BY a.created_at DESC');
    $stmt->execute([$category]);
} else {
    $stmt = db()->query('SELECT a.*, u.name AS expert_name FROM articles a LEFT JOIN users u ON u.id = a.expert_id ORDER BY a.created_at DESC');
}
$articles = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-4"><i class="bi bi-journal-richtext text-green"></i> Gardening Tips &amp; Articles</h1>

<div class="mb-4">
  <a href="articles.php" class="btn btn-sm <?php echo $category === '' ? 'btn-nursery' : 'btn-outline-success'; ?>">All</a>
  <?php foreach ($categories as $c): ?>
    <a href="articles.php?category=<?php echo urlencode($c); ?>"
       class="btn btn-sm <?php echo $c === $category ? 'btn-nursery' : 'btn-outline-success'; ?>"><?php echo e($c); ?></a>
  <?php endforeach; ?>
</div>

<?php if (!$articles): ?>
  <div class="alert alert-info">No articles published yet. Check back soon!</div>
<?php endif; ?>

<div class="row g-4">
  <?php foreach ($articles as $a): ?>
    <div class="col-md-6 col-lg-4">
      <div class="card h-100 shadow-sm">
        <div class="card-body">
          <span class="badge bg-green-light text-green mb-2"><?php echo e($a['category']); ?></span>
          <h5 class="card-title"><?php echo e($a['title']); ?></h5>
          <p class="text-muted small"><?php echo e(mb_strimwidth($a['content'], 0, 150, '...')); ?></p>
          <a href="article.php?id=<?php echo (int)$a['id']; ?>" class="btn btn-sm btn-outline-success">Read Article</a>
        </div>
        <div class="card-footer bg-white small text-muted">
          <i class="bi bi-person-badge"></i> <?php echo e($a['expert_name'] ?? 'GreenNest Expert'); ?>
          &nbsp;·&nbsp; <i class="bi bi-calendar3"></i> <?php echo e(date('d M Y', strtotime($a['created_at']))); ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
