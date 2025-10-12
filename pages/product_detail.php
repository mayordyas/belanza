<?php
session_start();
$page_title = 'Detail Produk - Toko Online';
include '../config/database.php';

// Get product ID from URL
$product_id = $_GET['id'] ?? 0;

if (!$product_id) {
    header('Location: products.php');
    exit;
}

// Get product details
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
    
    // Get related products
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

// Function to get product image URL (same as in products.php)
function getProductImageUrl($product) {
    // Check if product has image and file exists
    if (!empty($product['image']) && file_exists('../' . $product['image'])) {
        return '../' . $product['image'];
    }
    
    // Return placeholder with product name
    return 'https://via.placeholder.com/500x500/f8f9fa/6c757d?text=' . urlencode(substr($product['name'], 0, 15));
}

// Function to get multiple product images (for gallery)
function getProductImages($product) {
    $images = [];
    
    // Main image
    $mainImage = getProductImageUrl($product);
    $images[] = $mainImage;
    
    // Check for additional images (assuming naming convention: image_2.jpg, image_3.jpg, etc.)
    if (!empty($product['image'])) {
        $pathInfo = pathinfo($product['image']);
        $baseName = $pathInfo['filename'];
        $extension = $pathInfo['extension'];
        $directory = $pathInfo['dirname'];
        
        for ($i = 2; $i <= 4; $i++) {
            $additionalImage = $directory . '/' . $baseName . '_' . $i . '.' . $extension;
            if (file_exists('../' . $additionalImage)) {
                $images[] = '../' . $additionalImage;
            } else {
                // Use placeholder for additional images
                $images[] = 'https://via.placeholder.com/500x500/' . 
                           ['e9ecef', 'dee2e6', 'ced4da'][$i-2] . 
                           '/6c757d?text=' . $i;
            }
        }
    } else {
        // If no main image, create placeholders
        for ($i = 2; $i <= 4; $i++) {
            $images[] = 'https://via.placeholder.com/500x500/' . 
                       ['e9ecef', 'dee2e6', 'ced4da'][$i-2] . 
                       '/6c757d?text=' . $i;
        }
    }
    
    return $images;
}

$productImages = getProductImages($product);

// Update page title
$page_title = $product['name'] . ' - Toko Online';

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container mt-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="products.php">Produk</a></li>
            <li class="breadcrumb-item"><a href="products.php?category=<?php echo $product['category_id']; ?>"><?php echo htmlspecialchars($product['category_name']); ?></a></li>
            <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($product['name']); ?></li>
        </ol>
    </nav>

    <div class="row">
        <!-- Product Images -->
        <div class="col-lg-6 mb-4">
            <div class="product-images">
                <!-- Main Image -->
                <div class="main-image mb-3 position-relative">
                    <img src="<?php echo $productImages[0]; ?>" 
                         alt="<?php echo htmlspecialchars($product['name']); ?>" 
                         class="img-fluid rounded shadow main-product-image" 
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

                    <!-- Image zoom functionality -->
                    <div class="position-absolute top-0 start-0 m-3">
                        <button class="btn btn-light btn-sm rounded-circle" onclick="toggleImageZoom()" title="Zoom">
                            <i class="fas fa-search-plus"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Thumbnail Images -->
                <div class="thumbnail-images">
                    <div class="row g-2">
                        <?php foreach ($productImages as $index => $image): ?>
                
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Product Information -->
        <div class="col-lg-6">
            <div class="product-info">
                <!-- Product Title -->
                <h1 class="h2 fw-bold mb-3"><?php echo htmlspecialchars($product['name']); ?></h1>
                
                <!-- Product Meta -->
                <div class="product-meta mb-3">
                    <span class="badge bg-secondary me-2">
                        <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($product['category_name']); ?>
                    </span>
                    <span class="text-muted">SKU: PRD<?php echo str_pad($product['id'], 3, '0', STR_PAD_LEFT); ?></span>
                </div>

                <!-- Rating (Mock) -->
                <div class="product-rating mb-3">
                    <div class="d-flex align-items-center">
                        <div class="stars me-2">
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star-half-alt text-warning"></i>
                        </div>
                        <span class="text-muted">(4.5/5 dari 127 ulasan)</span>
                    </div>
                </div>

                <!-- Price -->
                <div class="product-price mb-4">
                    <h3 class="text-primary fw-bold mb-0">
                        Rp <?php echo number_format($product['price'], 0, ',', '.'); ?>
                    </h3>
                    <small class="text-muted text-decoration-line-through">
                        Rp <?php echo number_format($product['price'] * 1.2, 0, ',', '.'); ?>
                    </small>
                    <span class="badge bg-success ms-2">Hemat 20%</span>
                </div>

                <!-- Stock Info -->
                <div class="stock-info mb-4">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-box me-2 text-info"></i>
                        <span class="fw-bold me-2">Stok:</span>
                        <span class="<?php echo $product['stock'] > 10 ? 'text-success' : ($product['stock'] > 0 ? 'text-warning' : 'text-danger'); ?>">
                            <?php echo $product['stock']; ?> unit tersisa
                        </span>
                    </div>
                </div>

                <!-- Product Description -->
                <div class="product-description mb-4">
                    <h5 class="fw-bold mb-3">Deskripsi Produk</h5>
                    <p class="text-muted"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                </div>

                <!-- Quantity and Add to Cart -->
                <?php if ($product['stock'] > 0): ?>
                <div class="product-actions mb-4">
                    <div class="row align-items-center">
                        <div class="col-md-4">
                            <label for="quantity" class="form-label fw-bold">Jumlah:</label>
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
                            <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] == 'customer'): ?>
                            <button class="btn btn-primary btn-lg w-100" onclick="addToCart(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>', <?php echo $product['price']; ?>, <?php echo $product['stock']; ?>)">
                                <i class="fas fa-cart-plus me-2"></i>Tambah ke Keranjang
                            </button>
                            <?php elseif (!isset($_SESSION['user_id'])): ?>
                            <a href="../auth/login.php" class="btn btn-primary btn-lg w-100">
                                <i class="fas fa-sign-in-alt me-2"></i>Login untuk Berbelanja
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Buy Now Button -->
                <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] == 'customer'): ?>
                <div class="mb-4">
                    <button class="btn btn-success btn-lg w-100" onclick="buyNow(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>', <?php echo $product['price']; ?>)">
                        <i class="fas fa-bolt me-2"></i>Beli Sekarang
                    </button>
                </div>
                <?php endif; ?>
                <?php endif; ?>

                <!-- Product Features -->
                <div class="product-features">
                    <h5 class="fw-bold mb-3">Keunggulan Produk</h5>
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
                            <i class="fas fa-undo text-info me-2"></i>
                            <small>30 Hari Return</small>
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

    <!-- Product Details Tabs -->
    <div class="row mt-5">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <ul class="nav nav-tabs card-header-tabs" id="productTabs" role="tablist">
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
                            <h5 class="fw-bold mb-3">Deskripsi Lengkap</h5>
                            <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                            <p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris.</p>
                            
                            <h6 class="fw-bold mt-4 mb-2">Fitur Utama:</h6>
                            <ul>
                                <li>Kualitas premium dengan bahan berkualitas tinggi</li>
                                <li>Desain modern dan ergonomis</li>
                                <li>Mudah digunakan dan dipelihara</li>
                                <li>Cocok untuk berbagai kebutuhan</li>
                            </ul>
                        </div>

                        <!-- Specifications Tab -->
                        <div class="tab-pane fade" id="specifications" role="tabpanel">
                            <h5 class="fw-bold mb-3">Spesifikasi Produk</h5>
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
                            <h5 class="fw-bold mb-3">Ulasan Pelanggan</h5>
                            
                            <!-- Review Summary -->
                            <div class="row mb-4">
                                <div class="col-md-3 text-center">
                                    <h2 class="text-warning fw-bold">4.5</h2>
                                    <div class="stars mb-2">
                                        <i class="fas fa-star text-warning"></i>
                                        <i class="fas fa-star text-warning"></i>
                                        <i class="fas fa-star text-warning"></i>
                                        <i class="fas fa-star text-warning"></i>
                                        <i class="fas fa-star-half-alt text-warning"></i>
                                    </div>
                                    <small class="text-muted">127 ulasan</small>
                                </div>
                                <div class="col-md-9">
                                    <div class="row align-items-center mb-1">
                                        <div class="col-2">5 <i class="fas fa-star text-warning"></i></div>
                                        <div class="col-8">
                                            <div class="progress" style="height: 8px;">
                                                <div class="progress-bar bg-warning" style="width: 60%"></div>
                                            </div>
                                        </div>
                                        <div class="col-2 text-end">76</div>
                                    </div>
                                    <div class="row align-items-center mb-1">
                                        <div class="col-2">4 <i class="fas fa-star text-warning"></i></div>
                                        <div class="col-8">
                                            <div class="progress" style="height: 8px;">
                                                <div class="progress-bar bg-warning" style="width: 30%"></div>
                                            </div>
                                        </div>
                                        <div class="col-2 text-end">38</div>
                                    </div>
                                    <div class="row align-items-center mb-1">
                                        <div class="col-2">3 <i class="fas fa-star text-warning"></i></div>
                                        <div class="col-8">
                                            <div class="progress" style="height: 8px;">
                                                <div class="progress-bar bg-warning" style="width: 8%"></div>
                                            </div>
                                        </div>
                                        <div class="col-2 text-end">10</div>
                                    </div>
                                    <div class="row align-items-center mb-1">
                                        <div class="col-2">2 <i class="fas fa-star text-warning"></i></div>
                                        <div class="col-8">
                                            <div class="progress" style="height: 8px;">
                                                <div class="progress-bar bg-warning" style="width: 2%"></div>
                                            </div>
                                        </div>
                                        <div class="col-2 text-end">2</div>
                                    </div>
                                    <div class="row align-items-center">
                                        <div class="col-2">1 <i class="fas fa-star text-warning"></i></div>
                                        <div class="col-8">
                                            <div class="progress" style="height: 8px;">
                                                <div class="progress-bar bg-warning" style="width: 1%"></div>
                                            </div>
                                        </div>
                                        <div class="col-2 text-end">1</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Individual Reviews -->
                            <div class="reviews-list">
                                <div class="border-bottom pb-3 mb-3">
                                    <div class="d-flex align-items-center mb-2">
                                        <img src="https://via.placeholder.com/40x40/007bff/ffffff?text=A" 
                                             class="rounded-circle me-3" alt="User">
                                        <div>
                                            <h6 class="mb-0">Ahmad Syahrul</h6>
                                            <div class="stars">
                                                <i class="fas fa-star text-warning"></i>
                                                <i class="fas fa-star text-warning"></i>
                                                <i class="fas fa-star text-warning"></i>
                                                <i class="fas fa-star text-warning"></i>
                                                <i class="fas fa-star text-warning"></i>
                                            </div>
                                        </div>
                                        <small class="text-muted ms-auto">2 hari yang lalu</small>
                                    </div>
                                    <p class="mb-0">Produk sangat bagus, sesuai dengan deskripsi. Pengiriman cepat dan packaging rapi. Recommended!</p>
                                </div>

                                <div class="border-bottom pb-3 mb-3">
                                    <div class="d-flex align-items-center mb-2">
                                        <img src="https://via.placeholder.com/40x40/28a745/ffffff?text=S" 
                                             class="rounded-circle me-3" alt="User">
                                        <div>
                                            <h6 class="mb-0">Siti Nurhaliza</h6>
                                            <div class="stars">
                                                <i class="fas fa-star text-warning"></i>
                                                <i class="fas fa-star text-warning"></i>
                                                <i class="fas fa-star text-warning"></i>
                                                <i class="fas fa-star text-warning"></i>
                                                <i class="far fa-star text-warning"></i>
                                            </div>
                                        </div>
                                        <small class="text-muted ms-auto">1 minggu yang lalu</small>
                                    </div>
                                    <p class="mb-0">Kualitas bagus, tapi pengiriman agak lama. Overall puas dengan produknya.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Shipping Tab -->
                        <div class="tab-pane fade" id="shipping" role="tabpanel">
                            <h5 class="fw-bold mb-3">Informasi Pengiriman</h5>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="fw-bold">Pilihan Pengiriman:</h6>
                                    <ul class="list-unstyled">
                                        <li class="mb-2">
                                            <i class="fas fa-truck text-primary me-2"></i>
                                            <strong>Reguler (3-5 hari kerja)</strong> - Rp 15.000
                                        </li>
                                        <li class="mb-2">
                                            <i class="fas fa-shipping-fast text-success me-2"></i>
                                            <strong>Express (1-2 hari kerja)</strong> - Rp 25.000
                                        </li>
                                        <li class="mb-2">
                                            <i class="fas fa-bolt text-warning me-2"></i>
                                            <strong>Same Day</strong> - Rp 50.000
                                        </li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="fw-bold">Kebijakan Pengiriman:</h6>
                                    <ul class="small">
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
    <div class="row mt-5">
        <div class="col-12">
            <h3 class="fw-bold mb-4">Produk Serupa</h3>
            <div class="row">
                <?php foreach ($related_products as $related): ?>
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="card card-product h-100">
                        <img src="<?php echo getProductImageUrl($related); ?>" 
                             class="card-img-top" 
                             alt="<?php echo htmlspecialchars($related['name']); ?>" 
                             style="height: 200px; object-fit: cover;"
                             loading="lazy"
                             onerror="this.onerror=null; this.src='https://via.placeholder.com/300x200/f8f9fa/6c757d?text=<?php echo urlencode(substr($related['name'], 0, 10)); ?>';">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?php echo htmlspecialchars($related['name']); ?></h5>
                            <p class="card-text text-muted small mb-2">
                                <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($related['category_name']); ?>
                            </p>
                            <div class="mt-auto">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="h5 text-primary mb-0">
                                        Rp <?php echo number_format($related['price'], 0, ',', '.'); ?>
                                    </span>
                                    <small class="text-muted">Stok: <?php echo $related['stock']; ?></small>
                                </div>
                                <a href="product_detail.php?id=<?php echo $related['id']; ?>" class="btn btn-outline-primary w-100">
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
.product-images .main-image {
    position: relative;
    height: 500px;
    overflow: hidden;
    border-radius: 10px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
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

.thumbnail-img {
    transition: all 0.3s ease;
    cursor: pointer;
    border-radius: 8px;
}

.thumbnail-img:hover {
    opacity: 0.8;
    transform: scale(1.05);
}

.thumbnail-img.active {
    border-color: #007bff !important;
    box-shadow: 0 0 10px rgba(0, 123, 255, 0.5);
}

.card-product {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    border: none;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.card-product:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 25px rgba(0,0,0,0.15);
}

.stars i {
    font-size: 0.9rem;
}

.nav-tabs .nav-link {
    border: none;
    color: #6c757d;
    font-weight: 500;
}

.nav-tabs .nav-link.active {
    background-color: transparent;
    border-bottom: 2px solid #007bff;
    color: #007bff;
    font-weight: 600;
}

.reviews-list img {
    width: 40px;
    height: 40px;
}

.product-actions .input-group {
    max-width: 150px;
}

.toast-container {
    z-index: 1055;
}

/* Loading state for images */
.main-product-image[data-loading="true"],
.card-img-top[data-loading="true"] {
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
@media (max-width: 768px) {
    .product-actions .row {
        gap: 15px;
    }
    
    .product-actions .col-md-4,
    .product-actions .col-md-8 {
        width: 100%;
        max-width: 100%;
    }
    
    .product-images .main-image {
        height: 300px;
    }
    
    .thumbnail-img {
        height: 60px !important;
    }
    
    .main-product-image:hover {
        transform: none;
    }
}

/* Image error state */
.main-product-image[data-error="true"],
.card-img-top[data-error="true"] {
    background-color: #f8f9fa;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='%236c757d' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Crect x='3' y='3' width='18' height='18' rx='2' ry='2'/%3E%3Ccircle cx='8.5' cy='8.5' r='1.5'/%3E%3Cpolyline points='21,15 16,10 5,21'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: center;
    background-size: 48px 48px;
}

/* Zoom effect for modal */
#imageZoomModal .modal-body img {
    max-width: 100%;
    height: auto;
    border-radius: 8px;
}
</style>

<script>
// Initialize cart on page load (same as products.php)
let cart = JSON.parse(localStorage.getItem('cart')) || [];

// Product details
const maxStock = <?php echo $product['stock']; ?>;
const productId = <?php echo $product['id']; ?>;
const productName = "<?php echo htmlspecialchars($product['name']); ?>";
const productPrice = <?php echo $product['price']; ?>;

document.addEventListener('DOMContentLoaded', function() {
    updateCartCount();
    initializeImageLoading();
});

// Initialize image loading with better error handling
function initializeImageLoading() {
    const images = document.querySelectorAll('.main-product-image, .card-img-top');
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
    
    // Update thumbnail active state
    document.querySelectorAll('.thumbnail-img').forEach(img => {
        img.style.borderColor = 'transparent';
        img.classList.remove('active');
    });
    
    thumbnail.style.borderColor = '#007bff';
    thumbnail.classList.add('active');
}

function toggleImageZoom() {
    const mainImageSrc = document.getElementById('main-product-image').src;
    document.getElementById('zoomedImage').src = mainImageSrc;
    
    const modal = new bootstrap.Modal(document.getElementById('imageZoomModal'));
    modal.show();
}

function increaseQuantity() {
    const quantityInput = document.getElementById('quantity');
    const currentValue = parseInt(quantityInput.value);
    if (currentValue < maxStock) {
        quantityInput.value = currentValue + 1;
    }
}

function decreaseQuantity() {
    const quantityInput = document.getElementById('quantity');
    const currentValue = parseInt(quantityInput.value);
    if (currentValue > 1) {
        quantityInput.value = currentValue - 1;
    }
}

function validateQuantity() {
    const quantityInput = document.getElementById('quantity');
    let value = parseInt(quantityInput.value);
    
    if (isNaN(value) || value < 1) {
        value = 1;
    } else if (value > maxStock) {
        value = maxStock;
    }
    
    quantityInput.value = value;
}

// Add to cart function (same as products.php)
function addToCart(productId, productName, productPrice, maxStock) {
    const quantityInput = document.getElementById('quantity');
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

// Buy now function (same as products.php)
function buyNow(productId, productName, productPrice) {
    const quantityInput = document.getElementById('quantity');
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

function showToast(type, message) {
    const toastId = type === 'success' ? 'success-toast' : 'error-toast';
    const messageId = type === 'success' ? 'success-message' : 'error-message';
    
    document.getElementById(messageId).textContent = message;
    
    const toast = document.getElementById(toastId);
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
}

// Initialize tooltips if Bootstrap is loaded
document.addEventListener('DOMContentLoaded', function() {
    if (typeof bootstrap !== 'undefined') {
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }
});

// Lazy loading for images
if ('IntersectionObserver' in window) {
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                if (img.dataset.src) {
                    img.src = img.dataset.src;
                    img.classList.remove('lazy');
                    observer.unobserve(img);
                }
            }
        });
    });

    document.querySelectorAll('img[data-src]').forEach(img => {
        imageObserver.observe(img);
    });
}
</script>

<?php include '../includes/footer.php'; ?>