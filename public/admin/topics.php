<?php
require_once __DIR__ . '/../../config.php';
require_admin();

$pdo = db();

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid CSRF token');
        header('Location: topics.php');
        exit;
    }
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        $stmt = $pdo->prepare('DELETE FROM topics WHERE id = ?');
        $stmt->execute([$id]);
        set_flash('success', 'Topic deleted');
    }
    header('Location: topics.php');
    exit;
}

$stmt = $pdo->query('SELECT * FROM topics ORDER BY updated_at DESC');
$topics = $stmt->fetchAll();
$csrf = generate_csrf_token();
?>
<?php include __DIR__ . '/header.php'; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h2>Topics</h2>
  <a href="topic_edit.php" class="btn btn-primary">New Topic</a>
</div>
<?php if ($msg = get_flash('success')): ?><div class="alert alert-success"><?= h($msg) ?></div><?php endif; ?>
<?php if ($msg = get_flash('error')): ?><div class="alert alert-danger"><?= h($msg) ?></div><?php endif; ?>
<div class="table-responsive">
  <table class="table table-striped">
    <thead>
      <tr>
        <th>ID</th>
        <th>Title</th>
        <th>Type</th>
        <th>Duration</th>
        <th>Published</th>
        <th>Updated</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($topics as $t): ?>
        <tr>
          <td><?= (int)$t['id'] ?></td>
          <td><?= h($t['title']) ?></td>
          <td><?= h($t['type']) ?></td>
          <td><?= (int)$t['duration_minutes'] ?> min</td>
          <td><?= $t['published'] ? 'Yes' : 'No' ?></td>
          <td><?= h($t['updated_at']) ?></td>
          <td class="text-end">
            <a class="btn btn-sm btn-outline-primary" href="topic_edit.php?id=<?= (int)$t['id'] ?>">Edit</a>
            <form method="post" class="d-inline" onsubmit="return confirm('Delete this topic?');">
              <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
              <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php include __DIR__ . '/footer.php'; ?>