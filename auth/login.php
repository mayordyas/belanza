<?php
session_start();
$page_title = 'Login - Toko Online';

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
        <!-- Left Side - Login Form -->
        <div class="col-lg-6 d-flex align-items-center justify-content-center">
            <div class="w-100" style="max-width: 400px;">
                <div class="text-center mb-4">
                    <h2 class="fw-bold text-primary">Selamat Datang</h2>
                    <p class="text-muted">Silakan login ke akun Anda</p>
                </div>

                <div id="alert-container"></div>

                <form id="loginForm" action="process_auth.php" method="POST">
                    <input type="hidden" name="action" value="login">
                    
                    <div class="mb-3">
                        <label for="username" class="form-label">Username atau Email</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                            <input type="text" class="form-control" id="username" name="username" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" class="form-control" id="password" name="password" required>
                            <button class="btn btn-outline-secondary" type="button" onclick="togglePassword()">
                                <i class="fas fa-eye" id="toggleIcon"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="remember" name="remember">
                        <label class="form-check-label" for="remember">Ingat saya</label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 mb-3">
                        <i class="fas fa-sign-in-alt me-2"></i>Login
                    </button>
                </form>
                
                <div class="text-center">
                    <p class="mb-0">Belum punya akun? <a href="register.php" class="text-primary fw-bold">Daftar Sekarang</a></p>
                </div>
                
                <!-- Demo Accounts -->
                <div class="mt-4 p-3 bg-light rounded">
                    <h6 class="fw-bold mb-2">Demo Akun:</h6>
                    <small class="d-block">Admin: <code>admin</code> / <code>password</code></small>
                    <small class="d-block">Customer: <code>customer1</code> / <code>password</code></small>
                </div>
            </div>
        </div>
        
        <!-- Right Side - Image/Branding -->
        <div class="col-lg-6 d-none d-lg-block position-relative">
            <div class="h-100 d-flex align-items-center justify-content-center" 
                 style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <div class="text-center text-white p-5">
                    <i class="fas fa-store fa-5x mb-4"></i>
                    <h2 class="fw-bold mb-3">Toko Online</h2>
                    <p class="lead">Platform belanja online terpercaya dengan berbagai produk berkualitas</p>
                    <div class="row mt-4">
                        <div class="col-4 text-center">
                            <i class="fas fa-shipping-fast fa-2x mb-2"></i>
                            <p class="small">Pengiriman Cepat</p>
                        </div>
                        <div class="col-4 text-center">
                            <i class="fas fa-shield-alt fa-2x mb-2"></i>
                            <p class="small">Aman Terpercaya</p>
                        </div>
                        <div class="col-4 text-center">
                            <i class="fas fa-headset fa-2x mb-2"></i>
                            <p class="small">Support 24/7</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function togglePassword() {
    const passwordField = document.getElementById('password');
    const toggleIcon = document.getElementById('toggleIcon');
    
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

// Handle form submission
document.getElementById('loginForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const alertContainer = document.getElementById('alert-container');
    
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
            }, 1000);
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