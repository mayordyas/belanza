<?php
session_start();
$page_title = 'Register - Toko Online';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') {
        header('Location: ../admin/dashboard.php');
    } else {
        header('Location: ../index.php');
    }
    exit;
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row min-vh-100">
        <!-- Left Side - Register Form -->
        <div class="col-lg-7 d-flex align-items-center justify-content-center py-5">
            <div class="w-100" style="max-width: 500px;">
                <div class="text-center mb-4">
                    <h2 class="fw-bold text-primary">Daftar Akun Baru</h2>
                    <p class="text-muted">Bergabunglah dengan komunitas belanja kami</p>
                </div>

                <div id="alert-container"></div>

                <form id="registerForm" action="process_auth.php" method="POST">
                    <input type="hidden" name="action" value="register">
                    
                    <!-- Role Selection -->
                    <div class="mb-3">
                        <label class="form-label fw-bold">Jenis Akun</label>
                        <div class="row">
                            <div class="col-6">
                                <div class="card h-100 role-card" onclick="selectRole('customer')">
                                    <div class="card-body text-center">
                                        <i class="fas fa-shopping-bag fa-3x text-success mb-2"></i>
                                        <h6 class="fw-bold">Pembeli</h6>
                                        <small class="text-muted">Berbelanja produk</small>
                                        <input type="radio" name="role" value="customer" id="role_customer" checked class="d-none">
                                    </div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="card h-100 role-card" onclick="selectRole('admin')">
                                    <div class="card-body text-center">
                                        <i class="fas fa-user-cog fa-3x text-primary mb-2"></i>
                                        <h6 class="fw-bold">Admin</h6>
                                        <small class="text-muted">Kelola toko</small>
                                        <input type="radio" name="role" value="admin" id="role_admin" class="d-none">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="full_name" class="form-label">Nama Lengkap</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                                    <input type="text" class="form-control" id="full_name" name="full_name" required>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-at"></i></span>
                                    <input type="text" class="form-control" id="username" name="username" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                    <input type="password" class="form-control" id="password" name="password" required minlength="6">
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('password')">
                                        <i class="fas fa-eye" id="toggleIcon1"></i>
                                    </button>
                                </div>
                                <small class="text-muted">Minimal 6 karakter</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Konfirmasi Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('confirm_password')">
                                        <i class="fas fa-eye" id="toggleIcon2"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="phone" class="form-label">No. Telepon</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-phone"></i></span>
                            <input type="tel" class="form-control" id="phone" name="phone">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="address" class="form-label">Alamat</label>
                        <textarea class="form-control" id="address" name="address" rows="2"></textarea>
                    </div>

                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="terms" required>
                        <label class="form-check-label" for="terms">
                            Saya setuju dengan <a href="#" class="text-primary">Syarat dan Ketentuan</a>
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 mb-3">
                        <i class="fas fa-user-plus me-2"></i>Daftar Sekarang
                    </button>
                </form>
                
                <div class="text-center">
                    <p class="mb-0">Sudah punya akun? <a href="login.php" class="text-primary fw-bold">Login di sini</a></p>
                </div>
            </div>
        </div>
        
        <!-- Right Side - Image/Features -->
        <div class="col-lg-5 d-none d-lg-block position-relative">
            <div class="h-100 d-flex align-items-center justify-content-center p-5" 
                 style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <div class="text-center text-white">
                    <i class="fas fa-users fa-4x mb-4"></i>
                    <h3 class="fw-bold mb-4">Bergabung dengan Kami</h3>
                    
                    <div class="mb-4">
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle fa-lg me-3"></i>
                            <span>Akses ke ribuan produk berkualitas</span>
                        </div>
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle fa-lg me-3"></i>
                            <span>Transaksi aman dan terpercaya</span>
                        </div>
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-check-circle fa-lg me-3"></i>
                            <span>Customer service 24/7</span>
                        </div>
                        <div class="d-flex align-items-center">
                            <i class="fas fa-check-circle fa-lg me-3"></i>
                            <span>Gratis ongkir untuk pembelian tertentu</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.role-card {
    cursor: pointer;
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.role-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.role-card.active {
    border-color: #007bff;
    background-color: #f8f9ff;
}
</style>

<script>
function selectRole(role) {
    // Remove active class from all cards
    document.querySelectorAll('.role-card').forEach(card => {
        card.classList.remove('active');
    });
    
    // Add active class to selected card
    event.currentTarget.classList.add('active');
    
    // Check the radio button
    document.getElementById('role_' + role).checked = true;
}

function togglePassword(fieldId) {
    const passwordField = document.getElementById(fieldId);
    const toggleIcon = fieldId === 'password' ? document.getElementById('toggleIcon1') : document.getElementById('toggleIcon2');
    
    if (passwordField.type === 'password') {
        passwordField.type = 'text';
        toggleIcon.classList.remove('fa-eye');
        toggleIcon.classList.add('fa-eye-slash');
    } else {
        passwordField.type = 'password';
        toggleIcon.classList.remove('fa-eye-slash');
        toggleIcon.classList.add('fa-eye');
    }
}

// Initialize default role selection
document.addEventListener('DOMContentLoaded', function() {
    selectRole('customer');
});

// Form validation
document.getElementById('registerForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    const alertContainer = document.getElementById('alert-container');
    
    // Check if passwords match
    if (password !== confirmPassword) {
        alertContainer.innerHTML = `<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i>Password dan konfirmasi password tidak cocok</div>`;
        return;
    }
    
    const formData = new FormData(this);
    
    fetch('process_auth.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alertContainer.innerHTML = `<div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>${data.message}</div>`;
            setTimeout(() => {
                window.location.href = data.redirect;
            }, 2000);
        } else {
            alertContainer.innerHTML = `<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i>${data.message}</div>`;
        }
    })
    .catch(error => {
        alertContainer.innerHTML = `<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i>Terjadi kesalahan sistem</div>`;
    });
});
</script>

<?php include '../includes/footer.php'; ?>