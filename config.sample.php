<?php
// Copy this file to config.php and update values

// Database
const DB_HOST = '127.0.0.1';
const DB_NAME = 'cybertrain';
const DB_USER = 'cybertrain_user';
const DB_PASS = 'change_me';

// Site
const SITE_URL = 'http://localhost'; // no trailing slash
const APP_NAME = 'Cybersecurity Awareness Training';

// Mail
const MAIL_FROM = 'no-reply@example.com';
const MAIL_FROM_NAME = 'Cybersecurity Training';

// Reminders
// Days before due date to send reminders (e.g., 7 days, 3 days, 1 day)
const REMINDER_DAYS_BEFORE = '7,3,1';
// Send one overdue reminder this many minutes after due time
const CRON_OVERDUE_GRACE_MINUTES = 60; // 1 hour

// Session
ini_set('session.cookie_httponly', 1);
session_name('cybertrain');
session_start();

// PDO connection
function db(): PDO {
    static $pdo;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    return $pdo;
}

function h(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_valid_email(string $email): bool {
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

function base_url(string $path = ''): string {
    return rtrim(SITE_URL, '/') . '/' . ltrim($path, '/');
}

function send_mail(string $to, string $subject, string $htmlBody, ?string $textBody = null): bool {
    $boundary = md5((string)microtime(true));
    $headers = [];
    $headers[] = 'From: ' . MAIL_FROM_NAME . ' <' . MAIL_FROM . '>';
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';

    if ($textBody === null) {
        $textBody = strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $htmlBody));
    }

    $message = '';
    $message .= "--$boundary\r\n";
    $message .= "Content-Type: text/plain; charset=UTF-8\r\n\r\n";
    $message .= $textBody . "\r\n";
    $message .= "--$boundary\r\n";
    $message .= "Content-Type: text/html; charset=UTF-8\r\n\r\n";
    $message .= $htmlBody . "\r\n";
    $message .= "--$boundary--\r\n";

    return mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $message, implode("\r\n", $headers));
}

function set_flash(string $key, string $message): void {
    $_SESSION['flash'][$key] = $message;
}

function get_flash(string $key): ?string {
    if (!empty($_SESSION['flash'][$key])) {
        $msg = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $msg;
    }
    return null;
}

function admin_logged_in(): bool {
    return !empty($_SESSION['admin_id']);
}

function require_admin(): void {
    if (!admin_logged_in()) {
        header('Location: ' . base_url('admin/login.php'));
        exit;
    }
}

function generate_csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token(?string $token): bool {
    return is_string($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function client_ip(): string {
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function user_agent(): string {
    return $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
}

function find_assignment_for(string $email, int $topicId): ?array {
    $sql = 'SELECT * FROM assignments WHERE assignee_email = ? AND topic_id = ? ORDER BY id DESC LIMIT 1';
    $stmt = db()->prepare($sql);
    $stmt->execute([$email, $topicId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function mark_assignment_completed(int $assignmentId): void {
    $sql = 'UPDATE assignments SET status = "completed", completed_at = NOW() WHERE id = ?';
    $stmt = db()->prepare($sql);
    $stmt->execute([$assignmentId]);
}