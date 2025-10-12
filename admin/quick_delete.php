<?php
session_start();
include '../config/database.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    $_SESSION['error_message'] = 'Akses ditolak!';
    header('Location: ../auth/login.php');
    exit;
}

// Check if product ID is provided
if (!isset($_GET['id']) || empty($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error_message'] = 'ID produk tidak valid!';
    header('Location: manage_products.php');
    exit;
}

$product_id = (int)$_GET['id'];

try {
    // Start transaction
    $pdo->beginTransaction();
    
    // Get product data first
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        $_SESSION['error_message'] = 'Produk tidak ditemukan!';
        header('Location: manage_products.php');
        exit;
    }
    
    // Check if product is in any orders
    $stmt = $pdo->prepare("SELECT COUNT(*) as order_count FROM order_items WHERE product_id = ?");
    $stmt->execute([$product_id]);
    $order_count = $stmt->fetch(PDO::FETCH_ASSOC)['order_count'];
    
    if ($order_count > 0) {
        // Don't delete, just deactivate
        $stmt = $pdo->prepare("UPDATE products SET status = 'inactive', updated_at = NOW() WHERE id = ?");
        if ($stmt->execute([$product_id])) {
            $pdo->commit();
            $_SESSION['success_message'] = "Produk '{$product['name']}' berhasil dinonaktifkan karena terdapat dalam $order_count pesanan!";
        } else {
            $pdo->rollback();
            $_SESSION['error_message'] = "Gagal menonaktifkan produk '{$product['name']}'!";
        }
    } else {
        // Safe to delete - remove from cart first if exists
        $stmt = $pdo->prepare("DELETE FROM cart WHERE product_id = ?");
        $stmt->execute([$product_id]);
        
        // Get image to delete
        $image_to_delete = $product['image'];
        
        // Delete product
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        if ($stmt->execute([$product_id])) {
            // Delete image file if exists
            if (!empty($image_to_delete)) {
                $image_paths = [
                    '../uploads/products/' . basename($image_to_delete),
                    '../' . ltrim($image_to_delete, './'),
                    $image_to_delete
                ];
                
                foreach ($image_paths as $image_path) {
                    if (file_exists($image_path) && is_file($image_path)) {
                        unlink($image_path);
                        break;
                    }
                }
            }
            
            $pdo->commit();
            $_SESSION['success_message'] = "Produk '{$product['name']}' berhasil dihapus!";
        } else {
            $pdo->rollback();
            $_SESSION['error_message'] = "Gagal menghapus produk '{$product['name']}'!";
        }
    }
    
} catch(PDOException $e) {
    $pdo->rollback();
    $_SESSION['error_message'] = "Terjadi kesalahan: " . $e->getMessage();
}

// Redirect back to manage products
header('Location: manage_products.php');
exit;
?>