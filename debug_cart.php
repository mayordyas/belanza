<?php
session_start();
include 'config/database.php';
include 'pages/cart_functions.php';

echo "<h2>Debug Cart Session</h2>";
echo "<h3>Raw Session Cart:</h3>";
echo "<pre>";
var_dump($_SESSION['cart'] ?? 'Cart is empty');
echo "</pre>";

if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    echo "<h3>Processed Cart Items:</h3>";
    $cart_data = getCartItems($pdo);
    echo "<pre>";
    var_dump($cart_data);
    echo "</pre>";
}

echo "<h3>Session Info:</h3>";
echo "<pre>";
echo "User ID: " . ($_SESSION['user_id'] ?? 'Not logged in') . "\n";
echo "Session ID: " . session_id() . "\n";
echo "</pre>";
?>
