<?php
session_start();
$page_title = 'Checkout - Toko Online';
include '../config/database.php';

// Redirect if not logged in or not customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
    header('Location: ../auth/login.php');
    exit;
}

// Get user information
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
} catch(PDOException $e) {
    $user = null;
}

// Function to get product image URL - SAME AS IN MANAGE_PRODUCTS.PHP
function getProductImageUrl($image, $product_name = '') {
    if (empty($image)) {
        return 'https://via.placeholder.com/150x150/f8f9fa/6c757d?text=' . urlencode(substr($product_name ?: 'No Image', 0, 10));
    }
    
    // Remove any leading slashes or dots to normalize the path
    $clean_image = ltrim($image, './');
    
    // Define possible image paths to check (from pages directory perspective)
    $image_paths = [
        '../uploads/products/' . basename($clean_image),     // Standard upload path
        '../' . $clean_image,                               // If image already has path
        $clean_image,                                       // Direct path
        '../assets/images/products/' . basename($clean_image), // Alternative assets path
        '../images/products/' . basename($clean_image),     // Another common path
    ];
    
    // Check each possible path
    foreach ($image_paths as $path) {
        if (file_exists($path)) {
            // Return the path that works
            return $path;
        }
    }
    
    // If it's a URL, return as is
    if (filter_var($image, FILTER_VALIDATE_URL)) {
        return $image;
    }
    
    // Return placeholder if no image found
    return 'https://via.placeholder.com/150x150/f8f9fa/6c757d?text=' . urlencode(substr($product_name ?: 'No Image', 0, 10));
}

// Function to check if image exists and return appropriate HTML
function getProductImageHtml($image, $product_name = '', $alt_text = 'Product Image', $width = '60px', $height = '60px') {
    $image_url = getProductImageUrl($image, $product_name);
    $is_placeholder = strpos($image_url, 'placeholder') !== false;
    $is_external = strpos($image_url, 'http') === 0;
    
    $html = '<div class="product-image-container" style="width: ' . $width . '; height: ' . $height . ';">';
    $html .= '<img src="' . htmlspecialchars($image_url) . '" ';
    $html .= 'class="product-image' . ($is_placeholder ? ' placeholder-image' : '') . '" ';
    $html .= 'alt="' . htmlspecialchars($alt_text) . '" ';
    $html .= 'loading="lazy" ';
    $html .= 'style="width: 100%; height: 100%; object-fit: cover; border-radius: 8px;" ';
    
    // Add error fallback
    $fallback_url = 'https://via.placeholder.com/' . str_replace('px', '', $width) . 'x' . str_replace('px', '', $height) . '/f8f9fa/6c757d?text=' . urlencode(substr($product_name ?: 'Error', 0, 8));
    $html .= 'onerror="this.onerror=null; this.src=\'' . $fallback_url . '\'; this.classList.add(\'placeholder-image\');">';
    
    // Add overlay for missing images
    if ($is_placeholder) {
        $html .= '<div class="image-overlay"><i class="fas fa-image text-muted"></i></div>';
    }
    
    $html .= '</div>';
    return $html;
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container mt-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="h3">
                <i class="fas fa-credit-card me-2"></i>Checkout
            </h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="cart.php">Keranjang</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Checkout</li>
                </ol>
            </nav>
        </div>
    </div>

    <!-- Loading indicator -->
    <div id="loading-indicator" class="text-center py-5">
        <i class="fas fa-spinner fa-spin fa-3x text-primary mb-3"></i>
        <h5>Memuat data keranjang...</h5>
    </div>

    <!-- Main content (initially hidden) -->
    <div id="checkout-content" style="display: none;">
        <div class="row">
            <div class="col-lg-8">
                <!-- Shipping Information -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-shipping-fast me-2"></i>Informasi Pengiriman</h5>
                    </div>
                    <div class="card-body">
                        <form id="checkout-form">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="full_name" class="form-label">Nama Lengkap *</label>
                                        <input type="text" class="form-control" id="full_name" name="full_name" 
                                               value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="phone" class="form-label">No. Telepon *</label>
                                        <input type="tel" class="form-control" id="phone" name="phone" 
                                               value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="email" class="form-label">Email *</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="address" class="form-label">Alamat Lengkap *</label>
                                <textarea class="form-control" id="address" name="address" rows="3" required 
                                          placeholder="Masukkan alamat lengkap termasuk kode pos"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="city" class="form-label">Kota *</label>
                                        <input type="text" class="form-control" id="city" name="city" required>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="province" class="form-label">Provinsi *</label>
                                        <select class="form-select" id="province" name="province" required>
                                            <option value="">Pilih Provinsi</option>
                                            <option value="DKI Jakarta">DKI Jakarta</option>
                                            <option value="Jawa Barat">Jawa Barat</option>
                                            <option value="Jawa Tengah">Jawa Tengah</option>
                                            <option value="Jawa Timur">Jawa Timur</option>
                                            <option value="Banten">Banten</option>
                                            <option value="Yogyakarta">D.I. Yogyakarta</option>
                                            <option value="Sumatera Utara">Sumatera Utara</option>
                                            <option value="Sumatera Barat">Sumatera Barat</option>
                                            <option value="Bali">Bali</option>
                                            <option value="Kalimantan Timur">Kalimantan Timur</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="postal_code" class="form-label">Kode Pos *</label>
                                        <input type="text" class="form-control" id="postal_code" name="postal_code" required 
                                               pattern="[0-9]{5}" title="Kode pos harus 5 digit">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="notes" class="form-label">Catatan Tambahan</label>
                                <textarea class="form-control" id="notes" name="notes" rows="2" 
                                          placeholder="Catatan untuk kurir (opsional)"></textarea>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Payment Method -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-credit-card me-2"></i>Metode Pembayaran</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="card payment-method" onclick="selectPayment('cod')">
                                    <div class="card-body text-center">
                                        <input type="radio" name="payment_method" value="cod" id="cod" class="d-none">
                                        <i class="fas fa-hand-holding-usd fa-3x text-warning mb-2"></i>
                                        <h6>Bayar di Tempat (COD)</h6>
                                        <small class="text-muted">Cash on Delivery</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card payment-method" onclick="selectPayment('qris')">
                                    <div class="card-body text-center">
                                        <input type="radio" name="payment_method" value="qris" id="qris" class="d-none">
                                        <i class="fas fa-qrcode fa-3x text-primary mb-2"></i>
                                        <h6>QRIS</h6>
                                        <small class="text-muted">Scan QR untuk bayar</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Payment Details -->
                        <div id="payment-details" class="mt-4" style="display: none;">
                            <!-- COD Details -->
                            <div id="cod-details" class="payment-details-section" style="display: none;">
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Bayar di Tempat (COD)</strong><br>
                                    Anda akan membayar saat barang sampai. Pastikan menyiapkan uang pas sesuai dengan total pesanan.
                                </div>
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    <strong>Catatan:</strong> Biaya tambahan COD sebesar Rp 5.000 akan dikenakan.
                                </div>
                            </div>

                            <!-- QRIS Details -->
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

            <div class="col-lg-4">
                <!-- Order Summary -->
                <div class="card sticky-top" style="top: 20px;">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-receipt me-2"></i>Ringkasan Pesanan</h5>
                    </div>
                    <div class="card-body">
                        <!-- Order Items -->
                        <div id="order-items">
                            <!-- Items will be loaded here -->
                        </div>
                        
                        <hr>
                        
                        <!-- Order Totals -->
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal:</span>
                            <span id="subtotal">Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Ongkos Kirim:</span>
                            <span id="shipping-cost">Rp 15.000</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2" id="cod-fee-row" style="display: none;">
                            <span>Biaya COD:</span>
                            <span id="cod-fee">Rp 5.000</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-3">
                            <strong>Total:</strong>
                            <strong id="total-amount">Rp 0</strong>
                        </div>
                        
                        <button type="button" class="btn btn-success btn-lg w-100" id="place-order-btn" disabled>
                            <i class="fas fa-check me-2"></i>Buat Pesanan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Empty cart message -->
    <div id="empty-cart-message" class="text-center py-5" style="display: none;">
        <i class="fas fa-shopping-cart fa-5x text-muted mb-3"></i>
        <h4 class="text-muted">Keranjang Anda Kosong</h4>
        <p class="text-muted">Silakan tambahkan produk ke keranjang terlebih dahulu</p>
        <a href="products.php" class="btn btn-primary">
            <i class="fas fa-shopping-bag me-2"></i>Mulai Belanja
        </a>
    </div>
</div>

<style>
.payment-method {
    cursor: pointer;
    transition: all 0.3s ease;
    border: 2px solid #dee2e6;
}

.payment-method:hover {
    border-color: #007bff;
    box-shadow: 0 0 10px rgba(0,123,255,0.25);
}

.payment-method.border-primary {
    border-color: #007bff !important;
    background-color: #f8f9fa !important;
}

.sticky-top {
    position: sticky;
    top: 20px;
    z-index: 1020;
}

/* Enhanced Product Image Styling - SAME AS IN MANAGE_PRODUCTS.PHP */
.product-image-container {
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border-radius: 8px;
    border: 2px solid #dee2e6;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    position: relative;
    transition: all 0.3s ease;
}

.product-image-container:hover {
    transform: scale(1.05);
    border-color: #007bff;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.product-image {
    transition: all 0.3s ease;
}

.product-image.placeholder-image {
    opacity: 0.8;
    filter: grayscale(20%);
}

/* Image overlay for missing images */
.image-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(248, 249, 250, 0.95);
    border-radius: 6px;
    backdrop-filter: blur(5px);
}

.image-overlay i {
    font-size: 20px;
    color: #6c757d;
    opacity: 0.7;
}

/* Cart item styling */
.cart-item {
    transition: all 0.3s ease;
    padding: 8px;
    border-radius: 8px;
}

.cart-item:hover {
    background-color: rgba(0, 123, 255, 0.05);
}

.cart-item:hover .product-image-container {
    border-color: #007bff;
    box-shadow: 0 2px 8px rgba(0, 123, 255, 0.2);
}

/* Responsive improvements */
@media (max-width: 768px) {
    .product-image-container {
        width: 50px !important;
        height: 50px !important;
    }
    
    .image-overlay i {
        font-size: 16px;
    }
}
</style>

<script>
let cart = JSON.parse(localStorage.getItem('cart')) || [];
let orderData = null;

// Initialize page
document.addEventListener('DOMContentLoaded', function() {
    syncCartAndLoad();
});

// Sync localStorage cart to PHP session and load checkout data
async function syncCartAndLoad() {
    try {
        // First, sync cart from localStorage to PHP session
        if (cart.length > 0) {
            const response = await fetch('sync_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    cart: cart
                })
            });

            const syncResult = await response.json();
            if (!syncResult.success) {
                console.warn('Cart sync warning:', syncResult.message);
                // If sync fails, still try to load cart data
            }
        }

        // Then load cart data for checkout
        await loadCartData();
        
    } catch (error) {
        console.error('Error syncing cart:', error);
        // Try to load cart data anyway in case there's data in session
        try {
            await loadCartData();
        } catch (loadError) {
            console.error('Error loading cart data:', loadError);
        showEmptyCart();
        }
    }
}

// Load cart data from PHP session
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

// Show empty cart message
function showEmptyCart() {
    document.getElementById('loading-indicator').style.display = 'none';
    document.getElementById('checkout-content').style.display = 'none';
    document.getElementById('empty-cart-message').style.display = 'block';
}

// Display cart items with proper image handling
function displayCartItems(items) {
    const container = document.getElementById('order-items');
    let html = '';
    
    items.forEach(item => {
        // Use PHP function logic in JavaScript
        const imageUrl = getImageUrl(item.image, item.name);
        
        html += `
            <div class="d-flex align-items-center mb-3 cart-item">
                <div class="product-image-container me-3" style="width: 60px; height: 60px;">
                    <img src="${imageUrl}" 
                         alt="${item.name}" 
                         class="product-image" 
                         style="width: 100%; height: 100%; object-fit: cover; border-radius: 6px;"
                         loading="lazy"
                         onerror="handleImageError(this, '${item.name}')">
                </div>
                <div class="flex-grow-1">
                    <h6 class="mb-1">${item.name}</h6>
                    <small class="text-muted">${item.quantity} x ${item.price_formatted}</small>
                </div>
                <div class="text-end">
                    <strong>${item.subtotal_formatted}</strong>
                </div>
            </div>
        `;
    });
    
    container.innerHTML = html;
}

// JavaScript function to get image URL (similar to PHP function)
function getImageUrl(image, productName = '') {
    if (!image) {
        return `https://via.placeholder.com/150x150/f8f9fa/6c757d?text=${encodeURIComponent(productName.substring(0, 10) || 'No Image')}`;
    }
    
    // Clean image path
    const cleanImage = image.replace(/^\.\//, '');
    
    // Return the path - the browser will handle 404s with onerror
    if (image.startsWith('http')) {
        return image;
    }
    
    // Try standard paths
    const possiblePaths = [
        `../uploads/products/${cleanImage.split('/').pop()}`,
        `../${cleanImage}`,
        cleanImage,
        `../assets/images/products/${cleanImage.split('/').pop()}`,
        `../images/products/${cleanImage.split('/').pop()}`
    ];
    
    // Return first path and let onerror handle fallbacks
    return possiblePaths[0];
}

// Handle image loading errors
function handleImageError(img, productName) {
    if (!img.dataset.fallbackTried) {
        img.dataset.fallbackTried = 'true';
        const fallbackUrl = `https://via.placeholder.com/60x60/f8f9fa/6c757d?text=${encodeURIComponent(productName.substring(0, 8) || 'Error')}`;
        img.src = fallbackUrl;
        img.classList.add('placeholder-image');
        
        // Add overlay
        const container = img.parentElement;
        if (!container.querySelector('.image-overlay')) {
            const overlay = document.createElement('div');
            overlay.className = 'image-overlay';
            overlay.innerHTML = '<i class="fas fa-image text-muted"></i>';
            container.appendChild(overlay);
        }
    }
}

// Payment method selection
function selectPayment(method) {
    // Remove active class from all payment methods
    document.querySelectorAll('.payment-method').forEach(card => {
        card.classList.remove('border-primary', 'bg-light');
    });
    
    // Hide all payment details
    document.querySelectorAll('.payment-details-section').forEach(section => {
        section.style.display = 'none';
    });
    
    // Add active class to selected method
    const selectedCard = document.querySelector(`#${method}`).closest('.payment-method');
    selectedCard.classList.add('border-primary', 'bg-light');
    
    // Check the radio button
    document.getElementById(method).checked = true;
    
    // Show payment details
    document.getElementById('payment-details').style.display = 'block';
    document.getElementById(`${method}-details`).style.display = 'block';
    
    // Show/hide COD fee
    const codFeeRow = document.getElementById('cod-fee-row');
    if (method === 'cod') {
        codFeeRow.style.display = 'flex';
    } else {
        codFeeRow.style.display = 'none';
    }
    
    // Recalculate total
    calculateTotal();
}

// Calculate total amount
function calculateTotal() {
    if (!orderData) return;
    
    const subtotal = orderData.subtotal;
    const shipping = 15000; // Fixed shipping cost
    const selectedPayment = document.querySelector('input[name="payment_method"]:checked');
    
    let total = subtotal + shipping;
    
    // Add COD fee if COD is selected
    if (selectedPayment && selectedPayment.value === 'cod') {
        total += 5000; // COD fee
    }
    
    document.getElementById('total-amount').textContent = 'Rp ' + total.toLocaleString('id-ID');
}

// Place order
document.getElementById('place-order-btn').addEventListener('click', async function() {
    const selectedPayment = document.querySelector('input[name="payment_method"]:checked');
    
    if (!selectedPayment) {
        alert('Silakan pilih metode pembayaran');
        return;
    }
    
    // Validate form
    const form = document.getElementById('checkout-form');
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }
    
    if (!orderData || !orderData.items.length) {
        alert('Keranjang kosong, tidak dapat melanjutkan checkout');
        return;
    }
    
    // Disable button to prevent double submission
    this.disabled = true;
    this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Memproses...';
    
    try {
        // Collect form data
        const formData = new FormData();
        formData.append('full_name', document.getElementById('full_name').value);
        formData.append('phone', document.getElementById('phone').value);
        formData.append('email', document.getElementById('email').value);
        formData.append('address', document.getElementById('address').value);
        formData.append('city', document.getElementById('city').value);
        formData.append('province', document.getElementById('province').value);
        formData.append('postal_code', document.getElementById('postal_code').value);
        formData.append('notes', document.getElementById('notes').value);
        formData.append('payment_method', selectedPayment.value);
        
        // Submit order
        const response = await fetch('process_order.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Clear localStorage cart
            localStorage.removeItem('cart');
            
            alert('Pesanan berhasil dibuat! Order ID: ' + data.order_id);
            // Redirect to order confirmation page
            window.location.href = 'order_confirmation.php?id=' + data.order_id;
        } else {
            alert('Gagal membuat pesanan: ' + data.message);
            // Re-enable button
            this.disabled = false;
            this.innerHTML = '<i class="fas fa-check me-2"></i>Buat Pesanan';
        }
        
    } catch (error) {
        console.error('Error:', error);
        alert('Terjadi kesalahan saat memproses pesanan');
        // Re-enable button
        this.disabled = false;
        this.innerHTML = '<i class="fas fa-check me-2"></i>Buat Pesanan';
    }
});
</script>

<?php include '../includes/footer.php'; ?>