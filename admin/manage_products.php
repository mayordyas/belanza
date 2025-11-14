<?php
session_start();
include '../config/database.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$page_title = 'Kelola Produk - Admin';

// Handle success message from URL parameter (e.g., from edit_product.php)
if (isset($_GET['success'])) {
    $success_message = $_GET['success'];
}

// Handle error message from URL parameter
if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'invalid_id':
            $error_message = "ID produk tidak valid!";
            break;
        case 'product_not_found':
            $error_message = "Produk tidak ditemukan!";
            break;
        case 'database_error':
            $error_message = "Terjadi kesalahan database!";
            break;
        default:
            $error_message = "Terjadi kesalahan!";
            break;
    }
}

// Handle product deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $product_id = $_GET['delete'];
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$product) {
            $error_message = "Produk tidak ditemukan!";
        } else {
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
                
                $success_message = "Produk berhasil dihapus!";
            } else {
                $error_message = "Gagal menghapus produk!";
            }
        }
    } catch(PDOException $e) {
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
                    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
                    $stmt->execute($selected_products);
                    $products_to_delete = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    $deleted_count = 0;
                    
                    foreach ($products_to_delete as $product) {
                        $product_id = $product['id'];
                        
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
                            $deleted_count++;
                        }
                    }
                    
                    $pdo->commit();
                    $success_message = "$deleted_count produk berhasil dihapus!";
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
$limit = 12;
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

// Get total count
try {
    $count_sql = "SELECT COUNT(*) as total FROM products p LEFT JOIN categories c ON p.category_id = c.id $where_clause";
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
    $sql = "SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id $where_clause ORDER BY p.created_at DESC LIMIT $limit OFFSET $offset";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $products = [];
}

// Get categories
try {
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $categories = [];
}

// Function to get product image URL
function getProductImageUrl($product) {
    if (!empty($product['image']) && file_exists('../' . $product['image'])) {
        return '../' . $product['image'];
    }
    return 'https://via.placeholder.com/300x200/f8f9fa/2563eb?text=' . urlencode(substr($product['name'], 0, 15));
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<style>
body {
    background: #f8f9fa;
    min-height: 100vh;
}

.page-header {
    background: #FFFFFF;
    border-bottom: 2px solid #e8edf2;
    padding: 30px 0;
    margin-bottom: 30px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.page-header h1 {
    color: #2563eb;
    font-weight: 700;
}

.page-header .btn-primary {
    background: #2563eb;
    border: none;
    font-weight: 600;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.page-header .btn-primary:hover {
    background: #1d4ed8;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
}

.filter-card {
    background: #FFFFFF;
    border: 1px solid #e8edf2;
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
    background-color: #f8f9fa;
    border: 1px solid #e8edf2;
    color: #212529;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.filter-card input.form-control:focus,
.filter-card select.form-select:focus {
    background-color: #FFFFFF;
    border-color: #2563eb;
    box-shadow: 0 0 0 0.2rem rgba(37, 99, 235, 0.15);
}

.filter-card .btn-primary {
    background: #2563eb;
    border: none;
    font-weight: 600;
    border-radius: 8px;
}

.bulk-actions {
    background: #FFFFFF;
    border: 1px solid #e8edf2;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.product-count {
    color: #212529;
    font-weight: 600;
    margin-bottom: 20px;
}

.card-product {
    background: #FFFFFF;
    border: 1px solid #e8edf2;
    border-radius: 12px;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    overflow: hidden;
    height: 100%;
}

.card-product:hover {
    transform: translateY(-8px);
    box-shadow: 0 8px 24px rgba(37, 99, 235, 0.15);
    border-color: #2563eb;
}

.product-checkbox-wrapper {
    position: absolute;
    top: 10px;
    left: 10px;
    z-index: 10;
}

.product-checkbox-wrapper input[type="checkbox"] {
    width: 20px;
    height: 20px;
    cursor: pointer;
    accent-color: #2563eb;
}

.product-image-container {
    position: relative;
    height: 220px;
    overflow: hidden;
    background: #f8f9fa;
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

.badge {
    border-radius: 8px;
    font-weight: 600;
    font-size: 0.75rem;
}

.badge-success {
    background-color: #10b981 !important;
}

.badge-danger {
    background-color: #ef4444 !important;
}

.badge-warning {
    background-color: #f59e0b !important;
    color: white !important;
}

.badge-info {
    background-color: #2563eb !important;
}

.badge-secondary {
    background-color: #6b7280 !important;
}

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
    color: #2563eb;
}

.product-category {
    color: #6b7280;
    font-size: 0.85rem;
    margin-bottom: 10px;
}

.product-category i {
    color: #2563eb;
}

.product-price {
    color: #2563eb;
    font-size: 1.2rem;
    font-weight: 700;
}

.product-stock {
    color: #212529;
    font-size: 0.8rem;
    background: rgba(37, 99, 235, 0.1);
    padding: 4px 10px;
    border-radius: 6px;
    display: inline-block;
}

.btn-sm {
    padding: 0.4rem 0.8rem;
    font-size: 0.875rem;
    border-radius: 6px;
    font-weight: 600;
}

.btn-outline-primary {
    color: #2563eb;
    border-color: #2563eb;
    transition: all 0.3s ease;
}

.btn-outline-primary:hover {
    background-color: #2563eb;
    border-color: #2563eb;
    color: #FFFFFF;
}

.btn-outline-danger {
    color: #ef4444;
    border-color: #ef4444;
    transition: all 0.3s ease;
}

.btn-outline-danger:hover {
    background-color: #ef4444;
    border-color: #ef4444;
    color: #FFFFFF;
}

.pagination .page-link {
    color: #2563eb;
    border-color: #e8edf2;
    border-radius: 6px;
    margin: 0 2px;
}

.pagination .page-item.active .page-link {
    background-color: #2563eb;
    border-color: #2563eb;
}

.alert {
    border: none;
    border-radius: 12px;
    padding: 15px 20px;
}

.alert-success {
    background: #d1fae5;
    color: #065f46;
}

.alert-danger {
    background: #fee2e2;
    color: #991b1b;
}

.empty-state {
    background: #FFFFFF;
    border: 1px solid #e8edf2;
    border-radius: 12px;
    padding: 60px 20px;
    text-align: center;
}

.empty-state i {
    color: #e8edf2;
    font-size: 5rem;
    margin-bottom: 20px;
}

@media (max-width: 768px) {
    .card-product:hover {
        transform: none;
    }
    
    .page-header {
        padding: 20px 0;
    }
    
    .product-image-container {
        height: 180px;
    }
}
</style>

<div class="page-header">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h1 class="h3 mb-0">
                    <i class="fas fa-box me-2"></i>Kelola Produk
                </h1>
            </div>
            <div class="col-md-6 text-md-end mt-3 mt-md-0">
                <a href="add_product.php" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Tambah Produk
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container mb-5">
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

    <!-- Filter Card -->
    <div class="card filter-card">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label for="search" class="form-label">Cari Produk</label>
                    <input type="text" class="form-control" id="search" name="search" 
                           value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="Nama atau deskripsi">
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

    <!-- Bulk Actions Form -->
    <form method="POST" id="bulkForm">
        <!-- Bulk Actions Bar -->
        <div class="bulk-actions">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <div class="input-group">
                        <select class="form-select" name="bulk_action" required>
                            <option value="">Pilih Aksi</option>
                            <option value="activate">Aktifkan</option>
                            <option value="deactivate">Nonaktifkan</option>
                            <option value="delete">Hapus</option>
                        </select>
                        <button type="submit" class="btn btn-primary" onclick="return confirmBulkAction()">
                            <i class="fas fa-check me-2"></i>Jalankan
                        </button>
                    </div>
                </div>
                <div class="col-md-6 text-md-end mt-3 mt-md-0">
                    <label class="me-3">
                        <input type="checkbox" id="selectAll" class="form-check-input me-2">
                        Pilih Semua
                    </label>
                    <span class="text-muted">
                        <span id="selectedCount">0</span> produk dipilih
                    </span>
                </div>
            </div>
        </div>

        <!-- Products Grid -->
        <div class="row">
            <?php if (empty($products)): ?>
                <div class="col-12">
                    <div class="empty-state">
                        <i class="fas fa-box-open"></i>
                        <h4>Produk tidak ditemukan</h4>
                        <p class="text-muted">Belum ada produk atau hasil pencarian tidak ditemukan</p>
                        <a href="add_product.php" class="btn btn-primary mt-3">
                            <i class="fas fa-plus me-2"></i>Tambah Produk
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="col-12 mb-3">
                    <p class="product-count"><i class="fas fa-check-circle me-2"></i>Menampilkan <?php echo count($products); ?> dari <?php echo $total_products; ?> produk</p>
                </div>
                <?php foreach ($products as $product): ?>
                <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                    <div class="card card-product">
                        <!-- Checkbox -->
                        <div class="product-checkbox-wrapper">
                            <input type="checkbox" name="selected_products[]" 
                                   value="<?php echo $product['id']; ?>" 
                                   class="form-check-input product-checkbox">
                        </div>

                        <!-- Product Image -->
                        <div class="product-image-container">
                            <img src="<?php echo getProductImageUrl($product); ?>" 
                                 class="product-image" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 loading="lazy"
                                 onerror="this.src='https://via.placeholder.com/300x200/f8f9fa/2563eb?text=<?php echo urlencode(substr($product['name'], 0, 10)); ?>';">
                            
                            <?php if ($product['stock'] < 10 && $product['stock'] > 0): ?>
                            <span class="position-absolute top-0 end-0 badge badge-warning m-2">
                                Stok Menipis
                            </span>
                            <?php endif; ?>
                            
                            <?php if ($product['stock'] == 0): ?>
                            <span class="position-absolute top-0 end-0 badge badge-danger m-2">
                                Habis
                            </span>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Product Info -->
                        <div class="card-body">
                            <h5 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                            
                            <p class="product-category mb-2">
                                <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($product['category_name'] ?? 'Tanpa Kategori'); ?>
                            </p>

                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="product-price">
                                    Rp <?php echo number_format($product['price'], 0, ',', '.'); ?>
                                </div>
                                <span class="product-stock">
                                    <i class="fas fa-box me-1"></i><?php echo $product['stock']; ?>
                                </span>
                            </div>

                            <div class="mb-3">
                                <?php if ($product['status'] == 'active'): ?>
                                    <span class="badge badge-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">Tidak Aktif</span>
                                <?php endif; ?>
                                <span class="badge badge-info ms-1">ID: <?php echo $product['id']; ?></span>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <a href="edit_product.php?id=<?php echo $product['id']; ?>" 
                                   class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-edit me-1"></i>Edit
                                </a>
                                <a href="?delete=<?php echo $product['id']; ?>" 
                                   class="btn btn-outline-danger btn-sm"
                                   onclick="return confirm('Yakin ingin menghapus produk ini?')">
                                    <i class="fas fa-trash me-1"></i>Hapus
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </form>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <nav aria-label="Pagination" class="mt-4">
        <ul class="pagination justify-content-center">
            <?php if ($page > 1): ?>
            <li class="page-item">
                <a class="page-link" href="?page=<?php echo ($page - 1); ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&status=<?php echo $status_filter; ?>">
                    <i class="fas fa-chevron-left"></i>
                </a>
            </li>
            <?php endif; ?>

            <?php 
            $start_page = max(1, $page - 2);
            $end_page = min($total_pages, $page + 2);
            
            for ($i = $start_page; $i <= $end_page; $i++): ?>
            <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&status=<?php echo $status_filter; ?>">
                    <?php echo $i; ?>
                </a>
            </li>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
            <li class="page-item">
                <a class="page-link" href="?page=<?php echo ($page + 1); ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>&status=<?php echo $status_filter; ?>">
                    <i class="fas fa-chevron-right"></i>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </nav>
    <?php endif; ?>
</div>

<script>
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
    
    let message = '';
    switch (selectedAction) {
        case 'activate':
            message = `Aktifkan ${checkedCheckboxes.length} produk yang dipilih?`;
            break;
        case 'deactivate':
            message = `Nonaktifkan ${checkedCheckboxes.length} produk yang dipilih?`;
            break;
        case 'delete':
            message = `PERINGATAN!\n\nHapus ${checkedCheckboxes.length} produk yang dipilih?\n\nTindakan ini tidak dapat dibatalkan!`;
            break;
    }
    
    return confirm(message);
}

document.addEventListener('DOMContentLoaded', function() {
    const selectAllCheckbox = document.getElementById('selectAll');
    const productCheckboxes = document.querySelectorAll('.product-checkbox');
    const selectedCountElement = document.getElementById('selectedCount');

    // Handle Select All
    selectAllCheckbox.addEventListener('change', function() {
        productCheckboxes.forEach(checkbox => {
            checkbox.checked = this.checked;
        });
        updateSelectedCount();
    });

    // Handle individual checkboxes
    productCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            updateSelectAllState();
            updateSelectedCount();
        });
    });

    function updateSelectAllState() {
        const checkedCheckboxes = document.querySelectorAll('.product-checkbox:checked');
        selectAllCheckbox.checked = checkedCheckboxes.length === productCheckboxes.length;
        selectAllCheckbox.indeterminate = checkedCheckboxes.length > 0 && checkedCheckboxes.length < productCheckboxes.length;
    }

    function updateSelectedCount() {
        const checkedCheckboxes = document.querySelectorAll('.product-checkbox:checked');
        selectedCountElement.textContent = checkedCheckboxes.length;
    }

    // Initialize
    updateSelectedCount();
    updateSelectAllState();

    // Auto-hide alerts
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
});
</script>

<?php include '../includes/footer.php'; ?>