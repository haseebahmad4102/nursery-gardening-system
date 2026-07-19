<?php
require_once __DIR__ . '/../config.php';
require_role('expert');
$pageTitle = 'Answer Questions';
$pdo = db();
$me = current_user();

// ---- Save answer ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = (int)($_POST['id'] ?? 0);
    $answer = trim($_POST['answer'] ?? '');
    if ($id > 0 && $answer !== '') {
        $pdo->prepare('UPDATE questions SET answer = ?, expert_id = ?, answered_at = NOW() WHERE id = ?')
            ->execute([$answer, $me['id'], $id]);
        flash('Answer published. The customer can now see it.');
    } else {
        flash('Answer cannot be empty.', 'warning');
    }
    header('Location: questions.php');
    exit;
}

$open = $pdo->query('SELECT q.*, u.name AS customer FROM questions q JOIN users u ON u.id = q.user_id WHERE q.answer IS NULL ORDER BY q.created_at ASC')->fetchAll();
$answered = $pdo->query('SELECT q.*, u.name AS customer, ex.name AS expert_name FROM questions q
                         JOIN users u ON u.id = q.user_id
                         LEFT JOIN users ex ON ex.id = q.expert_id
                         WHERE q.answer IS NOT NULL ORDER BY q.answered_at DESC LIMIT 20')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-4"><i class="bi bi-chat-left-text text-green"></i> Customer Questions</h1>

<h2 class="h5 mb-3">⏳ Awaiting Answer (<?php echo count($open); ?>)</h2>
<?php if (!$open): ?>
  <div class="alert alert-success">No pending questions. Everything is answered! 🎉</div>
<?php endif; ?>
<?php foreach ($open as $q): ?>
  <div class="card shadow-sm mb-3" id="q<?php echo (int)$q['id']; ?>">
    <div class="card-body">
      <div class="d-flex justify-content-between flex-wrap">
        <h6 class="fw-semibold"><i class="bi bi-question-circle text-green"></i> <?php echo e($q['subject']); ?></h6>
        <span class="small text-muted"><?php echo e($q['customer']); ?> · <?php echo e(date('d M Y, h:i A', strtotime($q['created_at']))); ?></span>
      </div>
      <p class="small bg-light rounded p-3"><?php echo nl2br(e($q['question'])); ?></p>
      <form method="post" action="questions.php">
        <input type="hidden" name="id" value="<?php echo (int)$q['id']; ?>">
        <div class="mb-2">
          <textarea name="answer" class="form-control" rows="4" required placeholder="Write your expert answer here..."></textarea>
        </div>
        <button class="btn btn-nursery"><i class="bi bi-send"></i> Publish Answer</button>
      </form>
    </div>
  </div>
<?php endforeach; ?>

<h2 class="h5 mt-5 mb-3">✅ Recently Answered</h2>
<?php if (!$answered): ?>
  <div class="alert alert-info">No answered questions yet.</div>
<?php endif; ?>
<div class="accordion" id="answeredList">
  <?php foreach ($answered as $i => $q): ?>
    <div class="accordion-item">
      <h2 class="accordion-header">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#ans<?php echo $i; ?>">
          <?php echo e($q['subject']); ?>&nbsp;<span class="text-muted small">- <?php echo e($q['customer']); ?></span>
        </button>
      </h2>
      <div id="ans<?php echo $i; ?>" class="accordion-collapse collapse" data-bs-parent="#answeredList">
        <div class="accordion-body small">
          <p><strong>Question:</strong><br><?php echo nl2br(e($q['question'])); ?></p>
          <div class="bg-green-light rounded p-3">
            <strong class="text-green">Answer by <?php echo e($q['expert_name'] ?? 'Expert'); ?>:</strong><br>
            <?php echo nl2br(e($q['answer'])); ?>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
