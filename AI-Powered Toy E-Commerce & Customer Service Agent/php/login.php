<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db_connection.php';
require_once __DIR__ . '/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']); exit();
}
if (!csrf_verify_form()) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']); exit();
}

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$userType = $_POST['userType'] ?? 'customer';

if (!in_array($userType, ['customer', 'sales'], true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid user type']); exit();
}

try {
    if ($userType === 'customer') {
        $stmt = $pdo->prepare("SELECT id, name, password, email_verified FROM customers WHERE email = ?");
        $stmt->execute([$email]);
        $u = $stmt->fetch();

        if (!$u || !password_verify($password, $u['password'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid email or password']); exit();
        }
        if (empty($u['email_verified'])) {
            echo json_encode([
                'success' => false,
                'message' => 'Please verify your email before logging in.',
                'needs_verification' => true
            ]);
            exit();
        }

        session_regenerate_id(true);
        $_SESSION['user_id']   = (int)$u['id'];
        $_SESSION['user_type'] = 'customer';
        $_SESSION['user_name'] = $u['name'];
        unset($_SESSION['csrf_token']); // 轮换 token

        echo json_encode(['success' => true, 'userType' => 'customer']);
    } else {
        $stmt = $pdo->prepare("SELECT id, name, password, is_active FROM salespersons WHERE email = ?");
        $stmt->execute([$email]);
        $u = $stmt->fetch();

        if (!$u || !password_verify($password, $u['password'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid email or password']); exit();
        }
        if (empty($u['is_active'])) {
            echo json_encode(['success' => false, 'message' => 'This sales account has not been activated. Please contact administrator.']); exit();
        }

        session_regenerate_id(true);
        $_SESSION['user_id']   = (int)$u['id'];
        $_SESSION['user_type'] = 'sales';
        $_SESSION['user_name'] = $u['name'];
        unset($_SESSION['csrf_token']);

        echo json_encode(['success' => true, 'userType' => 'sales']);
    }
} catch (PDOException $e) {
    error_log('[Login] ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Login failed']);
}