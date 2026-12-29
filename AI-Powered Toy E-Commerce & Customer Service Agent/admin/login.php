<?php
require_once __DIR__ . '/../php/db_connection.php';
require_once __DIR__ . '/../php/csrf.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify_form()) {
        $error = 'Invalid form token.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare("SELECT id, username, password FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id']       = (int)$admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            unset($_SESSION['csrf_token']);
            header('Location: dashboard.php');
            exit();
        }
        $error = 'Invalid credentials.';
        usleep(300000); // 简单延迟，减少暴力破解尝试
    }
}
?>
<!DOCTYPE html>
<html lang="en-HK">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<header><div class="container"><h1>Admin Panel</h1></div></header>
<main>
    <section class="registration">
        <h2>Administrator Login</h2>
        <?php if ($error): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form method="POST" autocomplete="off">
            <?php echo csrf_field(); ?>
            <div class="form-group">
                <label for="admin_user">Username</label>
                <input type="text" id="admin_user" name="username" required autocomplete="username">
            </div>
            <div class="form-group">
                <label for="admin_pass">Password</label>
                <input type="password" id="admin_pass" name="password" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn">Login</button>
        </form>
    </section>
</main>
<footer><div class="container"><p>&copy; 2023 Smiles and Sunshine Toys</p></div></footer>
</body>
</html>