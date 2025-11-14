<?php
session_start();
include '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$action = $_POST['action'] ?? '';

if ($action == 'add_account') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Username dan password harus diisi']);
        exit;
    }
    
    try {
        // Check user credentials
        $stmt = $pdo->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND status = 'active'");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Initialize switched accounts array if not exists
            if (!isset($_SESSION['switched_accounts'])) {
                $_SESSION['switched_accounts'] = [];
            }
            
            // Check if account already added
            $account_exists = false;
            foreach ($_SESSION['switched_accounts'] as $account) {
                if ($account['user_id'] == $user['id']) {
                    $account_exists = true;
                    break;
                }
            }
            
            if (!$account_exists && $user['id'] != $_SESSION['user_id']) {
                // Add account to switched accounts
                $_SESSION['switched_accounts'][] = [
                    'user_id' => $user['id'],
                    'username' => $user['username'],
                    'full_name' => $user['full_name'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                    'profile_photo' => $user['profile_photo']
                ];
                
                echo json_encode([
                    'success' => true, 
                    'message' => 'Akun berhasil ditambahkan untuk switching'
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Akun sudah ada atau sama dengan akun aktif']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Username/email atau password salah']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan sistem']);
    }
    
} elseif ($action == 'switch_to') {
    $target_user_id = $_POST['user_id'] ?? '';
    
    if (empty($target_user_id)) {
        echo json_encode(['success' => false, 'message' => 'User ID tidak valid']);
        exit;
    }
    
    // Store current account in switched accounts if not already there
    if (!isset($_SESSION['switched_accounts'])) {
        $_SESSION['switched_accounts'] = [];
    }
    
    // Add current account to switched accounts
    $current_account_exists = false;
    foreach ($_SESSION['switched_accounts'] as $account) {
        if ($account['user_id'] == $_SESSION['user_id']) {
            $current_account_exists = true;
            break;
        }
    }
    
    if (!$current_account_exists) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $current_user = $stmt->fetch();
            
            if ($current_user) {
                $_SESSION['switched_accounts'][] = [
                    'user_id' => $current_user['id'],
                    'username' => $current_user['username'],
                    'full_name' => $current_user['full_name'],
                    'email' => $current_user['email'],
                    'role' => $current_user['role'],
                    'profile_photo' => $current_user['profile_photo']
                ];
            }
        } catch (PDOException $e) {
            // Continue anyway
        }
    }
    
    // Find target account in switched accounts
    $target_account = null;
    foreach ($_SESSION['switched_accounts'] as $index => $account) {
        if ($account['user_id'] == $target_user_id) {
            $target_account = $account;
            // Remove from switched accounts array
            unset($_SESSION['switched_accounts'][$index]);
            $_SESSION['switched_accounts'] = array_values($_SESSION['switched_accounts']);
            break;
        }
    }
    
    if ($target_account) {
        // Switch to target account
        $_SESSION['user_id'] = $target_account['user_id'];
        $_SESSION['username'] = $target_account['username'];
        $_SESSION['full_name'] = $target_account['full_name'];
        $_SESSION['email'] = $target_account['email'];
        $_SESSION['role'] = $target_account['role'];
        
        $redirect = ($target_account['role'] == 'admin') ? '/belanza/admin/dashboard.php' : '/belanza/index.php';
        
        echo json_encode([
            'success' => true, 
            'message' => 'Berhasil beralih ke akun ' . $target_account['username'],
            'redirect' => $redirect
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Akun tidak ditemukan']);
    }
    
} elseif ($action == 'remove_account') {
    $target_user_id = $_POST['user_id'] ?? '';
    
    if (empty($target_user_id)) {
        echo json_encode(['success' => false, 'message' => 'User ID tidak valid']);
        exit;
    }
    
    if (isset($_SESSION['switched_accounts'])) {
        foreach ($_SESSION['switched_accounts'] as $index => $account) {
            if ($account['user_id'] == $target_user_id) {
                unset($_SESSION['switched_accounts'][$index]);
                $_SESSION['switched_accounts'] = array_values($_SESSION['switched_accounts']);
                echo json_encode(['success' => true, 'message' => 'Akun berhasil dihapus dari daftar switching']);
                exit;
            }
        }
    }
    
    echo json_encode(['success' => false, 'message' => 'Akun tidak ditemukan']);
    
} else {
    echo json_encode(['success' => false, 'message' => 'Action tidak valid']);
}
?>
