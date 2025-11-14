# Panduan Setup Fitur Foto Profil

## Langkah-langkah Instalasi

### 1. Jalankan Migration Database
Buka browser dan akses:
```
http://localhost/belanza/database/run_migration.php
```

Atau jalankan SQL berikut di phpMyAdmin:
```sql
ALTER TABLE `users` 
ADD COLUMN `profile_photo` VARCHAR(255) DEFAULT NULL AFTER `address`;
```

### 2. Pastikan Folder Upload Ada
Folder `uploads/profile_photos/` akan dibuat otomatis saat pertama kali mengupload foto.

### 3. Akses Halaman Kelola Pengguna
Buka halaman admin untuk mengelola pengguna:
```
http://localhost/belanza/admin/users.php
```

## Fitur yang Ditambahkan

### ✓ Upload Foto Profil
- Saat menambah pengguna baru
- Saat mengedit pengguna yang sudah ada
- Format yang didukung: JPG, PNG, GIF
- Ukuran maksimal: 5MB

### ✓ Tampilan Foto Profil
- Foto profil ditampilkan di tabel daftar pengguna
- Jika tidak ada foto, akan menampilkan inisial nama dengan gradient background
- Foto berbentuk lingkaran dengan border biru

### ✓ Preview Gambar
- Preview langsung saat memilih foto sebelum upload
- Tampilan foto saat ini di form edit

### ✓ Manajemen Foto
- Foto lama otomatis dihapus saat upload foto baru
- Foto dihapus saat menghapus pengguna

## Catatan Keamanan

1. **Validasi File**: Sistem hanya menerima format JPG, PNG, dan GIF
2. **Ukuran File**: Maksimal 5MB per file
3. **Penyimpanan**: Foto disimpan di `uploads/profile_photos/`
4. **Nama File**: Menggunakan format `profile_{user_id}_{unique_id}.{ext}`

## Troubleshooting

### Foto tidak muncul?
- Pastikan folder `uploads/profile_photos/` memiliki permission write (777)
- Periksa path foto di database (kolom `profile_photo`)

### Upload gagal?
- Periksa ukuran file (max 5MB)
- Pastikan format file didukung (JPG, PNG, GIF)
- Periksa PHP upload settings di php.ini

### Error saat migration?
- Pastikan koneksi database sudah benar
- Periksa apakah kolom `profile_photo` sudah ada di tabel `users`

## File yang Dimodifikasi

1. `/admin/users.php` - Ditambahkan fitur upload dan display foto profil
2. `/database/add_profile_photo.sql` - SQL untuk menambah kolom
3. `/database/run_migration.php` - Script PHP untuk jalankan migration
4. `/uploads/profile_photos/` - Folder penyimpanan foto (auto-created)

---

**Selesai!** Fitur foto profil sudah siap digunakan.
