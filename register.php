<?php
require_once __DIR__ . '/config.php';
$pageTitle = 'Register';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$errors = [];
$name = $email = $phone = $address = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $address  = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if ($name === '') {
        $errors[] = 'Name is required.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'This email is already registered. Please login instead.';
        }
    }

    if (!$errors) {
        db()->prepare('INSERT INTO users (name, email, password, role, phone, address) VALUES (?,?,?,?,?,?)')
            ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'customer', $phone, $address]);
        $_SESSION['user_id'] = (int)db()->lastInsertId();
        flash('Welcome to ' . SITE_NAME . ', ' . $name . '! Your account has been created.');
        header('Location: index.php');
        exit;
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-7 col-lg-6">
    <div class="card shadow-sm">
      <div class="card-body p-4">
        <h1 class="h4 mb-3 text-center">🌱 Create Your Account</h1>
        <?php foreach ($errors as $err): ?>
          <div class="alert alert-danger py-2"><?php echo e($err); ?></div>
        <?php endforeach; ?>
        <form method="post" action="register.php">
          <div class="mb-3">
            <label class="form-label">Full Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" required value="<?php echo e($name); ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Email <span class="text-danger">*</span></label>
            <input type="email" name="email" class="form-control" required value="<?php echo e($email); ?>">
          </div>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Password <span class="text-danger">*</span></label>
              <input type="password" name="password" class="form-control" required minlength="6">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
              <input type="password" name="confirm" class="form-control" required minlength="6">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control" value="<?php echo e($phone); ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Address</label>
            <textarea name="address" class="form-control" rows="2"><?php echo e($address); ?></textarea>
          </div>
          <button class="btn btn-nursery w-100"><i class="bi bi-person-plus"></i> Register</button>
        </form>
        <p class="text-center small mt-3 mb-0">Already have an account? <a href="login.php" class="text-green">Login here</a></p>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
