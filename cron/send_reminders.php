<?php
// CLI cron script to send reminders
require_once __DIR__ . '/../config.php';

$pdo = db();

function has_sent_reminder(int $assignmentId, string $date, string $type): bool {
    $stmt = db()->prepare('SELECT 1 FROM reminders_log WHERE assignment_id = ? AND reminder_date = ? AND type = ? LIMIT 1');
    $stmt->execute([$assignmentId, $date, $type]);
    return (bool)$stmt->fetchColumn();
}

function log_reminder(int $assignmentId, string $date, string $type, string $result, string $message = ''): void {
    $stmt = db()->prepare('INSERT INTO reminders_log (assignment_id, reminder_date, type, result, message) VALUES (?,?,?,?,?)');
    $stmt->execute([$assignmentId, $date, $type, $result, $message]);
}

function send_upcoming_reminders(): void {
    $daysList = array_filter(array_map('intval', explode(',', REMINDER_DAYS_BEFORE)));
    if (empty($daysList)) return;

    foreach ($daysList as $days) {
        $date = (new DateTime("+$days days"))->format('Y-m-d');
        $start = $date . ' 00:00:00';
        $end = $date . ' 23:59:59';
        $sql = 'SELECT a.*, t.title FROM assignments a JOIN topics t ON t.id = a.topic_id WHERE a.status = "assigned" AND a.due_at BETWEEN ? AND ?';
        $stmt = db()->prepare($sql);
        $stmt->execute([$start, $end]);
        while ($a = $stmt->fetch()) {
            $assignmentId = (int)$a['id'];
            if (has_sent_reminder($assignmentId, $date, 'upcoming')) continue;

            $subject = 'Reminder: ' . $a['title'] . ' due in ' . $days . ' day' . ($days === 1 ? '' : 's');
            $html = '<p>This is a reminder to complete <strong>' . h($a['title']) . '</strong> by <strong>' . h($a['due_at']) . '</strong>.</p>' .
                    '<p>Please visit: <a href="' . base_url('') . '">' . h(APP_NAME) . '</a></p>';
            $ok = @send_mail($a['assignee_email'], $subject, $html);
            log_reminder($assignmentId, $date, 'upcoming', $ok ? 'sent' : 'failed');
        }
    }
}

function update_overdue_and_notify(): void {
    $now = new DateTime();
    $grace = (clone $now)->modify('-' . (int)CRON_OVERDUE_GRACE_MINUTES . ' minutes');
    $sql = 'SELECT a.*, t.title FROM assignments a JOIN topics t ON t.id = a.topic_id WHERE a.status = "assigned" AND a.due_at < ?';
    $stmt = db()->prepare($sql);
    $stmt->execute([$grace->format('Y-m-d H:i:s')]);
    while ($a = $stmt->fetch()) {
        // Mark overdue
        $upd = db()->prepare('UPDATE assignments SET status = "overdue" WHERE id = ?');
        $upd->execute([(int)$a['id']]);

        $date = (new DateTime())->format('Y-m-d');
        if (has_sent_reminder((int)$a['id'], $date, 'overdue')) continue;

        $subject = 'Overdue: ' . $a['title'];
        $html = '<p>Your assignment <strong>' . h($a['title']) . '</strong> is now overdue (was due ' . h($a['due_at']) . ').</p>' .
                '<p>Please complete it as soon as possible: <a href="' . base_url('') . '">' . h(APP_NAME) . '</a></p>';
        $ok = @send_mail($a['assignee_email'], $subject, $html);
        log_reminder((int)$a['id'], $date, 'overdue', $ok ? 'sent' : 'failed');
    }
}

send_upcoming_reminders();
update_overdue_and_notify();

echo "Reminders processed at " . date('c') . "\n";