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
    // Delete all notifications for this admin
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    
    $deleted_count = $stmt->rowCount();
    
    echo json_encode([
        'success' => true,
        'message' => "Berhasil menghapus $deleted_count notifikasi"
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
