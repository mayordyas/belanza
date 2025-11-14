<?php
session_start();
$page_title = 'Detail Produk - Toko Online';
include '../config/database.php';

$product_id = $_GET['id'] ?? 0;

if (!$product_id) {
    header('Location: products.php');
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name 
                          FROM products p 
                          JOIN categories c ON p.category_id = c.id 
                          WHERE p.id = ? AND p.status = 'active'");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        header('Location: products.php');
        exit;
    }
    
    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name 
                          FROM products p 
                          JOIN categories c ON p.category_id = c.id 
                          WHERE p.category_id = ? AND p.id != ? AND p.status = 'active' 
                          ORDER BY RAND() LIMIT 4");
    $stmt->execute([$product['category_id'], $product_id]);
    $related_products = $stmt->fetchAll();
    
} catch(PDOException $e) {
    header('Location: products.php');
    exit;
}

function getProductImageUrl($product) {
    if (!empty($product['image']) && file_exists('../' . $product['image'])) {
        return '../' . $product['image'];
    }
    return 'https://via.placeholder.com/500x500/f8f9fa/6c757d?text=' . urlencode(substr($product['name'], 0, 15));
}

function getProductImages($product) {
    $images = [];
    $mainImage = getProductImageUrl($product);
    $images[] = $mainImage;
    
    return $images;
}

$productImages = getProductImages($product);
$page_title = $product['name'] . ' - Toko Online';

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

.breadcrumb {
    background: #FFFFFF;
    border-radius: 8px;
    padding: 15px 20px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.breadcrumb-item a {
    color: #3B82F6;
    text-decoration: none;
}

.breadcrumb-item.active {
    color: #6c757d;
}

.main-image {
    position: relative;
    height: 450px;
    overflow: hidden;
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.1);
    background: #FFFFFF;
}

.main-product-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.main-product-image:hover {
    transform: scale(1.05);
}

.thumbnail-images {
    display: flex;
    gap: 10px;
    margin-top: 15px;
    flex-wrap: wrap;
}

.thumbnail-img {
    width: 80px;
    height: 80px;
    object-fit: cover;
    border-radius: 8px;
    cursor: pointer;
    border: 2px solid transparent;
    transition: all 0.3s ease;
    background: #FFFFFF;
}

.thumbnail-img:hover {
    opacity: 0.8;
    border-color: #3B82F6;
}

.thumbnail-img.active {
    border-color: #3B82F6;
    box-shadow: 0 0 8px rgba(59, 130, 246, 0.5);
}

.product-info {
    background: #FFFFFF;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.05);
}

.product-info h1 {
    color: #212529;
    font-weight: 700;
}

.badge {
    border-radius: 6px;
    font-weight: 600;
    font-size: 0.85rem;
}

.badge.bg-secondary {
    background: #6c757d !important;
}

.badge.bg-success {
    background: #28A745 !important;
}

.badge.bg-warning {
    background: #FF9500 !important;
}

.badge.bg-danger {
    background: #FF6B6B !important;
}

.product-rating {
    color: #212529;
}

.stars i {
    color: #FF9500;
    font-size: 0.95rem;
}

.product-price h3 {
    color: #3B82F6;
    font-weight: 700;
}

.stock-info {
    color: #212529;
    background: #F8F9FA;
    padding: 15px;
    border-radius: 8px;
    border-left: 4px solid #3B82F6;
}

.stock-info i {
    color: #3B82F6;
}

.product-description {
    color: #212529;
}

.product-description h5 {
    color: #212529;
    font-weight: 700;
}

.product-description p {
    color: #6c757d;
}

.product-actions {
    border: 1px solid #E9ECEF;
    border-radius: 12px;
    padding: 20px;
    background: #F8F9FA;
}

.product-actions .input-group {
    max-width: 150px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    border-radius: 8px;
    overflow: hidden;
}

.product-actions input[type="number"] {
    background: #FFFFFF;
    border: 1px solid #DEE2E6;
    border-left: none;
    border-right: none;
    height: 48px;
    font-weight: 600;
    font-size: 16px;
    -moz-appearance: textfield;
}

.product-actions input[type="number"]::-webkit-outer-spin-button,
.product-actions input[type="number"]::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

.product-actions input[type="number"]:focus {
    background: #FFFFFF;
    border-color: #3B82F6;
    box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25);
    outline: none;
}

.product-actions .btn-outline-secondary {
    height: 48px;
    width: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #3B82F6;
    border-color: #DEE2E6;
    background: #FFFFFF;
    font-size: 14px;
    transition: all 0.2s ease;
}

.product-actions .btn-outline-secondary:hover:not(:disabled),
.product-actions .btn-outline-secondary:focus:not(:disabled) {
    color: #FFFFFF;
    background: #3B82F6;
    border-color: #3B82F6;
    transform: scale(1.05);
}

.product-actions .btn-outline-secondary:disabled {
    cursor: not-allowed;
    opacity: 0.5;
    transform: none;
}

.btn-primary {
    background: #3B82F6;
    border: none;
    font-weight: 600;
}

.btn-primary:hover {
    background: #2563EB;
}

.btn-success {
    background: #28A745;
    border: none;
    font-weight: 600;
}

.btn-success:hover {
    background: #218838;
}

.product-features {
    background: #F8F9FA;
    padding: 20px;
    border-radius: 8px;
}

.product-features h5 {
    color: #212529;
    font-weight: 700;
}

.product-features small {
    color: #6c757d;
}

.product-features i {
    font-size: 1.2rem;
}

.card {
    background: #FFFFFF;
    border: 1px solid #DEE2E6;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.card-header {
    background: #3B82F6;
    border: none;
    padding: 20px;
}

.nav-tabs {
    border: none;
}

.nav-tabs .nav-link {
    color: #6c757d;
    font-weight: 500;
    border: none;
    border-bottom: 3px solid transparent;
}

.nav-tabs .nav-link.active {
    background: transparent;
    border-bottom-color: #3B82F6;
    color: #3B82F6;
    font-weight: 600;
}

.tab-content {
    color: #212529;
}

.tab-content h5 {
    color: #212529;
    font-weight: 700;
}

.tab-content h6 {
    color: #212529;
    font-weight: 600;
}

.table-striped tbody tr:nth-of-type(odd) {
    background: #F8F9FA;
}

.table td {
    color: #212529;
    border-color: #DEE2E6;
}

.reviews-list {
    border-top: 1px solid #DEE2E6;
}

.reviews-list .border-bottom {
    border-color: #DEE2E6 !important;
}

.reviews-list h6 {
    color: #212529;
}

.reviews-list p {
    color: #6c757d;
}

.progress {
    background: #E9ECEF;
}

.progress-bar {
    background: #FF9500 !important;
}

.card-product {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    border: 1px solid #DEE2E6;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.card-product:hover {
    transform: translateY(-8px);
    box-shadow: 0 8px 24px rgba(59, 130, 246, 0.2);
    border-color: #3B82F6;
}

.card-product .card-title {
    color: #212529;
    font-weight: 600;
}

.card-product .card-text {
    color: #6c757d;
}

.card-product .btn-outline-primary {
    color: #3B82F6;
    border-color: #3B82F6;
}

.card-product .btn-outline-primary:hover {
    background: #3B82F6;
    color: #FFFFFF;
}

.modal-content {
    background: #FFFFFF;
    border-radius: 12px;
}

.modal-header {
    border-bottom: 1px solid #DEE2E6;
}

.modal-title {
    color: #212529;
    font-weight: 600;
}

.toast {
    background: #FFFFFF;
    border: none;
    border-radius: 12px;
    box-shadow: 0 8px 32px rgba(59, 130, 246, 0.15);
    border-left: 4px solid #3B82F6;
    backdrop-filter: blur(10px);
    animation: slideInRight 0.4s ease-out;
}

.toast-header {
    background: transparent;
    border-bottom: none;
    padding: 16px 20px 8px 20px;
}

.toast-body {
    padding: 8px 20px 16px 20px;
    font-weight: 500;
    color: #374151;
}

.toast .btn-close {
    margin: 0;
    padding: 0.5rem;
}

@keyframes slideInRight {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

.toast.success {
    border-left-color: #10B981;
}

.toast.error {
    border-left-color: #EF4444;
}

.toast-header .fas {
    font-size: 1.1rem;
}

.toast-header strong {
    font-weight: 600;
    color: #111827;
}

@media (max-width: 768px) {
    .main-image {
        height: 300px;
    }
    
    .product-info {
        margin-top: 20px;
    }
    
    .product-actions .col-md-4,
    .product-actions .col-md-8 {
        width: 100%;
    }
    
    .product-actions .col-md-4 {
        margin-bottom: 15px;
    }
    
    .thumbnail-img {
        width: 70px;
        height: 70px;
    }
}
</style>

<div class="container mt-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="../index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="products.php">Produk</a></li>
            <li class="breadcrumb-item"><a href="products.php?category=<?php echo $product['category_id']; ?>"><?php echo htmlspecialchars($product['category_name']); ?></a></li>
            <li class="breadcrumb-item active"><?php echo htmlspecialchars($product['name']); ?></li>
        </ol>
    </nav>

    <!-- Product Content -->
    <div class="row mb-5">
        <!-- Product Images -->
        <div class="col-lg-6 mb-4">
            <div class="main-image position-relative">
                <img src="<?php echo $productImages[0]; ?>" 
                     alt="<?php echo htmlspecialchars($product['name']); ?>" 
                     class="main-product-image" 
                     id="main-product-image"
                     loading="lazy"
                     onerror="this.onerror=null; this.src='https://via.placeholder.com/500x500/f8f9fa/6c757d?text=<?php echo urlencode(substr($product['name'], 0, 10)); ?>';">
                
                <?php if ($product['stock'] == 0): ?>
                <div class="position-absolute top-0 end-0 m-3">
                    <span class="badge bg-danger fs-6 p-2">
                        <i class="fas fa-times me-1"></i>Stok Habis
                    </span>
                </div>
                <?php elseif ($product['stock'] < 10): ?>
                <div class="position-absolute top-0 end-0 m-3">
                    <span class="badge bg-warning fs-6 p-2">
                        <i class="fas fa-exclamation-triangle me-1"></i>Stok Terbatas
                    </span>
                </div>
                <?php endif; ?>

                <div class="position-absolute top-0 start-0 m-3">
                    <button class="btn btn-light btn-sm rounded-circle" onclick="toggleImageZoom()" title="Zoom">
                        <i class="fas fa-search-plus"></i>
                    </button>
                </div>
            </div>
            
            <!-- Thumbnails -->
            <div class="thumbnail-images">
                <?php foreach ($productImages as $index => $image): ?>
                <img src="<?php echo $image; ?>" 
                     class="thumbnail-img <?php echo $index === 0 ? 'active' : ''; ?>" 
                     alt="Thumbnail <?php echo $index + 1; ?>"
                     onclick="changeMainImage('<?php echo $image; ?>', this)"
                     onerror="this.onerror=null; this.src='https://via.placeholder.com/80x80/f8f9fa/6c757d?text=<?php echo $index + 1; ?>';">
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Product Information -->
        <div class="col-lg-6">
            <div class="product-info">
                <h1 class="mb-3"><?php echo htmlspecialchars($product['name']); ?></h1>
                
                <div class="mb-3">
                    <span class="badge bg-secondary me-2">
                        <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($product['category_name']); ?>
                    </span>
                    <span class="text-muted">SKU: PRD<?php echo str_pad($product['id'], 3, '0', STR_PAD_LEFT); ?></span>
                </div>

                <!-- Rating -->
                <div class="product-rating mb-3">
                    <div class="d-flex align-items-center">
                        <div class="stars me-2">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star-half-alt"></i>
                        </div>
                        <span class="text-muted">(4.5/5 dari 127 ulasan)</span>
                    </div>
                </div>

                <!-- Price -->
                <div class="product-price mb-4">
                    <h3 class="mb-0">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></h3>
                    <small class="text-muted text-decoration-line-through">
                        Rp <?php echo number_format($product['price'] * 1.2, 0, ',', '.'); ?>
                    </small>
                    <span class="badge bg-success ms-2">Hemat 20%</span>
                </div>

                <!-- Stock Info -->
                <div class="stock-info mb-4">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-box me-2"></i>
                        <span class="fw-bold me-2">Stok:</span>
                        <span class="<?php echo $product['stock'] > 10 ? 'text-success' : ($product['stock'] > 0 ? 'text-warning' : 'text-danger'); ?>">
                            <?php echo $product['stock']; ?> unit tersisa
                        </span>
                    </div>
                </div>

                <!-- Description -->
                <div class="product-description mb-4">
                    <h5 class="mb-3">Deskripsi Produk</h5>
                    <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                </div>

                <!-- Quantity & Actions -->
                <?php if ($product['stock'] > 0): ?>
                <div class="product-actions mb-4">
                    <div class="row align-items-end g-3">
                        <div class="col-md-4">
                            <label for="quantity" class="form-label fw-bold mb-2">Jumlah:</label>
                            <div class="input-group">
                                <button class="btn btn-outline-secondary" type="button" onclick="decreaseQuantity()">
                                    <i class="fas fa-minus"></i>
                                </button>
                                <input type="number" class="form-control text-center" id="quantity" value="1" 
                                       min="1" max="<?php echo $product['stock']; ?>" onchange="validateQuantity()">
                                <button class="btn btn-outline-secondary" type="button" onclick="increaseQuantity()">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="d-grid">
                                <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] == 'customer'): ?>
                                <button class="btn btn-primary btn-lg" onclick="addToCart(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>', <?php echo $product['price']; ?>, <?php echo $product['stock']; ?>)">
                                    <i class="fas fa-cart-plus me-2"></i>Tambah ke Keranjang
                                </button>
                                <?php elseif (!isset($_SESSION['user_id'])): ?>
                                <a href="../auth/login.php" class="btn btn-primary btn-lg">
                                    <i class="fas fa-sign-in-alt me-2"></i>Login untuk Berbelanja
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] == 'customer'): ?>
                <button class="btn btn-success btn-lg w-100 mb-4" onclick="buyNow(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>', <?php echo $product['price']; ?>)">
                    <i class="fas fa-bolt me-2"></i>Beli Sekarang
                </button>
                <?php endif; ?>
                <?php endif; ?>

                <!-- Features -->
                <div class="product-features">
                    <h5 class="mb-3">Keunggulan Produk</h5>
                    <div class="row">
                        <div class="col-6 mb-2">
                            <i class="fas fa-shield-alt text-success me-2"></i>
                            <small>Garansi Resmi</small>
                        </div>
                        <div class="col-6 mb-2">
                            <i class="fas fa-shipping-fast text-primary me-2"></i>
                            <small>Gratis Ongkir</small>
                        </div>
                        <div class="col-6 mb-2">
                            <i class="fas fa-undo" style="color: #0dcaf0;"></i>
                            <small class="ms-2">30 Hari Return</small>
                        </div>
                        <div class="col-6 mb-2">
                            <i class="fas fa-certificate text-warning me-2"></i>
                            <small>Kualitas Terjamin</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Details Tabs -->
    <div class="row mb-5">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <ul class="nav nav-tabs card-header-tabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="description-tab" data-bs-toggle="tab" 
                                    data-bs-target="#description" type="button" role="tab">
                                <i class="fas fa-info-circle me-2"></i>Detail
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="specifications-tab" data-bs-toggle="tab" 
                                    data-bs-target="#specifications" type="button" role="tab">
                                <i class="fas fa-list-ul me-2"></i>Spesifikasi
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="reviews-tab" data-bs-toggle="tab" 
                                    data-bs-target="#reviews" type="button" role="tab">
                                <i class="fas fa-star me-2"></i>Ulasan (127)
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="shipping-tab" data-bs-toggle="tab" 
                                    data-bs-target="#shipping" type="button" role="tab">
                                <i class="fas fa-truck me-2"></i>Pengiriman
                            </button>
                        </li>
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content" id="productTabsContent">
                        <!-- Description Tab -->
                        <div class="tab-pane fade show active" id="description" role="tabpanel">
                            <h5 class="mb-3">Deskripsi Lengkap</h5>
                            <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                            
                            <h6 class="mt-4 mb-3">Fitur Utama:</h6>
                            <ul class="text-muted">
                                <li>Kualitas premium dengan bahan berkualitas tinggi</li>
                                <li>Desain modern dan ergonomis</li>
                                <li>Mudah digunakan dan dipelihara</li>
                                <li>Cocok untuk berbagai kebutuhan</li>
                            </ul>
                        </div>

                        <!-- Specifications Tab -->
                        <div class="tab-pane fade" id="specifications" role="tabpanel">
                            <h5 class="mb-3">Spesifikasi Produk</h5>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <tbody>
                                        <tr>
                                            <td class="fw-bold">Kategori</td>
                                            <td><?php echo htmlspecialchars($product['category_name']); ?></td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">SKU</td>
                                            <td>PRD<?php echo str_pad($product['id'], 3, '0', STR_PAD_LEFT); ?></td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">Berat</td>
                                            <td>1.2 kg</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">Dimensi</td>
                                            <td>30 x 20 x 15 cm</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">Material</td>
                                            <td>Premium Quality Material</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-bold">Garansi</td>
                                            <td>1 Tahun Garansi Resmi</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Reviews Tab -->
                        <div class="tab-pane fade" id="reviews" role="tabpanel">
                            <h5 class="mb-4">Ulasan Pelanggan</h5>
                            
                            <!-- Review Summary -->
                            <div class="row mb-4">
                                <div class="col-md-3 text-center">
                                    <h2 class="text-warning fw-bold">4.5</h2>
                                    <div class="stars mb-2">
                                        <i class="fas fa-star"></i>
                                        <i class="fas fa-star"></i>
                                        <i class="fas fa-star"></i>
                                        <i class="fas fa-star"></i>
                                        <i class="fas fa-star-half-alt"></i>
                                    </div>
                                    <small class="text-muted">127 ulasan</small>
                                </div>
                                <div class="col-md-9">
                                    <div class="row align-items-center mb-2">
                                        <div class="col-2">5 <i class="fas fa-star"></i></div>
                                        <div class="col-8">
                                            <div class="progress" style="height: 8px;">
                                                <div class="progress-bar" style="width: 60%"></div>
                                            </div>
                                        </div>
                                        <div class="col-2 text-end">76</div>
                                    </div>
                                    <div class="row align-items-center mb-2">
                                        <div class="col-2">4 <i class="fas fa-star"></i></div>
                                        <div class="col-8">
                                            <div class="progress" style="height: 8px;">
                                                <div class="progress-bar" style="width: 30%"></div>
                                            </div>
                                        </div>
                                        <div class="col-2 text-end">38</div>
                                    </div>
                                    <div class="row align-items-center mb-2">
                                        <div class="col-2">3 <i class="fas fa-star"></i></div>
                                        <div class="col-8">
                                            <div class="progress" style="height: 8px;">
                                                <div class="progress-bar" style="width: 8%"></div>
                                            </div>
                                        </div>
                                        <div class="col-2 text-end">10</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Individual Reviews -->
                            <div class="reviews-list">
                                <div class="border-bottom pb-3 mb-3">
                                    <div class="d-flex align-items-center mb-2">
                                        <img src="https://via.placeholder.com/40x40/007bff/ffffff?text=A" 
                                             class="rounded-circle me-3" alt="User" style="width: 40px; height: 40px;">
                                        <div>
                                            <h6 class="mb-0">Ahmad Syahrul</h6>
                                            <div class="stars">
                                                <i class="fas fa-star"></i>
                                                <i class="fas fa-star"></i>
                                                <i class="fas fa-star"></i>
                                                <i class="fas fa-star"></i>
                                                <i class="far fa-star"></i>
                                            </div>
                                        </div>
                                        <small class="text-muted ms-auto">1 minggu yang lalu</small>
                                    </div>
                                    <p class="mb-0 text-muted">Kualitas bagus, tapi pengiriman agak lama. Overall puas dengan produknya.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Shipping Tab -->
                        <div class="tab-pane fade" id="shipping" role="tabpanel">
                            <h5 class="mb-4">Informasi Pengiriman</h5>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="fw-bold mb-3">Pilihan Pengiriman:</h6>
                                    <ul class="list-unstyled">
                                        <li class="mb-3">
                                            <i class="fas fa-truck text-primary me-2"></i>
                                            <strong>Reguler (3-5 hari kerja)</strong> - Rp 15.000
                                        </li>
                                        <li class="mb-3">
                                            <i class="fas fa-shipping-fast text-success me-2"></i>
                                            <strong>Express (1-2 hari kerja)</strong> - Rp 25.000
                                        </li>
                                        <li class="mb-3">
                                            <i class="fas fa-bolt text-warning me-2"></i>
                                            <strong>Same Day</strong> - Rp 50.000
                                        </li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="fw-bold mb-3">Kebijakan Pengiriman:</h6>
                                    <ul class="small text-muted">
                                        <li>Gratis ongkir untuk pembelian minimal Rp 100.000</li>
                                        <li>Barang dikirim dari Jakarta</li>
                                        <li>Pengiriman dilakukan setiap hari Senin-Sabtu</li>
                                        <li>Nomor resi akan dikirim via email/SMS</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Related Products -->
    <?php if (!empty($related_products)): ?>
    <div class="row mb-5">
        <div class="col-12">
            <h3 class="fw-bold mb-4" style="color: #212529;">Produk Serupa</h3>
            <div class="row">
                <?php foreach ($related_products as $related): ?>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="card card-product h-100">
                        <div style="height: 200px; overflow: hidden; background: #F8F9FA;">
                            <img src="<?php echo getProductImageUrl($related); ?>" 
                                 class="w-100 h-100" 
                                 alt="<?php echo htmlspecialchars($related['name']); ?>" 
                                 style="object-fit: cover;"
                                 loading="lazy"
                                 onerror="this.onerror=null; this.src='https://via.placeholder.com/300x200/f8f9fa/6c757d?text=<?php echo urlencode(substr($related['name'], 0, 10)); ?>';">
                        </div>
                        <div class="card-body d-flex flex-column">
                            <h6 class="card-title mb-1"><?php echo htmlspecialchars($related['name']); ?></h6>
                            <p class="card-text text-muted small mb-2">
                                <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($related['category_name']); ?>
                            </p>
                            <div class="mt-auto">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="h6 text-primary mb-0" style="color: #3B82F6;">
                                        Rp <?php echo number_format($related['price'], 0, ',', '.'); ?>
                                    </span>
                                    <small class="text-muted">Stok: <?php echo $related['stock']; ?></small>
                                </div>
                                <a href="product_detail.php?id=<?php echo $related['id']; ?>" class="btn btn-outline-primary btn-sm w-100">
                                    <i class="fas fa-eye me-1"></i>Lihat Detail
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Image Zoom Modal -->
<div class="modal fade" id="imageZoomModal" tabindex="-1" aria-labelledby="imageZoomModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="imageZoomModalLabel"><?php echo htmlspecialchars($product['name']); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <img src="" alt="Product Image" class="img-fluid" id="zoomedImage">
            </div>
        </div>
    </div>
</div>

<!-- Toast Notifications -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1055;">
    <div id="success-toast" class="toast success" role="alert">
        <div class="toast-header">
            <i class="fas fa-check-circle text-success me-2"></i>
            <strong class="me-auto">Ditambahkan</strong>
            <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div class="toast-body" id="success-message">
            Produk berhasil ditambahkan ke keranjang
        </div>
    </div>
    
    <div id="error-toast" class="toast error" role="alert">
        <div class="toast-header">
            <i class="fas fa-exclamation-circle text-danger me-2"></i>
            <strong class="me-auto">Gagal</strong>
            <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div class="toast-body" id="error-message">
            Terjadi kesalahan!
        </div>
    </div>
</div>

<script>
const productId = <?php echo $product['id']; ?>;
const maxStock = <?php echo $product['stock']; ?>;

document.addEventListener('DOMContentLoaded', function() {
    updateCartCount();
    initializeImageLoading();
    
    // Initialize quantity form
    const quantityInput = document.getElementById('quantity');
    if (quantityInput) {
        updateQuantityButtons(parseInt(quantityInput.value) || 1);
        
        // Add input event listener for real-time validation
        quantityInput.addEventListener('input', function() {
            validateQuantity();
        });
    }
});

function initializeImageLoading() {
    const images = document.querySelectorAll('.main-product-image, .card-img-top, img[loading="lazy"]');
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

function changeMainImage(src, thumbnail) {
    const mainImage = document.getElementById('main-product-image');
    mainImage.src = src;
    
    document.querySelectorAll('.thumbnail-img').forEach(img => {
        img.classList.remove('active');
    });
    
    thumbnail.classList.add('active');
}

function toggleImageZoom() {
    const mainImageSrc = document.getElementById('main-product-image').src;
    document.getElementById('zoomedImage').src = mainImageSrc;
    
    const modal = new bootstrap.Modal(document.getElementById('imageZoomModal'));
    modal.show();
}

function increaseQuantity() {
    const input = document.getElementById('quantity');
    const currentValue = parseInt(input.value) || 1;
    if (currentValue < maxStock) {
        input.value = currentValue + 1;
        input.dispatchEvent(new Event('change'));
    }
}

function decreaseQuantity() {
    const input = document.getElementById('quantity');
    const currentValue = parseInt(input.value) || 1;
    if (currentValue > 1) {
        input.value = currentValue - 1;
        input.dispatchEvent(new Event('change'));
    }
}

function validateQuantity() {
    const input = document.getElementById('quantity');
    let value = parseInt(input.value);
    
    // Handle invalid input
    if (isNaN(value) || value < 1) {
        value = 1;
    }
    if (value > maxStock) {
        value = maxStock;
        showToast('error', `Maksimal ${maxStock} unit tersedia`);
    }
    
    input.value = value;
    
    // Update visual feedback
    updateQuantityButtons(value);
}

function updateQuantityButtons(quantity) {
    const decreaseBtn = document.querySelector('.product-actions .btn-outline-secondary:first-child');
    const increaseBtn = document.querySelector('.product-actions .btn-outline-secondary:last-child');
    
    // Disable/enable buttons based on quantity limits
    if (decreaseBtn) {
        decreaseBtn.disabled = quantity <= 1;
        decreaseBtn.style.opacity = quantity <= 1 ? '0.5' : '1';
    }
    
    if (increaseBtn) {
        increaseBtn.disabled = quantity >= maxStock;
        increaseBtn.style.opacity = quantity >= maxStock ? '0.5' : '1';
    }
}

function addToCart(productId, productName, productPrice, maxStock) {
    const quantity = parseInt(document.getElementById('quantity').value);
    
    if (quantity < 1 || quantity > maxStock) {
        showToast('error', `Jumlah harus antara 1 dan ${maxStock}!`);
        return;
    }
    
    fetch('add_to_cart.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `product_id=${productId}&quantity=${quantity}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('success', `${productName} ditambahkan ke keranjang`);
            if (typeof refreshNavbarCart === 'function') {
                refreshNavbarCart();
            }
            document.getElementById('quantity').value = 1;
        } else {
            showToast('error', data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('error', 'Terjadi kesalahan saat menambahkan produk');
    });
}

function buyNow(productId, productName, productPrice) {
    const quantity = parseInt(document.getElementById('quantity').value);
    
    const directItem = {
        id: productId,
        name: productName,
        price: productPrice,
        quantity: quantity
    };
    
    sessionStorage.setItem('directCheckout', JSON.stringify([directItem]));
    window.location.href = 'checkout.php?direct=1';
}

function updateCartCount() {
    const cartCountElement = document.querySelector('.cart-counter');
    if (cartCountElement) {
        fetch('get_cart_data.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const count = (data.cart_items || []).reduce((total, item) => total + parseInt(item.quantity), 0);
                cartCountElement.textContent = count;
                cartCountElement.style.display = count > 0 ? 'inline-block' : 'none';
            }
        });
    }
}

function showToast(type, message) {
    const toastId = type === 'success' ? 'success-toast' : 'error-toast';
    const messageId = type === 'success' ? 'success-message' : 'error-message';
    
    document.getElementById(messageId).textContent = message;
    const toastElement = document.getElementById(toastId);
    const toast = new bootstrap.Toast(toastElement, {
        autohide: true,
        delay: 3000
    });
    toast.show();
    
    // Add subtle vibration for mobile devices
    if (navigator.vibrate && type === 'success') {
        navigator.vibrate(50);
    }
}
</script>

<?php include '../includes/footer.php'; ?></i>
                                                <i class="fas fa-star"></i>
                                            </div>
                                        </div>
                                        <small class="text-muted ms-auto">2 hari yang lalu</small>
                                    </div>
                                    <p class="mb-0 text-muted">Produk sangat bagus, sesuai dengan deskripsi. Pengiriman cepat dan packaging rapi. Recommended!</p>
                                </div>

                                <div class="border-bottom pb-3 mb-3">
                                    <div class="d-flex align-items-center mb-2">
                                        <img src="https://via.placeholder.com/40x40/28a745/ffffff?text=S" 
                                             class="rounded-circle me-3" alt="User" style="width: 40px; height: 40px;">
                                        <div>
                                            <h6 class="mb-0">Siti Nurhaliza</h6>
                                            <div class="stars">
                                                <i class="fas fa-star"></i>
                                                <i class="fas fa-star"></i>
                                                <i class="fas fa-star">