<?php
// Script untuk menambahkan kolom promo code ke tabel orders
include 'config/database.php';

try {
    // Check if columns already exist
    $stmt = $pdo->query("SHOW COLUMNS FROM orders LIKE 'promo_code'");
    $promo_code_exists = $stmt->rowCount() > 0;
    
    $stmt = $pdo->query("SHOW COLUMNS FROM orders LIKE 'promo_discount'");
    $promo_discount_exists = $stmt->rowCount() > 0;
    
    // Add promo_code column if not exists
    if (!$promo_code_exists) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN promo_code VARCHAR(50) NULL AFTER payment_method");
        echo "✓ Kolom 'promo_code' berhasil ditambahkan ke tabel orders<br>";
    } else {
        echo "✓ Kolom 'promo_code' sudah ada<br>";
    }
    
    // Add promo_discount column if not exists
    if (!$promo_discount_exists) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN promo_discount DECIMAL(10,2) DEFAULT 0 AFTER promo_code");
        echo "✓ Kolom 'promo_discount' berhasil ditambahkan ke tabel orders<br>";
    } else {
        echo "✓ Kolom 'promo_discount' sudah ada<br>";
    }
    
    echo "<br><strong style='color: green;'>Semua kolom promo berhasil ditambahkan!</strong>";
    echo "<br><br><a href='pages/checkout.php'>Kembali ke Checkout</a>";
    
} catch(PDOException $e) {
    echo "<strong style='color: red;'>Error: " . $e->getMessage() . "</strong>";
}
?>
