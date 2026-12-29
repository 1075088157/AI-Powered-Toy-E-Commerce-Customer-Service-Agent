<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// 加载 Composer 与根目录 .env
$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (file_exists($autoload)) {
    require_once $autoload;
    if (class_exists('Dotenv\Dotenv') && empty($_ENV['SMTP_HOST'])) {
        try {
            $dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
            $dotenv->safeLoad();
        } catch (Throwable $e) {
            error_log('[Mail] .env load failed: ' . $e->getMessage());
        }
    }
}

/**
 * 客户邮箱验证邮件
 */
function send_verification_email(string $toEmail, string $toName, string $token): bool {
    if (!class_exists(PHPMailer::class)) {
        error_log('[Mail] PHPMailer not installed; skipping email.');
        return false;
    }
    $mail = new PHPMailer(true);
    try {
        configure_mailer($mail);
        $mail->addAddress($toEmail, $toName);

        $siteUrl = rtrim($_ENV['SITE_URL'] ?? 'http://localhost', '/');
        $link = $siteUrl . '/verify_email.php?token=' . urlencode($token);

        $mail->Subject = '请验证您的邮箱 - Smiles and Sunshine Toys';
        $mail->isHTML(true);
        $mail->Body =
            '<p>您好 ' . htmlspecialchars($toName) . '，</p>' .
            '<p>请点击下方链接完成邮箱验证（30 分钟内有效）：</p>' .
            '<p><a href="' . htmlspecialchars($link) . '">立即验证</a></p>' .
            '<p>如非本人操作请忽略本邮件。</p>';
        $mail->AltBody = "验证链接（30分钟有效）：\n$link";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('[Mail] Verification send failed: ' . $mail->ErrorInfo);
        return false;
    }
}

/**
 * 销售员工邀请邮件
 */
function send_sales_invitation_email(
    string $toEmail,
    string $toName,
    string $employeeId,
    string $token
): bool {
    if (!class_exists(PHPMailer::class)) {
        error_log('[Mail] PHPMailer not installed; skipping invitation.');
        return false;
    }
    $mail = new PHPMailer(true);
    try {
        configure_mailer($mail);
        $mail->addAddress($toEmail, $toName);

        $siteUrl = rtrim($_ENV['SITE_URL'] ?? 'http://localhost', '/');
        $link = $siteUrl . '/set_password.php?token=' . urlencode($token);

        $mail->Subject = '您的销售账号邀请 - Smiles and Sunshine Toys';
        $mail->isHTML(true);
        $mail->Body =
            '<p>您好 ' . htmlspecialchars($toName) . '，</p>' .
            '<p>管理员已为您创建销售员工账号，员工编号：<strong>'
                . htmlspecialchars($employeeId) . '</strong>。</p>' .
            '<p>请点击下方链接设置您的登录密码（24 小时内有效）：</p>' .
            '<p><a href="' . htmlspecialchars($link)
                . '" style="display:inline-block;padding:10px 20px;background:#ff6600;color:#fff;text-decoration:none;border-radius:5px;">设置密码并激活账号</a></p>' .
            '<p>如链接已过期，请联系管理员重新发送邀请。</p>' .
            '<p>若您不认识此邀请，请忽略本邮件。</p>';
        $mail->AltBody =
            "销售员工邀请（24小时有效）：\n" .
            "员工编号：$employeeId\n" .
            "设置密码链接：$link";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('[Mail] Invitation send failed: ' . $mail->ErrorInfo);
        return false;
    }
}

/** 统一 SMTP 配置 */
function configure_mailer(PHPMailer $mail): void {
    $port = (int)($_ENV['SMTP_PORT'] ?? 587);

    $mail->isSMTP();
    $mail->Host       = $_ENV['SMTP_HOST'] ?? '';
    $mail->SMTPAuth   = true;
    $mail->Username   = $_ENV['SMTP_USER'] ?? '';
    $mail->Password   = $_ENV['SMTP_PASS'] ?? '';
    $mail->Port       = $port;
    $mail->SMTPSecure = ($port === 465)
        ? PHPMailer::ENCRYPTION_SMTPS
        : PHPMailer::ENCRYPTION_STARTTLS;
    $mail->CharSet    = 'UTF-8';
    $mail->Timeout    = 15;

    $mail->setFrom(
        $_ENV['SMTP_FROM'] ?? 'noreply@localhost',
        'Smiles and Sunshine Toys'
    );
}
