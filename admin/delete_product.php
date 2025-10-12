<?php
session_start();
include '../config/database.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

// Check if product ID is provided
if (!isset($_GET['id']) || empty($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error_message'] = 'ID produk tidak valid!';
    header('Location: manage_products.php');
    exit;
}

$product_id = (int)$_GET['id'];

// Get product data first
try {
    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        $_SESSION['error_message'] = 'Produk tidak ditemukan!';
        header('Location: manage_products.php');
        exit;
    }
} catch(PDOException $e) {
    $_SESSION['error_message'] = 'Terjadi kesalahan database: ' . $e->getMessage();
    header('Location: manage_products.php');
    exit;
}

$page_title = 'Hapus Produk - Admin';

// Handle deletion confirmation
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['confirm_delete'])) {
        try {
            // Start transaction
            $pdo->beginTransaction();
            
            // Check if product is in any orders
            $stmt = $pdo->prepare("SELECT COUNT(*) as order_count FROM order_items WHERE product_id = ?");
            $stmt->execute([$product_id]);
            $order_count = $stmt->fetch(PDO::FETCH_ASSOC)['order_count'];
            
            // Get product image before deletion
            $image_to_delete = $product['image'];
            
            // Note: Cart table doesn't exist in current database schema
            // Skipping cart cleanup since table is not implemented
            
            if ($order_count > 0) {
                    // Update order_items to preserve product info for order history
                    // Add product_name and product_price columns if they don't exist
                    try {
                        $pdo->exec("ALTER TABLE order_items 
                                   ADD COLUMN product_name VARCHAR(255) NULL,
                                   ADD COLUMN product_price DECIMAL(10,2) NULL");
                    } catch(PDOException $e) {
                        // Columns might already exist, continue
                    }
                    
                    $stmt = $pdo->prepare("
                        UPDATE order_items 
                        SET product_name = ?, product_price = ?, product_id = NULL 
                        WHERE product_id = ?
                    ");
                    $stmt->execute([$product['name'], $product['price'], $product_id]);
            }
            
            // Now safely delete the product
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            if ($stmt->execute([$product_id])) {
                // Delete image file if exists - using same logic as manage_products.php
                if (!empty($image_to_delete)) {
                    $image_paths = [
                        '../uploads/products/' . basename($image_to_delete),
                        '../' . ltrim($image_to_delete, './'),
                        $image_to_delete
                    ];
                    
                    foreach ($image_paths as $image_path) {
                        if (file_exists($image_path) && is_file($image_path)) {
                            unlink($image_path);
                            break;
                        }
                    }
                }
                
                $pdo->commit();
                
                if ($order_count > 0) {
                    $_SESSION['success_message'] = "Produk berhasil dihapus! Data riwayat pesanan telah diperbarui.";
                } else {
                    $_SESSION['success_message'] = "Produk berhasil dihapus!";
                }
                
                header('Location: manage_products.php');
                exit;
            } else {
                $pdo->rollback();
                $error_message = "Gagal menghapus produk!";
            }
        } catch(PDOException $e) {
            $pdo->rollback();
            $error_message = "Terjadi kesalahan: " . $e->getMessage();
        }
    } else {
        header('Location: manage_products.php');
        exit;
    }
}

// Function to get product image URL - same as manage_products.php
function getProductImageUrl($image, $product_name = '') {
    if (empty($image)) {
        return 'https://via.placeholder.com/200x150/f8f9fa/6c757d?text=' . urlencode(substr($product_name ?: 'No Image', 0, 10));
    }
    
    // Remove any leading slashes or dots to normalize the path
    $clean_image = ltrim($image, './');
    
    // Define possible image paths to check (from admin directory perspective)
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
    
    // Check if it's one of the sample images from database
    $sample_images = [
        'smartphone.jpg' => 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?w=300&h=200&fit=crop',
        'laptop.jpg' => 'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?w=300&h=200&fit=crop',
        'kaos.jpg' => 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?w=300&h=200&fit=crop',
        'jeans.jpg' => 'https://images.unsplash.com/photo-1542272604-787c3835535d?w=300&h=200&fit=crop',
        'ricecooker.jpg' => 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=300&h=200&fit=crop',
        'blender.jpg' => 'https://images.unsplash.com/photo-1570222094114-d054a817e56b?w=300&h=200&fit=crop',
        'sepatu.jpg' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=300&h=200&fit=crop',
        'dumbbell.jpg' => 'https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?w=300&h=200&fit=crop',
        'novel.jpg' => 'https://images.unsplash.com/photo-1481627834876-b7833e8f5570?w=300&h=200&fit=crop',
        'majalah.jpg' => 'https://images.unsplash.com/photo-1506880018603-83d5b814b5a6?w=300&h=200&fit=crop'
    ];
    
    $filename = basename($image);
    if (isset($sample_images[$filename])) {
        return $sample_images[$filename];
    }
    
    // Return placeholder if no image found
    return 'https://via.placeholder.com/200x150/f8f9fa/6c757d?text=' . urlencode(substr($product_name ?: 'No Image', 0, 10));
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3">
                    <i class="fas fa-trash me-2 text-danger"></i>Hapus Produk
                </h1>
                <a href="manage_products.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Kembali ke Daftar Produk
                </a>
            </div>
        </div>
    </div>

    <!-- Error Message -->
    <?php if (isset($error_message)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow border-danger">
                <div class="card-header bg-danger text-white py-3">
                    <h6 class="m-0 fw-bold">
                        <i class="fas fa-exclamation-triangle me-2"></i>Konfirmasi Penghapusan Produk
                    </h6>
                </div>
                <div class="card-body">
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>PERINGATAN!</strong> Produk akan dihapus secara permanen dari database. Tindakan ini tidak dapat dibatalkan!
                    </div>

                    <div class="row">
                        <div class="col-md-4 text-center mb-3">
                            <?php
                            $image_url = getProductImageUrl($product['image'], $product['name']);
                            ?>
                            <div class="product-image-container-large">
                                <img src="<?php echo htmlspecialchars($image_url); ?>" 
                                     class="img-fluid rounded border" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                                     onerror="this.src='https://via.placeholder.com/200x150/f8f9fa/6c757d?text=<?php echo urlencode(substr($product['name'], 0, 10)); ?>'">
                                <?php if (!empty($product['image'])): ?>
                                <small class="text-muted d-block mt-2" title="Database path: <?php echo htmlspecialchars($product['image']); ?>">
                                    <i class="fas fa-database me-1"></i><?php echo basename($product['image']); ?>
                                </small>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <h5 class="text-danger mb-3">Detail Produk yang akan Dihapus:</h5>
                            
                            <table class="table table-bordered">
                                <tr>
                                    <td><strong>ID Produk:</strong></td>
                                    <td><?php echo $product['id']; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Nama Produk:</strong></td>
                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Kategori:</strong></td>
                                    <td>
                                        <span class="badge bg-info">
                                            <?php echo htmlspecialchars($product['category_name'] ?? 'Tanpa Kategori'); ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Harga:</strong></td>
                                    <td><strong>Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></strong></td>
                                </tr>
                                <tr>
                                    <td><strong>Stok:</strong></td>
                                    <td>
                                        <?php if ($product['stock'] == 0): ?>
                                            <span class="badge bg-danger"><?php echo $product['stock']; ?> - Habis</span>
                                        <?php elseif ($product['stock'] < 10): ?>
                                            <span class="badge bg-warning text-dark"><?php echo $product['stock']; ?> - Menipis</span>
                                        <?php else: ?>
                                            <span class="badge bg-success"><?php echo $product['stock']; ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Status:</strong></td>
                                    <td>
                                        <?php if ($product['status'] == 'active'): ?>
                                            <span class="badge bg-success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Tidak Aktif</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Deskripsi:</strong></td>
                                    <td>
                                        <?php if (!empty($product['description'])): ?>
                                            <small class="text-muted"><?php echo htmlspecialchars(substr($product['description'], 0, 100)) . (strlen($product['description']) > 100 ? '...' : ''); ?></small>
                                        <?php else: ?>
                                            <small class="text-muted">Tidak ada deskripsi</small>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Dibuat:</strong></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($product['created_at'])); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Diupdate:</strong></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($product['updated_at'])); ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <?php
                    // Check if product has orders and cart items
                    try {
                        $stmt = $pdo->prepare("SELECT COUNT(*) as order_count FROM order_items WHERE product_id = ?");
                        $stmt->execute([$product_id]);
                        $order_count = $stmt->fetch(PDO::FETCH_ASSOC)['order_count'];
                        
                        // Cart table doesn't exist in current database schema
                        $cart_count = 0;
                    } catch(PDOException $e) {
                        $order_count = 0;
                        $cart_count = 0;
                    }
                    ?>

                    <?php if ($order_count > 0): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Perhatian:</strong> Produk ini terdapat dalam <?php echo $order_count; ?> pesanan yang sudah ada. 
                        <br><strong>Produk akan tetap dihapus</strong>, namun data pesanan akan diperbarui untuk menjaga integritas riwayat pesanan.
                        <br><em>Nama produk dan harga akan disimpan dalam riwayat pesanan.</em>
                    </div>
                    <?php endif; ?>

                    <?php if ($cart_count > 0): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-shopping-cart me-2"></i>
                        <strong>Informasi:</strong> Produk ini terdapat dalam <?php echo $cart_count; ?> keranjang belanja. 
                        Item akan dihapus dari semua keranjang belanja.
                    </div>
                    <?php endif; ?>

                    <div class="mt-4">
                        <form method="POST" class="d-inline" onsubmit="return confirmDeletion()">
                            <button type="submit" name="confirm_delete" class="btn btn-danger me-2">
                                <i class="fas fa-trash me-2"></i>Ya, Hapus Produk Permanen
                            </button>
                        </form>
                        <a href="manage_products.php" class="btn btn-secondary">
                            <i class="fas fa-times me-2"></i>Batal
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Related Products (if any) -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 fw-bold text-primary">
                        <i class="fas fa-list me-2"></i>Produk Lain dalam Kategori yang Sama
                    </h6>
                </div>
                <div class="card-body">
                    <?php
                    try {
                        $stmt = $pdo->prepare("SELECT * FROM products WHERE category_id = ? AND id != ? AND status = 'active' LIMIT 5");
                        $stmt->execute([$product['category_id'], $product_id]);
                        $related_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    } catch(PDOException $e) {
                        $related_products = [];
                    }
                    ?>

                    <?php if (empty($related_products)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-inbox fa-2x text-muted mb-2"></i>
                            <p class="text-muted">Tidak ada produk lain dalam kategori yang sama</p>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($related_products as $related): ?>
                            <div class="col-md-2 mb-3">
                                <div class="card related-card">
                                    <?php $related_image = getProductImageUrl($related['image'], $related['name']); ?>
                                    <img src="<?php echo htmlspecialchars($related_image); ?>" 
                                         class="card-img-top" 
                                         alt="<?php echo htmlspecialchars($related['name']); ?>"
                                         style="height: 100px; object-fit: cover;"
                                         onerror="this.src='https://via.placeholder.com/150x100/f8f9fa/6c757d?text=<?php echo urlencode(substr($related['name'], 0, 5)); ?>'">
                                    <div class="card-body p-2">
                                        <h6 class="card-title small"><?php echo htmlspecialchars(substr($related['name'], 0, 20)) . (strlen($related['name']) > 20 ? '...' : ''); ?></h6>
                                        <p class="card-text small text-muted">Rp <?php echo number_format($related['price'], 0, ',', '.'); ?></p>
                                        <div class="d-flex gap-1">
                                            <a href="edit_product.php?id=<?php echo $related['id']; ?>" class="btn btn-sm btn-outline-primary flex-fill">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="delete_product.php?id=<?php echo $related['id']; ?>" class="btn btn-sm btn-outline-danger"
                                               onclick="return confirm('Apakah Anda yakin ingin menghapus produk ini secara permanen?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Confirmation before deletion
function confirmDeletion() {
    const productName = '<?php echo addslashes($product['name']); ?>';
    const orderCount = <?php echo $order_count; ?>;
    const cartCount = <?php echo $cart_count; ?>;
    
    let message = `PERINGATAN: Anda akan menghapus produk "${productName}" secara PERMANEN!\n\n`;
    message += 'Tindakan ini tidak dapat dibatalkan!\n\n';
    
    if (orderCount > 0) {
        message += `Produk ini terdapat dalam ${orderCount} pesanan. Data pesanan akan diperbarui untuk menjaga integritas riwayat.\n\n`;
    }
    
    if (cartCount > 0) {
        message += `Produk ini akan dihapus dari ${cartCount} keranjang belanja.\n\n`;
    }
    
    message += 'Apakah Anda yakin ingin melanjutkan penghapusan permanen?';
    
    return confirm(message);
}

// Auto-hide alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            try {
                bsAlert.close();
            } catch(e) {
                // Alert already closed or no bootstrap
            }
        }, 5000);
    });
});

// Add loading state to delete button
document.querySelector('form').addEventListener('submit', function(e) {
    const deleteBtn = this.querySelector('button[name="confirm_delete"]');
    if (deleteBtn) {
        const originalText = deleteBtn.innerHTML;
        
        deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Menghapus...';
        deleteBtn.disabled = true;
        
        // Re-enable if form submission is cancelled (fallback)
        setTimeout(() => {
            if (deleteBtn && !deleteBtn.form.submitted) {
                deleteBtn.innerHTML = originalText;
                deleteBtn.disabled = false;
            }
        }, 3000);
    }
});
</script>

<style>
/* Enhanced styling consistent with manage_products.php */
.card {
    border: none;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    border-radius: 12px;
}

.card-header {
    border-radius: 12px 12px 0 0 !important;
    background-color: #f8f9fa;
    border-bottom: 1px solid #e9ecef;
}

.card-header.bg-danger {
    background: linear-gradient(135deg, #dc3545, #c82333) !important;
}

.btn-danger {
    background: linear-gradient(135deg, #dc3545, #c82333);
    border-color: #dc3545;
    box-shadow: 0 2px 4px rgba(220, 53, 69, 0.3);
    transition: all 0.3s ease;
}

.btn-danger:hover {
    background: linear-gradient(135deg, #c82333, #bd2130);
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(220, 53, 69, 0.4);
}

.btn-secondary {
    background: linear-gradient(135deg, #6c757d, #5a6268);
    border-color: #6c757d;
    transition: all 0.3s ease;
}

.btn-secondary:hover {
    background: linear-gradient(135deg, #5a6268, #495057);
    transform: translateY(-1px);
}

.alert {
    border: none;
    border-radius: 10px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.alert-danger {
    background: linear-gradient(135deg, #f8d7da, #f1aeb5);
    border-color: #f1aeb5;
    color: #721c24;
}

.alert-warning {
    background: linear-gradient(135deg, #fff3cd, #ffeaa7);
    border-color: #ffeaa7;
    color: #856404;
}

.alert-info {
    background: linear-gradient(135deg, #d1ecf1, #bee5eb);
    border-color: #bee5eb;
    color: #0c5460;
}

.table {
    border-radius: 8px;
    overflow: hidden;
}

.table th {
    background-color: #f8f9fa;
    font-weight: 600;
    width: 30%;
}

.table td {
    vertical-align: middle;
}

/* Product image container for delete page */
.product-image-container-large {
    position: relative;
    max-width: 250px;
    margin: 0 auto;
}

.product-image-container-large img {
    max-height: 200px;
    object-fit: cover;
    border-radius: 12px;
    border: 2px solid #dee2e6;
    transition: all 0.3s ease;
}

.product-image-container-large:hover img {
    transform: scale(1.05);
    border-color: #007bff;
    box-shadow: 0 8px 20px rgba(0,0,0,0.15);
}

/* Badge styling consistent with manage_products.php */
.badge.bg-success {
    background: linear-gradient(135deg, #28a745, #20c997) !important;
    box-shadow: 0 2px 4px rgba(40, 167, 69, 0.3);
}

.badge.bg-danger {
    background: linear-gradient(135deg, #dc3545, #e83e8c) !important;
    box-shadow: 0 2px 4px rgba(220, 53, 69, 0.3);
}

.badge.bg-warning {
    background: linear-gradient(135deg, #ffc107, #fd7e14) !important;
    box-shadow: 0 2px 4px rgba(255, 193, 7, 0.3);
    color: #212529 !important;
}

.badge.bg-info {
    background: linear-gradient(135deg, #17a2b8, #6f42c1) !important;
    box-shadow: 0 2px 4px rgba(23, 162, 184, 0.3);
}

.badge.bg-secondary {
    background: linear-gradient(135deg, #6c757d, #495057) !important;
    box-shadow: 0 2px 4px rgba(108, 117, 125, 0.3);
}

/* Related products card */
.related-card {
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    border: none;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.related-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.related-card .card-img-top {
    transition: transform 0.3s ease;
}

.related-card:hover .card-img-top {
    transform: scale(1.1);
}

/* Loading spinner animation */
.btn .fa-spinner {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Focus states for accessibility */
.btn:focus {
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

/* Responsive improvements */
@media (max-width: 768px) {
    .table-responsive {
        font-size: 0.875rem;
    }
    
    .btn-group .btn {
        padding: 0.25rem 0.5rem;
        font-size: 0.75rem;
    }
    
    .badge {
        font-size: 0.65em;
    }
    
    .product-image-container-large img {
        max-height: 150px;
    }
    
    .card-body {
        padding: 1rem;
    }
    
    .table td, .table th {
        padding: 0.5rem;
        font-size: 0.875rem;
    }
}

/* Print styles */
@media print {
    .btn, .alert-dismissible .btn-close {
        display: none !important;
    }
    
    .card {
        box-shadow: none;
        border: 1px solid #000;
    }
    
    .table th, .table td {
        border: 1px solid #000 !important;
    }
}
</style>

<?php include '../includes/footer.php'; ?>