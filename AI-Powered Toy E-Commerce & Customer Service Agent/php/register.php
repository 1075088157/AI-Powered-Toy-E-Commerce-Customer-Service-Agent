<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db_connection.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}
if (!csrf_verify_form()) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit();
}

$name     = trim($_POST['name'] ?? '');
$email    = trim($_POST['email'] ?? '');
$phone    = trim($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';
$confirm  = $_POST['confirmPassword'] ?? '';

if ($name === '' || $email === '' || $phone === '' || $password === '') {
    echo json_encode(['success' => false, 'message' => 'Please fill in all required fields']); exit();
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email format']); exit();
}
if (strlen($password) < 8) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters']); exit();
}
if ($password !== $confirm) {
    echo json_encode(['success' => false, 'message' => 'Passwords do not match']); exit();
}

try {
    $stmt = $pdo->prepare("SELECT id, email_verified, last_verify_sent_at FROM customers WHERE email = ?");
    $stmt->execute([$email]);
    $existing = $stmt->fetch();

    if ($existing) {
        // 已注册但未验证：提示用户走重发
        if (!$existing['email_verified']) {
            echo json_encode([
                'success' => false,
                'message' => 'This email is registered but not verified. Please use "Resend verification email".',
                'needs_verification' => true
            ]);
            exit();
        }
        echo json_encode(['success' => false, 'message' => 'This email is already registered']);
        exit();
    }

    $hashed   = password_hash($password, PASSWORD_DEFAULT);
    $token    = bin2hex(random_bytes(32));
    $expires  = date('Y-m-d H:i:s', time() + 1800); // 30 min
    $now      = date('Y-m-d H:i:s');

    $stmt = $pdo->prepare("
        INSERT INTO customers
            (name, email, phone, password, email_verified, verify_token, token_expires_at, last_verify_sent_at)
        VALUES (?, ?, ?, ?, 0, ?, ?, ?)
    ");
    $stmt->execute([$name, $email, $phone, $hashed, $token, $expires, $now]);

    // 发送验证邮件（失败不阻断注册，用户可重发）
    send_verification_email($email, $name, $token);

    echo json_encode([
        'success' => true,
        'message' => 'Registration successful. Please check your email to verify your account before logging in.',
        'requires_verification' => true,
    ]);
} catch (PDOException $e) {
    error_log('[Register] ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Registration failed, please try again later']);
}