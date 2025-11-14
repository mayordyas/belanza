<?php
session_start();
$page_title = 'Keranjang Belanja - Toko Online';
include '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
    header('Location: ../auth/login.php');
    exit;
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<style>
/* Navbar Override - Ensure consistent styling */
.modern-navbar {
    background: #ffffff !important;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05) !important;
    padding: 4px 0 !important;
    margin-bottom: 0 !important;
    min-height: auto !important;
    z-index: 1030 !important;
}

.navbar.sticky-top {
    top: 0 !important;
    margin-bottom: 0 !important;
    z-index: 1030 !important;
}

.navbar > .container,
.navbar > .container-fluid {
    padding-top: 0 !important;
    padding-bottom: 0 !important;
}

.navbar-brand {
    display: flex !important;
    align-items: center !important;
    padding: 0 !important;
    margin: 0 !important;
}

.navbar-brand-logo {
    height: 45px !important;
    width: auto !important;
    object-fit: contain !important;
    transition: all 0.3s ease !important;
    display: block !important;
}

.navbar-brand-text {
    color: #2563eb !important;
    font-weight: 700 !important;
    font-size: 1.05rem !important;
    text-transform: uppercase !important;
    letter-spacing: 0.5px !important;
    margin-left: 8px !important;
    line-height: 1 !important;
    display: inline-block !important;
}

.navbar-nav .nav-link {
    color: #6b7280 !important;
    font-weight: 500 !important;
    padding: 10px 20px !important;
    margin: 0 5px !important;
    transition: all 0.3s ease !important;
    text-transform: uppercase !important;
    font-size: 0.85rem !important;
    letter-spacing: 0.5px !important;
}

.navbar-nav .nav-link:hover {
    color: #2563eb !important;
}

.navbar-nav .nav-link.active {
    color: #2563eb !important;
    font-weight: 600 !important;
}

body {
    background: #E9ECEF;
    min-height: 100vh;
    padding-top: 0 !important;
    margin-top: 0 !important;
}

/* Remove any spacing after navbar */
.container-fluid,
.container {
    padding-top: 20px !important;
}

/* First container after navbar should have minimal top spacing */
body > .container:first-of-type,
body > .container-fluid:first-of-type {
    margin-top: 0 !important;
    padding-top: 20px !important;
}

.page-header {
    background: #FFFFFF;
    border-bottom: 2px solid rgba(59, 130, 246, 0.3);
    padding: 30px;
    margin-bottom: 30px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    border-radius: 12px;
}

.page-header h1 {
    color: #2563EB;
    font-weight: 700;
    letter-spacing: 1px;
}

.card {
    background: #FFFFFF;
    border: 1px solid #DEE2E6;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    overflow: hidden;
}

.card-header {
    background: #3B82F6 !important;
    border-bottom: none;
    padding: 20px;
}

.card-header h5 {
    color: #FFFFFF;
    margin: 0;
}

.card-body {
    padding: 20px;
}

.cart-item {
    border-bottom: 1px solid #E9ECEF;
    padding: 20px;
    transition: background-color 0.3s ease;
}

.cart-item:hover {
    background-color: #F8F9FA;
}

.cart-item:last-child {
    border-bottom: none;
}

.product-image {
    width: 100px;
    height: 100px;
    object-fit: cover;
    border-radius: 8px;
    border: 1px solid #DEE2E6;
}

.cart-item h6 {
    color: #212529;
    font-weight: 600;
}

.cart-item .text-primary {
    color: #3B82F6;
    font-weight: 700;
}

.quantity-controls {
    display: flex;
    align-items: center;
    gap: 8px;
}

.quantity-btn {
    width: 35px;
    height: 35px;
    border-radius: 6px;
    border: 1px solid #DEE2E6;
    background: #FFFFFF;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
}

.quantity-btn:hover {
    background-color: #3B82F6;
    color: #FFFFFF;
    border-color: #3B82F6;
}

.quantity-input {
    width: 60px;
    text-align: center;
    border: 1px solid #DEE2E6;
    border-radius: 6px;
    padding: 5px;
    background: #F8F9FA;
}

.quantity-input:focus {
    background: #FFFFFF;
    border-color: #3B82F6;
}

.text-muted {
    color: #6c757d !important;
}

.empty-cart {
    text-align: center;
    padding: 60px 20px;
}

.empty-cart i {
    color: #DEE2E6;
    font-size: 5rem;
    margin-bottom: 20px;
}

.empty-cart h4 {
    color: #6c757d;
    margin-bottom: 10px;
}

.empty-cart p {
    color: #6c757d;
    margin-bottom: 20px;
}

.btn-primary {
    background: #3B82F6;
    border: none;
    font-weight: 600;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.btn-primary:hover {
    background: #2563EB;
    transform: translateY(-2px);
}

.btn-outline-primary {
    color: #3B82F6;
    border: 2px solid #3B82F6;
    background: transparent;
    font-weight: 600;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.btn-outline-primary:hover {
    background: #3B82F6;
    color: #FFFFFF;
}

.btn-outline-danger {
    color: #FF6B6B;
    border: 2px solid #FF6B6B;
    background: transparent;
    font-weight: 600;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.btn-outline-danger:hover {
    background: #FF6B6B;
    color: #FFFFFF;
}

.btn-success {
    background: #28A745;
    border: none;
    font-weight: 600;
    border-radius: 8px;
}

.btn-success:hover {
    background: #218838;
}

.btn-sm {
    border-radius: 6px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    color: #212529;
}

.summary-row strong {
    color: #212529;
}

#subtotal, #shipping, #tax, #total {
    color: #3B82F6;
    font-weight: 600;
}

.form-check-input {
    width: 20px;
    height: 20px;
    border: 2px solid #DEE2E6;
    cursor: pointer;
}

.form-check-input:checked {
    background-color: #3B82F6;
    border-color: #3B82F6;
}

.form-label {
    color: #212529;
    font-weight: 600;
}

.form-control, .form-select {
    background-color: #F8F9FA;
    border: 1px solid #DEE2E6;
    color: #212529;
    border-radius: 6px;
}

.form-control:focus, .form-select:focus {
    background-color: #FFFFFF;
    border-color: #3B82F6;
    box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25);
}

.input-group-text {
    background-color: #F8F9FA;
    border: 1px solid #DEE2E6;
    color: #3B82F6;
}

/* Ringkasan pesanan sticky */
.card.sticky-top {
    position: sticky !important;
    z-index: 1010;
    top: 0px;
}

.payment-icons {
    display: flex;
    gap: 12px;
    justify-content: center;
}

.payment-icons i {
    color: #DEE2E6;
    font-size: 2rem;
}

.security-info {
    text-align: center;
    padding: 20px;
}

.security-info i {
    color: #28A745;
    font-size: 2rem;
    margin-bottom: 10px;
}

.security-info h6 {
    color: #212529;
    font-weight: 600;
}

.security-info small {
    color: #6c757d;
}

@media (max-width: 768px) {
    .card.sticky-top {
        position: static;
        top: auto;
    }
}
</style>

<div class="container">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="page-header">
                <h1 class="h3 mb-1">
                    <i class="fas fa-shopping-cart me-2" style="color: #3B82F6;"></i>Keranjang Belanja
                </h1>
                <p class="text-muted mb-0">Kelola produk yang akan Anda beli</p>
            </div>
        </div>
    </div>

    <!-- Cart Content -->
    <div class="row">
        <div class="col-lg-8">
            <!-- Cart Items -->
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-list me-2"></i>Item dalam Keranjang</h5>
                </div>
                <div class="card-body p-0">
                    <div id="cart-items">
                        <div class="empty-cart" id="empty-cart">
                            <i class="fas fa-shopping-cart"></i>
                            <h4>Keranjang Anda Kosong</h4>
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

        <!-- Order Summary -->
        <div class="col-lg-4">
            <div class="card sticky-top">
                <div class="card-header" style="background: #28A745 !important;">
                    <h5><i class="fas fa-calculator me-2"></i>Ringkasan Pesanan</h5>
                </div>
                <div class="card-body">
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span id="subtotal">Rp 0</span>
                    </div>
                    <div class="summary-row">
                        <span>Ongkos Kirim:</span>
                        <span id="shipping">Rp 15.000</span>
                    </div>
                    <div class="summary-row">
                        <span>Pajak (10%):</span>
                        <span id="tax">Rp 0</span>
                    </div>
                    <hr>
                    <div class="summary-row" style="font-size: 1.1rem;">
                        <strong>Total:</strong>
                        <strong id="total" class="text-success">Rp 0</strong>
                    </div>

                    <!-- Shipping Options -->
                    <div class="mb-4 mt-4">
                        <label class="form-label">Pilih Pengiriman:</label>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="shipping" id="regular" value="15000" checked onchange="updateShipping()">
                            <label class="form-check-label" for="regular">
                                Reguler (3-5 hari) - Rp 15.000
                            </label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="shipping" id="express" value="25000" onchange="updateShipping()">
                            <label class="form-check-label" for="express">
                                Express (1-2 hari) - Rp 25.000
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="shipping" id="same-day" value="50000" onchange="updateShipping()">
                            <label class="form-check-label" for="same-day">
                                Same Day - Rp 50.000
                            </label>
                        </div>
                    </div>

                    <!-- Promo Code -->
                    <div class="mb-3">
                        <label for="promo-code" class="form-label">Kode Promo:</label>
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

                    <!-- Payment Methods -->
                    <div class="mt-4">
                        <small class="text-muted d-block text-center mb-2">Metode Pembayaran:</small>
                        <div class="payment-icons">
                            <i class="fab fa-cc-visa"></i>
                            <i class="fab fa-cc-mastercard"></i>
                            <i class="fas fa-university"></i>
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Security Info -->
            <div class="card mt-3">
                <div class="card-body security-info">
                    <i class="fas fa-shield-alt"></i>
                    <h6>Belanja Aman</h6>
                    <small>Transaksi Anda dilindungi dengan enkripsi SSL 256-bit</small>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let cart = [];
let shippingCost = 15000;
let promoDiscount = 0;

document.addEventListener('DOMContentLoaded', function() {
    loadCartItemsFromServer();
    updateOrderSummary();
});

function loadCartItemsFromServer() {
    fetch('get_cart_data.php')
    .then(response => response.json())
    .then(data => {
        if (data.success) {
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
            if (typeof item.image === 'string' && item.image.indexOf('uploads/') === 0) {
                return '../' + item.image;
            }
            return '../uploads/products/' + item.image;
        })();

        cartHTML += `
            <div class="cart-item">
                <div class="row align-items-center">
                    <div class="col-md-1 text-center">
                        <input type="checkbox" class="form-check-input item-checkbox" data-index="${index}" 
                               onchange="updateOrderSummary()">
                    </div>
                    <div class="col-md-2">
                        <img src="${resolvedImage || 'https://via.placeholder.com/100x100/f8f9fa/6c757d?text=' + encodeURIComponent(item.name)}" 
                             alt="${item.name}" class="product-image" onerror="this.onerror=null;this.src='https://via.placeholder.com/100x100/f8f9fa/6c757d?text=' + encodeURIComponent('${item.name}');">
                    </div>
                    <div class="col-md-3">
                        <h6 class="mb-1">${item.name}</h6>
                        <small class="text-muted">SKU: PRD${item.id.toString().padStart(3, '0')}</small>
                    </div>
                    <div class="col-md-2">
                        <span class="text-primary">Rp ${number_format(item.price)}</span>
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
                        <button class="btn btn-sm btn-outline-danger" onclick="removeFromCart(${index})" title="Hapus item">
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
    
    fetch('sync_cart.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `action=update&product_id=${productId}&quantity=${newQuantity}`
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            // Reload halaman untuk update tampilan
            location.reload();
        } else {
            showNotification(data.message || 'Gagal mengupdate jumlah item', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        // Tetap reload untuk sync dengan server
        location.reload();
    });
}

function removeFromCart(index) {
    if (confirm('Apakah Anda yakin ingin menghapus item ini dari keranjang?')) {
        const productId = cart[index].id;
        
        fetch('sync_cart.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `action=remove&product_id=${productId}`
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                // Reload halaman untuk update tampilan
                location.reload();
            } else {
                showNotification(data.message || 'Gagal menghapus item dari keranjang', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            // Tetap reload untuk sync dengan server
            location.reload();
        });
    }
}

function clearCart() {
    if (confirm('Apakah Anda yakin ingin mengosongkan keranjang?')) {
        fetch('sync_cart.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'action=clear'
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                // Reload halaman untuk tampilkan keranjang kosong
                location.reload();
            } else {
                showNotification(data.message || 'Gagal mengosongkan keranjang', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            // Cek apakah keranjang sudah kosong di server dengan reload
            location.reload();
        });
    }
}

function updateOrderSummary() {
    // Hitung hanya item yang di-check
    const checkboxes = document.querySelectorAll('.item-checkbox');
    let subtotal = 0;
    let checkedCount = 0;
    
    checkboxes.forEach(checkbox => {
        if (checkbox.checked) {
            const index = parseInt(checkbox.getAttribute('data-index'));
            const item = cart[index];
            if (item) {
                subtotal += item.price * item.quantity;
                checkedCount++;
            }
        }
    });
    
    const tax = subtotal * 0.1;
    const total = subtotal + shippingCost + tax - promoDiscount;
    
    document.getElementById('subtotal').textContent = 'Rp ' + number_format(subtotal);
    document.getElementById('tax').textContent = 'Rp ' + number_format(tax);
    document.getElementById('total').textContent = 'Rp ' + number_format(total);
    
    // Enable/disable checkout button
    const checkoutBtn = document.getElementById('checkout-btn');
    if (checkedCount > 0) {
        checkoutBtn.disabled = false;
    } else {
        checkoutBtn.disabled = true;
    }
}

function updateShipping() {
    const selectedShipping = document.querySelector('input[name="shipping"]:checked');
    shippingCost = parseInt(selectedShipping.value);
    document.getElementById('shipping').textContent = 'Rp ' + number_format(shippingCost);
    updateOrderSummary();
}

function applyPromo() {
    const promoCode = document.getElementById('promo-code').value.trim().toUpperCase();
    
    if (!promoCode) {
        showNotification('Masukkan kode promo terlebih dahulu', 'error');
        return;
    }
    
    // Hitung subtotal dari item yang di-check
    const checkboxes = document.querySelectorAll('.item-checkbox');
    let subtotal = 0;
    
    checkboxes.forEach(checkbox => {
        if (checkbox.checked) {
            const index = parseInt(checkbox.getAttribute('data-index'));
            const item = cart[index];
            if (item) {
                subtotal += item.price * item.quantity;
            }
        }
    });
    
    if (subtotal === 0) {
        showNotification('Pilih produk terlebih dahulu', 'error');
        return;
    }
    
    // Validasi promo code via AJAX
    const formData = new FormData();
    formData.append('code', promoCode);
    formData.append('subtotal', subtotal);
    
    fetch('validate_promo.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            promoDiscount = data.discount;
            updateOrderSummary();
            showNotification(data.message, 'success');
            document.getElementById('promo-code').disabled = true;
            document.querySelector('.btn-outline-primary').disabled = true;
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Terjadi kesalahan saat validasi kode promo', 'error');
    });
}

function proceedToCheckout() {
    if (cart.length === 0) {
        showNotification('Keranjang Anda kosong', 'error');
        return;
    }
    
    // Ambil hanya item yang di-check
    const checkboxes = document.querySelectorAll('.item-checkbox');
    const checkedItems = [];
    
    checkboxes.forEach(checkbox => {
        if (checkbox.checked) {
            const index = parseInt(checkbox.getAttribute('data-index'));
            const item = cart[index];
            if (item) {
                checkedItems.push(item);
            }
        }
    });
    
    if (checkedItems.length === 0) {
        showNotification('Pilih minimal 1 produk untuk checkout', 'error');
        return;
    }
    
    const checkoutData = {
        items: checkedItems,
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