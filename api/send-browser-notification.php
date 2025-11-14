<?php
session_start();
header('Content-Type: application/json');

include '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        echo json_encode(['success' => false, 'message' => 'Invalid input']);
        exit;
    }

    $title = $input['title'] ?? 'Belanza Store';
    $body = $input['body'] ?? 'Ada notifikasi baru';
    $orderId = $input['orderId'] ?? null;

    // Untuk implementasi sederhana, kita hanya return success
    // Notifikasi akan ditangani oleh JavaScript di browser
    echo json_encode([
        'success' => true,
        'message' => 'Notification data prepared',
        'data' => [
            'title' => $title,
            'body' => $body,
            'orderId' => $orderId,
            'timestamp' => time()
        ]
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
