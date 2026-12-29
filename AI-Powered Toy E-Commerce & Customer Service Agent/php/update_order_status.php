<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db_connection.php';
require_once __DIR__ . '/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']); exit();
}
if (empty($_SESSION['user_id']) || $_SESSION['user_type'] !== 'sales') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit();
}
csrf_verify_or_abort();

$salesId = (int)$_SESSION['user_id'];

// 复核销售员账号仍在激活状态（防管理员刚停用但 session 仍有效）
$stmt = $pdo->prepare("SELECT is_active FROM salespersons WHERE id = ?");
$stmt->execute([$salesId]);
if (!$stmt->fetchColumn()) {
    echo json_encode(['success' => false, 'message' => 'Account deactivated']); exit();
}

$orderId = (int)($_POST['orderId'] ?? 0);
$status  = $_POST['status'] ?? '';
$estimated = $_POST['estimatedDelivery'] ?? '';

$allowed = ['pending', 'confirmed', 'shipped', 'delivered'];
if ($orderId <= 0 || !in_array($status, $allowed, true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']); exit();
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $estimated)) {
    echo json_encode(['success' => false, 'message' => 'Invalid delivery date']); exit();
}

try {
    $stmt = $pdo->prepare("UPDATE orders SET status = ?, estimated_delivery = ? WHERE id = ?");
    $stmt->execute([$status, $estimated, $orderId]);
    if ($stmt->rowCount() === 0) {
        echo json_encode(['success' => false, 'message' => 'Order not found or no change']); exit();
    }
    echo json_encode(['success' => true, 'message' => 'Order updated']);
} catch (PDOException $e) {
    error_log('[Order update] ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Update failed']);
}