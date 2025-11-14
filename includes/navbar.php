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

<style>
.modern-navbar {
    background: #ffffff;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    padding: 4px 0;
}

.navbar-brand {
    display: flex;
    align-items: center;
    padding: 0;
    margin: 0;
}

.navbar-brand-logo {
    height: 45px;
    width: auto;
    object-fit: contain;
    transition: all 0.3s ease;
    display: block;
}

.navbar-brand-logo:hover {
    transform: scale(1.05);
}
 
.navbar-brand-text {
    color: #2563eb;
    font-weight: 700;
    font-size: 1.05rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-left: 8px;
    line-height: 1;
    display: inline-block;
}

.navbar-nav .nav-link {
    color: #6b7280 !important;
    font-weight: 500;
    padding: 8px 20px !important;
    margin: 0 5px;
    transition: all 0.3s ease;
    text-transform: uppercase;
    font-size: 0.85rem;
    letter-spacing: 0.5px;
}

.navbar-nav .nav-link:hover {
    color: #2563eb !important;
}

.navbar-nav .nav-link.active {
    color: #2563eb !important;
    font-weight: 600;
}

.navbar-toggler {
    border: none;
    padding: 8px;
}

.navbar-toggler:focus {
    box-shadow: none;
}

.navbar-toggler-icon {
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
}

.user-icon {
    color: #6b7280;
    font-size: 1.1rem;
    padding: 8px 12px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.user-icon:hover {
    color: #2563eb;
}

.dropdown-menu {
    border: 1px solid #e8edf2;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    border-radius: 8px;
    padding: 10px;
    margin-top: 10px;
}

.dropdown-item {
    color: #6b7280;
    padding: 10px 15px;
    border-radius: 6px;
    transition: all 0.3s ease;
    font-size: 0.9rem;
}

.dropdown-item:hover {
    background: #f8f9fa;
    color: #2563eb;
}

.dropdown-divider {
    border-color: #e8edf2;
}

.badge {
    background: #ef4444;
    font-size: 0.65rem;
    padding: 3px 6px;
    border-radius: 10px;
    position: absolute;
    top: 0;
    right: 5px;
}


@media (max-width: 991px) {
    .navbar-nav {
        padding: 15px 0;
    }
    
    .navbar-nav .nav-link {
        padding: 12px 20px !important;
        margin: 2px 0;
    }
    
    .user-icon {
        padding: 10px 15px;
    }
}
</style>

<nav class="navbar navbar-expand-lg modern-navbar sticky-top">
    <div class="container">
        <!-- Logo + Brand Text -->
        <a class="navbar-brand" href="<?php echo $base_path; ?>index.php" aria-label="Belanza Home">
            <img src="<?php echo $base_path; ?>assets/images/logo2.png" alt="Logo Toko Online" class="navbar-brand-logo">
            <span class="navbar-brand-text">Belanza</span>
        </a>
        
        <!-- Toggler for mobile -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <!-- Main Menu -->
            <ul class="navbar-nav mx-auto">
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'index.php') ? 'active' : ''; ?>" 
                       href="<?php echo $base_path; ?>index.php">Home</a>
                </li>
                
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'products.php') ? 'active' : ''; ?>" 
                       href="<?php echo $base_path; ?>pages/products.php">Produk</a>
                </li>
                
                <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] == 'admin'): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        Admin
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="<?php echo $base_path; ?>admin/dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a></li>
                        <li><a class="dropdown-item" href="<?php echo $base_path; ?>admin/manage_products.php">
                            <i class="fas fa-box me-2"></i>Kelola Produk
                        </a></li>
                        <li><a class="dropdown-item" href="<?php echo $base_path; ?>admin/manage_orders.php">
                            <i class="fas fa-shopping-cart me-2"></i>Pesanan
                        </a></li>
                        <li><a class="dropdown-item" href="<?php echo $base_path; ?>admin/users.php">
                            <i class="fas fa-users me-2"></i>Pengguna
                        </a></li>
                        <li><a class="dropdown-item" href="<?php echo $base_path; ?>admin/manage_kontak.php">
                            <i class="fas fa-users me-2"></i>Manage Kontak
                        </a></li>
                        <li><a class="dropdown-item" href="<?php echo $base_path; ?>admin/simple-notification.php">
                            <i class="fas fa-bell me-2"></i>Notifikasi Browser
                        </a></li>
                    </ul>
                </li>
                <?php endif; ?>
                
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'contact.php') ? 'active' : ''; ?>" 
                       href="<?php echo $base_path; ?>pages/contact.php">Kontak</a>
                </li>
            </ul>
            
            <!-- Right Menu -->
            <div class="d-flex align-items-center">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <!-- Cart for customers -->
                    <?php if ($_SESSION['role'] == 'customer'): ?>
                    <a href="<?php echo $base_path; ?>pages/cart.php" class="user-icon position-relative">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="badge" id="cart-count" style="display: none;">0</span>
                    </a>
                    <?php endif; ?>
                    
                    <!-- User Dropdown -->
                    <div class="dropdown">
                        <div class="user-icon d-flex align-items-center" data-bs-toggle="dropdown" style="cursor: pointer;">
                            <?php
                            // Get user profile photo
                            if (isset($_SESSION['user_id'])) {
                                $user_stmt = $pdo->prepare("SELECT profile_photo, username FROM users WHERE id = ?");
                                $user_stmt->execute([$_SESSION['user_id']]);
                                $user_data = $user_stmt->fetch(PDO::FETCH_ASSOC);
                                
                                if ($user_data && $user_data['profile_photo']):
                            ?>
                                <img src="<?php echo $base_path . $user_data['profile_photo']; ?>" 
                                     alt="Profile" 
                                     style="width: 38px; height: 38px; border-radius: 50%; object-fit: cover; border: 2px solid #3B82F6;">
                            <?php else: ?>
                                <div style="width: 38px; height: 38px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 15px; border: 2px solid #3B82F6;">
                                    <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
                                </div>
                            <?php 
                                endif;
                            }
                            ?>
                        </div>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li class="px-3 py-2 d-flex align-items-center">
                                <?php if ($user_data && $user_data['profile_photo']): ?>
                                    <img src="<?php echo $base_path . $user_data['profile_photo']; ?>" 
                                         alt="Profile" 
                                         style="width: 55px; height: 55px; border-radius: 50%; object-fit: cover; border: 2px solid #3B82F6; margin-right: 12px;">
                                <?php else: ?>
                                    <div style="width: 55px; height: 55px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 22px; border: 2px solid #3B82F6; margin-right: 12px;">
                                        <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
                                    <small class="text-muted"><?php echo htmlspecialchars($_SESSION['username']); ?></small>
                                </div>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            
                            <?php if ($_SESSION['role'] == 'customer'): ?>
                            <li><a class="dropdown-item" href="<?php echo $base_path; ?>pages/profile.php">
                                <i class="fas fa-user-edit me-2"></i>Profil Saya
                            </a></li>
                            <li><a class="dropdown-item" href="<?php echo $base_path; ?>pages/orders.php">
                                <i class="fas fa-shopping-bag me-2"></i>Pesanan Saya
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <?php endif; ?>
                            
                            <?php if ($_SESSION['role'] == 'admin'): ?>
                            <li><a class="dropdown-item" href="<?php echo $base_path; ?>pages/profile.php">
                                <i class="fas fa-user-edit me-2"></i>Edit Profil
                            </a></li>
                            <li><a class="dropdown-item" href="<?php echo $base_path; ?>admin/dashboard.php">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard Admin
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <?php endif; ?>
                            
                            <!-- Switch Account Section -->
                            <?php if (isset($_SESSION['switched_accounts']) && !empty($_SESSION['switched_accounts'])): ?>
                            <li class="dropdown-submenu">
                                <a class="dropdown-item d-flex align-items-center justify-content-between" href="#" onclick="toggleSwitchAccounts(event)">
                                    <span><i class="fas fa-exchange-alt me-2"></i>Switch Account</span>
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                                <ul class="dropdown-menu submenu" id="switchAccountsMenu" style="display: none;">
                                    <?php foreach ($_SESSION['switched_accounts'] as $account): ?>
                                    <li>
                                        <a class="dropdown-item d-flex align-items-center justify-content-between" 
                                           href="#" onclick="switchToAccount(<?php echo $account['user_id']; ?>, '<?php echo htmlspecialchars($account['username']); ?>')">
                                            <div class="d-flex align-items-center">
                                                <?php if ($account['profile_photo']): ?>
                                                    <img src="<?php echo $base_path . $account['profile_photo']; ?>" 
                                                         alt="Profile" 
                                                         style="width: 30px; height: 30px; border-radius: 50%; object-fit: cover; margin-right: 8px;">
                                                <?php else: ?>
                                                    <div style="width: 30px; height: 30px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; font-size: 12px; margin-right: 8px;">
                                                        <?php echo strtoupper(substr($account['username'], 0, 1)); ?>
                                                    </div>
                                                <?php endif; ?>
                                                <div>
                                                    <div class="fw-bold" style="font-size: 13px;"><?php echo htmlspecialchars($account['full_name']); ?></div>
                                                    <small class="text-muted" style="font-size: 11px;"><?php echo htmlspecialchars($account['role']); ?></small>
                                                </div>
                                            </div>
                                            <button class="btn btn-sm btn-outline-danger" style="font-size: 10px; padding: 2px 6px;" 
                                                    onclick="removeAccount(event, <?php echo $account['user_id']; ?>)" title="Remove">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </a>
                                    </li>
                                    <?php endforeach; ?>
                                </ul>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <?php endif; ?>
                            
                            <li><a class="dropdown-item" href="#" onclick="showAddAccountModal()">
                                <i class="fas fa-plus me-2"></i>Add Account
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            
                            <li><a class="dropdown-item text-danger" href="<?php echo $base_path; ?>auth/logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <!-- Login/Register for guests -->
                    <a href="<?php echo $base_path; ?>auth/login.php" class="btn btn-outline-primary btn-sm me-2">
                        Login
                    </a>
                    <a href="<?php echo $base_path; ?>auth/register.php" class="btn btn-primary btn-sm">
                        Register
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<script>

<?php if (isset($_SESSION['user_id']) && $_SESSION['role'] == 'customer'): ?>
// Cart management
let navbarCart = [];

document.addEventListener('DOMContentLoaded', function() {
    loadCartData();
});

function loadCartData() {
    fetch('<?php echo $base_path; ?>pages/get_cart_data.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                navbarCart = (data.cart_items || []).map(item => ({
                    id: item.id,
                    quantity: parseInt(item.quantity)
                }));
            } else {
                navbarCart = [];
            }
            updateCartCounter();
        })
        .catch(error => {
            console.error('Error:', error);
            navbarCart = [];
            updateCartCounter();
        });
}

function updateCartCounter() {
    const count = navbarCart.reduce((total, item) => total + item.quantity, 0);
    const cartBadge = document.getElementById('cart-count');
    
    if (cartBadge) {
        cartBadge.textContent = count;
        cartBadge.style.display = count > 0 ? 'inline-block' : 'none';
    }
}

function refreshNavbarCart() {
    loadCartData();
}

// Make functions globally available
window.refreshNavbarCart = refreshNavbarCart;
window.updateCartCounter = updateCartCounter;
<?php endif; ?>

// Switch Account functionality
function toggleSwitchAccounts(event) {
    event.preventDefault();
    event.stopPropagation();
    const menu = document.getElementById('switchAccountsMenu');
    menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
}

function switchToAccount(userId, username) {
    createAndShowSwitchModal(userId, username);
}

function createAndShowSwitchModal(userId, username) {
    
    // Remove existing modal
    const existing = document.getElementById('switchConfirmModal');
    if (existing) existing.remove();
    
    // Create new modal
    const modal = document.createElement('div');
    modal.id = 'switchConfirmModal';
    modal.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.7);
        z-index: 9999;
        display: flex;
        align-items: center;
        justify-content: center;
    `;
    
    modal.innerHTML = `
        <div style="
            background: white;
            border-radius: 20px;
            padding: 40px;
            max-width: 450px;
            width: 90%;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        ">
            <div style="
                width: 80px;
                height: 80px;
                background: linear-gradient(135deg, #3B82F6 0%, #2563EB 100%);
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                margin: 0 auto 20px;
            ">
                <i class="fas fa-exchange-alt" style="font-size: 2.5rem; color: white;"></i>
            </div>
            <h4 style="color: #212529; font-weight: 700; font-size: 1.75rem; margin-bottom: 15px;">
                Switch Account
            </h4>
            <p style="color: #6c757d; font-size: 1rem; line-height: 1.6; margin-bottom: 25px;">
                Are you sure you want to switch to account <strong style="color: #3B82F6;">${username}</strong>?
            </p>
            <div style="display: flex; gap: 15px; justify-content: center;">
                <button onclick="closeSwitchModal()" style="
                    background: #f8f9fa;
                    color: #6c757d;
                    border: 2px solid #dee2e6;
                    padding: 12px 30px;
                    border-radius: 12px;
                    font-size: 1rem;
                    font-weight: 600;
                    cursor: pointer;
                    min-width: 120px;
                ">
                    <i class="fas fa-times me-2"></i>Cancel
                </button>
                <button onclick="doSwitchAccount(${userId}, '${username}')" style="
                    background: linear-gradient(135deg, #3B82F6 0%, #2563EB 100%);
                    color: white;
                    border: none;
                    padding: 12px 30px;
                    border-radius: 12px;
                    font-size: 1rem;
                    font-weight: 600;
                    cursor: pointer;
                    min-width: 120px;
                    box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
                ">
                    <i class="fas fa-check me-2"></i>Switch
                </button>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    document.body.style.overflow = 'hidden';
    
    // Close on outside click
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            closeSwitchModal();
        }
    });
}

function closeSwitchModal() {
    const modal = document.getElementById('switchConfirmModal');
    if (modal) {
        modal.remove();
        document.body.style.overflow = 'auto';
    }
}

function doSwitchAccount(userId, username) {
    closeSwitchModal();
    confirmSwitchAccountDirect(userId, username);
}


function confirmSwitchAccountDirect(userId, username) {
    const formData = new FormData();
    formData.append('action', 'switch_to');
    formData.append('user_id', userId);
    
    fetch('<?php echo $base_path; ?>auth/switch_account.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast(data.message, 'success');
            setTimeout(() => {
                window.location.href = data.redirect;
            }, 1000);
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Terjadi kesalahan sistem', 'error');
    });
}

function removeAccount(event, userId) {
    event.preventDefault();
    event.stopPropagation();
    
    if (confirm('Remove this account from switch list?')) {
        const formData = new FormData();
        formData.append('action', 'remove_account');
        formData.append('user_id', userId);
        
        fetch('<?php echo $base_path; ?>auth/switch_account.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast(data.message, 'success');
                setTimeout(() => {
                    location.reload();
                }, 1000);
            } else {
                showToast(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('Terjadi kesalahan sistem', 'error');
        });
    }
}

function showAddAccountModal() {
    // Create modal if it doesn't exist
    let modal = document.getElementById('addAccountModal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'addAccountModal';
        modal.className = 'modal fade';
        modal.innerHTML = `
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-plus me-2"></i>Add Account for Switching
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <form id="addAccountForm">
                            <div class="mb-3">
                                <label for="switchUsername" class="form-label">Username/Email</label>
                                <input type="text" class="form-control" id="switchUsername" required>
                            </div>
                            <div class="mb-3">
                                <label for="switchPassword" class="form-label">Password</label>
                                <input type="password" class="form-control" id="switchPassword" required>
                            </div>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                Enter credentials for the account you want to add for quick switching.
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" onclick="addAccountForSwitching()">
                            <i class="fas fa-plus me-2"></i>Add Account
                        </button>
                    </div>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
    }
    
    // Show modal
    const bsModal = new bootstrap.Modal(modal);
    bsModal.show();
}

function addAccountForSwitching() {
    const username = document.getElementById('switchUsername').value;
    const password = document.getElementById('switchPassword').value;
    
    if (!username || !password) {
        showToast('Please fill in all fields', 'error');
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'add_account');
    formData.append('username', username);
    formData.append('password', password);
    
    fetch('<?php echo $base_path; ?>auth/switch_account.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast(data.message, 'success');
            bootstrap.Modal.getInstance(document.getElementById('addAccountModal')).hide();
            setTimeout(() => {
                location.reload();
            }, 1000);
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Terjadi kesalahan sistem', 'error');
    });
}

function showToast(message, type) {
    // Create toast container if it doesn't exist
    let toastContainer = document.querySelector('.toast-container');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.className = 'toast-container position-fixed bottom-0 end-0 p-3';
        toastContainer.style.zIndex = '1055';
        document.body.appendChild(toastContainer);
    }
    
    // Create toast
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${type === 'success' ? 'success' : 'danger'} border-0`;
    toast.setAttribute('role', 'alert');
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'} me-2"></i>
                ${message}
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    
    toastContainer.appendChild(toast);
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
    
    // Remove toast after it's hidden
    toast.addEventListener('hidden.bs.toast', () => {
        toast.remove();
    });
}

// Close submenu when clicking outside
document.addEventListener('click', function(event) {
    const switchMenu = document.getElementById('switchAccountsMenu');
    if (switchMenu && !event.target.closest('.dropdown-submenu')) {
        switchMenu.style.display = 'none';
    }
});
</script>