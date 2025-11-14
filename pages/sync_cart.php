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

try {
    // Handle JSON input for cart sync from localStorage
    $input = json_decode(file_get_contents('php://input'), true);
    if ($input && isset($input['cart'])) {
        // Sync cart from localStorage to PHP session
        $_SESSION['cart'] = [];
        foreach ($input['cart'] as $item) {
            if (isset($item['id']) && isset($item['quantity']) && $item['quantity'] > 0) {
                $_SESSION['cart'][$item['id']] = $item['quantity'];
            }
        }
        echo json_encode(['success' => true, 'message' => 'Cart synced successfully']);
        exit;
    }
    
    // Handle form data for individual cart operations
    $action = $_POST['action'] ?? '';
    
    // Handle clear cart action separately (doesn't need product_id)
    if ($action === 'clear') {
        clearCart();
        echo json_encode(['success' => true, 'message' => 'Cart cleared successfully']);
        exit;
    }
    
    $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 0;
    
    if (!$product_id) {
        echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
        exit;
    }
    
    // Verify product exists and is active
    $stmt = $pdo->prepare("SELECT id, name, price, stock FROM products WHERE id = ? AND status = 'active'");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        exit;
    }
    
    switch ($action) {
        case 'update':
            if ($quantity <= 0) {
                removeFromCart($product_id);
                echo json_encode(['success' => true, 'message' => 'Item removed from cart']);
            } else {
                if ($quantity > $product['stock']) {
                    echo json_encode(['success' => false, 'message' => 'Not enough stock available']);
                    exit;
                }
                updateCartQuantity($product_id, $quantity);
                echo json_encode(['success' => true, 'message' => 'Cart updated successfully']);
            }
            break;
            
        case 'remove':
            removeFromCart($product_id);
            echo json_encode(['success' => true, 'message' => 'Item removed from cart']);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>