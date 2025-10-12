<?php
session_start();
$page_title = 'Keranjang Belanja - Toko Online';
include '../config/database.php';

// Redirect if not logged in or not customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
    header('Location: ../auth/login.php');
    exit;
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container mt-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="h3">
                <i class="fas fa-shopping-cart me-2"></i>Keranjang Belanja
            </h1>
            <p class="text-muted">Kelola produk yang akan Anda beli</p>
        </div>
    </div>

    <!-- Cart Content -->
    <div class="row">
        <div class="col-lg-8">
            <!-- Cart Items -->
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-list me-2"></i>Item dalam Keranjang</h5>
                </div>
                <div class="card-body p-0">
                    <div id="cart-items">
                        <!-- Cart items will be loaded here via JavaScript -->
                        <div class="text-center py-5" id="empty-cart">
                            <i class="fas fa-shopping-cart fa-5x text-muted mb-3"></i>
                            <h4 class="text-muted">Keranjang Anda Kosong</h4>
                            <p class="text-muted">Mulai berbelanja untuk menambahkan produk ke keranjang</p>
                            <a href="products.php" class="btn btn-primary">
                                <i class="fas fa-shopping-bag me-2"></i>Mulai Belanja
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Continue Shopping Button -->
            <div class="mt-3">
                <a href="products.php" class="btn btn-outline-primary">
                    <i class="fas fa-arrow-left me-2"></i>Lanjut Belanja
                </a>
                <button class="btn btn-outline-danger ms-2" onclick="clearCart()" id="clear-cart-btn" style="display: none;">
                    <i class="fas fa-trash me-2"></i>Kosongkan Keranjang
                </button>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Order Summary -->
            <div class="card sticky-top" style="top: 20px;">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fas fa-calculator me-2"></i>Ringkasan Pesanan</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal:</span>
                        <span id="subtotal">Rp 0</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Ongkos Kirim:</span>
                        <span id="shipping">Rp 15.000</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Pajak (10%):</span>
                        <span id="tax">Rp 0</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between mb-3">
                        <strong>Total:</strong>
                        <strong id="total" class="text-success">Rp 0</strong>
                    </div>

                    <!-- Shipping Options -->
                    <div class="mb-3">
                        <label class="form-label fw-bold">Pilih Pengiriman:</label>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="shipping" id="regular" value="15000" checked onchange="updateShipping()">
                            <label class="form-check-label" for="regular">
                                <div class="d-flex justify-content-between w-100">
                                    <span>Reguler (3-5 hari)</span>
                                    <span>Rp 15.000</span>
                                </div>
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="shipping" id="express" value="25000" onchange="updateShipping()">
                            <label class="form-check-label" for="express">
                                <div class="d-flex justify-content-between w-100">
                                    <span>Express (1-2 hari)</span>
                                    <span>Rp 25.000</span>
                                </div>
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="shipping" id="same-day" value="50000" onchange="updateShipping()">
                            <label class="form-check-label" for="same-day">
                                <div class="d-flex justify-content-between w-100">
                                    <span>Same Day</span>
                                    <span>Rp 50.000</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Promo Code -->
                    <div class="mb-3">
                        <label for="promo-code" class="form-label fw-bold">Kode Promo:</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="promo-code" placeholder="Masukkan kode promo">
                            <button class="btn btn-outline-primary" type="button" onclick="applyPromo()">
                                <i class="fas fa-check"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Checkout Button -->
                    <button class="btn btn-success w-100 btn-lg" id="checkout-btn" onclick="proceedToCheckout()" disabled>
                        <i class="fas fa-credit-card me-2"></i>Checkout
                    </button>

                    <!-- Payment Methods Info -->
                    <div class="mt-3 text-center">
                        <small class="text-muted">Metode Pembayaran:</small>
                        <div class="mt-2">
                            <i class="fab fa-cc-visa fa-2x text-muted me-2"></i>
                            <i class="fab fa-cc-mastercard fa-2x text-muted me-2"></i>
                            <i class="fas fa-university fa-2x text-muted me-2"></i>
                            <i class="fas fa-mobile-alt fa-2x text-muted"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Security Info -->
            <div class="card mt-3">
                <div class="card-body text-center">
                    <i class="fas fa-shield-alt fa-2x text-success mb-2"></i>
                    <h6 class="fw-bold">Belanja Aman</h6>
                    <small class="text-muted">Transaksi Anda dilindungi dengan enkripsi SSL 256-bit</small>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.cart-item {
    border-bottom: 1px solid #eee;
    padding: 20px;
    transition: background-color 0.3s ease;
}

.cart-item:hover {
    background-color: #f8f9fa;
}

.cart-item:last-child {
    border-bottom: none;
}

.quantity-controls {
    display: flex;
    align-items: center;
    gap: 10px;
}

.quantity-btn {
    width: 35px;
    height: 35px;
    border-radius: 50%;
    border: 1px solid #ddd;
    background: white;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
}

.quantity-btn:hover {
    background-color: #007bff;
    color: white;
    border-color: #007bff;
}

.quantity-input {
    width: 60px;
    text-align: center;
    border: 1px solid #ddd;
    border-radius: 5px;
    padding: 5px;
}

.product-image {
    width: 80px;
    height: 80px;
    object-fit: cover;
    border-radius: 8px;
}

.sticky-top {
    z-index: 1020;
}
</style>

<script>
let cart = [];
let shippingCost = 15000;
let promoDiscount = 0;

// Initialize cart on page load
document.addEventListener('DOMContentLoaded', function() {
    loadCartItemsFromServer();
    updateOrderSummary();
});

function loadCartItemsFromServer() {
    fetch('get_cart_data.php')
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Convert server data to client format
            cart = (data.cart_items || []).map(item => ({
                id: item.id,
                name: item.name,
                price: parseFloat(item.price),
                quantity: parseInt(item.quantity),
                subtotal: parseFloat(item.subtotal),
                image: item.image
            }));
            loadCartItems();
        } else {
            console.error('Error loading cart:', data.message);
            cart = [];
            loadCartItems();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        cart = [];
        loadCartItems();
    });
}

function loadCartItems() {
    const cartItemsContainer = document.getElementById('cart-items');
    const emptyCart = document.getElementById('empty-cart');
    const clearCartBtn = document.getElementById('clear-cart-btn');
    
    if (cart.length === 0) {
        emptyCart.style.display = 'block';
        clearCartBtn.style.display = 'none';
        document.getElementById('checkout-btn').disabled = true;
        return;
    }
    
    emptyCart.style.display = 'none';
    clearCartBtn.style.display = 'inline-block';
    document.getElementById('checkout-btn').disabled = false;
    
    let cartHTML = '';
    cart.forEach((item, index) => {
        const resolvedImage = (function() {
            if (!item.image) return null;
            // If server already returns full relative path like 'uploads/...'
            if (typeof item.image === 'string' && item.image.indexOf('uploads/') === 0) {
                return '../' + item.image;
            }
            // If server returns only filename
            return '../uploads/products/' + item.image;
        })();

        cartHTML += `
            <div class="cart-item">
                <div class="row align-items-center">
                    <div class="col-md-2">
                        <img src="${resolvedImage || ('https://via.placeholder.com/100x100/f8f9fa/6c757d?text=' + encodeURIComponent(item.name))}" 
                             alt="${item.name}" class="product-image" onerror="this.onerror=null;this.src='https://via.placeholder.com/100x100/f8f9fa/6c757d?text=' + encodeURIComponent('${item.name}');">
                    </div>
                    <div class="col-md-4">
                        <h6 class="mb-1">${item.name}</h6>
                        <small class="text-muted">SKU: PRD${item.id.toString().padStart(3, '0')}</small>
                    </div>
                    <div class="col-md-2">
                        <strong class="text-primary">Rp ${number_format(item.price)}</strong>
                    </div>
                    <div class="col-md-3">
                        <div class="quantity-controls">
                            <button class="quantity-btn" onclick="updateQuantity(${index}, ${item.quantity - 1})">
                                <i class="fas fa-minus"></i>
                            </button>
                            <input type="number" class="quantity-input" value="${item.quantity}" 
                                   onchange="updateQuantity(${index}, this.value)" min="1">
                            <button class="quantity-btn" onclick="updateQuantity(${index}, ${item.quantity + 1})">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-1">
                        <button class="btn btn-sm btn-outline-danger" onclick="removeFromCart(${index})" 
                                title="Hapus item">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
    });
    
    cartItemsContainer.innerHTML = cartHTML;
}

function updateQuantity(index, newQuantity) {
    newQuantity = parseInt(newQuantity);
    if (newQuantity < 1) {
        removeFromCart(index);
        return;
    }
    
    const productId = cart[index].id;
    
    // Update quantity on server
    fetch('sync_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=update&product_id=${productId}&quantity=${newQuantity}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Reload cart from server to get updated data
            loadCartItemsFromServer();
            updateOrderSummary();
            updateCartCount();
        } else {
            showNotification('Gagal mengupdate jumlah item', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Terjadi kesalahan saat mengupdate jumlah item', 'error');
    });
}

function removeFromCart(index) {
    if (confirm('Apakah Anda yakin ingin menghapus item ini dari keranjang?')) {
        const productId = cart[index].id;
        
        // Remove from server
        fetch('sync_cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=remove&product_id=${productId}`
        })
        .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Reload cart from server to get updated data
            loadCartItemsFromServer();
            updateOrderSummary();
            updateCartCount();
            showNotification('Item berhasil dihapus dari keranjang', 'success');
        } else {
            showNotification('Gagal menghapus item dari keranjang', 'error');
        }
    })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Terjadi kesalahan saat menghapus item', 'error');
        });
    }
}

function clearCart() {
    if (confirm('Apakah Anda yakin ingin mengosongkan keranjang?')) {
        // Clear cart on server
        fetch('sync_cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=clear'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Reload cart from server to get updated data
                loadCartItemsFromServer();
                updateOrderSummary();
                updateCartCount();
                showNotification('Keranjang berhasil dikosongkan', 'success');
            } else {
                showNotification('Gagal mengosongkan keranjang', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Terjadi kesalahan saat mengosongkan keranjang', 'error');
        });
    }
}

function updateOrderSummary() {
    const subtotal = cart.reduce((total, item) => total + (item.price * item.quantity), 0);
    const tax = subtotal * 0.1;
    const total = subtotal + shippingCost + tax - promoDiscount;
    
    document.getElementById('subtotal').textContent = 'Rp ' + number_format(subtotal);
    document.getElementById('tax').textContent = 'Rp ' + number_format(tax);
    document.getElementById('total').textContent = 'Rp ' + number_format(total);
}

function updateShipping() {
    const selectedShipping = document.querySelector('input[name="shipping"]:checked');
    shippingCost = parseInt(selectedShipping.value);
    document.getElementById('shipping').textContent = 'Rp ' + number_format(shippingCost);
    updateOrderSummary();
}

function applyPromo() {
    const promoCode = document.getElementById('promo-code').value.trim().toUpperCase();
    const validPromos = {
        'DISKON10': 0.1,
        'WELCOME': 0.15,
        'NEWUSER': 0.2
    };
    
    if (validPromos[promoCode]) {
        const subtotal = cart.reduce((total, item) => total + (item.price * item.quantity), 0);
        promoDiscount = subtotal * validPromos[promoCode];
        updateOrderSummary();
        showNotification(`Kode promo ${promoCode} berhasil digunakan! Diskon ${(validPromos[promoCode] * 100)}%`, 'success');
        document.getElementById('promo-code').disabled = true;
    } else {
        showNotification('Kode promo tidak valid', 'error');
    }
}

function proceedToCheckout() {
    if (cart.length === 0) {
        showNotification('Keranjang Anda kosong', 'error');
        return;
    }
    
    // Store checkout data in sessionStorage
    const checkoutData = {
        items: cart,
        shipping: shippingCost,
        promoDiscount: promoDiscount,
        shippingMethod: document.querySelector('input[name="shipping"]:checked').nextElementSibling.textContent.split('(')[0].trim()
    };
    
    sessionStorage.setItem('checkoutData', JSON.stringify(checkoutData));
    window.location.href = 'checkout.php';
}

function number_format(number) {
    return new Intl.NumberFormat('id-ID').format(number);
}

function showNotification(message, type = 'success') {
    const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
    const notification = document.createElement('div');
    notification.className = `alert ${alertClass} position-fixed`;
    notification.style.top = '20px';
    notification.style.right = '20px';
    notification.style.zIndex = '9999';
    notification.style.minWidth = '300px';
    notification.innerHTML = `
        <div class="d-flex align-items-center">
            <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'} me-2"></i>
            ${message}
        </div>
    `;
    
    document.body.appendChild(notification);
    setTimeout(() => notification.remove(), 3000);
}

// Update cart count in navbar
function updateCartCount() {
    const count = cart.reduce((total, item) => total + item.quantity, 0);
    const cartCountElement = document.getElementById('cart-count');
    if (cartCountElement) {
        cartCountElement.textContent = count;
        if (count > 0) {
            cartCountElement.style.display = 'inline-block';
        } else {
            cartCountElement.style.display = 'none';
        }
    }
}
</script>

<?php include '../includes/footer.php'; ?>
