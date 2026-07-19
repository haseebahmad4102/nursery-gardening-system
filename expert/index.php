<?php
require_once __DIR__ . '/../config.php';
require_role('expert');
$pageTitle = 'Expert Dashboard';
$pdo = db();
$me = current_user();

$stats = [
    'open'     => (int)$pdo->query('SELECT COUNT(*) FROM questions WHERE answer IS NULL')->fetchColumn(),
    'answered' => (int)$pdo->query('SELECT COUNT(*) FROM questions WHERE expert_id = ' . (int)$me['id'])->fetchColumn(),
    'articles' => (int)$pdo->query('SELECT COUNT(*) FROM articles WHERE expert_id = ' . (int)$me['id'])->fetchColumn(),
];
$openQuestions = $pdo->query('SELECT q.*, u.name AS customer FROM questions q JOIN users u ON u.id = q.user_id WHERE q.answer IS NULL ORDER BY q.created_at ASC LIMIT 5')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-4"><i class="bi bi-clipboard2-pulse text-green"></i> Expert Dashboard</h1>
<p class="text-muted">Welcome back, <?php echo e($me['name']); ?>! 👩‍🌾</p>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card text-center shadow-sm"><div class="card-body">
      <div class="fs-2">❓</div><div class="fs-4 fw-bold"><?php echo $stats['open']; ?></div>
      <div class="text-muted">Questions Awaiting Answer</div>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card text-center shadow-sm"><div class="card-body">
      <div class="fs-2">✅</div><div class="fs-4 fw-bold"><?php echo $stats['answered']; ?></div>
      <div class="text-muted">Questions You Answered</div>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card text-center shadow-sm"><div class="card-body">
      <div class="fs-2">📚</div><div class="fs-4 fw-bold"><?php echo $stats['articles']; ?></div>
      <div class="text-muted">Your Published Articles</div>
    </div></div>
  </div>
</div>

<div class="mb-4">
  <a href="questions.php" class="btn btn-nursery me-1"><i class="bi bi-chat-left-text"></i> Answer Questions</a>
  <a href="articles.php" class="btn btn-nursery"><i class="bi bi-journal-plus"></i> Manage Articles</a>
</div>

<div class="card shadow-sm">
  <div class="card-header bg-white fw-semibold"><i class="bi bi-hourglass-split"></i> Oldest Unanswered Questions</div>
  <div class="table-responsive">
    <table class="table mb-0 align-middle">
      <thead class="table-light"><tr><th>Subject</th><th>Customer</th><th>Asked</th><th></th></tr></thead>
      <tbody>
        <?php if (!$openQuestions): ?>
          <tr><td colspan="4" class="text-center text-muted py-4">All questions are answered. Great work! 🎉</td></tr>
        <?php endif; ?>
        <?php foreach ($openQuestions as $q): ?>
          <tr>
            <td class="fw-semibold"><?php echo e($q['subject']); ?></td>
            <td><?php echo e($q['customer']); ?></td>
            <td class="small text-muted"><?php echo e(date('d M Y', strtotime($q['created_at']))); ?></td>
            <td><a href="questions.php#q<?php echo (int)$q['id']; ?>" class="btn btn-sm btn-nursery">Answer</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
