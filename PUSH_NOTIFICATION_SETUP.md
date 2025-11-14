# 🔔 Push Notification System - Belanza Store

Sistem push notification untuk memberitahu admin ketika ada pesanan baru dari customer.

## 📋 Fitur Utama

- ✅ **Real-time Notifications**: Notifikasi langsung ke perangkat admin
- ✅ **Browser Permission**: Meminta izin browser untuk mengirim notifikasi
- ✅ **Multi-Device Support**: Bekerja di desktop dan mobile
- ✅ **Auto-trigger**: Otomatis mengirim notifikasi saat ada pesanan baru
- ✅ **Admin Only**: Hanya admin yang menerima notifikasi pesanan
- ✅ **Clickable**: Klik notifikasi untuk langsung ke halaman admin

## 🗂️ File yang Dibuat/Dimodifikasi

### 1. Service Worker
- **File**: `/sw.js`
- **Fungsi**: Menangani push notifications di background

### 2. JavaScript Push Manager
- **File**: `/assets/js/push-notifications.js`
- **Fungsi**: Mengelola subscription dan permission notifikasi

### 3. API Endpoints
- **File**: `/api/save-subscription.php` - Menyimpan subscription ke database
- **File**: `/api/remove-subscription.php` - Menghapus subscription
- **File**: `/api/send-push-notification.php` - Mengirim push notification

### 4. Database Integration
- **Tabel**: `push_subscriptions` - Menyimpan data subscription user
- **Auto-create**: Tabel dibuat otomatis saat pertama kali digunakan

### 5. Admin Pages
- **File**: `/admin/notification-settings.php` - Pengaturan notifikasi
- **File**: `/admin/test-notification.php` - Test dan demo notifikasi

### 6. Integration
- **File**: `/pages/process_order.php` - Trigger notifikasi saat order baru
- **File**: `/includes/header.php` - Load script untuk admin
- **File**: `/includes/navbar.php` - Link ke pengaturan notifikasi

## 🚀 Cara Kerja

### 1. Inisialisasi (Admin Login)
```javascript
// Auto-init ketika admin login
pushManager.init() → pushManager.requestPermission() → pushManager.subscribe()
```

### 2. Saat Customer Membuat Pesanan
```php
// Di process_order.php
Order dibuat → Kirim POST ke /api/send-push-notification.php → Notifikasi terkirim ke semua admin
```

### 3. Admin Menerima Notifikasi
```
Browser menampilkan notifikasi → Admin klik → Redirect ke halaman admin orders
```

## 🛠️ Setup dan Konfigurasi

### 1. Akses Halaman Admin
1. Login sebagai admin
2. Buka menu **Admin** → **Pengaturan Notifikasi**
3. Klik **"Aktifkan Notifikasi"**
4. Browser akan meminta permission → Pilih **"Allow"**

### 2. Test Notifikasi
1. Buka **Admin** → **Test Push Notification** (jika tersedia)
2. Atau gunakan tombol **"Test Notifikasi"** di pengaturan
3. Atau buat pesanan baru sebagai customer

### 3. Troubleshooting
- **Notifikasi tidak muncul**: Cek permission browser
- **Permission ditolak**: Reset di browser settings → notifications
- **Service worker error**: Cek console browser untuk error

## 📱 Browser Support

### ✅ Didukung
- Chrome 50+
- Firefox 44+
- Safari 16+
- Edge 17+
- Opera 37+

### ❌ Tidak Didukung
- Internet Explorer
- Safari < 16 (iOS)

## 🔧 Kustomisasi

### 1. Mengubah Tampilan Notifikasi
Edit file `/sw.js`:
```javascript
let notificationData = {
    title: 'Custom Title',
    body: 'Custom Message',
    icon: '/path/to/custom-icon.png',
    // ... other options
};
```

### 2. Mengubah Trigger Notifikasi
Edit file `/pages/process_order.php`:
```php
$notification_data = [
    'title' => 'Custom Order Title',
    'body' => 'Custom order message',
    // ... other data
];
```

### 3. Menambah Notifikasi untuk Event Lain
Contoh untuk status order berubah:
```php
// Di file update order status
include_once '../api/send-push-notification.php';
sendNotificationToAdmins($pdo, 'Status Updated', 'Order #123 status changed');
```

## 🔒 Keamanan

- ✅ **Admin Only**: Hanya admin yang bisa subscribe notifikasi
- ✅ **Session Check**: Validasi session di semua endpoint
- ✅ **HTTPS Ready**: Mendukung HTTPS untuk production
- ✅ **SQL Injection Protection**: Menggunakan prepared statements

## 📊 Database Schema

```sql
CREATE TABLE push_subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    user_role ENUM('admin', 'customer') NOT NULL,
    endpoint TEXT NOT NULL,
    p256dh_key TEXT,
    auth_key TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

## 🎯 Testing

### 1. Manual Testing
1. Login sebagai admin
2. Aktifkan notifikasi
3. Login sebagai customer (tab/browser lain)
4. Buat pesanan baru
5. Cek notifikasi muncul di admin

### 2. Test Page
- Akses `/admin/test-notification.php`
- Kirim test notification
- Cek status sistem

## 🚨 Production Notes

### 1. VAPID Keys
Untuk production, generate VAPID keys yang proper:
```bash
npm install web-push -g
web-push generate-vapid-keys
```

### 2. HTTPS Required
Push notifications memerlukan HTTPS di production.

### 3. Rate Limiting
Pertimbangkan rate limiting untuk API endpoints.

## 📞 Support

Jika ada masalah dengan push notification system:

1. **Cek Browser Console** untuk error JavaScript
2. **Cek Network Tab** untuk failed API calls  
3. **Cek PHP Error Log** untuk server-side errors
4. **Test di Browser Lain** untuk compatibility issues

## 🎉 Selesai!

Sistem push notification sudah siap digunakan. Admin akan otomatis menerima notifikasi setiap kali ada pesanan baru dari customer.

**Happy Coding! 🚀**
