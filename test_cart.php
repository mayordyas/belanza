<?php
session_start();
include 'config/database.php';
include 'pages/cart_functions.php';

// Simulate login
$_SESSION['user_id'] = 6; // Test user ID

echo "<h2>Test Add to Cart</h2>";

// Clear cart first
clearCart();
echo "Cart cleared.<br>";

// Add a product to cart
$product_id = 1; // Test product ID
$quantity = 2;

echo "Adding product $product_id with quantity $quantity to cart...<br>";
addToCart($product_id, $quantity);

echo "<h3>Cart after adding:</h3>";
echo "<pre>";
var_dump($_SESSION['cart']);
echo "</pre>";

// Get cart items
$cart_data = getCartItems($pdo);
echo "<h3>Processed cart data:</h3>";
echo "<pre>";
var_dump($cart_data);
echo "</pre>";

// Test cart count
$count = getCartCount();
echo "<h3>Cart count: $count</h3>";
?>

<a href="pages/cart.php">Go to Cart Page</a>
