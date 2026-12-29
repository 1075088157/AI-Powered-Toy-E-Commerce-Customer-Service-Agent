<?php
// 加载 Composer 自动加载与根目录 .env
$autoload = dirname(__DIR__) . '/vendor/autoload.php';

if (file_exists($autoload)) {
    require_once $autoload;

    if (class_exists('Dotenv\Dotenv')) {
        try {
            $dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
            $dotenv->safeLoad();
        } catch (Throwable $e) {
            error_log('[Dotenv] Load failed: ' . $e->getMessage());
        }
    } else {
        error_log('[Dotenv] Class Dotenv\\Dotenv not found');
    }
} else {
    error_log('[Dotenv] vendor/autoload.php not found: ' . $autoload);
}

// vlucas/phpdotenv v5 默认写入 $_ENV 与 $_SERVER，不写入 getenv()
$host     = $_ENV['DB_HOST']     ?? $_SERVER['DB_HOST']     ?? 'localhost';
$dbname   = $_ENV['DB_NAME']     ?? $_SERVER['DB_NAME']     ?? 'smile_sunshine';
$username = $_ENV['DB_USER']     ?? $_SERVER['DB_USER']     ?? '';
$password = $_ENV['DB_PASSWORD'] ?? $_SERVER['DB_PASSWORD'] ?? '';

if ($username === '') {
    error_log('[DB] DB_USER missing. Check .env file and permissions.');
    http_response_code(500);
    die('服务暂时不可用，请稍后重试。');
}

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    // 生产环境不把堆栈暴露给用户，只写日志
    error_log('[DB] Connection failed: ' . $e->getMessage());
    http_response_code(500);
    die('服务暂时不可用，请稍后重试。');
}
