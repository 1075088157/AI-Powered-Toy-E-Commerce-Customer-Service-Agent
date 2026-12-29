<?php
require_once __DIR__ . '/session_config.php';

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/** AJAX 接口用：失败直接输出 JSON 并终止 */
function csrf_verify_or_abort(): void {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $sess  = $_SESSION['csrf_token'] ?? '';
    if (!is_string($token) || $sess === '' || !hash_equals($sess, $token)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit();
    }
}

/** HTML 表单用：返回布尔 */
function csrf_verify_form(): bool {
    $token = $_POST['csrf_token'] ?? '';
    $sess  = $_SESSION['csrf_token'] ?? '';
    return is_string($token) && $sess !== '' && hash_equals($sess, $token);
}