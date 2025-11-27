<?php
/**
 * ================================================================
 * STOKPRO - Admin Panel Header Layout
 * Tüm admin sayfalarında kullanılan üst kısım
 * ================================================================
 */

// db.php dahil et (henüz dahil edilmediyse)
if (!function_exists('db')) {
    require_once __DIR__ . '/../../db.php';
}

// Oturum kontrolü (login sayfası hariç)
$currentPage = basename($_SERVER['PHP_SELF']);
if ($currentPage !== 'login.php') {
    requireLogin();
}

// Admin bilgisi
$admin = getCurrentAdmin();

// Kritik stok sayısı (bildirim için)
$criticalStockCount = 0;
if (isLoggedIn()) {
    $stmt = db()->query("SELECT COUNT(*) FROM products WHERE quantity <= min_stock AND is_active = 1");
    $criticalStockCount = $stmt->fetchColumn();
}

// Sayfa başlığı
$pageTitle = $pageTitle ?? 'Dashboard';
$pageDescription = $pageDescription ?? 'Depo Envanter ve Stok Yönetim Sistemi';
?>
<!DOCTYPE html>
<html lang="tr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= clean($pageDescription) ?>">
    <meta name="theme-color" content="#ffffff">
    <meta name="csrf-token" content="<?= generateCSRFToken() ?>">
    
    <title><?= clean($pageTitle) ?> - <?= APP_NAME ?></title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="../assets/img/logo.svg">
    
    <!-- Google Fonts - Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    
    <!-- Ana Stil -->
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <!-- Tema JS (FOUC önleme için head'de) -->
    <script src="../assets/js/theme.js"></script>
</head>
<body>
    <div class="admin-wrapper">
        <?php 
        // Login sayfasında sidebar/topbar gösterme
        if ($currentPage !== 'login.php'): 
            include __DIR__ . '/sidebar.php';
        ?>
        
        <!-- Mobil Overlay -->
        <div class="mobile-overlay"></div>
        
        <!-- Ana İçerik Alanı -->
        <div class="main-content">
            <?php include __DIR__ . '/topbar.php'; ?>
            
            <div class="content-area">
                <?php 
                // Flash mesaj varsa göster
                $flash = getFlash();
                if ($flash): 
                ?>
                <div data-flash='<?= json_encode($flash) ?>'></div>
                <?php endif; ?>
        <?php endif; ?>

