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
    $image = null; // Changed from $image_path to $image
    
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
            
            // Create directory if it doesn't exist
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_info = pathinfo($_FILES['product_image']['name']);
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $file_extension = strtolower($file_info['extension']);
            
            if (!in_array($file_extension, $allowed_extensions)) {
                $error_message = "Format file tidak didukung! Gunakan JPG, JPEG, PNG, GIF, atau WEBP.";
            } elseif ($_FILES['product_image']['size'] > 5 * 1024 * 1024) { // 5MB limit
                $error_message = "Ukuran file terlalu besar! Maksimal 5MB.";
            } else {
                // Generate unique filename
                $new_filename = uniqid('product_') . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['product_image']['tmp_name'], $upload_path)) {
                    $image = 'uploads/products/' . $new_filename; // Changed from $image_path to $image
                    
                    // Resize image if needed (optional)
                    resizeImage($upload_path, $upload_path, 800, 600);
                } else {
                    $error_message = "Gagal mengupload gambar!";
                }
            }
        }
        
        // Insert product if no errors
        if (!isset($error_message)) {
            try {
                // Changed column name from image_path to image
                $stmt = $pdo->prepare("INSERT INTO products (name, description, price, stock, category_id, status, image, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
                if ($stmt->execute([$name, $description, $price, $stock, $category_id, $status, $image])) {
                    $success_message = "Produk berhasil ditambahkan!";
                    // Clear form
                    $name = $description = $price = $stock = $category_id = $status = '';
                } else {
                    $error_message = "Gagal menambahkan produk!";
                    // Delete uploaded image if database insert failed
                    if ($image && file_exists('../' . $image)) {
                        unlink('../' . $image);
                    }
                }
            } catch(PDOException $e) {
                $error_message = "Terjadi kesalahan: " . $e->getMessage();
                // Delete uploaded image if database insert failed
                if ($image && file_exists('../' . $image)) {
                    unlink('../' . $image);
                }
            }
        }
    }
}

// Function to resize image
function resizeImage($source, $destination, $max_width, $max_height) {
    $image_info = getimagesize($source);
    if (!$image_info) return false;
    
    $width = $image_info[0];
    $height = $image_info[1];
    $mime = $image_info['mime'];
    
    // Calculate new dimensions
    $ratio = min($max_width / $width, $max_height / $height);
    if ($ratio >= 1) return true; // No need to resize
    
    $new_width = round($width * $ratio);
    $new_height = round($height * $ratio);
    
    // Create image resource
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
    
    // Create new image
    $new_image = imagecreatetruecolor($new_width, $new_height);
    
    // Preserve transparency for PNG and GIF
    if ($mime == 'image/png' || $mime == 'image/gif') {
        imagealphablending($new_image, false);
        imagesavealpha($new_image, true);
        $transparent = imagecolorallocatealpha($new_image, 255, 255, 255, 127);
        imagefilledrectangle($new_image, 0, 0, $new_width, $new_height, $transparent);
    }
    
    // Resize image
    imagecopyresampled($new_image, $source_image, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
    
    // Save resized image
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
    
    // Free memory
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
    $error_message = "Gagal mengambil data kategori: " . $e->getMessage();
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3">
                    <i class="fas fa-plus me-2"></i>Tambah Produk Baru
                </h1>
                <a href="manage_products.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Kembali ke Daftar Produk
                </a>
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

    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 fw-bold text-primary">
                        <i class="fas fa-edit me-2"></i>Form Tambah Produk
                    </h6>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <!-- Product Image Upload -->
                        <div class="mb-4">
                            <label for="product_image" class="form-label">Gambar Produk</label>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="image-preview-container">
                                        <img id="imagePreview" src="https://via.placeholder.com/300x225/f8f9fa/6c757d?text=Gambar+Produk" 
                                             class="img-fluid rounded border" alt="Preview Gambar" style="width: 100%; height: 225px; object-fit: cover;">
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <input type="file" class="form-control mb-2" id="product_image" name="product_image" 
                                           accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" onchange="previewImage(this)">
                                    <small class="form-text text-muted">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Format yang didukung: JPG, JPEG, PNG, GIF, WEBP. Maksimal 5MB.<br>
                                        Gambar akan otomatis diresize menjadi maksimal 800x600 pixel.
                                    </small>
                                    <div class="mt-2">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="removeImage()">
                                            <i class="fas fa-times me-1"></i>Hapus Gambar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Nama Produk <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>" 
                                           placeholder="Masukkan nama produk" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="category_id" class="form-label">Kategori <span class="text-danger">*</span></label>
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
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Deskripsi Produk</label>
                            <textarea class="form-control" id="description" name="description" rows="4" 
                                      placeholder="Masukkan deskripsi produk"><?php echo isset($description) ? htmlspecialchars($description) : ''; ?></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="price" class="form-label">Harga (Rp) <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" class="form-control" id="price" name="price" 
                                               value="<?php echo isset($price) ? $price : ''; ?>" 
                                               placeholder="0" min="0" step="0.01" required>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="stock" class="form-label">Stok <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="stock" name="stock" 
                                           value="<?php echo isset($stock) ? $stock : ''; ?>" 
                                           placeholder="0" min="0" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="active" <?php echo (isset($status) && $status == 'active') ? 'selected' : 'selected'; ?>>
                                            Aktif
                                        </option>
                                        <option value="inactive" <?php echo (isset($status) && $status == 'inactive') ? 'selected' : ''; ?>>
                                            Tidak Aktif
                                        </option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Simpan Produk
                            </button>
                            <button type="reset" class="btn btn-secondary" onclick="resetForm()">
                                <i class="fas fa-undo me-2"></i>Reset Form
                            </button>
                            <a href="manage_products.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-2"></i>Batal
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Help Panel -->
        <div class="col-lg-4">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 fw-bold text-info">
                        <i class="fas fa-info-circle me-2"></i>Petunjuk Pengisian
                    </h6>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled">
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            <strong>Gambar Produk:</strong> Upload gambar berkualitas baik untuk menarik pembeli
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            <strong>Nama Produk:</strong> Masukkan nama yang jelas dan deskriptif
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            <strong>Kategori:</strong> Pilih kategori yang sesuai dengan produk
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            <strong>Deskripsi:</strong> Jelaskan detail produk, spesifikasi, dan keunggulan
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            <strong>Harga:</strong> Masukkan harga dalam Rupiah tanpa tanda titik
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            <strong>Stok:</strong> Jumlah produk yang tersedia
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            <strong>Status:</strong> Aktif agar produk muncul di toko
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Image Upload Tips -->
            <div class="card shadow mt-4">
                <div class="card-header py-3">
                    <h6 class="m-0 fw-bold text-warning">
                        <i class="fas fa-camera me-2"></i>Tips Gambar Produk
                    </h6>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled small">
                        <li class="mb-2">
                            <i class="fas fa-lightbulb text-warning me-2"></i>
                            Gunakan pencahayaan yang baik dan terang
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-lightbulb text-warning me-2"></i>
                            Foto produk dari berbagai angle
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-lightbulb text-warning me-2"></i>
                            Background yang bersih dan tidak mengganggu
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-lightbulb text-warning me-2"></i>
                            Resolusi minimal 800x600 pixel
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-lightbulb text-warning me-2"></i>
                            Format JPEG untuk file size yang optimal
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="card shadow mt-4">
                <div class="card-header py-3">
                    <h6 class="m-0 fw-bold text-success">
                        <i class="fas fa-chart-bar me-2"></i>Statistik Produk
                    </h6>
                </div>
                <div class="card-body">
                    <?php
                    try {
                        $stmt = $pdo->query("SELECT COUNT(*) as total FROM products WHERE status = 'active'");
                        $total_active = $stmt->fetch()['total'];
                        
                        $stmt = $pdo->query("SELECT COUNT(*) as total FROM products WHERE stock < 10 AND status = 'active'");
                        $low_stock = $stmt->fetch()['total'];
                    } catch(PDOException $e) {
                        $total_active = $low_stock = 0;
                    }
                    ?>
                    <div class="row text-center">
                        <div class="col-12 mb-3">
                            <h4 class="text-primary"><?php echo $total_active; ?></h4>
                            <p class="text-muted mb-0">Produk Aktif</p>
                        </div>
                        <div class="col-12">
                            <h4 class="text-warning"><?php echo $low_stock; ?></h4>
                            <p class="text-muted mb-0">Stok Menipis</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script>
// Image preview function
function previewImage(input) {
    const preview = document.getElementById('imagePreview');
    const file = input.files[0];
    
    if (file) {
        // Check file size (5MB = 5 * 1024 * 1024 bytes)
        if (file.size > 5 * 1024 * 1024) {
            alert('Ukuran file terlalu besar! Maksimal 5MB.');
            input.value = '';
            return;
        }
        
        // Check file type
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
            alert('Format file tidak didukung! Gunakan JPG, JPEG, PNG, GIF, atau WEBP.');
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

// Remove image function
function removeImage() {
    const preview = document.getElementById('imagePreview');
    const input = document.getElementById('product_image');
    
    preview.src = 'https://via.placeholder.com/300x225/f8f9fa/6c757d?text=Gambar+Produk';
    input.value = '';
}

// Reset form function
function resetForm() {
    if (confirm('Reset semua data form?')) {
        document.querySelector('form').reset();
        removeImage();
    }
}

// Format price input with thousand separator
document.getElementById('price').addEventListener('input', function(e) {
    let value = e.target.value.replace(/\D/g, '');
    e.target.value = value;
});

// Auto focus on name field
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('name').focus();
    
    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);
});

// Drag and drop functionality
const imageContainer = document.querySelector('.image-preview-container');
const fileInput = document.getElementById('product_image');

imageContainer.addEventListener('dragover', function(e) {
    e.preventDefault();
    e.stopPropagation();
    this.style.border = '2px dashed #007bff';
    this.style.backgroundColor = '#f8f9ff';
});

imageContainer.addEventListener('dragleave', function(e) {
    e.preventDefault();
    e.stopPropagation();
    this.style.border = 'none';
    this.style.backgroundColor = 'transparent';
});

imageContainer.addEventListener('drop', function(e) {
    e.preventDefault();
    e.stopPropagation();
    this.style.border = 'none';
    this.style.backgroundColor = 'transparent';
    
    const files = e.dataTransfer.files;
    if (files.length > 0) {
        fileInput.files = files;
        previewImage(fileInput);
    }
});

// Click to upload
imageContainer.addEventListener('click', function() {
    fileInput.click();
});

// Add loading state to submit button
document.querySelector('form').addEventListener('submit', function() {
    const submitBtn = document.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Menyimpan...';
});
</script>

<style>
.image-preview-container {
    cursor: pointer;
    transition: all 0.3s ease;
    position: relative;
}

.image-preview-container:hover {
    transform: scale(1.02);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.image-preview-container::after {
    content: 'Klik atau drag & drop gambar di sini';
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: rgba(0,0,0,0.7);
    color: white;
    padding: 8px 12px;
    border-radius: 4px;
    font-size: 12px;
    opacity: 0;
    transition: opacity 0.3s ease;
    pointer-events: none;
    text-align: center;
    white-space: nowrap;
}

.image-preview-container:hover::after {
    opacity: 1;
}

.form-control:focus, .form-select:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.btn-outline-secondary:hover {
    background-color: #6c757d;
    border-color: #6c757d;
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
</style>

</body>
</html>