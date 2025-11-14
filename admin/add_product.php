<?php
session_start();
include '../config/database.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$page_title = 'Tambah Produk - Admin';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $category_id = $_POST['category_id'];
    $status = $_POST['status'];
    $image = null;
    
    // Validation
    if (empty($name) || empty($price) || empty($stock) || empty($category_id)) {
        $error_message = "Semua field wajib harus diisi!";
    } elseif (!is_numeric($price) || $price <= 0) {
        $error_message = "Harga harus berupa angka positif!";
    } elseif (!is_numeric($stock) || $stock < 0) {
        $error_message = "Stok harus berupa angka non-negatif!";
    } else {
        // Handle image upload
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] == 0) {
            $upload_dir = '../uploads/products/';
            
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_info = pathinfo($_FILES['product_image']['name']);
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $file_extension = strtolower($file_info['extension']);
            
            if (!in_array($file_extension, $allowed_extensions)) {
                $error_message = "Format file tidak didukung! Gunakan JPG, JPEG, PNG, GIF, atau WEBP.";
            } elseif ($_FILES['product_image']['size'] > 5 * 1024 * 1024) {
                $error_message = "Ukuran file terlalu besar! Maksimal 5MB.";
            } else {
                $new_filename = uniqid('product_') . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['product_image']['tmp_name'], $upload_path)) {
                    $image = 'uploads/products/' . $new_filename;
                    resizeImage($upload_path, $upload_path, 800, 600);
                } else {
                    $error_message = "Gagal mengupload gambar!";
                }
            }
        }
        
        if (!isset($error_message)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO products (name, description, price, stock, category_id, status, image, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
                if ($stmt->execute([$name, $description, $price, $stock, $category_id, $status, $image])) {
                    $success_message = "Produk berhasil ditambahkan!";
                    $name = $description = $price = $stock = $category_id = $status = '';
                } else {
                    $error_message = "Gagal menambahkan produk!";
                    if ($image && file_exists('../' . $image)) {
                        unlink('../' . $image);
                    }
                }
            } catch(PDOException $e) {
                $error_message = "Terjadi kesalahan: " . $e->getMessage();
                if ($image && file_exists('../' . $image)) {
                    unlink('../' . $image);
                }
            }
        }
    }
}

// Function to resize image
function resizeImage($source, $destination, $max_width, $max_height) {
    // Check if GD extension is loaded
    if (!extension_loaded('gd')) {
        error_log('GD extension is not loaded. Image resizing skipped.');
        return true; // Return true to continue without resizing
    }
    
    $image_info = getimagesize($source);
    if (!$image_info) return false;
    
    $width = $image_info[0];
    $height = $image_info[1];
    $mime = $image_info['mime'];
    
    $ratio = min($max_width / $width, $max_height / $height);
    if ($ratio >= 1) return true;
    
    $new_width = round($width * $ratio);
    $new_height = round($height * $ratio);
    
    switch ($mime) {
        case 'image/jpeg':
            $source_image = imagecreatefromjpeg($source);
            break;
        case 'image/png':
            $source_image = imagecreatefrompng($source);
            break;
        case 'image/gif':
            $source_image = imagecreatefromgif($source);
            break;
        case 'image/webp':
            $source_image = imagecreatefromwebp($source);
            break;
        default:
            return false;
    }
    
    if (!$source_image) return false;
    
    $new_image = imagecreatetruecolor($new_width, $new_height);
    
    if ($mime == 'image/png' || $mime == 'image/gif') {
        imagealphablending($new_image, false);
        imagesavealpha($new_image, true);
        $transparent = imagecolorallocatealpha($new_image, 255, 255, 255, 127);
        imagefilledrectangle($new_image, 0, 0, $new_width, $new_height, $transparent);
    }
    
    imagecopyresampled($new_image, $source_image, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
    
    switch ($mime) {
        case 'image/jpeg':
            imagejpeg($new_image, $destination, 85);
            break;
        case 'image/png':
            imagepng($new_image, $destination, 8);
            break;
        case 'image/gif':
            imagegif($new_image, $destination);
            break;
        case 'image/webp':
            imagewebp($new_image, $destination, 85);
            break;
    }
    
    imagedestroy($source_image);
    imagedestroy($new_image);
    
    return true;
}

// Get categories
try {
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $categories = [];
}

// Get stats
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM products WHERE status = 'active'");
    $total_active = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM products WHERE stock < 10 AND status = 'active'");
    $low_stock = $stmt->fetch()['total'];
} catch(PDOException $e) {
    $total_active = $low_stock = 0;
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

.page-header .btn {
    border-radius: 8px;
    font-weight: 600;
    transition: all 0.3s ease;
}

.page-header .btn-secondary {
    background: #6b7280;
    border: none;
}

.page-header .btn-secondary:hover {
    background: #4b5563;
    transform: translateY(-2px);
}

.form-card {
    background: #FFFFFF;
    border: 1px solid #e8edf2;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    margin-bottom: 30px;
}

.form-card .card-body {
    padding: 30px;
}

.form-label {
    color: #212529;
    font-weight: 600;
    margin-bottom: 8px;
}

.form-control,
.form-select {
    background-color: #f8f9fa;
    border: 1px solid #e8edf2;
    color: #212529;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.form-control:focus,
.form-select:focus {
    background-color: #FFFFFF;
    border-color: #2563eb;
    box-shadow: 0 0 0 0.2rem rgba(37, 99, 235, 0.15);
}

.image-upload-container {
    border: 2px dashed #e8edf2;
    border-radius: 12px;
    padding: 30px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
    background: #f8f9fa;
}

.image-upload-container:hover {
    border-color: #2563eb;
    background: #eff6ff;
}

.image-preview {
    max-width: 100%;
    height: 300px;
    object-fit: cover;
    border-radius: 12px;
    border: 2px solid #e8edf2;
}

.btn-primary {
    background: #2563eb;
    border: none;
    font-weight: 600;
    border-radius: 8px;
    padding: 12px 24px;
    transition: all 0.3s ease;
}

.btn-primary:hover {
    background: #1d4ed8;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
}

.btn-secondary {
    background: #6b7280;
    border: none;
    font-weight: 600;
    border-radius: 8px;
    padding: 12px 24px;
}

.btn-secondary:hover {
    background: #4b5563;
}

.btn-outline-secondary {
    color: #6b7280;
    border-color: #e8edf2;
    font-weight: 600;
    border-radius: 8px;
    padding: 12px 24px;
}

.btn-outline-secondary:hover {
    background: #6b7280;
    border-color: #6b7280;
    color: white;
}

.info-card {
    background: #FFFFFF;
    border: 1px solid #e8edf2;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.info-card h6 {
    color: #2563eb;
    font-weight: 700;
    margin-bottom: 15px;
}

.info-item {
    padding: 10px 0;
    border-bottom: 1px solid #f3f4f6;
}

.info-item:last-child {
    border-bottom: none;
}

.info-item i {
    color: #2563eb;
    width: 20px;
}

.stats-card {
    background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
    border-radius: 12px;
    padding: 20px;
    color: white;
    text-align: center;
    margin-bottom: 20px;
}

.stats-card h3 {
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 5px;
}

.stats-card p {
    opacity: 0.9;
    margin: 0;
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

.text-danger {
    color: #ef4444 !important;
}

@media (max-width: 768px) {
    .page-header {
        padding: 20px 0;
    }
    
    .form-card .card-body {
        padding: 20px;
    }
}
</style>

<div class="page-header">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h1 class="h3 mb-0">
                    <i class="fas fa-plus me-2"></i>Tambah Produk Baru
                </h1>
            </div>
            <div class="col-md-6 text-md-end mt-3 mt-md-0">
                <a href="manage_products.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Kembali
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

    <div class="row">
        <!-- Form Column -->
        <div class="col-lg-8">
            <div class="form-card">
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <!-- Image Upload -->
                        <div class="mb-4">
                            <label class="form-label">Gambar Produk</label>
                            <div class="image-upload-container" onclick="document.getElementById('product_image').click()">
                                <img id="imagePreview" 
                                     src="https://via.placeholder.com/400x300/f8f9fa/2563eb?text=Upload+Gambar" 
                                     class="image-preview" 
                                     alt="Preview">
                                <div class="mt-3">
                                    <i class="fas fa-cloud-upload-alt fa-2x text-muted mb-2"></i>
                                    <p class="text-muted mb-0">Klik atau drag & drop gambar di sini</p>
                                    <small class="text-muted">Format: JPG, PNG, GIF, WEBP. Max: 5MB</small>
                                </div>
                            </div>
                            <input type="file" 
                                   class="d-none" 
                                   id="product_image" 
                                   name="product_image" 
                                   accept="image/*" 
                                   onchange="previewImage(this)">
                            <button type="button" class="btn btn-outline-secondary btn-sm mt-2" onclick="removeImage()">
                                <i class="fas fa-times me-1"></i>Hapus Gambar
                            </button>
                        </div>

                        <hr class="my-4">

                        <!-- Product Name -->
                        <div class="mb-3">
                            <label for="name" class="form-label">
                                Nama Produk <span class="text-danger">*</span>
                            </label>
                            <input type="text" 
                                   class="form-control" 
                                   id="name" 
                                   name="name" 
                                   value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>" 
                                   placeholder="Contoh: Seragam SMA Putih Lengan Panjang" 
                                   required>
                        </div>

                        <!-- Category & Status -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="category_id" class="form-label">
                                        Kategori <span class="text-danger">*</span>
                                    </label>
                                    <select class="form-select" id="category_id" name="category_id" required>
                                        <option value="">Pilih Kategori</option>
                                        <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>" 
                                                <?php echo (isset($category_id) && $category_id == $category['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="status" class="form-label">
                                        Status <span class="text-danger">*</span>
                                    </label>
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="active" selected>Aktif</option>
                                        <option value="inactive">Tidak Aktif</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Description -->
                        <div class="mb-3">
                            <label for="description" class="form-label">Deskripsi Produk</label>
                            <textarea class="form-control" 
                                      id="description" 
                                      name="description" 
                                      rows="4" 
                                      placeholder="Jelaskan detail produk, bahan, ukuran, dll."><?php echo isset($description) ? htmlspecialchars($description) : ''; ?></textarea>
                        </div>

                        <!-- Price & Stock -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="price" class="form-label">
                                        Harga (Rp) <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" 
                                               class="form-control" 
                                               id="price" 
                                               name="price" 
                                               value="<?php echo isset($price) ? $price : ''; ?>" 
                                               placeholder="50000" 
                                               min="0" 
                                               required>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="stock" class="form-label">
                                        Stok <span class="text-danger">*</span>
                                    </label>
                                    <input type="number" 
                                           class="form-control" 
                                           id="stock" 
                                           name="stock" 
                                           value="<?php echo isset($stock) ? $stock : ''; ?>" 
                                           placeholder="100" 
                                           min="0" 
                                           required>
                                </div>
                            </div>
                        </div>

                        <!-- Buttons -->
                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Simpan Produk
                            </button>
                            <button type="reset" class="btn btn-secondary" onclick="return confirm('Reset form?')">
                                <i class="fas fa-undo me-2"></i>Reset
                            </button>
                            <a href="manage_products.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-2"></i>Batal
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Info Column -->
        <div class="col-lg-4">
            <!-- Stats -->
            <div class="row">
                <div class="col-md-6 col-lg-12">
                    <div class="stats-card">
                        <h3><?php echo $total_active; ?></h3>
                        <p>Produk Aktif</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-12">
                    <div class="stats-card" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                        <h3><?php echo $low_stock; ?></h3>
                        <p>Stok Menipis</p>
                    </div>
                </div>
            </div>

            <!-- Tips -->
            <div class="info-card">
                <h6><i class="fas fa-lightbulb me-2"></i>Tips Pengisian</h6>
                <div class="info-item">
                    <i class="fas fa-check"></i>
                    <small>Gunakan nama produk yang jelas dan deskriptif</small>
                </div>
                <div class="info-item">
                    <i class="fas fa-check"></i>
                    <small>Upload gambar berkualitas tinggi</small>
                </div>
                <div class="info-item">
                    <i class="fas fa-check"></i>
                    <small>Tulis deskripsi detail dan informatif</small>
                </div>
                <div class="info-item">
                    <i class="fas fa-check"></i>
                    <small>Pastikan harga dan stok akurat</small>
                </div>
                <div class="info-item">
                    <i class="fas fa-check"></i>
                    <small>Pilih kategori yang sesuai</small>
                </div>
            </div>

            <!-- Image Tips -->
            <div class="info-card">
                <h6><i class="fas fa-camera me-2"></i>Tips Foto Produk</h6>
                <div class="info-item">
                    <i class="fas fa-sun"></i>
                    <small>Gunakan pencahayaan yang baik</small>
                </div>
                <div class="info-item">
                    <i class="fas fa-image"></i>
                    <small>Background bersih dan rapi</small>
                </div>
                <div class="info-item">
                    <i class="fas fa-expand"></i>
                    <small>Resolusi minimal 800x600px</small>
                </div>
                <div class="info-item">
                    <i class="fas fa-file-image"></i>
                    <small>Format JPEG untuk ukuran optimal</small>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function previewImage(input) {
    const preview = document.getElementById('imagePreview');
    const file = input.files[0];
    
    if (file) {
        if (file.size > 5 * 1024 * 1024) {
            alert('Ukuran file terlalu besar! Maksimal 5MB.');
            input.value = '';
            return;
        }
        
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
            alert('Format file tidak didukung!');
            input.value = '';
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
        };
        reader.readAsDataURL(file);
    }
}

function removeImage() {
    document.getElementById('imagePreview').src = 'https://via.placeholder.com/400x300/f8f9fa/2563eb?text=Upload+Gambar';
    document.getElementById('product_image').value = '';
}

// Drag and drop
const uploadContainer = document.querySelector('.image-upload-container');
const fileInput = document.getElementById('product_image');

uploadContainer.addEventListener('dragover', function(e) {
    e.preventDefault();
    this.style.borderColor = '#2563eb';
    this.style.background = '#eff6ff';
});

uploadContainer.addEventListener('dragleave', function(e) {
    e.preventDefault();
    this.style.borderColor = '#e8edf2';
    this.style.background = '#f8f9fa';
});

uploadContainer.addEventListener('drop', function(e) {
    e.preventDefault();
    this.style.borderColor = '#e8edf2';
    this.style.background = '#f8f9fa';
    
    const files = e.dataTransfer.files;
    if (files.length > 0) {
        fileInput.files = files;
        previewImage(fileInput);
    }
});

// Auto-hide alerts
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);
    
    // Focus first input
    document.getElementById('name').focus();
});

// Loading state on submit
document.querySelector('form').addEventListener('submit', function() {
    const btn = document.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Menyimpan...';
});
</script>

<?php include '../includes/footer.php'; ?>