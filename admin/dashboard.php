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

    // Total revenue
    $stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE status != 'cancelled'");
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

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <h1 class="h3 mb-4">
                <i class="fas fa-tachometer-alt me-2"></i>Dashboard Admin
                <span class="text-muted fs-6">- Selamat datang, <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Admin'); ?>!</span>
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
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-start border-primary border-4 shadow h-100 py-2">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col me-2">
                            <div class="text-xs fw-bold text-primary text-uppercase mb-1">Total Produk</div>
                            <div class="h5 mb-0 fw-bold text-dark"><?php echo number_format($total_products); ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-box fa-2x text-primary"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-light">
                    <a href="manage_products.php" class="text-primary text-decoration-none">
                        <small>Kelola Produk <i class="fas fa-arrow-right"></i></small>
                    </a>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-start border-success border-4 shadow h-100 py-2">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col me-2">
                            <div class="text-xs fw-bold text-success text-uppercase mb-1">Total Pelanggan</div>
                            <div class="h5 mb-0 fw-bold text-dark"><?php echo number_format($total_customers); ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-success"></i>
                        </div>
                    </div>
                </div>
    </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-start border-info border-4 shadow h-100 py-2">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col me-2">
                            <div class="text-xs fw-bold text-info text-uppercase mb-1">Total Pesanan</div>
                            <div class="h5 mb-0 fw-bold text-dark"><?php echo number_format($total_orders); ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-shopping-cart fa-2x text-info"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-light">
                    <a href="orders.php" class="text-info text-decoration-none">
                        <small>Kelola Pesanan <i class="fas fa-arrow-right"></i></small>
                    </a>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-start border-warning border-4 shadow h-100 py-2">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col me-2">
                            <div class="text-xs fw-bold text-warning text-uppercase mb-1">Total Pendapatan</div>
                            <div class="h5 mb-0 fw-bold text-dark">Rp <?php echo number_format($total_revenue, 0, ',', '.'); ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-money-bill-wave fa-2x text-warning"></i>
                        </div>
                    </div>
                </div>
                
        </div>
    </div>

    <div class="row">
        <!-- Recent Orders -->
        <div class="col-lg-7 mb-4">
            <div class="card shadow">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 fw-bold text-primary">
                        <i class="fas fa-list me-2"></i>Pesanan Terbaru
                    </h6>
                    <a href="orders.php" class="btn btn-sm btn-primary">Lihat Semua</a>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_orders)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-inbox fa-2x text-muted mb-2"></i>
                            <p class="text-muted">Belum ada pesanan</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Pelanggan</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Tanggal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_orders as $order): ?>
                                    <tr>
                                        <td><strong>#<?php echo $order['id']; ?></strong></td>
                                        <td><?php echo htmlspecialchars($order['full_name']); ?></td>
                                        <td><strong>Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></strong></td>
                                        <td>
                                            <?php
                                            $badge_class = '';
                                            switch($order['status']) {
                                                case 'pending': $badge_class = 'bg-warning text-dark'; break;
                                                case 'processing': $badge_class = 'bg-info'; break;
                                                case 'shipped': $badge_class = 'bg-primary'; break;
                                                case 'delivered': $badge_class = 'bg-success'; break;
                                                case 'cancelled': $badge_class = 'bg-danger'; break;
                                                default: $badge_class = 'bg-secondary';
                                            }
                                            ?>
                                            <span class="badge <?php echo $badge_class; ?>"><?php echo ucfirst($order['status']); ?></span>
                                        </td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($order['order_date'])); ?></td>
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
            <div class="card shadow">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 fw-bold text-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>Stok Menipis
                    </h6>
                    <a href="manage_products.php?status=low_stock" class="btn btn-sm btn-danger">Kelola Produk</a>
                </div>
                <div class="card-body">
                    <?php if (empty($low_stock_products)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                            <p class="text-success">Semua produk stok aman</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($low_stock_products as $product): ?>
                        <div class="d-flex align-items-center mb-3 p-2 rounded" style="background-color: #f8f9fa;">
                            <div class="me-3">
                                <div class="bg-danger text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px;">
                                    <?php echo $product['stock']; ?>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="mb-1"><?php echo htmlspecialchars($product['name']); ?></h6>
                                <small class="text-muted">
                                    Stok tersisa: <?php echo $product['stock']; ?> unit | 
                                    Harga: Rp <?php echo number_format($product['price'], 0, ',', '.'); ?>
                                </small>
                            </div>
                            <div>
                                <a href="edit_product.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit Produk">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </div>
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
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 fw-bold text-primary">
                        <i class="fas fa-chart-line me-2"></i>Statistik Penjualan 6 Bulan Terakhir
                    </h6>
                </div>
                <div class="card-body">
                    <canvas id="salesChart" height="100"></canvas>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
<script>
// Update server time every second
function updateServerTime() {
    const now = new Date();
    const timeString = now.toLocaleString('id-ID', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
    });
    document.getElementById('serverTime').textContent = timeString;
}

setInterval(updateServerTime, 1000);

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
            borderColor: 'rgb(75, 192, 192)',
            backgroundColor: 'rgba(75, 192, 192, 0.2)',
            tension: 0.1,
            yAxisID: 'y'
        }, {
            label: 'Jumlah Pesanan',
            data: [<?php foreach (array_reverse($monthly_stats) as $stat) echo $stat['total_orders'] . ','; ?>],
            borderColor: 'rgb(255, 99, 132)',
            backgroundColor: 'rgba(255, 99, 132, 0.2)',
            tension: 0.1,
            yAxisID: 'y1'
        }]
    },
    options: {
        responsive: true,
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
</script>

</body>
</html>