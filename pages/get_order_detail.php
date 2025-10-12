<?php
session_start();
include '../config/database.php';

// Check if user is logged in and is a customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
    echo '<div class="alert alert-danger">Akses ditolak. Silakan login terlebih dahulu.</div>';
    exit;
}

// Get order ID from URL
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$order_id) {
    echo '<div class="alert alert-danger">ID pesanan tidak valid.</div>';
    exit;
}

try {
    // Get order details
    $stmt = $pdo->prepare("
        SELECT o.*, u.full_name, u.email, u.phone 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        WHERE o.id = ? AND o.user_id = ?
    ");
    $stmt->execute([$order_id, $_SESSION['user_id']]);
    $order = $stmt->fetch();
    
    if (!$order) {
        echo '<div class="alert alert-danger">Pesanan tidak ditemukan atau Anda tidak memiliki akses ke pesanan ini.</div>';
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
    
    // Function to get correct image URL
    function getOrderItemImageUrl($image, $product_name = '') {
        if (empty($image)) {
            return 'https://via.placeholder.com/60x60/f8f9fa/6c757d?text=' . urlencode(substr($product_name ?: 'No Image', 0, 8));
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
        return 'https://via.placeholder.com/60x60/f8f9fa/6c757d?text=' . urlencode(substr($product_name ?: 'No Image', 0, 8));
    }
    
} catch(PDOException $e) {
    echo '<div class="alert alert-danger">Terjadi kesalahan saat memuat detail pesanan.</div>';
    exit;
}
?>

<div class="row">
    <!-- Order Information -->
    <div class="col-md-6">
        <h6 class="text-primary mb-3"><i class="fas fa-info-circle me-2"></i>Informasi Pesanan</h6>
        <table class="table table-sm table-borderless">
            <tr>
                <td><strong>Order ID:</strong></td>
                <td>#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></td>
            </tr>
            <tr>
                <td><strong>Tanggal:</strong></td>
                <td><?php echo date('d/m/Y H:i', strtotime($order['order_date'])); ?></td>
            </tr>
            <tr>
                <td><strong>Status:</strong></td>
                <td>
                    <span class="badge bg-<?php 
                        switch($order['status']) {
                            case 'pending': echo 'warning'; break;
                            case 'processing': echo 'info'; break;
                            case 'shipped': echo 'primary'; break;
                            case 'delivered': echo 'success'; break;
                            case 'cancelled': echo 'danger'; break;
                            default: echo 'secondary';
                        }
                    ?>">
                        <?php echo ucfirst($order['status']); ?>
                    </span>
                </td>
            </tr>
            <tr>
                <td><strong>Pembayaran:</strong></td>
                <td><?php echo htmlspecialchars($order['payment_method']); ?></td>
            </tr>
            <tr>
                <td><strong>Total:</strong></td>
                <td><strong class="text-success">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></strong></td>
            </tr>
        </table>
    </div>
    
    <!-- Shipping Information -->
    <div class="col-md-6">
        <h6 class="text-info mb-3"><i class="fas fa-shipping-fast me-2"></i>Informasi Pengiriman</h6>
        <table class="table table-sm table-borderless">
            <tr>
                <td><strong>Nama:</strong></td>
                <td><?php echo htmlspecialchars($order['full_name']); ?></td>
            </tr>
            <tr>
                <td><strong>Email:</strong></td>
                <td><?php echo htmlspecialchars($order['email']); ?></td>
            </tr>
            <tr>
                <td><strong>Telepon:</strong></td>
                <td><?php echo htmlspecialchars($order['phone']); ?></td>
            </tr>
            <tr>
                <td><strong>Alamat:</strong></td>
                <td><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></td>
            </tr>
        </table>
    </div>
</div>

<!-- Order Items -->
<div class="mt-4">
    <h6 class="text-success mb-3"><i class="fas fa-shopping-bag me-2"></i>Item Pesanan</h6>
    <div class="table-responsive">
        <table class="table table-sm">
            <thead class="table-light">
                <tr>
                    <th width="60">Gambar</th>
                    <th>Produk</th>
                    <th class="text-center" width="80">Qty</th>
                    <th class="text-end" width="100">Harga</th>
                    <th class="text-end" width="120">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($order_items as $item): ?>
                <tr>
                    <td>
                        <div class="product-image-container" style="width: 50px; height: 50px;">
                            <img src="<?php echo htmlspecialchars(getOrderItemImageUrl($item['image'], $item['product_name'])); ?>" 
                                 alt="<?php echo htmlspecialchars($item['product_name']); ?>" 
                                 class="rounded" 
                                 style="width: 100%; height: 100%; object-fit: cover;"
                                 loading="lazy"
                                 onerror="this.onerror=null; this.src='https://via.placeholder.com/50x50/f8f9fa/6c757d?text=<?php echo urlencode(substr($item['product_name'], 0, 8)); ?>';">
                        </div>
                    </td>
                    <td>
                        <strong><?php echo htmlspecialchars($item['product_name']); ?></strong>
                    </td>
                    <td class="text-center"><?php echo $item['quantity']; ?></td>
                    <td class="text-end">Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></td>
                    <td class="text-end"><strong>Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></strong></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="table-active">
                    <th colspan="4" class="text-end">Total:</th>
                    <th class="text-end text-success">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<!-- Order Status Timeline -->
<?php if (in_array($order['status'], ['processing', 'shipped', 'delivered'])): ?>
<div class="mt-4">
    <h6 class="text-secondary mb-3"><i class="fas fa-truck me-2"></i>Status Pengiriman</h6>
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
<?php endif; ?>

<style>
.timeline {
    position: relative;
}

.timeline-item {
    display: flex;
    align-items: center;
    margin-bottom: 10px;
    color: #6c757d;
    font-size: 0.9rem;
}

.timeline-item.active {
    color: #198754;
    font-weight: bold;
}

.timeline-item.completed {
    color: #198754;
}

.timeline-item i {
    margin-right: 8px;
    width: 16px;
}

.product-image-container {
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border-radius: 6px;
    border: 1px solid #dee2e6;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
}
</style>
