<?php
require_once __DIR__ . '/../../config.php';
require_admin();
$pdo = db();

$filterTopic = (int)($_GET['topic_id'] ?? 0);
$filterEmail = trim((string)($_GET['email'] ?? ''));

$where = [];
$params = [];
if ($filterTopic > 0) { $where[] = 'a.topic_id = ?'; $params[] = $filterTopic; }
if ($filterEmail !== '') { $where[] = 'a.email LIKE ?'; $params[] = '%' . $filterEmail . '%'; }

$sql = 'SELECT a.*, t.title AS topic_title FROM acknowledgments a JOIN topics t ON t.id = a.topic_id';
if ($where) { $sql .= ' WHERE ' . implode(' AND ', $where); }
$sql .= ' ORDER BY a.acknowledged_at DESC LIMIT 500';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$topics = $pdo->query('SELECT id, title FROM topics ORDER BY title ASC')->fetchAll();

$qparams = http_build_query(array_filter(['topic_id' => $filterTopic ?: null, 'email' => $filterEmail ?: null]));
$exportUrl = 'export_acknowledgments.php' . ($qparams ? ('?' . $qparams) : '');
?>
<?php include __DIR__ . '/header.php'; ?>
<h2 class="mb-3">Acknowledgements</h2>
<form method="get" class="row g-3 mb-3">
  <div class="col-md-4">
    <label class="form-label">Topic</label>
    <select class="form-select" name="topic_id">
      <option value="">All</option>
      <?php foreach ($topics as $t): ?>
        <option value="<?= (int)$t['id'] ?>" <?= $filterTopic === (int)$t['id'] ? 'selected' : '' ?>><?= h($t['title']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-4">
    <label class="form-label">Email contains</label>
    <input type="text" class="form-control" name="email" value="<?= h($filterEmail) ?>">
  </div>
  <div class="col-md-4 d-flex align-items-end">
    <button class="btn btn-primary me-2">Filter</button>
    <a class="btn btn-outline-secondary" href="<?= h($exportUrl) ?>">Export CSV</a>
  </div>
</form>

<div class="table-responsive">
  <table class="table table-striped">
    <thead>
      <tr>
        <th>ID</th>
        <th>Topic</th>
        <th>Name</th>
        <th>Email</th>
        <th>Assignment</th>
        <th>When</th>
        <th>IP</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= (int)$r['id'] ?></td>
          <td><?= h($r['topic_title']) ?></td>
          <td><?= h($r['name']) ?></td>
          <td><?= h($r['email']) ?></td>
          <td><?= h($r['assignment_id']) ?></td>
          <td><?= h($r['acknowledged_at']) ?></td>
          <td><?= h($r['ip_address']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php include __DIR__ . '/footer.php'; ?>