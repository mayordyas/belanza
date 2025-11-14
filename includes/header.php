<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'Toko Online'; ?></title>
    
    <?php if (isset($_SESSION['user_id'])): ?>
    <meta name="user-id" content="<?php echo $_SESSION['user_id']; ?>">
    <meta name="user-role" content="<?php echo $_SESSION['role']; ?>">
    <?php endif; ?>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    
    <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] == 'admin'): ?>
    <!-- Push Notifications untuk Admin -->
    <script src="/belanza/assets/js/push-notifications.js"></script>
    <script src="/belanza/assets/js/admin-notifications.js"></script>
    <?php endif; ?>
</head>
<body>