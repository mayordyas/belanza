<?php
session_start();
include '../config/database.php';
include '../config/ensure_notifications.php';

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
                    $note = trim($_POST['note'] ?? '');

                    $stmt = $pdo->prepare("UPDATE orders SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $stmt->execute([$new_status, $order_id]);

                    // Add status history if note provided
                    if (!empty($note)) {
                        $history_stmt = $pdo->prepare("INSERT INTO order_status_history (order_id, status, note, created_by, created_at) VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)");
                        $history_stmt->execute([$order_id, $new_status, $note, $_SESSION['user_id']]);
                    }

                    // Create notification for the customer
                    $user_stmt = $pdo->prepare("SELECT user_id FROM orders WHERE id = ?");
                    $user_stmt->execute([$order_id]);
                    $order_user_id = $user_stmt->fetchColumn();

                    if ($order_user_id) {
                        $title = 'Status Pesanan Diperbarui';
                        $message = 'Pesanan #' . $order_id . ' kini berstatus ' . ucfirst($new_status) . (empty($note) ? '' : ('. Catatan: ' . $note));
                        $link = '../pages/orders.php';
                        $notif_stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)");
                        $notif_stmt->execute([$order_user_id, $title, $message, $link]);
                    }

                    $success_message = "Status pesanan berhasil diupdate!";
                    break;

                case 'delete_order':
                    $order_id = $_POST['order_id'];
                    
                    // Check if order can be deleted (only pending orders)
                    $check_stmt = $pdo->prepare("SELECT status FROM orders WHERE id = ?");
                    $check_stmt->execute([$order_id]);
                    $order_status = $check_stmt->fetchColumn();
                    
                    if ($order_status !== 'pending') {
                        throw new Exception("Hanya pesanan dengan status pending yang dapat dihapus!");
                    }

                    // Delete order items first, then order
                    $pdo->beginTransaction();
                    
                    $delete_items = $pdo->prepare("DELETE FROM order_items WHERE order_id = ?");
                    $delete_items->execute([$order_id]);
                    
                    $delete_order = $pdo->prepare("DELETE FROM orders WHERE id = ?");
                    $delete_order->execute([$order_id]);
                    
                    $pdo->commit();
                    
                    $success_message = "Pesanan berhasil dihapus!";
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
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$date_filter = isset($_GET['date_filter']) ? $_GET['date_filter'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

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

// Date filter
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

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

// Get orders with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

try {
    // First, check what columns exist in orders table
    $columns_stmt = $pdo->query("DESCRIBE orders");
    $columns = $columns_stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Determine which date column to use
    $date_column = 'id'; // fallback to id for ordering
    $date_filter_column = 'id'; // fallback for date filtering
    
    if (in_array('created_at', $columns)) {
        $date_column = 'created_at';
        $date_filter_column = 'created_at';
    } elseif (in_array('order_date', $columns)) {
        $date_column = 'order_date';
        $date_filter_column = 'order_date';
    } elseif (in_array('date_created', $columns)) {
        $date_column = 'date_created';
        $date_filter_column = 'date_created';
    }

    // Update date filter conditions if date column exists
    if ($date_filter && $date_filter_column !== 'id') {
        // Remove existing date conditions first
        $where_conditions = array_filter($where_conditions, function($condition) {
            return !strpos($condition, 'DATE(') && !strpos($condition, 'DATE_SUB');
        });
        
        switch ($date_filter) {
            case 'today':
                $where_conditions[] = "DATE(o.$date_filter_column) = CURDATE()";
                break;
            case 'week':
                $where_conditions[] = "o.$date_filter_column >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                break;
            case 'month':
                $where_conditions[] = "o.$date_filter_column >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
                break;
        }
        
        // Rebuild where clause
        $where_clause = '';
        if (!empty($where_conditions)) {
            $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
        }
    }

    // Get total count
    $count_query = "SELECT COUNT(*) FROM orders o 
                    LEFT JOIN users u ON o.user_id = u.id 
                    $where_clause";
    $count_stmt = $pdo->prepare($count_query);
    $count_stmt->execute($params);
    $total_orders = $count_stmt->fetchColumn();
    $total_pages = ceil($total_orders / $limit);

    // Get orders
    $order_by = ($date_column !== 'id') ? "o.$date_column DESC" : "o.id DESC";
    $query = "SELECT o.*, u.full_name, u.email, u.phone 
              FROM orders o 
              LEFT JOIN users u ON o.user_id = u.id 
              $where_clause 
              ORDER BY $order_by 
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
        SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
        SUM(total_amount) as total_revenue
        FROM orders");
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    $error_message = "Gagal mengambil data pesanan: " . $e->getMessage();
    $orders = [];
    $total_pages = 0;
    $stats = ['total' => 0, 'pending' => 0, 'processing' => 0, 'shipped' => 0, 'delivered' => 0, 'cancelled' => 0, 'total_revenue' => 0];
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #858796;
            --success-color: #1cc88a;
            --info-color: #36b9cc;
            --warning-color: #f6c23e;
            --danger-color: #e74a3b;
            --light-bg: #f8f9fc;
        }

        body {
            background-color: var(--light-bg);
            font-family: 'Nunito', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        .card {
            border: none;
            border-radius: 0.35rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
        }

        .stats-card {
            transition: transform 0.2s ease-in-out;
        }

        .stats-card:hover {
            transform: translateY(-2px);
        }

        .table-hover tbody tr:hover {
            background-color: rgba(0, 0, 0, 0.025);
        }

        .badge {
            font-size: 0.75rem;
            font-weight: 700;
        }

        .btn-group .btn {
            border-radius: 0.25rem;
            margin-right: 2px;
        }

        .order-id {
            font-family: 'Courier New', monospace;
            font-weight: bold;
            color: var(--primary-color);
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary-color), #224abe);
            color: white;
        }

        .alert {
            border: none;
            border-radius: 0.5rem;
        }

        .page-header {
            background: white;
            border-radius: 0.5rem;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
        }

        .animate-fade-in {
            animation: fadeIn 0.3s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <div class="container-fluid mt-4">
        <!-- Page Header -->
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <h1 class="h3 mb-0">
                    <i class="fas fa-shopping-cart me-2 text-primary"></i>Kelola Pesanan
                    <a href="dashboard.php" class="btn btn-secondary btn-sm ms-2">
                        <i class="fas fa-arrow-left me-1"></i>Kembali ke Dashboard
                    </a>
                </h1>
                <div>
                    <button class="btn btn-success me-2" onclick="exportOrders()">
                        <i class="fas fa-download me-2"></i>Export Data
                    </button>
                    <button class="btn btn-primary" onclick="location.reload()">
                        <i class="fas fa-sync-alt me-2"></i>Refresh
                    </button>
                </div>
            </div>
        </div>

        <!-- Messages -->
        <?php if ($success_message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-xl-2 col-md-4 mb-3">
                <div class="card border-start border-primary border-4 shadow h-100 py-2 stats-card">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col me-2">
                                <div class="text-xs fw-bold text-primary text-uppercase mb-1">Total</div>
                                <div class="h6 mb-0 fw-bold text-dark"><?php echo $stats['total']; ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-shopping-cart text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 mb-3">
                <div class="card border-start border-warning border-4 shadow h-100 py-2 stats-card">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col me-2">
                                <div class="text-xs fw-bold text-warning text-uppercase mb-1">Pending</div>
                                <div class="h6 mb-0 fw-bold text-dark"><?php echo $stats['pending']; ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-clock text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 mb-3">
                <div class="card border-start border-info border-4 shadow h-100 py-2 stats-card">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col me-2">
                                <div class="text-xs fw-bold text-info text-uppercase mb-1">Processing</div>
                                <div class="h6 mb-0 fw-bold text-dark"><?php echo $stats['processing']; ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-cog text-info"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 mb-3">
                <div class="card border-start border-primary border-4 shadow h-100 py-2 stats-card">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col me-2">
                                <div class="text-xs fw-bold text-primary text-uppercase mb-1">Shipped</div>
                                <div class="h6 mb-0 fw-bold text-dark"><?php echo $stats['shipped']; ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-shipping-fast text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 mb-3">
                <div class="card border-start border-success border-4 shadow h-100 py-2 stats-card">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col me-2">
                                <div class="text-xs fw-bold text-success text-uppercase mb-1">Delivered</div>
                                <div class="h6 mb-0 fw-bold text-dark"><?php echo $stats['delivered']; ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-check-circle text-success"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 mb-3">
                <div class="card border-start border-danger border-4 shadow h-100 py-2 stats-card">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col me-2">
                                <div class="text-xs fw-bold text-danger text-uppercase mb-1">Cancelled</div>
                                <div class="h6 mb-0 fw-bold text-dark"><?php echo $stats['cancelled']; ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-times-circle text-danger"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 fw-bold text-primary">
                    <i class="fas fa-filter me-2"></i>Filter Pesanan
                </h6>
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label for="search" class="form-label">Cari Pesanan</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                            <input type="text" name="search" class="form-control" 
                                   placeholder="ID Pesanan atau Nama Pelanggan" 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="status" class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="">Semua Status</option>
                            <option value="pending" <?php echo ($status_filter === 'pending') ? 'selected' : ''; ?>>Pending</option>
                            <option value="processing" <?php echo ($status_filter === 'processing') ? 'selected' : ''; ?>>Processing</option>
                            <option value="shipped" <?php echo ($status_filter === 'shipped') ? 'selected' : ''; ?>>Shipped</option>
                            <option value="delivered" <?php echo ($status_filter === 'delivered') ? 'selected' : ''; ?>>Delivered</option>
                            <option value="cancelled" <?php echo ($status_filter === 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="date_filter" class="form-label">Rentang Tanggal</label>
                        <select name="date_filter" class="form-select">
                            <option value="">Semua Tanggal</option>
                            <option value="today" <?php echo ($date_filter === 'today') ? 'selected' : ''; ?>>Hari Ini</option>
                            <option value="week" <?php echo ($date_filter === 'week') ? 'selected' : ''; ?>>7 Hari Terakhir</option>
                            <option value="month" <?php echo ($date_filter === 'month') ? 'selected' : ''; ?>>30 Hari Terakhir</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <div class="d-grid gap-2 w-100">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search me-1"></i>Filter
                            </button>
                            <a href="orders.php" class="btn btn-secondary">
                                <i class="fas fa-undo me-1"></i>Reset
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Orders Table -->
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 fw-bold text-primary">
                    <i class="fas fa-list me-2"></i>Daftar Pesanan
                    <?php if ($total_orders > 0): ?>
                        <small class="text-muted">(<?php echo $total_orders; ?> pesanan ditemukan)</small>
                    <?php endif; ?>
                </h6>
            </div>
            <div class="card-body">
                <?php if (empty($orders)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                        <p class="text-muted">Tidak ada pesanan ditemukan</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead class="table-dark">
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
                                <?php foreach ($orders as $order): ?>
                                <tr class="animate-fade-in">
                                    <td><strong class="order-id">#<?php echo $order['id']; ?></strong></td>
                                    <td><?php echo htmlspecialchars($order['full_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($order['email'] ?? 'N/A'); ?></td>
                                    <td><strong><?php echo 'Rp ' . number_format($order['total_amount'], 0, ',', '.'); ?></strong></td>
                                    <td>
                                        <?php
                                        $badges = [
                                            'pending' => 'bg-warning text-dark',
                                            'processing' => 'bg-info',
                                            'shipped' => 'bg-primary',
                                            'delivered' => 'bg-success',
                                            'cancelled' => 'bg-danger'
                                        ];
                                        $badge_class = $badges[$order['status']] ?? 'bg-secondary';
                                        ?>
                                        <span class="badge <?php echo $badge_class; ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php 
                                        // Try different possible date column names
                                        $date_display = 'N/A';
                                        if (isset($order['created_at'])) {
                                            $date_display = date('d/m/Y H:i', strtotime($order['created_at']));
                                        } elseif (isset($order['order_date'])) {
                                            $date_display = date('d/m/Y H:i', strtotime($order['order_date']));
                                        } elseif (isset($order['date_created'])) {
                                            $date_display = date('d/m/Y H:i', strtotime($order['date_created']));
                                        }
                                        echo $date_display;
                                        ?>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <button type="button" class="btn btn-sm btn-outline-success" 
                                                    onclick="updateOrderStatus(<?php echo $order['id']; ?>, '<?php echo $order['status']; ?>')" title="Update Status">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <?php if ($order['status'] === 'pending'): ?>
                                            <button type="button" class="btn btn-sm btn-outline-danger" 
                                                    onclick="deleteOrder(<?php echo $order['id']; ?>)" title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                    <nav aria-label="Order pagination">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo ($page - 1); ?>&status=<?php echo $status_filter; ?>&date_filter=<?php echo $date_filter; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
                                </li>
                            <?php endif; ?>

                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                <li class="page-item <?php echo ($i === $page) ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&date_filter=<?php echo $date_filter; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>

                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo ($page + 1); ?>&status=<?php echo $status_filter; ?>&date_filter=<?php echo $date_filter; ?>&search=<?php echo urlencode($search); ?>">Next</a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Order Details Modal -->
    <div class="modal fade" id="orderDetailsModal" tabindex="-1" aria-labelledby="orderDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="orderDetailsModalLabel">
                        <i class="fas fa-shopping-cart me-2"></i>Detail Pesanan
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="orderDetailsContent">
                    <!-- Order details will be populated here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Update Status Modal -->
    <div class="modal fade" id="updateStatusModal" tabindex="-1" aria-labelledby="updateStatusModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="updateStatusModalLabel">
                        <i class="fas fa-edit me-2"></i>Update Status Pesanan
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" id="updateStatusForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="order_id" id="updateOrderId">
                        <div class="mb-3">
                            <label for="updateStatus" class="form-label">Status Baru</label>
                            <select class="form-select" name="status" id="updateStatus" required>
                                <option value="pending">Pending</option>
                                <option value="processing">Processing</option>
                                <option value="shipped">Shipped</option>
                                <option value="delivered">Delivered</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="statusNote" class="form-label">Catatan (Opsional)</label>
                            <textarea class="form-control" name="note" id="statusNote" rows="3" placeholder="Tambahkan catatan untuk perubahan status..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Status
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Hidden forms for actions -->
    <form method="POST" id="deleteOrderForm" style="display: none;">
        <input type="hidden" name="action" value="delete_order">
        <input type="hidden" name="order_id" id="delete_order_id">
    </form>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // View order details
        function viewOrderDetails(orderId) {
            // In a real implementation, this would fetch data via AJAX
            fetch(`get_order_details.php?id=${orderId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const order = data.order;
                        const items = data.items;
                        
                        const modalContent = document.getElementById('orderDetailsContent');
                        modalContent.innerHTML = `
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="text-primary mb-3">Informasi Pesanan</h6>
                                    <table class="table table-sm table-borderless">
                                        <tr>
                                            <td><span class="badge bg-${getStatusBadgeClass(order.status)}">${order.status}</span></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Total:</strong></td>
                                            <td><strong>Rp ${parseInt(order.total_amount).toLocaleString('id-ID')}</strong></td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="text-primary mb-3">Informasi Pelanggan</h6>
                                    <table class="table table-sm table-borderless">
                                        <tr>
                                            <td><strong>Nama:</strong></td>
                                            <td>${order.customer_name || 'N/A'}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Email:</strong></td>
                                            <td>${order.customer_email || 'N/A'}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Telepon:</strong></td>
                                            <td>${order.customer_phone || 'N/A'}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Alamat:</strong></td>
                                            <td>${order.shipping_address || 'N/A'}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                            <hr>
                            <h6 class="text-primary mb-3">Item Pesanan</h6>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Produk</th>
                                            <th>Harga</th>
                                            <th>Qty</th>
                                            <th>Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        ${items.map(item => `
                                            <tr>
                                                <td>${item.product_name}</td>
                                                <td>Rp ${parseInt(item.price).toLocaleString('id-ID')}</td>
                                                <td>${item.quantity}</td>
                                                <td>Rp ${parseInt(item.price * item.quantity).toLocaleString('id-ID')}</td>
                                            </tr>
                                        `).join('')}
                                    </tbody>
                                </table>
                            </div>
                        `;
                        
                        new bootstrap.Modal(document.getElementById('orderDetailsModal')).show();
                    } else {
                        alert('Gagal mengambil detail pesanan');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    // Fallback content
                    const modalContent = document.getElementById('orderDetailsContent');
                    modalContent.innerHTML = `
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Detail pesanan dengan ID #${orderId} akan ditampilkan di sini.
                            <br><small>Untuk implementasi lengkap, diperlukan endpoint get_order_details.php</small>
                        </div>
                    `;
                    new bootstrap.Modal(document.getElementById('orderDetailsModal')).show();
                });
        }

        // Get status badge class
        function getStatusBadgeClass(status) {
            const classes = {
                'pending': 'warning',
                'processing': 'info',
                'shipped': 'primary',
                'delivered': 'success',
                'cancelled': 'danger'
            };
            return classes[status] || 'secondary';
        }

        // Update order status
        function updateOrderStatus(orderId, currentStatus) {
            document.getElementById('updateOrderId').value = orderId;
            document.getElementById('updateStatus').value = currentStatus;
            document.getElementById('statusNote').value = '';

            new bootstrap.Modal(document.getElementById('updateStatusModal')).show();
        }

        // Delete order
        function deleteOrder(orderId) {
            if (confirm('Apakah Anda yakin ingin menghapus pesanan ini?\n\nHanya pesanan dengan status pending yang dapat dihapus!')) {
                document.getElementById('delete_order_id').value = orderId;
                document.getElementById('deleteOrderForm').submit();
            }
        }

        // Export orders
        function exportOrders() {
            // In real implementation, this would generate and download CSV/Excel
            alert('Fitur export akan mengunduh data pesanan dalam format CSV/Excel');
        }

        // Auto-hide alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(function(alert) {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                });
            }, 5000);
        });

        // Form validation
        document.getElementById('updateStatusForm').addEventListener('submit', function(e) {
            const status = document.getElementById('updateStatus').value;
            if (!status) {
                e.preventDefault();
                alert('Status harus dipilih!');
                return false;
            }
        });
    </script>
</body>
</html><strong>ID Pesanan:</strong></td>
                                            <td>#${order.id}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Tanggal:</strong></td>
                                            <td>${new Date(order.created_at).toLocaleString('id-ID')}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Status:</strong></td>
                                            <td>