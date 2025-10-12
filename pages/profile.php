<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is a customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle profile update
if (isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    // Validation
    $errors = [];
    
    if (empty($full_name)) {
        $errors[] = "Nama lengkap harus diisi.";
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Email tidak valid.";
    }
    
    // Check if email is already used by another user
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$email, $user_id]);
    if ($stmt->fetch()) {
        $errors[] = "Email sudah digunakan oleh pengguna lain.";
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, address = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$full_name, $email, $phone, $address, $user_id]);
            
            // Update session data
            $_SESSION['full_name'] = $full_name;
            $_SESSION['success'] = "Profil berhasil diperbarui.";
            
            header("Location: profile.php");
            exit();
        } catch (PDOException $e) {
            $errors[] = "Gagal memperbarui profil. Silakan coba lagi.";
        }
    }
}

// Handle password change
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
        // Verify current password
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

// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get user statistics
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

// Get recent orders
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
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - Toko Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
        }
        .profile-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="50" cy="50" r="2" fill="rgba(255,255,255,0.1)"/></svg>') repeat;
            animation: float 20s infinite linear;
        }
        @keyframes float {
            0% { transform: translate(0, 0) rotate(0deg); }
            100% { transform: translate(-50px, -50px) rotate(360deg); }
        }
        .profile-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin-bottom: 15px;
            position: relative;
            z-index: 2;
        }
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            border: 1px solid #e0e0e0;
            transition: all 0.3s ease;
            height: 100%;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 1.5rem;
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .profile-tabs .nav-link {
            border: none;
            border-radius: 10px;
            margin-right: 10px;
            padding: 12px 20px;
            transition: all 0.3s ease;
        }
        .profile-tabs .nav-link.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .form-floating .form-control {
            border-radius: 10px;
        }
        .recent-orders-card {
            border: none;
            border-radius: 15px;
            transition: all 0.3s ease;
        }
        .recent-orders-card:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .order-item {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
            transition: all 0.3s ease;
        }
        .order-item:hover {
            background-color: #f8f9fa;
        }
        .order-item:last-child {
            border-bottom: none;
        }
        .status-badge {
            font-size: 0.75rem;
            padding: 4px 8px;
            border-radius: 10px;
        }
        .profile-content {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        .btn-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            border-radius: 10px;
            padding: 12px 30px;
            transition: all 0.3s ease;
        }
        .btn-gradient:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
            color: white;
        }
    </style>
</head>
<body class="bg-light">
    <?php include '../includes/navbar.php'; ?>

    <div class="container my-4">
        <!-- Profile Header -->
        <div class="profile-header">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <div class="profile-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <h2 class="mb-2" style="position: relative; z-index: 2;">
                        <?= htmlspecialchars($user['full_name']) ?>
                    </h2>
                    <p class="mb-1" style="position: relative; z-index: 2;">
                        <i class="fas fa-envelope me-2"></i><?= htmlspecialchars($user['email']) ?>
                    </p>
                    <p class="mb-0" style="position: relative; z-index: 2;">
                        <i class="fas fa-calendar me-2"></i>Bergabung sejak <?= date('d F Y', strtotime($user['created_at'])) ?>
                    </p>
                </div>
                <div class="col-md-4 text-md-end" style="position: relative; z-index: 2;">
                    <span class="badge bg-success px-3 py-2">
                        <i class="fas fa-check-circle me-1"></i>Akun Aktif
                    </span>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card">
                    <div class="stat-icon bg-primary text-white">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div class="stat-number text-primary"><?= $stats['total_orders'] ?></div>
                    <div class="text-muted">Total Pesanan</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card">
                    <div class="stat-icon bg-success text-white">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-number text-success"><?= $stats['completed_orders'] ?></div>
                    <div class="text-muted">Pesanan Selesai</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card">
                    <div class="stat-icon bg-warning text-white">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number text-warning"><?= $stats['active_orders'] ?></div>
                    <div class="text-muted">Pesanan Aktif</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card">
                    <div class="stat-icon bg-info text-white">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-number text-info">Rp <?= number_format($stats['total_spent'], 0, ',', '.') ?></div>
                    <div class="text-muted small">Total Pembelian</div>
                </div>
            </div>
        </div>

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
                    <ul class="nav nav-pills profile-tabs mb-4" id="profileTabs" role="tablist">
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
                                <i class="fas fa-user-edit me-2 text-primary"></i>Edit Profil
                            </h5>
                            <form method="POST">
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
                                    <button type="submit" name="update_profile" class="btn btn-gradient">
                                        <i class="fas fa-save me-2"></i>Simpan Perubahan
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Password Tab -->
                        <div class="tab-pane fade" id="password" role="tabpanel">
                            <h5 class="mb-4">
                                <i class="fas fa-key me-2 text-primary"></i>Ubah Password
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
                                    <button type="submit" name="change_password" class="btn btn-gradient">
                                        <i class="fas fa-key me-2"></i>Ubah Password
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Recent Orders -->
                <div class="card recent-orders-card mb-4">
                    <div class="card-header bg-transparent border-0 pb-0">
                        <h6 class="mb-0">
                            <i class="fas fa-history me-2 text-primary"></i>Pesanan Terbaru
                        </h6>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($recent_orders)): ?>
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-shopping-bag fa-2x mb-2 opacity-50"></i>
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
                                    <span class="badge bg-<?= $status_colors[$order['status']] ?> status-badge">
                                        <?= $status_labels[$order['status']] ?>
                                    </span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-2">
                                    <strong class="text-primary">Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></strong>
                                    <a href="orders.php" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($recent_orders)): ?>
                    <div class="card-footer bg-transparent border-0 text-center">
                        <a href="orders.php" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-list me-1"></i>Lihat Semua Pesanan
                        </a>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header bg-transparent border-0 pb-0">
                        <h6 class="mb-0">
                            <i class="fas fa-bolt me-2 text-primary"></i>Aksi Cepat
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
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password');
            const confirmPassword = this;
            
            if (newPassword.value !== confirmPassword.value) {
                confirmPassword.setCustomValidity('Password tidak cocok');
            } else {
                confirmPassword.setCustomValidity('');
            }
        });

        // Form validation feedback
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(event) {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            });
        });

        // Auto-hide alerts after 5 seconds
        document.querySelectorAll('.alert:not(.alert-danger)').forEach(alert => {
            setTimeout(() => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            }, 5000);
        });

        // Phone number formatting
        document.getElementById('phone').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 0) {
                if (value.startsWith('0')) {
                    value = '0' + value.substring(1);
                }
                // Format: 0812-3456-7890
                if (value.length > 4) {
                    value = value.substring(0, 4) + '-' + value.substring(4);
                }
                if (value.length > 9) {
                    value = value.substring(0, 9) + '-' + value.substring(9, 13);
                }
            }
            e.target.value = value;
        });
    </script>
</body>
</html>