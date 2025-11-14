// Admin Notification System - Auto-load untuk semua halaman admin
class AdminNotificationSystem {
    constructor() {
        this.pollingInterval = null;
        this.isPolling = false;
        this.lastCheckTime = 0;
    }

    // Initialize notification system
    async init() {
        console.log('Initializing Admin Notification System...');
        
        // Check if notifications are supported
        if (!('Notification' in window)) {
            console.log('Browser does not support notifications');
            return false;
        }

        // Check current permission
        if (Notification.permission === 'granted') {
            console.log('Notification permission already granted');
            this.startPolling();
            return true;
        } else if (Notification.permission === 'denied') {
            console.log('Notification permission denied');
            return false;
        } else {
            console.log('Notification permission not yet requested');
            return false;
        }
    }

    // Request notification permission
    async requestPermission() {
        if (!('Notification' in window)) {
            return false;
        }

        const permission = await Notification.requestPermission();
        
        if (permission === 'granted') {
            console.log('Notification permission granted');
            this.startPolling();
            return true;
        } else {
            console.log('Notification permission denied');
            return false;
        }
    }

    // Start polling for new notifications
    startPolling() {
        if (this.isPolling) {
            console.log('Polling already active');
            return;
        }

        console.log('Starting notification polling...');
        this.isPolling = true;
        
        // Check immediately
        this.checkForNotifications();
        
        // Then check every 15 seconds
        this.pollingInterval = setInterval(() => {
            this.checkForNotifications();
        }, 15000);
    }

    // Stop polling
    stopPolling() {
        if (this.pollingInterval) {
            clearInterval(this.pollingInterval);
            this.pollingInterval = null;
            this.isPolling = false;
            console.log('Notification polling stopped');
        }
    }

    // Check for new notifications
    async checkForNotifications() {
        if (Notification.permission !== 'granted') {
            return;
        }

        try {
            const response = await fetch('/belanza/api/check-notifications.php');
            const data = await response.json();
            
            if (data.success && data.notifications && data.notifications.length > 0) {
                console.log(`Found ${data.notifications.length} new notifications`);
                
                // Show each notification
                data.notifications.forEach(notif => {
                    this.showNotification(notif);
                });
            }
        } catch (error) {
            console.error('Error checking notifications:', error);
        }
    }

    // Show a notification
    showNotification(notif) {
        console.log('Showing notification:', notif);
        
        const notification = new Notification(notif.title, {
            body: notif.message,
            icon: '/belanza/assets/images/logo1.png',
            tag: 'admin-notif-' + notif.id,
            requireInteraction: true,
            badge: '/belanza/assets/images/logo1.png'
        });

        // Handle click event
        notification.onclick = function() {
            window.focus();
            
            // Open manage orders page in new tab if not already open
            const ordersUrl = '/belanza/admin/manage_orders.php';
            window.open(ordersUrl, '_blank');
            
            notification.close();
        };

        // Auto close after 10 seconds if not clicked
        setTimeout(() => {
            notification.close();
        }, 10000);
    }

    // Show test notification
    showTestNotification() {
        if (Notification.permission === 'granted') {
            const notification = new Notification('Test Notifikasi Admin', {
                body: 'Sistem notifikasi berfungsi dengan baik!',
                icon: '/belanza/assets/images/logo1.png',
                tag: 'test-notification',
                requireInteraction: true
            });
            
            notification.onclick = function() {
                window.focus();
                notification.close();
            };
            
            return true;
        }
        return false;
    }

    // Get notification status
    getStatus() {
        return {
            supported: 'Notification' in window,
            permission: Notification.permission,
            polling: this.isPolling
        };
    }
}

// Create global instance
const adminNotifications = new AdminNotificationSystem();

// Auto-initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    // Only initialize on admin pages
    const currentPath = window.location.pathname;
    if (currentPath.includes('/admin/') || currentPath.includes('/belanza/admin/')) {
        console.log('Admin page detected, initializing notifications...');
        
        // Wait a bit for page to fully load
        setTimeout(() => {
            adminNotifications.init();
        }, 2000);
    }
});

// Handle page visibility changes
document.addEventListener('visibilitychange', function() {
    if (document.hidden) {
        // Page is hidden, reduce polling frequency or stop
        console.log('Page hidden, continuing background polling');
    } else {
        // Page is visible, ensure polling is active
        console.log('Page visible, ensuring polling is active');
        if (Notification.permission === 'granted' && !adminNotifications.isPolling) {
            adminNotifications.startPolling();
        }
    }
});

// Handle page unload
window.addEventListener('beforeunload', function() {
    adminNotifications.stopPolling();
});

// Make available globally
window.adminNotifications = adminNotifications;
