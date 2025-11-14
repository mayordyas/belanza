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
    $user_id = $_SESSION['user_id'];

    // Remove subscription from database
    $stmt = $pdo->prepare("DELETE FROM push_subscriptions WHERE user_id = ?");
    $stmt->execute([$user_id]);

    echo json_encode([
        'success' => true, 
        'message' => 'Subscription removed successfully'
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
