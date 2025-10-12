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

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get product ID from POST data
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

// Basic validation
if (!$product_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
    exit;
}

try {
    // Get product info before removing for response
    $stmt = $pdo->prepare("SELECT name, image FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    // Use the removeFromCart function from cart_functions.php
    $result = removeFromCart($product_id);
    
    if ($result['success']) {
        // Get updated cart data
        $cart_count = getCartCount();
        $cart_data = getCartItems($pdo);
        
        // Get proper image URL
        $image_url = '';
        if ($product && $product['image']) {
            $image_url = getProductImageUrl($product['image'], $product['name']);
        }
        
        echo json_encode([
            'success' => true,
            'message' => $result['message'],
            'cart_count' => $cart_count,
            'product_name' => $product['name'] ?? 'Unknown Product',
            'product_image' => $image_url,
            'cart_data' => [
                'subtotal' => $cart_data['subtotal'],
                'subtotal_formatted' => 'Rp ' . number_format($cart_data['subtotal'], 0, ',', '.'),
                'total_items' => $cart_data['total_items'],
                'is_empty' => empty($cart_data['items'])
            ]
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => $result['message']
        ]);
    }
    
} catch (PDOException $e) {
    // Log database errors
    error_log("Database error in remove_from_cart.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
} catch (Exception $e) {
    // Log general errors
    error_log("General error in remove_from_cart.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while removing product from cart'
    ]);
}
?>