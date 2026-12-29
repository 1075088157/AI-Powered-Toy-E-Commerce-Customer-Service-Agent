<?php
require_once __DIR__ . '/php/db_connection.php';
require_once __DIR__ . '/php/csrf.php';

$token = $_GET['token'] ?? $_POST['token'] ?? '';
$stage = 'invalid';   // invalid | form | done
$error = '';
$salesName = '';

if (is_string($token) && preg_match('/^[a-f0-9]{64}$/', $token)) {
    try {
        $stmt = $pdo->prepare("
            SELECT id, name, email, invite_expires_at
            FROM salespersons
            WHERE invite_token = ?
        ");
        $stmt->execute([$token]);
        $s = $stmt->fetch();

        if ($s && $s['invite_expires_at'] && strtotime($s['invite_expires_at']) > time()) {
            $stage = 'form';
            $salesName = $s['name'];

            // 表单提交
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (!csrf_verify_form()) {
                    $error = '表单令牌无效，请刷新重试。';
                } else {
                    $pwd     = $_POST['password'] ?? '';
                    $confirm = $_POST['confirm'] ?? '';

                    if (strlen($pwd) < 8) {
                        $error = '密码至少 8 位。';
                    } elseif ($pwd !== $confirm) {
                        $error = '两次输入的密码不一致。';
                    } else {
                        $hash = password_hash($pwd, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("
                            UPDATE salespersons
                            SET password = ?, is_active = 1,
                                invite_token = NULL, invite_expires_at = NULL
                            WHERE id = ?
                        ");
                        $stmt->execute([$hash, $s['id']]);
                        $stage = 'done';
                    }
                }
            }
        } elseif ($s) {
            $error = '邀请链接已过期，请联系管理员重新发送。';
        } else {
            $error = '邀请链接无效，可能已被使用。';
        }
    } catch (PDOException $e) {
        error_log('[Set password] ' . $e->getMessage());
        $error = '服务暂时不可用，请稍后重试。';
    }
}
?>
<!DOCTYPE html>
<html lang="en-HK">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>设置密码 - Smiles and Sunshine Toys</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header><div class="container"><h1>Smiles and Sunshine Toys</h1></div></header>

<main>
<section class="registration">
    <h2>销售账号激活</h2>

    <?php if ($stage === 'done'): ?>
        <div class="message success">密码设置成功！您的账号已激活，现在可以登录了。</div>
        <div style="text-align:center; margin-top:1.5rem;">
            <a href="index.php" class="btn">前往登录</a>
        </div>

    <?php elseif ($stage === 'form'): ?>
        <p style="margin-bottom:1.5rem;">
            您好 <strong><?php echo htmlspecialchars($salesName); ?></strong>，
            请设置您的登录密码。设置成功后即可登录销售仪表盘。
        </p>
        <?php if ($error): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form method="POST" autocomplete="off">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
            <div class="form-group">
                <label for="pwd">新密码（至少 8 位）：</label>
                <input type="password" id="pwd" name="password" required minlength="8"
                       autocomplete="new-password">
            </div>
            <div class="form-group">
                <label for="pwd2">确认新密码：</label>
                <input type="password" id="pwd2" name="confirm" required minlength="8"
                       autocomplete="new-password">
            </div>
            <button type="submit" class="btn">设置密码并激活</button>
        </form>

    <?php else: ?>
        <div class="message error">
            <?php echo htmlspecialchars($error ?: '邀请链接无效或已失效。'); ?>
        </div>
        <p style="margin-top:1rem; text-align:center;">
            如需帮助，请联系管理员重新发送邀请邮件。
        </p>
        <div style="text-align:center; margin-top:1.5rem;">
            <a href="index.php" class="btn btn-secondary">返回首页</a>
        </div>
    <?php endif; ?>
</section>
</main>

<footer><div class="container"><p>&copy; 2023 Smiles and Sunshine Toys</p></div></footer>
</body>
</html>