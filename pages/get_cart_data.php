<?php
session_start();
header('Content-Type: application/json');

include '../config/database.php';
include 'cart_functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

try {
    // Get cart items using the cart_functions
    $cart_data = getCartItems($pdo);
    
    if (empty($cart_data['items'])) {
        echo json_encode([
            'success' => true, 
            'cart_items' => [],
            'total_items' => 0,
            'subtotal' => 0,
            'subtotal_formatted' => 'Rp 0'
        ]);
        exit;
    }
    
    // Format items for display
    $formatted_items = [];
    foreach ($cart_data['items'] as $item) {
        $formatted_items[] = [
            'id' => $item['id'],
            'name' => $item['name'],
            'price' => $item['price'],
            'quantity' => $item['quantity'],
            'subtotal' => $item['subtotal'],
            'image' => $item['image'],
            'price_formatted' => 'Rp ' . number_format($item['price'], 0, ',', '.'),
            'subtotal_formatted' => 'Rp ' . number_format($item['subtotal'], 0, ',', '.')
        ];
    }
    
    echo json_encode([
        'success' => true,
        'items' => $formatted_items,
        'cart_items' => $formatted_items, // Keep both for compatibility
        'total_items' => $cart_data['total_items'],
        'subtotal' => $cart_data['subtotal'],
        'subtotal_formatted' => 'Rp ' . number_format($cart_data['subtotal'], 0, ',', '.')
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>