<?php
session_start();
include '../config/database.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$page_title = 'Dashboard Admin - Toko Online';

// Get statistics
try {
    // Total products
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM products WHERE status = 'active'");
    $total_products = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Total users (customers)
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'customer' AND status = 'active'");
    $total_customers = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Total orders
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM orders");
    $total_orders = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Get revenue period filter
    $revenue_period = $_GET['period'] ?? 'all';
    
    // Build revenue query based on period
    $revenue_query = "SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE status != 'cancelled'";
    $period_label = "Total Pendapatan";
    
    switch($revenue_period) {
        case 'today':
            $revenue_query .= " AND DATE(order_date) = CURDATE()";
            $period_label = "Pendapatan Hari Ini";
            break;
        case 'week':
            $revenue_query .= " AND YEARWEEK(order_date, 1) = YEARWEEK(CURDATE(), 1)";
            $period_label = "Pendapatan Minggu Ini";
            break;
        case 'month':
            $revenue_query .= " AND YEAR(order_date) = YEAR(CURDATE()) AND MONTH(order_date) = MONTH(CURDATE())";
            $period_label = "Pendapatan Bulan Ini";
            break;
        case 'year':
            $revenue_query .= " AND YEAR(order_date) = YEAR(CURDATE())";
            $period_label = "Pendapatan Tahun Ini";
            break;
        default:
            $period_label = "Total Pendapatan";
            break;
    }
    
    $stmt = $pdo->query($revenue_query);
    $total_revenue = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Recent orders
    $stmt = $pdo->query("SELECT o.*, u.full_name 
                         FROM orders o 
                         JOIN users u ON o.user_id = u.id 
                         ORDER BY o.order_date DESC 
                         LIMIT 5");
    $recent_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Low stock products
    $stmt = $pdo->query("SELECT * FROM products WHERE stock < 10 AND status = 'active' ORDER BY stock ASC LIMIT 5");
    $low_stock_products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Monthly sales data for chart
    $stmt = $pdo->query("SELECT 
                            DATE_FORMAT(order_date, '%Y-%m') as month,
                            COUNT(*) as total_orders,
                            SUM(total_amount) as total_revenue
                         FROM orders 
                         WHERE order_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                         AND status != 'cancelled'
                         GROUP BY DATE_FORMAT(order_date, '%Y-%m')
                         ORDER BY month DESC");
    $monthly_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    $total_products = $total_customers = $total_orders = $total_revenue = 0;
    $recent_orders = $low_stock_products = $monthly_stats = [];
    $error_message = "Gagal mengambil data statistik: " . $e->getMessage();
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<style>
/* Page Background */
body {
    background: #E9ECEF;
    min-height: 100vh;
}

/* Page Title */
.page-title {
    color: #2563EB;
    font-weight: 700;
    margin-bottom: 30px;
}

.page-title .text-muted {
    color: #6c757d !important;
    font-size: 0.9rem;
}

/* Stat Card */
.stat-card {
    background: #FFFFFF;
    border: 1px solid rgba(59, 130, 246, 0.3);
    border-radius: 12px;
    padding: 25px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
    height: 100%;
}

.stat-card:hover {
    box-shadow: 0 8px 24px rgba(59, 130, 246, 0.2);
    border-color: #3B82F6;
    transform: translateY(-2px);
}

.stat-value {
    color: #2563EB;
    font-weight: 700;
    font-size: 1.8rem;
    margin-bottom: 8px;
}

.stat-label {
    color: #6c757d;
    font-size: 0.9rem;
    font-weight: 600;
    text-transform: uppercase;
    margin-bottom: 15px;
}

.stat-icon {
    color: #3B82F6;
    font-size: 2rem;
}

.stat-footer {
    padding-top: 15px;
    border-top: 1px solid #DEE2E6;
    margin-top: 15px;
}

.stat-footer a {
    color: #3B82F6;
    text-decoration: none;
    font-size: 0.85rem;
    font-weight: 600;
    transition: all 0.3s ease;
}

.stat-footer a:hover {
    color: #2563EB;
}

/* Data Card */
.data-card {
    background: #FFFFFF;
    border: 1px solid rgba(59, 130, 246, 0.3);
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    overflow: hidden;
    transition: all 0.3s ease;
}

.data-card:hover {
    box-shadow: 0 8px 24px rgba(59, 130, 246, 0.2);
    border-color: #3B82F6;
}

.data-card-header {
    background: #F8F9FA;
    border-bottom: 1px solid #DEE2E6;
    padding: 20px 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.data-card-title {
    color: #2563EB;
    font-weight: 700;
    margin: 0;
    font-size: 0.95rem;
}

.data-card-body {
    padding: 25px;
}

/* Table Styles */
.table {
    color: #212529;
    border-color: #DEE2E6;
}

.table thead {
    background-color: #F8F9FA;
    border-bottom: 2px solid #DEE2E6;
}

.table thead th {
    color: #2563EB;
    font-weight: 600;
    border-color: #DEE2E6;
    padding: 12px 15px;
    font-size: 0.85rem;
}

.table tbody td {
    padding: 12px 15px;
    vertical-align: middle;
    border-color: #DEE2E6;
}

.table tbody tr {
    transition: all 0.3s ease;
}

.table tbody tr:hover {
    background-color: rgba(59, 130, 246, 0.05);
}

/* Badge Styles */
.badge {
    padding: 6px 12px;
    border-radius: 6px;
    font-weight: 600;
    font-size: 0.75rem;
}

.badge.bg-warning {
    background-color: #FFC107 !important;
    color: #212529 !important;
}

.badge.bg-info {
    background-color: #17A2B8 !important;
    color: #FFFFFF !important;
}

.badge.bg-primary {
    background-color: #3B82F6 !important;
    color: #FFFFFF !important;
}

.badge.bg-success {
    background-color: #28A745 !important;
    color: #FFFFFF !important;
}

.badge.bg-danger {
    background-color: #FF6B6B !important;
    color: #FFFFFF !important;
}

/* Low Stock Item */
.low-stock-item {
    background-color: #F8F9FA;
    border: 1px solid #DEE2E6;
    border-radius: 8px;
    padding: 15px;
    margin-bottom: 12px;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 15px;
}

.low-stock-item:hover {
    background-color: #F0F4FF;
    border-color: #3B82F6;
}

.stock-badge {
    background: #FF6B6B;
    color: #FFFFFF;
    width: 40px;
    height: 40px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    flex-shrink: 0;
}

.stock-info h6 {
    color: #212529;
    font-weight: 600;
    margin-bottom: 4px;
    font-size: 0.9rem;
}

.stock-info small {
    color: #6c757d;
    font-size: 0.8rem;
}

.stock-info {
    flex-grow: 1;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 40px 20px;
}

.empty-state i {
    color: #DEE2E6;
    font-size: 3rem;
    margin-bottom: 15px;
}

.empty-state p {
    color: #6c757d;
    margin: 0;
}

/* Alert */
.alert {
    background: #FFFFFF;
    border: 1px solid rgba(59, 130, 246, 0.3);
    border-radius: 8px;
    margin-bottom: 25px;
}

.alert-danger {
    border-color: #FF6B6B;
    background-color: #FFF5F5;
}

.alert i {
    color: #3B82F6;
}

/* Button */
.btn-primary {
    background: #3B82F6;
    border: none;
    color: #FFFFFF;
    font-weight: 600;
    border-radius: 8px;
    transition: all 0.3s ease;
    font-size: 0.85rem;
}

.btn-primary:hover {
    background: #2563EB;
    color: #FFFFFF;
}

.btn-outline-primary {
    color: #3B82F6;
    border-color: #3B82F6;
    border-radius: 6px;
}

.btn-outline-primary:hover {
    background: #3B82F6;
    border-color: #3B82F6;
    color: #FFFFFF;
}

/* Revenue Filter Dropdown */
.dropdown-item.active {
    background-color: #3B82F6;
    color: #FFFFFF;
}

.dropdown-item.active i {
    color: #FFFFFF;
}

.dropdown-item:hover {
    background-color: #F0F4FF;
    color: #2563EB;
}

.dropdown-item i {
    color: #6c757d;
    width: 16px;
}

.stat-card .dropdown-toggle {
    border-color: #DEE2E6;
    color: #6c757d;
}

.stat-card .dropdown-toggle:hover {
    border-color: #3B82F6;
    color: #3B82F6;
}

/* Chart Container */
.chart-container {
    position: relative;
    height: 300px;
}

/* Responsive */
@media (max-width: 768px) {
    .stat-card {
        padding: 20px;
    }
    
    .stat-value {
        font-size: 1.5rem;
    }
    
    .data-card-header {
        flex-direction: column;
        gap: 10px;
        align-items: flex-start;
    }
    
    .table {
        font-size: 0.85rem;
    }
}
</style>

<div class="container-fluid mt-4 mb-5">
    <div class="row mb-4">
        <div class="col-12">
            <h1 class="page-title">
                <i class="fas fa-tachometer-alt me-2"></i>Dashboard Admin
                <span class="text-muted">Selamat datang, <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Admin'); ?>!</span>
            </h1>
        </div>
    </div>

    <!-- Error Message -->
    <?php if (isset($error_message)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Total Produk</div>
                        <div class="stat-value"><?php echo number_format($total_products); ?></div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-box"></i>
                    </div>
                </div>
                <div class="stat-footer">
                    <a href="manage_products.php">
                        <i class="fas fa-arrow-right me-1"></i>Kelola Produk
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Total Pelanggan</div>
                        <div class="stat-value"><?php echo number_format($total_customers); ?></div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Total Pesanan</div>
                        <div class="stat-value"><?php echo number_format($total_orders); ?></div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                </div>
                <div class="stat-footer">
                    <a href="orders.php">
                        <i class="fas fa-arrow-right me-1"></i>Kelola Pesanan
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="stat-label"><?php echo $period_label; ?></div>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" style="font-size: 0.7rem; padding: 2px 8px;">
                                    <i class="fas fa-filter me-1"></i>Filter
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item <?php echo $revenue_period == 'all' ? 'active' : ''; ?>" href="?period=all">
                                        <i class="fas fa-calendar me-2"></i>Semua Waktu
                                    </a></li>
                                    <li><a class="dropdown-item <?php echo $revenue_period == 'today' ? 'active' : ''; ?>" href="?period=today">
                                        <i class="fas fa-calendar-day me-2"></i>Hari Ini
                                    </a></li>
                                    <li><a class="dropdown-item <?php echo $revenue_period == 'week' ? 'active' : ''; ?>" href="?period=week">
                                        <i class="fas fa-calendar-week me-2"></i>Minggu Ini
                                    </a></li>
                                    <li><a class="dropdown-item <?php echo $revenue_period == 'month' ? 'active' : ''; ?>" href="?period=month">
                                        <i class="fas fa-calendar-alt me-2"></i>Bulan Ini
                                    </a></li>
                                    <li><a class="dropdown-item <?php echo $revenue_period == 'year' ? 'active' : ''; ?>" href="?period=year">
                                        <i class="fas fa-calendar me-2"></i>Tahun Ini
                                    </a></li>
                                </ul>
                            </div>
                        </div>
                        <div class="stat-value" style="font-size: 1.3rem;">Rp <?php echo number_format($total_revenue, 0, ',', '.'); ?></div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                </div>
                <?php if ($revenue_period != 'all'): ?>
                <div class="mt-2">
                    <small class="text-muted">
                        <i class="fas fa-info-circle me-1"></i>
                        Menampilkan pendapatan <?php 
                            echo $revenue_period == 'today' ? 'hari ini (' . date('d M Y') . ')' : 
                                ($revenue_period == 'week' ? 'minggu ini (Senin - Minggu)' : 
                                ($revenue_period == 'month' ? 'bulan ' . date('F Y') : 
                                ($revenue_period == 'year' ? 'tahun ' . date('Y') : '')));
                        ?>
                    </small>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Notification Widget -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="alert alert-info" id="notification-widget" style="display: none;">
                <div class="d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-bell fa-2x me-3"></i>
                        <div>
                            <h6 class="mb-1">Notifikasi Browser Tidak Aktif</h6>
                            <small>Aktifkan notifikasi untuk mendapatkan pemberitahuan pesanan baru secara real-time</small>
                        </div>
                    </div>
                    <div>
                        <button class="btn btn-primary btn-sm" onclick="enableNotificationsFromDashboard()">
                            <i class="fas fa-bell me-2"></i>Aktifkan Notifikasi
                        </button>
                        <button class="btn btn-outline-secondary btn-sm ms-2" onclick="hideNotificationWidget()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Orders & Low Stock -->
    <div class="row mb-4">
        <!-- Recent Orders -->
        <div class="col-lg-7 mb-4">
            <div class="data-card">
                <div class="data-card-header">
                    <h6 class="data-card-title">
                        <i class="fas fa-list me-2"></i>Pesanan Terbaru
                    </h6>
                    <a href="orders.php" class="btn btn-sm btn-primary">Lihat Semua</a>
                </div>
                <div class="data-card-body">
                    <?php if (empty($recent_orders)): ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>Belum ada pesanan</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table mb-0">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Pelanggan</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Tanggal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    foreach ($recent_orders as $order): 
                                        // Siapkan data terlebih dahulu
                                        $order_id = $order['id'];
                                        $full_name = htmlspecialchars($order['full_name']);
                                        $total_amount = number_format($order['total_amount'], 0, ',', '.');
                                        $order_date = date('d/m/Y H:i', strtotime($order['order_date']));
                                        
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
                                        <td><strong>Rp <?php echo $total_amount; ?></strong></td>
                                        <td>
                                            <span style="background:<?php echo $status_info['bg']; ?>;color:<?php echo $status_info['color']; ?>;padding:6px 14px;border-radius:20px;font-weight:600;font-size:0.75rem;display:inline-flex;align-items:center;gap:6px;text-transform:uppercase;letter-spacing:0.5px;">
                                                <i class="fas fa-<?php echo $status_info['icon']; ?>"></i>
                                                <?php echo $status_info['text']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo $order_date; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Low Stock Products -->
        <div class="col-lg-5 mb-4">
            <div class="data-card">
                <div class="data-card-header">
                    <h6 class="data-card-title">
                        <i class="fas fa-exclamation-triangle me-2"></i>Stok Menipis
                    </h6>
                    <a href="manage_products.php" class="btn btn-sm btn-primary">Kelola</a>
                </div>
                <div class="data-card-body">
                    <?php if (empty($low_stock_products)): ?>
                        <div class="empty-state">
                            <i class="fas fa-check-circle"></i>
                            <p class="text-success">Semua produk stok aman</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($low_stock_products as $product): ?>
                        <div class="low-stock-item">
                            <div class="stock-badge"><?php echo $product['stock']; ?></div>
                            <div class="stock-info">
                                <h6><?php echo htmlspecialchars($product['name']); ?></h6>
                                <small>Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></small>
                            </div>
                            <a href="edit_product.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-edit"></i>
                            </a>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Monthly Statistics Chart -->
    <?php if (!empty($monthly_stats)): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="data-card">
                <div class="data-card-header">
                    <h6 class="data-card-title">
                        <i class="fas fa-chart-line me-2"></i>Statistik Penjualan 6 Bulan Terakhir
                    </h6>
                </div>
                <div class="data-card-body">
                    <div class="chart-container">
                        <canvas id="salesChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
<script>
<?php if (!empty($monthly_stats)): ?>
// Sales Chart
const ctx = document.getElementById('salesChart').getContext('2d');
const salesChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: [
            <?php 
            foreach (array_reverse($monthly_stats) as $stat) {
                $date = DateTime::createFromFormat('Y-m', $stat['month']);
                echo "'" . $date->format('M Y') . "',";
            }
            ?>
        ],
        datasets: [{
            label: 'Pendapatan (Rp)',
            data: [<?php foreach (array_reverse($monthly_stats) as $stat) echo $stat['total_revenue'] . ','; ?>],
            borderColor: '#3B82F6',
            backgroundColor: 'rgba(59, 130, 246, 0.1)',
            tension: 0.4,
            fill: true,
            borderWidth: 2,
            yAxisID: 'y'
        }, {
            label: 'Jumlah Pesanan',
            data: [<?php foreach (array_reverse($monthly_stats) as $stat) echo $stat['total_orders'] . ','; ?>],
            borderColor: '#FF6B6B',
            backgroundColor: 'rgba(255, 107, 107, 0.1)',
            tension: 0.4,
            fill: true,
            borderWidth: 2,
            yAxisID: 'y1'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
            mode: 'index',
            intersect: false,
        },
        scales: {
            y: {
                type: 'linear',
                display: true,
                position: 'left',
                ticks: {
                    callback: function(value) {
                        return 'Rp ' + value.toLocaleString('id-ID');
                    }
                }
            },
            y1: {
                type: 'linear',
                display: true,
                position: 'right',
                grid: {
                    drawOnChartArea: false,
                },
            }
        },
        plugins: {
            tooltip: {
                callbacks: {
                    label: function(context) {
                        if (context.datasetIndex === 0) {
                            return 'Pendapatan: Rp ' + context.raw.toLocaleString('id-ID');
                        } else {
                            return 'Pesanan: ' + context.raw + ' order';
                        }
                    }
                }
            }
        }
    }
});
<?php endif; ?>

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

// Revenue filter loading animation
document.querySelectorAll('.dropdown-item[href*="period="]').forEach(function(item) {
    item.addEventListener('click', function(e) {
        // Show loading state
        const revenueCard = document.querySelector('.stat-value');
        if (revenueCard) {
            revenueCard.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
        }
        
        // Add loading class to card
        const statCard = this.closest('.stat-card');
        if (statCard) {
            statCard.style.opacity = '0.7';
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>