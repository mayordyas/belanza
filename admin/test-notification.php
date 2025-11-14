<?php
session_start();
include '../config/database.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$page_title = 'Test Push Notification - Admin';

// Handle test notification request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_test'])) {
    $test_title = $_POST['test_title'] ?? 'Test Notifikasi';
    $test_body = $_POST['test_body'] ?? 'Ini adalah test notifikasi dari admin';
    
    // Send test notification
    $notification_data = [
        'title' => $test_title,
        'body' => $test_body,
        'url' => '/belanza/admin/dashboard.php',
        'orderId' => 'TEST'
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'] . '/belanza/api/send-push-notification.php');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($notification_data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen(json_encode($notification_data))
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $test_result = json_decode($result, true);
    $success_message = $test_result['success'] ?? false;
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

.form-control {
    border-radius: 8px;
    border: 1px solid #DEE2E6;
}

.form-control:focus {
    border-color: #3B82F6;
    box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25);
}

.demo-notification {
    background: #F8F9FA;
    border: 2px dashed #DEE2E6;
    border-radius: 12px;
    padding: 20px;
    margin: 20px 0;
}

.notification-preview {
    background: #FFFFFF;
    border: 1px solid #DEE2E6;
    border-radius: 8px;
    padding: 15px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    max-width: 350px;
}

.notification-icon {
    width: 40px;
    height: 40px;
    background: #3B82F6;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.2rem;
}
</style>

<div class="container my-4">
    <br><br><br>
    
    <div class="page-header">
        <div class="container">
            <h1><i class="fas fa-vial me-3"></i>Test Push Notification</h1>
            <p class="text-muted mb-0">Test dan demo sistem push notification</p>
        </div>
    </div>

    <?php if (isset($success_message)): ?>
    <div class="alert alert-<?php echo $success_message ? 'success' : 'danger'; ?> alert-dismissible fade show">
        <i class="fas fa-<?php echo $success_message ? 'check-circle' : 'times-circle'; ?> me-2"></i>
        <?php echo $success_message ? 'Test notification berhasil dikirim!' : 'Gagal mengirim test notification'; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-paper-plane me-2"></i>Kirim Test Notification</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label for="test_title" class="form-label">Judul Notifikasi</label>
                            <input type="text" class="form-control" id="test_title" name="test_title" 
                                   value="<?php echo $_POST['test_title'] ?? 'Test Notifikasi Belanza'; ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="test_body" class="form-label">Isi Notifikasi</label>
                            <textarea class="form-control" id="test_body" name="test_body" rows="3" required><?php echo $_POST['test_body'] ?? 'Ini adalah test notifikasi dari sistem Belanza Store'; ?></textarea>
                        </div>
                        
                        <div class="d-flex gap-3">
                            <button type="submit" name="send_test" class="btn btn-primary">
                                <i class="fas fa-paper-plane me-2"></i>Kirim Test Notification
                            </button>
                            
                            <button type="button" class="btn btn-success" onclick="sendLocalTest()">
                                <i class="fas fa-desktop me-2"></i>Test Lokal (Browser)
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-info-circle me-2"></i>Cara Kerja Push Notification</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6><i class="fas fa-cog me-2 text-primary"></i>Sistem Backend</h6>
                            <ul class="list-unstyled ps-3">
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Service Worker terdaftar</li>
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Push API terintegrasi</li>
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Database subscription aktif</li>
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Auto-trigger saat order baru</li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h6><i class="fas fa-mobile-alt me-2 text-primary"></i>Pengalaman User</h6>
                            <ul class="list-unstyled ps-3">
                                <li class="mb-2"><i class="fas fa-bell text-warning me-2"></i>Minta permission sekali</li>
                                <li class="mb-2"><i class="fas fa-bolt text-info me-2"></i>Notifikasi real-time</li>
                                <li class="mb-2"><i class="fas fa-click text-primary me-2"></i>Klik untuk buka halaman</li>
                                <li class="mb-2"><i class="fas fa-shield-alt text-success me-2"></i>Hanya admin yang terima</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-eye me-2"></i>Preview Notifikasi</h5>
                </div>
                <div class="card-body">
                    <div class="demo-notification text-center">
                        <p class="text-muted mb-3">Contoh tampilan notifikasi:</p>
                        
                        <div class="notification-preview">
                            <div class="d-flex align-items-start">
                                <div class="notification-icon me-3">
                                    <i class="fas fa-shopping-cart"></i>
                                </div>
                                <div class="flex-grow-1 text-start">
                                    <div class="fw-bold" id="preview-title">Test Notifikasi Belanza</div>
                                    <div class="text-muted small" id="preview-body">Ini adalah test notifikasi dari sistem Belanza Store</div>
                                    <div class="text-muted small mt-1">
                                        <i class="fas fa-clock me-1"></i>Sekarang
                                    </div>
                                </div>
                                <div class="text-end">
                                    <button class="btn btn-sm btn-outline-primary">Lihat</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-lightbulb me-2"></i>
                        <small>Notifikasi akan muncul di pojok kanan bawah layar (Windows) atau banner atas (Mobile)</small>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-chart-line me-2"></i>Status Sistem</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span>Service Worker:</span>
                            <span class="badge bg-success" id="sw-status">Loading...</span>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span>Push Permission:</span>
                            <span class="badge bg-warning" id="permission-status">Loading...</span>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span>Subscription:</span>
                            <span class="badge bg-info" id="subscription-status">Loading...</span>
                        </div>
                    </div>
                    
                    <button class="btn btn-sm btn-outline-primary w-100" onclick="checkSystemStatus()">
                        <i class="fas fa-sync me-2"></i>Refresh Status
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update preview when form changes
    document.getElementById('test_title').addEventListener('input', updatePreview);
    document.getElementById('test_body').addEventListener('input', updatePreview);
    
    // Check system status
    setTimeout(checkSystemStatus, 1000);
});

function updatePreview() {
    const title = document.getElementById('test_title').value || 'Test Notifikasi Belanza';
    const body = document.getElementById('test_body').value || 'Ini adalah test notifikasi dari sistem Belanza Store';
    
    document.getElementById('preview-title').textContent = title;
    document.getElementById('preview-body').textContent = body;
}

async function sendLocalTest() {
    try {
        if (window.pushManager) {
            await pushManager.testNotification();
            showAlert('success', 'Test notifikasi lokal berhasil dikirim!');
        } else {
            showAlert('error', 'Push manager tidak tersedia');
        }
    } catch (error) {
        console.error('Error sending local test:', error);
        showAlert('error', 'Gagal mengirim test notifikasi lokal');
    }
}

async function checkSystemStatus() {
    try {
        // Check Service Worker
        if ('serviceWorker' in navigator) {
            const registration = await navigator.serviceWorker.getRegistration('/belanza/sw.js');
            document.getElementById('sw-status').textContent = registration ? 'Active' : 'Not Registered';
            document.getElementById('sw-status').className = `badge ${registration ? 'bg-success' : 'bg-danger'}`;
        } else {
            document.getElementById('sw-status').textContent = 'Not Supported';
            document.getElementById('sw-status').className = 'badge bg-danger';
        }
        
        // Check Permission
        const permission = Notification.permission;
        document.getElementById('permission-status').textContent = permission.charAt(0).toUpperCase() + permission.slice(1);
        document.getElementById('permission-status').className = `badge ${
            permission === 'granted' ? 'bg-success' : 
            permission === 'denied' ? 'bg-danger' : 'bg-warning'
        }`;
        
        // Check Subscription
        if (window.pushManager) {
            const hasSubscription = await pushManager.getSubscriptionStatus();
            document.getElementById('subscription-status').textContent = hasSubscription ? 'Subscribed' : 'Not Subscribed';
            document.getElementById('subscription-status').className = `badge ${hasSubscription ? 'bg-success' : 'bg-warning'}`;
        } else {
            document.getElementById('subscription-status').textContent = 'Not Available';
            document.getElementById('subscription-status').className = 'badge bg-danger';
        }
        
    } catch (error) {
        console.error('Error checking system status:', error);
    }
}

function showAlert(type, message) {
    const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
    const iconClass = type === 'success' ? 'fa-check-circle' : 'fa-times-circle';
    
    const alertHtml = `
        <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
            <i class="fas ${iconClass} me-2"></i>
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
</script>

<?php include '../includes/footer.php'; ?>
