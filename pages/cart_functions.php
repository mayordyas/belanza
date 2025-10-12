<?php
// cart_functions.php - Functions to handle cart operations
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

function getCartItems($pdo) {
    if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
        return [];
    }
    
    $cart_items = [];
    $total_items = 0;
    $subtotal = 0;
    
    foreach ($_SESSION['cart'] as $product_id => $quantity) {
        // Get product details
        $stmt = $pdo->prepare("SELECT id, name, price, image, stock FROM products WHERE id = ? AND status = 'active'");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();
        
        if ($product) {
            $item_subtotal = $product['price'] * $quantity;
            $cart_items[] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'price' => $product['price'],
                'image' => $product['image'],
                'stock' => $product['stock'],
                'quantity' => $quantity,
                'subtotal' => $item_subtotal
            ];
            
            $total_items += $quantity;
            $subtotal += $item_subtotal;
        }
    }
    
    return [
        'items' => $cart_items,
        'total_items' => $total_items,
        'subtotal' => $subtotal
    ];
}

function addToCart($product_id, $quantity = 1) {
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id] += $quantity;
    } else {
        $_SESSION['cart'][$product_id] = $quantity;
    }
}

function removeFromCart($product_id) {
    if (isset($_SESSION['cart'][$product_id])) {
        unset($_SESSION['cart'][$product_id]);
    }
}

function updateCartQuantity($product_id, $quantity) {
    if ($quantity <= 0) {
        removeFromCart($product_id);
    } else {
        $_SESSION['cart'][$product_id] = $quantity;
    }
}

function clearCart() {
    unset($_SESSION['cart']);
}

function getCartCount() {
    if (!isset($_SESSION['cart'])) {
        return 0;
    }
    
    return array_sum($_SESSION['cart']);
}
?>