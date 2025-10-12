<?php
session_start();
include '../config/database.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$page_title = 'Edit Produk - Admin';

// Get product ID
$product_id = $_GET['id'] ?? 0;

if (!is_numeric($product_id) || $product_id <= 0) {
    header('Location: manage_products.php?error=invalid_id');
    exit;
}

// Get product data
try {
    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        header('Location: manage_products.php?error=product_not_found');
        exit;
    }
} catch(PDOException $e) {
    header('Location: manage_products.php?error=database_error');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $category_id = $_POST['category_id'];
    $status = $_POST['status'];
    $current_image = $product['image']; // Keep current image by default
    $image_updated = false;
    
    // Validation
    if (empty($name) || empty($price) || empty($stock) || empty($category_id)) {
        $error_message = "Semua field wajib harus diisi!";
    } elseif (!is_numeric($price) || $price <= 0) {
        $error_message = "Harga harus berupa angka positif!";
    } elseif (!is_numeric($stock) || $stock < 0) {
        $error_message = "Stok harus berupa angka non-negatif!";
    } else {
        // Handle image upload if new image is uploaded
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
                    // Delete old image if exists
                    if ($current_image && file_exists('../' . $current_image)) {
                        unlink('../' . $current_image);
                    }
                    
                    $current_image = 'uploads/products/' . $new_filename;
                    $image_updated = true;
                    
                    // Try to resize image if GD extension is available
                    if (extension_loaded('gd')) {
                        resizeImage($upload_path, $upload_path, 800, 600);
                    }
                } else {
                    $error_message = "Gagal mengupload gambar!";
                }
            }
        }
        
        // Update product if no errors
        if (!isset($error_message)) {
            try {
                $stmt = $pdo->prepare("UPDATE products SET name=?, description=?, price=?, stock=?, category_id=?, status=?, image=?, updated_at=NOW() WHERE id=?");
                if ($stmt->execute([$name, $description, $price, $stock, $category_id, $status, $current_image, $product_id])) {
                    $success_message = "Produk berhasil diupdate!";
                    if ($image_updated) {
                        $success_message .= " Gambar produk juga berhasil diperbarui.";
                        if (!extension_loaded('gd')) {
                            $success_message .= " (Gambar tidak diresize karena GD extension tidak aktif)";
                        }
                    }
                    
                    // Refresh product data
                    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
                    $stmt->execute([$product_id]);
                    $product = $stmt->fetch(PDO::FETCH_ASSOC);
                } else {
                    $error_message = "Gagal mengupdate produk!";
                    // If image was uploaded but database update failed, delete the new image
                    if ($image_updated && file_exists('../' . $current_image)) {
                        unlink('../' . $current_image);
                    }
                }
            } catch(PDOException $e) {
                $error_message = "Terjadi kesalahan: " . $e->getMessage();
                // If image was uploaded but database update failed, delete the new image
                if ($image_updated && file_exists('../' . $current_image)) {
                    unlink('../' . $current_image);
                }
            }
        }
    }
}

// Function to resize image (only works if GD extension is loaded)
function resizeImage($source, $destination, $max_width, $max_height) {
    // Check if GD extension is loaded
    if (!extension_loaded('gd')) {
        return false;
    }
    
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
            if (function_exists('imagecreatefromwebp')) {
                $source_image = imagecreatefromwebp($source);
            } else {
                return false;
            }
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
            if (function_exists('imagewebp')) {
                imagewebp($new_image, $destination, 85);
            }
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
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container-fluid mt-4">
    <!-- Check GD Extension Status -->
    <?php if (!extension_loaded('gd')): ?>
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <strong>Peringatan:</strong> GD extension tidak aktif. Gambar yang diupload tidak akan diresize otomatis. 
        Untuk mengaktifkan, uncomment <code>extension=gd</code> di file php.ini dan restart Apache.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3">
                    <i class="fas fa-edit me-2"></i>Edit Produk
                </h1>
                <div>
                    <a href="manage_products.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Kembali ke Daftar Produk
                    </a>
                    <a href="add_product.php" class="btn btn-success">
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

    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 fw-bold text-primary">
                        <i class="fas fa-edit me-2"></i>Form Edit Produk - ID: <?php echo $product['id']; ?>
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
                                        <?php 
                                        $current_image_src = $product['image'] && file_exists('../' . $product['image']) 
                                            ? '../' . $product['image'] 
                                            : 'https://via.placeholder.com/300x225/f8f9fa/6c757d?text=' . urlencode(substr($product['name'], 0, 10));
                                        ?>
                                        <img id="imagePreview" src="<?php echo $current_image_src; ?>" 
                                             class="img-fluid rounded border" alt="Preview Gambar" 
                                             style="width: 100%; height: 225px; object-fit: cover;">
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <input type="file" class="form-control mb-2" id="product_image" name="product_image" 
                                           accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" onchange="previewImage(this)">
                                    <small class="form-text text-muted">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Format yang didukung: JPG, JPEG, PNG, GIF, WEBP. Maksimal 5MB.<br>
                                        Kosongkan jika tidak ingin mengganti gambar. 
                                        <?php if (extension_loaded('gd')): ?>
                                        Gambar akan otomatis diresize menjadi maksimal 800x600 pixel.
                                        <?php else: ?>
                                        <span class="text-warning">Gambar tidak akan diresize (GD extension tidak aktif).</span>
                                        <?php endif; ?>
                                    </small>
                                    <div class="mt-2">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="resetImage()">
                                            <i class="fas fa-undo me-1"></i>Reset ke Gambar Asli
                                        </button>
                                        <?php if ($product['image']): ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeCurrentImage()">
                                            <i class="fas fa-trash me-1"></i>Hapus Gambar Saat Ini
                                        </button>
                                        <?php endif; ?>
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
                                           value="<?php echo htmlspecialchars($product['name']); ?>" 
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
                                                <?php echo ($product['category_id'] == $category['id']) ? 'selected' : ''; ?>>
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
                                      placeholder="Masukkan deskripsi produk"><?php echo htmlspecialchars($product['description']); ?></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="price" class="form-label">Harga (Rp) <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" class="form-control" id="price" name="price" 
                                               value="<?php echo $product['price']; ?>" 
                                               placeholder="0" min="0" step="0.01" required>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="stock" class="form-label">Stok <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="stock" name="stock" 
                                           value="<?php echo $product['stock']; ?>" 
                                           placeholder="0" min="0" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="active" <?php echo ($product['status'] == 'active') ? 'selected' : ''; ?>>
                                            Aktif
                                        </option>
                                        <option value="inactive" <?php echo ($product['status'] == 'inactive') ? 'selected' : ''; ?>>
                                            Tidak Aktif
                                        </option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Update Produk
                            </button>
                            <button type="reset" class="btn btn-secondary">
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

        <!-- Product Info Panel -->
        <div class="col-lg-4">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 fw-bold text-info">
                        <i class="fas fa-info-circle me-2"></i>Informasi Produk
                    </h6>
                </div>
                <div class="card-body">
                    <div class="text-center mb-3">
                        <?php 
                        $display_image = $product['image'] && file_exists('../' . $product['image']) 
                            ? '../' . $product['image'] 
                            : 'https://via.placeholder.com/200x150/f8f9fa/6c757d?text=' . urlencode(substr($product['name'], 0, 10));
                        ?>
                        <img src="<?php echo $display_image; ?>" 
                             class="img-fluid rounded" alt="<?php echo htmlspecialchars($product['name']); ?>"
                             style="max-height: 150px; object-fit: cover;">
                    </div>
                    
                    <table class="table table-sm">
                        <tr>
                            <td><strong>ID Produk:</strong></td>
                            <td><?php echo $product['id']; ?></td>
                        </tr>
                        <tr>
                            <td><strong>Kategori Saat Ini:</strong></td>
                            <td>
                                <span class="badge bg-info">
                                    <?php echo htmlspecialchars($product['category_name'] ?? 'Tanpa Kategori'); ?>
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Gambar:</strong></td>
                            <td>
                                <?php if ($product['image']): ?>
                                    <span class="badge bg-success">Ada</span>
                                    <br><small class="text-muted"><?php echo htmlspecialchars($product['image']); ?></small>
                                <?php else: ?>
                                    <span class="badge bg-warning">Tidak Ada</span>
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
                        <tr>
                            <td><strong>Status Stok:</strong></td>
                            <td>
                                <?php if ($product['stock'] == 0): ?>
                                    <span class="badge bg-danger">Habis</span>
                                <?php elseif ($product['stock'] < 10): ?>
                                    <span class="badge bg-warning">Menipis</span>
                                <?php else: ?>
                                    <span class="badge bg-success">Tersedia</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <td><strong>GD Extension:</strong></td>
                            <td>
                                <?php if (extension_loaded('gd')): ?>
                                    <span class="badge bg-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Tidak Aktif</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    </table>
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
                            Upload gambar baru untuk mengganti gambar lama
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-lightbulb text-warning me-2"></i>
                            Gambar lama akan dihapus otomatis saat upload berhasil
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-lightbulb text-warning me-2"></i>
                            Gunakan pencahayaan yang baik dan terang
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-lightbulb text-warning me-2"></i>
                            Format JPEG untuk file size yang optimal
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-lightbulb text-warning me-2"></i>
                            Maksimal ukuran file 5MB
                        </li>
                        <?php if (!extension_loaded('gd')): ?>
                        <li class="mb-2 text-warning">
                            <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                            Aktifkan GD extension untuk auto-resize gambar
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card shadow mt-4">
                <div class="card-header py-3">
                    <h6 class="m-0 fw-bold text-success">
                        <i class="fas fa-bolt me-2"></i>Aksi Cepat
                    </h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="../pages/product_detail.php?id=<?php echo $product['id']; ?>" 
                           class="btn btn-outline-primary btn-sm" target="_blank">
                            <i class="fas fa-eye me-2"></i>Lihat di Toko
                        </a>
                        <button class="btn btn-outline-warning btn-sm" 
                                onclick="duplicateProduct(<?php echo $product['id']; ?>)">
                            <i class="fas fa-copy me-2"></i>Duplikat Produk
                        </button>
                        <a href="delete_product.php?id=<?php echo $product['id']; ?>" 
                           class="btn btn-outline-danger btn-sm"
                           onclick="return confirm('Apakah Anda yakin ingin menghapus produk <?php echo htmlspecialchars($product['name']); ?>?')">
                            <i class="fas fa-trash me-2"></i>Hapus Produk
                        </a>
                    </div>
                </div>
            </div>

            <!-- Product History -->
            <div class="card shadow mt-4">
                <div class="card-header py-3">
                    <h6 class="m-0 fw-bold text-warning">
                        <i class="fas fa-history me-2"></i>Riwayat Pesanan
                    </h6>
                </div>
                <div class="card-body">
                    <?php
                    try {
                        $stmt = $pdo->prepare("SELECT COUNT(*) as total_orders, COALESCE(SUM(oi.quantity), 0) as total_sold 
                                              FROM order_items oi 
                                              JOIN orders o ON oi.order_id = o.id 
                                              WHERE oi.product_id = ? AND o.status != 'cancelled'");
                        $stmt->execute([$product_id]);
                        $order_stats = $stmt->fetch(PDO::FETCH_ASSOC);
                    } catch(PDOException $e) {
                        $order_stats = ['total_orders' => 0, 'total_sold' => 0];
                    }
                    ?>
                    <div class="row text-center">
                        <div class="col-6 mb-2">
                            <h5 class="text-primary"><?php echo $order_stats['total_orders']; ?></h5>
                            <small class="text-muted">Total Pesanan</small>
                        </div>
                        <div class="col-6 mb-2">
                            <h5 class="text-success"><?php echo $order_stats['total_sold']; ?></h5>
                            <small class="text-muted">Total Terjual</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script>
// Store original image source
const originalImageSrc = "<?php echo $current_image_src; ?>";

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

// Reset to original image
function resetImage() {
    const preview = document.getElementById('imagePreview');
    const input = document.getElementById('product_image');
    
    preview.src = originalImageSrc;
    input.value = '';
}

// Remove current image (set to placeholder)
function removeCurrentImage() {
    if (confirm('Hapus gambar produk saat ini? Gambar akan dihapus secara permanen.')) {
        // This would require a separate AJAX call to delete the image from server
        // For now, just show placeholder
        const preview = document.getElementById('imagePreview');
        preview.src = 'https://via.placeholder.com/300x225/f8f9fa/6c757d?text=No+Image';
        
        // You would need to implement server-side deletion here
        alert('Fitur hapus gambar akan segera tersedia! Untuk sementara, upload gambar baru untuk mengganti.');
    }
}

function duplicateProduct(id) {
    if (confirm('Duplikat produk ini dengan data yang sama?')) {
        // This would normally send an AJAX request to duplicate the product
        alert('Fitur duplikat akan segera tersedia!');
    }
}

function duplicateProduct(id) {
    if (confirm('Duplikat produk ini dengan data yang sama?')) {
        // This would normally send an AJAX request to duplicate the product
        alert('Fitur duplikat akan segera tersedia!');
    }
}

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

// Reset form to original values
document.querySelector('button[type="reset"]').addEventListener('click', function(e) {
    e.preventDefault();
    if (confirm('Reset form ke nilai awal?')) {
        location.reload();
    }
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
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Memperbarui...';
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
    content: 'Klik atau drag & drop untuk mengganti gambar';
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