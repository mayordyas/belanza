<?php
session_start();

// Disable HTML error output and capture errors
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Start output buffering to catch any unexpected output
ob_start();

// Set JSON header first
header('Content-Type: application/json');

include '../config/database.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Akses ditolak']);
    exit;
}

// Get order ID from URL
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$order_id) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'ID pesanan tidak valid']);
    exit;
}

try {
    // Get order details with user information
    $stmt = $pdo->prepare("
        SELECT o.*, u.full_name, u.email, u.phone 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        WHERE o.id = ?
    ");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();
    
    if (!$order) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Pesanan tidak ditemukan']);
        exit;
    }
    
    // Get order items
    $stmt = $pdo->prepare("
        SELECT oi.*, p.name as product_name, p.image, p.price as original_price
        FROM order_items oi 
        JOIN products p ON oi.product_id = p.id 
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $order_items = $stmt->fetchAll();
    
    // Format the response
    $response = [
        'success' => true,
        'order' => [
            'id' => $order['id'],
            'order_date' => $order['order_date'],
            'status' => $order['status'],
            'payment_method' => $order['payment_method'],
            'total_amount' => $order['total_amount'],
            'shipping_address' => $order['shipping_address'],
            'notes' => $order['notes'] ?? '',
            'created_at' => $order['created_at'],
            'updated_at' => $order['updated_at']
        ],
        'customer' => [
            'full_name' => $order['full_name'],
            'email' => $order['email'],
            'phone' => $order['phone']
        ],
        'items' => []
    ];
    
    // Format order items
    foreach ($order_items as $item) {
        $response['items'][] = [
            'id' => $item['id'],
            'product_name' => $item['product_name'],
            'quantity' => $item['quantity'],
            'price' => $item['price'],
            'original_price' => $item['original_price'],
            'subtotal' => $item['subtotal'],
            'image' => $item['image']
        ];
    }
    
    ob_clean();
    echo json_encode($response);
    
} catch(PDOException $e) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch(Exception $e) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
} catch(Throwable $e) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Fatal error: ' . $e->getMessage()]);
}
?>
