<?php
// Script untuk mengelola kode promo
session_start();
include 'config/database.php';

$message = '';
$messageType = '';

// Membuat tabel jika belum ada
try {
    $sql = "CREATE TABLE IF NOT EXISTS promo_codes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(50) NOT NULL UNIQUE,
        discount_type ENUM('percentage', 'fixed') DEFAULT 'percentage',
        discount_value DECIMAL(10,2) NOT NULL,
        min_purchase DECIMAL(10,2) DEFAULT 0,
        max_usage INT DEFAULT NULL,
        used_count INT DEFAULT 0,
        start_date DATETIME NOT NULL,
        end_date DATETIME NOT NULL,
        is_active BOOLEAN DEFAULT 1,
        description TEXT,
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($sql);
} catch(PDOException $e) {
    $message = "Error membuat tabel: " . $e->getMessage();
    $messageType = 'error';
}

// Handle form submission untuk menambah promo baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_promo'])) {
    try {
        $code = strtoupper(trim($_POST['code']));
        $discount_type = $_POST['discount_type'];
        $discount_value = floatval($_POST['discount_value']);
        $min_purchase = floatval($_POST['min_purchase']);
        $max_usage = !empty($_POST['max_usage']) ? intval($_POST['max_usage']) : NULL;
        $duration_hours = intval($_POST['duration_hours']);
        $description = trim($_POST['description']);
        
        // Validasi
        if (empty($code)) {
            throw new Exception('Kode promo tidak boleh kosong');
        }
        if ($discount_value <= 0) {
            throw new Exception('Nilai diskon harus lebih dari 0');
        }
        if ($discount_type === 'percentage' && $discount_value > 100) {
            throw new Exception('Diskon persentase tidak boleh lebih dari 100%');
        }
        if ($duration_hours <= 0) {
            throw new Exception('Durasi harus lebih dari 0 jam');
        }
        
        // Hitung end_date berdasarkan durasi jam
        $start_date = date('Y-m-d H:i:s');
        $end_date = date('Y-m-d H:i:s', strtotime("+{$duration_hours} hours"));
        
        $sql = "INSERT INTO promo_codes (code, discount_type, discount_value, min_purchase, max_usage, start_date, end_date, description) 
                VALUES (:code, :discount_type, :discount_value, :min_purchase, :max_usage, :start_date, :end_date, :description)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':code' => $code,
            ':discount_type' => $discount_type,
            ':discount_value' => $discount_value,
            ':min_purchase' => $min_purchase,
            ':max_usage' => $max_usage,
            ':start_date' => $start_date,
            ':end_date' => $end_date,
            ':description' => $description
        ]);
        
        $message = "Kode promo <strong>$code</strong> berhasil ditambahkan dan akan aktif selama $duration_hours jam!";
        $messageType = 'success';
        
    } catch(PDOException $e) {
        if ($e->getCode() == 23000) {
            $message = "Kode promo sudah ada!";
        } else {
            $message = "Error: " . $e->getMessage();
        }
        $messageType = 'error';
    } catch(Exception $e) {
        $message = $e->getMessage();
        $messageType = 'error';
    }
}

// Handle delete promo
if (isset($_GET['delete'])) {
    try {
        $id = intval($_GET['delete']);
        $stmt = $pdo->prepare("DELETE FROM promo_codes WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Kode promo berhasil dihapus!";
        $messageType = 'success';
    } catch(PDOException $e) {
        $message = "Error menghapus promo: " . $e->getMessage();
        $messageType = 'error';
    }
}

// Ambil semua promo codes
$stmt = $pdo->query("SELECT *, 
    CASE 
        WHEN NOW() > end_date THEN 'expired'
        WHEN NOW() < start_date THEN 'scheduled'
        ELSE 'active'
    END as status,
    TIMESTAMPDIFF(HOUR, NOW(), end_date) as remaining_hours
    FROM promo_codes ORDER BY created_at DESC");
$promos = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kode Promo - Belanja</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 30px 0;
        }
        .container {
            max-width: 1200px;
        }
        .card {
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            border: none;
            margin-bottom: 30px;
        }
        .card-header {
            background: linear-gradient(135deg, #3B82F6, #2563EB);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 20px;
        }
        .card-header h4 {
            margin: 0;
            font-weight: 700;
        }
        .promo-badge {
            font-size: 1.2rem;
            font-weight: 700;
            letter-spacing: 1px;
            padding: 8px 15px;
        }
        .status-badge {
            font-size: 0.85rem;
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: 600;
        }
        .status-active {
            background: #10B981;
            color: white;
        }
        .status-expired {
            background: #EF4444;
            color: white;
        }
        .status-scheduled {
            background: #F59E0B;
            color: white;
        }
        .btn-add {
            background: linear-gradient(135deg, #10B981, #059669);
            border: none;
            font-weight: 600;
            padding: 12px 30px;
            border-radius: 10px;
        }
        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(16, 185, 129, 0.4);
        }
        .form-control, .form-select {
            border-radius: 8px;
            border: 2px solid #E5E7EB;
            padding: 10px 15px;
        }
        .form-control:focus, .form-select:focus {
            border-color: #3B82F6;
            box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25);
        }
        .promo-card {
            border: 2px solid #E5E7EB;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
            background: white;
        }
        .promo-card:hover {
            border-color: #3B82F6;
            box-shadow: 0 5px 15px rgba(59, 130, 246, 0.2);
            transform: translateY(-2px);
        }
        .promo-card.expired {
            opacity: 0.6;
            background: #F9FAFB;
        }
        .timer {
            color: #EF4444;
            font-weight: 700;
            font-size: 0.9rem;
        }
        .timer.warning {
            color: #F59E0B;
        }
        .timer.safe {
            color: #10B981;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="text-center text-white mb-4">
            <h1><i class="fas fa-tags me-2"></i>Kelola Kode Promo</h1>
            <p class="mb-3">Buat dan kelola kode promo dengan durasi waktu yang fleksibel</p>
            <a href="pages/cart.php" class="btn btn-light btn-sm me-2"><i class="fas fa-shopping-cart me-1"></i>Test di Cart</a>
            <a href="admin/manage_promos.php" class="btn btn-light btn-sm"><i class="fas fa-cog me-1"></i>Admin Panel</a>
        </div>

        <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
            <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?> me-2"></i>
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Form Tambah Promo -->
        <div class="card">
            <div class="card-header">
                <h4><i class="fas fa-plus-circle me-2"></i>Tambah Kode Promo Baru</h4>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Kode Promo <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control" placeholder="Contoh: PROMO24JAM" required maxlength="50" style="text-transform: uppercase;">
                            <small class="text-muted">Gunakan huruf kapital dan angka, tanpa spasi</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Tipe Diskon <span class="text-danger">*</span></label>
                            <select name="discount_type" class="form-select" id="discountType" required>
                                <option value="percentage">Persentase (%)</option>
                                <option value="fixed">Nominal Tetap (Rp)</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">Nilai Diskon <span class="text-danger">*</span></label>
                            <input type="number" name="discount_value" class="form-control" placeholder="10" required min="0.01" step="0.01">
                            <small class="text-muted" id="discountHint">Max 100 untuk persentase</small>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">Minimal Pembelian (Rp)</label>
                            <input type="number" name="min_purchase" class="form-control" placeholder="0" min="0" value="0" step="1000">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">Maksimal Penggunaan</label>
                            <input type="number" name="max_usage" class="form-control" placeholder="Tidak terbatas" min="1">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Durasi Aktif (Jam) <span class="text-danger">*</span></label>
                            <input type="number" name="duration_hours" class="form-control" placeholder="24" required min="1" value="24">
                            <small class="text-muted">Promo akan otomatis hangus setelah durasi habis</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Deskripsi</label>
                            <input type="text" name="description" class="form-control" placeholder="Deskripsi singkat promo ini" maxlength="255">
                        </div>
                    </div>
                    <div class="text-end">
                        <button type="submit" name="add_promo" class="btn btn-primary btn-add">
                            <i class="fas fa-plus-circle me-2"></i>Tambah Kode Promo
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Daftar Promo -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4><i class="fas fa-list me-2"></i>Daftar Kode Promo</h4>
                <span class="badge bg-light text-dark"><?php echo count($promos); ?> Promo</span>
            </div>
            <div class="card-body">
                <?php if (empty($promos)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-inbox fa-3x mb-3"></i>
                        <p>Belum ada kode promo. Tambahkan yang pertama!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($promos as $promo): ?>
                        <div class="promo-card <?php echo $promo['status'] === 'expired' ? 'expired' : ''; ?>">
                            <div class="row align-items-center">
                                <div class="col-md-2">
                                    <span class="badge bg-primary promo-badge"><?php echo htmlspecialchars($promo['code']); ?></span>
                                </div>
                                <div class="col-md-3">
                                    <div>
                                        <?php if ($promo['discount_type'] === 'percentage'): ?>
                                            <strong class="text-success">Diskon <?php echo $promo['discount_value']; ?>%</strong>
                                        <?php else: ?>
                                            <strong class="text-success">Potongan Rp <?php echo number_format($promo['discount_value'], 0, ',', '.'); ?></strong>
                                        <?php endif; ?>
                                    </div>
                                    <small class="text-muted">Min. Rp <?php echo number_format($promo['min_purchase'], 0, ',', '.'); ?></small>
                                </div>
                                <div class="col-md-3">
                                    <span class="status-badge status-<?php echo $promo['status']; ?>">
                                        <?php 
                                        echo $promo['status'] === 'active' ? '✓ Aktif' : 
                                             ($promo['status'] === 'expired' ? '✗ Hangus' : '⏱ Terjadwal'); 
                                        ?>
                                    </span>
                                    <?php if ($promo['status'] === 'active'): ?>
                                        <div class="mt-1">
                                            <?php 
                                            $hours = $promo['remaining_hours'];
                                            $timerClass = $hours <= 2 ? 'timer' : ($hours <= 12 ? 'timer warning' : 'timer safe');
                                            ?>
                                            <span class="<?php echo $timerClass; ?>">
                                                <i class="fas fa-clock me-1"></i>
                                                <?php if ($hours >= 24): ?>
                                                    <?php echo floor($hours / 24); ?> hari <?php echo $hours % 24; ?> jam lagi
                                                <?php else: ?>
                                                    <?php echo $hours; ?> jam lagi
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-2 text-center">
                                    <small class="text-muted">Digunakan:</small><br>
                                    <strong><?php echo $promo['used_count']; ?> / <?php echo $promo['max_usage'] ?? '∞'; ?></strong>
                                </div>
                                <div class="col-md-2 text-end">
                                    <a href="?delete=<?php echo $promo['id']; ?>" class="btn btn-sm btn-outline-danger" 
                                       onclick="return confirm('Yakin ingin menghapus kode promo <?php echo $promo['code']; ?>?')">
                                        <i class="fas fa-trash"></i> Hapus
                                    </a>
                                </div>
                            </div>
                            <?php if (!empty($promo['description'])): ?>
                                <div class="mt-2">
                                    <small class="text-muted"><i class="fas fa-info-circle me-1"></i><?php echo htmlspecialchars($promo['description']); ?></small>
                                </div>
                            <?php endif; ?>
                            <div class="mt-2">
                                <small class="text-muted">
                                    Dibuat: <?php echo date('d M Y H:i', strtotime($promo['created_at'])); ?> | 
                                    Berakhir: <?php echo date('d M Y H:i', strtotime($promo['end_date'])); ?>
                                </small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Update hint untuk discount type
        document.getElementById('discountType').addEventListener('change', function() {
            const hint = document.getElementById('discountHint');
            if (this.value === 'percentage') {
                hint.textContent = 'Max 100 untuk persentase';
            } else {
                hint.textContent = 'Masukkan nominal dalam Rupiah';
            }
        });

        // Auto uppercase untuk kode promo
        document.querySelector('input[name="code"]').addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
    </script>
</body>
</html>
