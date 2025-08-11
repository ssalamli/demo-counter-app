<?php
require_once __DIR__ . '/../../config.php';
require_admin();

$pdo = db();
$counts = [
  'topics' => (int)$pdo->query('SELECT COUNT(*) FROM topics')->fetchColumn(),
  'assignments' => (int)$pdo->query('SELECT COUNT(*) FROM assignments')->fetchColumn(),
  'acks' => (int)$pdo->query('SELECT COUNT(*) FROM acknowledgments')->fetchColumn(),
];
?>
<?php include __DIR__ . '/header.php'; ?>
<h2 class="mb-4">Dashboard</h2>
<div class="row g-3">
  <div class="col-md-4">
    <div class="card text-center">
      <div class="card-body">
        <div class="display-6"><?= $counts['topics'] ?></div>
        <div class="text-muted">Topics</div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card text-center">
      <div class="card-body">
        <div class="display-6"><?= $counts['assignments'] ?></div>
        <div class="text-muted">Assignments</div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card text-center">
      <div class="card-body">
        <div class="display-6"><?= $counts['acks'] ?></div>
        <div class="text-muted">Acknowledgements</div>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>