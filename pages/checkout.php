<?php
session_start();
$page_title = 'Checkout - Toko Online';
include '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
    header('Location: ../auth/login.php');
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
} catch(PDOException $e) {
    $user = null;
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
    padding: 8px 20px !important;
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
}

.page-header {
    background: #FFFFFF;
    border-bottom: 2px solid rgba(59, 130, 246, 0.3);
    padding: 30px 0;
    margin-bottom: 30px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.page-header h1 {
    color: #2563EB;
    font-weight: 700;
}

.breadcrumb {
    background: transparent;
    padding: 0;
}

.breadcrumb-item a {
    color: #3B82F6;
    text-decoration: none;
}

.breadcrumb-item.active {
    color: #6c757d;
}

.card {
    background: #FFFFFF;
    border: 1px solid #DEE2E6;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    margin-bottom: 20px;
}

.card-header {
    border-bottom: 1px solid #DEE2E6;
    padding: 20px;
    background: #3B82F6 !important;
    color: #FFFFFF !important;
    border-radius: 12px 12px 0 0;
}

.card-header h5 {
    color: #FFFFFF;
    margin: 0;
}

.card-body {
    padding: 25px;
}

.form-label {
    color: #212529;
    font-weight: 600;
    margin-bottom: 8px;
}

.form-control, .form-select {
    background: #F8F9FA;
    border: 1px solid #DEE2E6;
    border-radius: 8px;
    color: #212529;
}

.form-control:focus, .form-select:focus {
    background: #FFFFFF;
    border-color: #3B82F6;
    box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25);
}

.payment-method {
    cursor: pointer;
    transition: all 0.3s ease;
    border: 2px solid #DEE2E6;
    border-radius: 12px;
    background: #FFFFFF;
}

.payment-method:hover {
    border-color: #3B82F6;
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.2);
    transform: translateY(-4px);
}

.payment-method.border-primary {
    border-color: #3B82F6 !important;
    background: #F0F7FF !important;
}

.payment-method i {
    font-size: 2.5rem;
}

.payment-method h6 {
    color: #212529;
    font-weight: 700;
    margin: 10px 0 5px;
}

.payment-method small {
    color: #6c757d;
}

.alert {
    background: #FFFFFF;
    border-radius: 8px;
    border-left: 4px solid #0dcaf0;
}

.alert-info {
    background: #D1ECF1;
    border-left-color: #0dcaf0;
    color: #0C5460;
}

.alert-warning {
    background: #FFF3CD;
    border-left-color: #FF9500;
    color: #664D03;
}

.alert-success {
    background: #D4EDDA;
    border-left-color: #28A745;
    color: #155724;
}

.order-summary {
    background: #FFFFFF;
    border: 1px solid #DEE2E6;
    border-radius: 12px;
    padding: 25px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.order-summary-header {
    background: #3B82F6;
    color: #FFFFFF;
    padding: 20px;
    margin: -25px -25px 20px -25px;
    border-radius: 12px 12px 0 0;
}

.order-summary-header h5 {
    color: #FFFFFF;
    margin: 0;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    color: #212529;
    border-bottom: 1px solid #E9ECEF;
}

.summary-row strong {
    color: #212529;
}

#subtotal, #shipping-cost, #cod-fee, #total-amount {
    color: #3B82F6;
    font-weight: 700;
}

.cart-item {
    padding: 12px;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.cart-item:hover {
    background: #F8F9FA;
}

.product-image-container {
    width: 60px;
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border-radius: 8px;
    border: 1px solid #DEE2E6;
    background: #F8F9FA;
    flex-shrink: 0;
}

.product-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.empty-state {
    text-align: center;
    padding: 80px 20px;
    background: #FFFFFF;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.empty-state i {
    font-size: 4rem;
    color: #DEE2E6;
    margin-bottom: 20px;
}

.empty-state h4 {
    color: #212529;
    font-weight: 700;
}

.empty-state p {
    color: #6c757d;
}

.btn-primary {
    background: #3B82F6;
    border: none;
    font-weight: 600;
    border-radius: 8px;
}

.btn-primary:hover {
    background: #2563EB;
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

.sticky-top {
    position: static;
}

.row {
    position: relative;
}

.loading-spinner {
    text-align: center;
    padding: 60px 20px;
}

.loading-spinner i {
    color: #3B82F6;
}

@media (max-width: 768px) {
    .sticky-top {
        position: static;
        top: auto;
        margin-top: 20px;
    }
    
    .product-image-container {
        width: 50px;
        height: 50px;
    }
}
</style>

<div class="container my-4">
    <br>
    <br>
    <br>

    <!-- Loading Indicator -->
    <div id="loading-indicator" class="loading-spinner">
        <i class="fas fa-spinner fa-spin fa-3x mb-3"></i>
        <h5 class="text-muted">Memuat data keranjang...</h5>
    </div>

    <!-- Main Content -->
    <div id="checkout-content" style="display: none;">
        <div class="row">
            <div class="col-lg-8">
                <!-- Shipping Information -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-shipping-fast me-2"></i>Informasi Pengiriman</h5>
                    </div>
                    <div class="card-body">
                        <form id="checkout-form">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="full_name" class="form-label">Nama Lengkap *</label>
                                    <input type="text" class="form-control" id="full_name" name="full_name" 
                                           value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="phone" class="form-label">No. Telepon *</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                           value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="email" class="form-label">Email *</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="address" class="form-label">Alamat Lengkap *</label>
                                <textarea class="form-control" id="address" name="address" rows="4" required readonly
                                          style="background-color: #F8F9FA;"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                                <small class="text-muted">Alamat ini diambil dari profil Anda. <a href="../pages/profile.php">Ubah di Profil</a></small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="notes" class="form-label">Catatan Tambahan</label>
                                <textarea class="form-control" id="notes" name="notes" rows="2" 
                                          placeholder="Catatan untuk kurir (opsional)"></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="promo_code" class="form-label">Kode Promo</label>
                                <input type="text" class="form-control" id="promo_code" name="promo_code" 
                                       placeholder="Masukkan kode promo" style="text-transform: uppercase;">
                                <small class="text-muted">Gunakan kode promo untuk mendapatkan diskon</small>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Payment Method -->
                <div class="card">
                    <div class="card-header" style="background: #28A745 !important;">
                        <h5><i class="fas fa-credit-card me-2"></i>Metode Pembayaran</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="card payment-method" onclick="selectPayment('cod')">
                                    <div class="card-body text-center py-4">
                                        <input type="radio" name="payment_method" value="cod" id="cod" class="d-none">
                                        <i class="fas fa-hand-holding-usd" style="color: #FF9500;"></i>
                                        <h6>Bayar di Tempat (COD)</h6>
                                        <small>Cash on Delivery</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="card payment-method" onclick="selectPayment('qris')">
                                    <div class="card-body text-center py-4">
                                        <input type="radio" name="payment_method" value="qris" id="qris" class="d-none">
                                        <i class="fas fa-qrcode" style="color: #3B82F6;"></i>
                                        <h6>QRIS</h6>
                                        <small>Scan QR untuk bayar</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div id="payment-details" style="display: none;">
                            <div id="cod-details" class="payment-details-section" style="display: none;">
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Bayar di Tempat (COD)</strong><br>
                                    Anda akan membayar saat barang sampai. Pastikan menyiapkan uang pas sesuai total pesanan.
                                </div>
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    <strong>Catatan:</strong> Biaya tambahan COD sebesar Rp 5.000 akan dikenakan.
                                </div>
                            </div>

                            <div id="qris-details" class="payment-details-section" style="display: none;">
                                <div class="alert alert-success">
                                    <i class="fas fa-check-circle me-2"></i>
                                    <strong>Pembayaran QRIS</strong><br>
                                    Setelah konfirmasi pesanan, Anda akan mendapatkan kode QR untuk pembayaran.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Summary -->
            <div class="col-lg-4">
                <div class="order-summary sticky-top">
                    <div class="order-summary-header">
                        <h5><i class="fas fa-receipt me-2"></i>Ringkasan Pesanan</h5>
                    </div>
                    
                    <div id="order-items" class="mb-3"></div>
                    
                    <hr>
                    
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span id="subtotal">Rp 0</span>
                    </div>
                    <div class="summary-row">
                        <span>Ongkos Kirim:</span>
                        <span id="shipping-cost">Rp 15.000</span>
                    </div>
                    <div class="summary-row" id="cod-fee-row" style="display: none;">
                        <span>Biaya COD:</span>
                        <span id="cod-fee">Rp 5.000</span>
                    </div>
                    
                    <hr>
                    
                    <div class="summary-row" style="font-size: 1.1rem; border: none;">
                        <strong>Total:</strong>
                        <strong id="total-amount">Rp 0</strong>
                    </div>
                    
                    <button type="button" class="btn btn-success btn-lg w-100 mt-3" id="place-order-btn" disabled>
                        <i class="fas fa-check me-2"></i>Buat Pesanan
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Empty Cart Message -->
    <div id="empty-cart-message" class="empty-state" style="display: none;">
        <i class="fas fa-shopping-cart"></i>
        <h4>Keranjang Anda Kosong</h4>
        <p class="mb-3">Silakan tambahkan produk ke keranjang terlebih dahulu</p>
        <a href="products.php" class="btn btn-primary">
            <i class="fas fa-shopping-bag me-2"></i>Mulai Belanja
        </a>
    </div>
</div>

<!-- Custom Alert Modal -->
<div id="customAlert" class="custom-alert-overlay" style="display: none;">
    <div class="custom-alert-modal">
        <div class="custom-alert-icon">
            <i class="fas fa-exclamation-circle"></i>
        </div>
        <h4 class="custom-alert-title">Fitur Belum Tersedia</h4>
        <p class="custom-alert-message">
            Fitur pembayaran <strong>QRIS</strong> belum tersedia di versi sekarang.
            <br><br>
            Silakan gunakan metode pembayaran <strong>COD (Cash on Delivery)</strong>.
        </p>
        <button class="custom-alert-btn" onclick="closeCustomAlert()">
            <i class="fas fa-check me-2"></i>Mengerti
        </button>
    </div>
</div>

<!-- Success Order Modal -->
<div id="successOrderModal" class="success-modal-overlay" style="display: none;">
    <div class="success-modal">
        <div class="success-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <h4 class="success-title">Pesanan Berhasil Dibuat</h4>
        <p class="success-message">
            <strong><span id="orderIdDisplay"></span></strong>
        </p>
        <div class="modal-buttons">
            <button class="btn-primary" onclick="redirectToConfirmation()">
                <i class="fas fa-eye me-1"></i>Lihat Detail
            </button>
        </div>
    </div>
</div>

<style>
.custom-alert-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.7);
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes slideUp {
    from { 
        transform: translateY(50px);
        opacity: 0;
    }
    to { 
        transform: translateY(0);
        opacity: 1;
    }
}

.custom-alert-modal {
    background: white;
    border-radius: 20px;
    padding: 40px;
    max-width: 500px;
    width: 90%;
    text-align: center;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    animation: slideUp 0.4s ease;
}

.custom-alert-icon {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, #FFC107 0%, #FF9800 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.05); }
}

.custom-alert-icon i {
    font-size: 3rem;
    color: white;
}

.custom-alert-title {
    color: #212529;
    font-weight: 700;
    font-size: 1.75rem;
    margin-bottom: 15px;
}

.custom-alert-message {
    color: #6c757d;
    font-size: 1rem;
    line-height: 1.6;
    margin-bottom: 25px;
}

.custom-alert-message strong {
    color: #3B82F6;
    font-weight: 600;
}

.custom-alert-btn {
    background: linear-gradient(135deg, #3B82F6 0%, #2563EB 100%);
    color: white;
    border: none;
    padding: 15px 40px;
    border-radius: 12px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
}

.custom-alert-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(59, 130, 246, 0.4);
}

.custom-alert-btn:active {
    transform: translateY(0);
}

/* Success Modal Styles */
.success-modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 10000;
    display: flex;
    align-items: center;
    justify-content: center;
    animation: fadeIn 0.3s ease;
}

.success-modal {
    background: #FFFFFF;
    border-radius: 12px;
    padding: 30px;
    max-width: 400px;
    width: 90%;
    text-align: center;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
    animation: slideUp 0.3s ease;
    border: 1px solid #DEE2E6;
}

@keyframes slideUp {
    from { 
        transform: translateY(30px);
        opacity: 0;
    }
    to { 
        transform: translateY(0);
        opacity: 1;
    }
}

.success-icon {
    width: 60px;
    height: 60px;
    background: #28A745;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
}

.success-icon i {
    font-size: 2rem;
    color: white;
}

.success-title {
    color: #212529;
    font-weight: 600;
    font-size: 1.25rem;
    margin-bottom: 15px;
}

.success-message {
    color: #6c757d;
    font-size: 1rem;
    margin-bottom: 25px;
}

.success-message strong {
    color: #3B82F6;
    font-weight: 600;
}

.modal-buttons {
    display: flex;
    justify-content: center;
}

.modal-buttons .btn-primary {
    background: #3B82F6;
    color: white;
    border: none;
    padding: 12px 24px;
    border-radius: 8px;
    font-size: 0.95rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
}

.modal-buttons .btn-primary:hover {
    background: #2563EB;
    transform: translateY(-1px);
}

/* Responsive adjustments for success modal */
@media (max-width: 576px) {
    .success-modal {
        padding: 25px 20px;
        margin: 0 15px;
    }
    
    .success-icon {
        width: 50px;
        height: 50px;
        margin-bottom: 15px;
    }
    
    .success-icon i {
        font-size: 1.5rem;
    }
    
    .success-title {
        font-size: 1.1rem;
        margin-bottom: 12px;
    }
    
    .success-message {
        font-size: 0.9rem;
        margin-bottom: 20px;
    }
    
    .modal-buttons .btn-primary {
        padding: 10px 20px;
        font-size: 0.9rem;
    }
}
</style>

<script>
let orderData = null;

document.addEventListener('DOMContentLoaded', function() {
    loadCartData();
});

async function loadCartData() {
    try {
        const response = await fetch('get_cart_data.php');
        const data = await response.json();
        
        document.getElementById('loading-indicator').style.display = 'none';
        
        if (data.success && data.items.length > 0) {
            orderData = data;
            displayCartItems(data.items);
            document.getElementById('subtotal').textContent = data.subtotal_formatted;
            calculateTotal();
            document.getElementById('checkout-content').style.display = 'block';
            document.getElementById('place-order-btn').disabled = false;
        } else {
            showEmptyCart();
        }
    } catch (error) {
        console.error('Error loading cart:', error);
        showEmptyCart();
    }
}

function showEmptyCart() {
    document.getElementById('loading-indicator').style.display = 'none';
    document.getElementById('checkout-content').style.display = 'none';
    document.getElementById('empty-cart-message').style.display = 'block';
}

function displayCartItems(items) {
    const container = document.getElementById('order-items');
    let html = '';
    
    items.forEach(item => {
        const imageUrl = item.image ? (item.image.startsWith('http') ? item.image : '../uploads/products/' + item.image) : 
                        `https://via.placeholder.com/60x60/f8f9fa/6c757d?text=${encodeURIComponent(item.name.substring(0, 8))}`;
        
        html += `
            <div class="d-flex align-items-center mb-2 cart-item">
                <div class="product-image-container me-3">
                    <img src="${imageUrl}" alt="${item.name}" class="product-image" loading="lazy"
                         onerror="this.src='https://via.placeholder.com/60x60/f8f9fa/6c757d?text=${encodeURIComponent(item.name.substring(0, 6))}'">
                </div>
                <div class="flex-grow-1">
                    <h6 class="mb-1">${item.name}</h6>
                    <small class="text-muted">${item.quantity} x ${item.price_formatted}</small>
                </div>
                <div class="text-end">
                    <strong style="color: #3B82F6;">${item.subtotal_formatted}</strong>
                </div>
            </div>
        `;
    });
    
    container.innerHTML = html;
}

function selectPayment(method) {
    // Jika QRIS dipilih, tampilkan custom alert dan return
    if (method === 'qris') {
        showCustomAlert();
        return;
    }
    
    document.querySelectorAll('.payment-method').forEach(card => {
        card.classList.remove('border-primary');
        card.style.background = '#FFFFFF';
    });
    
    document.querySelectorAll('.payment-details-section').forEach(section => {
        section.style.display = 'none';
    });
    
    const selectedCard = document.querySelector(`#${method}`).closest('.payment-method');
    selectedCard.classList.add('border-primary');
    selectedCard.style.background = '#F0F7FF';
    
    document.getElementById(method).checked = true;
    document.getElementById('payment-details').style.display = 'block';
    document.getElementById(`${method}-details`).style.display = 'block';
    
    const codFeeRow = document.getElementById('cod-fee-row');
    codFeeRow.style.display = method === 'cod' ? 'flex' : 'none';
    
    calculateTotal();
}

function calculateTotal() {
    if (!orderData) return;
    
    const subtotal = orderData.subtotal;
    const shipping = 15000;
    const selectedPayment = document.querySelector('input[name="payment_method"]:checked');
    
    let total = subtotal + shipping;
    if (selectedPayment && selectedPayment.value === 'cod') {
        total += 5000;
    }
    
    document.getElementById('total-amount').textContent = 'Rp ' + total.toLocaleString('id-ID');
}

document.getElementById('place-order-btn').addEventListener('click', async function() {
    const selectedPayment = document.querySelector('input[name="payment_method"]:checked');
    
    if (!selectedPayment) {
        alert('Silakan pilih metode pembayaran');
        return;
    }
    
    const form = document.getElementById('checkout-form');
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }
    
    if (!orderData || !orderData.items.length) {
        alert('Keranjang kosong, tidak dapat melanjutkan checkout');
        return;
    }
    
    this.disabled = true;
    this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Memproses...';
    
    try {
        const formData = new FormData();
        formData.append('full_name', document.getElementById('full_name').value);
        formData.append('phone', document.getElementById('phone').value);
        formData.append('email', document.getElementById('email').value);
        formData.append('address', document.getElementById('address').value);
        formData.append('notes', document.getElementById('notes').value);
        formData.append('payment_method', selectedPayment.value);
        formData.append('promo_code', document.getElementById('promo_code').value);
        
        const response = await fetch('process_order.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            showSuccessModal(data.order_id);
        } else {
            alert('Gagal membuat pesanan: ' + data.message);
            this.disabled = false;
            this.innerHTML = '<i class="fas fa-check me-2"></i>Buat Pesanan';
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Terjadi kesalahan saat memproses pesanan');
        this.disabled = false;
        this.innerHTML = '<i class="fas fa-check me-2"></i>Buat Pesanan';
    }
});

// Function to show custom alert
function showCustomAlert() {
    document.getElementById('customAlert').style.display = 'flex';
    document.body.style.overflow = 'hidden'; // Prevent scrolling when modal is open
}

// Function to close custom alert
function closeCustomAlert() {
    document.getElementById('customAlert').style.display = 'none';
    document.body.style.overflow = 'auto'; // Re-enable scrolling
}

// Close modal when clicking outside
document.getElementById('customAlert').addEventListener('click', function(e) {
    if (e.target === this) {
        closeCustomAlert();
    }
});

// Success Modal Functions
let currentOrderId = null;

function showSuccessModal(orderId) {
    currentOrderId = orderId;
    document.getElementById('orderIdDisplay').textContent = '#' + String(orderId).padStart(6, '0');
    document.getElementById('successOrderModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function redirectToConfirmation() {
    if (currentOrderId) {
        window.location.href = 'order_confirmation.php?id=' + currentOrderId;
    }
}

// Close success modal when clicking outside
document.getElementById('successOrderModal').addEventListener('click', function(e) {
    if (e.target === this) {
        redirectToConfirmation();
    }
});
</script>

<?php include '../includes/footer.php'; ?>