<?php
require_once __DIR__ . '/../config.php';

$pdo = db();
$topicId = (int)($_GET['id'] ?? 0);
if ($topicId <= 0) {
    http_response_code(404);
    exit('Topic not found');
}

$stmt = $pdo->prepare('SELECT * FROM topics WHERE id = ? AND published = 1');
$stmt->execute([$topicId]);
$topic = $stmt->fetch();
if (!$topic) {
    http_response_code(404);
    exit('Topic not found');
}

$learnerEmail = $_COOKIE['learner_email'] ?? '';
$csrf = generate_csrf_token();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($topic['title']) ?> - <?= h(APP_NAME) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/styles.css" rel="stylesheet">
  <style>
    .content-embed{ min-height: 420px; }
  </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark">
  <div class="container-fluid">
    <a class="navbar-brand" href="/"><?= h(APP_NAME) ?></a>
  </div>
</nav>

<div class="container py-4">
  <div class="row">
    <div class="col-lg-8 mb-3">
      <h2 class="mb-0"><?= h($topic['title']) ?></h2>
      <div class="text-muted small mb-3">Type: <?= h($topic['type']) ?><?php if ($topic['duration_minutes']): ?> • <?= (int)$topic['duration_minutes'] ?> min<?php endif; ?></div>
      <p><?= nl2br(h($topic['description'])) ?></p>

      <div class="mb-3">
        <?php if ($topic['type'] === 'pdf'): ?>
          <embed class="w-100 content-embed" src="<?= h($topic['content_url']) ?>" type="application/pdf" />
        <?php elseif ($topic['type'] === 'video'): ?>
          <div class="ratio ratio-16x9">
            <iframe src="<?= h($topic['content_url']) ?>" title="Training video" allowfullscreen></iframe>
          </div>
        <?php elseif ($topic['type'] === 'html'): ?>
          <div class="content-embed border rounded p-3 bg-white">
            <iframe class="w-100 h-100" src="<?= h($topic['content_url']) ?>"></iframe>
          </div>
        <?php else: ?>
          <a class="btn btn-outline-primary" href="<?= h($topic['content_url']) ?>" target="_blank" rel="noopener">Open Presentation</a>
        <?php endif; ?>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Acknowledge Completion</h5>
          <form method="post" action="api/acknowledge.php">
            <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
            <input type="hidden" name="topic_id" value="<?= (int)$topic['id'] ?>">
            <div class="mb-3">
              <label for="name" class="form-label required">Your Name</label>
              <input type="text" class="form-control" id="name" name="name" required>
            </div>
            <div class="mb-3">
              <label for="email" class="form-label required">Email</label>
              <input type="email" class="form-control" id="email" name="email" value="<?= h($learnerEmail) ?>" required>
            </div>
            <div class="form-check mb-3">
              <input class="form-check-input" type="checkbox" value="1" id="agree" required>
              <label class="form-check-label" for="agree">
                I confirm that I have reviewed this training material.
              </label>
            </div>
            <button type="submit" class="btn btn-primary w-100">Acknowledge</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<footer class="footer mt-5 py-3">
  <div class="container">
    <span>&copy; <?= date('Y') ?> <?= h(APP_NAME) ?></span>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>