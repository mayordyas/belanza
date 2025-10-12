<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and is a customer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle order cancellation
if (isset($_POST['cancel_order'])) {
    $order_id = $_POST['order_id'];
    
    // Verify order belongs to user and can be cancelled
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

// Get user's orders with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Filter by status if provided
$status_filter = isset($_GET['status']) && !empty($_GET['status']) ? $_GET['status'] : '';

$where_clause = "WHERE o.user_id = ?";
$params = [$user_id];

if ($status_filter) {
    $where_clause .= " AND o.status = ?";
    $params[] = $status_filter;
}

// Get total count for pagination
$count_query = "SELECT COUNT(*) FROM orders o $where_clause";
$stmt = $pdo->prepare($count_query);
$stmt->execute($params);
$total_orders = $stmt->fetchColumn();
$total_pages = ceil($total_orders / $per_page);

// Get orders with order items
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

// Get order status counts for filter buttons
$status_counts = [];
$status_query = "SELECT status, COUNT(*) as count FROM orders WHERE user_id = ? GROUP BY status";
$stmt = $pdo->prepare($status_query);
$stmt->execute([$user_id]);
while ($row = $stmt->fetch()) {
    $status_counts[$row['status']] = $row['count'];
}

// Status labels and colors
$status_labels = [
    'pending' => ['label' => 'Menunggu Konfirmasi', 'class' => 'warning'],
    'processing' => ['label' => 'Diproses', 'class' => 'info'],
    'shipped' => ['label' => 'Dikirim', 'class' => 'primary'],
    'delivered' => ['label' => 'Selesai', 'class' => 'success'],
    'cancelled' => ['label' => 'Dibatalkan', 'class' => 'danger']
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya - Toko Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .order-card {
            transition: all 0.3s ease;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .order-card:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        .order-header {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 10px 10px 0 0;
            padding: 15px 20px;
            border-bottom: 1px solid #dee2e6;
        }
        .order-body {
            padding: 20px;
        }
        .status-badge {
            font-size: 0.8rem;
            padding: 5px 10px;
            border-radius: 15px;
        }
        .filter-pills .nav-link {
            border-radius: 20px;
            margin: 0 5px;
            transition: all 0.3s ease;
        }
        .filter-pills .nav-link.active {
            background-color: #0d6efd;
            color: white;
        }
        .order-timeline {
            position: relative;
            padding-left: 30px;
        }
        .order-timeline::before {
            content: '';
            position: absolute;
            left: 10px;
            top: 0;
            height: 100%;
            width: 2px;
            background: #dee2e6;
        }
        .timeline-item {
            position: relative;
            margin-bottom: 15px;
        }
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -35px;
            top: 5px;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #6c757d;
        }
        .timeline-item.active::before {
            background: #0d6efd;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }
    </style>
</head>
<body class="bg-light">
    <?php include '../includes/navbar.php'; ?>

    <div class="container my-4">
        <!-- Page Header -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="mb-1"><i class="fas fa-shopping-bag me-2 text-primary"></i>Pesanan Saya</h2>
                        <p class="text-muted mb-0">Kelola dan pantau status pesanan Anda</p>
                    </div>
                    <div class="text-end">
                        <small class="text-muted">Total Pesanan: <strong><?= $total_orders ?></strong></small>
                    </div>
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
                <ul class="nav nav-pills filter-pills justify-content-start">
                    <li class="nav-item">
                        <a class="nav-link <?= empty($status_filter) ? 'active' : '' ?>" href="orders.php">
                            <i class="fas fa-list me-1"></i>Semua
                            <span class="badge bg-light text-dark ms-1"><?= $total_orders ?></span>
                        </a>
                    </li>
                    <?php foreach ($status_labels as $status => $info): ?>
                        <?php if (isset($status_counts[$status]) && $status_counts[$status] > 0): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $status_filter === $status ? 'active' : '' ?>" 
                               href="orders.php?status=<?= $status ?>">
                                <?= $info['label'] ?>
                                <span class="badge bg-light text-dark ms-1"><?= $status_counts[$status] ?></span>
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
                                    <small class="text-muted">
                                        <i class="fas fa-calendar me-1"></i>
                                        <?= date('d M Y, H:i', strtotime($order['order_date'])) ?>
                                    </small>
                                </div>
                                <div class="col-md-3">
                                    <small class="text-muted d-block">Total</small>
                                    <strong class="text-primary">Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></strong>
                                </div>
                                <div class="col-md-3">
                                    <small class="text-muted d-block"><?= $order['item_count'] ?> Item</small>
                                    <small><?= strlen($order['product_names']) > 50 ? substr($order['product_names'], 0, 50) . '...' : $order['product_names'] ?></small>
                                </div>
                                <div class="col-md-3 text-end">
                                    <span class="badge bg-<?= $status_labels[$order['status']]['class'] ?> status-badge">
                                        <?= $status_labels[$order['status']]['label'] ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="order-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <small class="text-muted d-block mb-1">Alamat Pengiriman:</small>
                                    <p class="mb-0 small"><?= htmlspecialchars($order['shipping_address']) ?></p>
                                </div>
                                <div class="col-md-3">
                                    <small class="text-muted d-block mb-1">Metode Pembayaran:</small>
                                    <p class="mb-0 small">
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
                                    <i class="fas fa-chevron-left"></i> Sebelumnya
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
                                    Selanjutnya <i class="fas fa-chevron-right"></i>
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
            
            // Show loading
            content.innerHTML = `
                <div class="text-center py-3">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            `;
            
            modal.show();
            
            // Fetch order details via AJAX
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
            const modal = new bootstrap.Modal(document.getElementById('cancelOrderModal'));
            modal.show();
        }

        function reorderItems(orderId) {
            if (confirm('Tambahkan semua item dari pesanan ini ke keranjang?')) {
                fetch('reorder.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'order_id=' + orderId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        // Update cart counter if function exists
                        if (typeof refreshNavbarCart === 'function') {
                            refreshNavbarCart();
                        }
                    } else {
                        alert(data.message);
                    }
                })
                .catch(error => {
                    alert('Terjadi kesalahan. Silakan coba lagi.');
                });
            }
        }

        // Auto refresh every 30 seconds for pending orders
        <?php if (in_array('pending', array_column($orders, 'status')) || in_array('processing', array_column($orders, 'status'))): ?>
        setInterval(function() {
            // Only refresh if no modal is open
            if (!document.querySelector('.modal.show')) {
                location.reload();
            }
        }, 30000);
        <?php endif; ?>
    </script>
</body>
</html>