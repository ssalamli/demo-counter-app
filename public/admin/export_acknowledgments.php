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

$sql = 'SELECT a.id, t.title AS topic_title, a.name, a.email, a.assignment_id, a.acknowledged_at, a.ip_address FROM acknowledgments a JOIN topics t ON t.id = a.topic_id';
if ($where) { $sql .= ' WHERE ' . implode(' AND ', $where); }
$sql .= ' ORDER BY a.acknowledged_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=acknowledgments_' . date('Ymd_His') . '.csv');

$out = fopen('php://output', 'w');
fputcsv($out, ['ID','Topic','Name','Email','AssignmentID','AcknowledgedAt','IP']);
while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
    fputcsv($out, $row);
}
fclose($out);
exit;