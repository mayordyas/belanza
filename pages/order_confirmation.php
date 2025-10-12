<?php
session_start();
$page_title = 'Konfirmasi Pesanan - Toko Online';
include '../config/database.php';
// Pastikan kolom-kolom QRIS tersedia (untuk instance DB lama)
include_once '../config/ensure_qris_columns.php';

// Redirect if not logged in or not customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
    header('Location: ../auth/login.php');
    exit;
}

// Get order ID from URL
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$order_id) {
    header('Location: index.php');
    exit;
}

// Get order details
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
    
    // Get order items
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

<div class="container mt-4">
    <!-- Success Message -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="alert alert-success text-center">
                <i class="fas fa-check-circle fa-3x mb-3"></i>
                <h4>Pesanan Berhasil Dibuat!</h4>
                <p class="mb-0">Terima kasih atas pesanan Anda. Order ID: <strong>#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></strong></p>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <!-- Order Information -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Informasi Pesanan</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Order ID:</strong> #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></p>
                            <p><strong>Tanggal Pesanan:</strong> <?php echo date('d/m/Y H:i', strtotime($order['order_date'])); ?></p>
                            <p><strong>Status:</strong> 
                                <span class="badge bg-warning">
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Metode Pembayaran:</strong> <?php echo $order['payment_method']; ?></p>
                            <p><strong>Total Pembayaran:</strong> 
                                <strong class="text-success">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></strong>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Shipping Information -->
            <div class="card mb-4">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="fas fa-shipping-fast me-2"></i>Informasi Pengiriman</h5>
                </div>
                <div class="card-body">
                    <p><strong>Nama Penerima:</strong> <?php echo htmlspecialchars($order['full_name']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($order['email']); ?></p>
                    <p><strong>Telepon:</strong> <?php echo htmlspecialchars($order['phone']); ?></p>
                    <p><strong>Alamat:</strong><br><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                </div>
            </div>

            <!-- Order Items -->
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fas fa-shopping-bag me-2"></i>Item Pesanan</h5>
                </div>
                <div class="card-body">
                    <?php 
                    // Function to get correct image URL - moved outside loop to prevent redeclaration
                    function getOrderItemImageUrl($image, $product_name = '') {
                        if (empty($image)) {
                            return 'https://via.placeholder.com/80x80/f8f9fa/6c757d?text=' . urlencode(substr($product_name ?: 'No Image', 0, 8));
                        }
                        
                        // Clean image path
                        $clean_image = ltrim($image, './');
                        
                        // Define possible image paths to check
                        $image_paths = [
                            '../uploads/products/' . basename($clean_image),
                            '../' . $clean_image,
                            $clean_image,
                            'uploads/products/' . basename($clean_image),
                            '../assets/images/products/' . basename($clean_image),
                        ];
                        
                        // Check each possible path
                        foreach ($image_paths as $path) {
                            if (file_exists($path)) {
                                return $path;
                            }
                        }
                        
                        // If it's a URL, return as is
                        if (filter_var($image, FILTER_VALIDATE_URL)) {
                            return $image;
                        }
                        
                        // Return placeholder if no image found
                        return 'https://via.placeholder.com/80x80/f8f9fa/6c757d?text=' . urlencode(substr($product_name ?: 'No Image', 0, 8));
                    }
                    
                    foreach ($order_items as $item): ?>
                    <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                        <?php
                        $image_url = getOrderItemImageUrl($item['image'], $item['product_name']);
                        ?>
                        <div class="product-image-container me-3" style="width: 80px; height: 80px;">
                            <img src="<?php echo htmlspecialchars($image_url); ?>" 
                             alt="<?php echo htmlspecialchars($item['product_name']); ?>" 
                                 class="rounded product-image" 
                                 style="width: 100%; height: 100%; object-fit: cover;"
                                 loading="lazy"
                                 onerror="this.onerror=null; this.src='https://via.placeholder.com/80x80/f8f9fa/6c757d?text=<?php echo urlencode(substr($item['product_name'], 0, 8)); ?>'; this.classList.add('placeholder-image');">
                        </div>
                        <div class="flex-grow-1">
                            <h6 class="mb-1"><?php echo htmlspecialchars($item['product_name']); ?></h6>
                            <p class="text-muted mb-1">
                                Qty: <?php echo $item['quantity']; ?> x 
                                Rp <?php echo number_format($item['price'], 0, ',', '.'); ?>
                            </p>
                        </div>
                        <div class="text-end">
                            <strong>Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></strong>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Payment Instructions -->
            <?php if ($order['payment_method'] === 'COD'): ?>
            <div class="card mb-4">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0"><i class="fas fa-hand-holding-usd me-2"></i>Instruksi Pembayaran</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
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
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-qrcode me-2"></i>Pembayaran QRIS</h5>
                </div>
                <div class="card-body text-center">
                    <div class="alert alert-success">
                        <h6><i class="fas fa-check-circle me-2"></i>QR Code Pembayaran</h6>
                        <p>Scan QR code di bawah menggunakan aplikasi pembayaran yang mendukung QRIS.</p>
                    </div>

                    <?php
                    // Build QR image using Google Chart API for demo from stored payload (qris_qr)
                    $qr_text = urlencode($order['qris_qr'] ?? ('ORDER:' . $order['id'] . '|AMOUNT:' . (int)$order['total_amount']));
                    $qr_img_url = 'https://chart.googleapis.com/chart?chs=300x300&cht=qr&chld=L|0&chl=' . $qr_text;
                    ?>
                    <div class="border rounded p-3 mb-3" style="background:#fff;">
                        <img src="<?php echo $qr_img_url; ?>" alt="QRIS" width="260" height="260" />
                    </div>

                    <p class="mb-1"><strong>Total: Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></strong></p>
                    <?php if (!empty($order['qris_expired_at'])): ?>
                    <p class="mb-2 text-danger"><small>Berlaku hingga: <span id="expires-at" data-exp="<?php echo htmlspecialchars($order['qris_expired_at']); ?>"><?php echo htmlspecialchars($order['qris_expired_at']); ?></span></small></p>
                    <div class="mb-2"><span class="badge bg-danger" id="countdown">Memuat...</span></div>
                    <?php endif; ?>

                    <div id="payment-status-area" class="mt-2">
                        <?php if (($order['payment_status'] ?? 'UNPAID') === 'PAID'): ?>
                            <div class="alert alert-success py-2 mb-0"><i class="fas fa-check-circle me-2"></i>Pembayaran terkonfirmasi.</div>
                        <?php else: ?>
                            <div class="alert alert-warning py-2 mb-0"><i class="fas fa-hourglass-half me-2"></i>Menunggu pembayaran...</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Order Status -->
            <div class="card">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0"><i class="fas fa-truck me-2"></i>Status Pesanan</h5>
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

<style>
.timeline {
    position: relative;
}

.timeline-item {
    display: flex;
    align-items: center;
    margin-bottom: 15px;
    color: #6c757d;
}

.timeline-item.active {
    color: #198754;
    font-weight: bold;
}

.timeline-item.completed {
    color: #198754;
}

.timeline-item i {
    margin-right: 10px;
    width: 20px;
}

/* Product Image Styling */
.product-image-container {
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border-radius: 8px;
    border: 2px solid #dee2e6;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    position: relative;
    transition: all 0.3s ease;
}

.product-image-container:hover {
    transform: scale(1.05);
    border-color: #007bff;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.product-image {
    transition: all 0.3s ease;
}

.product-image.placeholder-image {
    opacity: 0.8;
    filter: grayscale(20%);
}

/* Image overlay for missing images */
.image-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(248, 249, 250, 0.95);
    border-radius: 6px;
    backdrop-filter: blur(5px);
}

.image-overlay i {
    font-size: 20px;
    color: #6c757d;
    opacity: 0.7;
}

/* Responsive improvements */
@media (max-width: 768px) {
    .product-image-container {
        width: 60px !important;
        height: 60px !important;
    }
    
    .image-overlay i {
        font-size: 16px;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
<script>
// Countdown expiry
function startCountdown(expStr){
    const el = document.getElementById('countdown');
    if(!el) return;
    const end = new Date(expStr.replace(' ', 'T'));
    function tick(){
        const now = new Date();
        const diff = end - now;
        if(diff <= 0){ el.textContent = 'QR kadaluarsa'; return; }
        const hrs = Math.floor(diff/3600000);
        const mins = Math.floor((diff%3600000)/60000);
        const secs = Math.floor((diff%60000)/1000);
        el.textContent = `${hrs}j ${mins}m ${secs}d`;
        requestAnimationFrame(()=>setTimeout(tick, 500));
    }
    tick();
}

// Poll payment status every 5s if unpaid and method QRIS
(function(){
    const method = '<?php echo strtoupper($order['payment_method']); ?>';
    const payStatus = '<?php echo $order['payment_status'] ?? 'UNPAID'; ?>';
    const orderId = <?php echo (int)$order['id']; ?>;
    const expEl = document.getElementById('expires-at');
    if(expEl){ startCountdown(expEl.dataset.exp); }
    if(method === 'QRIS' && payStatus !== 'PAID'){
        const area = document.getElementById('payment-status-area');
        const interval = setInterval(async()=>{
            try{
                const res = await fetch('get_payment_status.php?id='+orderId);
                const data = await res.json();
                if(data.success){
                    if(data.payment_status === 'PAID'){
                        area.innerHTML = '<div class="alert alert-success py-2 mb-0"><i class="fas fa-check-circle me-2"></i>Pembayaran terkonfirmasi.</div>';
                        clearInterval(interval);
                        // Optional: auto refresh to reflect status timeline
                        setTimeout(()=>location.reload(), 1000);
                    } else if (data.payment_status === 'EXPIRED'){
                        area.innerHTML = '<div class="alert alert-danger py-2 mb-0"><i class="fas fa-times-circle me-2"></i>QR kadaluarsa. Silakan buat pesanan baru.</div>';
                        clearInterval(interval);
                    }
                }
            }catch(e){ /* ignore */ }
        }, 5000);
    }
})();
</script>