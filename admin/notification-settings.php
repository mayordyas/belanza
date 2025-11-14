<?php
session_start();
include '../config/database.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$page_title = 'Pengaturan Notifikasi - Admin';

// Get current subscription status
$subscription_status = false;
try {
    $stmt = $pdo->prepare("SELECT * FROM push_subscriptions WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $subscription = $stmt->fetch();
    $subscription_status = !!$subscription;
} catch (Exception $e) {
    $subscription_status = false;
}

include '../includes/header.php';
include '../includes/navbar.php';
?>

<style>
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

.page-header h1 {
    color: #2563EB;
    font-weight: 700;
}

.card {
    background: #FFFFFF;
    border: 1px solid #DEE2E6;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    margin-bottom: 20px;
}

.card-header {
    border-bottom: 1px solid #DEE2E6;
    padding: 20px;
    background: #3B82F6 !important;
    color: #FFFFFF !important;
    border-radius: 12px 12px 0 0;
}

.card-body {
    padding: 25px;
}

.notification-status {
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.notification-status.enabled {
    background: #D4EDDA;
    border: 1px solid #C3E6CB;
    color: #155724;
}

.notification-status.disabled {
    background: #F8D7DA;
    border: 1px solid #F5C6CB;
    color: #721C24;
}

.btn-primary {
    background: #3B82F6;
    border: none;
    font-weight: 600;
    border-radius: 8px;
}

.btn-success {
    background: #28A745;
    border: none;
    font-weight: 600;
    border-radius: 8px;
}

.btn-danger {
    background: #DC3545;
    border: none;
    font-weight: 600;
    border-radius: 8px;
}

.feature-item {
    padding: 15px;
    border: 1px solid #DEE2E6;
    border-radius: 8px;
    margin-bottom: 15px;
    background: #F8F9FA;
}

.feature-item i {
    color: #3B82F6;
    margin-right: 10px;
}
</style>

<div class="container my-4">
    <br><br><br>
    
    <div class="page-header">
        <div class="container">
            <h1><i class="fas fa-bell me-3"></i>Pengaturan Notifikasi Push</h1>
            <p class="text-muted mb-0">Kelola notifikasi push untuk pesanan baru</p>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-cog me-2"></i>Status Notifikasi</h5>
                </div>
                <div class="card-body">
                    <div id="notification-status" class="notification-status <?php echo $subscription_status ? 'enabled' : 'disabled'; ?>">
                        <div class="d-flex align-items-center">
                            <i class="fas <?php echo $subscription_status ? 'fa-check-circle' : 'fa-times-circle'; ?> fa-2x me-3"></i>
                            <div>
                                <h6 class="mb-1">
                                    <?php echo $subscription_status ? 'Notifikasi Push Aktif' : 'Notifikasi Push Tidak Aktif'; ?>
                                </h6>
                                <small>
                                    <?php echo $subscription_status ? 'Anda akan menerima notifikasi ketika ada pesanan baru' : 'Aktifkan notifikasi untuk mendapatkan pemberitahuan pesanan baru'; ?>
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-3">
                        <button id="enable-notifications" class="btn btn-success" <?php echo $subscription_status ? 'style="display:none;"' : ''; ?>>
                            <i class="fas fa-bell me-2"></i>Aktifkan Notifikasi
                        </button>
                        
                        <button id="disable-notifications" class="btn btn-danger" <?php echo !$subscription_status ? 'style="display:none;"' : ''; ?>>
                            <i class="fas fa-bell-slash me-2"></i>Nonaktifkan Notifikasi
                        </button>
                        
                        <button id="test-notification" class="btn btn-primary" <?php echo !$subscription_status ? 'style="display:none;"' : ''; ?>>
                            <i class="fas fa-vial me-2"></i>Test Notifikasi
                        </button>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-info-circle me-2"></i>Informasi Notifikasi Push</h5>
                </div>
                <div class="card-body">
                    <p class="mb-3">Notifikasi push memungkinkan Anda menerima pemberitahuan real-time ketika ada aktivitas penting di toko online.</p>
                    
                    <div class="feature-item">
                        <i class="fas fa-shopping-cart"></i>
                        <strong>Pesanan Baru:</strong> Dapatkan notifikasi langsung ketika customer membuat pesanan baru
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-mobile-alt"></i>
                        <strong>Multi-Device:</strong> Notifikasi akan muncul di semua perangkat yang Anda gunakan untuk login
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-clock"></i>
                        <strong>Real-time:</strong> Pemberitahuan instan tanpa perlu refresh halaman
                    </div>
                    
                    <div class="feature-item">
                        <i class="fas fa-shield-alt"></i>
                        <strong>Aman:</strong> Hanya admin yang dapat menerima notifikasi pesanan
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-question-circle me-2"></i>Cara Kerja</h5>
                </div>
                <div class="card-body">
                    <ol class="ps-3">
                        <li class="mb-2">Klik tombol "Aktifkan Notifikasi"</li>
                        <li class="mb-2">Browser akan meminta izin untuk mengirim notifikasi</li>
                        <li class="mb-2">Pilih "Allow" atau "Izinkan"</li>
                        <li class="mb-2">Notifikasi akan aktif secara otomatis</li>
                        <li class="mb-2">Anda akan menerima notifikasi ketika ada pesanan baru</li>
                    </ol>
                    
                    <div class="alert alert-info mt-3">
                        <i class="fas fa-lightbulb me-2"></i>
                        <small><strong>Tips:</strong> Pastikan browser Anda mengizinkan notifikasi untuk mendapatkan pemberitahuan yang optimal.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const enableBtn = document.getElementById('enable-notifications');
    const disableBtn = document.getElementById('disable-notifications');
    const testBtn = document.getElementById('test-notification');
    const statusDiv = document.getElementById('notification-status');

    // Enable notifications
    enableBtn.addEventListener('click', async function() {
        this.disabled = true;
        this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Mengaktifkan...';

        try {
            const hasPermission = await pushManager.requestPermission();
            
            if (hasPermission) {
                const subscription = await pushManager.subscribe();
                
                if (subscription) {
                    // Update UI
                    updateNotificationStatus(true);
                    showAlert('success', 'Notifikasi push berhasil diaktifkan!');
                } else {
                    showAlert('error', 'Gagal mengaktifkan notifikasi push');
                }
            } else {
                showAlert('warning', 'Izin notifikasi ditolak. Silakan aktifkan melalui pengaturan browser.');
            }
        } catch (error) {
            console.error('Error enabling notifications:', error);
            showAlert('error', 'Terjadi kesalahan saat mengaktifkan notifikasi');
        }

        this.disabled = false;
        this.innerHTML = '<i class="fas fa-bell me-2"></i>Aktifkan Notifikasi';
    });

    // Disable notifications
    disableBtn.addEventListener('click', async function() {
        this.disabled = true;
        this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Menonaktifkan...';

        try {
            const success = await pushManager.unsubscribe();
            
            if (success) {
                updateNotificationStatus(false);
                showAlert('success', 'Notifikasi push berhasil dinonaktifkan');
            } else {
                showAlert('error', 'Gagal menonaktifkan notifikasi push');
            }
        } catch (error) {
            console.error('Error disabling notifications:', error);
            showAlert('error', 'Terjadi kesalahan saat menonaktifkan notifikasi');
        }

        this.disabled = false;
        this.innerHTML = '<i class="fas fa-bell-slash me-2"></i>Nonaktifkan Notifikasi';
    });

    // Test notification
    testBtn.addEventListener('click', async function() {
        this.disabled = true;
        this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Mengirim...';

        try {
            await pushManager.testNotification();
            showAlert('success', 'Test notifikasi berhasil dikirim!');
        } catch (error) {
            console.error('Error sending test notification:', error);
            showAlert('error', 'Gagal mengirim test notifikasi');
        }

        this.disabled = false;
        this.innerHTML = '<i class="fas fa-vial me-2"></i>Test Notifikasi';
    });

    function updateNotificationStatus(enabled) {
        if (enabled) {
            statusDiv.className = 'notification-status enabled';
            statusDiv.innerHTML = `
                <div class="d-flex align-items-center">
                    <i class="fas fa-check-circle fa-2x me-3"></i>
                    <div>
                        <h6 class="mb-1">Notifikasi Push Aktif</h6>
                        <small>Anda akan menerima notifikasi ketika ada pesanan baru</small>
                    </div>
                </div>
            `;
            enableBtn.style.display = 'none';
            disableBtn.style.display = 'inline-block';
            testBtn.style.display = 'inline-block';
        } else {
            statusDiv.className = 'notification-status disabled';
            statusDiv.innerHTML = `
                <div class="d-flex align-items-center">
                    <i class="fas fa-times-circle fa-2x me-3"></i>
                    <div>
                        <h6 class="mb-1">Notifikasi Push Tidak Aktif</h6>
                        <small>Aktifkan notifikasi untuk mendapatkan pemberitahuan pesanan baru</small>
                    </div>
                </div>
            `;
            enableBtn.style.display = 'inline-block';
            disableBtn.style.display = 'none';
            testBtn.style.display = 'none';
        }
    }

    function showAlert(type, message) {
        const alertClass = type === 'success' ? 'alert-success' : 
                          type === 'warning' ? 'alert-warning' : 'alert-danger';
        
        const alertHtml = `
            <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'warning' ? 'exclamation-triangle' : 'times-circle'} me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        
        const container = document.querySelector('.container');
        container.insertAdjacentHTML('afterbegin', alertHtml);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            const alert = container.querySelector('.alert');
            if (alert) {
                alert.remove();
            }
        }, 5000);
    }
});
</script>

<?php include '../includes/footer.php'; ?>
