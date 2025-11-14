<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$is_admin = $_SESSION['role'] === 'admin';

// Create profile_photos directory if it doesn't exist
$upload_dir = '../uploads/profile_photos/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Function to handle profile photo upload
function uploadProfilePhoto($file, $user_id) {
    global $upload_dir;
    
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Gagal mengunggah foto');
    }
    
    if (!in_array($file['type'], $allowed_types)) {
        throw new Exception('Format foto tidak valid. Gunakan JPG, PNG, atau GIF');
    }
    
    if ($file['size'] > $max_size) {
        throw new Exception('Ukuran foto terlalu besar. Maksimal 5MB');
    }
    
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'profile_' . $user_id . '_' . uniqid() . '.' . $extension;
    $filepath = $upload_dir . $filename;
    
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        throw new Exception('Gagal menyimpan foto');
    }
    
    return 'uploads/profile_photos/' . $filename;
}

// Function to delete old profile photo
function deleteOldProfilePhoto($photo_path) {
    if ($photo_path && file_exists('../' . $photo_path)) {
        unlink('../' . $photo_path);
    }
}

if (isset($_POST['update_profile'])) {
    try {
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $address = trim($_POST['address']);
        
        $errors = [];
        
        if (empty($full_name)) {
            $errors[] = "Nama lengkap harus diisi.";
        }
        
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Email tidak valid.";
        }
        
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user_id]);
        if ($stmt->fetch()) {
            $errors[] = "Email sudah digunakan oleh pengguna lain.";
        }
        
        if (empty($errors)) {
            // Handle profile photo upload
            if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
                // Get old photo
                $old_photo_stmt = $pdo->prepare("SELECT profile_photo FROM users WHERE id = ?");
                $old_photo_stmt->execute([$user_id]);
                $old_photo = $old_photo_stmt->fetchColumn();
                
                // Upload new photo
                $photo_path = uploadProfilePhoto($_FILES['profile_photo'], $user_id);
                
                // Delete old photo
                if ($old_photo) {
                    deleteOldProfilePhoto($old_photo);
                }
                
                // Update with new photo
                $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, address = ?, profile_photo = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$full_name, $email, $phone, $address, $photo_path, $user_id]);
            } else {
                // No new photo uploaded
                $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, address = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$full_name, $email, $phone, $address, $user_id]);
            }
            
            $_SESSION['full_name'] = $full_name;
            $_SESSION['success'] = "Profil berhasil diperbarui.";
            
            header("Location: profile.php");
            exit();
        }
    } catch (Exception $e) {
        $errors[] = $e->getMessage();
    }
}

if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    $errors_password = [];
    
    if (empty($current_password)) {
        $errors_password[] = "Password saat ini harus diisi.";
    }
    
    if (empty($new_password) || strlen($new_password) < 6) {
        $errors_password[] = "Password baru minimal 6 karakter.";
    }
    
    if ($new_password !== $confirm_password) {
        $errors_password[] = "Konfirmasi password tidak cocok.";
    }
    
    if (empty($errors_password)) {
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($current_password, $user['password'])) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$hashed_password, $user_id]);
            
            $_SESSION['success'] = "Password berhasil diubah.";
            header("Location: profile.php");
            exit();
        } else {
            $errors_password[] = "Password saat ini tidak benar.";
        }
    }
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Only get stats for customers
if (!$is_admin) {
    $stats_query = "
        SELECT 
            COUNT(CASE WHEN o.status = 'delivered' THEN 1 END) as completed_orders,
            COUNT(CASE WHEN o.status IN ('pending', 'processing', 'shipped') THEN 1 END) as active_orders,
            COUNT(o.id) as total_orders,
            COALESCE(SUM(CASE WHEN o.status = 'delivered' THEN o.total_amount END), 0) as total_spent
        FROM orders o 
        WHERE o.user_id = ?
    ";
    $stmt = $pdo->prepare($stats_query);
    $stmt->execute([$user_id]);
    $stats = $stmt->fetch();

    $recent_orders_query = "
        SELECT o.*, COUNT(oi.id) as item_count 
        FROM orders o 
        LEFT JOIN order_items oi ON o.id = oi.order_id 
        WHERE o.user_id = ? 
        GROUP BY o.id 
        ORDER BY o.order_date DESC 
        LIMIT 5
    ";
    $stmt = $pdo->prepare($recent_orders_query);
    $stmt->execute([$user_id]);
    $recent_orders = $stmt->fetchAll();
} else {
    // For admin, set empty stats and orders
    $stats = ['total_orders' => 0, 'completed_orders' => 0, 'active_orders' => 0, 'total_spent' => 0];
    $recent_orders = [];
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

body {
    background: #E9ECEF;
}

.profile-header {
    background: #FFFFFF;
    border-bottom: 3px solid #3B82F6;
    padding: 30px;
    margin-bottom: 30px;
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.05);
}

.profile-avatar {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: #3B82F6;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    margin-bottom: 15px;
}

.profile-header h2 {
    color: #212529;
    font-weight: 700;
}

.profile-header p {
    color: #6c757d;
}

.stat-card {
    background: #FFFFFF;
    border-radius: 12px;
    padding: 25px;
    text-align: center;
    border: 1px solid #DEE2E6;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
    height: 100%;
}

.stat-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 8px 24px rgba(59, 130, 246, 0.2);
    border-color: #3B82F6;
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 15px;
    font-size: 1.5rem;
}

.stat-number {
    font-size: 1.8rem;
    font-weight: 700;
    color: #212529;
    margin-bottom: 5px;
}

.stat-label {
    color: #6c757d;
    font-size: 0.9rem;
}

.nav-link {
    color: #6c757d !important;
    border: none;
    border-radius: 8px;
    margin-right: 10px;
    padding: 10px 20px;
    transition: all 0.3s ease;
    font-weight: 500;
}

.nav-link.active {
    background: #3B82F6 !important;
    color: #FFFFFF !important;
}

.profile-content {
    background: #FFFFFF;
    border-radius: 12px;
    padding: 30px;
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.05);
}

.form-control, .form-floating > .form-control {
    background: #F8F9FA;
    border: 1px solid #DEE2E6;
    border-radius: 8px;
    color: #212529;
}

.form-control:focus, .form-floating > .form-control:focus {
    background: #FFFFFF;
    border-color: #3B82F6;
    box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25);
}

.form-floating > label {
    color: #6c757d;
}

.btn-primary {
    background: #3B82F6;
    border: none;
    font-weight: 600;
    border-radius: 8px;
}

.btn-primary:hover {
    background: #2563EB;
}

.btn-outline-primary {
    color: #3B82F6;
    border-color: #3B82F6;
    font-weight: 600;
}

.btn-outline-primary:hover {
    background: #3B82F6;
    color: #FFFFFF;
}

.btn-outline-success {
    color: #28A745;
    border-color: #28A745;
    font-weight: 600;
}

.btn-outline-success:hover {
    background: #28A745;
    color: #FFFFFF;
}

.btn-outline-info {
    color: #0dcaf0;
    border-color: #0dcaf0;
    font-weight: 600;
}

.btn-outline-info:hover {
    background: #0dcaf0;
    color: #FFFFFF;
}

.card {
    background: #FFFFFF;
    border: 1px solid #DEE2E6;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.card-header {
    background: transparent !important;
    border-bottom: 1px solid #DEE2E6;
    padding: 20px;
}

.card-body {
    padding: 20px;
}

.card-footer {
    background: #F8F9FA;
    border-top: 1px solid #DEE2E6;
    padding: 15px 20px;
}

.order-item {
    padding: 15px;
    border-bottom: 1px solid #E9ECEF;
    transition: background-color 0.3s ease;
}

.order-item:hover {
    background-color: #F8F9FA;
}

.order-item:last-child {
    border-bottom: none;
}

.order-item h6 {
    color: #212529;
    font-weight: 600;
}

.order-item small {
    color: #6c757d;
}

.badge {
    border-radius: 6px;
    font-weight: 600;
    font-size: 0.8rem;
}

.badge-success {
    background: #28A745 !important;
}

.badge-warning {
    background: #FF9500 !important;
}

.badge-info {
    background: #0dcaf0 !important;
}

.badge-danger {
    background: #FF6B6B !important;
}

.alert {
    background: #FFFFFF;
    border: 1px solid #DEE2E6;
    border-radius: 8px;
    color: #212529;
}

.alert-success {
    background: #D4EDDA;
    border-color: #28A745;
    color: #155724;
}

.alert-danger {
    background: #F8D7DA;
    border-color: #FF6B6B;
    color: #721C24;
}

.alert i {
    color: inherit;
}

h5 {
    color: #212529;
    font-weight: 700;
}

@media (max-width: 768px) {
    .profile-header {
        padding: 20px;
    }
    
    .profile-content {
        padding: 20px;
    }
    
    .stat-card {
        margin-bottom: 15px;
    }
}
</style>

<div class="container my-4">
    <!-- Profile Header -->
    <div class="profile-header">
        <div class="row align-items-center">
            <div class="col-md-8">
                <?php if ($user['profile_photo']): ?>
                    <img src="../<?php echo htmlspecialchars($user['profile_photo']); ?>" alt="Profile Photo" 
                         style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 3px solid #3B82F6; margin-bottom: 15px;">
                <?php else: ?>
                    <div class="profile-avatar">
                        <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                    </div>
                <?php endif; ?>
                <h2 class="mb-2"><?= htmlspecialchars($user['full_name']) ?></h2>
                <p class="mb-1">
                    <i class="fas fa-envelope me-2"></i><?= htmlspecialchars($user['email']) ?>
                </p>
                <p class="mb-0">
                    <i class="fas fa-calendar me-2"></i>Bergabung sejak <?= date('d F Y', strtotime($user['created_at'])) ?>
                </p>
            </div>
            <div class="col-md-4 text-md-end">
                <span class="badge bg-success px-3 py-2">
                    <i class="fas fa-check-circle me-1"></i>Akun Aktif
                </span>
            </div>
        </div>
    </div>

    <!-- Statistics Cards (Only for Customers) -->
    <?php if (!$is_admin): ?>
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-primary text-white">
                    <i class="fas fa-shopping-bag"></i>
                </div>
                <div class="stat-number"><?= $stats['total_orders'] ?></div>
                <div class="stat-label">Total Pesanan</div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-success text-white">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-number"><?= $stats['completed_orders'] ?></div>
                <div class="stat-label">Pesanan Selesai</div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-warning text-white">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-number"><?= $stats['active_orders'] ?></div>
                <div class="stat-label">Pesanan Aktif</div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="stat-icon text-white" style="background: #0dcaf0;">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="stat-number">Rp <?= number_format($stats['total_spent'], 0, ',', '.') ?></div>
                <div class="stat-label">Total Pembelian</div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Alert Messages -->
    <?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?= $_SESSION['success'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['success']); endif; ?>

    <?php if (isset($errors) && !empty($errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i>
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
            <li><?= $error ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if (isset($errors_password) && !empty($errors_password)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i>
        <ul class="mb-0">
            <?php foreach ($errors_password as $error): ?>
            <li><?= $error ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="row">
        <!-- Main Content -->
        <div class="col-lg-8">
            <div class="profile-content">
                <!-- Tab Navigation -->
                <ul class="nav nav-pills mb-4" id="profileTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="profile-tab" data-bs-toggle="pill" data-bs-target="#profile" type="button" role="tab">
                            <i class="fas fa-user me-2"></i>Profil
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="password-tab" data-bs-toggle="pill" data-bs-target="#password" type="button" role="tab">
                            <i class="fas fa-lock me-2"></i>Password
                        </button>
                    </li>
                </ul>

                <!-- Tab Content -->
                <div class="tab-content" id="profileTabContent">
                    <!-- Profile Tab -->
                    <div class="tab-pane fade show active" id="profile" role="tabpanel">
                        <h5 class="mb-4">
                            <i class="fas fa-user-edit me-2" style="color: #3B82F6;"></i>Edit Profil
                        </h5>
                        <form method="POST" enctype="multipart/form-data">
                            <!-- Profile Photo Upload -->
                            <div class="text-center mb-4">
                                <?php if ($user['profile_photo']): ?>
                                    <img src="../<?php echo htmlspecialchars($user['profile_photo']); ?>" alt="Profile Photo" 
                                         id="current-photo-display"
                                         style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 3px solid #3B82F6; margin-bottom: 15px;">
                                <?php else: ?>
                                    <div id="current-photo-display" style="width: 120px; height: 120px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: inline-flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 48px; border: 3px solid #3B82F6; margin-bottom: 15px;">
                                        <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                    </div>
                                <?php endif; ?>
                                <img id="photo-preview-profile" style="max-width: 120px; max-height: 120px; border-radius: 50%; margin-top: 15px; display: none;" alt="Preview">
                                <div>
                                    <label class="btn btn-secondary btn-sm">
                                        <i class="fas fa-camera me-1"></i>Ubah Foto Profil
                                        <input type="file" name="profile_photo" class="d-none" accept="image/*" onchange="previewProfilePhoto(event)">
                                    </label>
                                    <p class="text-muted small mt-2 mb-0">Format: JPG, PNG, GIF. Maksimal 5MB</p>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="full_name" name="full_name" 
                                               value="<?= htmlspecialchars($user['full_name']) ?>" required>
                                        <label for="full_name">Nama Lengkap</label>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="form-floating">
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?= htmlspecialchars($user['email']) ?>" required>
                                        <label for="email">Email</label>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="phone" name="phone" 
                                               value="<?= htmlspecialchars($user['phone']) ?>">
                                        <label for="phone">Nomor Telepon</label>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="username" 
                                               value="<?= htmlspecialchars($user['username']) ?>" readonly>
                                        <label for="username">Username</label>
                                    </div>
                                    <small class="text-muted">Username tidak dapat diubah</small>
                                </div>
                            </div>
                            <div class="mb-3">
                                <div class="form-floating">
                                    <textarea class="form-control" id="address" name="address" style="height: 100px;"><?= htmlspecialchars($user['address']) ?></textarea>
                                    <label for="address">Alamat Lengkap</label>
                                </div>
                            </div>
                            <div class="text-end">
                                <button type="submit" name="update_profile" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Simpan Perubahan
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Password Tab -->
                    <div class="tab-pane fade" id="password" role="tabpanel">
                        <h5 class="mb-4">
                            <i class="fas fa-key me-2" style="color: #3B82F6;"></i>Ubah Password
                        </h5>
                        <form method="POST">
                            <div class="mb-3">
                                <div class="form-floating">
                                    <input type="password" class="form-control" id="current_password" name="current_password" required>
                                    <label for="current_password">Password Saat Ini</label>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <div class="form-floating">
                                        <input type="password" class="form-control" id="new_password" name="new_password" required>
                                        <label for="new_password">Password Baru</label>
                                    </div>
                                    <small class="text-muted">Minimal 6 karakter</small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="form-floating">
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                        <label for="confirm_password">Konfirmasi Password</label>
                                    </div>
                                </div>
                            </div>
                            <div class="text-end">
                                <button type="submit" name="change_password" class="btn btn-primary">
                                    <i class="fas fa-key me-2"></i>Ubah Password
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar (Only for Customers) -->
        <?php if (!$is_admin): ?>
        <div class="col-lg-4">
            <!-- Recent Orders -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-history me-2" style="color: #3B82F6;"></i>Pesanan Terbaru
                    </h6>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($recent_orders)): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-shopping-bag fa-2x mb-2"></i>
                        <p class="mb-0">Belum ada pesanan</p>
                    </div>
                    <?php else: ?>
                        <?php 
                        $status_colors = [
                            'pending' => 'warning',
                            'processing' => 'info', 
                            'shipped' => 'primary',
                            'delivered' => 'success',
                            'cancelled' => 'danger'
                        ];
                        $status_labels = [
                            'pending' => 'Menunggu',
                            'processing' => 'Diproses',
                            'shipped' => 'Dikirim', 
                            'delivered' => 'Selesai',
                            'cancelled' => 'Dibatalkan'
                        ];
                        ?>
                        <?php foreach ($recent_orders as $order): ?>
                        <div class="order-item">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="mb-1">Pesanan #<?= $order['id'] ?></h6>
                                    <small class="text-muted">
                                        <?= date('d M Y', strtotime($order['order_date'])) ?> • 
                                        <?= $order['item_count'] ?> item
                                    </small>
                                </div>
                                <span class="badge bg-<?= $status_colors[$order['status']] ?>">
                                    <?= $status_labels[$order['status']] ?>
                                </span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <strong style="color: #3B82F6;">Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></strong>
                                <a href="orders.php" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <?php if (!empty($recent_orders)): ?>
                <div class="card-footer text-center">
                    <a href="orders.php" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-list me-1"></i>Lihat Semua Pesanan
                    </a>
                </div>
                <?php endif; ?>
            </div>

            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-bolt me-2" style="color: #3B82F6;"></i>Aksi Cepat
                    </h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="products.php" class="btn btn-outline-primary">
                            <i class="fas fa-shopping-cart me-2"></i>Mulai Belanja
                        </a>
                        <a href="orders.php" class="btn btn-outline-success">
                            <i class="fas fa-list me-2"></i>Riwayat Pesanan
                        </a>
                        <a href="contact.php" class="btn btn-outline-info">
                            <i class="fas fa-headset me-2"></i>Bantuan
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('confirm_password').addEventListener('input', function() {
    const newPassword = document.getElementById('new_password');
    if (newPassword.value !== this.value) {
        this.setCustomValidity('Password tidak cocok');
    } else {
        this.setCustomValidity('');
    }
});

document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function(event) {
        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        form.classList.add('was-validated');
    });
});

document.querySelectorAll('.alert:not(.alert-danger)').forEach(alert => {
    setTimeout(() => {
        new bootstrap.Alert(alert).close();
    }, 5000);
});

document.getElementById('phone').addEventListener('input', function(e) {
    let value = e.target.value.replace(/\D/g, '');
    if (value.length > 4) {
        value = value.substring(0, 4) + '-' + value.substring(4);
    }
    if (value.length > 9) {
        value = value.substring(0, 9) + '-' + value.substring(9, 13);
    }
    e.target.value = value;
});

function previewProfilePhoto(event) {
    const file = event.target.files[0];
    const preview = document.getElementById('photo-preview-profile');
    const currentDisplay = document.getElementById('current-photo-display');
    
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
            if (currentDisplay) {
                currentDisplay.style.display = 'none';
            }
        }
        reader.readAsDataURL(file);
    }
}
</script>

<?php include '../includes/footer.php'; ?>