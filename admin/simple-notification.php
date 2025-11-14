<?php
session_start();
include '../config/database.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$page_title = 'Notifikasi Browser - Admin';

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
</style>

<div class="container my-4">
    <br><br><br>
    
    <div class="page-header">
        <div class="container">
            <h1><i class="fas fa-bell me-3"></i>Notifikasi Browser</h1>
            <p class="text-muted mb-0">Aktifkan notifikasi browser untuk pesanan baru</p>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-cog me-2"></i>Status Notifikasi Browser</h5>
                </div>
                <div class="card-body">
                    <div id="notification-status" class="notification-status disabled">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-times-circle fa-2x me-3"></i>
                            <div>
                                <h6 class="mb-1">Notifikasi Browser Tidak Aktif</h6>
                                <small>Aktifkan notifikasi untuk mendapatkan pemberitahuan pesanan baru</small>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-3">
                        <button id="enable-notifications" class="btn btn-success">
                            <i class="fas fa-bell me-2"></i>Aktifkan Notifikasi
                        </button>
                        
                        <button id="test-notification" class="btn btn-primary" style="display:none;">
                            <i class="fas fa-vial me-2"></i>Test Notifikasi
                        </button>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-info-circle me-2"></i>Cara Kerja</h5>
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

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-chart-line me-2"></i>Status Browser</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span>Browser Support:</span>
                            <span id="browser-support">Checking...</span>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span>Permission:</span>
                            <span id="permission-status">Checking...</span>
                        </div>
                    </div>
                    
                    <button class="btn btn-sm btn-outline-primary w-100" onclick="checkBrowserStatus()">
                        <i class="fas fa-sync me-2"></i>Refresh Status
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let notificationEnabled = false;

document.addEventListener('DOMContentLoaded', function() {
    checkBrowserStatus();
    
    // Enable notifications
    document.getElementById('enable-notifications').addEventListener('click', async function() {
        await enableNotifications();
    });

    // Test notification
    document.getElementById('test-notification').addEventListener('click', async function() {
        await testNotification();
    });
});

async function enableNotifications() {
    const btn = document.getElementById('enable-notifications');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Mengaktifkan...';

    try {
        // Request permission
        const permission = await Notification.requestPermission();
        
        if (permission === 'granted') {
            notificationEnabled = true;
            updateNotificationStatus(true);
            showAlert('success', 'Notifikasi browser berhasil diaktifkan!');
            
            // Start polling for new orders
            startOrderPolling();
        } else {
            showAlert('warning', 'Izin notifikasi ditolak. Silakan aktifkan melalui pengaturan browser.');
        }
    } catch (error) {
        console.error('Error enabling notifications:', error);
        showAlert('error', 'Terjadi kesalahan saat mengaktifkan notifikasi');
    }

    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-bell me-2"></i>Aktifkan Notifikasi';
}

async function testNotification() {
    const btn = document.getElementById('test-notification');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Mengirim...';

    try {
        if (Notification.permission === 'granted') {
            const notification = new Notification('Test Notifikasi Belanza', {
                body: 'Ini adalah test notifikasi dari Belanza Store',
                icon: '/belanza/assets/images/logo1.png',
                tag: 'test-notification',
                requireInteraction: true
            });
            
            notification.onclick = function() {
                window.focus();
                notification.close();
            };
            
            showAlert('success', 'Test notifikasi berhasil dikirim!');
        } else {
            showAlert('error', 'Permission notifikasi belum diberikan');
        }
    } catch (error) {
        console.error('Error sending test notification:', error);
        showAlert('error', 'Gagal mengirim test notifikasi');
    }

    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-vial me-2"></i>Test Notifikasi';
}

function updateNotificationStatus(enabled) {
    const statusDiv = document.getElementById('notification-status');
    const enableBtn = document.getElementById('enable-notifications');
    const testBtn = document.getElementById('test-notification');
    
    if (enabled) {
        statusDiv.className = 'notification-status enabled';
        statusDiv.innerHTML = `
            <div class="d-flex align-items-center">
                <i class="fas fa-check-circle fa-2x me-3"></i>
                <div>
                    <h6 class="mb-1">Notifikasi Browser Aktif</h6>
                    <small>Anda akan menerima notifikasi ketika ada pesanan baru</small>
                </div>
            </div>
        `;
        enableBtn.style.display = 'none';
        testBtn.style.display = 'inline-block';
    } else {
        statusDiv.className = 'notification-status disabled';
        statusDiv.innerHTML = `
            <div class="d-flex align-items-center">
                <i class="fas fa-times-circle fa-2x me-3"></i>
                <div>
                    <h6 class="mb-1">Notifikasi Browser Tidak Aktif</h6>
                    <small>Aktifkan notifikasi untuk mendapatkan pemberitahuan pesanan baru</small>
                </div>
            </div>
        `;
        enableBtn.style.display = 'inline-block';
        testBtn.style.display = 'none';
    }
}

function checkBrowserStatus() {
    // Check browser support
    if ('Notification' in window) {
        document.getElementById('browser-support').textContent = 'Supported';
        document.getElementById('browser-support').className = '';
    } else {
        document.getElementById('browser-support').textContent = 'Not Supported';
        document.getElementById('browser-support').className = '';
    }
    
    // Check permission
    const permission = Notification.permission;
    document.getElementById('permission-status').textContent = permission.charAt(0).toUpperCase() + permission.slice(1);
    document.getElementById('permission-status').className = '';
    
    // Update notification status
    if (permission === 'granted') {
        notificationEnabled = true;
        updateNotificationStatus(true);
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

let pollingInterval = null;

// Start polling for new orders
function startOrderPolling() {
    if (pollingInterval) {
        clearInterval(pollingInterval);
    }
    
    console.log('Starting order polling...');
    
    // Check immediately
    checkForNewOrders();
    
    // Then check every 10 seconds
    pollingInterval = setInterval(checkForNewOrders, 10000);
}

// Stop polling
function stopOrderPolling() {
    if (pollingInterval) {
        clearInterval(pollingInterval);
        pollingInterval = null;
        console.log('Order polling stopped');
    }
}

async function checkForNewOrders() {
    if (!notificationEnabled || Notification.permission !== 'granted') {
        return;
    }
    
    try {
        console.log('Checking for new orders...');
        
        // Check for new notifications in database
        const response = await fetch('/belanza/api/check-notifications.php');
        const data = await response.json();
        
        console.log('Notification check result:', data);
        
        if (data.success && data.notifications && data.notifications.length > 0) {
            console.log(`Found ${data.notifications.length} new notifications`);
            
            data.notifications.forEach(notif => {
                console.log('Showing notification:', notif);
                
                const notification = new Notification(notif.title, {
                    body: notif.message,
                    icon: '/belanza/assets/images/logo1.png',
                    tag: 'order-' + notif.id,
                    requireInteraction: true
                });
                
                notification.onclick = function() {
                    window.open('/belanza/admin/manage_orders.php', '_blank');
                    notification.close();
                };
            });
        } else {
            console.log('No new notifications found');
        }
    } catch (error) {
        console.error('Error checking for new orders:', error);
    }
}

// Auto-start polling if notification is already enabled
document.addEventListener('DOMContentLoaded', function() {
    if (Notification.permission === 'granted') {
        notificationEnabled = true;
        setTimeout(() => {
            startOrderPolling();
        }, 2000); // Start after 2 seconds
    }
});
</script>

<?php include '../includes/footer.php'; ?>
