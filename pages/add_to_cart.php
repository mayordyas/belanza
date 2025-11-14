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

// Get product ID and quantity from POST data
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;

if (!$product_id || $quantity <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product ID or quantity']);
    exit;
}


try {
    // Check if product exists and is active
    $stmt = $pdo->prepare("SELECT id, name, price, stock FROM products WHERE id = ? AND status = 'active'");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        exit;
    }
    
    // Check current cart quantity for this product
    $current_cart_qty = 0;
    if (isset($_SESSION['cart'][$product_id])) {
        if (is_array($_SESSION['cart'][$product_id])) {
            $current_cart_qty = $_SESSION['cart'][$product_id]['quantity'];
        } else {
            $current_cart_qty = $_SESSION['cart'][$product_id];
        }
    }
    
    $new_total_qty = $current_cart_qty + $quantity;
    
    // Check if enough stock available
    if ($new_total_qty > $product['stock']) {
        echo json_encode([
            'success' => false, 
            'message' => 'Not enough stock available. Available: ' . $product['stock'] . ', In cart: ' . $current_cart_qty
        ]);
        exit;
    }
    
    // Add to cart
    addToCart($product_id, $quantity);
    
    // Get updated cart count
    $cart_count = getCartCount();
    
    echo json_encode([
        'success' => true,
        'message' => 'Product added to cart successfully',
        'cart_count' => $cart_count,
        'product_name' => $product['name']
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>