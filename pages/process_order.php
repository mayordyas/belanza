<?php
session_start();
header('Content-Type: application/json');

include '../config/database.php';
// Pastikan kolom-kolom QRIS tersedia
include_once '../config/ensure_qris_columns.php';

// Check if user is logged in and is customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    // Start transaction
    $pdo->beginTransaction();
    
    // Get cart items from session
    if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
        echo json_encode(['success' => false, 'message' => 'Keranjang kosong']);
        exit;
    }
    
    $cart_items = $_SESSION['cart'];
    $user_id = $_SESSION['user_id'];
    
    // Calculate totals
    $subtotal = 0;
    $valid_items = [];
    
    foreach ($cart_items as $product_id => $quantity) {
        // Get product details and check stock
        $stmt = $pdo->prepare("SELECT id, name, price, stock FROM products WHERE id = ? AND status = 'active'");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();
        
        if (!$product) {
            throw new Exception("Produk dengan ID $product_id tidak ditemukan");
        }
        
        if ($product['stock'] < $quantity) {
            throw new Exception("Stok produk {$product['name']} tidak mencukupi");
        }
        
        $item_subtotal = $product['price'] * $quantity;
        $subtotal += $item_subtotal;
        
        $valid_items[] = [
            'product_id' => $product_id,
            'product_name' => $product['name'],
            'quantity' => $quantity,
            'price' => $product['price'],
            'subtotal' => $item_subtotal
        ];
    }
    
    // Calculate shipping cost (fixed for demo, you can make this dynamic)
    $shipping_cost = 15000;
    
    // Calculate COD fee if applicable
    $cod_fee = 0;
    if ($_POST['payment_method'] === 'cod') {
        $cod_fee = 5000;
    }
    
    // Calculate total amount
    $total_amount = $subtotal + $shipping_cost + $cod_fee;
    
    // Prepare shipping address
    $shipping_address = $_POST['address'] . ', ' . $_POST['city'] . ', ' . $_POST['province'] . ' ' . $_POST['postal_code'];
    if (!empty($_POST['notes'])) {
        $shipping_address .= "\nCatatan: " . $_POST['notes'];
    }
    
    // Insert order
    $stmt = $pdo->prepare("
        INSERT INTO orders (user_id, total_amount, status, shipping_address, payment_method, order_date) 
        VALUES (?, ?, 'pending', ?, ?, NOW())
    ");
    
    $stmt->execute([
        $user_id,
        $total_amount,
        $shipping_address,
        strtoupper($_POST['payment_method'])
    ]);
    
    $order_id = $pdo->lastInsertId();

    // If payment method is QRIS, generate QR reference and payload
    $selected_payment_method = strtoupper($_POST['payment_method']);
    if ($selected_payment_method === 'QRIS') {
        // Generate simple reference and payload (for demo). Integrate with real gateway in production.
        $qris_ref = 'QR' . str_pad($order_id, 8, '0', STR_PAD_LEFT) . date('ymdHis');
        $amount_integer = (int) round($total_amount); // for simpler QR content
        $qris_payload = 'ORDER:' . $order_id . '|AMOUNT:' . $amount_integer . '|REF:' . $qris_ref;
        $qris_expired_at = date('Y-m-d H:i:s', time() + 24 * 60 * 60); // 24 jam

        // Update order with QRIS fields
        $upd = $pdo->prepare("UPDATE orders SET payment_status = 'UNPAID', qris_ref = ?, qris_qr = ?, qris_expired_at = ? WHERE id = ?");
        $upd->execute([$qris_ref, $qris_payload, $qris_expired_at, $order_id]);
    }
    
    // Insert order items and update product stock
    foreach ($valid_items as $item) {
        // Insert order item
        $stmt = $pdo->prepare("
            INSERT INTO order_items (order_id, product_id, quantity, price, subtotal) 
            VALUES (?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $order_id,
            $item['product_id'],
            $item['quantity'],
            $item['price'],
            $item['subtotal']
        ]);
        
        // Update product stock
        $stmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
        $stmt->execute([$item['quantity'], $item['product_id']]);
    }
    
    // Update user information if different from current data
    $stmt = $pdo->prepare("
        UPDATE users 
        SET full_name = ?, phone = ?, email = ?, address = ? 
        WHERE id = ?
    ");
    
    $stmt->execute([
        $_POST['full_name'],
        $_POST['phone'],
        $_POST['email'],
        $_POST['address'] . ', ' . $_POST['city'] . ', ' . $_POST['province'] . ' ' . $_POST['postal_code'],
        $user_id
    ]);
    
    // Clear cart from session
    unset($_SESSION['cart']);
    
    // Commit transaction
    $pdo->commit();
    
    // Send success response
    echo json_encode([
        'success' => true,
        'message' => 'Pesanan berhasil dibuat',
        'order_id' => $order_id,
        'total_amount' => $total_amount,
        'payment_method' => strtoupper($_POST['payment_method'])
    ]);
    
} catch (Exception $e) {
    // Rollback transaction on error
    $pdo->rollback();
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>