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
    return 'https://via.placeholder.com/300x200/E9ECEF/3B82F6?text=' . urlencode(substr($product['name'], 0, 15));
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

/* Page Background */
body {
    background: #E9ECEF;
    min-height: 100vh;
}

/* Page Header */
.page-header {
    background: #FFFFFF;
    border-bottom: 2px solid rgba(59, 130, 246, 0.3);
    padding: 30px 0;
    margin-bottom: 30px;
    color: #212529;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.page-header h1 {
    color: #2563EB;
    font-weight: 700;
    letter-spacing: 1px;
}

.page-header .text-muted {
    color: #6c757d !important;
}

/* Filter Card */
.filter-card {
    background: #FFFFFF;
    border: 1px solid rgba(59, 130, 246, 0.3);
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    margin-bottom: 30px;
}

.filter-card .card-body {
    padding: 25px;
}

.filter-card .form-label {
    color: #212529;
    font-weight: 600;
    margin-bottom: 8px;
}

.filter-card input.form-control,
.filter-card select.form-select {
    background-color: #F8F9FA;
    border: 1px solid #DEE2E6;
    color: #212529;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.filter-card input.form-control::placeholder {
    color: #6c757d;
}

.filter-card input.form-control:focus,
.filter-card select.form-select:focus {
    background-color: #FFFFFF;
    border-color: #3B82F6;
    color: #212529;
    box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25);
}

.filter-card select.form-select option {
    background-color: #FFFFFF;
    color: #212529;
}

.filter-card .input-group-text {
    background-color: #F8F9FA;
    border: 1px solid #DEE2E6;
    color: #3B82F6;
    border-radius: 8px 0 0 8px;
}

.filter-card .btn-primary {
    background: #3B82F6;
    border: none;
    color: #FFFFFF;
    font-weight: 600;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.filter-card .btn-primary:hover {
    background: #2563EB;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
}

/* Cart Status Alert */
.alert-info {
    background: #FFFFFF;
    border: 1px solid rgba(59, 130, 246, 0.3);
    color: #212529;
    border-radius: 12px;
}

.alert-info .btn-outline-primary {
    color: #3B82F6;
    border-color: #3B82F6;
}

.alert-info .btn-outline-primary:hover {
    background: #3B82F6;
    color: #FFFFFF;
}

.alert-info .btn-danger {
    background: #FF6B6B;
    border: none;
}

.alert-info .btn-danger:hover {
    background: #EE5A52;
}

/* Product Count Text */
.product-count {
    color: #212529;
    font-weight: 600;
    margin-bottom: 20px;
}

/* Product Cards */
.card-product {
    background: #FFFFFF;
    border: 1px solid #DEE2E6;
    border-radius: 12px;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    overflow: hidden;
    height: 100%;
}

.card-product:hover {
    transform: translateY(-8px);
    box-shadow: 0 8px 24px rgba(59, 130, 246, 0.2);
    border-color: #3B82F6;
}

.product-image-container {
    position: relative;
    height: 220px;
    overflow: hidden;
    background: #F8F9FA;
}

.product-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.4s ease;
}

.card-product:hover .product-image {
    transform: scale(1.08);
}

.product-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(33, 37, 41, 0.85);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.card-product:hover .product-overlay {
    opacity: 1;
}

.overlay-content {
    text-align: center;
}

.product-overlay .btn-light {
    background-color: #3B82F6;
    color: #FFFFFF;
    border: none;
    font-weight: 600;
    transition: all 0.3s ease;
}

.product-overlay .btn-light:hover {
    background-color: #2563EB;
    transform: translateY(-2px);
}

.product-quick-view {
    opacity: 0;
    transition: opacity 0.3s ease;
    background: #FFFFFF !important;
    color: #3B82F6 !important;
    border: 1px solid #3B82F6;
}

.card-product:hover .product-quick-view {
    opacity: 1;
}

.product-quick-view:hover {
    background: #3B82F6 !important;
    color: #FFFFFF !important;
}

/* Badge Styles */
.badge {
    border-radius: 8px;
    font-weight: 600;
    font-size: 0.75rem;
}

.badge.bg-warning {
    background-color: #FF9500 !important;
    color: white !important;
}

.badge.bg-danger {
    background-color: #FF6B6B !important;
    color: white !important;
}

/* Product Details */
.card-body {
    padding: 20px;
}

.product-title {
    color: #212529;
    font-size: 1rem;
    font-weight: 700;
    line-height: 1.4;
    margin-bottom: 0.8rem;
    transition: color 0.3s ease;
}

.card-product:hover .product-title {
    color: #3B82F6;
}

.product-description {
    color: #6c757d;
    font-size: 0.85rem;
    line-height: 1.4;
    margin-bottom: 15px;
}

.text-muted.small {
    color: #6c757d !important;
    font-size: 0.85rem;
}

.text-muted.small i {
    color: #3B82F6;
}

/* Rating */
.stars i {
    font-size: 0.8rem;
}

.stars .text-warning {
    color: #FF9500 !important;
}

/* Price Section */
.product-price {
    color: #3B82F6;
    font-size: 1.3rem;
    font-weight: 700;
}

.text-decoration-line-through {
    color: #6c757d !important;
    font-size: 0.85rem;
}

.product-stock {
    color: #212529;
    font-size: 0.75rem;
    background: rgba(59, 130, 246, 0.1);
    padding: 4px 8px;
    border-radius: 6px;
    display: inline-block;
}

.product-stock i {
    color: #3B82F6;
}

/* Quantity Input */
.input-group-sm .quantity-input {
    background-color: #F8F9FA;
    border: 1px solid #DEE2E6;
    color: #212529;
    border-radius: 6px;
    max-width: 70px;
}

.input-group-sm .quantity-input:focus {
    background-color: #FFFFFF;
    border-color: #3B82F6;
    color: #212529;
}

.input-group-sm .btn-outline-secondary {
    color: #3B82F6;
    border-color: #3B82F6;
    background-color: transparent;
    transition: all 0.3s ease;
}

.input-group-sm .btn-outline-secondary:hover {
    background-color: #3B82F6;
    border-color: #3B82F6;
    color: #FFFFFF;
}

/* Action Buttons */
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
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
}

.btn-success {
    background: #28A745;
    border: none;
    font-weight: 600;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.btn-success:hover {
    background: #218838;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
}

.btn-outline-primary {
    color: #3B82F6;
    border-color: #3B82F6;
    background-color: transparent;
    font-weight: 600;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.btn-outline-primary:hover {
    background-color: #3B82F6;
    border-color: #3B82F6;
    color: #FFFFFF;
}

.btn-secondary {
    background-color: #6c757d;
    border: none;
    color: #FFFFFF;
    border-radius: 8px;
}

.btn-secondary:hover {
    background-color: #5a6268;
}

/* Empty State */
.empty-state {
    background: #FFFFFF;
    border: 1px solid #DEE2E6;
    border-radius: 12px;
    padding: 60px 20px;
    text-align: center;
}

.empty-state i {
    color: #DEE2E6;
}

.empty-state h4,
.empty-state p {
    color: #6c757d;
}

/* Load More Button */
.btn-lg {
    background: #3B82F6;
    color: #FFFFFF;
    border: none;
    font-weight: 700;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.btn-lg:hover {
    background: #2563EB;
    transform: translateY(-3px);
    box-shadow: 0 6px 18px rgba(59, 130, 246, 0.3);
}

/* Toast Styles */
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

/* Image error state */
.product-image[data-error="true"] {
    background-color: #f8f9fa;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='%236c757d' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Crect x='3' y='3' width='18' height='18' rx='2' ry='2'/%3E%3Ccircle cx='8.5' cy='8.5' r='1.5'/%3E%3Cpolyline points='21,15 16,10 5,21'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: center;
    background-size: 48px 48px;
}

/* Responsive adjustments */
@media (max-width: 576px) {
    .card-product .btn {
        font-size: 0.75rem;
        padding: 0.3rem 0.6rem;
    }
    
    .product-image-container {
        height: 140px;
    }
    
    .product-title {
        font-size: 0.85rem;
        line-height: 1.2;
        margin-bottom: 0.5rem;
    }
    
    .product-description {
        font-size: 0.75rem;
        line-height: 1.3;
        margin-bottom: 10px;
    }
    
    .card-body {
        padding: 12px;
    }
    
    .product-price {
        font-size: 1.1rem;
    }
    
    .text-decoration-line-through {
        font-size: 0.75rem;
    }
    
    .product-stock {
        font-size: 0.7rem;
        padding: 2px 6px;
    }
    
    .stars i {
        font-size: 0.7rem;
    }
    
    .text-muted.small {
        font-size: 0.75rem;
    }
    
    .input-group-sm .quantity-input {
        max-width: 60px;
    }
    
    .badge {
        font-size: 0.65rem;
        padding: 0.25em 0.5em;
    }
}

/* Extra small screens - Android phones */
@media (max-width: 480px) {
    .product-image-container {
        height: 120px;
    }
    
    .card-body {
        padding: 8px;
    }
    
    .product-title {
        font-size: 0.8rem;
        margin-bottom: 0.4rem;
    }
    
    .product-description {
        font-size: 0.7rem;
        margin-bottom: 6px;
    }
    
    .product-price {
        font-size: 0.95rem;
    }
    
    .card-product .btn {
        font-size: 0.65rem;
        padding: 0.2rem 0.4rem;
    }
    
    .input-group-sm .quantity-input {
        max-width: 45px;
        font-size: 0.7rem;
    }
    
    .input-group-sm .btn {
        padding: 0.2rem 0.4rem;
        font-size: 0.65rem;
    }
    
    /* Ensure 2 cards per row with proper spacing */
    .col-6 {
        padding-left: 5px;
        padding-right: 5px;
    }
    
    .mb-4 {
        margin-bottom: 10px !important;
    }
}

/* Very small screens - ensure cards fit properly */
@media (max-width: 400px) {
    .product-image-container {
        height: 100px;
    }
    
    .card-body {
        padding: 6px;
    }
    
    .product-title {
        font-size: 0.75rem;
        margin-bottom: 0.3rem;
    }
    
    .product-description {
        font-size: 0.65rem;
        margin-bottom: 4px;
    }
    
    .product-price {
        font-size: 0.9rem;
    }
    
    .card-product .btn {
        font-size: 0.6rem;
        padding: 0.15rem 0.3rem;
    }
    
    .col-6 {
        padding-left: 3px;
        padding-right: 3px;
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
    
    .page-header {
        padding: 20px 0;
        margin-bottom: 20px;
    }
    
}
</style>

<div class="container mt-4">
    <!-- Search and Filter -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card filter-card">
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

    <!-- Products Grid -->
    <div class="row">
        <?php if (empty($products)): ?>
            <div class="col-12">
                <div class="empty-state">
                    <i class="fas fa-box-open fa-5x mb-3"></i>
                    <h4 class="text-muted">Produk tidak ditemukan</h4>
                    <p class="text-muted">Coba ubah kata kunci pencarian atau filter yang digunakan</p>
                    <a href="products.php" class="btn btn-primary">
                        <i class="fas fa-refresh me-2"></i>Lihat Semua Produk
                    </a>
                </div>
            </div>
        <?php else: ?>

            <?php foreach ($products as $product): ?>
            <div class="col-lg-3 col-md-4 col-sm-6 col-6 mb-4">
                <div class="card card-product h-100" data-product-id="<?php echo $product['id']; ?>">
                    <div class="position-relative">
                        <div class="product-image-container">
                            <img src="<?php echo getProductImageUrl($product); ?>" 
                                 class="card-img-top product-image" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 loading="lazy"
                                 onerror="this.onerror=null; this.src='https://via.placeholder.com/300x200/E9ECEF/3B82F6?text=<?php echo urlencode(substr($product['name'], 0, 10)); ?>';">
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
                                    
                                    <button class="btn btn-primary btn-sm" onclick="addToCartDirect(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>', <?php echo $product['price']; ?>, <?php echo $product['stock']; ?>)">
                                        <i class="fas fa-cart-plus me-1"></i>Tambah ke Keranjang
                                    </button>
                                    
                                <?php elseif ($product['stock'] == 0): ?>
                                    <button class="btn btn-secondary btn-sm" disabled>
                                        <i class="fas fa-times me-1"></i>Stok Habis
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
    document.addEventListener('DOMContentLoaded', function() {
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

    function addToCartDirect(productId, productName, productPrice, maxStock) {
        const quantityInput = document.getElementById(`quantity-${productId}`);
        const quantity = parseInt(quantityInput.value);
        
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
                if (typeof refreshNavbarCart === 'function') refreshNavbarCart();
                quantityInput.value = 1;
            } else {
                showToast('error', data.message);
            }
        })
        .catch(() => showToast('error', 'Terjadi kesalahan'));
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

    <?php include '../includes/footer.php'; ?>