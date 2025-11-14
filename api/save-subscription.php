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
    
    if (!$input || !isset($input['subscription'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid input']);
        exit;
    }

    $subscription = $input['subscription'];
    $user_id = $_SESSION['user_id'];
    $user_role = $_SESSION['role'];

    // Pastikan tabel push_subscriptions ada
    $createTableQuery = "
        CREATE TABLE IF NOT EXISTS push_subscriptions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            user_role ENUM('admin', 'customer') NOT NULL,
            endpoint TEXT NOT NULL,
            p256dh_key TEXT,
            auth_key TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_user (user_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ";
    
    $pdo->exec($createTableQuery);

    // Extract subscription data
    $endpoint = $subscription['endpoint'];
    $p256dh_key = isset($subscription['keys']['p256dh']) ? $subscription['keys']['p256dh'] : null;
    $auth_key = isset($subscription['keys']['auth']) ? $subscription['keys']['auth'] : null;

    // Check if subscription already exists for this user
    $stmt = $pdo->prepare("SELECT id FROM push_subscriptions WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $existing = $stmt->fetch();

    if ($existing) {
        // Update existing subscription
        $stmt = $pdo->prepare("
            UPDATE push_subscriptions 
            SET endpoint = ?, p256dh_key = ?, auth_key = ?, user_role = ?, updated_at = NOW()
            WHERE user_id = ?
        ");
        $stmt->execute([$endpoint, $p256dh_key, $auth_key, $user_role, $user_id]);
        $message = 'Subscription updated successfully';
    } else {
        // Insert new subscription
        $stmt = $pdo->prepare("
            INSERT INTO push_subscriptions (user_id, user_role, endpoint, p256dh_key, auth_key) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$user_id, $user_role, $endpoint, $p256dh_key, $auth_key]);
        $message = 'Subscription saved successfully';
    }

    echo json_encode([
        'success' => true, 
        'message' => $message,
        'user_role' => $user_role
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
