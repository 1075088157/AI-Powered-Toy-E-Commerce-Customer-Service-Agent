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
$paymentMethod = $_POST['paymentMethod'] ?? '';

$allowed = ['credit_card', 'debit_card', 'paypal', 'bank_transfer'];
if (!in_array($paymentMethod, $allowed, true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid payment method']); exit();
}

try {
    $pdo->beginTransaction();

    // 行锁读取，防并发超卖
    $stmt = $pdo->prepare("
        SELECT w.toy_id, w.quantity, w.custom_details, t.stock
        FROM wishlist w
        JOIN toys t ON w.toy_id = t.id
        WHERE w.id = ? AND w.customer_id = ?
        FOR UPDATE
    ");
    $stmt->execute([$wishlistId, $customerId]);
    $item = $stmt->fetch();

    if (!$item) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Wishlist item not found']); exit();
    }

    if ((int)$item['stock'] < (int)$item['quantity']) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Insufficient stock']); exit();
    }

    // 乐观锁扣减
    $stmt = $pdo->prepare("UPDATE toys SET stock = stock - ? WHERE id = ? AND stock >= ?");
    $stmt->execute([$item['quantity'], $item['toy_id'], $item['quantity']]);
    if ($stmt->rowCount() === 0) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Insufficient stock']); exit();
    }

    $estimated = date('Y-m-d', strtotime('+7 days'));

    $stmt = $pdo->prepare("
        INSERT INTO orders
            (customer_id, toy_id, quantity, custom_details, payment_method, estimated_delivery)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $customerId, $item['toy_id'], $item['quantity'],
        $item['custom_details'], $paymentMethod, $estimated
    ]);

    $stmt = $pdo->prepare("DELETE FROM wishlist WHERE id = ?");
    $stmt->execute([$wishlistId]);

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Order submitted successfully']);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[Order] ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Order failed, please try again later']);
}