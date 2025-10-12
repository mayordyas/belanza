<?php
// Pastikan kolom-kolom QRIS ada pada tabel orders. Tambahkan jika belum ada.
// Wajib dipanggil setelah include database.php sehingga $pdo tersedia.

if (!isset($pdo)) {
    return;
}

try {
    $colsStmt = $pdo->query("DESCRIBE orders");
    $existing = $colsStmt->fetchAll(PDO::FETCH_COLUMN, 0);
    $toAdd = [];

    if (!in_array('payment_status', $existing)) {
        $toAdd[] = "ADD COLUMN `payment_status` enum('UNPAID','PAID','EXPIRED') DEFAULT 'UNPAID' AFTER `payment_method`";
    }
    if (!in_array('qris_ref', $existing)) {
        $toAdd[] = "ADD COLUMN `qris_ref` varchar(100) DEFAULT NULL AFTER `payment_status`";
    }
    if (!in_array('qris_qr', $existing)) {
        $toAdd[] = "ADD COLUMN `qris_qr` text DEFAULT NULL AFTER `qris_ref`";
    }
    if (!in_array('qris_expired_at', $existing)) {
        $toAdd[] = "ADD COLUMN `qris_expired_at` datetime DEFAULT NULL AFTER `qris_qr`";
    }
    if (!in_array('paid_at', $existing)) {
        $toAdd[] = "ADD COLUMN `paid_at` datetime DEFAULT NULL AFTER `qris_expired_at`";
    }

    if (!empty($toAdd)) {
        $sql = 'ALTER TABLE `orders` ' . implode(', ', $toAdd);
        $pdo->exec($sql);
    }
} catch (Exception $e) {
    // Diamkan saja agar tidak mengganggu flow; log bisa ditambahkan jika diperlukan
}
?>


