// Service Worker untuk Push Notifications
const CACHE_NAME = 'belanza-v1';

// Install event
self.addEventListener('install', function(event) {
    console.log('Service Worker installing...');
    self.skipWaiting();
});

// Activate event
self.addEventListener('activate', function(event) {
    console.log('Service Worker activating...');
    event.waitUntil(self.clients.claim());
});

// Push event - menangani notifikasi yang diterima
self.addEventListener('push', function(event) {
    console.log('Push event received:', event);
    
    let notificationData = {
        title: 'Belanza Store',
        body: 'Ada pesanan baru!',
        icon: '/belanza/assets/images/logo1.png',
        badge: '/belanza/assets/images/logo1.png',
        tag: 'new-order',
        requireInteraction: true,
        actions: [
            {
                action: 'view',
                title: 'Lihat Pesanan',
                icon: '/belanza/assets/images/logo1.png'
            },
            {
                action: 'close',
                title: 'Tutup'
            }
        ],
        data: {
            url: '/belanza/admin/manage_orders.php'
        }
    };

    // Jika ada data dari server
    if (event.data) {
        try {
            const data = event.data.json();
            notificationData.title = data.title || notificationData.title;
            notificationData.body = data.body || notificationData.body;
            notificationData.data.url = data.url || notificationData.data.url;
            notificationData.data.orderId = data.orderId;
        } catch (e) {
            console.log('Error parsing push data:', e);
        }
    }

    const promiseChain = self.registration.showNotification(
        notificationData.title,
        {
            body: notificationData.body,
            icon: notificationData.icon,
            badge: notificationData.badge,
            tag: notificationData.tag,
            requireInteraction: notificationData.requireInteraction,
            actions: notificationData.actions,
            data: notificationData.data
        }
    );

    event.waitUntil(promiseChain);
});

// Notification click event
self.addEventListener('notificationclick', function(event) {
    console.log('Notification clicked:', event);
    
    event.notification.close();

    if (event.action === 'view') {
        // Buka halaman admin orders
        event.waitUntil(
            clients.openWindow(event.notification.data.url)
        );
    } else if (event.action === 'close') {
        // Tutup notifikasi saja
        return;
    } else {
        // Default action - buka halaman admin
        event.waitUntil(
            clients.openWindow(event.notification.data.url)
        );
    }
});

// Background sync (opsional untuk offline support)
self.addEventListener('sync', function(event) {
    if (event.tag === 'background-sync') {
        console.log('Background sync triggered');
    }
});
