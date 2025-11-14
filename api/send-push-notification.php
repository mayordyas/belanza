<?php
session_start();
header('Content-Type: application/json');

include '../config/database.php';

// Function untuk mengirim push notification (simplified version)
function sendPushNotification($endpoint, $payload, $p256dh_key = null, $auth_key = null) {
    // Untuk testing, kita simulasikan pengiriman berhasil
    // Dalam implementasi nyata, gunakan library web-push-php dengan VAPID keys
    
    // Simulasi delay pengiriman
    usleep(500000); // 0.5 detik
    
    // Return success untuk testing
    return [
        'success' => true,
        'http_code' => 200,
        'response' => 'Simulated push notification sent'
    ];
}

// Function untuk mengirim notifikasi ke semua admin
function sendNotificationToAdmins($pdo, $title, $body, $url = null, $orderId = null) {
    try {
        // Ambil semua subscription admin
        $stmt = $pdo->prepare("
            SELECT ps.endpoint, ps.p256dh_key, ps.auth_key, u.username 
            FROM push_subscriptions ps 
            JOIN users u ON ps.user_id = u.id 
            WHERE ps.user_role = 'admin'
        ");
        $stmt->execute();
        $subscriptions = $stmt->fetchAll();

        $results = [];
        $payload = json_encode([
            'title' => $title,
            'body' => $body,
            'url' => $url,
            'orderId' => $orderId,
            'timestamp' => time()
        ]);

        foreach ($subscriptions as $subscription) {
            $result = sendPushNotification(
                $subscription['endpoint'],
                $payload,
                $subscription['p256dh_key'],
                $subscription['auth_key']
            );
            
            $results[] = [
                'username' => $subscription['username'],
                'success' => $result['success'],
                'http_code' => $result['http_code']
            ];
        }

        return [
            'success' => true,
            'sent_count' => count($subscriptions),
            'results' => $results
        ];

    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => $e->getMessage()
        ];
    }
}

// Main execution
try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        echo json_encode(['success' => false, 'message' => 'Invalid input']);
        exit;
    }

    $title = $input['title'] ?? 'Belanza Store';
    $body = $input['body'] ?? 'Ada notifikasi baru';
    $url = $input['url'] ?? '/belanza/admin/manage_orders.php';
    $orderId = $input['orderId'] ?? null;

    // Kirim notifikasi ke semua admin
    $result = sendNotificationToAdmins($pdo, $title, $body, $url, $orderId);
    
    echo json_encode($result);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
