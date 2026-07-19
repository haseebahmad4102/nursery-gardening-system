<?php
require_once __DIR__ . '/../config.php';
$base = base_path();
$user = current_user();
$pageTitle = $pageTitle ?? SITE_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo e($pageTitle); ?> - <?php echo e(SITE_NAME); ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root { --green-dark:#14532d; --green:#2e7d32; --green-mid:#43a047; --green-light:#e8f5e9; --accent:#ffc107; }
body { font-family:'Poppins',system-ui,-apple-system,sans-serif; background:#f4f7f4; display:flex; flex-direction:column; min-height:100vh; }
main { flex:1; }
h1,h2,h3,h4,h5,h6 { font-weight:600; }

/* Navbar */
.navbar-nursery { background:linear-gradient(90deg,var(--green-dark),#1b5e20 60%,#256d2a); box-shadow:0 2px 12px rgba(0,0,0,.18); }
.navbar-nursery .nav-link, .navbar-nursery .navbar-brand { color:#fff; }
.navbar-nursery .nav-link { border-radius:.5rem; padding:.45rem .8rem; transition:background .15s, color .15s; }
.navbar-nursery .nav-link:hover { color:#fff; background:rgba(255,255,255,.12); }
.navbar-nursery .navbar-brand { letter-spacing:.3px; }

/* Buttons */
.btn-nursery { background:linear-gradient(135deg,var(--green),var(--green-mid)); color:#fff; border:none; border-radius:.6rem; box-shadow:0 3px 8px rgba(46,125,50,.3); transition:transform .15s, box-shadow .15s; }
.btn-nursery:hover { background:linear-gradient(135deg,var(--green-dark),var(--green)); color:#fff; transform:translateY(-1px); box-shadow:0 5px 14px rgba(46,125,50,.4); }
.btn-outline-success { border-radius:.6rem; }

/* Cards & products */
.card { border:none; border-radius:.9rem; }
.card-header { border-radius:.9rem .9rem 0 0 !important; }
.product-emoji { font-size:4.5rem; line-height:1; transition:transform .25s; }
.card-product { transition:transform .18s, box-shadow .18s; border:1px solid #eef3ee; }
.card-product:hover { transform:translateY(-6px); box-shadow:0 .9rem 1.6rem rgba(27,94,32,.15)!important; }
.card-product:hover .product-emoji { transform:scale(1.15) rotate(-4deg); }

/* Hero */
.hero { position:relative; overflow:hidden; background:linear-gradient(135deg,#14532d 0%,#1b5e20 45%,#2e7d32 100%); color:#fff; border-radius:1.25rem; box-shadow:0 15px 35px rgba(20,83,45,.3); }
.hero::before { content:""; position:absolute; width:420px; height:420px; border-radius:50%; background:radial-gradient(circle, rgba(255,255,255,.14), transparent 65%); top:-160px; right:-100px; }
.hero::after { content:""; position:absolute; width:300px; height:300px; border-radius:50%; background:radial-gradient(circle, rgba(255,193,7,.15), transparent 70%); bottom:-140px; left:-80px; }
.hero > * { position:relative; z-index:1; }
.hero-badge { background:rgba(255,255,255,.15); border:1px solid rgba(255,255,255,.35); backdrop-filter:blur(4px); border-radius:2rem; padding:.35rem 1rem; font-size:.85rem; display:inline-block; }
.hero-img-wrap { position:relative; display:inline-block; }
.hero-img-wrap::before { content:""; position:absolute; inset:-14px; border-radius:38% 62% 55% 45% / 45% 45% 55% 55%; background:rgba(255,255,255,.18); animation:blob 7s ease-in-out infinite; }
.hero-img { position:relative; max-height:300px; border-radius:32% 68% 58% 42% / 48% 42% 58% 52%; box-shadow:0 18px 40px rgba(0,0,0,.35); animation:floaty 5s ease-in-out infinite; }
@keyframes floaty { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-12px)} }
@keyframes blob { 0%,100%{border-radius:38% 62% 55% 45%/45% 45% 55% 55%} 50%{border-radius:55% 45% 40% 60%/55% 60% 40% 45%} }

/* Section titles */
.section-title { position:relative; display:inline-block; padding-bottom:.5rem; margin-bottom:0; }
.section-title::after { content:""; position:absolute; left:0; bottom:0; width:55%; height:4px; border-radius:2px; background:linear-gradient(90deg,var(--green),var(--accent)); }

/* Feature cards */
.icon-circle { width:70px; height:70px; display:flex; align-items:center; justify-content:center; font-size:2rem; border-radius:50%; margin:0 auto .8rem; background:var(--green-light); }
.feature-card { transition:transform .18s, box-shadow .18s; }
.feature-card:hover { transform:translateY(-5px); box-shadow:0 .8rem 1.4rem rgba(27,94,32,.12)!important; }

/* Category tiles */
.category-tile { display:block; text-decoration:none; color:#1f2d1f; background:#fff; border:1px solid #eef3ee; border-radius:.9rem; padding:1.1rem .5rem; text-align:center; transition:all .18s; }
.category-tile .cat-emoji { font-size:2.3rem; display:block; margin-bottom:.4rem; transition:transform .2s; }
.category-tile:hover { background:var(--green-light); border-color:var(--green-mid); color:var(--green-dark); transform:translateY(-4px); box-shadow:0 .6rem 1.2rem rgba(27,94,32,.12); }
.category-tile:hover .cat-emoji { transform:scale(1.2); }

/* Stats strip */
.stats-strip { background:linear-gradient(90deg,var(--green-dark),#2e7d32); border-radius:1rem; color:#fff; box-shadow:0 10px 25px rgba(20,83,45,.25); }
.stat-num { font-size:1.9rem; font-weight:700; color:#ffe082; }

/* CTA strip */
.cta-strip { background:linear-gradient(120deg,#2e7d32,#43a047); border-radius:1.25rem; color:#fff; box-shadow:0 12px 28px rgba(46,125,50,.3); }

.text-green { color:var(--green); }
.bg-green-light { background:var(--green-light); }
.badge.bg-green-light { border:1px solid #d3e8d5; }

/* Product card extras */
.card-product { position:relative; overflow:hidden; }
.stock-pill { position:absolute; top:.7rem; right:.7rem; font-size:.68rem; font-weight:600; padding:.2rem .55rem; border-radius:2rem; z-index:2; }
.stock-in { background:var(--green-light); color:var(--green-dark); }
.stock-low { background:#fff3cd; color:#8a6d00; }
.price-row { display:flex; align-items:center; justify-content:center; gap:.4rem; }
.price-row .old-price { font-size:.85rem; color:#adadad; text-decoration:line-through; font-weight:400; }

/* Testimonials */
.testimonial-section { background:linear-gradient(180deg,#ffffff,#eef5ee); border-radius:1.5rem; }
.testimonial-card { background:#fff; border:1px solid #eef3ee; border-radius:1rem; height:100%; transition:transform .18s, box-shadow .18s; }
.testimonial-card:hover { transform:translateY(-5px); box-shadow:0 .8rem 1.6rem rgba(27,94,32,.12); }
.testimonial-stars { color:var(--accent); font-size:.95rem; }
.testimonial-avatar { width:48px; height:48px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:600; color:#fff; font-size:1.1rem; }
.quote-mark { font-family:Georgia,serif; font-size:2.5rem; line-height:0; color:var(--green-light); }

/* Footer */
footer { background:linear-gradient(180deg,#14532d,#0e3d21); color:#c8e6c9; }
footer a { color:#fff; text-decoration:none; }
footer a:hover { color:#ffe082; }
.social-icon { width:38px; height:38px; display:inline-flex; align-items:center; justify-content:center; border-radius:50%; background:rgba(255,255,255,.12); color:#fff; margin-right:.4rem; transition:background .15s, transform .15s; }
.social-icon:hover { background:var(--accent); color:#14532d; transform:translateY(-2px); }
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark navbar-nursery">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?php echo $base; ?>index.php">🌿 <?php echo e(SITE_NAME); ?></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link" href="<?php echo $base; ?>index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="<?php echo $base; ?>shop.php">Shop</a></li>
        <li class="nav-item"><a class="nav-link" href="<?php echo $base; ?>articles.php">Gardening Tips</a></li>
        <li class="nav-item"><a class="nav-link" href="<?php echo $base; ?>questions.php">Ask an Expert</a></li>
        <?php if ($user && $user['role'] === 'admin'): ?>
          <li class="nav-item"><a class="nav-link" href="<?php echo $base; ?>admin/index.php"><i class="bi bi-speedometer2"></i> Admin Panel</a></li>
        <?php elseif ($user && $user['role'] === 'expert'): ?>
          <li class="nav-item"><a class="nav-link" href="<?php echo $base; ?>expert/index.php"><i class="bi bi-clipboard2-pulse"></i> Expert Panel</a></li>
        <?php endif; ?>
      </ul>
      <ul class="navbar-nav align-items-lg-center">
        <?php if (!$user || $user['role'] !== 'admin'): ?>
        <li class="nav-item me-lg-2">
          <a class="nav-link" href="<?php echo $base; ?>cart.php">
            <i class="bi bi-cart3"></i> Cart
            <?php if (cart_count() > 0): ?>
              <span class="badge bg-warning text-dark"><?php echo cart_count(); ?></span>
            <?php endif; ?>
          </a>
        </li>
        <?php endif; ?>
        <?php if ($user): ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
              <i class="bi bi-person-circle"></i> <?php echo e($user['name']); ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="<?php echo $base; ?>orders.php"><i class="bi bi-box-seam"></i> My Orders</a></li>
              <li><a class="dropdown-item" href="<?php echo $base; ?>questions.php"><i class="bi bi-chat-left-text"></i> My Questions</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item text-danger" href="<?php echo $base; ?>logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="<?php echo $base; ?>login.php"><i class="bi bi-box-arrow-in-right"></i> Login</a></li>
          <li class="nav-item"><a class="nav-link" href="<?php echo $base; ?>register.php"><i class="bi bi-person-plus"></i> Register</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<main class="container py-4">
<?php foreach (get_flashes() as $f): ?>
  <div class="alert alert-<?php echo e($f['type']); ?> alert-dismissible fade show">
    <?php echo e($f['message']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endforeach; ?>
