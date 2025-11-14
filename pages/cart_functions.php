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
        // Convert old array format to simple quantity if needed
        if (is_array($quantity)) {
            $actual_quantity = $quantity['quantity'];
            // Clean up - convert to simple format
            $_SESSION['cart'][$product_id] = $actual_quantity;
        } else {
            $actual_quantity = $quantity;
        }
        
        // Get product details
        $stmt = $pdo->prepare("SELECT id, name, price, image, stock FROM products WHERE id = ? AND status = 'active'");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();
        
        if ($product) {
            $item_subtotal = $product['price'] * $actual_quantity;
            $cart_items[] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'price' => $product['price'],
                'image' => $product['image'],
                'stock' => $product['stock'],
                'quantity' => $actual_quantity,
                'subtotal' => $item_subtotal
            ];
            
            $total_items += $actual_quantity;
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
        // Convert old array format to simple quantity if needed
        if (is_array($_SESSION['cart'][$product_id])) {
            $current_qty = $_SESSION['cart'][$product_id]['quantity'];
            $_SESSION['cart'][$product_id] = $current_qty + $quantity;
        } else {
            $_SESSION['cart'][$product_id] += $quantity;
        }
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
    
    $total = 0;
    foreach ($_SESSION['cart'] as $quantity) {
        if (is_array($quantity)) {
            $total += $quantity['quantity'];
        } else {
            $total += $quantity;
        }
    }
    
    return $total;
}
?>