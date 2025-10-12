<?php
session_start();
header('Content-Type: application/json');

include '../config/database.php';
include_once '../config/ensure_qris_columns.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$order_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid order id']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, user_id, payment_method, payment_status, qris_expired_at FROM orders WHERE id = ? AND user_id = ?");
    $stmt->execute([$order_id, $_SESSION['user_id']]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'Order not found']);
        exit;
    }

    // If expired time passed and still unpaid, mark expired
    if (
        strtoupper($order['payment_method']) === 'QRIS' &&
        $order['payment_status'] === 'UNPAID' &&
        !empty($order['qris_expired_at']) &&
        strtotime($order['qris_expired_at']) < time()
    ) {
        $upd = $pdo->prepare("UPDATE orders SET payment_status = 'EXPIRED', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $upd->execute([$order_id]);
        $order['payment_status'] = 'EXPIRED';
    }

    echo json_encode([
        'success' => true,
        'payment_status' => $order['payment_status'] ?? 'UNPAID',
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>


