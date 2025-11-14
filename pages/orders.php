<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if (isset($_POST['cancel_order'])) {
    $order_id = $_POST['order_id'];
    
    $stmt = $pdo->prepare("SELECT status FROM orders WHERE id = ? AND user_id = ?");
    $stmt->execute([$order_id, $user_id]);
    $order = $stmt->fetch();
    
    if ($order && $order['status'] === 'pending') {
        $stmt = $pdo->prepare("UPDATE orders SET status = 'cancelled', updated_at = NOW() WHERE id = ? AND user_id = ?");
        $stmt->execute([$order_id, $user_id]);
        $_SESSION['success'] = "Pesanan berhasil dibatalkan.";
    } else {
        $_SESSION['error'] = "Pesanan tidak dapat dibatalkan.";
    }
    
    header("Location: orders.php");
    exit();
}

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

$status_filter = isset($_GET['status']) && !empty($_GET['status']) ? $_GET['status'] : '';

$where_clause = "WHERE o.user_id = ?";
$params = [$user_id];

if ($status_filter) {
    $where_clause .= " AND o.status = ?";
    $params[] = $status_filter;
}

$count_query = "SELECT COUNT(*) FROM orders o $where_clause";
$stmt = $pdo->prepare($count_query);
$stmt->execute($params);
$total_orders = $stmt->fetchColumn();
$total_pages = ceil($total_orders / $per_page);

$query = "
    SELECT o.*, 
           COUNT(oi.id) as item_count,
           GROUP_CONCAT(p.name SEPARATOR ', ') as product_names
    FROM orders o 
    LEFT JOIN order_items oi ON o.id = oi.order_id 
    LEFT JOIN products p ON oi.product_id = p.id 
    $where_clause
    GROUP BY o.id 
    ORDER BY o.order_date DESC 
    LIMIT $per_page OFFSET $offset
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$status_counts = [];
$status_query = "SELECT status, COUNT(*) as count FROM orders WHERE user_id = ? GROUP BY status";
$stmt = $pdo->prepare($status_query);
$stmt->execute([$user_id]);
while ($row = $stmt->fetch()) {
    $status_counts[$row['status']] = $row['count'];
}

$status_labels = [
    'pending' => ['label' => 'Menunggu Konfirmasi', 'class' => 'warning'],
    'processing' => ['label' => 'Diproses', 'class' => 'info'],
    'shipped' => ['label' => 'Dikirim', 'class' => 'primary'],
    'delivered' => ['label' => 'Selesai', 'class' => 'success'],
    'cancelled' => ['label' => 'Dibatalkan', 'class' => 'danger']
];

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

.page-header {
    background: #FFFFFF;
    border-bottom: 2px solid rgba(59, 130, 246, 0.3);
    padding: 30px 0;
    margin-bottom: 30px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.page-header h2 {
    color: #2563EB;
    font-weight: 700;
}

.page-header p {
    color: #6c757d;
}

.filter-pills .nav-link {
    color: #6c757d;
    border-radius: 20px;
    margin: 5px;
    background: #FFFFFF;
    border: 1px solid #DEE2E6;
    font-weight: 600;
    transition: all 0.3s ease;
}

.filter-pills .nav-link:hover {
    border-color: #3B82F6;
    color: #3B82F6;
}

.filter-pills .nav-link.active {
    background: #3B82F6;
    color: #FFFFFF;
    border-color: #3B82F6;
}

.order-card {
    background: #FFFFFF;
    border: 1px solid #DEE2E6;
    border-radius: 12px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
    overflow: hidden;
}

.order-card:hover {
    box-shadow: 0 8px 24px rgba(59, 130, 246, 0.2);
    border-color: #3B82F6;
    transform: translateY(-4px);
}

.order-header {
    background: #F8F9FA;
    border-bottom: 1px solid #DEE2E6;
    padding: 20px;
}

.order-header h6 {
    color: #212529;
    font-weight: 700;
    margin: 0;
}

.order-header small {
    color: #6c757d;
}

.order-body {
    padding: 20px;
}

.order-body small {
    color: #6c757d;
    display: block;
    margin-bottom: 3px;
}

.order-body p {
    color: #212529;
    margin: 0;
    font-size: 0.95rem;
}

.badge {
    border-radius: 6px;
    font-weight: 600;
    font-size: 0.8rem;
    padding: 6px 12px;
}

.badge.bg-warning {
    background: #FF9500 !important;
}

.badge.bg-info {
    background: #0dcaf0 !important;
}

.badge.bg-primary {
    background: #3B82F6 !important;
}

.badge.bg-success {
    background: #28A745 !important;
}

.badge.bg-danger {
    background: #FF6B6B !important;
}

.btn-group-sm .btn {
    border-radius: 6px;
    font-weight: 600;
}

.btn-outline-primary {
    color: #3B82F6;
    border-color: #3B82F6;
}

.btn-outline-primary:hover {
    background: #3B82F6;
    color: #FFFFFF;
}

.btn-outline-danger {
    color: #FF6B6B;
    border-color: #FF6B6B;
}

.btn-outline-danger:hover {
    background: #FF6B6B;
    color: #FFFFFF;
}

.btn-outline-success {
    color: #28A745;
    border-color: #28A745;
}

.btn-outline-success:hover {
    background: #28A745;
    color: #FFFFFF;
}

.btn-primary {
    background: #3B82F6;
    border: none;
    font-weight: 600;
}

.btn-primary:hover {
    background: #2563EB;
}

.empty-state {
    text-align: center;
    padding: 80px 20px;
    background: #FFFFFF;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.empty-state i {
    font-size: 4rem;
    color: #DEE2E6;
    margin-bottom: 20px;
}

.empty-state h4 {
    color: #212529;
    font-weight: 700;
    margin-bottom: 10px;
}

.empty-state p {
    color: #6c757d;
    margin-bottom: 20px;
}

.alert {
    background: #FFFFFF;
    border: 1px solid #DEE2E6;
    border-radius: 8px;
    color: #212529;
}

.alert-success {
    background: #D4EDDA;
    border-color: #28A745;
    color: #155724;
}

.alert-danger {
    background: #F8D7DA;
    border-color: #FF6B6B;
    color: #721C24;
}

.pagination .page-link {
    color: #3B82F6;
    border-color: #DEE2E6;
    background: #FFFFFF;
}

.pagination .page-link:hover {
    color: #2563EB;
    background: #F8F9FA;
}

.pagination .page-item.active .page-link {
    background: #3B82F6;
    border-color: #3B82F6;
}

.modal-content {
    background: #FFFFFF;
    border: 1px solid #DEE2E6;
    border-radius: 12px;
}

.modal-header {
    background: #F8F9FA;
    border-bottom: 1px solid #DEE2E6;
}

.modal-title {
    color: #212529;
    font-weight: 700;
}

@media (max-width: 768px) {
    .page-header {
        padding: 20px 0;
    }
    
    .order-card {
        margin-bottom: 15px;
    }
    
    .order-header, .order-body {
        padding: 15px;
    }
}
</style>

<div class="container my-4">
    <!-- Page Header -->
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h2 class="mb-1">
                    <i class="fas fa-shopping-bag me-2" style="color: #3B82F6;"></i>Pesanan Saya
                </h2>
                <p class="mb-0">Kelola dan pantau status pesanan Anda</p>
            </div>
            <div class="col-md-4 text-md-end">
                <small class="text-muted">Total Pesanan: <strong><?= $total_orders ?></strong></small>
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

    <?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?= $_SESSION['error'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['error']); endif; ?>

    <!-- Filter Pills -->
    <div class="row mb-4">
        <div class="col-12">
            <ul class="nav nav-pills filter-pills">
                <li class="nav-item">
                    <a class="nav-link <?= empty($status_filter) ? 'active' : '' ?>" href="orders.php">
                        <i class="fas fa-list me-1"></i>Semua
                        <span class="badge bg-light text-dark ms-2"><?= $total_orders ?></span>
                    </a>
                </li>
                <?php foreach ($status_labels as $status => $info): ?>
                    <?php if (isset($status_counts[$status]) && $status_counts[$status] > 0): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $status_filter === $status ? 'active' : '' ?>" 
                           href="orders.php?status=<?= $status ?>">
                            <?= $info['label'] ?>
                            <span class="badge bg-light text-dark ms-2"><?= $status_counts[$status] ?></span>
                        </a>
                    </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>

    <!-- Orders List -->
    <div class="row">
        <div class="col-12">
            <?php if (empty($orders)): ?>
            <div class="empty-state">
                <i class="fas fa-shopping-bag"></i>
                <h4>Belum Ada Pesanan</h4>
                <p class="mb-3">Anda belum memiliki pesanan<?= $status_filter ? ' dengan status ' . $status_labels[$status_filter]['label'] : '' ?>.</p>
                <a href="products.php" class="btn btn-primary">
                    <i class="fas fa-shopping-cart me-2"></i>Mulai Belanja
                </a>
            </div>
            <?php else: ?>
                <?php foreach ($orders as $order): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div class="row align-items-center">
                            <div class="col-md-3">
                                <h6 class="mb-1">Pesanan #<?= $order['id'] ?></h6>
                                <small>
                                    <i class="fas fa-calendar me-1"></i>
                                    <?= date('d M Y, H:i', strtotime($order['order_date'])) ?>
                                </small>
                            </div>
                            <div class="col-md-2">
                                <small>Total</small>
                                <strong style="color: #3B82F6;">Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></strong>
                            </div>
                            <div class="col-md-3">
                                <small><?= $order['item_count'] ?> Item</small>
                                <small><?= strlen($order['product_names']) > 40 ? substr($order['product_names'], 0, 40) . '...' : $order['product_names'] ?></small>
                            </div>
                            <div class="col-md-2 text-end">
                                <span class="badge bg-<?= $status_labels[$order['status']]['class'] ?>">
                                    <?= $status_labels[$order['status']]['label'] ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="order-body">
                        <div class="row">
                            <div class="col-md-6">
                                <small>Alamat Pengiriman:</small>
                                <p><?= htmlspecialchars($order['shipping_address']) ?></p>
                            </div>
                            <div class="col-md-3">
                                <small>Metode Pembayaran:</small>
                                <p>
                                    <i class="fas fa-credit-card me-1"></i>
                                    <?= htmlspecialchars($order['payment_method']) ?>
                                </p>
                            </div>
                            <div class="col-md-3 text-end">
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-primary" 
                                            onclick="viewOrderDetail(<?= $order['id'] ?>)" 
                                            title="Lihat Detail">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    
                                    <?php if ($order['status'] === 'pending'): ?>
                                    <button type="button" class="btn btn-outline-danger" 
                                            onclick="cancelOrder(<?= $order['id'] ?>)" 
                                            title="Batalkan Pesanan">
                                        <i class="fas fa-times"></i>
                                    </button>
                                    <?php endif; ?>
                                    
                                    <?php if ($order['status'] === 'delivered'): ?>
                                    <button type="button" class="btn btn-outline-success" 
                                            onclick="reorderItems(<?= $order['id'] ?>)" 
                                            title="Pesan Lagi">
                                        <i class="fas fa-redo"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <nav aria-label="Page navigation" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="orders.php?page=<?= $page - 1 ?><?= $status_filter ? '&status=' . $status_filter : '' ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                        <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                            <a class="page-link" href="orders.php?page=<?= $i ?><?= $status_filter ? '&status=' . $status_filter : '' ?>">
                                <?= $i ?>
                            </a>
                        </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="orders.php?page=<?= $page + 1 ?><?= $status_filter ? '&status=' . $status_filter : '' ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Order Detail Modal -->
<div class="modal fade" id="orderDetailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Pesanan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="orderDetailContent">
                <div class="text-center py-3">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Cancel Order Modal -->
<div class="modal fade" id="cancelOrderModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Batalkan Pesanan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Apakah Anda yakin ingin membatalkan pesanan ini?</p>
                <small class="text-muted">Pesanan yang sudah dibatalkan tidak dapat dikembalikan.</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="order_id" id="cancelOrderId">
                    <button type="submit" name="cancel_order" class="btn btn-danger">
                        <i class="fas fa-times me-1"></i>Ya, Batalkan
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function viewOrderDetail(orderId) {
    const modal = new bootstrap.Modal(document.getElementById('orderDetailModal'));
    const content = document.getElementById('orderDetailContent');
    
    content.innerHTML = `
        <div class="text-center py-3">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>
    `;
    
    modal.show();
    
    fetch('get_order_detail.php?id=' + orderId)
        .then(response => response.text())
        .then(data => {
            content.innerHTML = data;
        })
        .catch(error => {
            content.innerHTML = `
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Gagal memuat detail pesanan. Silakan coba lagi.
                </div>
            `;
        });
}

function cancelOrder(orderId) {
    document.getElementById('cancelOrderId').value = orderId;
    new bootstrap.Modal(document.getElementById('cancelOrderModal')).show();
}

function reorderItems(orderId) {
    if (confirm('Tambahkan semua item dari pesanan ini ke keranjang?')) {
        fetch('reorder.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'order_id=' + orderId
        })
        .then(response => response.json())
        .then(data => {
            alert(data.message);
            if (data.success && typeof refreshNavbarCart === 'function') {
                refreshNavbarCart();
            }
        })
        .catch(() => alert('Terjadi kesalahan. Silakan coba lagi.'));
    }
}

<?php if (in_array('pending', array_column($orders, 'status')) || in_array('processing', array_column($orders, 'status'))): ?>
setInterval(() => {
    if (!document.querySelector('.modal.show')) {
        location.reload();
    }
}, 30000);
<?php endif; ?>
</script>

<?php include '../includes/footer.php'; ?>