<?php
session_start();
header('Content-Type: application/json');
include '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu']);
    exit;
}

$code = strtoupper(trim($_POST['code'] ?? ''));
$subtotal = floatval($_POST['subtotal'] ?? 0);

if (empty($code)) {
    echo json_encode(['success' => false, 'message' => 'Kode promo tidak boleh kosong']);
    exit;
}

try {
    // Check if promo code exists and is valid
    $stmt = $pdo->prepare("SELECT * FROM promo_codes 
                          WHERE code = ? 
                          AND is_active = 1 
                          AND start_date <= NOW() 
                          AND end_date >= NOW()
                          AND (max_usage IS NULL OR used_count < max_usage)");
    $stmt->execute([$code]);
    $promo = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$promo) {
        echo json_encode(['success' => false, 'message' => 'Kode promo tidak valid atau sudah kadaluarsa']);
        exit;
    }
    
    // Check minimum purchase
    if ($subtotal < $promo['min_purchase']) {
        echo json_encode([
            'success' => false, 
            'message' => 'Minimal pembelian Rp ' . number_format($promo['min_purchase'], 0, ',', '.') . ' untuk menggunakan kode ini'
        ]);
        exit;
    }
    
    // Calculate discount
    $discount = 0;
    if ($promo['discount_type'] === 'percentage') {
        $discount = $subtotal * ($promo['discount_value'] / 100);
        $discount_text = $promo['discount_value'] . '%';
    } else {
        $discount = $promo['discount_value'];
        $discount_text = 'Rp ' . number_format($discount, 0, ',', '.');
    }
    
    echo json_encode([
        'success' => true,
        'message' => "Kode promo {$code} berhasil diterapkan! Diskon {$discount_text}",
        'discount' => $discount,
        'discount_type' => $promo['discount_type'],
        'discount_value' => $promo['discount_value'],
        'description' => $promo['description']
    ]);
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan sistem']);
}
?>
