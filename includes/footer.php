</main>
<footer class="py-5 mt-auto">
  <div class="container">
    <div class="row gy-4">
      <div class="col-md-4">
        <h5 class="text-white mb-3">🌿 <?php echo e(SITE_NAME); ?></h5>
        <p class="small mb-3 opacity-75">Your online nursery for plants, seeds and expert gardening guidance — bringing nature to every home.</p>
        <div>
          <a href="#" class="social-icon" title="Facebook"><i class="bi bi-facebook"></i></a>
          <a href="#" class="social-icon" title="Instagram"><i class="bi bi-instagram"></i></a>
          <a href="#" class="social-icon" title="WhatsApp"><i class="bi bi-whatsapp"></i></a>
          <a href="#" class="social-icon" title="YouTube"><i class="bi bi-youtube"></i></a>
        </div>
      </div>
      <div class="col-md-2 col-6">
        <h6 class="text-white mb-3">Shop</h6>
        <div class="small d-flex flex-column gap-2">
          <a href="<?php echo $base; ?>shop.php">All Products</a>
          <a href="<?php echo $base; ?>shop.php?category=Indoor+Plants">Indoor Plants</a>
          <a href="<?php echo $base; ?>shop.php?category=Seeds">Seeds</a>
          <a href="<?php echo $base; ?>shop.php?category=Gardening+Tools">Tools</a>
        </div>
      </div>
      <div class="col-md-3 col-6">
        <h6 class="text-white mb-3">Learn</h6>
        <div class="small d-flex flex-column gap-2">
          <a href="<?php echo $base; ?>articles.php">Gardening Tips</a>
          <a href="<?php echo $base; ?>questions.php">Ask an Expert</a>
          <a href="<?php echo $base; ?>orders.php">Track My Order</a>
        </div>
      </div>
      <div class="col-md-3">
        <h6 class="text-white mb-3">Contact</h6>
        <p class="small mb-1 opacity-75"><i class="bi bi-envelope"></i> support@greennest.com</p>
        <p class="small mb-1 opacity-75"><i class="bi bi-telephone"></i> 0300-1234567</p>
        <p class="small mb-0 opacity-75"><i class="bi bi-geo-alt"></i> Garden Town, Lahore</p>
      </div>
    </div>
    <hr class="border-secondary mt-4">
    <p class="small text-center mb-0 opacity-75">&copy; <?php echo date('Y'); ?> <?php echo e(SITE_NAME); ?> — Online Nursery &amp; Gardening Management System. All rights reserved.</p>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
