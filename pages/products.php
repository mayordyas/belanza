<?php
session_start();
$page_title = 'Produk - Toko Online';
include '../config/database.php';

// Get search and filter parameters
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$sort = $_GET['sort'] ?? 'newest';

// Build query
$where_conditions = ["p.status = 'active'"];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "p.name LIKE ?";
    $params[] = "%$search%";
}

if (!empty($category)) {
    $where_conditions[] = "p.category_id = ?";
    $params[] = $category;
}

$where_clause = implode(' AND ', $where_conditions);

// Sorting
$order_by = "p.created_at DESC";
switch ($sort) {
    case 'price_low':
        $order_by = "p.price ASC";
        break;
    case 'price_high':
        $order_by = "p.price DESC";
        break;
    case 'name':
        $order_by = "p.name ASC";
        break;
    case 'newest':
    default:
        $order_by = "p.created_at DESC";
        break;
}

// Get products
try {
    $sql = "SELECT p.*, c.name as category_name 
            FROM products p 
            JOIN categories c ON p.category_id = c.id 
            WHERE $where_clause 
            ORDER BY $order_by";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();

    // Get categories for filter
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
    $categories = $stmt->fetchAll();

} catch(PDOException $e) {
    $products = [];
    $categories = [];
}

// Function to get product image URL
function getProductImageUrl($product) {
    // Check if product has image and file exists
    if (!empty($product['image']) && file_exists('../' . $product['image'])) {
        return '../' . $product['image'];
    }
    
    // Return placeholder with product name
    return 'https://via.placeholder.com/300x200/f8f9fa/6c757d?text=' . urlencode(substr($product['name'], 0, 15));
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container mt-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="h3">
                <i class="fas fa-shopping-bag me-2"></i>Semua Produk
            </h1>
            <p class="text-muted">Temukan produk berkualitas dengan harga terjangkau</p>
        </div>
    </div>

    <!-- Search and Filter -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label for="search" class="form-label">Cari Produk</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                <input type="text" class="form-control" id="search" name="search" 
                                       placeholder="Nama produk..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label for="category" class="form-label">Kategori</label>
                            <select class="form-select" id="category" name="category">
                                <option value="">Semua Kategori</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="sort" class="form-label">Urutkan</label>
                            <select class="form-select" id="sort" name="sort">
                                <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Terbaru</option>
                                <option value="price_low" <?php echo $sort == 'price_low' ? 'selected' : ''; ?>>Harga Terendah</option>
                                <option value="price_high" <?php echo $sort == 'price_high' ? 'selected' : ''; ?>>Harga Tertinggi</option>
                                <option value="name" <?php echo $sort == 'name' ? 'selected' : ''; ?>>Nama A-Z</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-filter me-1"></i>Filter
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Cart Status -->
    <div class="row mb-3" id="cart-status" style="display: none;">
        <div class="col-12">
            <div class="alert alert-info d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-shopping-cart me-2"></i>
                    <span id="cart-summary">Keranjang Anda kosong</span>
                </div>
                <div>
                    <a href="cart.php" class="btn btn-sm btn-outline-primary me-2">
                        <i class="fas fa-eye me-1"></i>Lihat Keranjang
                    </a>
                    <button class="btn btn-sm btn-danger" onclick="clearCart()">
                        <i class="fas fa-trash me-1"></i>Kosongkan
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Products Grid -->
    <div class="row">
        <?php if (empty($products)): ?>
            <div class="col-12">
                <div class="text-center py-5">
                    <i class="fas fa-box-open fa-5x text-muted mb-3"></i>
                    <h4 class="text-muted">Produk tidak ditemukan</h4>
                    <p class="text-muted">Coba ubah kata kunci pencarian atau filter yang digunakan</p>
                    <a href="products.php" class="btn btn-primary">
                        <i class="fas fa-refresh me-2"></i>Lihat Semua Produk
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="col-12 mb-3">
                <p class="text-muted">Menampilkan <?php echo count($products); ?> produk</p>
            </div>
            <?php foreach ($products as $product): ?>
            <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                <div class="card card-product h-100" data-product-id="<?php echo $product['id']; ?>">
                    <div class="position-relative">
                        <div class="product-image-container">
                            <img src="<?php echo getProductImageUrl($product); ?>" 
                                 class="card-img-top product-image" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 loading="lazy"
                                 onerror="this.onerror=null; this.src='https://via.placeholder.com/300x200/f8f9fa/6c757d?text=<?php echo urlencode(substr($product['name'], 0, 10)); ?>';">
                        </div>
                        
                        <?php if ($product['stock'] < 10 && $product['stock'] > 0): ?>
                        <span class="position-absolute top-0 start-0 badge bg-warning m-2">
                            <i class="fas fa-exclamation-triangle me-1"></i>Stok Terbatas
                        </span>
                        <?php endif; ?>
                        
                        <?php if ($product['stock'] == 0): ?>
                        <span class="position-absolute top-0 end-0 badge bg-danger m-2">
                            <i class="fas fa-times me-1"></i>Habis
                        </span>
                        <?php endif; ?>

                        <!-- Quick view button -->
                        <div class="position-absolute top-0 end-0 m-2">
                            <a href="product_detail.php?id=<?php echo $product['id']; ?>" 
                               class="btn btn-sm btn-light rounded-circle product-quick-view" 
                               title="Lihat Detail">
                                <i class="fas fa-eye"></i>
                            </a>
                        </div>

                        <!-- Image overlay for hover effect -->
                        <div class="product-overlay">
                            <div class="overlay-content">
                                <a href="product_detail.php?id=<?php echo $product['id']; ?>" 
                                   class="btn btn-light btn-sm">
                                    <i class="fas fa-eye me-1"></i>Lihat Detail
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title product-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                        <p class="card-text text-muted small mb-2">
                            <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($product['category_name']); ?>
                        </p>
                        <p class="card-text product-description">
                            <?php 
                            $description = htmlspecialchars($product['description']);
                            echo strlen($description) > 80 ? substr($description, 0, 80) . '...' : $description; 
                            ?>
                        </p>
                        
                        <div class="mt-auto">
                            <!-- Rating (Mock) -->
                            <div class="mb-2">
                                <div class="stars small">
                                    <i class="fas fa-star text-warning"></i>
                                    <i class="fas fa-star text-warning"></i>
                                    <i class="fas fa-star text-warning"></i>
                                    <i class="fas fa-star text-warning"></i>
                                    <i class="fas fa-star-half-alt text-warning"></i>
                                    <span class="text-muted ms-1">(4.5)</span>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <span class="h5 text-primary mb-0 product-price">
                                        Rp <?php echo number_format($product['price'], 0, ',', '.'); ?>
                                    </span>
                                    <br>
                                    <small class="text-muted text-decoration-line-through">
                                        Rp <?php echo number_format($product['price'] * 1.2, 0, ',', '.'); ?>
                                    </small>
                                </div>
                                <small class="text-muted product-stock">
                                    <i class="fas fa-box me-1"></i>Stok: <?php echo $product['stock']; ?>
                                </small>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] == 'customer' && $product['stock'] > 0): ?>
                                    <!-- Quantity selector for quick add -->
                                    <div class="input-group input-group-sm mb-2">
                                        <button class="btn btn-outline-secondary" type="button" onclick="decreaseQuantity(<?php echo $product['id']; ?>)">
                                            <i class="fas fa-minus"></i>
                                        </button>
                                        <input type="number" class="form-control text-center quantity-input" 
                                               id="quantity-<?php echo $product['id']; ?>" value="1" min="1" max="<?php echo $product['stock']; ?>">
                                        <button class="btn btn-outline-secondary" type="button" onclick="increaseQuantity(<?php echo $product['id']; ?>)">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                    
                                    <button class="btn btn-primary btn-sm" onclick="addToCart(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>', <?php echo $product['price']; ?>, <?php echo $product['stock']; ?>)">
                                        <i class="fas fa-cart-plus me-1"></i>Tambah ke Keranjang
                                    </button>
                                    
                                    <button class="btn btn-success btn-sm" onclick="buyNow(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>', <?php echo $product['price']; ?>)">
                                        <i class="fas fa-bolt me-1"></i>Beli Sekarang
                                    </button>
                                    
                                <?php elseif ($product['stock'] == 0): ?>
                                    <button class="btn btn-secondary btn-sm" disabled>
                                        <i class="fas fa-times me-1"></i>Stok Habis
                                    </button>
                                    <button class="btn btn-outline-primary btn-sm" onclick="notifyWhenAvailable(<?php echo $product['id']; ?>)">
                                        <i class="fas fa-bell me-1"></i>Beritahu Saat Tersedia
                                    </button>
                                    
                                <?php elseif (!isset($_SESSION['user_id'])): ?>
                                    <a href="../auth/login.php" class="btn btn-primary btn-sm">
                                        <i class="fas fa-sign-in-alt me-1"></i>Login untuk Beli
                                    </a>
                                <?php endif; ?>
                                
                                <a href="product_detail.php?id=<?php echo $product['id']; ?>" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-eye me-1"></i>Lihat Detail
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Load More Button (if you want to implement pagination) -->
    <?php if (count($products) >= 12): ?>
    <div class="row mt-4">
        <div class="col-12 text-center">
            <button class="btn btn-outline-primary btn-lg" onclick="loadMoreProducts()">
                <i class="fas fa-plus me-2"></i>Muat Lebih Banyak
            </button>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Toast Notifications -->
<div class="toast-container position-fixed bottom-0 end-0 p-3">
    <div id="success-toast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="toast-header">
            <i class="fas fa-check-circle text-success me-2"></i>
            <strong class="me-auto">Berhasil!</strong>
            <small>Baru saja</small>
            <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div class="toast-body" id="success-message">
            Produk berhasil ditambahkan ke keranjang!
        </div>
    </div>
    
    <div id="error-toast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="toast-header">
            <i class="fas fa-exclamation-triangle text-danger me-2"></i>
            <strong class="me-auto">Error!</strong>
            <small>Baru saja</small>
            <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div class="toast-body" id="error-message">
            Terjadi kesalahan!
        </div>
    </div>
</div>

<style>
.card-product {
    transition: all 0.3s ease;
    border: none;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.card-product:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.product-image-container {
    position: relative;
    height: 200px;
    overflow: hidden;
    background-color: #f8f9fa;
}

.product-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.product-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.7);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.card-product:hover .product-overlay {
    opacity: 1;
}

.card-product:hover .product-image {
    transform: scale(1.1);
}

.overlay-content {
    text-align: center;
}

.product-quick-view {
    opacity: 0;
    transition: opacity 0.3s ease;
}

.card-product:hover .product-quick-view {
    opacity: 1;
}

.product-title {
    font-size: 1rem;
    font-weight: 600;
    line-height: 1.4;
    margin-bottom: 0.5rem;
}

.product-description {
    font-size: 0.875rem;
    line-height: 1.4;
    color: #666;
}

.product-price {
    font-weight: 700;
}

.product-stock {
    font-size: 0.75rem;
}

.stars i {
    font-size: 0.8rem;
}

.quantity-input {
    max-width: 60px;
}

.toast-container {
    z-index: 1055;
}

/* Loading state for images */
.product-image[data-loading="true"] {
    background: linear-gradient(90deg, #f0f0f0 25%, transparent 50%, #f0f0f0 75%);
    background-size: 200% 100%;
    animation: loading 1.5s infinite;
}

@keyframes loading {
    0% {
        background-position: 200% 0;
    }
    100% {
        background-position: -200% 0;
    }
}

/* Responsive adjustments */
@media (max-width: 576px) {
    .card-product .btn {
        font-size: 0.8rem;
        padding: 0.4rem 0.8rem;
    }
    
    .product-image-container {
        height: 180px;
    }
    
    .product-title {
        font-size: 0.9rem;
    }
    
    .product-description {
        font-size: 0.8rem;
    }
}

@media (max-width: 768px) {
    .card-product:hover {
        transform: none;
    }
    
    .product-overlay {
        display: none;
    }
    
    .product-quick-view {
        opacity: 1;
    }
}

/* Image error state */
.product-image[data-error="true"] {
    background-color: #f8f9fa;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='%236c757d' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Crect x='3' y='3' width='18' height='18' rx='2' ry='2'/%3E%3Ccircle cx='8.5' cy='8.5' r='1.5'/%3E%3Cpolyline points='21,15 16,10 5,21'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: center;
    background-size: 48px 48px;
}
</style>

<script>
// Initialize cart on page load
let cart = JSON.parse(localStorage.getItem('cart')) || [];

document.addEventListener('DOMContentLoaded', function() {
    updateCartStatus();
    updateCartCount();
    initializeImageLoading();
});

// Initialize image loading with better error handling
function initializeImageLoading() {
    const images = document.querySelectorAll('.product-image');
    images.forEach(img => {
        img.setAttribute('data-loading', 'true');
        
        img.addEventListener('load', function() {
            this.removeAttribute('data-loading');
        });
        
        img.addEventListener('error', function() {
            this.removeAttribute('data-loading');
            this.setAttribute('data-error', 'true');
        });
    });
}

function addToCart(productId, productName, productPrice, maxStock) {
    const quantityInput = document.getElementById(`quantity-${productId}`);
    const quantity = parseInt(quantityInput.value);
    
    // Validate quantity
    if (quantity < 1 || quantity > maxStock) {
        showToast('error', `Jumlah harus antara 1 dan ${maxStock}!`);
        return;
    }
    
    // Use server-side cart via AJAX
    fetch('add_to_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `product_id=${productId}&quantity=${quantity}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success message
            showToast('success', `${productName} berhasil ditambahkan ke keranjang!`);
            // Update navbar cart
            if (typeof refreshNavbarCart === 'function') {
                refreshNavbarCart();
            }
            // Reset quantity input
            quantityInput.value = 1;
        } else {
            showToast('error', data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('error', 'Terjadi kesalahan saat menambahkan produk ke keranjang');
    });
}

function buyNow(productId, productName, productPrice) {
    const quantityInput = document.getElementById(`quantity-${productId}`);
    const quantity = parseInt(quantityInput.value);
    
    // Create temporary cart for direct checkout
    const directItem = {
        id: productId,
        name: productName,
        price: productPrice,
        quantity: quantity
    };
    
    // Store in sessionStorage for checkout
    sessionStorage.setItem('directCheckout', JSON.stringify([directItem]));
    
    // Redirect to checkout
    window.location.href = 'checkout.php?direct=1';
}

function increaseQuantity(productId) {
    const input = document.getElementById(`quantity-${productId}`);
    const currentValue = parseInt(input.value);
    const maxValue = parseInt(input.max);
    
    if (currentValue < maxValue) {
        input.value = currentValue + 1;
    }
}

function decreaseQuantity(productId) {
    const input = document.getElementById(`quantity-${productId}`);
    const currentValue = parseInt(input.value);
    
    if (currentValue > 1) {
        input.value = currentValue - 1;
    }
}

function updateCartStatus() {
    const cartStatus = document.getElementById('cart-status');
    const cartSummary = document.getElementById('cart-summary');
    
    if (cart.length > 0) {
        const totalItems = cart.reduce((total, item) => total + item.quantity, 0);
        const totalPrice = cart.reduce((total, item) => total + (item.price * item.quantity), 0);
        
        cartSummary.innerHTML = `${totalItems} item dalam keranjang - Total: Rp ${number_format(totalPrice)}`;
        cartStatus.style.display = 'block';
    } else {
        cartStatus.style.display = 'none';
    }
}

function updateCartCount() {
    const count = cart.reduce((total, item) => total + item.quantity, 0);
    const cartCountElement = document.querySelector('.cart-counter');
    
    if (cartCountElement) {
        cartCountElement.textContent = count;
        if (count > 0) {
            cartCountElement.style.display = 'inline-block';
        } else {
            cartCountElement.style.display = 'none';
        }
    }
}

function clearCart() {
    if (confirm('Apakah Anda yakin ingin mengosongkan keranjang?')) {
        cart = [];
        localStorage.setItem('cart', JSON.stringify(cart));
        updateCartStatus();
        updateCartCount();
        showToast('success', 'Keranjang berhasil dikosongkan!');
    }
}

function notifyWhenAvailable(productId) {
    // This would typically send an AJAX request to register for notifications
    showToast('success', 'Anda akan diberitahu ketika produk tersedia kembali!');
}

function showToast(type, message) {
    const toastId = type === 'success' ? 'success-toast' : 'error-toast';
    const messageId = type === 'success' ? 'success-message' : 'error-message';
    
    document.getElementById(messageId).textContent = message;
    
    const toast = document.getElementById(toastId);
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
}

function number_format(number) {
    return new Intl.NumberFormat('id-ID').format(number);
}

// Auto-search functionality
let searchTimeout;
document.getElementById('search').addEventListener('input', function() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        if (this.value.length >= 3 || this.value.length === 0) {
            this.form.submit();
        }
    }, 500);
});

// Load more products (for pagination)
function loadMoreProducts() {
    // This would load more products via AJAX
    showToast('success', 'Fitur load more akan segera tersedia!');
}

// Lazy loading for images
if ('IntersectionObserver' in window) {
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                img.src = img.dataset.src || img.src;
                img.classList.remove('lazy');
                observer.unobserve(img);
            }
        });
    });

    document.querySelectorAll('.product-image').forEach(img => {
        imageObserver.observe(img);
    });
}
</script>

<?php include '../includes/footer.php'; ?>