<?php
require_once __DIR__ . '/php/db_connection.php';
require_once __DIR__ . '/php/session_config.php';

$token   = $_GET['token'] ?? '';
$success = false;
$message = 'The verification link is invalid or has expired.';

if (is_string($token) && preg_match('/^[a-f0-9]{64}$/', $token)) {
    try {
        $stmt = $pdo->prepare("SELECT id, email_verified, token_expires_at FROM customers WHERE verify_token = ?");
        $stmt->execute([$token]);
        $u = $stmt->fetch();

        if ($u) {
            if ($u['email_verified']) {
                $success = true;
                $message = '您的邮箱已通过验证，可以直接登录。';
            } elseif ($u['token_expires_at'] && strtotime($u['token_expires_at']) > time()) {
                $stmt = $pdo->prepare("UPDATE customers SET email_verified = 1, verify_token = NULL, token_expires_at = NULL WHERE id = ?");
                $stmt->execute([$u['id']]);
                $success = true;
                $message = '邮箱验证成功！现在可以登录了。';
            } else {
                $message = '验证链接已过期，请登录页面重新发送验证邮件。';
            }
        }
    } catch (PDOException $e) {
        error_log('[Verify] ' . $e->getMessage());
        $message = '验证失败，请稍后重试。';
    }
}
?>
<!DOCTYPE html>
<html lang="en-HK">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification - Smiles and Sunshine Toys</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header><div class="container"><h1>Smiles and Sunshine Toys</h1></div></header>
<main>
    <section class="registration">
        <h2><?php echo $success ? 'Verification Complete' : 'Verification Failed'; ?></h2>
        <p style="margin:1rem 0; text-align:center;"><?php echo htmlspecialchars($message); ?></p>
        <div style="text-align:center;">
            <a href="index.php" class="btn">Back to Home</a>
        </div>
    </section>
</main>
<footer><div class="container"><p>&copy; 2023 Smiles and Sunshine Toys Limited</p></div></footer>
</body>
</html>