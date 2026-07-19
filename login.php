<?php
require_once __DIR__ . '/config.php';
$pageTitle = 'Login';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        flash('Welcome back, ' . $user['name'] . '!');
        if ($user['role'] === 'admin') {
            header('Location: admin/index.php');
        } elseif ($user['role'] === 'expert') {
            header('Location: expert/index.php');
        } else {
            header('Location: index.php');
        }
        exit;
    }
    $error = 'Invalid email or password.';
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-6 col-lg-5">
    <div class="card shadow-sm">
      <div class="card-body p-4">
        <h1 class="h4 mb-3 text-center">🌿 Login to Your Account</h1>
        <?php if ($error): ?>
          <div class="alert alert-danger py-2"><?php echo e($error); ?></div>
        <?php endif; ?>
        <form method="post" action="login.php">
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required value="<?php echo e($email); ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>
          </div>
          <button class="btn btn-nursery w-100"><i class="bi bi-box-arrow-in-right"></i> Login</button>
        </form>
        <p class="text-center small mt-3 mb-0">New here? <a href="register.php" class="text-green">Create an account</a></p>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
