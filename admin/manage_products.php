<?php
session_start();
include '../config/database.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$page_title = 'Kelola Produk - Admin';

// Handle product deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $product_id = $_GET['delete'];
    
    try {
        // Start transaction
        $pdo->beginTransaction();
        
        // Get product data before deletion
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$product) {
            $error_message = "Produk tidak ditemukan!";
        } else {
            // Check if product is in any orders
            $stmt = $pdo->prepare("SELECT COUNT(*) as order_count FROM order_items WHERE product_id = ?");
            $stmt->execute([$product_id]);
            $order_count = $stmt->fetch()['order_count'];
            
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
            
            // Now delete the product
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            if ($stmt->execute([$product_id])) {
                // Delete image file if exists
                if (!empty($product['image'])) {
                    $image_paths = [
                        '../uploads/products/' . basename($product['image']),
                        '../' . ltrim($product['image'], './'),
                        $product['image']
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
                    $success_message = "Produk berhasil dihapus! Data riwayat pesanan telah diperbarui.";
                } else {
                    $success_message = "Produk berhasil dihapus!";
                }
            } else {
                $pdo->rollback();
                $error_message = "Gagal menghapus produk!";
            }
        }
    } catch(PDOException $e) {
        $pdo->rollback();
        $error_message = "Terjadi kesalahan: " . $e->getMessage();
    }
}

// Handle bulk actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_action'])) {
    $action = $_POST['bulk_action'];
    $selected_products = $_POST['selected_products'] ?? [];
    
    if (!empty($selected_products) && in_array($action, ['activate', 'deactivate', 'delete'])) {
        try {
            $pdo->beginTransaction();
            $placeholders = implode(',', array_fill(0, count($selected_products), '?'));
            
            switch ($action) {
                case 'activate':
                    $stmt = $pdo->prepare("UPDATE products SET status = 'active' WHERE id IN ($placeholders)");
                    $stmt->execute($selected_products);
                    $success_message = "Produk terpilih berhasil diaktifkan!";
                    break;
                    
                case 'deactivate':
                    $stmt = $pdo->prepare("UPDATE products SET status = 'inactive' WHERE id IN ($placeholders)");
                    $stmt->execute($selected_products);
                    $success_message = "Produk terpilih berhasil dinonaktifkan!";
                    break;
                    
                case 'delete':
                    // Get products data before deletion
                    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
                    $stmt->execute($selected_products);
                    $products_to_delete = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    // Check which products are in orders
                    $stmt = $pdo->prepare("SELECT DISTINCT product_id FROM order_items WHERE product_id IN ($placeholders)");
                    $stmt->execute($selected_products);
                    $products_in_orders = $stmt->fetchAll(PDO::FETCH_COLUMN);
                    
                    $deleted_count = 0;
                    $updated_orders_count = 0;
                    
                    // Add product_name and product_price columns if they don't exist
                    try {
                        $pdo->exec("ALTER TABLE order_items 
                                   ADD COLUMN product_name VARCHAR(255) NULL,
                                   ADD COLUMN product_price DECIMAL(10,2) NULL");
                    } catch(PDOException $e) {
                        // Columns might already exist, continue
                    }
                    
                    foreach ($products_to_delete as $product) {
                        $product_id = $product['id'];
                        
                        // Note: Cart table doesn't exist in current database schema
                        // Skipping cart cleanup since table is not implemented
                        
                        // Check if product is in orders
                        if (in_array($product_id, $products_in_orders)) {
                            // Update order_items to preserve product info
                            $stmt = $pdo->prepare("
                                UPDATE order_items 
                                SET product_name = ?, product_price = ?, product_id = NULL 
                                WHERE product_id = ?
                            ");
                            $stmt->execute([$product['name'], $product['price'], $product_id]);
                            $updated_orders_count++;
                        }
                        
                        // Delete the product
                        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
                        if ($stmt->execute([$product_id])) {
                            // Delete image file
                            if (!empty($product['image'])) {
                                $image_paths = [
                                    '../uploads/products/' . basename($product['image']),
                                    '../' . ltrim($product['image'], './'),
                                    $product['image']
                                ];
                                
                                foreach ($image_paths as $image_path) {
                                    if (file_exists($image_path) && is_file($image_path)) {
                                        unlink($image_path);
                                        break;
                                    }
                                }
                            }
                            $deleted_count++;
                        }
                    }
                    
                    $pdo->commit();
                    
                    if ($updated_orders_count > 0) {
                        $success_message = "$deleted_count produk berhasil dihapus! $updated_orders_count produk memiliki riwayat pesanan yang telah diperbarui.";
                    } else {
                        $success_message = "$deleted_count produk berhasil dihapus!";
                    }
                    break;
            }
        } catch(PDOException $e) {
            $pdo->rollback();
            $error_message = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
}

// Pagination and search
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// Build WHERE clause
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($category_filter)) {
    $where_conditions[] = "p.category_id = ?";
    $params[] = $category_filter;
}

if (!empty($status_filter)) {
    $where_conditions[] = "p.status = ?";
    $params[] = $status_filter;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count for pagination
try {
    $count_sql = "SELECT COUNT(*) as total FROM products p 
                  LEFT JOIN categories c ON p.category_id = c.id 
                  $where_clause";
    $stmt = $pdo->prepare($count_sql);
    $stmt->execute($params);
    $total_products = $stmt->fetch()['total'];
    $total_pages = ceil($total_products / $limit);
} catch(PDOException $e) {
    $total_products = 0;
    $total_pages = 1;
}

// Get products
try {
    $sql = "SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            $where_clause 
            ORDER BY p.created_at DESC 
            LIMIT $limit OFFSET $offset";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $products = [];
    $error_message = "Gagal mengambil data produk: " . $e->getMessage();
}

// Get categories for filter
try {
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $categories = [];
}

// Function to get product image URL - FIXED VERSION
function getProductImageUrl($image, $product_name = '') {
    if (empty($image)) {
        return 'https://via.placeholder.com/150x150/f8f9fa/6c757d?text=' . urlencode(substr($product_name ?: 'No Image', 0, 10));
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
    
    $filename = basename($image);
    if (isset($sample_images[$filename])) {
        return $sample_images[$filename];
    }
    
    // Return placeholder if no image found
    return 'https://via.placeholder.com/150x150/f8f9fa/6c757d?text=' . urlencode(substr($product_name ?: 'No Image', 0, 10));
}

// Function to check if image exists and return appropriate HTML
function getProductImageHtml($image, $product_name = '', $alt_text = 'Product Image') {
    $image_url = getProductImageUrl($image, $product_name);
    $is_placeholder = strpos($image_url, 'placeholder') !== false;
    $is_external = strpos($image_url, 'http') === 0;
    
    $html = '<div class="product-image-container">';
    $html .= '<img src="' . htmlspecialchars($image_url) . '" ';
    $html .= 'class="product-image' . ($is_placeholder ? ' placeholder-image' : '') . '" ';
    $html .= 'alt="' . htmlspecialchars($alt_text) . '" ';
    $html .= 'loading="lazy" ';
    
    // Add error fallback
    $fallback_url = 'https://via.placeholder.com/80x80/f8f9fa/6c757d?text=' . urlencode(substr($product_name ?: 'Error', 0, 8));
    $html .= 'onerror="this.onerror=null; this.src=\'' . $fallback_url . '\'; this.classList.add(\'placeholder-image\');">';
    
    // Add overlay for missing images or external images indicator
    if ($is_placeholder) {
        $html .= '<div class="image-overlay"><i class="fas fa-image text-muted"></i></div>';
    } elseif ($is_external) {
        $html .= '<div class="image-badge"><i class="fas fa-external-link-alt" title="External Image"></i></div>';
    }
    
    // Add image source info for debugging
    if (!empty($image)) {
        $html .= '<div class="image-debug" title="DB Path: ' . htmlspecialchars($image) . '">';
        $html .= '<i class="fas fa-info-circle"></i>';
        $html .= '</div>';
    }
    
    $html .= '</div>';
    return $html;
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3">
                    <i class="fas fa-box me-2"></i>Kelola Produk
                </h1>
                <div>
                    <button class="btn btn-info me-2" onclick="refreshImages()" title="Refresh All Images">
                        <i class="fas fa-sync-alt me-2"></i>Refresh Images
                    </button>
                    <a href="add_product.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Tambah Produk Baru
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Alert Messages -->
    <?php if (isset($success_message)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if (isset($error_message)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Search and Filter -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 fw-bold text-primary">
                <i class="fas fa-filter me-2"></i>Filter Produk
            </h6>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label for="search" class="form-label">Cari Produk</label>
                    <input type="text" class="form-control" id="search" name="search" 
                           value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="Nama atau deskripsi produk">
                </div>
                <div class="col-md-3">
                    <label for="category" class="form-label">Kategori</label>
                    <select class="form-select" id="category" name="category">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>" 
                                <?php echo ($category_filter == $category['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="status" class="form-label">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">Semua Status</option>
                        <option value="active" <?php echo ($status_filter == 'active') ? 'selected' : ''; ?>>Aktif</option>
                        <option value="inactive" <?php echo ($status_filter == 'inactive') ? 'selected' : ''; ?>>Tidak Aktif</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search me-2"></i>Cari
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Products Table -->
    <div class="card shadow">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 fw-bold text-primary">
                <i class="fas fa-list me-2"></i>Daftar Produk
                <span class="badge bg-primary ms-2"><?php echo $total_products; ?> produk</span>
            </h6>
        </div>
        <div class="card-body">
            <?php if (empty($products)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                    <p class="text-muted">Tidak ada produk ditemukan</p>
                    <a href="add_product.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Tambah Produk Pertama
                    </a>
                </div>
            <?php else: ?>
                <form method="POST" id="bulkForm">
                    <!-- Bulk Actions -->
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="input-group">
                                <select class="form-select" name="bulk_action" required>
                                    <option value="">Pilih Aksi</option>
                                    <option value="activate">Aktifkan</option>
                                    <option value="deactivate">Nonaktifkan</option>
                                    <option value="delete">Hapus Permanen</option>
                                </select>
                                <button type="submit" class="btn btn-outline-primary" onclick="return confirmBulkAction()">
                                    <i class="fas fa-check me-2"></i>Jalankan
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6 text-end">
                            <small class="text-muted">
                                <span id="selectedCount">0</span> produk dipilih
                            </small>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th width="50">
                                        <input type="checkbox" id="selectAll" class="form-check-input">
                                    </th>
                                    <th>ID</th>
                                    <th>Gambar</th>
                                    <th>Nama Produk</th>
                                    <th>Kategori</th>
                                    <th>Harga</th>
                                    <th>Stok</th>
                                    <th>Status</th>
                                    <th>Dibuat</th>
                                    <th width="150">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $product): ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" name="selected_products[]" 
                                               value="<?php echo $product['id']; ?>" 
                                               class="form-check-input product-checkbox">
                                    </td>
                                    <td><strong><?php echo $product['id']; ?></strong></td>
                                    <td>
                                        <?php echo getProductImageHtml($product['image'], $product['name'], $product['name']); ?>
                                        <!-- Debug info for image path -->
                                        <?php if (!empty($product['image'])): ?>
                                        <small class="text-muted d-block mt-1" title="Database path: <?php echo htmlspecialchars($product['image']); ?>">
                                            <i class="fas fa-database me-1"></i><?php echo basename($product['image']); ?>
                                        </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                            <?php if (!empty($product['description'])): ?>
                                            <br><small class="text-muted"><?php echo htmlspecialchars(substr($product['description'], 0, 50)) . (strlen($product['description']) > 50 ? '...' : ''); ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-info">
                                            <?php echo htmlspecialchars($product['category_name'] ?? 'Tanpa Kategori'); ?>
                                        </span>
                                    </td>
                                    <td><strong>Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></strong></td>
                                    <td>
                                        <?php if ($product['stock'] == 0): ?>
                                            <span class="badge bg-danger"><?php echo $product['stock']; ?> - Habis</span>
                                        <?php elseif ($product['stock'] < 10): ?>
                                            <span class="badge bg-warning text-dark"><?php echo $product['stock']; ?> - Menipis</span>
                                        <?php else: ?>
                                            <span class="badge bg-success"><?php echo $product['stock']; ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($product['status'] == 'active'): ?>
                                            <span class="badge bg-success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Tidak Aktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($product['created_at'])); ?></td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="edit_product.php?id=<?php echo $product['id']; ?>" 
                                               class="btn btn-sm btn-outline-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="../pages/product_detail.php?id=<?php echo $product['id']; ?>" 
                                               class="btn btn-sm btn-outline-info" target="_blank" title="Lihat Detail">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="delete_product.php?id=<?php echo $product['id']; ?>" 
                                               class="btn btn-sm btn-outline-danger"
                                               title="Hapus Permanen">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </form>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <nav aria-label="Product pagination" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <!-- Previous Page -->
                        <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo ($page - 1); ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&status=<?php echo $status_filter; ?>">
                                <i class="fas fa-chevron-left"></i> Sebelumnya
                            </a>
                        </li>
                        <?php endif; ?>

                        <!-- Page Numbers -->
                        <?php 
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        ?>

                        <?php if ($start_page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=1&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&status=<?php echo $status_filter; ?>">1</a>
                        </li>
                        <?php if ($start_page > 2): ?>
                        <li class="page-item disabled">
                            <span class="page-link">...</span>
                        </li>
                        <?php endif; ?>
                        <?php endif; ?>

                        <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                        <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&status=<?php echo $status_filter; ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                        <?php endfor; ?>

                        <?php if ($end_page < $total_pages): ?>
                        <?php if ($end_page < $total_pages - 1): ?>
                        <li class="page-item disabled">
                            <span class="page-link">...</span>
                        </li>
                        <?php endif; ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo $total_pages; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&status=<?php echo $status_filter; ?>">
                                <?php echo $total_pages; ?>
                            </a>
                        </li>
                        <?php endif; ?>

                        <!-- Next Page -->
                        <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo ($page + 1); ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&status=<?php echo $status_filter; ?>">
                                Selanjutnya <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </nav>

                <!-- Pagination Info -->
                <div class="text-center mt-3">
                    <small class="text-muted">
                        Menampilkan <?php echo (($page - 1) * $limit + 1); ?> - 
                        <?php echo min($page * $limit, $total_products); ?> dari 
                        <?php echo $total_products; ?> produk
                    </small>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script>
// Confirm bulk action with enhanced warning for delete
function confirmBulkAction() {
    const checkedCheckboxes = document.querySelectorAll('.product-checkbox:checked');
    const selectedAction = document.querySelector('select[name="bulk_action"]').value;
    
    if (checkedCheckboxes.length === 0) {
        alert('Pilih minimal satu produk terlebih dahulu!');
        return false;
    }
    
    if (!selectedAction) {
        alert('Pilih aksi yang ingin dilakukan!');
        return false;
    }
    
    let actionText = '';
    let confirmMessage = '';
    
    switch (selectedAction) {
        case 'activate':
            actionText = 'mengaktifkan';
            confirmMessage = `Apakah Anda yakin ingin ${actionText} ${checkedCheckboxes.length} produk yang dipilih?`;
            break;
        case 'deactivate':
            actionText = 'menonaktifkan';
            confirmMessage = `Apakah Anda yakin ingin ${actionText} ${checkedCheckboxes.length} produk yang dipilih?`;
            break;
        case 'delete':
            actionText = 'menghapus secara PERMANEN';
            confirmMessage = `PERINGATAN!\n\nAnda akan ${actionText} ${checkedCheckboxes.length} produk yang dipilih.\n\n`;
            confirmMessage += 'Tindakan ini tidak dapat dibatalkan!\n';
            confirmMessage += 'Produk yang terdapat dalam pesanan akan tetap dihapus, namun data riwayat pesanan akan diperbarui.\n\n';
            confirmMessage += 'Apakah Anda yakin ingin melanjutkan?';
            break;
    }
    
    return confirm(confirmMessage);
}

document.addEventListener('DOMContentLoaded', function() {
    const selectAllCheckbox = document.getElementById('selectAll');
    const productCheckboxes = document.querySelectorAll('.product-checkbox');
    const selectedCountElement = document.getElementById('selectedCount');
    const bulkForm = document.getElementById('bulkForm');

    // Handle Select All checkbox
    selectAllCheckbox.addEventListener('change', function() {
        productCheckboxes.forEach(checkbox => {
            checkbox.checked = this.checked;
        });
        updateSelectedCount();
    });

    // Handle individual product checkboxes
    productCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            updateSelectAllState();
            updateSelectedCount();
        });
    });

    // Update Select All checkbox state
    function updateSelectAllState() {
        const checkedCheckboxes = document.querySelectorAll('.product-checkbox:checked');
        selectAllCheckbox.checked = checkedCheckboxes.length === productCheckboxes.length;
        selectAllCheckbox.indeterminate = checkedCheckboxes.length > 0 && checkedCheckboxes.length < productCheckboxes.length;
    }

    // Update selected count display
    function updateSelectedCount() {
        const checkedCheckboxes = document.querySelectorAll('.product-checkbox:checked');
        selectedCountElement.textContent = checkedCheckboxes.length;
    }

    // Auto-clear search input on focus
    const searchInput = document.getElementById('search');
    if (searchInput) {
        searchInput.addEventListener('focus', function() {
            this.select();
        });
    }

    // Auto-submit form on Enter key in search
    searchInput?.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            this.form.submit();
        }
    });

    // Initialize counts
    updateSelectedCount();
    updateSelectAllState();

    // Handle image loading errors with enhanced retry mechanism
    const images = document.querySelectorAll('.product-image');
    images.forEach(img => {
        // Add loading indicator
        img.addEventListener('loadstart', function() {
            this.style.opacity = '0.5';
        });

        img.addEventListener('load', function() {
            this.style.opacity = '1';
            this.classList.remove('loading-error');
        });

        img.addEventListener('error', function() {
            this.style.opacity = '1';
            this.classList.add('loading-error');
            
            if (!this.dataset.retried) {
                this.dataset.retried = 'true';
                console.log('Image load failed, trying fallback:', this.src);
                
                // Try to extract filename and create a better placeholder
                const productName = this.alt || 'Product';
                const fallbackUrl = `https://via.placeholder.com/150x150/f8f9fa/6c757d?text=${encodeURIComponent(productName.substring(0, 10))}`;
                this.src = fallbackUrl;
            }
        });
    });

    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
});

// Function to refresh images
function refreshImages() {
    const images = document.querySelectorAll('.product-image');
    let refreshCount = 0;
    const totalImages = images.length;
    
    // Show loading indicator
    const refreshBtn = document.querySelector('[onclick="refreshImages()"]');
    const originalText = refreshBtn.innerHTML;
    refreshBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Refreshing...';
    refreshBtn.disabled = true;
    
    images.forEach((img, index) => {
        // Add timestamp to force reload
        const originalSrc = img.src;
        const separator = originalSrc.includes('?') ? '&' : '?';
        img.src = originalSrc + separator + 't=' + Date.now();
        
        // Count loaded images
        const handleLoad = () => {
            refreshCount++;
            if (refreshCount === totalImages) {
                refreshBtn.innerHTML = originalText;
                refreshBtn.disabled = false;
                showNotification('success', 'Gambar berhasil direfresh!');
            }
        };
        
        img.addEventListener('load', handleLoad, { once: true });
        img.addEventListener('error', handleLoad, { once: true });
    });
    
    // Fallback timeout
    setTimeout(() => {
        if (refreshCount < totalImages) {
            refreshBtn.innerHTML = originalText;
            refreshBtn.disabled = false;
            showNotification('warning', 'Beberapa gambar mungkin tidak dapat direfresh');
        }
    }, 10000);
}

// Notification function
function showNotification(type, message) {
    const alertClass = type === 'success' ? 'alert-success' : type === 'error' ? 'alert-danger' : 'alert-warning';
    const iconClass = type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-exclamation-triangle';
    
    const notification = document.createElement('div');
    notification.className = `alert ${alertClass} alert-dismissible fade show position-fixed`;
    notification.style.cssText = 'top: 20px; right: 20px; z-index: 1060; min-width: 300px;';
    notification.innerHTML = `
        <i class="fas ${iconClass} me-2"></i>${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 5000);
}
</script>

<!-- Enhanced CSS for better styling -->
<style>
.table th {
    background-color: #343a40;
    color: white;
    font-weight: 600;
    border-color: #454d55;
}

.table-hover tbody tr:hover {
    background-color: rgba(0, 123, 255, 0.075);
}

.btn-group .btn {
    border-radius: 0.25rem;
    margin-right: 2px;
}

.badge {
    font-size: 0.75em;
}

.pagination .page-link {
    color: #007bff;
    border-color: #dee2e6;
}

.pagination .page-item.active .page-link {
    background-color: #007bff;
    border-color: #007bff;
}

.alert {
    border: none;
    border-radius: 0.5rem;
}

.card {
    border: none;
    border-radius: 0.75rem;
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #e9ecef;
    border-radius: 0.75rem 0.75rem 0 0 !important;
}

.form-control:focus,
.form-select:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.btn-outline-primary:hover {
    background-color: #007bff;
    border-color: #007bff;
}

.btn-outline-danger:hover {
    background-color: #dc3545;
    border-color: #dc3545;
}

.btn-outline-info:hover {
    background-color: #17a2b8;
    border-color: #17a2b8;
}

/* Enhanced Product image styling */
.product-image-container {
    width: 80px;
    height: 80px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border-radius: 12px;
    border: 2px solid #dee2e6;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    position: relative;
    transition: all 0.3s ease;
    cursor: pointer;
}

.product-image-container:hover {
    transform: scale(1.05);
    border-color: #007bff;
    box-shadow: 0 8px 20px rgba(0,0,0,0.15);
}

.product-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 10px;
    transition: all 0.3s ease;
}

.product-image.placeholder-image {
    opacity: 0.8;
    filter: grayscale(20%);
}

.product-image.loading-error {
    opacity: 0.6;
    filter: grayscale(100%);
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
    border-radius: 10px;
    backdrop-filter: blur(5px);
}

.image-overlay i {
    font-size: 28px;
    color: #6c757d;
    opacity: 0.7;
}

/* Image badge for external images */
.image-badge {
    position: absolute;
    top: 4px;
    right: 4px;
    width: 20px;
    height: 20px;
    background: rgba(0, 123, 255, 0.9);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 10px;
    color: white;
}

/* Debug info styling */
.image-debug {
    position: absolute;
    bottom: 4px;
    left: 4px;
    width: 16px;
    height: 16px;
    background: rgba(108, 117, 125, 0.8);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 8px;
    color: white;
    cursor: help;
}

/* Enhanced animations */
.product-image-container:hover .product-image {
    transform: scale(1.1);
}

.product-image-container:hover .image-overlay {
    background: rgba(0, 123, 255, 0.1);
}

/* Click effect for image containers */
.product-image-container:active {
    transform: scale(0.95);
    transition: transform 0.1s ease;
}

/* Status badges enhanced styling */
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

/* Improved table styling */
.table-hover tbody tr:hover .product-image-container {
    border-color: #007bff;
    box-shadow: 0 4px 12px rgba(0, 123, 255, 0.2);
}

/* Enhanced alert styling */
.alert-success {
    background: linear-gradient(135deg, #d4edda, #c3e6cb);
    border-color: #c3e6cb;
    color: #155724;
}

.alert-danger {
    background: linear-gradient(135deg, #f8d7da, #f5c6cb);
    border-color: #f5c6cb;
    color: #721c24;
}

.alert-warning {
    background: linear-gradient(135deg, #fff3cd, #ffeaa7);
    border-color: #ffeaa7;
    color: #856404;
}

/* Loading spinner for buttons */
.btn .fa-spinner {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Custom checkbox styling */
.form-check-input:checked {
    background-color: #007bff;
    border-color: #007bff;
}

.form-check-input:indeterminate {
    background-color: #6c757d;
    border-color: #6c757d;
}

/* Focus states for accessibility */
.product-image-container:focus {
    outline: 2px solid #007bff;
    outline-offset: 2px;
}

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
    
    .product-image-container {
        width: 60px;
        height: 60px;
    }
    
    .image-overlay i {
        font-size: 20px;
    }
}

/* Enhanced button hover effects */
.btn-outline-danger {
    position: relative;
    overflow: hidden;
}

.btn-outline-danger::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(220, 53, 69, 0.2), transparent);
    transition: left 0.5s;
}

.btn-outline-danger:hover::before {
    left: 100%;
}

/* Print styles */
@media print {
    .btn, .alert, .pagination {
        display: none !important;
    }
    
    .table {
        border-collapse: collapse !important;
    }
    
    .table th, .table td {
        border: 1px solid #000 !important;
    }
}
</style>

<?php include '../includes/footer.php'; ?>