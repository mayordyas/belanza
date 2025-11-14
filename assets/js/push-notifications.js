// Push Notifications Handler
class PushNotificationManager {
    constructor() {
        this.isSupported = 'serviceWorker' in navigator && 'PushManager' in window;
        this.registration = null;
        this.subscription = null;
    }

    // Inisialisasi push notifications
    async init() {
        if (!this.isSupported) {
            console.log('Push notifications tidak didukung di browser ini');
            return false;
        }

        try {
            // Register service worker
            this.registration = await navigator.serviceWorker.register('/belanza/sw.js');
            console.log('Service Worker registered:', this.registration);

            // Tunggu service worker aktif
            await navigator.serviceWorker.ready;
            
            return true;
        } catch (error) {
            console.error('Error registering service worker:', error);
            return false;
        }
    }

    // Meminta permission untuk notifikasi
    async requestPermission() {
        if (!this.isSupported) {
            return false;
        }

        // Cek permission saat ini
        if (Notification.permission === 'granted') {
            return true;
        }

        if (Notification.permission === 'denied') {
            console.log('Notifikasi ditolak oleh user');
            return false;
        }

        // Minta permission
        const permission = await Notification.requestPermission();
        return permission === 'granted';
    }

    // Subscribe untuk push notifications
    async subscribe() {
        if (!this.registration) {
            console.error('Service worker belum terdaftar');
            return null;
        }

        try {
            // Cek apakah sudah subscribe
            this.subscription = await this.registration.pushManager.getSubscription();
            
            if (this.subscription) {
                console.log('Sudah subscribe:', this.subscription);
                return this.subscription;
            }

            // Subscribe baru (tanpa VAPID key untuk testing)
            this.subscription = await this.registration.pushManager.subscribe({
                userVisibleOnly: true
            });

            console.log('Berhasil subscribe:', this.subscription);
            
            // Kirim subscription ke server
            await this.sendSubscriptionToServer(this.subscription);
            
            return this.subscription;
        } catch (error) {
            console.error('Error subscribing:', error);
            return null;
        }
    }

    // Unsubscribe dari push notifications
    async unsubscribe() {
        if (this.subscription) {
            try {
                await this.subscription.unsubscribe();
                await this.removeSubscriptionFromServer();
                this.subscription = null;
                console.log('Berhasil unsubscribe');
                return true;
            } catch (error) {
                console.error('Error unsubscribing:', error);
                return false;
            }
        }
        return true;
    }

    // Kirim subscription ke server
    async sendSubscriptionToServer(subscription) {
        try {
            const response = await fetch('/belanza/api/save-subscription.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    subscription: subscription,
                    user_id: this.getCurrentUserId(),
                    user_role: this.getCurrentUserRole()
                })
            });

            if (!response.ok) {
                throw new Error('Gagal menyimpan subscription');
            }

            console.log('Subscription berhasil disimpan ke server');
        } catch (error) {
            console.error('Error saving subscription:', error);
        }
    }

    // Hapus subscription dari server
    async removeSubscriptionFromServer() {
        try {
            await fetch('/belanza/api/remove-subscription.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    user_id: this.getCurrentUserId()
                })
            });
        } catch (error) {
            console.error('Error removing subscription:', error);
        }
    }

    // Test notifikasi lokal
    async testNotification() {
        if (Notification.permission === 'granted') {
            const notification = new Notification('Test Notifikasi Belanza', {
                body: 'Ini adalah test notifikasi dari Belanza Store',
                icon: '/belanza/assets/images/logo1.png',
                tag: 'test-notification',
                requireInteraction: true
            });
            
            // Handle click event
            notification.onclick = function() {
                window.focus();
                notification.close();
            };
            
            return true;
        } else {
            throw new Error('Notification permission not granted');
        }
    }

    // Kirim notifikasi untuk pesanan baru
    async sendOrderNotification(orderData) {
        if (Notification.permission === 'granted') {
            const notification = new Notification('Pesanan Baru! 🛍️', {
                body: `Pesanan #${orderData.orderId} - Total: ${orderData.total}`,
                icon: '/belanza/assets/images/logo1.png',
                tag: 'new-order-' + orderData.orderId,
                requireInteraction: true,
                actions: [
                    {
                        action: 'view',
                        title: 'Lihat Pesanan'
                    }
                ]
            });
            
            // Handle click event
            notification.onclick = function() {
                window.open('/belanza/admin/orders.php', '_blank');
                notification.close();
            };
            
            return true;
        }
        return false;
    }

    // Utility functions
    urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - base64String.length % 4) % 4);
        const base64 = (base64String + padding)
            .replace(/\-/g, '+')
            .replace(/_/g, '/');

        const rawData = window.atob(base64);
        const outputArray = new Uint8Array(rawData.length);

        for (let i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }

    getVapidPublicKey() {
        // VAPID public key - dalam implementasi nyata, ini harus di-generate
        // Untuk demo, kita gunakan key dummy
        return 'BEl62iUYgUivxIkv69yViEuiBIa40HI80NqIUHI80NqIUHI80NqIUHI80NqIUHI80NqIUHI80NqIUHI80NqIUHI80NqI';
    }

    getCurrentUserId() {
        // Ambil user ID dari session atau localStorage
        const userMeta = document.querySelector('meta[name="user-id"]');
        return userMeta ? userMeta.getAttribute('content') : null;
    }

    getCurrentUserRole() {
        // Ambil user role dari session atau localStorage
        const roleMeta = document.querySelector('meta[name="user-role"]');
        return roleMeta ? roleMeta.getAttribute('content') : null;
    }

    // Cek status subscription
    async getSubscriptionStatus() {
        if (!this.registration) {
            return false;
        }

        try {
            this.subscription = await this.registration.pushManager.getSubscription();
            return !!this.subscription;
        } catch (error) {
            console.error('Error checking subscription status:', error);
            return false;
        }
    }
}

// Inisialisasi global
const pushManager = new PushNotificationManager();

// Auto-init ketika DOM ready
document.addEventListener('DOMContentLoaded', async function() {
    await pushManager.init();
    
    // Jika user adalah admin, otomatis minta permission
    if (pushManager.getCurrentUserRole() === 'admin') {
        setTimeout(async () => {
            const hasPermission = await pushManager.requestPermission();
            if (hasPermission) {
                await pushManager.subscribe();
            }
        }, 2000); // Delay 2 detik agar tidak mengganggu loading
    }
});

// Export untuk digunakan di file lain
window.pushManager = pushManager;
