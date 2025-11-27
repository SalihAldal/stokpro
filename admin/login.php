<?php
/**
 * ================================================================
 * STOKPRO - Admin Giriş Sayfası
 * Kullanıcı kimlik doğrulama
 * ================================================================
 */

require_once __DIR__ . '/../db.php';

// Zaten giriş yapmışsa dashboard'a yönlendir
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$username = '';

// Form gönderildi mi?
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF kontrolü
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Güvenlik doğrulaması başarısız. Lütfen tekrar deneyin.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($username) || empty($password)) {
            $error = 'Kullanıcı adı ve şifre zorunludur.';
        } else {
            try {
                // Kullanıcıyı bul
                $stmt = db()->prepare("
                    SELECT id, username, password, fullname, role, is_active, login_attempts, locked_until 
                    FROM admins 
                    WHERE username = ?
                ");
                $stmt->execute([$username]);
                $user = $stmt->fetch();
                
                if (!$user) {
                    $error = 'Kullanıcı adı veya şifre hatalı.';
                } elseif (!$user['is_active']) {
                    $error = 'Bu hesap devre dışı bırakılmış.';
                } elseif ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
                    $remainingTime = ceil((strtotime($user['locked_until']) - time()) / 60);
                    $error = "Hesap kilitli. {$remainingTime} dakika sonra tekrar deneyin.";
                } elseif (!verifyPassword($password, $user['password'])) {
                    // Başarısız giriş sayısını artır
                    $attempts = $user['login_attempts'] + 1;
                    $lockedUntil = null;
                    
                    // 5 başarısız denemeden sonra hesabı kilitle
                    if ($attempts >= 5) {
                        $lockedUntil = date('Y-m-d H:i:s', strtotime('+15 minutes'));
                        $attempts = 0;
                    }
                    
                    $stmt = db()->prepare("UPDATE admins SET login_attempts = ?, locked_until = ? WHERE id = ?");
                    $stmt->execute([$attempts, $lockedUntil, $user['id']]);
                    
                    $error = 'Kullanıcı adı veya şifre hatalı.';
                    
                    if ($lockedUntil) {
                        $error .= ' Hesabınız 15 dakika süreyle kilitlendi.';
                    }
                } else {
                    // Başarılı giriş
                    $_SESSION['admin_id'] = $user['id'];
                    $_SESSION['admin_role'] = $user['role'];
                    $_SESSION['admin_username'] = $user['username'];
                    
                    // Login attempts sıfırla ve son giriş zamanını güncelle
                    $stmt = db()->prepare("
                        UPDATE admins 
                        SET login_attempts = 0, locked_until = NULL, last_login = NOW() 
                        WHERE id = ?
                    ");
                    $stmt->execute([$user['id']]);
                    
                    // Aktivite logu
                    logActivity('login', 'admins', $user['id']);
                    
                    // Yönlendir
                    $redirect = $_GET['redirect'] ?? 'dashboard.php';
                    header('Location: ' . $redirect);
                    exit;
                }
            } catch (PDOException $e) {
                error_log("Login Error: " . $e->getMessage());
                $error = 'Bir hata oluştu. Lütfen tekrar deneyin.';
            }
        }
    }
}

$pageTitle = 'Giriş Yap';
?>
<!DOCTYPE html>
<html lang="tr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#ffffff">
    <meta name="csrf-token" content="<?= generateCSRFToken() ?>">
    
    <title><?= $pageTitle ?> - <?= APP_NAME ?></title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="../assets/img/logo.svg">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Stil -->
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <!-- Tema JS -->
    <script src="../assets/js/theme.js"></script>
</head>
<body>
    <div class="login-page">
        <div class="login-container">
            <div class="login-card">
                <!-- Logo -->
                <div class="login-logo">
                    <svg xmlns="http://www.w3.org/2000/svg" width="60" height="60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--accent)">
                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                        <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                        <line x1="12" y1="22.08" x2="12" y2="12"></line>
                    </svg>
                    <h1>StokPro</h1>
                    <p>Depo Envanter ve Stok Yönetimi</p>
                </div>
                
                <!-- Hata Mesajı -->
                <?php if ($error): ?>
                <div class="alert alert-danger">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="15" y1="9" x2="9" y2="15"></line>
                        <line x1="9" y1="9" x2="15" y2="15"></line>
                    </svg>
                    <span><?= clean($error) ?></span>
                </div>
                <?php endif; ?>
                
                <!-- Login Formu -->
                <form method="POST" action="" data-validate>
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    
                    <div class="form-group">
                        <label class="form-label" for="username">Kullanıcı Adı</label>
                        <div class="input-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                            <input 
                                type="text" 
                                id="username" 
                                name="username" 
                                class="input" 
                                placeholder="Kullanıcı adınızı girin"
                                value="<?= clean($username) ?>"
                                data-rules="required"
                                autocomplete="username"
                                autofocus
                            >
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="password">Şifre</label>
                        <div class="input-icon input-icon-right">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="left: 12px; right: auto;">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                class="input" 
                                style="padding-left: 40px;"
                                placeholder="Şifrenizi girin"
                                data-rules="required"
                                autocomplete="current-password"
                            >
                            <button type="button" data-toggle-password="#password" aria-label="Şifreyi göster">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-lg w-full">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                            <polyline points="10 17 15 12 10 7"></polyline>
                            <line x1="15" y1="12" x2="3" y2="12"></line>
                        </svg>
                        Giriş Yap
                    </button>
                </form>
                
                <!-- Tema Toggle -->
                <div class="text-center mt-lg">
                    <button class="btn btn-ghost btn-sm" data-theme-toggle>
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                        </svg>
                        <span>Temayı Değiştir</span>
                    </button>
                </div>
            </div>
            
            <!-- Footer -->
            <div class="text-center mt-lg text-muted" style="font-size: 0.8125rem;">
                <p>&copy; <?= date('Y') ?> <?= APP_NAME ?>. Tüm hakları saklıdır.</p>
                <p class="mt-sm">Demo: admin / admin123</p>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/app.js"></script>
</body>
</html>

