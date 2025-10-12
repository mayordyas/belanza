<?php
session_start();
header('Content-Type: application/json');

require_once '../config/database.php';
require_once '../config/ensure_notifications.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    $limit = isset($_GET['limit']) ? max(1, (int)$_GET['limit']) : 10;
    $stmt = $pdo->prepare("SELECT id, title, message, link, is_read, created_at
                           FROM notifications
                           WHERE user_id = ?
                           ORDER BY created_at DESC
                           LIMIT ?");
    $stmt->bindValue(1, $user_id, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->execute();
    $notifs = $stmt->fetchAll();

    $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $count_stmt->execute([$user_id]);
    $unread = (int)$count_stmt->fetchColumn();

    echo json_encode(['success' => true, 'notifications' => $notifs, 'unread' => $unread]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error fetching notifications']);
}
?>


