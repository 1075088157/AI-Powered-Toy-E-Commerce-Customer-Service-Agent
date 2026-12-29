<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db_connection.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']); exit();
}
if (!csrf_verify_form()) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']); exit();
}

$email = trim($_POST['email'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email']); exit();
}

// 统一模糊响应，避免用户枚举
$generic = ['success' => true, 'message' => 'If the email exists and is not verified, a new verification email has been sent.'];

try {
    $stmt = $pdo->prepare("SELECT id, name, email_verified, last_verify_sent_at FROM customers WHERE email = ?");
    $stmt->execute([$email]);
    $u = $stmt->fetch();

    if (!$u || $u['email_verified']) {
        echo json_encode($generic); exit();
    }
    if ($u['last_verify_sent_at'] && (time() - strtotime($u['last_verify_sent_at'])) < 60) {
        echo json_encode(['success' => false, 'message' => 'Please wait 60 seconds before requesting another email.']); exit();
    }

    $token   = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', time() + 1800);
    $now     = date('Y-m-d H:i:s');

    $stmt = $pdo->prepare("UPDATE customers SET verify_token = ?, token_expires_at = ?, last_verify_sent_at = ? WHERE id = ?");
    $stmt->execute([$token, $expires, $now, $u['id']]);

    send_verification_email($email, $u['name'], $token);
    echo json_encode($generic);
} catch (PDOException $e) {
    error_log('[Resend] ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Service temporarily unavailable']);
}