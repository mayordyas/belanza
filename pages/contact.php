<?php
session_start();
include '../config/database.php';

// Process form submission BEFORE any output
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['error_message'] = 'Anda harus login terlebih dahulu untuk mengirim pesan';
        header('Location: contact.php');
        exit;
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');
        
        if (empty($name) || empty($email) || empty($subject) || empty($message)) {
            $_SESSION['error_message'] = 'Semua field harus diisi';
            header('Location: contact.php');
            exit;
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error_message'] = 'Format email tidak valid';
            header('Location: contact.php');
            exit;
        } elseif (strlen($message) < 10) {
            $_SESSION['error_message'] = 'Pesan harus minimal 10 karakter';
            header('Location: contact.php');
            exit;
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO contact_messages (user_id, name, email, subject, message, status, created_at) VALUES (?, ?, ?, ?, ?, 'unread', NOW())");
                $stmt->execute([$_SESSION['user_id'], $name, $email, $subject, $message]);
                
                // Redirect to prevent duplicate submission on refresh (PRG pattern)
                $_SESSION['message_sent'] = true;
                header('Location: contact.php');
                exit;
            } catch (PDOException $e) {
                $_SESSION['error_message'] = 'Gagal mengirim pesan. Silakan coba lagi.';
                header('Location: contact.php');
                exit;
            }
        }
    }
}

// Check if message was sent (from session)
$message_sent = false;
if (isset($_SESSION['message_sent'])) {
    $message_sent = true;
    unset($_SESSION['message_sent']); // Clear the flag
}

// Check for error message (from session)
if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']); // Clear the error
}

// NOW include header and navbar after all redirects
$page_title = 'Kontak - Toko Online';
include '../includes/header.php';
include '../includes/navbar.php';

// Get user's message history if logged in
$user_messages = [];
if (isset($_SESSION['user_id'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM contact_messages WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$_SESSION['user_id']]);
        $user_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Silently fail
    }
}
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

/* Page Background */
body {
    background: #E9ECEF;
    min-height: 100vh;
}

/* Page Header */
.page-header {
    background: #FFFFFF;
    border-bottom: 2px solid rgba(59, 130, 246, 0.3);
    padding: 40px 0;
    margin-bottom: 40px;
    text-align: center;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.page-header h1 {
    color: #2563EB;
    font-weight: 700;
    font-size: 2rem;
    margin-bottom: 8px;
}

.page-header p {
    color: #6c757d;
    font-size: 1rem;
}

/* Alert Styles */
.alert {
    background: #FFFFFF;
    border: 1px solid rgba(59, 130, 246, 0.3);
    border-radius: 8px;
    margin-bottom: 30px;
}

.alert-success {
    border-color: #28A745;
    background-color: #F0FFF4;
}

.alert-danger {
    border-color: #FF6B6B;
    background-color: #FFF5F5;
}

.alert-warning {
    border-color: #FFC107;
    background-color: #FFF9E6;
    color: #856404;
}

.alert-warning .alert-link {
    color: #3B82F6;
    font-weight: 600;
    text-decoration: underline;
}

/* Contact Info Cards */
.contact-info-card {
    background: #FFFFFF;
    border: 1px solid rgba(59, 130, 246, 0.3);
    border-radius: 12px;
    padding: 25px;
    text-align: center;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
    height: 100%;
}

.contact-info-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 24px rgba(59, 130, 246, 0.2);
    border-color: #3B82F6;
}

.contact-info-icon {
    width: 60px;
    height: 60px;
    background: rgba(59, 130, 246, 0.1);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #3B82F6;
    font-size: 1.8rem;
    margin: 0 auto 15px;
}

.contact-info-title {
    color: #2563EB;
    font-weight: 700;
    margin-bottom: 8px;
    font-size: 1rem;
}

.contact-info-text {
    color: #6c757d;
    font-size: 0.9rem;
    margin-bottom: 10px;
}

.contact-info-link {
    color: #3B82F6;
    text-decoration: none;
    transition: all 0.3s ease;
    font-weight: 500;
}

.contact-info-link:hover {
    color: #2563EB;
    text-decoration: underline;
}

.contact-info-address {
    color: #6c757d;
    font-size: 0.85rem;
    line-height: 1.6;
}

/* Contact Form Card */
.contact-card {
    background: #FFFFFF;
    border: 1px solid rgba(59, 130, 246, 0.3);
    border-radius: 12px;
    padding: 40px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
}

.contact-card:hover {
    box-shadow: 0 8px 24px rgba(59, 130, 246, 0.2);
    border-color: #3B82F6;
}

/* Form Styles */
.form-label {
    color: #212529;
    font-weight: 600;
    margin-bottom: 8px;
    font-size: 0.95rem;
}

.form-control,
.form-select {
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

.form-control:focus,
.form-select:focus {
    background-color: #FFFFFF;
    border-color: #3B82F6;
    color: #212529;
    box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25);
}

.form-text {
    color: #6c757d;
    font-size: 0.85rem;
    margin-top: 4px;
}

/* Button */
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

.btn-primary:disabled {
    background: #B0C4DE;
    cursor: not-allowed;
    transform: none;
}

/* Message History Styles */
.messages-card {
    background: #FFFFFF;
    border: 1px solid rgba(59, 130, 246, 0.3);
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    overflow: hidden;
}

.message-item {
    padding: 25px;
    border-bottom: 1px solid #DEE2E6;
    transition: all 0.3s ease;
}

.message-item:hover {
    background: #F8F9FA;
}

.message-item:last-child {
    border-bottom: none;
}

.message-item.unread {
    background: #FFF5F5;
    border-left: 4px solid #FF6B6B;
}

.message-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 1rem;
    gap: 1rem;
    flex-wrap: wrap;
}

.message-id {
    background: #3B82F6;
    color: white;
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    display: inline-block;
    margin-bottom: 0.5rem;
}

.message-subject {
    font-size: 1.1rem;
    color: #212529;
    margin-bottom: 0.5rem;
}

.status-badge {
    padding: 0.375rem 0.875rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
}

.status-unread {
    background: #FFF5F5;
    color: #FF6B6B;
    border: 1px solid #FF6B6B;
}

.status-read {
    background: #FFF9E6;
    color: #FFC107;
    border: 1px solid #FFC107;
}

.status-replied {
    background: #F0FFF4;
    color: #28A745;
    border: 1px solid #28A745;
}

.message-content {
    color: #212529;
    line-height: 1.7;
    margin-bottom: 1rem;
    padding: 1rem;
    background: #F8F9FA;
    border-radius: 8px;
}

.message-reply {
    background: #F0FFF4;
    border-left: 4px solid #28A745;
    padding: 1rem;
    border-radius: 0 8px 8px 0;
    margin-top: 1rem;
}

/* FAQ Accordion */
.accordion-button {
    background-color: #F8F9FA;
    color: #212529;
    font-weight: 600;
    border: 1px solid #DEE2E6;
    border-radius: 8px;
}

.accordion-button:not(.collapsed) {
    background-color: rgba(59, 130, 246, 0.1);
    color: #2563EB;
}

.accordion-body {
    background-color: #FFFFFF;
    color: #6c757d;
    border: 1px solid #DEE2E6;
    border-top: none;
    border-radius: 0 0 8px 8px;
}

/* Responsive */
@media (max-width: 768px) {
    .page-header {
        padding: 30px 0;
        margin-bottom: 30px;
    }
    
    .page-header h1 {
        font-size: 1.5rem;
    }
    
    .contact-card {
        padding: 25px 20px;
    }
    
    .contact-info-icon {
        width: 50px;
        height: 50px;
        font-size: 1.5rem;
    }
}
</style>

<div class="page-header">
    <div class="container">
        <h1><i class="fas fa-envelope me-2"></i>Hubungi Kami</h1>
        <p>Kami siap membantu Anda 24/7</p>
    </div>
</div>

<div class="container mt-4 mb-5">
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

    <!-- Contact Information Cards -->
    <div class="row mb-5">
        <div class="col-lg-3 col-md-6 mb-4">
            <div class="contact-info-card">
                <div class="contact-info-icon">
                    <i class="fas fa-phone"></i>
                </div>
                <h6 class="contact-info-title">Telepon</h6>
                <p class="contact-info-text">Hubungi kami langsung</p>
                <a href="tel:+6283820635978" class="contact-info-link">+62 838 2063 5978</a>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 mb-4">
            <div class="contact-info-card">
                <div class="contact-info-icon">
                    <i class="fas fa-envelope"></i>
                </div>
                <h6 class="contact-info-title">Email</h6>
                <p class="contact-info-text">Kirim email ke kami</p>
                <a href="mailto:diazmuhamad2011@gmail.com" class="contact-info-link">diazmuhamad2011@gmail.com</a>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 mb-4">
            <div class="contact-info-card">
                <div class="contact-info-icon">
                    <i class="fas fa-map-marker-alt"></i>
                </div>
                <h6 class="contact-info-title">Alamat</h6>
                <p class="contact-info-text">Kunjungi toko kami</p>
                <div class="contact-info-address">
                    Jalan Braga <br>
                    Kota Bandung, Sumur Bandung<br>
                    40989, Indonesia
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 mb-4">
            <div class="contact-info-card">
                <div class="contact-info-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <h6 class="contact-info-title">Jam Operasional</h6>
                <div class="contact-info-text" style="font-size: 0.85rem; text-align: left;">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Senin - Jumat:</span>
                        <strong>09:00 - 18:00</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Sabtu:</span>
                        <strong>09:00 - 15:00</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Minggu:</span>
                        <strong style="color: #FF6B6B;">Tutup</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Contact Form -->
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="contact-card">
                <h5 class="mb-4" style="color: #2563EB; font-weight: 700;">
                    <i class="fas fa-paper-plane me-2"></i>Kirim Pesan
                </h5>

                <?php if (!isset($_SESSION['user_id'])): ?>
                <div class="alert alert-warning" role="alert">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Perhatian!</strong> Anda harus <a href="../auth/login.php" class="alert-link">login</a> terlebih dahulu untuk mengirim pesan.
                </div>
                <?php endif; ?>

                <form method="POST" id="contact-form">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="name" class="form-label">Nama Lengkap</label>
                                <input type="text" class="form-control" id="name" name="name" required
                                       placeholder="Masukkan nama lengkap Anda"
                                       value="<?php echo isset($_SESSION['full_name']) ? htmlspecialchars($_SESSION['full_name']) : ''; ?>"
                                       <?php echo !isset($_SESSION['user_id']) ? 'disabled' : ''; ?>>
                                <div class="form-text">Anda dapat mengubah nama sesuai kebutuhan</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" required
                                       placeholder="Masukkan alamat email Anda"
                                       value="<?php echo isset($_SESSION['email']) ? htmlspecialchars($_SESSION['email']) : ''; ?>"
                                       <?php echo !isset($_SESSION['user_id']) ? 'disabled' : ''; ?>>
                                <div class="form-text">Kami akan mengirim balasan ke email ini</div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="subject" class="form-label">Subjek</label>
                        <select class="form-select" id="subject" name="subject" required
                                <?php echo !isset($_SESSION['user_id']) ? 'disabled' : ''; ?>>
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
                        <label for="message" class="form-label">Pesan</label>
                        <textarea class="form-control" id="message" name="message" rows="5" required
                                  placeholder="Tuliskan pesan Anda dengan detail..."
                                  <?php echo !isset($_SESSION['user_id']) ? 'disabled' : ''; ?>></textarea>
                        <div class="form-text">Minimal 10 karakter</div>
                    </div>

                    <button type="submit" class="btn btn-primary" id="submitBtn" 
                            <?php echo !isset($_SESSION['user_id']) ? 'disabled' : ''; ?>>
                        <i class="fas fa-paper-plane me-2"></i>Kirim Pesan
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Message History Section (Only for logged-in users) -->
    <?php if (isset($_SESSION['user_id']) && !empty($user_messages)): ?>
    <div class="row mb-5">
        <div class="col-12">
            <h3 class="section-title text-center mb-4">
                <i class="fas fa-comments me-2"></i>Riwayat Pesan Anda
            </h3>
            <div class="messages-card">
                <?php foreach ($user_messages as $msg): ?>
                <div class="message-item <?php echo ($msg['status'] === 'unread') ? 'unread' : ''; ?>">
                    <div class="message-header">
                        <div>
                            <div class="message-id">#<?php echo str_pad($msg['id'], 5, '0', STR_PAD_LEFT); ?></div>
                            <div class="message-subject"><strong><?php echo htmlspecialchars($msg['subject']); ?></strong></div>
                            <small class="text-muted">
                                <i class="fas fa-clock me-1"></i><?php echo date('d/m/Y H:i', strtotime($msg['created_at'])); ?>
                            </small>
                        </div>
                        <div>
                            <span class="status-badge status-<?php echo $msg['status']; ?>">
                                <?php 
                                if ($msg['status'] === 'unread') echo 'Belum Dibaca';
                                elseif ($msg['status'] === 'read') echo 'Sudah Dibaca';
                                else echo 'Sudah Dibalas';
                                ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="message-content">
                        <strong>Pesan Anda:</strong><br>
                        <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                    </div>
                    
                    <?php if (!empty($msg['admin_reply'])): ?>
                    <div class="message-reply">
                        <div class="fw-bold text-success mb-2">
                            <i class="fas fa-reply me-1"></i>Balasan dari Admin
                            <small class="text-muted">(<?php echo date('d/m/Y H:i', strtotime($msg['replied_at'])); ?>)</small>
                        </div>
                        <?php echo nl2br(htmlspecialchars($msg['admin_reply'])); ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- FAQ Section -->
    <div class="row mt-5">
        <div class="col-lg-8 mx-auto">
            <h5 style="color: #2563EB; font-weight: 700; margin-bottom: 20px;">
                <i class="fas fa-question-circle me-2"></i>Pertanyaan Umum (FAQ)
            </h5>

            <div class="accordion" id="faqAccordion">
                <div class="accordion-item mb-2">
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

                <div class="accordion-item mb-2">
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

                <div class="accordion-item mb-2">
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

<script>
document.getElementById('contact-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const message = document.getElementById('message').value.trim();
    const submitBtn = document.getElementById('submitBtn');
    
    if (message.length < 10) {
        alert('Pesan harus minimal 10 karakter');
        document.getElementById('message').focus();
        return false;
    }
    
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Mengirim...';
    
    setTimeout(() => {
        this.submit();
    }, 500);
});
</script>

<?php include '../includes/footer.php'; ?>