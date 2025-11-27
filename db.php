<?php
/**
 * ================================================================
 * DEPO ENVANTER VE STOK YÖNETİM SİSTEMİ
 * Veritabanı Bağlantısı ve Yardımcı Fonksiyonlar
 * ================================================================
 */

// Hata raporlama (production'da kapatılmalı)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/error.log');

// Session başlat
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Zaman dilimi
date_default_timezone_set('Europe/Istanbul');

// ================================================================
// VERİTABANI YAPILANDIRMASI
// ================================================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'stok_yonetim');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Uygulama sabitleri
define('APP_NAME', 'StokPro');
define('APP_VERSION', '1.0.0');
define('BASE_URL', '/');
define('ADMIN_URL', '/admin/');

// ================================================================
// PDO BAĞLANTISI
// ================================================================
class Database {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
            ];
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log("Database Connection Error: " . $e->getMessage());
            die("Veritabanı bağlantısı kurulamadı. Lütfen yöneticiyle iletişime geçin.");
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->pdo;
    }

    // Klonlamayı engelle
    private function __clone() {}
    
    // Unserialize'ı engelle
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

// Global PDO erişimi için kısayol
function db() {
    return Database::getInstance()->getConnection();
}

// ================================================================
// GÜVENLİK FONKSİYONLARI
// ================================================================

/**
 * CSRF Token oluştur
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * CSRF Token doğrula
 */
function validateCSRFToken($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * XSS koruması için string temizleme
 */
function clean($data) {
    if (is_array($data)) {
        return array_map('clean', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Input temizleme (XSS + trim)
 */
function input($key, $default = '') {
    $value = $_POST[$key] ?? $_GET[$key] ?? $default;
    return clean($value);
}

/**
 * Şifre hash'le
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Şifre doğrula
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// ================================================================
// SESSION & AUTH FONKSİYONLARI
// ================================================================

/**
 * Admin oturumu kontrolü
 */
function isLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

/**
 * Admin bilgilerini getir
 */
function getCurrentAdmin() {
    if (!isLoggedIn()) {
        return null;
    }
    
    static $admin = null;
    if ($admin === null) {
        $stmt = db()->prepare("SELECT id, username, fullname, email, role, avatar FROM admins WHERE id = ?");
        $stmt->execute([$_SESSION['admin_id']]);
        $admin = $stmt->fetch();
    }
    return $admin;
}

/**
 * Yetki kontrolü
 */
function hasRole($role) {
    $admin = getCurrentAdmin();
    if (!$admin) return false;
    
    if ($role === 'admin') {
        return $admin['role'] === 'admin';
    }
    return true; // staff her şeyi görebilir (admin hariç özel sayfalar)
}

/**
 * Login zorunluluğu
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . ADMIN_URL . 'login.php');
        exit;
    }
}

/**
 * Admin rolü zorunluluğu
 */
function requireAdmin() {
    requireLogin();
    if (!hasRole('admin')) {
        header('Location: ' . ADMIN_URL . 'dashboard.php?error=unauthorized');
        exit;
    }
}

// ================================================================
// YARDIMCI FONKSİYONLAR
// ================================================================

/**
 * SKU otomatik oluştur
 */
function generateSKU($prefix = 'PRD') {
    $timestamp = date('ymd');
    $random = strtoupper(substr(uniqid(), -4));
    return $prefix . '-' . $timestamp . '-' . $random;
}

/**
 * Slug oluştur
 */
function slugify($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return empty($text) ? 'n-a' : $text;
}

/**
 * Para formatla
 */
function formatMoney($amount, $symbol = '₺') {
    return $symbol . number_format($amount, 2, ',', '.');
}

/**
 * Tarih formatla
 */
function formatDate($date, $format = 'd.m.Y H:i') {
    if (empty($date)) return '-';
    return date($format, strtotime($date));
}

/**
 * Zaman farkı (örn: "2 saat önce")
 */
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $diff = time() - $time;
    
    if ($diff < 60) return 'Az önce';
    if ($diff < 3600) return floor($diff / 60) . ' dakika önce';
    if ($diff < 86400) return floor($diff / 3600) . ' saat önce';
    if ($diff < 604800) return floor($diff / 86400) . ' gün önce';
    if ($diff < 2592000) return floor($diff / 604800) . ' hafta önce';
    if ($diff < 31536000) return floor($diff / 2592000) . ' ay önce';
    return floor($diff / 31536000) . ' yıl önce';
}

/**
 * Stok durumu badge'i
 */
function stockStatusBadge($quantity, $minStock) {
    if ($quantity <= 0) {
        return '<span class="badge badge-danger">Stok Yok</span>';
    } elseif ($quantity <= $minStock) {
        return '<span class="badge badge-warning">Kritik Stok</span>';
    } elseif ($quantity <= $minStock * 2) {
        return '<span class="badge badge-info">Düşük Stok</span>';
    } else {
        return '<span class="badge badge-success">Yeterli</span>';
    }
}

/**
 * Aktif sayfa kontrolü
 */
function isActivePage($page) {
    $currentPage = basename($_SERVER['PHP_SELF']);
    if (is_array($page)) {
        return in_array($currentPage, $page) ? 'active' : '';
    }
    return $currentPage === $page ? 'active' : '';
}

/**
 * Flash mesaj oluştur
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Flash mesaj göster
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// ================================================================
// LOG FONKSİYONLARI
// ================================================================

/**
 * Aktivite logu kaydet
 */
function logActivity($action, $targetTable = null, $targetId = null, $oldData = null, $newData = null) {
    if (!isLoggedIn()) return;
    
    $stmt = db()->prepare("
        INSERT INTO activity_logs (admin_id, action, target_table, target_id, old_data, new_data, ip_address, user_agent)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $_SESSION['admin_id'],
        $action,
        $targetTable,
        $targetId,
        $oldData ? json_encode($oldData) : null,
        $newData ? json_encode($newData) : null,
        $_SERVER['REMOTE_ADDR'] ?? null,
        $_SERVER['HTTP_USER_AGENT'] ?? null
    ]);
}

// ================================================================
// PAGINATION
// ================================================================

/**
 * Pagination hesapla
 */
function paginate($totalItems, $currentPage = 1, $perPage = 25) {
    $totalPages = ceil($totalItems / $perPage);
    $currentPage = max(1, min($totalPages, (int)$currentPage));
    $offset = ($currentPage - 1) * $perPage;
    
    return [
        'total' => $totalItems,
        'per_page' => $perPage,
        'current_page' => $currentPage,
        'total_pages' => $totalPages,
        'offset' => $offset,
        'has_prev' => $currentPage > 1,
        'has_next' => $currentPage < $totalPages
    ];
}

// ================================================================
// AYARLAR
// ================================================================

/**
 * Ayar değeri getir
 */
function getSetting($key, $default = null) {
    static $settings = null;
    
    if ($settings === null) {
        $stmt = db()->query("SELECT setting_key, setting_value FROM settings");
        $settings = [];
        while ($row = $stmt->fetch()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
    
    return $settings[$key] ?? $default;
}

/**
 * Ayar güncelle
 */
function setSetting($key, $value) {
    $stmt = db()->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
    return $stmt->execute([$value, $key]);
}

// ================================================================
// JSON RESPONSE (API için)
// ================================================================

/**
 * JSON yanıt döndür
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Başarılı JSON yanıt
 */
function jsonSuccess($data = [], $message = 'İşlem başarılı') {
    jsonResponse([
        'success' => true,
        'message' => $message,
        'data' => $data
    ]);
}

/**
 * Hatalı JSON yanıt
 */
function jsonError($message = 'Bir hata oluştu', $statusCode = 400) {
    jsonResponse([
        'success' => false,
        'message' => $message
    ], $statusCode);
}

