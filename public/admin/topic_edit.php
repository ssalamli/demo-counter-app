<?php
require_once __DIR__ . '/../../config.php';
require_admin();
$pdo = db();

$id = (int)($_GET['id'] ?? 0);
$creating = $id === 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid CSRF token');
        header('Location: topics.php');
        exit;
    }
    $title = trim((string)($_POST['title'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $content_url = trim((string)($_POST['content_url'] ?? ''));
    $type = (string)($_POST['type'] ?? 'link');
    $duration = (int)($_POST['duration_minutes'] ?? 0);
    $tags = trim((string)($_POST['tags'] ?? ''));
    $published = isset($_POST['published']) ? 1 : 0;

    if ($creating) {
        $stmt = $pdo->prepare('INSERT INTO topics (title, description, content_url, type, duration_minutes, tags, published) VALUES (?,?,?,?,?,?,?)');
        $stmt->execute([$title, $description, $content_url, $type, $duration, $tags, $published]);
        set_flash('success', 'Topic created');
    } else {
        $stmt = $pdo->prepare('UPDATE topics SET title=?, description=?, content_url=?, type=?, duration_minutes=?, tags=?, published=? WHERE id=?');
        $stmt->execute([$title, $description, $content_url, $type, $duration, $tags, $published, $id]);
        set_flash('success', 'Topic updated');
    }
    header('Location: topics.php');
    exit;
}

$topic = [
  'title' => '',
  'description' => '',
  'content_url' => '',
  'type' => 'link',
  'duration_minutes' => 0,
  'tags' => '',
  'published' => 1,
];
if (!$creating) {
    $stmt = $pdo->prepare('SELECT * FROM topics WHERE id = ?');
    $stmt->execute([$id]);
    $topic = $stmt->fetch();
    if (!$topic) {
        set_flash('error', 'Topic not found');
        header('Location: topics.php');
        exit;
    }
}
$csrf = generate_csrf_token();
?>
<?php include __DIR__ . '/header.php'; ?>
<h2 class="mb-3"><?= $creating ? 'New Topic' : 'Edit Topic' ?></h2>
<?php if ($msg = get_flash('error')): ?><div class="alert alert-danger"><?= h($msg) ?></div><?php endif; ?>
<form method="post">
  <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
  <div class="mb-3">
    <label class="form-label required">Title</label>
    <input type="text" class="form-control" name="title" value="<?= h($topic['title']) ?>" required>
  </div>
  <div class="mb-3">
    <label class="form-label">Description</label>
    <textarea class="form-control" rows="4" name="description"><?= h($topic['description']) ?></textarea>
  </div>
  <div class="row g-3">
    <div class="col-md-8">
      <label class="form-label required">Content URL</label>
      <input type="url" class="form-control" name="content_url" value="<?= h($topic['content_url']) ?>" required>
      <div class="form-text">PDF/video/embed/link URL to the presentation</div>
    </div>
    <div class="col-md-4">
      <label class="form-label required">Type</label>
      <select class="form-select" name="type" required>
        <?php foreach (['link','pdf','video','html'] as $t): ?>
          <option value="<?= $t ?>" <?= $topic['type'] === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
  <div class="row g-3 mt-1">
    <div class="col-md-4">
      <label class="form-label">Duration (minutes)</label>
      <input type="number" class="form-control" name="duration_minutes" value="<?= (int)$topic['duration_minutes'] ?>">
    </div>
    <div class="col-md-8">
      <label class="form-label">Tags (comma-separated)</label>
      <input type="text" class="form-control" name="tags" value="<?= h($topic['tags']) ?>">
    </div>
  </div>
  <div class="form-check form-switch mt-3">
    <input class="form-check-input" type="checkbox" name="published" id="published" <?= $topic['published'] ? 'checked' : '' ?>>
    <label class="form-check-label" for="published">Published</label>
  </div>
  <div class="mt-4">
    <button class="btn btn-primary">Save</button>
    <a href="topics.php" class="btn btn-outline-secondary">Cancel</a>
  </div>
</form>
<?php include __DIR__ . '/footer.php'; ?>