<?php
require_once __DIR__ . '/config.php';
$pageTitle = 'Home';

$pdo = db();
$featured = $pdo->query('SELECT * FROM products WHERE is_active = 1 AND stock > 0 ORDER BY created_at DESC LIMIT 8')->fetchAll();
$latestArticles = $pdo->query('SELECT a.*, u.name AS expert_name FROM articles a LEFT JOIN users u ON u.id = a.expert_id ORDER BY a.created_at DESC LIMIT 3')->fetchAll();

$stats = [
    'products'  => (int)$pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1')->fetchColumn(),
    'customers' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn(),
    'answers'   => (int)$pdo->query('SELECT COUNT(*) FROM questions WHERE answer IS NOT NULL')->fetchColumn(),
    'articles'  => (int)$pdo->query('SELECT COUNT(*) FROM articles')->fetchColumn(),
];

$categoryTiles = [
    ['Indoor Plants',    '🌿'],
    ['Outdoor Plants',   '🌳'],
    ['Flowering Plants', '🌸'],
    ['Seeds',            '🌱'],
    ['Herbs',            '🍃'],
    ['Gardening Tools',  '🧰'],
];

$testimonials = [
    ['Ayesha Malik',  'Lahore',     '#2e7d32', 'The plants arrived healthy and beautifully packed. My snake plant is thriving! The care guide made it so easy for a beginner like me.'],
    ['Bilal Ahmed',   'Islamabad',  '#43a047', 'Asked the expert about my yellowing money plant and got a detailed reply the next day. Followed the advice and it recovered completely.'],
    ['Fatima Noor',   'Karachi',    '#1b5e20', 'Great prices and cash on delivery made ordering stress-free. The tomato seeds had an amazing germination rate. Highly recommended!'],
];

require_once __DIR__ . '/includes/header.php';
?>
<!-- ===== Hero ===== -->
<div class="hero p-4 p-md-5 mb-4">
  <div class="row align-items-center">
    <div class="col-md-7 text-center text-md-start py-3">
      <span class="hero-badge mb-3"><i class="bi bi-patch-check-fill text-warning"></i> Fresh · Healthy · Home Delivered</span>
      <h1 class="display-5 fw-bold mt-3">Bring Nature <span class="text-warning">Home</span> 🌱</h1>
      <p class="lead mb-4 opacity-75">Shop healthy plants and seeds, learn gardening from real experts, and grow your own green paradise — all in one place.</p>
      <a href="shop.php" class="btn btn-light btn-lg me-2 mb-2 fw-semibold"><i class="bi bi-flower1 text-green"></i> Shop Plants</a>
      <a href="questions.php" class="btn btn-outline-light btn-lg mb-2"><i class="bi bi-chat-dots"></i> Ask an Expert</a>
      <div class="d-flex gap-4 justify-content-center justify-content-md-start mt-3 small opacity-75">
        <span><i class="bi bi-truck"></i> Cash on Delivery</span>
        <span><i class="bi bi-shield-check"></i> Healthy Plant Guarantee</span>
      </div>
    </div>
    <div class="col-md-5 text-center d-none d-md-block">
      <div class="hero-img-wrap my-3">
        <img src="images/hero-plant.jpg" alt="Monstera plant in a white pot" class="img-fluid hero-img">
      </div>
    </div>
  </div>
</div>

<!-- ===== Stats strip ===== -->
<div class="stats-strip p-4 mb-5">
  <div class="row text-center g-3">
    <div class="col-6 col-md-3">
      <div class="stat-num"><?php echo $stats['products']; ?>+</div>
      <div class="small opacity-75">Plants &amp; Products</div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-num"><?php echo $stats['customers']; ?>+</div>
      <div class="small opacity-75">Happy Gardeners</div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-num"><?php echo $stats['answers']; ?>+</div>
      <div class="small opacity-75">Expert Answers</div>
    </div>
    <div class="col-6 col-md-3">
      <div class="stat-num"><?php echo $stats['articles']; ?>+</div>
      <div class="small opacity-75">Care Guides &amp; Tips</div>
    </div>
  </div>
</div>

<!-- ===== Shop by category ===== -->
<div class="d-flex justify-content-between align-items-end mb-4">
  <h2 class="h3 section-title">Shop by Category</h2>
</div>
<div class="row g-3 mb-5">
  <?php foreach ($categoryTiles as $tile): ?>
    <div class="col-4 col-md-2">
      <a class="category-tile" href="shop.php?category=<?php echo urlencode($tile[0]); ?>">
        <span class="cat-emoji"><?php echo $tile[1]; ?></span>
        <span class="small fw-semibold"><?php echo e($tile[0]); ?></span>
      </a>
    </div>
  <?php endforeach; ?>
</div>

<!-- ===== Why us ===== -->
<div class="row text-center mb-5 g-3">
  <div class="col-md-4">
    <div class="card feature-card h-100 shadow-sm"><div class="card-body p-4">
      <div class="icon-circle">🚚</div><h5>Home Delivery</h5>
      <p class="text-muted small mb-0">Fresh plants delivered safely to your doorstep — pay cash when they arrive.</p>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card feature-card h-100 shadow-sm"><div class="card-body p-4">
      <div class="icon-circle">👩‍🌾</div><h5>Expert Consultation</h5>
      <p class="text-muted small mb-0">Ask our gardening experts anything and get personalised answers for free.</p>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card feature-card h-100 shadow-sm"><div class="card-body p-4">
      <div class="icon-circle">📚</div><h5>Care Guides</h5>
      <p class="text-muted small mb-0">Every plant comes with a detailed care guide plus seasonal gardening tips.</p>
    </div></div>
  </div>
</div>

<!-- ===== Featured products ===== -->
<div class="d-flex justify-content-between align-items-end mb-4">
  <h2 class="h3 section-title">Featured Products</h2>
  <a href="shop.php" class="btn btn-sm btn-nursery">View All <i class="bi bi-arrow-right"></i></a>
</div>
<div class="row g-4 mb-5">
  <?php foreach ($featured as $p): $stock = (int)$p['stock']; ?>
    <div class="col-6 col-md-3">
      <div class="card card-product h-100 shadow-sm text-center">
        <?php if ($stock <= 5): ?>
          <span class="stock-pill stock-low"><i class="bi bi-exclamation-circle"></i> Only <?php echo $stock; ?> left</span>
        <?php else: ?>
          <span class="stock-pill stock-in"><i class="bi bi-check-circle-fill"></i> In Stock</span>
        <?php endif; ?>
        <div class="card-body">
          <div class="product-emoji mb-2"><?php echo e($p['image']); ?></div>
          <span class="badge bg-green-light text-green mb-2"><?php echo e($p['category']); ?></span>
          <h6 class="card-title"><?php echo e($p['name']); ?></h6>
          <p class="price-row fw-bold text-green mb-3 fs-5"><?php echo money($p['price']); ?></p>
          <a href="product.php?id=<?php echo (int)$p['id']; ?>" class="btn btn-sm btn-nursery w-100"><i class="bi bi-eye"></i> View Details</a>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<!-- ===== Testimonials ===== -->
<div class="testimonial-section p-4 p-md-5 mb-5">
  <div class="text-center mb-5">
    <span class="badge bg-green-light text-green mb-2">★ Loved by Gardeners</span>
    <h2 class="h3 section-title d-inline-block">What Our Customers Say</h2>
  </div>
  <div class="row g-4">
    <?php foreach ($testimonials as $t): ?>
      <div class="col-md-4">
        <div class="testimonial-card p-4">
          <div class="d-flex justify-content-between align-items-start">
            <span class="testimonial-stars">★★★★★</span>
            <span class="quote-mark">&rdquo;</span>
          </div>
          <p class="small text-muted mt-2 mb-4"><?php echo e($t[3]); ?></p>
          <div class="d-flex align-items-center gap-2 mt-auto">
            <div class="testimonial-avatar" style="background:<?php echo e($t[2]); ?>"><?php echo e(mb_substr($t[0], 0, 1)); ?></div>
            <div>
              <div class="fw-semibold small"><?php echo e($t[0]); ?></div>
              <div class="text-muted" style="font-size:.75rem"><i class="bi bi-geo-alt"></i> <?php echo e($t[1]); ?></div>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- ===== Latest articles ===== -->
<div class="d-flex justify-content-between align-items-end mb-4">
  <h2 class="h3 section-title">Latest Gardening Tips</h2>
  <a href="articles.php" class="btn btn-sm btn-nursery">All Articles <i class="bi bi-arrow-right"></i></a>
</div>
<div class="row g-4 mb-5">
  <?php foreach ($latestArticles as $a): ?>
    <div class="col-md-4">
      <div class="card feature-card h-100 shadow-sm">
        <div class="card-body">
          <span class="badge bg-green-light text-green mb-2"><?php echo e($a['category']); ?></span>
          <h6><?php echo e($a['title']); ?></h6>
          <p class="text-muted small"><?php echo e(mb_strimwidth($a['content'], 0, 120, '...')); ?></p>
          <a href="article.php?id=<?php echo (int)$a['id']; ?>" class="small text-green fw-semibold">Read more →</a>
        </div>
        <div class="card-footer bg-white small text-muted">
          <i class="bi bi-person-badge"></i> <?php echo e($a['expert_name'] ?? 'GreenNest Expert'); ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<!-- ===== CTA ===== -->
<div class="cta-strip p-4 p-md-5 text-center">
  <h2 class="h3 fw-bold mb-2">Plant problems? We've got you. 🌿</h2>
  <p class="mb-4 opacity-75">Get free, personalised advice from our gardening experts — usually answered within a day.</p>
  <a href="questions.php" class="btn btn-light btn-lg fw-semibold"><i class="bi bi-chat-heart text-green"></i> Ask a Question — It's Free</a>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
