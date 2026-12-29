<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db_connection.php';
require_once __DIR__ . '/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']); exit();
}
if (empty($_SESSION['user_id']) || $_SESSION['user_type'] !== 'customer') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit();
}
csrf_verify_or_abort();

$customerId = (int)$_SESSION['user_id'];
$toyId = (int)($_POST['toyId'] ?? 0);
if ($toyId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid toy']); exit();
}

try {
    $stmt = $pdo->prepare("SELECT id FROM wishlist WHERE customer_id = ? AND toy_id = ?");
    $stmt->execute([$customerId, $toyId]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'This toy is already in your wishlist']); exit();
    }

    // 校验玩具存在
    $stmt = $pdo->prepare("SELECT id FROM toys WHERE id = ?");
    $stmt->execute([$toyId]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Toy not found']); exit();
    }

    $stmt = $pdo->prepare("INSERT INTO wishlist (customer_id, toy_id) VALUES (?, ?)");
    $stmt->execute([$customerId, $toyId]);
    echo json_encode(['success' => true, 'message' => 'Added to wishlist']);
} catch (PDOException $e) {
    error_log('[Wishlist] ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to add to wishlist']);
}