<?php
session_start();
$page_title = 'Home - Toko Online';
include 'config/database.php';
include 'includes/header.php';
include 'includes/navbar.php';

// Get featured products
try {
    $stmt = $pdo->query("SELECT p.*, c.name as category_name FROM products p 
                         JOIN categories c ON p.category_id = c.id 
                         WHERE p.status = 'active' 
                         ORDER BY p.created_at DESC LIMIT 8");
    $featured_products = $stmt->fetchAll();
} catch(PDOException $e) {
    $featured_products = [];
}

// Show welcome message for logged in users
$welcome_message = '';
if (isset($_SESSION['user_id'])) {
    $welcome_message = "Selamat datang kembali, " . htmlspecialchars($_SESSION['full_name']) . "!";
}

// Show logout success message
if (isset($_GET['message']) && $_GET['message'] == 'logout_success') {
    echo "<div class='alert alert-success alert-dismissible fade show modern-alert' role='alert'>
            <i class='fas fa-check-circle me-2'></i>Anda berhasil logout. Terima kasih!
            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
          </div>";
}

// Improved function to get product image URL with better path handling
function getProductImage($image) {
    if (empty($image)) {
        return 'https://via.placeholder.com/400x300/f5f6fa/6c757d?text=No+Image';
    }
    
    // Define possible image paths to check
    $image_paths = [
        'uploads/products/' . $image,        
        'assets/images/products/' . $image,  
        'images/products/' . $image,         
        $image                               
    ];
    
    // Check each possible path
    foreach ($image_paths as $path) {
        if (file_exists($path)) {
            return $path;
        }
    }
    
    // If no image file exists, check if it's a URL
    if (filter_var($image, FILTER_VALIDATE_URL)) {
        return $image;
    }
    
    // Return placeholder if no image found
    return 'https://via.placeholder.com/400x300/f5f6fa/6c757d?text=No+Image';
}
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="hero-background">
        <div class="hero-overlay"></div>
        <div class="container">
            <div class="row align-items-center min-vh-75">
                <div class="col-lg-6">
                    <div class="hero-content">
                        <h1 class="hero-title">
                            <?php echo $welcome_message ? $welcome_message : 'Selamat Datang di Toko Online'; ?>
                        </h1>
                        <p class="hero-subtitle">Temukan produk berkualitas dengan harga terjangkau. Berbelanja mudah, aman, dan terpercaya untuk kebutuhan sehari-hari Anda.</p>
                        <div class="hero-actions">
                            <a href="pages/products.php" class="btn btn-primary btn-modern">
                                <i class="fas fa-shopping-bag me-2"></i>Mulai Belanja
                            </a>
                            <?php if (!isset($_SESSION['user_id'])): ?>
                            <a href="auth/register.php" class="btn btn-outline-dark btn-modern">
                                <i class="fas fa-user-plus me-2"></i>Daftar Gratis
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="hero-image">
                        <img src="logo1.png" alt="Hero Image" class="img-fluid">
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Featured Products -->
<section class="products-section">
    <div class="container">
        <div class="section-header text-center">
            <h2 class="section-title">Produk Unggulan</h2>
            <p class="section-subtitle">Koleksi terbaik kami yang dipilih khusus untuk Anda</p>
        </div>
        
        <div class="row">
            <?php if (empty($featured_products)): ?>
                <div class="col-12 text-center">
                    <div class="empty-state">
                        <i class="fas fa-box-open empty-icon"></i>
                        <h4 class="empty-title">Belum Ada Produk</h4>
                        <p class="empty-text">Produk akan segera hadir. Silakan import database terlebih dahulu.</p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($featured_products as $product): ?>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="product-card">
                        <div class="product-image-container">
                            <img src="<?php echo getProductImage($product['image']); ?>" 
                                 class="product-image" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 data-original-name="<?php echo htmlspecialchars($product['image']); ?>"
                                 onerror="handleImageError(this, '<?php echo urlencode($product['name']); ?>')">
                            
                            <!-- Stock Badge -->
                            <?php if ($product['stock'] == 0): ?>
                            <div class="product-badge badge-danger">
                                Stok Habis
                            </div>
                            <?php elseif ($product['stock'] < 10): ?>
                            <div class="product-badge badge-warning">
                                Stok <?php echo $product['stock']; ?>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Quick Action Overlay -->
                            <div class="product-overlay">
                                <a href="pages/product_detail.php?id=<?php echo $product['id']; ?>" 
                                   class="btn btn-sm btn-light btn-round">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <?php if ($product['stock'] > 0): ?>
                                <button class="btn btn-sm btn-primary btn-round" onclick="addToCart(<?php echo $product['id']; ?>)">
                                    <i class="fas fa-cart-plus"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="product-content">
                            <div class="product-category">
                                <?php echo htmlspecialchars($product['category_name']); ?>
                            </div>
                            <h5 class="product-title">
                                <?php echo htmlspecialchars($product['name']); ?>
                            </h5>
                            <p class="product-description">
                                <?php 
                                $description = htmlspecialchars($product['description']);
                                echo strlen($description) > 80 ? substr($description, 0, 80) . '...' : $description; 
                                ?>
                            </p>
                            <div class="product-footer">
                                <div class="product-price">
                                    Rp <?php echo number_format($product['price'], 0, ',', '.'); ?>
                                </div>
                                <div class="product-stock">
                                    <i class="fas fa-box me-1"></i><?php echo $product['stock']; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <?php if (!empty($featured_products)): ?>
        <div class="text-center mt-5">
            <a href="pages/products.php" class="btn btn-outline-primary btn-modern btn-lg">
                <i class="fas fa-th me-2"></i>Lihat Semua Produk
            </a>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- Features Section -->
<section class="features-section">
    <div class="container">
        <div class="section-header text-center">
            <h2 class="section-title">Mengapa Pilih Kami?</h2>
            <p class="section-subtitle">Komitmen kami untuk memberikan layanan terbaik</p>
        </div>
        
        <div class="row">
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-shipping-fast"></i>
                    </div>
                    <h5 class="feature-title">Pengiriman Cepat</h5>
                    <p class="feature-text">Pengiriman ke seluruh Indonesia dengan waktu yang cepat dan aman</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h5 class="feature-title">Aman Terpercaya</h5>
                    <p class="feature-text">Transaksi aman dengan sistem keamanan terdepan</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-headset"></i>
                    </div>
                    <h5 class="feature-title">Support 24/7</h5>
                    <p class="feature-text">Customer service siap membantu Anda 24 jam sehari</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-medal"></i>
                    </div>
                    <h5 class="feature-title">Kualitas Terjamin</h5>
                    <p class="feature-text">Produk berkualitas tinggi dengan garansi resmi</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Enhanced CSS -->
<style>
:root {
    --primary-color: #2d3436;
    --secondary-color: #636e72;
    --accent-color: #74b9ff;
    --light-gray: #f8f9fa;
    --medium-gray: #e9ecef;
    --dark-gray: #495057;
    --white: #ffffff;
    --shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
    --shadow-hover: 0 8px 25px rgba(0, 0, 0, 0.15);
    --border-radius: 12px;
    --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Hero Section */
.hero-section {
    position: relative;
    background: linear-gradient(135deg, var(--light-gray) 0%, var(--white) 100%);
    padding: 0;
}

.hero-background {
    position: relative;
    padding: 100px 0;
}

.hero-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: radial-gradient(circle at 30% 20%, rgba(116, 185, 255, 0.1) 0%, transparent 50%);
}

.min-vh-75 {
    min-height: 75vh;
}

.hero-content {
    z-index: 2;
    position: relative;
}

.hero-title {
    font-size: 3.5rem;
    font-weight: 700;
    color: var(--primary-color);
    line-height: 1.2;
    margin-bottom: 1.5rem;
    letter-spacing: -0.02em;
}

.hero-subtitle {
    font-size: 1.25rem;
    color: var(--secondary-color);
    line-height: 1.6;
    margin-bottom: 2.5rem;
    font-weight: 400;
}

.hero-actions {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
}

.hero-image {
    text-align: center;
    position: relative;
    z-index: 1;
}

.hero-image img {
    max-width: 100%;
    height: auto;
    filter: drop-shadow(0 20px 40px rgba(0, 0, 0, 0.1));
}

/* Button Styles */
.btn-modern {
    padding: 14px 32px;
    font-weight: 600;
    font-size: 1rem;
    border-radius: var(--border-radius);
    text-transform: none;
    letter-spacing: 0.025em;
    transition: var(--transition);
    border: 2px solid transparent;
    position: relative;
    overflow: hidden;
}

.btn-primary.btn-modern {
    background: var(--primary-color);
    border-color: var(--primary-color);
    color: var(--white);
}

.btn-primary.btn-modern:hover {
    background: var(--dark-gray);
    border-color: var(--dark-gray);
    transform: translateY(-2px);
    box-shadow: var(--shadow-hover);
}

.btn-outline-dark.btn-modern {
    background: transparent;
    border-color: var(--primary-color);
    color: var(--primary-color);
}

.btn-outline-dark.btn-modern:hover {
    background: var(--primary-color);
    border-color: var(--primary-color);
    color: var(--white);
    transform: translateY(-2px);
}

.btn-outline-primary.btn-modern {
    border-color: var(--accent-color);
    color: var(--accent-color);
}

.btn-outline-primary.btn-modern:hover {
    background: var(--accent-color);
    border-color: var(--accent-color);
    transform: translateY(-2px);
}

.btn-round {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0;
    margin: 0 4px;
}

/* Sections */
.products-section,
.features-section {
    padding: 100px 0;
}

.features-section {
    background-color: var(--light-gray);
}

.section-header {
    margin-bottom: 4rem;
}

.section-title {
    font-size: 2.5rem;
    font-weight: 700;
    color: var(--primary-color);
    margin-bottom: 1rem;
    letter-spacing: -0.02em;
}

.section-subtitle {
    font-size: 1.1rem;
    color: var(--secondary-color);
    margin-bottom: 0;
    font-weight: 400;
}

/* Product Cards */
.product-card {
    background: var(--white);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    transition: var(--transition);
    overflow: hidden;
    height: 100%;
    border: 1px solid var(--medium-gray);
}

.product-card:hover {
    transform: translateY(-8px);
    box-shadow: var(--shadow-hover);
    border-color: transparent;
}

.product-image-container {
    position: relative;
    height: 240px;
    overflow: hidden;
    background: var(--light-gray);
}

.product-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: var(--transition);
}

.product-card:hover .product-image {
    transform: scale(1.05);
}

.product-badge {
    position: absolute;
    top: 12px;
    right: 12px;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    z-index: 2;
}

.badge-danger {
    background: #e74c3c;
    color: white;
}

.badge-warning {
    background: #f39c12;
    color: white;
}

.product-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(45, 52, 54, 0.8);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    opacity: 0;
    transition: var(--transition);
}

.product-card:hover .product-overlay {
    opacity: 1;
}

.product-content {
    padding: 1.5rem;
    display: flex;
    flex-direction: column;
    flex-grow: 1;
}

.product-category {
    font-size: 0.75rem;
    color: var(--accent-color);
    text-transform: uppercase;
    letter-spacing: 0.1em;
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.product-title {
    font-size: 1.1rem;
    font-weight: 600;
    color: var(--primary-color);
    margin-bottom: 0.75rem;
    line-height: 1.3;
}

.product-description {
    color: var(--secondary-color);
    font-size: 0.9rem;
    line-height: 1.5;
    margin-bottom: 1rem;
    flex-grow: 1;
}

.product-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: auto;
}

.product-price {
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--primary-color);
}

.product-stock {
    font-size: 0.85rem;
    color: var(--secondary-color);
    font-weight: 500;
}

/* Feature Cards */
.feature-card {
    text-align: center;
    padding: 2rem 1rem;
    transition: var(--transition);
    border-radius: var(--border-radius);
    background: var(--white);
    height: 100%;
    border: 1px solid transparent;
}

.feature-card:hover {
    transform: translateY(-4px);
    box-shadow: var(--shadow-hover);
    border-color: var(--medium-gray);
}

.feature-icon {
    width: 80px;
    height: 80px;
    margin: 0 auto 1.5rem;
    background: linear-gradient(135deg, var(--accent-color), var(--primary-color));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.75rem;
}

.feature-title {
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--primary-color);
    margin-bottom: 1rem;
}

.feature-text {
    color: var(--secondary-color);
    line-height: 1.6;
    margin-bottom: 0;
}

/* Empty State */
.empty-state {
    padding: 4rem 2rem;
}

.empty-icon {
    font-size: 4rem;
    color: var(--secondary-color);
    margin-bottom: 1.5rem;
    opacity: 0.5;
}

.empty-title {
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--primary-color);
    margin-bottom: 0.5rem;
}

.empty-text {
    color: var(--secondary-color);
    margin-bottom: 0;
}

/* Alert Styles */
.modern-alert {
    border: none;
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    border-left: 4px solid #28a745;
}

/* Responsive Design */
@media (max-width: 992px) {
    .hero-title {
        font-size: 2.5rem;
    }
    
    .section-title {
        font-size: 2rem;
    }
    
    .products-section,
    .features-section {
        padding: 60px 0;
    }
    
    .hero-background {
        padding: 60px 0;
    }
}

@media (max-width: 768px) {
    .hero-title {
        font-size: 2rem;
    }
    
    .hero-subtitle {
        font-size: 1.1rem;
    }
    
    .hero-actions {
        justify-content: center;
    }
    
    .btn-modern {
        padding: 12px 24px;
        font-size: 0.9rem;
    }
    
    .product-image-container {
        height: 200px;
    }
    
    .section-header {
        margin-bottom: 2.5rem;
    }
    
    .products-section,
    .features-section {
        padding: 40px 0;
    }
}

@media (max-width: 576px) {
    .hero-actions {
        flex-direction: column;
        align-items: center;
    }
    
    .btn-modern {
        width: 100%;
        max-width: 280px;
    }
    
    .product-content {
        padding: 1.25rem;
    }
    
    .feature-card {
        padding: 1.5rem 1rem;
    }
}

/* Loading and Animation States */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.product-card,
.feature-card {
    animation: fadeInUp 0.6s ease-out;
}

.product-card:nth-child(1) { animation-delay: 0.1s; }
.product-card:nth-child(2) { animation-delay: 0.2s; }
.product-card:nth-child(3) { animation-delay: 0.3s; }
.product-card:nth-child(4) { animation-delay: 0.4s; }

/* Focus States */
.product-card:focus-within,
.feature-card:focus-within {
    outline: 2px solid var(--accent-color);
    outline-offset: 2px;
}

.btn:focus {
    outline: none;
    box-shadow: 0 0 0 3px rgba(116, 185, 255, 0.3);
}

/* Print Styles */
@media print {
    .hero-section,
    .features-section {
        background: none !important;
    }
    
    .product-card,
    .feature-card {
        box-shadow: none;
        border: 1px solid var(--medium-gray);
        break-inside: avoid;
    }
    
    .btn,
    .product-overlay {
        display: none !important;
    }
}
</style>

<script>
// Function to handle image loading errors with multiple fallback attempts
function handleImageError(img, productName) {
    if (!img.dataset.retryCount) {
        img.dataset.retryCount = '0';
    }
    
    const retryCount = parseInt(img.dataset.retryCount);
    const originalName = img.dataset.originalName;
    
    if (retryCount < 3 && originalName) {
        const altPaths = [
            'uploads/products/' + originalName,
            'assets/images/products/' + originalName,
            'images/products/' + originalName
        ];
        
        if (retryCount < altPaths.length) {
            img.src = altPaths[retryCount];
            img.dataset.retryCount = (retryCount + 1).toString();
            return;
        }
    }
    
    img.src = 'https://via.placeholder.com/400x300/f5f6fa/6c757d?text=' + encodeURIComponent(productName || 'No Image');
    img.classList.add('placeholder-image');
}

// Function to add product to cart
function addToCart(productId) {
    <?php if (isset($_SESSION['user_id'])): ?>
        const button = event.target.closest('button');
        const originalContent = button.innerHTML;
        
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        button.disabled = true;
        
        fetch('pages/add_to_cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'product_id=' + productId + '&quantity=1'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('Produk berhasil ditambahkan ke keranjang!', 'success');
                if (typeof refreshNavbarCart === 'function') {
                    refreshNavbarCart();
                }
            } else {
                showAlert('Gagal menambahkan produk ke keranjang: ' + data.message, 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Terjadi kesalahan saat menambahkan produk ke keranjang', 'danger');
        })
        .finally(() => {
            button.innerHTML = originalContent;
            button.disabled = false;
        });
    <?php else: ?>
        showAlert('Silakan login terlebih dahulu untuk menambahkan produk ke keranjang', 'warning');
        setTimeout(() => {
            window.location.href = 'auth/login.php';
        }, 2000);
    <?php endif; ?>
}

// Function to show alert messages
function showAlert(message, type = 'info') {
    const alertContainer = document.createElement('div');
    alertContainer.className = `alert alert-${type} alert-dismissible fade show modern-alert position-fixed`;
    alertContainer.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 320px; max-width: 400px;';
    
    const iconMap = {
        'success': 'check-circle',
        'danger': 'exclamation-circle',
        'warning': 'exclamation-triangle',
        'info': 'info-circle'
    };
    
    alertContainer.innerHTML = `
        <i class="fas fa-${iconMap[type]} me-2"></i>
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(alertContainer);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (alertContainer.parentNode) {
            alertContainer.remove();
        }
    }, 5000);
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Bootstrap tooltips
    if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }
    
    // Preload images for better performance
    const images = document.querySelectorAll('.product-image');
    images.forEach(img => {
        if (img.src && !img.src.includes('placeholder')) {
            const preloadImg = new Image();
            preloadImg.src = img.src;
        }
    });
    
    // Add smooth scroll behavior
    document.documentElement.style.scrollBehavior = 'smooth';
    
    // Intersection Observer for animations
    if ('IntersectionObserver' in window) {
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);
        
        // Observe elements for animation
        document.querySelectorAll('.product-card, .feature-card').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(30px)';
            el.style.transition = 'opacity 0.6s ease-out, transform 0.6s ease-out';
            observer.observe(el);
        });
    }
    
    // Lazy loading for images
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                if (img.dataset.src) {
                    img.src = img.dataset.src;
                    img.removeAttribute('data-src');
                    observer.unobserve(img);
                }
            }
        });
    });
    
    document.querySelectorAll('img[data-src]').forEach(img => {
        imageObserver.observe(img);
    });
});

// Handle window resize for responsive adjustments
window.addEventListener('resize', debounce(function() {
    // Adjust hero height on mobile
    const hero = document.querySelector('.hero-section');
    if (window.innerWidth < 768) {
        hero.style.minHeight = 'auto';
    } else {
        hero.style.minHeight = '';
    }
}, 250));

// Debounce function for performance
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Parallax effect disabled - hero content stays fixed during scroll
// No parallax movement for hero section

// Enhanced cart functionality
function updateCartUI(data) {
    if (data.cart_count !== undefined) {
        const cartBadges = document.querySelectorAll('.cart-count');
        cartBadges.forEach(badge => {
            badge.textContent = data.cart_count;
            if (data.cart_count > 0) {
                badge.style.display = 'inline-block';
            } else {
                badge.style.display = 'none';
            }
        });
    }
}

// Product card hover effects
document.addEventListener('DOMContentLoaded', function() {
    const productCards = document.querySelectorAll('.product-card');
    
    productCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-8px) scale(1.02)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });
});

// Loading state management
function setLoadingState(element, loading = true) {
    if (loading) {
        element.dataset.originalContent = element.innerHTML;
        element.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        element.disabled = true;
        element.classList.add('loading');
    } else {
        element.innerHTML = element.dataset.originalContent || element.innerHTML;
        element.disabled = false;
        element.classList.remove('loading');
    }
}

// Enhanced error handling
window.addEventListener('error', function(e) {
    console.error('JavaScript error:', e.error);
});

window.addEventListener('unhandledrejection', function(e) {
    console.error('Unhandled promise rejection:', e.reason);
});
</script>

<?php include 'includes/footer.php'; ?>