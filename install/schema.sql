-- ================================================================
-- DEPO ENVANTER VE STOK YÖNETİM SİSTEMİ
-- Database Schema - MySQL
-- Versiyon: 1.0
-- ================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+03:00";

-- ================================================================
-- Veritabanı Oluşturma
-- ================================================================
CREATE DATABASE IF NOT EXISTS `stok_yonetim` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `stok_yonetim`;

-- ================================================================
-- Tablo: admins - Yönetici Kullanıcıları
-- ================================================================
CREATE TABLE `admins` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `fullname` VARCHAR(100) DEFAULT NULL,
    `email` VARCHAR(100) DEFAULT NULL,
    `role` ENUM('admin', 'staff') NOT NULL DEFAULT 'staff',
    `avatar` VARCHAR(255) DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `last_login` DATETIME DEFAULT NULL,
    `login_attempts` INT UNSIGNED DEFAULT 0,
    `locked_until` DATETIME DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_username` (`username`),
    INDEX `idx_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- Tablo: categories - Ürün Kategorileri
-- ================================================================
CREATE TABLE `categories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(100) DEFAULT NULL,
    `description` TEXT DEFAULT NULL,
    `color` VARCHAR(7) DEFAULT '#6366f1',
    `icon` VARCHAR(50) DEFAULT 'folder',
    `sort_order` INT UNSIGNED DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_title` (`title`),
    INDEX `idx_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- Tablo: suppliers - Tedarikçiler
-- ================================================================
CREATE TABLE `suppliers` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(150) NOT NULL,
    `code` VARCHAR(20) DEFAULT NULL,
    `contact_person` VARCHAR(100) DEFAULT NULL,
    `phone` VARCHAR(20) DEFAULT NULL,
    `email` VARCHAR(100) DEFAULT NULL,
    `address` TEXT DEFAULT NULL,
    `city` VARCHAR(50) DEFAULT NULL,
    `country` VARCHAR(50) DEFAULT 'Türkiye',
    `tax_number` VARCHAR(20) DEFAULT NULL,
    `website` VARCHAR(255) DEFAULT NULL,
    `notes` TEXT DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_name` (`name`),
    INDEX `idx_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- Tablo: products - Ürünler
-- ================================================================
CREATE TABLE `products` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(200) NOT NULL,
    `category_id` INT UNSIGNED DEFAULT NULL,
    `supplier_id` INT UNSIGNED DEFAULT NULL,
    `sku` VARCHAR(50) DEFAULT NULL UNIQUE,
    `barcode` VARCHAR(50) DEFAULT NULL,
    `quantity` INT NOT NULL DEFAULT 0,
    `min_stock` INT UNSIGNED DEFAULT 10,
    `max_stock` INT UNSIGNED DEFAULT NULL,
    `unit` VARCHAR(20) DEFAULT 'adet',
    `purchase_price` DECIMAL(12,2) DEFAULT 0.00,
    `sale_price` DECIMAL(12,2) DEFAULT 0.00,
    `tax_rate` DECIMAL(5,2) DEFAULT 18.00,
    `weight` DECIMAL(10,3) DEFAULT NULL,
    `dimensions` VARCHAR(50) DEFAULT NULL,
    `location` VARCHAR(100) DEFAULT NULL,
    `image` VARCHAR(255) DEFAULT NULL,
    `description` TEXT DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_name` (`name`),
    INDEX `idx_sku` (`sku`),
    INDEX `idx_barcode` (`barcode`),
    INDEX `idx_category` (`category_id`),
    INDEX `idx_supplier` (`supplier_id`),
    INDEX `idx_quantity` (`quantity`),
    CONSTRAINT `fk_product_category` FOREIGN KEY (`category_id`) 
        REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_product_supplier` FOREIGN KEY (`supplier_id`) 
        REFERENCES `suppliers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- Tablo: stock_movements - Stok Hareketleri
-- ================================================================
CREATE TABLE `stock_movements` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `product_id` INT UNSIGNED NOT NULL,
    `admin_id` INT UNSIGNED DEFAULT NULL,
    `type` ENUM('in', 'out') NOT NULL,
    `qty` INT NOT NULL,
    `previous_qty` INT DEFAULT NULL,
    `new_qty` INT DEFAULT NULL,
    `unit_price` DECIMAL(12,2) DEFAULT NULL,
    `reference` VARCHAR(100) DEFAULT NULL,
    `note` TEXT DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_product` (`product_id`),
    INDEX `idx_type` (`type`),
    INDEX `idx_created_at` (`created_at`),
    CONSTRAINT `fk_movement_product` FOREIGN KEY (`product_id`) 
        REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_movement_admin` FOREIGN KEY (`admin_id`) 
        REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- Tablo: activity_logs - Aktivite Logları
-- ================================================================
CREATE TABLE `activity_logs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `admin_id` INT UNSIGNED DEFAULT NULL,
    `action` VARCHAR(50) NOT NULL,
    `target_table` VARCHAR(50) DEFAULT NULL,
    `target_id` INT UNSIGNED DEFAULT NULL,
    `old_data` JSON DEFAULT NULL,
    `new_data` JSON DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `user_agent` VARCHAR(255) DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_admin` (`admin_id`),
    INDEX `idx_action` (`action`),
    INDEX `idx_target` (`target_table`, `target_id`),
    INDEX `idx_created_at` (`created_at`),
    CONSTRAINT `fk_log_admin` FOREIGN KEY (`admin_id`) 
        REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- Tablo: settings - Sistem Ayarları
-- ================================================================
CREATE TABLE `settings` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `setting_key` VARCHAR(50) NOT NULL UNIQUE,
    `setting_value` TEXT DEFAULT NULL,
    `setting_type` ENUM('text', 'number', 'boolean', 'json', 'file') DEFAULT 'text',
    `description` VARCHAR(255) DEFAULT NULL,
    `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE INDEX `idx_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- Tablo: api_tokens - API Erişim Tokenları
-- ================================================================
CREATE TABLE `api_tokens` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `admin_id` INT UNSIGNED DEFAULT NULL,
    `token` VARCHAR(64) NOT NULL UNIQUE,
    `name` VARCHAR(100) DEFAULT NULL,
    `permissions` JSON DEFAULT NULL,
    `last_used_at` DATETIME DEFAULT NULL,
    `expires_at` DATETIME DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_token` (`token`),
    INDEX `idx_admin` (`admin_id`),
    CONSTRAINT `fk_token_admin` FOREIGN KEY (`admin_id`) 
        REFERENCES `admins` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- Varsayılan Veriler
-- ================================================================

-- Admin kullanıcı (şifre: admin123)
INSERT INTO `admins` (`username`, `password`, `fullname`, `email`, `role`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sistem Yöneticisi', 'admin@example.com', 'admin'),
('staff', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Depo Personeli', 'staff@example.com', 'staff');

-- Örnek kategoriler
INSERT INTO `categories` (`title`, `slug`, `color`, `icon`) VALUES
('Elektronik', 'elektronik', '#3b82f6', 'cpu'),
('Giyim', 'giyim', '#ec4899', 'shirt'),
('Gıda', 'gida', '#22c55e', 'apple'),
('Ofis Malzemeleri', 'ofis-malzemeleri', '#f59e0b', 'briefcase'),
('Mobilya', 'mobilya', '#8b5cf6', 'home'),
('Kozmetik', 'kozmetik', '#f43f5e', 'heart'),
('Spor', 'spor', '#06b6d4', 'activity'),
('Oyuncak', 'oyuncak', '#fbbf24', 'puzzle');

-- Örnek tedarikçiler
INSERT INTO `suppliers` (`name`, `code`, `contact_person`, `phone`, `email`, `address`, `city`) VALUES
('ABC Elektronik Ltd.', 'SUP001', 'Ahmet Yılmaz', '0212 555 1234', 'info@abcelektronik.com', 'Organize Sanayi Bölgesi No:15', 'İstanbul'),
('XYZ Tekstil A.Ş.', 'SUP002', 'Mehmet Demir', '0232 444 5678', 'satis@xyztekstil.com', 'Atatürk Cad. No:45', 'İzmir'),
('Mega Gıda San. Tic.', 'SUP003', 'Fatma Kaya', '0312 333 9012', 'siparis@megagida.com', 'OSB 2. Cadde No:8', 'Ankara'),
('Global Import Export', 'SUP004', 'Ali Öztürk', '0216 777 3456', 'contact@globalimport.com', 'Merter İş Merkezi Kat:5', 'İstanbul');

-- Örnek ürünler
INSERT INTO `products` (`name`, `category_id`, `supplier_id`, `sku`, `barcode`, `quantity`, `min_stock`, `unit`, `purchase_price`, `sale_price`, `location`, `description`) VALUES
('Kablosuz Mouse', 1, 1, 'ELK-001', '8690001000001', 150, 20, 'adet', 85.00, 149.90, 'Raf A-01', 'Ergonomik tasarımlı kablosuz mouse'),
('Mekanik Klavye', 1, 1, 'ELK-002', '8690001000002', 75, 15, 'adet', 320.00, 549.90, 'Raf A-02', 'RGB aydınlatmalı mekanik klavye'),
('USB Hub 4 Port', 1, 1, 'ELK-003', '8690001000003', 200, 30, 'adet', 45.00, 89.90, 'Raf A-03', '4 portlu USB 3.0 hub'),
('Laptop Standı', 1, 1, 'ELK-004', '8690001000004', 8, 10, 'adet', 120.00, 199.90, 'Raf A-04', 'Alüminyum laptop standı'),
('Pamuklu T-Shirt', 2, 2, 'GYM-001', '8690002000001', 500, 50, 'adet', 35.00, 79.90, 'Raf B-01', '%100 pamuk basic t-shirt'),
('Kot Pantolon', 2, 2, 'GYM-002', '8690002000002', 3, 20, 'adet', 150.00, 299.90, 'Raf B-02', 'Slim fit kot pantolon'),
('Zeytinyağı 1L', 3, 3, 'GDA-001', '8690003000001', 120, 25, 'adet', 85.00, 129.90, 'Raf C-01', 'Naturel sızma zeytinyağı'),
('Bal 500g', 3, 3, 'GDA-002', '8690003000002', 80, 15, 'adet', 95.00, 149.90, 'Raf C-02', 'Organik çiçek balı'),
('A4 Fotokopi Kağıdı', 4, 4, 'OFS-001', '8690004000001', 1000, 100, 'paket', 45.00, 69.90, 'Raf D-01', '500 yaprak 80gr A4 kağıt'),
('Tükenmez Kalem', 4, 4, 'OFS-002', '8690004000002', 5, 200, 'adet', 2.50, 5.90, 'Raf D-02', 'Mavi mürekkepli tükenmez kalem');

-- Örnek stok hareketleri
INSERT INTO `stock_movements` (`product_id`, `admin_id`, `type`, `qty`, `previous_qty`, `new_qty`, `note`, `created_at`) VALUES
(1, 1, 'in', 100, 50, 150, 'Yeni sipariş teslim alındı', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(2, 1, 'in', 50, 25, 75, 'Tedarikçiden mal girişi', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(3, 1, 'out', 20, 220, 200, 'Müşteri siparişi', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(4, 1, 'out', 2, 10, 8, 'Satış', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(5, 1, 'in', 200, 300, 500, 'Toplu alım', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(6, 1, 'out', 17, 20, 3, 'Toptan satış', NOW()),
(10, 1, 'out', 195, 200, 5, 'Ofis ihtiyaçları', NOW());

-- Sistem ayarları
INSERT INTO `settings` (`setting_key`, `setting_value`, `setting_type`, `description`) VALUES
('company_name', 'StokPro Depo Yönetimi', 'text', 'Şirket/Sistem Adı'),
('company_logo', NULL, 'file', 'Şirket logosu'),
('currency', 'TRY', 'text', 'Para birimi'),
('currency_symbol', '₺', 'text', 'Para birimi sembolü'),
('low_stock_threshold', '10', 'number', 'Düşük stok uyarı eşiği'),
('date_format', 'd.m.Y', 'text', 'Tarih formatı'),
('time_format', 'H:i', 'text', 'Saat formatı'),
('items_per_page', '25', 'number', 'Sayfa başına öğe sayısı'),
('enable_barcode', '1', 'boolean', 'Barkod sistemi aktif'),
('enable_notifications', '1', 'boolean', 'Bildirimler aktif'),
('primary_color', '#6366f1', 'text', 'Ana tema rengi'),
('tax_rate', '18', 'number', 'Varsayılan KDV oranı');

COMMIT;

