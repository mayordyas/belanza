<?php
session_start();
$page_title = 'Konfirmasi Pesanan - Toko Online';
include '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
    header('Location: ../auth/login.php');
    exit;
}

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$order_id) {
    header('Location: index.php');
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT o.*, u.full_name, u.email, u.phone 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        WHERE o.id = ? AND o.user_id = ?
    ");
    $stmt->execute([$order_id, $_SESSION['user_id']]);
    $order = $stmt->fetch();
    
    if (!$order) {
        header('Location: index.php');
        exit;
    }
    
    $stmt = $pdo->prepare("
        SELECT oi.*, p.name as product_name, p.image
        FROM order_items oi 
        JOIN products p ON oi.product_id = p.id 
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $order_items = $stmt->fetchAll();
    
} catch(PDOException $e) {
    header('Location: index.php');
    exit;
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

.success-alert {
    background: #D4EDDA;
    border: 1px solid #28A745;
    border-radius: 12px;
    padding: 30px;
    text-align: center;
    color: #155724;
}

.success-alert i {
    color: #28A745;
    font-size: 3rem;
    margin-bottom: 15px;
}

.success-alert h4 {
    color: #155724;
    font-weight: 700;
}

.success-alert p {
    color: #155724;
    margin-bottom: 5px;
}

.card {
    background: #FFFFFF;
    border: 1px solid #DEE2E6;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    margin-bottom: 20px;
}

.card-header {
    background: #3B82F6 !important;
    color: #FFFFFF !important;
    border-bottom: none;
    padding: 20px;
    border-radius: 12px 12px 0 0;
}

.card-header h5 {
    color: #FFFFFF;
    margin: 0;
    font-weight: 700;
}

.card-body {
    padding: 25px;
}

.card-body p {
    color: #212529;
    margin-bottom: 12px;
}

.card-body strong {
    color: #212529;
}

.badge {
    border-radius: 6px;
    font-weight: 600;
    padding: 6px 12px;
}

.badge.bg-warning {
    background: #FF9500 !important;
    color: #FFFFFF;
}

.alert {
    background: #FFFFFF;
    border-left: 4px solid #3B82F6;
    border-radius: 8px;
    padding: 15px;
    color: #212529;
    margin-bottom: 15px;
}

.alert-info {
    background: #D1ECF1;
    border-left-color: #0dcaf0;
    color: #0C5460;
}

.alert-success {
    background: #D4EDDA;
    border-left-color: #28A745;
    color: #155724;
}

.alert-warning {
    background: #FFF3CD;
    border-left-color: #FF9500;
    color: #664D03;
}

.alert-danger {
    background: #F8D7DA;
    border-left-color: #FF6B6B;
    color: #721C24;
}

.alert h6, .alert ul {
    margin-bottom: 8px;
    color: inherit;
}

.alert ul {
    padding-left: 20px;
}

.alert li {
    margin-bottom: 5px;
}

.order-item {
    display: flex;
    align-items: center;
    padding: 15px;
    border-radius: 8px;
    transition: all 0.3s ease;
    margin-bottom: 15px;
}

.order-item:hover {
    background: #F8F9FA;
}

.product-image-container {
    width: 80px;
    height: 80px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border-radius: 8px;
    border: 1px solid #DEE2E6;
    background: #F8F9FA;
    margin-right: 15px;
    flex-shrink: 0;
}

.product-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.order-item-details {
    flex-grow: 1;
}

.order-item-details h6 {
    color: #212529;
    font-weight: 600;
    margin-bottom: 5px;
}

.order-item-details p {
    color: #6c757d;
    margin: 0;
    font-size: 0.9rem;
}

.order-item-total {
    text-align: right;
}

.order-item-total strong {
    color: #3B82F6;
    font-weight: 700;
}

.timeline {
    position: relative;
}

.timeline-item {
    display: flex;
    align-items: center;
    margin-bottom: 20px;
    color: #6c757d;
    font-weight: 500;
}

.timeline-item.active {
    color: #28A745;
    font-weight: 700;
}

.timeline-item.completed {
    color: #28A745;
}

.timeline-item i {
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 12px;
    background: #E9ECEF;
    border-radius: 50%;
    color: #6c757d;
}

.timeline-item.active i,
.timeline-item.completed i {
    background: #28A745;
    color: #FFFFFF;
}

.qr-container {
    background: #F8F9FA;
    border: 2px solid #DEE2E6;
    border-radius: 12px;
    padding: 20px;
    text-align: center;
    margin: 20px 0;
}

.qr-container img {
    max-width: 260px;
    height: auto;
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

.btn-outline-secondary {
    color: #6c757d;
    border-color: #DEE2E6;
    font-weight: 600;
}

.btn-outline-secondary:hover {
    background: #E9ECEF;
    border-color: #6c757d;
    color: #495057;
}

.countdown-badge {
    background: #FF6B6B;
    color: #FFFFFF;
    border-radius: 6px;
    padding: 6px 12px;
    font-weight: 600;
    display: inline-block;
    margin: 10px 0;
}

@media (max-width: 768px) {
    .order-item {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .product-image-container {
        width: 60px;
        height: 60px;
        margin-right: 0;
        margin-bottom: 10px;
    }
    
    .qr-container img {
        max-width: 200px;
    }
}
</style>

<div class="container my-4">
    <!-- Success Message -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="success-alert">
                <i class="fas fa-check-circle"></i>
                <h4>Pesanan Berhasil Dibuat!</h4>
                <p>Terima kasih atas pesanan Anda. Order ID: <strong>#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></strong></p>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <!-- Order Information -->
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-info-circle me-2"></i>Informasi Pesanan</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Order ID:</strong> #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></p>
                            <p><strong>Tanggal Pesanan:</strong> <?php echo date('d/m/Y H:i', strtotime($order['order_date'])); ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Metode Pembayaran:</strong> <?php echo $order['payment_method']; ?></p>
                            <p><strong>Total Pembayaran:</strong> 
                                <strong style="color: #28A745;">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></strong>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Shipping Information -->
            <div class="card">
                <div class="card-header" style="background: #0dcaf0 !important;">
                    <h5><i class="fas fa-shipping-fast me-2"></i>Informasi Pengiriman</h5>
                </div>
                <div class="card-body">
                    <p><strong>Nama Penerima:</strong> <?php echo htmlspecialchars($order['full_name']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($order['email']); ?></p>
                    <p><strong>Telepon:</strong> <?php echo htmlspecialchars($order['phone']); ?></p>
                    <p><strong>Alamat:</strong><br><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                </div>
            </div>

            <!-- Order Items -->
            <div class="card">
                <div class="card-header" style="background: #28A745 !important;">
                    <h5><i class="fas fa-shopping-bag me-2"></i>Item Pesanan</h5>
                </div>
                <div class="card-body">
                    <?php foreach ($order_items as $item): ?>
                    <div class="order-item">
                        <div class="product-image-container">
                            <?php
                            $image_url = $item['image'] ? (
                                $item['image'][0] === '/' || strpos($item['image'], 'http') === 0 ? 
                                $item['image'] : 
                                '../uploads/products/' . basename($item['image'])
                            ) : 'https://via.placeholder.com/80x80/f8f9fa/6c757d?text=' . urlencode(substr($item['product_name'], 0, 8));
                            ?>
                            <img src="<?php echo htmlspecialchars($image_url); ?>" 
                                 alt="<?php echo htmlspecialchars($item['product_name']); ?>" 
                                 class="product-image"
                                 loading="lazy"
                                 onerror="this.src='https://via.placeholder.com/80x80/f8f9fa/6c757d?text=<?php echo urlencode(substr($item['product_name'], 0, 6)); ?>'">
                        </div>
                        <div class="order-item-details">
                            <h6><?php echo htmlspecialchars($item['product_name']); ?></h6>
                            <p><?php echo $item['quantity']; ?> x Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></p>
                        </div>
                        <div class="order-item-total">
                            <strong>Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></strong>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Payment Instructions -->
            <?php if (strtoupper($order['payment_method']) === 'COD'): ?>
            <div class="card">
                <div class="card-header" style="background: #FF9500 !important;">
                    <h5><i class="fas fa-hand-holding-usd me-2"></i>Instruksi Pembayaran</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-warning">
                        <h6><i class="fas fa-info-circle me-2"></i>Bayar di Tempat (COD)</h6>
                        <ul class="mb-0">
                            <li>Siapkan uang pas senilai <strong>Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></strong></li>
                            <li>Pembayaran dilakukan saat barang sampai</li>
                            <li>Periksa kondisi barang sebelum pembayaran</li>
                            <li>Simpan struk pembayaran dari kurir</li>
                        </ul>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="card">
                <div class="card-header" style="background: #3B82F6 !important;">
                    <h5><i class="fas fa-qrcode me-2"></i>Pembayaran QRIS</h5>
                </div>
                <div class="card-body text-center">
                    <div class="alert alert-success">
                        <h6><i class="fas fa-check-circle me-2"></i>QR Code Pembayaran</h6>
                        <p>Scan QR code menggunakan aplikasi pembayaran yang mendukung QRIS.</p>
                    </div>

                    <?php
                    $qr_text = urlencode($order['qris_qr'] ?? ('ORDER:' . $order['id'] . '|AMOUNT:' . (int)$order['total_amount']));
                    $qr_img_url = 'https://chart.googleapis.com/chart?chs=300x300&cht=qr&chld=L|0&chl=' . $qr_text;
                    ?>
                    <div class="qr-container">
                        <img src="<?php echo $qr_img_url; ?>" alt="QRIS" />
                    </div>

                    <p><strong>Total: Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></strong></p>
                    <?php if (!empty($order['qris_expired_at'])): ?>
                    <p class="text-danger"><small>Berlaku hingga: <span id="expires-at" data-exp="<?php echo htmlspecialchars($order['qris_expired_at']); ?>"><?php echo htmlspecialchars($order['qris_expired_at']); ?></span></small></p>
                    <div class="countdown-badge" id="countdown">Memuat...</div>
                    <?php endif; ?>

                    <div id="payment-status-area" class="mt-3">
                        <?php if (($order['payment_status'] ?? 'UNPAID') === 'PAID'): ?>
                            <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>Pembayaran terkonfirmasi.</div>
                        <?php else: ?>
                            <div class="alert alert-warning"><i class="fas fa-hourglass-half me-2"></i>Menunggu pembayaran...</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Order Status -->
            <div class="card mt-3">
                <div class="card-header" style="background: #6c757d !important;">
                    <h5><i class="fas fa-truck me-2"></i>Status Pesanan</h5>
                </div>
                <div class="card-body">
                    <div class="timeline">
                        <div class="timeline-item <?php echo $order['status'] === 'pending' ? 'active' : 'completed'; ?>">
                            <i class="fas fa-clock"></i>
                            <span>Pesanan Diterima</span>
                        </div>
                        <div class="timeline-item <?php echo in_array($order['status'], ['processing', 'shipped', 'delivered']) ? 'active' : ''; ?>">
                            <i class="fas fa-cog"></i>
                            <span>Diproses</span>
                        </div>
                        <div class="timeline-item <?php echo in_array($order['status'], ['shipped', 'delivered']) ? 'active' : ''; ?>">
                            <i class="fas fa-truck"></i>
                            <span>Dikirim</span>
                        </div>
                        <div class="timeline-item <?php echo $order['status'] === 'delivered' ? 'active' : ''; ?>">
                            <i class="fas fa-check-circle"></i>
                            <span>Selesai</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="mt-4">
                <a href="products.php" class="btn btn-primary btn-lg w-100 mb-2">
                    <i class="fas fa-shopping-bag me-2"></i>Lanjut Belanja
                </a>
                <a href="orders.php" class="btn btn-outline-secondary btn-lg w-100">
                    <i class="fas fa-list me-2"></i>Lihat Pesanan Saya
                </a>
            </div>
        </div>
    </div>
</div>

<script>
function startCountdown(expStr) {
    const el = document.getElementById('countdown');
    if (!el) return;
    const end = new Date(expStr.replace(' ', 'T'));
    function tick() {
        const now = new Date();
        const diff = end - now;
        if (diff <= 0) {
            el.textContent = 'QR kadaluarsa';
            return;
        }
        const hrs = Math.floor(diff / 3600000);
        const mins = Math.floor((diff % 3600000) / 60000);
        const secs = Math.floor((diff % 60000) / 1000);
        el.textContent = `${hrs}j ${mins}m ${secs}d`;
        requestAnimationFrame(() => setTimeout(tick, 500));
    }
    tick();
}

(function() {
    const method = '<?php echo strtoupper($order['payment_method']); ?>';
    const payStatus = '<?php echo $order['payment_status'] ?? 'UNPAID'; ?>';
    const orderId = <?php echo (int)$order['id']; ?>;
    const expEl = document.getElementById('expires-at');
    
    if (expEl) startCountdown(expEl.dataset.exp);
    
    if (method === 'QRIS' && payStatus !== 'PAID') {
        const area = document.getElementById('payment-status-area');
        const interval = setInterval(async () => {
            try {
                const res = await fetch('get_payment_status.php?id=' + orderId);
                const data = await res.json();
                if (data.success && data.payment_status === 'PAID') {
                    area.innerHTML = '<div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>Pembayaran terkonfirmasi.</div>';
                    clearInterval(interval);
                    setTimeout(() => location.reload(), 1000);
                }
            } catch (e) { /* ignore */ }
        }, 5000);
    }
})();
</script>

<?php include '../includes/footer.php'; ?>