<?php
require_once __DIR__ . '/config.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT a.*, u.name AS expert_name FROM articles a LEFT JOIN users u ON u.id = a.expert_id WHERE a.id = ?');
$stmt->execute([$id]);
$article = $stmt->fetch();

if (!$article) {
    flash('Article not found.', 'warning');
    header('Location: articles.php');
    exit;
}
$pageTitle = $article['title'];

require_once __DIR__ . '/includes/header.php';
?>
<nav aria-label="breadcrumb">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="index.php" class="text-green">Home</a></li>
    <li class="breadcrumb-item"><a href="articles.php" class="text-green">Gardening Tips</a></li>
    <li class="breadcrumb-item active"><?php echo e(mb_strimwidth($article['title'], 0, 40, '...')); ?></li>
  </ol>
</nav>

<div class="row justify-content-center">
  <div class="col-lg-9">
    <div class="card shadow-sm">
      <div class="card-body p-4 p-md-5">
        <span class="badge bg-green-light text-green mb-2"><?php echo e($article['category']); ?></span>
        <h1 class="h2 mb-3"><?php echo e($article['title']); ?></h1>
        <p class="text-muted small border-bottom pb-3">
          <i class="bi bi-person-badge"></i> By <?php echo e($article['expert_name'] ?? 'GreenNest Expert'); ?>
          &nbsp;·&nbsp; <i class="bi bi-calendar3"></i> <?php echo e(date('d M Y', strtotime($article['created_at']))); ?>
        </p>
        <div style="white-space:pre-line; line-height:1.8"><?php echo e($article['content']); ?></div>
      </div>
    </div>
    <a href="articles.php" class="btn btn-outline-secondary mt-3"><i class="bi bi-arrow-left"></i> All Articles</a>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
