<?php
session_start();
header('Content-Type: application/json');

include '../config/database.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $title = $input['title'] ?? 'Test Notification';
    $message = $input['message'] ?? 'Test notification created at ' . date('Y-m-d H:i:s');
    
    // Insert test notification
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, title, message, link, is_read, created_at) 
        VALUES (?, ?, ?, ?, 0, NOW())
    ");
    
    $stmt->execute([
        $_SESSION['user_id'],
        $title,
        $message,
        '/belanza/admin/manage_orders.php'
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Test notification berhasil dibuat'
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
