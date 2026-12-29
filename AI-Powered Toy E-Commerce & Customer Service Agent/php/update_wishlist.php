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

$customerId    = (int)$_SESSION['user_id'];
$wishlistId    = (int)($_POST['wishlistId'] ?? 0);
$quantity      = (int)($_POST['quantity'] ?? 0);
$customDetails = trim($_POST['customDetails'] ?? '');

if ($wishlistId <= 0 || $quantity < 1 || $quantity > 99) {
    echo json_encode(['success' => false, 'message' => 'Invalid quantity']); exit();
}
if (mb_strlen($customDetails) > 500) {
    echo json_encode(['success' => false, 'message' => 'Custom details too long (max 500 chars)']); exit();
}

try {
    $stmt = $pdo->prepare("SELECT id FROM wishlist WHERE id = ? AND customer_id = ?");
    $stmt->execute([$wishlistId, $customerId]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Wishlist item not found']); exit();
    }

    $stmt = $pdo->prepare("UPDATE wishlist SET quantity = ?, custom_details = ? WHERE id = ?");
    $stmt->execute([$quantity, $customDetails, $wishlistId]);
    echo json_encode(['success' => true, 'message' => 'Wishlist updated']);
} catch (PDOException $e) {
    error_log('[Wishlist update] ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to update wishlist']);
}