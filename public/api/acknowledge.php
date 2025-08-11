<?php
require_once __DIR__ . '/../../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

$token = $_POST['csrf_token'] ?? '';
if (!verify_csrf_token($token)) {
    http_response_code(400);
    exit('Invalid CSRF token');
}

$topicId = (int)($_POST['topic_id'] ?? 0);
$name = trim((string)($_POST['name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));

if ($topicId <= 0 || $name === '' || !is_valid_email($email)) {
    http_response_code(422);
    exit('Invalid input');
}

// Ensure topic exists and is published
$stmt = db()->prepare('SELECT * FROM topics WHERE id = ? AND published = 1');
$stmt->execute([$topicId]);
$topic = $stmt->fetch();
if (!$topic) {
    http_response_code(404);
    exit('Topic not found');
}

$assignment = find_assignment_for($email, $topicId);
$assignmentId = $assignment['id'] ?? null;

// Record acknowledgement
$stmt = db()->prepare('INSERT INTO acknowledgments (topic_id, email, name, assignment_id, ip_address, user_agent) VALUES (?,?,?,?,?,?)');
$stmt->execute([
    $topicId,
    $email,
    $name,
    $assignmentId,
    client_ip(),
    substr(user_agent(), 0, 500)
]);

if ($assignmentId) {
    mark_assignment_completed((int)$assignmentId);
}

// Persist learner email cookie
setcookie('learner_email', $email, time() + 60*60*24*90, '/', '', false, true);

// Send confirmation email
$subject = 'Acknowledgement recorded: ' . $topic['title'];
$html = '<p>Hi ' . h($name) . ',</p>' .
        '<p>Your acknowledgement for <strong>' . h($topic['title']) . '</strong> has been recorded.</p>' .
        '<p>Thank you for completing your cybersecurity training.</p>' .
        '<p>— ' . h(APP_NAME) . '</p>';
@send_mail($email, $subject, $html);

header('Location: ' . base_url('acknowledge_success.php'));
exit;