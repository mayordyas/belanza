<?php
// Get current page for active navigation
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));

// Determine base path based on current directory
$base_path = '';
if ($current_dir === 'pages') {
    $base_path = '../';
} elseif ($current_dir === 'auth') {
    $base_path = '../';
} elseif ($current_dir === 'admin') {
    $base_path = '../';
}
?>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?php echo $base_path; ?>index.php">
            <i class="fas fa-store me-2"></i>Toko Online
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'index.php') ? 'active' : ''; ?>" href="<?php echo $base_path; ?>index.php">
                        <i class="fas fa-home me-1"></i>Home
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'products.php') ? 'active' : ''; ?>" href="<?php echo $base_path; ?>pages/products.php">
                        <i class="fas fa-box me-1"></i>Produk
                    </a>
                </li>
                <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] == 'admin'): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="adminDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-cog me-1"></i>Admin
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="<?php echo $base_path; ?>admin/dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a></li>
                        <li><a class="dropdown-item" href="<?php echo $base_path; ?>admin/manage_products.php">
                            <i class="fas fa-box me-2"></i>Kelola Produk
                        </a></li>
                        <li><a class="dropdown-item" href="<?php echo $base_path; ?>admin/orders.php">
                            <i class="fas fa-shopping-cart me-2"></i>Pesanan
                        </a></li>
                        <li><a class="dropdown-item" href="<?php echo $base_path; ?>admin/users.php">
                            <i class="fas fa-users me-2"></i>Pengguna
                        </a></li>
                    </ul>
                </li>
                <?php endif; ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'contact.php') ? 'active' : ''; ?>" href="<?php echo $base_path; ?>pages/contact.php">
                        <i class="fas fa-envelope me-1"></i>Kontak
                    </a>
                </li>
            </ul>
            
            <!-- Search Form (visible on larger screens) -->
            <form class="d-flex me-3 d-none d-lg-flex" action="<?php echo $base_path; ?>pages/products.php" method="GET">
                <div class="input-group" style="width: 280px;">
                    <input class="form-control form-control-sm" type="search" name="search" placeholder="Cari produk..." aria-label="Search" value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" id="navbar-search">
                    <button class="btn btn-outline-light btn-sm" type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </form>
            
            <ul class="navbar-nav">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <!-- Cart for customers only -->
                    <?php if ($_SESSION['role'] == 'customer'): ?>
                    <li class="nav-item">
                        <a class="nav-link position-relative <?php echo ($current_page == 'cart.php') ? 'active' : ''; ?>" href="<?php echo $base_path; ?>pages/cart.php" id="cart-link">
                            <i class="fas fa-shopping-cart me-1"></i>Keranjang
                            <span class="badge bg-danger position-absolute cart-counter" id="cart-count" style="font-size: 0.7rem; display: none;">0</span>
                        </a>
                    </li>
                    
                    <!-- Quick Cart Preview (dropdown) -->
                    <li class="nav-item dropdown d-none d-lg-block">
                        <a class="nav-link dropdown-toggle" href="#" id="cartPreviewDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false" title="Preview Keranjang">
                            <i class="fas fa-eye me-1"></i>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end cart-preview-dropdown" style="width: 350px; max-height: 400px; overflow-y: auto;">
                            <div class="dropdown-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Keranjang Anda</h6>
                                <button class="btn btn-sm btn-outline-danger" onclick="clearCartFromNav()" title="Kosongkan keranjang">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                            <div class="dropdown-divider"></div>
                            <div id="cart-preview-items">
                                <div class="text-center text-muted py-3">
                                    <i class="fas fa-shopping-cart fa-2x mb-2"></i>
                                    <p class="mb-0">Keranjang kosong</p>
                                </div>
                            </div>
                            <div class="dropdown-divider"></div>
                            <div class="dropdown-item-text">
                                <div class="d-flex justify-content-between mb-2">
                                    <strong>Total:</strong>
                                    <strong class="text-primary" id="cart-preview-total">Rp 0</strong>
                                </div>
                                <div class="d-grid gap-2">
                                    <a href="<?php echo $base_path; ?>pages/cart.php" class="btn btn-primary btn-sm">
                                        <i class="fas fa-shopping-cart me-1"></i>Lihat Keranjang
                                    </a>
                                    <a href="<?php echo $base_path; ?>pages/checkout.php" class="btn btn-success btn-sm" id="quick-checkout-btn" style="display: none;">
                                        <i class="fas fa-credit-card me-1"></i>Checkout Cepat
                                    </a>
                                </div>
                            </div>
                        </div>
                    </li>
                    <?php endif; ?>
                    
                    <!-- Notifications (for all users) -->
                    <li class="nav-item dropdown">
                        <a class="nav-link position-relative" href="#" id="notificationDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false" title="Notifikasi">
                            <i class="fas fa-bell me-1"></i>
                            <span class="badge bg-warning position-absolute notification-counter" id="notification-count" style="font-size: 0.7rem; display: none;">0</span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end" style="width: 320px;">
                            <div class="dropdown-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Notifikasi</h6>
                                <button class="btn btn-sm btn-outline-secondary" id="markAllReadBtn">Tandai Dibaca</button>
                            </div>
                            <div class="dropdown-divider"></div>
                            <div id="notification-list">
                                <div class="dropdown-item-text text-center text-muted py-3">
                                    <i class="fas fa-bell-slash fa-2x mb-2"></i>
                                    <p class="mb-0">Tidak ada notifikasi</p>
                                </div>
                            </div>
                        </div>
                    </li>
                    
                    <!-- User Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user me-1"></i>
                            <?php echo htmlspecialchars($_SESSION['username']); ?>
                            <?php if ($_SESSION['role'] == 'admin'): ?>
                                <span class="badge bg-warning text-dark ms-1">Admin</span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <h6 class="dropdown-header">
                                    <i class="fas fa-user me-2"></i><?php echo htmlspecialchars($_SESSION['full_name']); ?>
                                </h6>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            
                            <?php if ($_SESSION['role'] == 'customer'): ?>
                            <li><a class="dropdown-item" href="<?php echo $base_path; ?>pages/profile.php">
                                <i class="fas fa-user-edit me-2"></i>Profil Saya
                            </a></li>
                            <li><a class="dropdown-item" href="<?php echo $base_path; ?>pages/orders.php">
                                <i class="fas fa-shopping-bag me-2"></i>Pesanan Saya
                            </a></li>
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <?php endif; ?>
                            
                            <?php if ($_SESSION['role'] == 'admin'): ?>
                            <li><a class="dropdown-item" href="<?php echo $base_path; ?>admin/dashboard.php">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard Admin
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <?php endif; ?>
                            
                            <li><a class="dropdown-item text-danger" href="<?php echo $base_path; ?>auth/logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <!-- Guest User Menu -->
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_page == 'login.php') ? 'active' : ''; ?>" href="<?php echo $base_path; ?>auth/login.php">
                            <i class="fas fa-sign-in-alt me-1"></i>Login
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_page == 'register.php') ? 'active' : ''; ?>" href="<?php echo $base_path; ?>auth/register.php">
                            <i class="fas fa-user-plus me-1"></i>Daftar
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Mobile Search (visible on smaller screens) -->
<div class="bg-primary d-lg-none">
    <div class="container">
        <form class="py-2" action="<?php echo $base_path; ?>pages/products.php" method="GET">
            <div class="input-group">
                <input class="form-control form-control-sm" type="search" name="search" placeholder="Cari produk..." aria-label="Search" value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                <button class="btn btn-outline-light btn-sm" type="submit">
                    <i class="fas fa-search"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Cart Update Toast -->
<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 9999;">
    <div id="cart-update-toast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="toast-header">
            <i class="fas fa-shopping-cart text-primary me-2"></i>
            <strong class="me-auto">Keranjang</strong>
            <small>Baru saja</small>
            <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div class="toast-body" id="cart-toast-message">
            Item berhasil ditambahkan ke keranjang!
        </div>
    </div>
</div>

<style>
.navbar-nav .nav-link {
    transition: all 0.3s ease;
    border-radius: 5px;
    margin: 0 2px;
}

.navbar-nav .nav-link:hover {
    background-color: rgba(255, 255, 255, 0.1);
    transform: translateY(-1px);
}

.navbar-nav .nav-link.active {
    background-color: rgba(255, 255, 255, 0.2);
    font-weight: 600;
}

.dropdown-menu {
    border: none;
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    border-radius: 10px;
    overflow: hidden;
}

.dropdown-item {
    transition: all 0.3s ease;
    border-radius: 5px;
    margin: 2px 5px;
}

.dropdown-item:hover {
    background-color: #f8f9fa;
    transform: translateX(5px);
}

.cart-counter, .notification-counter {
    animation: pulse 2s infinite;
    top: -5px;
    left: 15px;
}

.cart-preview-dropdown {
    border: none;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
}

.cart-preview-item {
    padding: 8px 16px;
    border-bottom: 1px solid #eee;
    transition: background-color 0.3s ease;
}

.cart-preview-item:hover {
    background-color: #f8f9fa;
}

.cart-preview-item:last-child {
    border-bottom: none;
}

.cart-preview-image-container {
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border-radius: 4px;
    border: 1px solid #dee2e6;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    position: relative;
    transition: all 0.3s ease;
}

.cart-preview-image-container:hover {
    transform: scale(1.05);
    border-color: #007bff;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.cart-preview-image {
    transition: all 0.3s ease;
}

.cart-preview-item img {
    width: 40px;
    height: 40px;
    object-fit: cover;
    border-radius: 5px;
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); }
}

@keyframes bounce {
    0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
    40% { transform: translateY(-10px); }
    60% { transform: translateY(-5px); }
}

.cart-bounce {
    animation: bounce 0.6s ease-in-out;
}

/* Search enhancements */
#navbar-search {
    transition: all 0.3s ease;
}

#navbar-search:focus {
    transform: scale(1.05);
    box-shadow: 0 0 10px rgba(255,255,255,0.3);
}

/* Responsive adjustments */
@media (max-width: 991px) {
    .navbar-nav .nav-link {
        margin: 2px 0;
    }
    
    .navbar-collapse {
        border-top: 1px solid rgba(255, 255, 255, 0.1);
        margin-top: 10px;
        padding-top: 10px;
    }
    
    .cart-counter, .notification-counter {
        position: relative;
        top: 0;
        left: 0;
        margin-left: 5px;
    }
}
</style>

<script>
// Global cart management functions
let navbarCart = [];

// Initialize navbar on page load
document.addEventListener('DOMContentLoaded', function() {
    <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] == 'customer'): ?>
    initializeNavbarCart();
    <?php endif; ?>
    
    // Auto-hide dropdown on mobile after click
    const dropdownItems = document.querySelectorAll('.dropdown-item');
    dropdownItems.forEach(item => {
        item.addEventListener('click', function() {
            const navbar = document.querySelector('.navbar-collapse');
            if (navbar.classList.contains('show')) {
                const navbarToggler = document.querySelector('.navbar-toggler');
                navbarToggler.click();
            }
        });
    });
    
    // Search enhancement
    const searchInput = document.getElementById('navbar-search');
    if (searchInput) {
        searchInput.addEventListener('keyup', function(e) {
            if (e.key === 'Enter') {
                this.form.submit();
            }
        });
    }
});

<?php if (isset($_SESSION['user_id']) && $_SESSION['role'] == 'customer'): ?>
// Cart management functions for customers
function initializeNavbarCart() {
    loadNavbarCartFromServer();
    initializeNotifications();
}

function loadNavbarCartFromServer() {
    fetch('<?php echo $base_path; ?>pages/get_cart_data.php')
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            navbarCart = (data.cart_items || []).map(item => ({
                id: item.id,
                name: item.name,
                price: parseFloat(item.price),
                quantity: parseInt(item.quantity),
                subtotal: parseFloat(item.subtotal),
                image: item.image
            }));
        } else {
            navbarCart = [];
        }
        updateCartCounter();
        updateCartPreview();
    })
    .catch(error => {
        console.error('Error loading navbar cart:', error);
        navbarCart = [];
        updateCartCounter();
        updateCartPreview();
    });
}

function updateCartCounter() {
    const count = navbarCart.reduce((total, item) => total + item.quantity, 0);
    const cartCountElement = document.getElementById('cart-count');
    
    if (cartCountElement) {
        cartCountElement.textContent = count;
        if (count > 0) {
            cartCountElement.style.display = 'inline-block';
            cartCountElement.classList.add('cart-bounce');
            setTimeout(() => cartCountElement.classList.remove('cart-bounce'), 600);
        } else {
            cartCountElement.style.display = 'none';
        }
    }
}

function updateCartPreview() {
    const previewContainer = document.getElementById('cart-preview-items');
    const totalElement = document.getElementById('cart-preview-total');
    const checkoutBtn = document.getElementById('quick-checkout-btn');
    
    if (!previewContainer) return;
    
    if (navbarCart.length === 0) {
        previewContainer.innerHTML = `
            <div class="text-center text-muted py-3">
                <i class="fas fa-shopping-cart fa-2x mb-2"></i>
                <p class="mb-0">Keranjang kosong</p>
            </div>
        `;
        totalElement.textContent = 'Rp 0';
        checkoutBtn.style.display = 'none';
        return;
    }
    
    let previewHTML = '';
    let total = 0;
    
    navbarCart.slice(0, 3).forEach((item, index) => {
        const itemTotal = item.price * item.quantity;
        total += itemTotal;
        
        // Get correct image URL
        let imageUrl = 'https://via.placeholder.com/40x40/f8f9fa/6c757d?text=' + encodeURIComponent(item.name.substring(0,2));
        
        if (item.image && item.image.trim() !== '') {
            // Clean image path
            const cleanImage = item.image.replace(/^\.\//, '');
            
            // Define possible image paths to check
            const imagePaths = [
                '../uploads/products/' + cleanImage.split('/').pop(),
                '../' + cleanImage,
                cleanImage,
                'uploads/products/' + cleanImage.split('/').pop(),
                '../assets/images/products/' + cleanImage.split('/').pop(),
            ];
            
            // Use the first path as default, with fallback
            imageUrl = imagePaths[0];
        }
        
        previewHTML += `
            <div class="cart-preview-item d-flex align-items-center">
                <div class="cart-preview-image-container me-2" style="width: 40px; height: 40px;">
                    <img src="${imageUrl}" 
                         alt="${item.name}" 
                         class="cart-preview-image"
                         style="width: 100%; height: 100%; object-fit: cover; border-radius: 4px;"
                         loading="lazy"
                         onerror="this.onerror=null; this.src='https://via.placeholder.com/40x40/f8f9fa/6c757d?text=${encodeURIComponent(item.name.substring(0,2))}';">
                </div>
                <div class="flex-grow-1">
                    <h6 class="mb-0 small">${item.name.length > 20 ? item.name.substring(0,20) + '...' : item.name}</h6>
                    <small class="text-muted">${item.quantity}x Rp ${number_format(item.price)}</small>
                </div>
                <div class="text-end">
                    <small class="fw-bold text-primary">Rp ${number_format(itemTotal)}</small>
                    <br>
                    <button class="btn btn-sm btn-outline-danger" onclick="removeFromNavCart(${index})" title="Hapus">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        `;
    });
    
    // Calculate total for all items
    total = navbarCart.reduce((total, item) => total + (item.price * item.quantity), 0);
    
    if (navbarCart.length > 3) {
        previewHTML += `
            <div class="text-center text-muted py-2">
                <small>dan ${navbarCart.length - 3} item lainnya...</small>
            </div>
        `;
    }
    
    previewContainer.innerHTML = previewHTML;
    totalElement.textContent = 'Rp ' + number_format(total);
    checkoutBtn.style.display = 'block';
}

function removeFromNavCart(index) {
    if (confirm('Hapus item dari keranjang?')) {
        const productId = navbarCart[index].id;
        
        fetch('<?php echo $base_path; ?>pages/sync_cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=remove&product_id=${productId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadNavbarCartFromServer();
                showCartToast('Item berhasil dihapus dari keranjang');
            } else {
                showCartToast('Gagal menghapus item dari keranjang');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showCartToast('Terjadi kesalahan saat menghapus item');
        });
    }
}

function clearCartFromNav() {
    if (confirm('Kosongkan seluruh keranjang?')) {
        fetch('<?php echo $base_path; ?>pages/sync_cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=clear'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadNavbarCartFromServer();
                showCartToast('Keranjang berhasil dikosongkan');
            } else {
                showCartToast('Gagal mengosongkan keranjang');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showCartToast('Terjadi kesalahan saat mengosongkan keranjang');
        });
    }
}

function showCartToast(message) {
    const toastElement = document.getElementById('cart-update-toast');
    const messageElement = document.getElementById('cart-toast-message');
    
    messageElement.textContent = message;
    
    const toast = new bootstrap.Toast(toastElement);
    toast.show();
}

// Function to be called from other pages when cart is updated
function refreshNavbarCart() {
    loadNavbarCartFromServer();
}

// Make functions globally available
window.updateCartCounter = updateCartCounter;
window.refreshNavbarCart = refreshNavbarCart;
window.showCartToast = showCartToast;

// Notifications for customers
function initializeNotifications() {
    fetch('<?php echo $base_path; ?>pages/get_notifications.php')
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                renderNotifications(data.notifications, data.unread);
            }
        })
        .catch(() => {});

    const dropdown = document.getElementById('notificationDropdown');
    if (dropdown) {
        dropdown.addEventListener('show.bs.dropdown', function() {
            // Refresh when opening
            initializeNotifications();
        });
    }

    const markAll = document.getElementById('markAllReadBtn');
    if (markAll) {
        markAll.addEventListener('click', function() {
            fetch('<?php echo $base_path; ?>pages/mark_notifications.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: ''
            }).then(() => initializeNotifications());
        });
    }
}

function renderNotifications(notifs, unread) {
    const list = document.getElementById('notification-list');
    const badge = document.getElementById('notification-count');
    if (!list || !badge) return;

    if (!notifs || notifs.length === 0) {
        list.innerHTML = `
            <div class="dropdown-item-text text-center text-muted py-3">
                <i class="fas fa-bell-slash fa-2x mb-2"></i>
                <p class="mb-0">Tidak ada notifikasi</p>
            </div>`;
        badge.style.display = 'none';
        return;
    }

    let html = '';
    notifs.forEach(n => {
        const created = new Date(n.created_at).toLocaleString('id-ID');
        html += `
            <a href="${n.link || '#'}" class="dropdown-item d-flex align-items-start ${n.is_read == 0 ? 'bg-light' : ''}" data-id="${n.id}">
                <div class="me-2"><i class="fas fa-info-circle text-primary"></i></div>
                <div class="flex-grow-1">
                    <div class="fw-bold">${escapeHtml(n.title)}</div>
                    <div class="small text-muted">${escapeHtml(n.message)}</div>
                    <small class="text-muted">${created}</small>
                </div>
            </a>`;
    });
    list.innerHTML = html;

    // Set badge
    if (unread > 0) {
        badge.textContent = unread;
        badge.style.display = 'inline-block';
    } else {
        badge.style.display = 'none';
    }

    // Mark single notification as read on click
    list.querySelectorAll('a.dropdown-item').forEach(item => {
        item.addEventListener('click', function(e) {
            const id = this.getAttribute('data-id');
            if (id) {
                fetch('<?php echo $base_path; ?>pages/mark_notifications.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'id=' + encodeURIComponent(id)
                }).then(() => initializeNotifications());
            }
        });
    });
}

function escapeHtml(str) {
    if (typeof str !== 'string') return '';
    return str
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

<?php endif; ?>

// Number formatting function
function number_format(number) {
    return new Intl.NumberFormat('id-ID').format(number);
}

// Smooth scroll for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});
</script>