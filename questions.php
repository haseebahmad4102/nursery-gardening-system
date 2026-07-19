<?php
require_once __DIR__ . '/config.php';
$pageTitle = 'Ask an Expert';
$user = current_user();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$user) {
        flash('Please login to ask a question.', 'warning');
        header('Location: login.php');
        exit;
    }
    $subject  = trim($_POST['subject'] ?? '');
    $question = trim($_POST['question'] ?? '');
    if ($subject === '') {
        $errors[] = 'Subject is required.';
    }
    if ($question === '') {
        $errors[] = 'Please write your question.';
    }
    if (!$errors) {
        db()->prepare('INSERT INTO questions (user_id, subject, question) VALUES (?,?,?)')
            ->execute([$user['id'], $subject, $question]);
        flash('Your question has been submitted! An expert will answer it soon.');
        header('Location: questions.php');
        exit;
    }
}

// Logged-in users see their own questions; everyone sees recent answered ones.
$myQuestions = [];
if ($user) {
    $stmt = db()->prepare('SELECT q.*, u.name AS expert_name FROM questions q LEFT JOIN users u ON u.id = q.expert_id WHERE q.user_id = ? ORDER BY q.created_at DESC');
    $stmt->execute([$user['id']]);
    $myQuestions = $stmt->fetchAll();
}
$answered = db()->query('SELECT q.*, u.name AS expert_name, c.name AS customer_name FROM questions q
                         LEFT JOIN users u ON u.id = q.expert_id
                         JOIN users c ON c.id = q.user_id
                         WHERE q.answer IS NOT NULL ORDER BY q.answered_at DESC LIMIT 10')->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-4"><i class="bi bi-chat-dots text-green"></i> Ask a Gardening Expert</h1>

<div class="row g-4">
  <div class="col-lg-5">
    <div class="card shadow-sm">
      <div class="card-header bg-white fw-semibold"><i class="bi bi-pencil-square"></i> Submit Your Question</div>
      <div class="card-body">
        <?php if (!$user): ?>
          <p class="text-muted">Please <a href="login.php" class="text-green">login</a> or <a href="register.php" class="text-green">register</a> to ask our experts a question.</p>
        <?php else: ?>
          <?php foreach ($errors as $err): ?>
            <div class="alert alert-danger py-2"><?php echo e($err); ?></div>
          <?php endforeach; ?>
          <form method="post" action="questions.php">
            <div class="mb-3">
              <label class="form-label">Subject <span class="text-danger">*</span></label>
              <input type="text" name="subject" class="form-control" required placeholder="e.g. Yellow leaves on my rose plant"
                     value="<?php echo e($_POST['subject'] ?? ''); ?>">
            </div>
            <div class="mb-3">
              <label class="form-label">Your Question <span class="text-danger">*</span></label>
              <textarea name="question" class="form-control" rows="5" required
                        placeholder="Describe your plant problem or gardening question in detail..."><?php echo e($_POST['question'] ?? ''); ?></textarea>
            </div>
            <button class="btn btn-nursery w-100"><i class="bi bi-send"></i> Submit Question</button>
          </form>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($user && $myQuestions): ?>
      <h2 class="h5 mt-4 mb-3">My Questions</h2>
      <div class="accordion" id="myQuestions">
        <?php foreach ($myQuestions as $i => $q): ?>
          <div class="accordion-item">
            <h2 class="accordion-header">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#myq<?php echo $i; ?>">
                <?php if ($q['answer']): ?>
                  <span class="badge bg-success me-2">Answered</span>
                <?php else: ?>
                  <span class="badge bg-warning text-dark me-2">Pending</span>
                <?php endif; ?>
                <?php echo e($q['subject']); ?>
              </button>
            </h2>
            <div id="myq<?php echo $i; ?>" class="accordion-collapse collapse" data-bs-parent="#myQuestions">
              <div class="accordion-body small">
                <p><strong>You asked:</strong><br><?php echo nl2br(e($q['question'])); ?></p>
                <?php if ($q['answer']): ?>
                  <div class="bg-green-light rounded p-3">
                    <strong class="text-green"><i class="bi bi-patch-check"></i> <?php echo e($q['expert_name'] ?? 'Expert'); ?> replied:</strong><br>
                    <?php echo nl2br(e($q['answer'])); ?>
                  </div>
                <?php else: ?>
                  <p class="text-muted mb-0"><i class="bi bi-hourglass-split"></i> Waiting for an expert to answer...</p>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="col-lg-7">
    <h2 class="h5 mb-3"><i class="bi bi-stars text-green"></i> Recently Answered Questions</h2>
    <?php if (!$answered): ?>
      <div class="alert alert-info">No answered questions yet. Be the first to ask!</div>
    <?php endif; ?>
    <?php foreach ($answered as $q): ?>
      <div class="card shadow-sm mb-3">
        <div class="card-body">
          <h6 class="fw-semibold mb-1"><i class="bi bi-question-circle text-green"></i> <?php echo e($q['subject']); ?></h6>
          <p class="small text-muted mb-2">Asked by <?php echo e($q['customer_name']); ?> · <?php echo e(date('d M Y', strtotime($q['created_at']))); ?></p>
          <p class="small"><?php echo nl2br(e($q['question'])); ?></p>
          <div class="bg-green-light rounded p-3 small">
            <strong class="text-green"><i class="bi bi-patch-check"></i> <?php echo e($q['expert_name'] ?? 'Expert'); ?>:</strong><br>
            <?php echo nl2br(e($q['answer'])); ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
