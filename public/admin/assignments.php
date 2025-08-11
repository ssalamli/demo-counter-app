<?php
require_once __DIR__ . '/../../config.php';
require_admin();
$pdo = db();

// Create assignments
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid CSRF token');
        header('Location: assignments.php');
        exit;
    }
    $topic_id = (int)($_POST['topic_id'] ?? 0);
    $emails_raw = trim((string)($_POST['emails'] ?? ''));
    $due_at = trim((string)($_POST['due_at'] ?? ''));
    $reminders = trim((string)($_POST['remind_days_before'] ?? ''));

    if ($topic_id > 0 && $emails_raw !== '' && $due_at !== '') {
        $emails = array_filter(array_map('trim', preg_split('/[\s,;]+/', $emails_raw)));
        $stmt = $pdo->prepare('INSERT INTO assignments (topic_id, assignee_email, due_at, remind_days_before) VALUES (?,?,?,?)');
        foreach ($emails as $em) {
            if (is_valid_email($em)) {
                $stmt->execute([$topic_id, strtolower($em), $due_at, $reminders ?: REMINDER_DAYS_BEFORE]);
            }
        }
        set_flash('success', 'Assignments created');
    } else {
        set_flash('error', 'Please fill in all required fields');
    }
    header('Location: assignments.php');
    exit;
}

// List data
$topics = $pdo->query('SELECT id, title FROM topics ORDER BY title ASC')->fetchAll();
$assignments = $pdo->query('SELECT a.*, t.title AS topic_title FROM assignments a JOIN topics t ON t.id = a.topic_id ORDER BY a.due_at DESC')->fetchAll();
$csrf = generate_csrf_token();
?>
<?php include __DIR__ . '/header.php'; ?>
<h2 class="mb-3">Assignments</h2>
<?php if ($msg = get_flash('success')): ?><div class="alert alert-success"><?= h($msg) ?></div><?php endif; ?>
<?php if ($msg = get_flash('error')): ?><div class="alert alert-danger"><?= h($msg) ?></div><?php endif; ?>
<div class="card mb-4">
  <div class="card-body">
    <h5 class="card-title">Create Assignments</h5>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
      <input type="hidden" name="action" value="create">
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label required">Topic</label>
          <select class="form-select" name="topic_id" required>
            <option value="">Select topic…</option>
            <?php foreach ($topics as $t): ?>
              <option value="<?= (int)$t['id'] ?>"><?= h($t['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label required">Due Date & Time</label>
          <input type="datetime-local" class="form-control" name="due_at" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Reminder days (comma)</label>
          <input type="text" class="form-control" name="remind_days_before" placeholder="e.g., 7,3,1" value="<?= h(REMINDER_DAYS_BEFORE) ?>">
        </div>
      </div>
      <div class="mt-3">
        <label class="form-label required">Emails (comma/space/newline separated)</label>
        <textarea class="form-control" name="emails" rows="3" placeholder="alice@example.com, bob@example.com" required></textarea>
      </div>
      <div class="mt-3">
        <button class="btn btn-primary">Create</button>
      </div>
    </form>
  </div>
</div>

<div class="table-responsive">
  <table class="table table-striped">
    <thead>
      <tr>
        <th>ID</th>
        <th>Topic</th>
        <th>Email</th>
        <th>Due</th>
        <th>Status</th>
        <th>Assigned</th>
        <th>Completed</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($assignments as $a): ?>
        <tr>
          <td><?= (int)$a['id'] ?></td>
          <td><?= h($a['topic_title']) ?></td>
          <td><?= h($a['assignee_email']) ?></td>
          <td><?= h($a['due_at']) ?></td>
          <td><?= h($a['status']) ?></td>
          <td><?= h($a['assigned_at']) ?></td>
          <td><?= h($a['completed_at']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php include __DIR__ . '/footer.php'; ?>