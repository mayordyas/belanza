<?php
session_start();
$page_title = 'Kontak - Toko Online';
include '../config/database.php';
include '../includes/header.php';
include '../includes/navbar.php';

// Handle contact form submission
$message_sent = false;
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    // Validation
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error_message = 'Semua field harus diisi';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Format email tidak valid';
    } else {
        // In real application, you would save to database or send email
        // For now, we'll just show success message
        $message_sent = true;
    }
}
?>

<div class="container mt-4">
    <!-- Page Header -->
    <div class="row mb-5">
        <div class="col-12 text-center">
            <h1 class="display-4 fw-bold text-primary">
                <i class="fas fa-envelope me-3"></i>Hubungi Kami
            </h1>
            <p class="lead text-muted">Kami siap membantu Anda 24/7. Jangan ragu untuk menghubungi kami!</p>
        </div>
    </div>

    <?php if ($message_sent): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i>
        Terima kasih! Pesan Anda telah berhasil dikirim. Tim kami akan segera menghubungi Anda.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if ($error_message): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i>
        <?php echo htmlspecialchars($error_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="row">
        <!-- Contact Information -->
        <div class="col-lg-4 mb-5">
            <div class="row">
                <!-- Phone -->
                <div class="col-12 mb-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" 
                                 style="width: 70px; height: 70px;">
                                <i class="fas fa-phone fa-2x"></i>
                            </div>
                            <h5 class="card-title fw-bold">Telepon</h5>
                            <p class="card-text text-muted mb-2">Hubungi kami langsung</p>
                            <a href="tel:+6283820635978" class="btn btn-outline-primary btn-sm">
                                +62 838 2063 5978
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Email -->
                <div class="col-12 mb-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <div class="bg-success text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" 
                                 style="width: 70px; height: 70px;">
                                <i class="fas fa-envelope fa-2x"></i>
                            </div>
                            <h5 class="card-title fw-bold">Email</h5>
                            <p class="card-text text-muted mb-2">Kirim email ke kami</p>
                            <a href="mailto:diazmuhamad2011@gmail.com" class="btn btn-outline-success btn-sm">
                                diazmuhamad2011@gmail.com
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Address -->
                <div class="col-12 mb-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <div class="bg-info text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" 
                                 style="width: 70px; height: 70px;">
                                <i class="fas fa-map-marker-alt fa-2x"></i>
                            </div>
                            <h5 class="card-title fw-bold">Alamat</h5>
                            <p class="card-text text-muted mb-2">Kunjungi toko kami</p>
                            <address class="small">
                                Jl. Mitra Setia V<br>
                                Kab Bandung, Cileunyi, Cinunuk<br>
                                40393, Indonesia
                            </address>
                        </div>
                    </div>
                </div>

                <!-- Business Hours -->
                <div class="col-12 mb-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <div class="bg-warning text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" 
                                 style="width: 70px; height: 70px;">
                                <i class="fas fa-clock fa-2x"></i>
                            </div>
                            <h5 class="card-title fw-bold">Jam Operasional</h5>
                            <div class="text-start small">
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Senin - Jumat:</span>
                                    <span>09:00 - 18:00</span>
                                </div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Sabtu:</span>
                                    <span>09:00 - 15:00</span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span>Minggu:</span>
                                    <span class="text-danger">Tutup</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contact Form -->
        <div class="col-lg-8">
            <div class="card border-0 shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0"><i class="fas fa-paper-plane me-2"></i>Kirim Pesan</h4>
                </div>
                <div class="card-body p-4">
                    <form method="POST" id="contact-form">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label fw-bold">Nama Lengkap *</label>
                                    <input type="text" class="form-control" id="name" name="name" required
                                           value="<?php echo isset($_SESSION['full_name']) ? htmlspecialchars($_SESSION['full_name']) : ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label fw-bold">Email *</label>
                                    <input type="email" class="form-control" id="email" name="email" required
                                           value="<?php echo isset($_SESSION['email']) ? htmlspecialchars($_SESSION['email']) : ''; ?>">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="subject" class="form-label fw-bold">Subjek *</label>
                            <select class="form-select" id="subject" name="subject" required>
                                <option value="">Pilih subjek pesan</option>
                                <option value="Pertanyaan Produk">Pertanyaan tentang Produk</option>
                                <option value="Keluhan Pesanan">Keluhan Pesanan</option>
                                <option value="Masalah Pembayaran">Masalah Pembayaran</option>
                                <option value="Saran dan Kritik">Saran dan Kritik</option>
                                <option value="Kerjasama Bisnis">Kerjasama Bisnis</option>
                                <option value="Lainnya">Lainnya</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="message" class="form-label fw-bold">Pesan *</label>
                            <textarea class="form-control" id="message" name="message" rows="6" required
                                      placeholder="Tuliskan pesan Anda dengan detail..."></textarea>
                            <div class="form-text">Minimal 10 karakter</div>
                        </div>

                        <!-- User Info (if logged in) -->
                        <?php if (isset($_SESSION['user_id'])): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Pesan akan dikirim atas nama: <strong><?php echo htmlspecialchars($_SESSION['full_name']); ?></strong>
                        </div>
                        <?php endif; ?>

                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="newsletter" name="newsletter">
                            <label class="form-check-label" for="newsletter">
                                Saya ingin menerima newsletter dan update produk terbaru
                            </label>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg px-5">
                            <i class="fas fa-paper-plane me-2"></i>Kirim Pesan
                        </button>
                    </form>
                </div>
            </div>

            <!-- FAQ Section -->
            <div class="card mt-4 border-0 shadow">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="fas fa-question-circle me-2"></i>Pertanyaan Umum (FAQ)</h5>
                </div>
                <div class="card-body">
                    <div class="accordion" id="faqAccordion">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                    Bagaimana cara melakukan pemesanan?
                                </button>
                            </h2>
                            <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Untuk melakukan pemesanan, Anda perlu mendaftar terlebih dahulu, kemudian pilih produk yang diinginkan, 
                                    tambahkan ke keranjang, dan lakukan checkout dengan mengisi data pengiriman dan memilih metode pembayaran.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                    Berapa lama waktu pengiriman?
                                </button>
                            </h2>
                            <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Waktu pengiriman tergantung pada pilihan kurir: Reguler (3-5 hari kerja), Express (1-2 hari kerja), 
                                    atau Same Day untuk area tertentu.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                    Apa saja metode pembayaran yang tersedia?
                                </button>
                            </h2>
                            <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Kami menerima pembayaran melalui kartu kredit/debit, transfer bank (BCA, Mandiri, BNI, BRI), 
                                    e-wallet (GoPay, OVO, DANA), dan COD (Cash on Delivery).
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                                    Bagaimana kebijakan pengembalian barang?
                                </button>
                            </h2>
                            <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Barang dapat dikembalikan dalam 7 hari setelah diterima dengan kondisi masih baru dan kemasan utuh. 
                                    Biaya pengiriman return ditanggung pembeli kecuali ada kesalahan dari pihak kami.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Social Media Section -->
    <div class="row mt-5">
        <div class="col-12">
            <div class="card bg-gradient-primary text-white border-0">
                <div class="card-body text-center p-5">
                    <h3 class="fw-bold mb-4">Ikuti Kami di Media Sosial</h3>
                    <p class="mb-4">Dapatkan update terbaru, promo menarik, dan tips belanja smart!</p>
                    
                    <div class="d-flex justify-content-center gap-3 flex-wrap">
                        <a href="#" class="btn btn-light btn-lg rounded-circle" style="width: 60px; height: 60px;">
                            <i class="fab fa-facebook-f fa-2x text-primary"></i>
                        </a>
                        <a href="#" class="btn btn-light btn-lg rounded-circle" style="width: 60px; height: 60px;">
                            <i class="fab fa-instagram fa-2x text-danger"></i>
                        </a>
                        <a href="#" class="btn btn-light btn-lg rounded-circle" style="width: 60px; height: 60px;">
                            <i class="fab fa-twitter fa-2x text-info"></i>
                        </a>
                        <a href="#" class="btn btn-light btn-lg rounded-circle" style="width: 60px; height: 60px;">
                            <i class="fab fa-youtube fa-2x text-danger"></i>
                        </a>
                        <a href="#" class="btn btn-light btn-lg rounded-circle" style="width: 60px; height: 60px;">
                            <i class="fab fa-whatsapp fa-2x text-success"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.bg-gradient-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.card:hover {
    transform: translateY(-2px);
}

.accordion-button:not(.collapsed) {
    background-color: #e3f2fd;
    color: #1976d2;
}

.social-icon:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}

@media (max-width: 768px) {
    .display-4 {
        font-size: 2rem;
    }
}
</style>

<script>
// Form validation and enhancement
document.getElementById('contact-form').addEventListener('submit', function(e) {
    const message = document.getElementById('message').value.trim();
    
    if (message.length < 10) {
        e.preventDefault();
        alert('Pesan harus minimal 10 karakter');
        document.getElementById('message').focus();
        return false;
    }
    
    // Show loading state
    const submitBtn = this.querySelector('button[type="submit"]');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Mengirim...';
    submitBtn.disabled = true;
});

// Character counter for message
document.getElementById('message').addEventListener('input', function() {
    const charCount = this.value.length;
    const formText = this.nextElementSibling;
    formText.textContent = `${charCount} karakter (minimal 10)`;
    
    if (charCount >= 10) {
        formText.className = 'form-text text-success';
    } else {
        formText.className = 'form-text text-muted';
    }
});

// Auto-fill form if user is logged in
document.addEventListener('DOMContentLoaded', function() {
    // Add smooth scrolling to anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>