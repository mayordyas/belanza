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

<style>
/* Page Background */
body {
    background: #E9ECEF;
    min-height: 100vh;
}

/* Login Container */
.login-container {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 80vh;
    padding: 20px 0;
}

/* Login Card */
.login-card {
    background: #FFFFFF;
    border: 1px solid rgba(59, 130, 246, 0.3);
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    padding: 40px;
    width: 100%;
    max-width: 450px;
    transition: all 0.3s ease;
}

.login-card:hover {
    box-shadow: 0 8px 24px rgba(59, 130, 246, 0.2);
    border-color: #3B82F6;
}

/* Header Section */
.login-header {
    text-align: center;
    margin-bottom: 30px;
}

.login-header .welcome-icon {
    width: 100px;
    height: 100px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
}

.login-header .welcome-icon .logo-img {
    width: 100px;
    height: 100px;
    object-fit: contain;
}

.login-header h2 {
    color: #2563EB;
    font-weight: 700;
    font-size: 28px;
    margin-bottom: 8px;
}

.login-header p {
    color: #6c757d;
    font-size: 0.95rem;
}

/* Form Styles */
.form-label {
    color: #212529;
    font-weight: 600;
    margin-bottom: 8px;
    font-size: 0.95rem;
}

.form-control {
    background-color: #F8F9FA;
    border: 1px solid #DEE2E6;
    color: #212529;
    border-radius: 8px;
    transition: all 0.3s ease;
    padding: 10px 12px;
    font-size: 0.95rem;
}

.form-control::placeholder {
    color: #6c757d;
}

.form-control:focus {
    background-color: #FFFFFF;
    border-color: #3B82F6;
    color: #212529;
    box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25);
}

.input-group-text {
    background-color: #F8F9FA;
    border: 1px solid #DEE2E6;
    color: #3B82F6;
    border-radius: 8px 0 0 8px;
}

.input-group .btn {
    border-radius: 0 8px 8px 0;
}

/* Checkbox */
.form-check-input {
    border: 1px solid #DEE2E6;
    border-radius: 4px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.form-check-input:checked {
    background-color: #3B82F6;
    border-color: #3B82F6;
}

.form-check-input:focus {
    border-color: #3B82F6;
    box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25);
}

.form-check-label {
    color: #212529;
    cursor: pointer;
    font-size: 0.95rem;
}

/* Buttons */
.btn-primary {
    background: #3B82F6;
    border: none;
    color: #FFFFFF;
    font-weight: 600;
    border-radius: 8px;
    transition: all 0.3s ease;
    padding: 10px 20px;
    font-size: 0.95rem;
}

.btn-primary:hover {
    background: #2563EB;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
    color: #FFFFFF;
}

.btn-outline-secondary {
    color: #3B82F6;
    border-color: #3B82F6;
    background-color: transparent;
    transition: all 0.3s ease;
}

.btn-outline-secondary:hover {
    background-color: #3B82F6;
    border-color: #3B82F6;
    color: #FFFFFF;
}

/* Alert */
#alert-container .alert {
    background: #FFFFFF;
    border: 1px solid rgba(59, 130, 246, 0.3);
    color: #212529;
    border-radius: 8px;
}

#alert-container .alert-success {
    border-color: #28A745;
    background-color: #F0FFF4;
}

#alert-container .alert-danger {
    border-color: #FF6B6B;
    background-color: #FFF5F5;
}

#alert-container .alert i {
    color: inherit;
}

/* Divider */
.divider-section {
    text-align: center;
    margin: 25px 0;
    position: relative;
}

.divider-section::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 0;
    right: 0;
    height: 1px;
    background: #DEE2E6;
}

.divider-text {
    background: #FFFFFF;
    padding: 0 10px;
    color: #6c757d;
    font-size: 0.85rem;
    position: relative;
    display: inline-block;
    width: 100%;
}

/* Register Link */
.register-section {
    text-align: center;
    padding: 20px 0;
    border-top: 1px solid #DEE2E6;
    margin-top: 25px;
}

.register-section p {
    color: #6c757d;
    margin-bottom: 0;
    font-size: 0.95rem;
}

.register-section a {
    color: #3B82F6;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
}

.register-section a:hover {
    color: #2563EB;
    text-decoration: underline;
}

/* Loading state */
.btn-primary:disabled {
    background: #B0C4DE;
    cursor: not-allowed;
    transform: none;
}

/* Responsive */
@media (max-width: 768px) {
    .login-card {
        padding: 30px 25px;
    }
    
    .login-header h2 {
        font-size: 24px;
    }
    
    .login-header .welcome-icon {
        width: 80px;
        height: 80px;
    }
    
    .login-header .welcome-icon .logo-img {
        width: 80px;
        height: 80px;
    }
}

@media (max-width: 576px) {
    .login-container {
        min-height: auto;
        padding: 10px 0;
    }
    
    .login-card {
        padding: 25px 20px;
        margin: 20px 0;
    }
    
    .login-header h2 {
        font-size: 22px;
    }
    
    .form-label {
        font-size: 0.9rem;
    }
    
    .btn-primary {
        padding: 8px 16px;
        font-size: 0.9rem;
    }
}
</style>

<div class="container login-container">
    <div class="login-card">
        <!-- Header Section -->
        <div class="login-header">
            <div class="welcome-icon">
                <img src="../assets/images/logo1.png" alt="Logo Toko" class="logo-img">
            </div>
            <h2>Selamat Datang</h2>
            <p>Silakan login ke akun Anda untuk melanjutkan</p>
        </div>

        <!-- Alert Container -->
        <div id="alert-container"></div>

        <!-- Login Form -->
        <form id="loginForm" action="process_auth.php" method="POST">
            <input type="hidden" name="action" value="login">
            
            <!-- Username/Email Input -->
            <div class="mb-3">
                <label for="username" class="form-label">Username atau Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                    <input type="text" class="form-control" id="username" name="username" 
                           placeholder="Masukkan username atau email Anda" required>
                </div>
            </div>
            
            <!-- Password Input -->
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" class="form-control" id="password" name="password" 
                           placeholder="Masukkan password Anda" required>
                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword()" 
                            title="Tampilkan/Sembunyikan Password">
                        <i class="fas fa-eye" id="toggleIcon"></i>
                    </button>
                </div>
            </div>
            
            <!-- Remember Me Checkbox -->
            <div class="mb-3 form-check">
                <input type="checkbox" class="form-check-input" id="remember" name="remember">
                <label class="form-check-label" for="remember">Ingat saya di perangkat ini</label>
            </div>
            
            <!-- Submit Button -->
            <button type="submit" class="btn btn-primary w-100 mb-3" id="submitBtn">
                <i class="fas fa-sign-in-alt me-2"></i>Login
            </button>
        </form>

        <!-- Divider -->
        <div class="divider-section">
            <span class="divider-text">atau</span>
        </div>

        <!-- Register Section -->
        <div class="register-section">
            <p>Belum punya akun? <a href="register.php">Daftar Sekarang</a></p>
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
    
    const submitBtn = document.getElementById('submitBtn');
    const originalBtnText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Loading...';
    
    const formData = new FormData(this);
    const alertContainer = document.getElementById('alert-container');
    
    fetch('process_auth.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alertContainer.innerHTML = `
                <div class="alert alert-success" role="alert">
                    <i class="fas fa-check-circle me-2"></i>${data.message}
                </div>
            `;
            setTimeout(() => {
                window.location.href = data.redirect;
            }, 1000);
        } else {
            alertContainer.innerHTML = `
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>${data.message}
                </div>
            `;
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnText;
        }
    })
    .catch(error => {
        alertContainer.innerHTML = `
            <div class="alert alert-danger" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>Terjadi kesalahan sistem
            </div>
        `;
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnText;
    });
});
</script>
