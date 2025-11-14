<?php
session_start();
include '../config/database.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$page_title = 'Kelola Pesanan - Toko Online';
$success_message = '';
$error_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        try {
            switch ($_POST['action']) {
                case 'update_status':
                    $order_id = $_POST['order_id'];
                    $new_status = $_POST['status'];
                    
                    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
                    $stmt->execute([$new_status, $order_id]);
                    
                    $success_message = "Status pesanan #$order_id berhasil diupdate menjadi " . ucfirst($new_status);
                    break;
                    
                case 'delete_order':
                    $order_id = $_POST['order_id'];
                    
                    $check_stmt = $pdo->prepare("SELECT status FROM orders WHERE id = ?");
                    $check_stmt->execute([$order_id]);
                    $order_status = $check_stmt->fetchColumn();
                    
                    if ($order_status !== 'pending') {
                        throw new Exception("Hanya pesanan dengan status pending yang dapat dihapus!");
                    }
                    
                    $pdo->beginTransaction();
                    $delete_items = $pdo->prepare("DELETE FROM order_items WHERE order_id = ?");
                    $delete_items->execute([$order_id]);
                    $delete_order = $pdo->prepare("DELETE FROM orders WHERE id = ?");
                    $delete_order->execute([$order_id]);
                    $pdo->commit();
                    
                    $success_message = "Pesanan berhasil dihapus!";
                    break;
                    
                case 'clear_all_orders':
                    $pdo->beginTransaction();
                    
                    // Delete all order items first (foreign key constraint)
                    $pdo->exec("DELETE FROM order_items");
                    
                    // Then delete all orders
                    $pdo->exec("DELETE FROM orders");
                    
                    $pdo->commit();
                    
                    $success_message = "Semua pesanan berhasil dihapus!";
                    break;
            }
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollback();
            }
            $error_message = $e->getMessage();
        }
    }
}

// Get filter parameters
$status_filter = $_GET['status'] ?? '';
$date_filter = $_GET['date_filter'] ?? '';
$search = trim($_GET['search'] ?? '');
$page = (int)($_GET['page'] ?? 1);
$limit = 10;
$offset = ($page - 1) * $limit;

// Build query
$where_conditions = [];
$params = [];

if ($status_filter) {
    $where_conditions[] = "o.status = ?";
    $params[] = $status_filter;
}

if ($search) {
    $where_conditions[] = "(o.id LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if ($date_filter) {
    switch ($date_filter) {
        case 'today':
            $where_conditions[] = "DATE(o.order_date) = CURDATE()";
            break;
        case 'week':
            $where_conditions[] = "o.order_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            break;
        case 'month':
            $where_conditions[] = "o.order_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            break;
    }
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

try {
    // Get total count
    $count_query = "SELECT COUNT(*) FROM orders o LEFT JOIN users u ON o.user_id = u.id $where_clause";
    $count_stmt = $pdo->prepare($count_query);
    $count_stmt->execute($params);
    $total_orders = $count_stmt->fetchColumn();
    $total_pages = ceil($total_orders / $limit);

    // Get orders
    $query = "SELECT o.id, o.user_id, o.total_amount, o.status, o.order_date, 
                     o.shipping_address, o.payment_method,
                     u.full_name, u.email, u.phone 
              FROM orders o 
              LEFT JOIN users u ON o.user_id = u.id 
              $where_clause 
              ORDER BY o.order_date DESC 
              LIMIT $limit OFFSET $offset";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get statistics
    $stats_stmt = $pdo->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing,
        SUM(CASE WHEN status = 'shipped' THEN 1 ELSE 0 END) as shipped,
        SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered,
        SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
        FROM orders");
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error_message = "Gagal mengambil data: " . $e->getMessage();
    $orders = [];
    $total_pages = 0;
    $stats = ['total' => 0, 'pending' => 0, 'processing' => 0, 'shipped' => 0, 'delivered' => 0, 'cancelled' => 0];
}

include '../includes/header.php';
include '../includes/navbar.php';
?>
<style>
body { background: #f0f2f5; }
.container-fluid { max-width: 1400px; margin: 0 auto; padding: 30px 20px; }
.page-header { background: white; border-radius: 12px; padding: 25px; margin-bottom: 25px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
.page-title { color: #2563EB; font-weight: 700; margin: 0; }
.stat-card { background: white; border-radius: 10px; padding: 20px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.08); transition: transform 0.2s; }
.stat-card:hover { transform: translateY(-3px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
.stat-value { font-size: 2rem; font-weight: 700; color: #2563EB; }
.stat-label { font-size: 0.85rem; color: #666; text-transform: uppercase; font-weight: 600; margin-top: 8px; }
.card { background: white; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); border: none; margin-bottom: 25px; }
.card-header { background: #f8f9fa; border-bottom: 2px solid #e9ecef; padding: 18px 25px; font-weight: 600; color: #2563EB; border-radius: 12px 12px 0 0 !important; }
.table { margin: 0; }
.table thead th { background: #f8f9fa; color: #2563EB; font-weight: 600; border-bottom: 2px solid #dee2e6; padding: 15px; }
.table tbody tr:hover { background: rgba(37,99,235,0.05); }
.table tbody td { padding: 15px; vertical-align: middle; }
.badge { padding: 8px 14px; border-radius: 8px; font-weight: 700; font-size: 0.85rem; color: #000 !important; }
.badge.bg-warning { background: #FFC107 !important; color: #000 !important; }
.badge.bg-info { background: #17A2B8 !important; color: #000 !important; }
.badge.bg-primary { background: #3B82F6 !important; color: #000 !important; }
.badge.bg-success { background: #28A745 !important; color: #000 !important; }
.badge.bg-danger { background: #FF6B6B !important; color: #000 !important; }
.btn-primary { background: #2563EB; border: none; border-radius: 8px; padding: 10px 20px; font-weight: 600; }
.btn-primary:hover { background: #1d4ed8; }
.form-select, .form-control { border-radius: 8px; border: 1px solid #d1d5db; }
.alert { border-radius: 10px; border: none; }
.modal-header { background: #2563EB; color: white; border-radius: 12px 12px 0 0; }
.modal-content { border-radius: 12px; }
</style>

<div class="container-fluid">
    <div class="page-header">
        <h1 class="page-title"><i class="fas fa-shopping-cart me-2"></i>Kelola Pesanan</h1>
    </div>
    
    <?php if ($success_message): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success_message) ?></div>
    <?php endif; ?>
    <?php if ($error_message): ?>
    <div class="alert alert-danger"><i class="fas fa-times-circle me-2"></i><?= htmlspecialchars($error_message) ?></div>
    <?php endif; ?>
    
    <div class="row mb-4">
        <?php 
        $stat_labels = [
            'total' => 'Total',
            'pending' => 'Menunggu',
            'processing' => 'Diproses',
            'shipped' => 'Dikirim',
            'delivered' => 'Selesai',
            'cancelled' => 'Dibatalkan'
        ];
        foreach ($stat_labels as $key => $label): 
        ?>
        <div class="col-md-2">
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats[$key]; ?></div>
                <div class="stat-label"><?php echo $label; ?></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <div class="card">
        <div class="card-header"><i class="fas fa-filter me-2"></i>Filter & Pencarian</div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="Cari ID, Nama, Email..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="pending" <?php echo ($status_filter === 'pending') ? 'selected' : ''; ?>>Menunggu</option>
                        <option value="processing" <?php echo ($status_filter === 'processing') ? 'selected' : ''; ?>>Diproses</option>
                        <option value="shipped" <?php echo ($status_filter === 'shipped') ? 'selected' : ''; ?>>Dikirim</option>
                        <option value="delivered" <?php echo ($status_filter === 'delivered') ? 'selected' : ''; ?>>Selesai</option>
                        <option value="cancelled" <?php echo ($status_filter === 'cancelled') ? 'selected' : ''; ?>>Dibatalkan</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="date_filter" class="form-select">
                        <option value="">Semua Tanggal</option>
                        <option value="today" <?= ($date_filter === 'today') ? 'selected' : '' ?>>Hari Ini</option>
                        <option value="week" <?= ($date_filter === 'week') ? 'selected' : '' ?>>7 Hari Terakhir</option>
                        <option value="month" <?= ($date_filter === 'month') ? 'selected' : '' ?>>30 Hari Terakhir</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search me-2"></i>Filter</button>
                </div>
            </form>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="fas fa-list me-2"></i>Daftar Pesanan (<?= $total_orders ?> pesanan)</span>
            <?php if ($total_orders > 0): ?>
            <button class="btn btn-danger btn-sm" onclick="clearAllOrders()" title="Hapus Semua Pesanan">
                <i class="fas fa-trash-alt me-1"></i>Hapus Semua Pesanan
            </button>
            <?php endif; ?>
        </div>
        <div class="card-body p-0">
            <?php if (empty($orders)): ?>
            <div class="text-center py-5"><i class="fas fa-inbox fa-3x text-muted mb-3"></i><p class="text-muted">Tidak ada pesanan</p></div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Pelanggan</th>
                            <th>Email</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        foreach ($orders as $order): 
                            $order_id = $order['id'];
                            $full_name = htmlspecialchars($order['full_name'] ?? 'N/A');
                            $email = htmlspecialchars($order['email'] ?? 'N/A');
                            $total = number_format($order['total_amount'], 0, ',', '.');
                            $date = date('d/m/Y H:i', strtotime($order['order_date']));
                            
                            // Status dengan default
                            $status = 'pending';
                            if (isset($order['status']) && !empty($order['status'])) {
                                $status = strtolower(trim($order['status']));
                            }
                            
                            // Status dalam bahasa Indonesia dengan icon
                            $status_config = [
                                'pending' => ['text' => 'MENUNGGU', 'icon' => 'clock', 'bg' => '#17A2B8', 'color' => '#fff'],
                                'processing' => ['text' => 'DIPROSES', 'icon' => 'cog', 'bg' => '#FFC107', 'color' => '#000'],
                                'shipped' => ['text' => 'DIKIRIM', 'icon' => 'truck', 'bg' => '#3B82F6', 'color' => '#fff'],
                                'delivered' => ['text' => 'SELESAI', 'icon' => 'check-circle', 'bg' => '#28A745', 'color' => '#fff'],
                                'cancelled' => ['text' => 'DIBATALKAN', 'icon' => 'times-circle', 'bg' => '#DC3545', 'color' => '#fff']
                            ];
                            
                            $status_info = $status_config[$status] ?? ['text' => 'MENUNGGU', 'icon' => 'clock', 'bg' => '#6C757D', 'color' => '#fff'];
                        ?>
                        <tr>
                            <td><strong>#<?php echo $order_id; ?></strong></td>
                            <td><?php echo $full_name; ?></td>
                            <td><?php echo $email; ?></td>
                            <td><strong>Rp <?php echo $total; ?></strong></td>
                            <td>
                                <span style="background:<?php echo $status_info['bg']; ?>;color:<?php echo $status_info['color']; ?>;padding:6px 14px;border-radius:20px;font-weight:600;font-size:0.75rem;display:inline-flex;align-items:center;gap:6px;text-transform:uppercase;letter-spacing:0.5px;">
                                    <i class="fas fa-<?php echo $status_info['icon']; ?>"></i>
                                    <?php echo $status_info['text']; ?>
                                </span>
                            </td>
                            <td><?php echo $date; ?></td>
                            <td>
                                <button class="btn btn-sm btn-outline-info me-1" onclick="viewOrderDetails(<?php echo $order_id; ?>)" title="Lihat Detail">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-primary me-1" onclick="updateStatus(<?php echo $order_id; ?>, '<?php echo $status; ?>')" title="Update Status">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php if ($status === 'pending'): ?>
                                <button class="btn btn-sm btn-outline-danger" onclick="deleteOrder(<?php echo $order_id; ?>)" title="Hapus Pesanan">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($total_pages > 1): ?>
            <nav class="p-3">
                <ul class="pagination justify-content-center mb-0">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?= ($i === $page) ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>&status=<?= $status_filter ?>&date_filter=<?= $date_filter ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                    </li>
                    <?php endfor; ?>
                </ul>
            </nav>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="modal fade" id="statusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Update Status Pesanan</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="order_id" id="orderId">
                <div class="modal-body">
                    <label class="form-label">Status Baru</label>
                    <select class="form-select" name="status" id="statusSelect" required>
                        <option value="pending">Menunggu</option>
                        <option value="processing">Diproses</option>
                        <option value="shipped">Dikirim</option>
                        <option value="delivered">Selesai</option>
                        <option value="cancelled">Dibatalkan</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Order Details Modal -->
<div class="modal fade" id="orderDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-receipt me-2"></i>Detail Pesanan <span id="orderNumber"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="orderDetailsContent">
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2">Memuat detail pesanan...</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<form method="POST" id="deleteForm" style="display:none;">
    <input type="hidden" name="action" value="delete_order">
    <input type="hidden" name="order_id" id="deleteOrderId">
</form>

<script>
function updateStatus(id, currentStatus) {
    document.getElementById('orderId').value = id;
    document.getElementById('statusSelect').value = currentStatus;
    new bootstrap.Modal(document.getElementById('statusModal')).show();
}

function deleteOrder(id) {
    if (confirm('Yakin ingin menghapus pesanan #' + id + '?')) {
        document.getElementById('deleteOrderId').value = id;
        document.getElementById('deleteForm').submit();
    }
}

function clearAllOrders() {
    if (confirm('PERINGATAN: Anda akan menghapus SEMUA pesanan!\n\nTindakan ini tidak dapat dibatalkan.\n\nApakah Anda yakin ingin melanjutkan?')) {
        if (confirm('Konfirmasi sekali lagi: Hapus SEMUA pesanan?')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = '<input type="hidden" name="action" value="clear_all_orders">';
            document.body.appendChild(form);
            form.submit();
        }
    }
}

function viewOrderDetails(orderId) {
    // Set order number in modal title
    document.getElementById('orderNumber').textContent = '#' + orderId;
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('orderDetailsModal'));
    modal.show();
    
    // Load order details
    fetch('get_order_details.php?id=' + orderId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayOrderDetails(data);
            } else {
                let debugInfo = '';
                if (data.debug) {
                    debugInfo = '<br><small><strong>Debug Info:</strong> ' + JSON.stringify(data.debug) + '</small>';
                }
                document.getElementById('orderDetailsContent').innerHTML = 
                    '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i>' + data.message + debugInfo + '</div>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('orderDetailsContent').innerHTML = 
                '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i>Terjadi kesalahan saat memuat data<br><small><strong>Error:</strong> ' + error.message + '</small></div>';
        });
}

function displayOrderDetails(data) {
    const order = data.order;
    const customer = data.customer;
    const items = data.items;
    
    // Format tanggal
    const orderDate = new Date(order.order_date).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
    
    // Status mapping
    const statusMap = {
        'pending': { text: 'Menunggu', class: 'bg-info', icon: 'clock' },
        'processing': { text: 'Diproses', class: 'bg-warning', icon: 'cog' },
        'shipped': { text: 'Dikirim', class: 'bg-primary', icon: 'truck' },
        'delivered': { text: 'Selesai', class: 'bg-success', icon: 'check-circle' },
        'cancelled': { text: 'Dibatalkan', class: 'bg-danger', icon: 'times-circle' }
    };
    
    const statusInfo = statusMap[order.status] || statusMap['pending'];
    
    let html = `
        <div class="row">
            <div class="col-md-6">
                <div class="card mb-3">
                    <div class="card-header bg-primary text-white">
                        <h6 class="mb-0"><i class="fas fa-user me-2"></i>Informasi Pelanggan</h6>
                    </div>
                    <div class="card-body">
                        <p><strong>Nama:</strong> ${customer.full_name}</p>
                        <p><strong>Email:</strong> ${customer.email}</p>
                        <p><strong>Telepon:</strong> ${customer.phone}</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card mb-3">
                    <div class="card-header bg-success text-white">
                        <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Informasi Pesanan</h6>
                    </div>
                    <div class="card-body">
                        <p><strong>Tanggal:</strong> ${orderDate}</p>
                        <p><strong>Status:</strong> 
                            <span class="badge ${statusInfo.class}">
                                <i class="fas fa-${statusInfo.icon} me-1"></i>${statusInfo.text}
                            </span>
                        </p>
                        <p><strong>Pembayaran:</strong> ${order.payment_method}</p>
                        <p><strong>Total:</strong> <span class="text-success fw-bold">Rp ${parseInt(order.total_amount).toLocaleString('id-ID')}</span></p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card mb-3">
            <div class="card-header bg-warning text-dark">
                <h6 class="mb-0"><i class="fas fa-map-marker-alt me-2"></i>Alamat Pengiriman</h6>
            </div>
            <div class="card-body">
                <p class="mb-0">${order.shipping_address.replace(/\n/g, '<br>')}</p>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header bg-info text-white">
                <h6 class="mb-0"><i class="fas fa-shopping-bag me-2"></i>Produk yang Dipesan (${items.length} item)</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Produk</th>
                                <th>Ukuran</th>
                                <th>Jumlah</th>
                                <th>Harga</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>`;
    
    items.forEach(item => {
        const imageUrl = item.image ? 
            (item.image.startsWith('http') ? item.image : '../uploads/products/' + item.image) : 
            'https://via.placeholder.com/50x50/f8f9fa/6c757d?text=IMG';
            
        html += `
            <tr>
                <td>
                    <div class="d-flex align-items-center">
                        <img src="${imageUrl}" alt="${item.product_name}" 
                             style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px; margin-right: 10px;"
                             onerror="this.src='https://via.placeholder.com/50x50/f8f9fa/6c757d?text=IMG'">
                        <div>
                            <div class="fw-bold">${item.product_name}</div>
                        </div>
                    </div>
                </td>
                <td>
                    ${item.size ? `<span class="badge bg-secondary"><i class="fas fa-tshirt me-1"></i>${item.size}</span>` : '<span class="text-muted">-</span>'}
                </td>
                <td>${item.quantity}</td>
                <td>Rp ${parseInt(item.price).toLocaleString('id-ID')}</td>
                <td><strong>Rp ${parseInt(item.subtotal).toLocaleString('id-ID')}</strong></td>
            </tr>`;
    });
    
    html += `
                        </tbody>
                    </table>
                </div>
            </div>
        </div>`;
    
    document.getElementById('orderDetailsContent').innerHTML = html;
}

setTimeout(() => {
    document.querySelectorAll('.alert').forEach(a => a.remove());
}, 5000);
</script>

<?php include '../includes/footer.php'; ?>
