<?php
require_once __DIR__ . '/../config.php';

$pdo = db();

// Handle learner email capture
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['learner_email'])) {
    $email = trim((string)($_POST['learner_email'] ?? ''));
    if (is_valid_email($email)) {
        setcookie('learner_email', $email, time() + 60*60*24*90, '/', '', false, true);
        header('Location: ' . base_url(''));
        exit;
    } else {
        set_flash('error', 'Please enter a valid email address.');
    }
}

$learnerEmail = $_COOKIE['learner_email'] ?? '';

// Fetch topics
$stmt = $pdo->query('SELECT * FROM topics WHERE published = 1 ORDER BY updated_at DESC');
$topics = $stmt->fetchAll();

// Fetch assignments for known learner email
$assignmentsByTopic = [];
if ($learnerEmail && is_valid_email($learnerEmail)) {
    $stmt = $pdo->prepare('SELECT * FROM assignments WHERE assignee_email = ? AND status IN ("assigned","overdue")');
    $stmt->execute([$learnerEmail]);
    foreach ($stmt->fetchAll() as $a) {
        $assignmentsByTopic[(int)$a['topic_id']][] = $a;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h(APP_NAME) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/styles.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark">
  <div class="container-fluid">
    <a class="navbar-brand" href="/"><?= h(APP_NAME) ?></a>
    <div class="ms-auto navbar-text">
      <?php if ($learnerEmail): ?>
        Logged as: <strong><?= h($learnerEmail) ?></strong>
      <?php endif; ?>
    </div>
  </div>
</nav>

<div class="container py-4">
  <?php if ($msg = get_flash('error')): ?>
    <div class="alert alert-danger"><?= h($msg) ?></div>
  <?php endif; ?>

  <div class="row align-items-center mb-3">
    <div class="col-md-8">
      <h2 class="mb-0">Training Catalog</h2>
      <small class="text-muted">Browse and complete your cybersecurity training</small>
    </div>
    <div class="col-md-4">
      <form id="emailCaptureForm" method="post" class="d-flex" novalidate>
        <input type="email" class="form-control me-2" id="learnerEmail" name="learner_email" placeholder="your@email.com" value="<?= h($learnerEmail) ?>" required>
        <button class="btn btn-primary" type="submit">Save</button>
      </form>
    </div>
  </div>

  <div class="row mb-3">
    <div class="col-md-6">
      <input type="text" id="topicSearch" class="form-control" placeholder="Search topics...">
    </div>
    <div class="col-md-6 text-end">
      <a href="admin/login.php" class="btn btn-sm btn-outline-secondary">Admin</a>
    </div>
  </div>

  <div class="row g-3">
    <?php foreach ($topics as $topic): ?>
      <?php
        $hay = strtolower(($topic['title'] ?? '') . ' ' . ($topic['description'] ?? '') . ' ' . ($topic['tags'] ?? ''));
        $topicAssignments = $assignmentsByTopic[(int)$topic['id']] ?? [];
        $dueBadge = '';
        foreach ($topicAssignments as $a) {
            $dueAt = new DateTime($a['due_at']);
            $now = new DateTime();
            if ($a['status'] === 'overdue' || $dueAt < $now) {
                $dueBadge = '<span class="badge bg-danger ms-2">Overdue</span>';
                break;
            }
            $diff = $now->diff($dueAt);
            $dueBadge = '<span class="badge bg-warning text-dark ms-2">Due in ' . (int)$diff->format('%a') . ' days</span>';
        }
      ?>
      <div class="col-md-4" data-topic-card data-haystack="<?= h($hay) ?>">
        <div class="card h-100">
          <div class="card-body d-flex flex-column">
            <h5 class="card-title mb-1"><?= h($topic['title']) ?> <?= $dueBadge ?></h5>
            <div class="mb-2 small text-muted">Type: <?= h($topic['type']) ?><?php if ($topic['duration_minutes']): ?> • <?= (int)$topic['duration_minutes'] ?> min<?php endif; ?></div>
            <p class="card-text flex-grow-1"><?= nl2br(h($topic['description'])) ?></p>
            <a href="topic.php?id=<?= (int)$topic['id'] ?>" class="btn btn-primary mt-auto">View</a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<footer class="footer mt-5 py-3">
  <div class="container">
    <span>&copy; <?= date('Y') ?> <?= h(APP_NAME) ?></span>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/app.js"></script>
</body>
</html>