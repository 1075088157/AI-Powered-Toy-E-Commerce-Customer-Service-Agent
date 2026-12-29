<?php
// 所有需要 session 的文件必须在 session_start 之前 include 本文件
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');

    session_start();
}

// 公共工具：跳转
function redirect_if_not_authenticated(string $userType): void {
    if (empty($_SESSION['user_id']) || ($_SESSION['user_type'] ?? '') !== $userType) {
        header('Location: index.php');
        exit();
    }
}