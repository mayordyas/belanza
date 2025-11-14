<?php
session_start();
include '../config/database.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$page_title = 'Kelola Pengguna - Toko Online';
$success_message = '';
$error_message = '';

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

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        try {
            switch ($_POST['action']) {
                case 'add_user':
                    $username = trim($_POST['username']);
                    $email = trim($_POST['email']);
                    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                    $full_name = trim($_POST['full_name']);
                    $phone = trim($_POST['phone']);
                    $address = trim($_POST['address']);
                    $role = $_POST['role'];
                    $status = $_POST['status'];

                    // Check if username or email already exists
                    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? OR email = ?");
                    $check_stmt->execute([$username, $email]);
                    
                    if ($check_stmt->fetchColumn() > 0) {
                        throw new Exception("Username atau email sudah digunakan!");
                    }

                    // Insert user first to get the ID
                    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, phone, address, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$username, $email, $password, $full_name, $phone, $address, $role, $status]);
                    $user_id = $pdo->lastInsertId();
                    
                    // Handle profile photo upload
                    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
                        $photo_path = uploadProfilePhoto($_FILES['profile_photo'], $user_id);
                        $update_stmt = $pdo->prepare("UPDATE users SET profile_photo = ? WHERE id = ?");
                        $update_stmt->execute([$photo_path, $user_id]);
                    }
                    
                    $success_message = "Pengguna berhasil ditambahkan!";
                    break;

                case 'edit_user':
                    $id = $_POST['user_id'];
                    $username = trim($_POST['username']);
                    $email = trim($_POST['email']);
                    $full_name = trim($_POST['full_name']);
                    $phone = trim($_POST['phone']);
                    $address = trim($_POST['address']);
                    $role = $_POST['role'];
                    $status = $_POST['status'];

                    // Check if username or email already exists for other users
                    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE (username = ? OR email = ?) AND id != ?");
                    $check_stmt->execute([$username, $email, $id]);
                    
                    if ($check_stmt->fetchColumn() > 0) {
                        throw new Exception("Username atau email sudah digunakan oleh pengguna lain!");
                    }
                    
                    // Handle profile photo upload
                    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
                        // Get old photo
                        $old_photo_stmt = $pdo->prepare("SELECT profile_photo FROM users WHERE id = ?");
                        $old_photo_stmt->execute([$id]);
                        $old_photo = $old_photo_stmt->fetchColumn();
                        
                        // Upload new photo
                        $photo_path = uploadProfilePhoto($_FILES['profile_photo'], $id);
                        
                        // Delete old photo
                        if ($old_photo) {
                            deleteOldProfilePhoto($old_photo);
                        }
                        
                        // Update with new photo
                        if (!empty($_POST['password'])) {
                            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                            $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, password = ?, full_name = ?, phone = ?, address = ?, role = ?, status = ?, profile_photo = ? WHERE id = ?");
                            $stmt->execute([$username, $email, $password, $full_name, $phone, $address, $role, $status, $photo_path, $id]);
                        } else {
                            $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, full_name = ?, phone = ?, address = ?, role = ?, status = ?, profile_photo = ? WHERE id = ?");
                            $stmt->execute([$username, $email, $full_name, $phone, $address, $role, $status, $photo_path, $id]);
                        }
                    } else {
                        // No new photo uploaded
                        if (!empty($_POST['password'])) {
                            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                            $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, password = ?, full_name = ?, phone = ?, address = ?, role = ?, status = ? WHERE id = ?");
                            $stmt->execute([$username, $email, $password, $full_name, $phone, $address, $role, $status, $id]);
                        } else {
                            $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, full_name = ?, phone = ?, address = ?, role = ?, status = ? WHERE id = ?");
                            $stmt->execute([$username, $email, $full_name, $phone, $address, $role, $status, $id]);
                        }
                    }
                    
                    $success_message = "Data pengguna berhasil diperbarui!";
                    break;

                case 'delete_user':
                    $id = $_POST['user_id'];
                    
                    // Check if user has orders
                    $check_orders = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
                    $check_orders->execute([$id]);
                    
                    if ($check_orders->fetchColumn() > 0) {
                        throw new Exception("Tidak dapat menghapus pengguna yang memiliki riwayat pesanan!");
                    }
                    
                    // Get and delete profile photo
                    $photo_stmt = $pdo->prepare("SELECT profile_photo FROM users WHERE id = ?");
                    $photo_stmt->execute([$id]);
                    $photo = $photo_stmt->fetchColumn();
                    
                    if ($photo) {
                        deleteOldProfilePhoto($photo);
                    }

                    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->execute([$id]);
                    
                    $success_message = "Pengguna berhasil dihapus!";
                    break;

                case 'toggle_status':
                    $id = $_POST['user_id'];
                    $current_status = $_POST['current_status'];
                    $new_status = ($current_status === 'active') ? 'inactive' : 'active';
                    
                    $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
                    $stmt->execute([$new_status, $id]);
                    
                    $success_message = "Status pengguna berhasil diubah!";
                    break;
            }
        } catch (Exception $e) {
            $error_message = $e->getMessage();
        }
    }
}

// Get filter parameters
$role_filter = isset($_GET['role']) ? $_GET['role'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query
$where_conditions = [];
$params = [];

if ($role_filter) {
    $where_conditions[] = "role = ?";
    $params[] = $role_filter;
}

if ($status_filter) {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
}

if ($search) {
    $where_conditions[] = "(username LIKE ? OR email LIKE ? OR full_name LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

// Get users with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

try {
    // Get total count
    $count_query = "SELECT COUNT(*) FROM users $where_clause";
    $count_stmt = $pdo->prepare($count_query);
    $count_stmt->execute($params);
    $total_users = $count_stmt->fetchColumn();
    $total_pages = ceil($total_users / $limit);

    // Get users
    $query = "SELECT * FROM users $where_clause ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get statistics
    $stats_stmt = $pdo->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as total_admin,
        SUM(CASE WHEN role = 'customer' THEN 1 ELSE 0 END) as total_customer,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as total_active,
        SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as total_inactive
        FROM users");
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    $error_message = "Gagal mengambil data pengguna: " . $e->getMessage();
    $users = [];
    $total_pages = 0;
    $stats = ['total' => 0, 'total_admin' => 0, 'total_customer' => 0, 'total_active' => 0, 'total_inactive' => 0];
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<style>
/* Page Background */
body {
    background: #E9ECEF;
    min-height: 100vh;
}

/* Page Title */
.page-title {
    color: #2563EB;
    font-weight: 700;
    margin-bottom: 30px;
}

/* Stat Card */
.stat-card {
    background: #FFFFFF;
    border: 1px solid rgba(59, 130, 246, 0.3);
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
    height: 100%;
}

.stat-card:hover {
    box-shadow: 0 8px 24px rgba(59, 130, 246, 0.2);
    border-color: #3B82F6;
    transform: translateY(-2px);
}

.stat-value {
    color: #2563EB;
    font-weight: 700;
    font-size: 1.8rem;
    margin-bottom: 5px;
}

.stat-label {
    color: #6c757d;
    font-size: 0.85rem;
    font-weight: 600;
    text-transform: uppercase;
}

.stat-icon {
    color: #3B82F6;
    font-size: 2rem;
}

/* Data Card */
.data-card {
    background: #FFFFFF;
    border: 1px solid rgba(59, 130, 246, 0.3);
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    overflow: hidden;
    transition: all 0.3s ease;
    margin-bottom: 25px;
}

.data-card:hover {
    box-shadow: 0 8px 24px rgba(59, 130, 246, 0.2);
    border-color: #3B82F6;
}

.data-card-header {
    background: #F8F9FA;
    border-bottom: 1px solid #DEE2E6;
    padding: 20px 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.data-card-title {
    color: #2563EB;
    font-weight: 700;
    margin: 0;
    font-size: 0.95rem;
}

.data-card-body {
    padding: 25px;
}

/* Table Styles */
.table {
    color: #212529;
    border-color: #DEE2E6;
    margin-bottom: 0;
}

.table thead {
    background-color: #F8F9FA;
    border-bottom: 2px solid #DEE2E6;
}

.table thead th {
    color: #2563EB;
    font-weight: 600;
    border-color: #DEE2E6;
    padding: 12px 15px;
    font-size: 0.85rem;
}

.table tbody td {
    padding: 12px 15px;
    vertical-align: middle;
    border-color: #DEE2E6;
}

.table tbody tr {
    transition: all 0.3s ease;
}

.table tbody tr:hover {
    background-color: rgba(59, 130, 246, 0.05);
}

/* Badge Styles */
.badge {
    padding: 6px 12px;
    border-radius: 6px;
    font-weight: 600;
    font-size: 0.75rem;
}

.badge.bg-danger {
    background-color: #FF6B6B !important;
    color: #FFFFFF !important;
}

.badge.bg-info {
    background-color: #17A2B8 !important;
    color: #FFFFFF !important;
}

.badge.bg-success {
    background-color: #28A745 !important;
    color: #FFFFFF !important;
}

.badge.bg-warning {
    background-color: #FFC107 !important;
    color: #212529 !important;
}

/* Button Styles */
.btn-primary {
    background: #3B82F6;
    border: none;
    color: #FFFFFF;
    font-weight: 600;
    border-radius: 8px;
    transition: all 0.3s ease;
    font-size: 0.85rem;
}

.btn-primary:hover {
    background: #2563EB;
    color: #FFFFFF;
}

.btn-secondary {
    background: #6C757D;
    border: none;
    color: #FFFFFF;
    font-weight: 600;
    border-radius: 8px;
    transition: all 0.3s ease;
    font-size: 0.85rem;
}

.btn-secondary:hover {
    background: #5A6268;
    color: #FFFFFF;
}

.btn-outline-primary {
    color: #3B82F6;
    border-color: #3B82F6;
    border-radius: 6px;
    font-weight: 600;
}

.btn-outline-primary:hover {
    background: #3B82F6;
    border-color: #3B82F6;
    color: #FFFFFF;
}

.btn-outline-warning {
    color: #FFC107;
    border-color: #FFC107;
    border-radius: 6px;
    font-weight: 600;
}

.btn-outline-warning:hover {
    background: #FFC107;
    border-color: #FFC107;
    color: #212529;
}

.btn-outline-success {
    color: #28A745;
    border-color: #28A745;
    border-radius: 6px;
    font-weight: 600;
}

.btn-outline-success:hover {
    background: #28A745;
    border-color: #28A745;
    color: #FFFFFF;
}

.btn-outline-danger {
    color: #FF6B6B;
    border-color: #FF6B6B;
    border-radius: 6px;
    font-weight: 600;
}

.btn-outline-danger:hover {
    background: #FF6B6B;
    border-color: #FF6B6B;
    color: #FFFFFF;
}

/* Alert */
.alert {
    background: #FFFFFF;
    border: 1px solid rgba(59, 130, 246, 0.3);
    border-radius: 8px;
    margin-bottom: 25px;
}

.alert-success {
    border-color: #28A745;
    background-color: #F0FFF4;
    color: #155724;
}

.alert-danger {
    border-color: #FF6B6B;
    background-color: #FFF5F5;
    color: #721c24;
}

/* Form Controls */
.form-control, .form-select {
    border: 1px solid #DEE2E6;
    border-radius: 8px;
    padding: 10px 15px;
    transition: all 0.3s ease;
}

.form-control:focus, .form-select:focus {
    border-color: #3B82F6;
    box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.15);
}

.form-label {
    color: #495057;
    font-weight: 600;
    font-size: 0.9rem;
    margin-bottom: 8px;
}

/* Modal */
.modal-content {
    border-radius: 12px;
    border: none;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
}

.modal-header {
    background: #F8F9FA;
    border-bottom: 1px solid #DEE2E6;
    border-radius: 12px 12px 0 0;
}

.modal-title {
    color: #2563EB;
    font-weight: 700;
}

.modal-footer {
    border-top: 1px solid #DEE2E6;
    background: #F8F9FA;
    border-radius: 0 0 12px 12px;
}

/* Pagination */
.pagination {
    gap: 5px;
}

.page-item .page-link {
    color: #3B82F6;
    border: 1px solid #DEE2E6;
    border-radius: 6px;
    margin: 0;
    font-weight: 600;
}

.page-item.active .page-link {
    background-color: #3B82F6;
    border-color: #3B82F6;
    color: #FFFFFF;
}

.page-item .page-link:hover {
    background-color: #F0F4FF;
    border-color: #3B82F6;
    color: #2563EB;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 40px 20px;
}

.empty-state i {
    color: #DEE2E6;
    font-size: 3rem;
    margin-bottom: 15px;
}

.empty-state p {
    color: #6c757d;
    margin: 0;
}

/* Profile Photo Styles */
.profile-photo {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #3B82F6;
}

.profile-photo-placeholder {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
    font-size: 18px;
    border: 2px solid #3B82F6;
}

.photo-preview {
    max-width: 200px;
    max-height: 200px;
    margin-top: 10px;
    border-radius: 8px;
    display: none;
}

.photo-preview.show {
    display: block;
}

/* Responsive */
@media (max-width: 768px) {
    .stat-card {
        padding: 15px;
    }
    
    .stat-value {
        font-size: 1.5rem;
    }
    
    .data-card-header {
        flex-direction: column;
        gap: 10px;
        align-items: flex-start;
    }
    
    .table {
        font-size: 0.85rem;
    }
    
    .btn-group {
        flex-direction: column;
    }
}
</style>

<div class="container-fluid mt-4 mb-5">
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="page-title">
                <i class="fas fa-users me-2"></i>Kelola Pengguna
            </h1>
        </div>
    </div>

    <!-- Messages -->
    <?php if ($success_message): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if ($error_message): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Total Pengguna</div>
                        <div class="stat-value"><?php echo number_format($stats['total']); ?></div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Admin</div>
                        <div class="stat-value"><?php echo number_format($stats['total_admin']); ?></div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-user-shield"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Customer</div>
                        <div class="stat-value"><?php echo number_format($stats['total_customer']); ?></div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-user"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Aktif</div>
                        <div class="stat-value"><?php echo number_format($stats['total_active']); ?></div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Nonaktif</div>
                        <div class="stat-value"><?php echo number_format($stats['total_inactive']); ?></div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-times-circle"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center h-100">
                    <a href="dashboard.php" class="btn btn-secondary w-100">
                        <i class="fas fa-arrow-left me-1"></i>Kembali
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Add Button -->
    <div class="data-card">
        <div class="data-card-header">
            <h6 class="data-card-title">
                <i class="fas fa-filter me-2"></i>Filter & Pencarian
            </h6>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="fas fa-plus me-1"></i>Tambah Pengguna
            </button>
        </div>
        <div class="data-card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Role</label>
                    <select name="role" class="form-select">
                        <option value="">Semua Role</option>
                        <option value="admin" <?php echo ($role_filter === 'admin') ? 'selected' : ''; ?>>Admin</option>
                        <option value="customer" <?php echo ($role_filter === 'customer') ? 'selected' : ''; ?>>Customer</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="active" <?php echo ($status_filter === 'active') ? 'selected' : ''; ?>>Aktif</option>
                        <option value="inactive" <?php echo ($status_filter === 'inactive') ? 'selected' : ''; ?>>Nonaktif</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Pencarian</label>
                    <input type="text" name="search" class="form-control" placeholder="Username, email, atau nama..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">&nbsp;</label>
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search me-1"></i>Filter
                        </button>
                        <a href="users.php" class="btn btn-secondary">
                            <i class="fas fa-times me-1"></i>Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Users Table -->
    <div class="data-card">
        <div class="data-card-header">
            <h6 class="data-card-title">
                <i class="fas fa-table me-2"></i>Daftar Pengguna
                <?php if ($total_users > 0): ?>
                    <small class="text-muted">(<?php echo $total_users; ?> pengguna ditemukan)</small>
                <?php endif; ?>
            </h6>
        </div>
        <div class="data-card-body">
            <?php if (empty($users)): ?>
                <div class="empty-state">
                    <i class="fas fa-users fa-3x"></i>
                    <p>Tidak ada pengguna yang ditemukan</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th width="50">ID</th>
                                <th width="60">Foto</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Nama Lengkap</th>
                                <th>Telepon</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Terdaftar</th>
                                <th width="150">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                            <tr>
                                <td><strong><?php echo $user['id']; ?></strong></td>
                                <td>
                                    <?php if ($user['profile_photo']): ?>
                                        <img src="../<?php echo htmlspecialchars($user['profile_photo']); ?>" alt="Foto Profil" class="profile-photo">
                                    <?php else: ?>
                                        <div class="profile-photo-placeholder">
                                            <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($user['phone'] ?? '-'); ?></td>
                                <td>
                                    <span class="badge <?php echo ($user['role'] === 'admin') ? 'bg-danger' : 'bg-info'; ?>">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?php echo ($user['status'] === 'active') ? 'bg-success' : 'bg-warning'; ?>">
                                        <?php echo ucfirst($user['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="editUser(<?php echo htmlspecialchars(json_encode($user)); ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-<?php echo ($user['status'] === 'active') ? 'warning' : 'success'; ?>" onclick="toggleStatus(<?php echo $user['id']; ?>, '<?php echo $user['status']; ?>')">
                                            <i class="fas fa-<?php echo ($user['status'] === 'active') ? 'pause' : 'play'; ?>"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <nav aria-label="User pagination" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo ($page - 1); ?>&role=<?php echo $role_filter; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
                            </li>
                        <?php endif; ?>

                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                            <li class="page-item <?php echo ($i === $page) ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&role=<?php echo $role_filter; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>

                        <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo ($page + 1); ?>&role=<?php echo $role_filter; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>">Next</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-plus me-2"></i>Tambah Pengguna Baru
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_user">
                    <div class="mb-3">
                        <label class="form-label">Foto Profil</label>
                        <input type="file" name="profile_photo" class="form-control" accept="image/*" onchange="previewImage(event, 'add-preview')">
                        <small class="text-muted">Format: JPG, PNG, GIF. Maksimal 5MB</small>
                        <img id="add-preview" class="photo-preview mt-2" alt="Preview">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Password <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" class="form-control" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Telepon</label>
                            <input type="text" name="phone" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Role <span class="text-danger">*</span></label>
                            <select name="role" class="form-select" required>
                                <option value="customer">Customer</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" required>
                                <option value="active">Aktif</option>
                                <option value="inactive">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alamat</label>
                        <textarea name="address" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-edit me-2"></i>Edit Pengguna
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="editUserForm" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit_user">
                    <input type="hidden" name="user_id" id="edit_user_id">
                    <div class="mb-3">
                        <label class="form-label">Foto Profil</label>
                        <div id="current-photo-container" class="mb-2" style="display: none;">
                            <img id="current-photo" src="" alt="Foto Saat Ini" style="max-width: 100px; border-radius: 8px;">
                            <p class="small text-muted mb-0">Foto saat ini</p>
                        </div>
                        <input type="file" name="profile_photo" class="form-control" accept="image/*" onchange="previewImage(event, 'edit-preview')">
                        <small class="text-muted">Format: JPG, PNG, GIF. Maksimal 5MB. Kosongkan jika tidak ingin mengubah foto.</small>
                        <img id="edit-preview" class="photo-preview mt-2" alt="Preview">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" name="username" id="edit_username" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="edit_email" class="form-control" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Password <small class="text-muted">(kosongkan jika tidak diubah)</small></label>
                            <input type="password" name="password" id="edit_password" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" id="edit_full_name" class="form-control" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Telepon</label>
                            <input type="text" name="phone" id="edit_phone" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Role <span class="text-danger">*</span></label>
                            <select name="role" id="edit_role" class="form-select" required>
                                <option value="customer">Customer</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status <span class="text-danger">*</span></label>
                            <select name="status" id="edit_status" class="form-select" required>
                                <option value="active">Aktif</option>
                                <option value="inactive">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alamat</label>
                        <textarea name="address" id="edit_address" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Update
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Hidden forms for actions -->
<form method="POST" id="toggleStatusForm" style="display: none;">
    <input type="hidden" name="action" value="toggle_status">
    <input type="hidden" name="user_id" id="toggle_user_id">
    <input type="hidden" name="current_status" id="toggle_current_status">
</form>

<form method="POST" id="deleteUserForm" style="display: none;">
    <input type="hidden" name="action" value="delete_user">
    <input type="hidden" name="user_id" id="delete_user_id">
</form>

<script>
function editUser(user) {
    document.getElementById('edit_user_id').value = user.id;
    document.getElementById('edit_username').value = user.username;
    document.getElementById('edit_email').value = user.email;
    document.getElementById('edit_full_name').value = user.full_name;
    document.getElementById('edit_phone').value = user.phone || '';
    document.getElementById('edit_role').value = user.role;
    document.getElementById('edit_status').value = user.status;
    document.getElementById('edit_address').value = user.address || '';
    document.getElementById('edit_password').value = '';
    
    // Show current photo if exists
    const currentPhotoContainer = document.getElementById('current-photo-container');
    const currentPhoto = document.getElementById('current-photo');
    const editPreview = document.getElementById('edit-preview');
    
    if (user.profile_photo) {
        currentPhoto.src = '../' + user.profile_photo;
        currentPhotoContainer.style.display = 'block';
    } else {
        currentPhotoContainer.style.display = 'none';
    }
    
    // Hide preview
    editPreview.classList.remove('show');
    
    const editModal = new bootstrap.Modal(document.getElementById('editUserModal'));
    editModal.show();
}

// Preview image function
function previewImage(event, previewId) {
    const file = event.target.files[0];
    const preview = document.getElementById(previewId);
    
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.classList.add('show');
        }
        reader.readAsDataURL(file);
    } else {
        preview.classList.remove('show');
    }
}

function toggleStatus(userId, currentStatus) {
    const statusText = currentStatus === 'active' ? 'nonaktifkan' : 'aktifkan';
    const confirmMessage = `Apakah Anda yakin ingin ${statusText} pengguna ini?`;
    
    if (confirm(confirmMessage)) {
        document.getElementById('toggle_user_id').value = userId;
        document.getElementById('toggle_current_status').value = currentStatus;
        document.getElementById('toggleStatusForm').submit();
    }
}

function deleteUser(userId, username) {
    const confirmMessage = `Apakah Anda yakin ingin menghapus pengguna "${username}"?\n\nPerhatian: Pengguna yang memiliki riwayat pesanan tidak dapat dihapus!`;
    
    if (confirm(confirmMessage)) {
        document.getElementById('delete_user_id').value = userId;
        document.getElementById('deleteUserForm').submit();
    }
}

// Auto-hide alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);
});

// Form validation
document.getElementById('editUserForm').addEventListener('submit', function(e) {
    const username = document.getElementById('edit_username').value.trim();
    const email = document.getElementById('edit_email').value.trim();
    const fullName = document.getElementById('edit_full_name').value.trim();
    
    if (!username || !email || !fullName) {
        e.preventDefault();
        alert('Username, Email, dan Nama Lengkap harus diisi!');
        return false;
    }
    
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        e.preventDefault();
        alert('Format email tidak valid!');
        return false;
    }
});

// Add user form validation
document.querySelector('#addUserModal form').addEventListener('submit', function(e) {
    const username = this.querySelector('[name="username"]').value.trim();
    const email = this.querySelector('[name="email"]').value.trim();
    const password = this.querySelector('[name="password"]').value;
    const fullName = this.querySelector('[name="full_name"]').value.trim();
    
    if (!username || !email || !password || !fullName) {
        e.preventDefault();
        alert('Username, Email, Password, dan Nama Lengkap harus diisi!');
        return false;
    }
    
    if (password.length < 6) {
        e.preventDefault();
        alert('Password minimal 6 karakter!');
        return false;
    }
    
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        e.preventDefault();
        alert('Format email tidak valid!');
        return false;
    }
});
</script>

<?php include '../includes/footer.php'; ?>