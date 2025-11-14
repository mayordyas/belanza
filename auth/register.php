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

<style>
/* Page Background */
body {
    background: #E9ECEF;
    min-height: 100vh;
}

/* Register Container */
.register-container {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 80vh;
    padding: 20px 0;
}

/* Register Card */
.register-card {
    background: #FFFFFF;
    border: 1px solid rgba(59, 130, 246, 0.3);
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    padding: 40px;
    width: 100%;
    max-width: 550px;
    transition: all 0.3s ease;
}

.register-card:hover {
    box-shadow: 0 8px 24px rgba(59, 130, 246, 0.2);
    border-color: #3B82F6;
}

/* Header Section */
.register-header {
    text-align: center;
    margin-bottom: 30px;
}

.register-header .welcome-icon {
    width: 100px;
    height: 100px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
}

.register-header .logo-img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.register-header h2 {
    color: #2563EB;
    font-weight: 700;
    font-size: 28px;
    margin-bottom: 8px;
}

.register-header p {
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

textarea.form-control {
    resize: vertical;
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

/* Helper Text */
.form-text {
    color: #6c757d;
    font-size: 0.85rem;
    margin-top: 4px;
}

/* Checkbox */
.form-check-input {
    border: 1px solid #DEE2E6;
    border-radius: 4px;
    cursor: pointer;
    transition: all 0.3s ease;
    width: 1.25em;
    height: 1.25em;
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
    margin-left: 6px;
}

.form-check-label a {
    color: #3B82F6;
    text-decoration: none;
    transition: all 0.3s ease;
}

.form-check-label a:hover {
    color: #2563EB;
    text-decoration: underline;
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

.btn-primary:disabled {
    background: #B0C4DE;
    cursor: not-allowed;
    transform: none;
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

/* Login Link */
.login-section {
    text-align: center;
    padding: 20px 0;
    border-top: 1px solid #DEE2E6;
    margin-top: 25px;
}

.login-section p {
    color: #6c757d;
    margin-bottom: 0;
    font-size: 0.95rem;
}

.login-section a {
    color: #3B82F6;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
}

.login-section a:hover {
    color: #2563EB;
    text-decoration: underline;
}

/* Responsive */
@media (max-width: 768px) {
    .register-card {
        padding: 30px 25px;
    }
    
    .register-header h2 {
        font-size: 24px;
    }
    
    .register-header .welcome-icon {
        width: 80px;
        height: 80px;
    }
    
    .register-header .logo-img {
        width: 80px;
        height: 80px;
    }
}

@media (max-width: 576px) {
    .register-container {
        min-height: auto;
        padding: 10px 0;
    }
    
    .register-card {
        padding: 25px 20px;
        margin: 20px 0;
    }
    
    .register-header h2 {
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

<div class="container register-container">
    <div class="register-card">
        <!-- Header Section -->
        <div class="register-header">
            <div class="welcome-icon">
                <img src="../assets/images/logo1.png" alt="Logo Toko" class="logo-img">
            </div>
            <h2>Daftar Akun Baru</h2>
            <p>Bergabunglah dengan komunitas belanja kami</p>
        </div>

        <!-- Alert Container -->
        <div id="alert-container"></div>

        <!-- Register Form -->
        <form id="registerForm" action="process_auth.php" method="POST">
            <input type="hidden" name="action" value="register">
            <input type="hidden" name="role" value="customer">

            <!-- Full Name & Username -->
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="full_name" class="form-label">Nama Lengkap</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                            <input type="text" class="form-control" id="full_name" name="full_name" 
                                   placeholder="Nama lengkap Anda" required>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-at"></i></span>
                            <input type="text" class="form-control" id="username" name="username" 
                                   placeholder="Username unik Anda" required>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Email -->
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                    <input type="email" class="form-control" id="email" name="email" 
                           placeholder="Alamat email Anda" required>
                </div>
            </div>

            <!-- Password & Confirm Password -->
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" class="form-control" id="password" name="password" 
                                   placeholder="Masukkan password" required minlength="6">
                            <button class="btn btn-outline-secondary" type="button" 
                                    onclick="togglePassword('password')" title="Tampilkan/Sembunyikan">
                                <i class="fas fa-eye" id="toggleIcon1"></i>
                            </button>
                        </div>
                        <div class="form-text">Minimal 6 karakter</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Konfirmasi Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                   placeholder="Ulangi password Anda" required>
                            <button class="btn btn-outline-secondary" type="button" 
                                    onclick="togglePassword('confirm_password')" title="Tampilkan/Sembunyikan">
                                <i class="fas fa-eye" id="toggleIcon2"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Phone Number -->
            <div class="mb-3">
                <label for="phone" class="form-label">No. Telepon</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-phone"></i></span>
                    <input type="tel" class="form-control" id="phone" name="phone" 
                           placeholder="Nomor telepon (opsional)">
                </div>
            </div>

            <!-- Address -->
            <div class="mb-3">
                <label for="address" class="form-label">Alamat</label>
                <textarea class="form-control" id="address" name="address" rows="2" 
                          placeholder="Masukkan alamat lengkap (opsional)"></textarea>
            </div>

            <!-- Terms & Conditions -->
            <div class="mb-4 form-check">
                <input type="checkbox" class="form-check-input" id="terms" required>
                <label class="form-check-label" for="terms">
                    Saya setuju dengan <a href="#" onclick="event.preventDefault();">Syarat dan Ketentuan</a>
                </label>
            </div>
            
            <!-- Submit Button -->
            <button type="submit" class="btn btn-primary w-100 mb-3" id="submitBtn">
                <i class="fas fa-user-plus me-2"></i>Daftar Sekarang
            </button>
        </form>

        <!-- Divider -->
        <div class="divider-section">
            <span class="divider-text">atau</span>
        </div>

        <!-- Login Link -->
        <div class="login-section">
            <p>Sudah punya akun? <a href="login.php">Login di sini</a></p>
        </div>
    </div>
</div>

<script>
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

// Form validation and submission
document.getElementById('registerForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    const alertContainer = document.getElementById('alert-container');
    const submitBtn = document.getElementById('submitBtn');
    
    // Check if passwords match
    if (password !== confirmPassword) {
        alertContainer.innerHTML = `
            <div class="alert alert-danger" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>Password dan konfirmasi password tidak cocok
            </div>
        `;
        return;
    }
    
    // Check password length
    if (password.length < 6) {
        alertContainer.innerHTML = `
            <div class="alert alert-danger" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>Password harus minimal 6 karakter
            </div>
        `;
        return;
    }
    
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Mendaftar...';
    
    const formData = new FormData(this);
    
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
            }, 2000);
        } else {
            alertContainer.innerHTML = `
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>${data.message}
                </div>
            `;
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-user-plus me-2"></i>Daftar Sekarang';
        }
    })
    .catch(error => {
        alertContainer.innerHTML = `
            <div class="alert alert-danger" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>Terjadi kesalahan sistem
            </div>
        `;
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-user-plus me-2"></i>Daftar Sekarang';
    });
});
</script>
