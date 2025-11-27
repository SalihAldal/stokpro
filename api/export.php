<?php
/**
 * ================================================================
 * STOKPRO - Veri Export API
 * CSV ve rapor export işlemleri
 * ================================================================
 */

require_once __DIR__ . '/../db.php';

// Session kontrolü (admin panelden erişim için)
if (!isLoggedIn()) {
    header('Location: ../admin/login.php');
    exit;
}

$type = $_GET['type'] ?? 'products';

// CSV header'ları
function outputCSV($filename, $headers, $data) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // BOM for UTF-8
    echo "\xEF\xBB\xBF";
    
    $output = fopen('php://output', 'w');
    
    // Header satırı
    fputcsv($output, $headers, ';');
    
    // Veri satırları
    foreach ($data as $row) {
        fputcsv($output, $row, ';');
    }
    
    fclose($output);
    exit;
}

switch ($type) {
    case 'products':
        $products = db()->query("
            SELECT p.id, p.name, p.sku, p.barcode, c.title as category, s.name as supplier,
                   p.quantity, p.min_stock, p.unit, p.purchase_price, p.sale_price,
                   p.location, p.description, p.created_at
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE p.is_active = 1
            ORDER BY p.name
        ")->fetchAll(PDO::FETCH_NUM);
        
        $headers = ['ID', 'Ürün Adı', 'SKU', 'Barkod', 'Kategori', 'Tedarikçi', 
                    'Stok', 'Min. Stok', 'Birim', 'Alış Fiyatı', 'Satış Fiyatı', 
                    'Konum', 'Açıklama', 'Eklenme Tarihi'];
        
        $filename = 'urunler_' . date('Y-m-d_H-i') . '.csv';
        
        logActivity('export', 'products', null, null, ['count' => count($products)]);
        
        outputCSV($filename, $headers, $products);
        break;
    
    case 'movements':
        $productId = (int)($_GET['product_id'] ?? 0);
        
        $where = "1=1";
        $params = [];
        
        if ($productId) {
            $where = "sm.product_id = ?";
            $params[] = $productId;
        }
        
        $stmt = db()->prepare("
            SELECT sm.id, p.name as product_name, p.sku, 
                   CASE sm.type WHEN 'in' THEN 'Giriş' ELSE 'Çıkış' END as type,
                   sm.qty, sm.previous_qty, sm.new_qty, sm.note,
                   a.fullname as admin_name, sm.created_at
            FROM stock_movements sm
            JOIN products p ON sm.product_id = p.id
            LEFT JOIN admins a ON sm.admin_id = a.id
            WHERE {$where}
            ORDER BY sm.created_at DESC
        ");
        $stmt->execute($params);
        $movements = $stmt->fetchAll(PDO::FETCH_NUM);
        
        $headers = ['ID', 'Ürün', 'SKU', 'Tür', 'Miktar', 'Önceki Stok', 
                    'Yeni Stok', 'Not', 'İşlemi Yapan', 'Tarih'];
        
        $filename = 'stok_hareketleri_' . date('Y-m-d_H-i') . '.csv';
        
        logActivity('export', 'stock_movements', null, null, ['count' => count($movements)]);
        
        outputCSV($filename, $headers, $movements);
        break;
    
    case 'categories':
        $categories = db()->query("
            SELECT c.id, c.title, c.description, c.color,
                   COUNT(p.id) as product_count, c.created_at
            FROM categories c
            LEFT JOIN products p ON c.id = p.category_id AND p.is_active = 1
            WHERE c.is_active = 1
            GROUP BY c.id
            ORDER BY c.title
        ")->fetchAll(PDO::FETCH_NUM);
        
        $headers = ['ID', 'Kategori', 'Açıklama', 'Renk', 'Ürün Sayısı', 'Eklenme Tarihi'];
        
        $filename = 'kategoriler_' . date('Y-m-d_H-i') . '.csv';
        
        outputCSV($filename, $headers, $categories);
        break;
    
    case 'suppliers':
        $suppliers = db()->query("
            SELECT s.id, s.name, s.code, s.contact_person, s.phone, s.email,
                   s.address, s.city, COUNT(p.id) as product_count, s.created_at
            FROM suppliers s
            LEFT JOIN products p ON s.id = p.supplier_id AND p.is_active = 1
            WHERE s.is_active = 1
            GROUP BY s.id
            ORDER BY s.name
        ")->fetchAll(PDO::FETCH_NUM);
        
        $headers = ['ID', 'Tedarikçi', 'Kod', 'Yetkili', 'Telefon', 'E-posta',
                    'Adres', 'Şehir', 'Ürün Sayısı', 'Eklenme Tarihi'];
        
        $filename = 'tedarikciler_' . date('Y-m-d_H-i') . '.csv';
        
        outputCSV($filename, $headers, $suppliers);
        break;
    
    case 'critical_stock':
        $products = db()->query("
            SELECT p.id, p.name, p.sku, c.title as category, p.quantity, 
                   p.min_stock, p.unit, s.name as supplier, s.phone as supplier_phone
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE p.is_active = 1 AND p.quantity <= p.min_stock
            ORDER BY p.quantity ASC
        ")->fetchAll(PDO::FETCH_NUM);
        
        $headers = ['ID', 'Ürün', 'SKU', 'Kategori', 'Stok', 'Min. Stok', 
                    'Birim', 'Tedarikçi', 'Tedarikçi Tel'];
        
        $filename = 'kritik_stok_raporu_' . date('Y-m-d_H-i') . '.csv';
        
        outputCSV($filename, $headers, $products);
        break;
    
    default:
        header('Location: ../admin/settings.php');
        exit;
}

