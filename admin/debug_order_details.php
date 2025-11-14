<?php
session_start();
include '../config/database.php';

echo "<h2>Debug Order Details</h2>";

// Check session
echo "<h3>Session Check:</h3>";
echo "User ID: " . ($_SESSION['user_id'] ?? 'Not set') . "<br>";
echo "Role: " . ($_SESSION['role'] ?? 'Not set') . "<br>";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    echo "<p style='color: red;'>❌ Not logged in as admin!</p>";
    echo "<a href='../auth/login.php'>Login as admin</a>";
    exit;
}

// Check database connection
echo "<h3>Database Check:</h3>";
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM orders");
    $order_count = $stmt->fetchColumn();
    echo "✅ Database connected. Total orders: $order_count<br>";
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
    exit;
}

// Check if size column exists
echo "<h3>Table Structure Check:</h3>";
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM order_items LIKE 'size'");
    $has_size_column = $stmt->rowCount() > 0;
    echo "Size column exists: " . ($has_size_column ? "✅ Yes" : "❌ No") . "<br>";
    
    // Show all columns
    $stmt = $pdo->query("SHOW COLUMNS FROM order_items");
    $columns = $stmt->fetchAll();
    echo "Order items columns: ";
    foreach ($columns as $col) {
        echo $col['Field'] . " ";
    }
    echo "<br>";
} catch (Exception $e) {
    echo "❌ Error checking table: " . $e->getMessage() . "<br>";
}

// Get sample order
echo "<h3>Sample Order Test:</h3>";
try {
    $stmt = $pdo->query("SELECT id FROM orders LIMIT 1");
    $sample_order = $stmt->fetch();
    
    if ($sample_order) {
        $order_id = $sample_order['id'];
        echo "Testing with order ID: $order_id<br>";
        
        // Test the actual get_order_details logic
        $stmt = $pdo->prepare("
            SELECT o.*, u.full_name, u.email, u.phone 
            FROM orders o 
            JOIN users u ON o.user_id = u.id 
            WHERE o.id = ?
        ");
        $stmt->execute([$order_id]);
        $order = $stmt->fetch();
        
        if ($order) {
            echo "✅ Order found: " . $order['id'] . "<br>";
            
            // Test order items query
            $stmt = $pdo->query("SHOW COLUMNS FROM order_items LIKE 'size'");
            $has_size_column = $stmt->rowCount() > 0;
            
            if ($has_size_column) {
                $stmt = $pdo->prepare("
                    SELECT oi.*, p.name as product_name, p.image, p.price as original_price
                    FROM order_items oi 
                    JOIN products p ON oi.product_id = p.id 
                    WHERE oi.order_id = ?
                ");
            } else {
                $stmt = $pdo->prepare("
                    SELECT oi.*, p.name as product_name, p.image, p.price as original_price, NULL as size
                    FROM order_items oi 
                    JOIN products p ON oi.product_id = p.id 
                    WHERE oi.order_id = ?
                ");
            }
            
            $stmt->execute([$order_id]);
            $order_items = $stmt->fetchAll();
            
            echo "✅ Order items found: " . count($order_items) . "<br>";
            
            if (!empty($order_items)) {
                echo "<h4>Sample Item:</h4>";
                $item = $order_items[0];
                echo "Product: " . $item['product_name'] . "<br>";
                echo "Size: " . ($item['size'] ?? 'NULL') . "<br>";
                echo "Quantity: " . $item['quantity'] . "<br>";
            }
            
        } else {
            echo "❌ Order not found<br>";
        }
        
    } else {
        echo "❌ No orders in database<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Error testing order: " . $e->getMessage() . "<br>";
}

echo "<br><a href='manage_orders.php'>Back to Manage Orders</a>";
?>
