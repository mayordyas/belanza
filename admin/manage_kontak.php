<?php
session_start();
include '../config/database.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$page_title = 'Kelola Pesan Kontak - Admin Panel';

// Handle reply submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reply_message'])) {
    $message_id = (int)$_POST['message_id'];
    $admin_reply = trim($_POST['admin_reply']);
    
    if (!empty($admin_reply)) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("UPDATE contact_messages SET admin_reply = ?, status = 'replied', replied_by = ?, replied_at = NOW() WHERE id = ?");
            $stmt->execute([$admin_reply, $_SESSION['user_id'], $message_id]);
            $pdo->commit();
            $success_message = "Balasan berhasil dikirim!";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error_message = "Gagal mengirim balasan: " . $e->getMessage();
        }
    }
}

// Handle mark as read
if (isset($_GET['mark_read'])) {
    $message_id = (int)$_GET['mark_read'];
    try {
        $stmt = $pdo->prepare("UPDATE contact_messages SET status = 'read' WHERE id = ? AND status = 'unread'");
        $stmt->execute([$message_id]);
        $success_message = "Pesan berhasil ditandai sebagai dibaca!";
    } catch (PDOException $e) {
        $error_message = "Gagal menandai pesan: " . $e->getMessage();
    }
}

// Handle delete message
if (isset($_GET['delete'])) {
    $message_id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM contact_messages WHERE id = ?");
        $stmt->execute([$message_id]);
        $success_message = "Pesan berhasil dihapus!";
    } catch (PDOException $e) {
        $error_message = "Gagal menghapus pesan: " . $e->getMessage();
    }
}

// Pagination and filtering
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$where_conditions = [];
$params = [];

if ($status_filter !== 'all') {
    $where_conditions[] = "cm.status = ?";
    $params[] = $status_filter;
}

if (!empty($search)) {
    $where_conditions[] = "(cm.name LIKE ? OR cm.email LIKE ? OR cm.message LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

$count_sql = "SELECT COUNT(*) FROM contact_messages cm $where_clause";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_messages = $count_stmt->fetchColumn();
$total_pages = ceil($total_messages / $limit);

$sql = "SELECT cm.*, 
               u.full_name as user_full_name, 
               admin.full_name as admin_name
        FROM contact_messages cm 
        LEFT JOIN users u ON cm.user_id = u.id 
        LEFT JOIN users admin ON cm.replied_by = admin.id 
        $where_clause 
        ORDER BY cm.created_at DESC 
        LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stats_sql = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'unread' THEN 1 ELSE 0 END) as unread,
    SUM(CASE WHEN status = 'read' THEN 1 ELSE 0 END) as `read`,
    SUM(CASE WHEN status = 'replied' THEN 1 ELSE 0 END) as replied
    FROM contact_messages";
$stats = $pdo->query($stats_sql)->fetch(PDO::FETCH_ASSOC);

include '../includes/header.php';
include '../includes/navbar.php';
?>
    
<style>
/* Page Background */
body {
    background: #E9ECEF;
    min-height: 100vh;
}

/* Page Header */
.page-header {
    background: #FFFFFF;
    border-bottom: 2px solid rgba(59, 130, 246, 0.3);
    padding: 40px 0;
    margin-bottom: 40px;
    text-align: center;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.page-header h1 {
    color: #2563EB;
    font-weight: 700;
    font-size: 2rem;
    margin-bottom: 8px;
}

.page-header p {
    color: #6c757d;
    font-size: 1rem;
}

/* Alert Styles */
.alert {
    background: #FFFFFF;
    border: 1px solid rgba(59, 130, 246, 0.3);
    border-radius: 8px;
    margin-bottom: 30px;
}

.alert-success {
    border-color: #28A745;
    background-color: #F0FFF4;
}

.alert-danger {
    border-color: #FF6B6B;
    background-color: #FFF5F5;
}

/* Statistics Cards */
.stats-card {
    background: #FFFFFF;
    border: 1px solid rgba(59, 130, 246, 0.3);
    border-radius: 12px;
    padding: 25px;
    text-align: center;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
    height: 100%;
}

.stats-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 24px rgba(59, 130, 246, 0.2);
    border-color: #3B82F6;
}

.stats-number {
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
}

.stats-label {
    color: #6c757d;
    font-size: 0.875rem;
    text-transform: uppercase;
    font-weight: 600;
}

.stats-total { color: #3B82F6; }
.stats-unread { color: #FF6B6B; }
.stats-read { color: #FFC107; }
.stats-replied { color: #28A745; }

/* Filters Card */
.filters-card {
    background: #FFFFFF;
    border: 1px solid rgba(59, 130, 246, 0.3);
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 30px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

/* Messages Card */
.messages-card {
    background: #FFFFFF;
    border: 1px solid rgba(59, 130, 246, 0.3);
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    overflow: hidden;
}

.message-item {
    padding: 25px;
    border-bottom: 1px solid #DEE2E6;
    transition: all 0.3s ease;
}

.message-item:hover {
    background: #F8F9FA;
}

.message-item:last-child {
    border-bottom: none;
}

.message-item.unread {
    background: #FFF5F5;
    border-left: 4px solid #FF6B6B;
}

.message-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 1rem;
    gap: 1rem;
    flex-wrap: wrap;
}

.message-sender {
    font-weight: 700;
    font-size: 1.1rem;
    color: #212529;
}

.message-id {
    background: #3B82F6;
    color: white;
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    display: inline-block;
    margin-bottom: 0.5rem;
}

.status-badge {
    padding: 0.375rem 0.875rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
}

.status-unread {
    background: #FFF5F5;
    color: #FF6B6B;
    border: 1px solid #FF6B6B;
}

.status-read {
    background: #FFF9E6;
    color: #FFC107;
    border: 1px solid #FFC107;
}

.status-replied {
    background: #F0FFF4;
    color: #28A745;
    border: 1px solid #28A745;
}

.message-content {
    color: #212529;
    line-height: 1.7;
    margin-bottom: 1rem;
}

.message-reply {
    background: #F0FFF4;
    border-left: 4px solid #28A745;
    padding: 1rem;
    border-radius: 0 8px 8px 0;
    margin-top: 1rem;
}

.reply-form {
    margin-top: 1rem;
    padding: 1.5rem;
    background: #F8F9FA;
    border-radius: 8px;
}

/* Form Styles */
.form-label {
    color: #212529;
    font-weight: 600;
    margin-bottom: 8px;
    font-size: 0.95rem;
}

.form-control,
.form-select {
    background-color: #FFFFFF;
    border: 1px solid #DEE2E6;
    color: #212529;
    border-radius: 8px;
    transition: all 0.3s ease;
    padding: 10px 12px;
    font-size: 0.95rem;
}

.form-control:focus,
.form-select:focus {
    border-color: #3B82F6;
    box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25);
}

/* Buttons */
.btn {
    padding: 0.625rem 1.25rem;
    border-radius: 8px;
    border: none;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.9rem;
}

.btn-primary {
    background: #3B82F6;
    color: white;
}

.btn-primary:hover {
    background: #2563EB;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
}

.btn-success {
    background: #28A745;
    color: white;
}

.btn-success:hover {
    background: #218838;
    transform: translateY(-2px);
}

.btn-warning {
    background: #FFC107;
    color: #212529;
}

.btn-warning:hover {
    background: #e0a800;
    transform: translateY(-2px);
}

.btn-danger {
    background: #FF6B6B;
    color: white;
}

.btn-danger:hover {
    background: #e74c3c;
    transform: translateY(-2px);
}

/* Pagination */
.pagination {
    display: flex;
    justify-content: center;
    gap: 0.5rem;
    margin-top: 2rem;
}

.page-link {
    padding: 0.625rem 1rem;
    background: white;
    border: 1px solid #DEE2E6;
    color: #212529;
    text-decoration: none;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.page-link:hover,
.page-link.active {
    background: #3B82F6;
    color: white;
    border-color: #3B82F6;
    transform: translateY(-2px);
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 4rem 2rem;
}

.empty-state i {
    font-size: 4rem;
    opacity: 0.3;
    color: #6c757d;
}

.empty-state h3 {
    margin-top: 1.5rem;
    color: #212529;
}

.empty-state p {
    color: #6c757d;
}

/* Responsive */
@media (max-width: 768px) {
    .page-header {
        padding: 30px 0;
        margin-bottom: 30px;
    }
    
    .page-header h1 {
        font-size: 1.5rem;
    }
    
    .message-item {
        padding: 1.5rem;
    }
    
    .message-header {
        flex-direction: column;
    }
    
    .stats-number {
        font-size: 2rem;
    }
}
</style>

<div class="page-header">
    <div class="container">
        <h1><i class="fas fa-user-shield me-2"></i>Kelola Pesan Kontak</h1>
        <p>Panel Admin - Manajemen Pesan dari Pelanggan</p>
    </div>
</div>

<div class="container mt-4 mb-5">
    <?php if (isset($success_message)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if (isset($error_message)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-4">
            <div class="stats-card">
                <div class="stats-number stats-total"><?php echo number_format($stats['total']); ?></div>
                <div class="stats-label">Total Pesan</div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-4">
            <div class="stats-card">
                <div class="stats-number stats-unread"><?php echo number_format($stats['unread']); ?></div>
                <div class="stats-label">Belum Dibaca</div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-4">
            <div class="stats-card">
                <div class="stats-number stats-read"><?php echo number_format($stats['read']); ?></div>
                <div class="stats-label">Sudah Dibaca</div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-4">
            <div class="stats-card">
                <div class="stats-number stats-replied"><?php echo number_format($stats['replied']); ?></div>
                <div class="stats-label">Sudah Dibalas</div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="filters-card">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Filter Status:</label>
                <select name="status" class="form-select" onchange="this.form.submit();">
                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>Semua</option>
                    <option value="unread" <?php echo $status_filter === 'unread' ? 'selected' : ''; ?>>Belum Dibaca</option>
                    <option value="read" <?php echo $status_filter === 'read' ? 'selected' : ''; ?>>Sudah Dibaca</option>
                    <option value="replied" <?php echo $status_filter === 'replied' ? 'selected' : ''; ?>>Sudah Dibalas</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Cari:</label>
                <input type="text" name="search" class="form-control" 
                       placeholder="Cari nama, email, pesan..." 
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">&nbsp;</label>
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-search"></i>Cari
                </button>
            </div>
        </form>
    </div>

    <!-- Messages -->
    <div class="messages-card">
        <?php if (empty($messages)): ?>
        <div class="empty-state">
            <i class="fas fa-inbox"></i>
            <h3>Tidak Ada Pesan</h3>
            <p>Belum ada pesan yang sesuai dengan filter Anda.</p>
        </div>
        <?php else: ?>
            <?php foreach ($messages as $message): ?>
            <div class="message-item <?php echo $message['status'] === 'unread' ? 'unread' : ''; ?>">
                <div class="message-header">
                    <div>
                        <div class="message-id">#<?php echo str_pad($message['id'], 5, '0', STR_PAD_LEFT); ?></div>
                        <div class="message-sender"><?php echo htmlspecialchars($message['name']); ?></div>
                        <small class="text-muted">
                            <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($message['email']); ?>
                            <span class="mx-2">|</span>
                            <i class="fas fa-clock me-1"></i><?php echo date('d/m/Y H:i', strtotime($message['created_at'])); ?>
                        </small>
                    </div>
                    
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="status-badge status-<?php echo $message['status']; ?>">
                            <?php 
                            if ($message['status'] === 'unread') echo 'Belum Dibaca';
                            elseif ($message['status'] === 'read') echo 'Sudah Dibaca';
                            else echo 'Sudah Dibalas';
                            ?>
                        </span>
                        
                        <?php if ($message['status'] === 'unread'): ?>
                        <a href="?mark_read=<?php echo $message['id']; ?>&page=<?php echo $page; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>" class="btn btn-warning">
                            <i class="fas fa-eye"></i>Baca
                        </a>
                        <?php endif; ?>
                        
                        <?php if ($message['status'] !== 'replied'): ?>
                        <button onclick="showReplyForm(<?php echo $message['id']; ?>)" class="btn btn-primary">
                            <i class="fas fa-reply"></i>Balas
                        </button>
                        <?php endif; ?>
                        
                        <a href="?delete=<?php echo $message['id']; ?>&page=<?php echo $page; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>" 
                           class="btn btn-danger" 
                           onclick="return confirm('Yakin hapus pesan ini?')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </div>

                <div class="message-content">
                    <?php echo nl2br(htmlspecialchars($message['message'])); ?>
                </div>

                <?php if ($message['admin_reply']): ?>
                <div class="message-reply">
                    <div class="fw-bold text-success mb-2">
                        <i class="fas fa-reply me-1"></i>Balasan dari <?php echo htmlspecialchars($message['admin_name'] ?: 'Admin'); ?>
                    </div>
                    <?php echo nl2br(htmlspecialchars($message['admin_reply'])); ?>
                </div>
                <?php endif; ?>

                <div class="reply-form" id="reply-form-<?php echo $message['id']; ?>" style="display: none;">
                    <form method="POST">
                        <input type="hidden" name="message_id" value="<?php echo $message['id']; ?>">
                        <input type="hidden" name="reply_message" value="1">
                        
                        <div class="mb-3">
                            <label class="form-label">Balasan Anda:</label>
                            <textarea name="admin_reply" class="form-control" rows="4" required placeholder="Tuliskan balasan Anda..."></textarea>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-paper-plane"></i>Kirim
                            </button>
                            <button type="button" class="btn btn-danger" onclick="hideReplyForm(<?php echo $message['id']; ?>)">
                                <i class="fas fa-times"></i>Batal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination mb-5">
        <?php if ($page > 1): ?>
        <a href="?page=<?php echo ($page - 1); ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>" class="page-link">
            <i class="fas fa-chevron-left"></i>
        </a>
        <?php endif; ?>

        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
        <a href="?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>" 
           class="page-link <?php echo ($i == $page) ? 'active' : ''; ?>">
            <?php echo $i; ?>
        </a>
        <?php endfor; ?>

        <?php if ($page < $total_pages): ?>
        <a href="?page=<?php echo ($page + 1); ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search); ?>" class="page-link">
            <i class="fas fa-chevron-right"></i>
        </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<script>
function showReplyForm(messageId) {
    document.getElementById('reply-form-' + messageId).style.display = 'block';
}

function hideReplyForm(messageId) {
    document.getElementById('reply-form-' + messageId).style.display = 'none';
}
</script>

<?php include '../includes/footer.php'; ?>