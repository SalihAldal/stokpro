<?php
/**
 * ================================================================
 * STOKPRO - Products API
 * RESTful API endpoint for product operations
 * ================================================================
 */

require_once __DIR__ . '/../db.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Token');

// Preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// API Token doğrulama
function validateApiToken() {
    $token = $_SERVER['HTTP_X_API_TOKEN'] ?? $_GET['api_token'] ?? '';
    
    if (empty($token)) {
        jsonError('API token gerekli', 401);
    }
    
    $stmt = db()->prepare("
        SELECT at.*, a.username 
        FROM api_tokens at 
        JOIN admins a ON at.admin_id = a.id 
        WHERE at.token = ? AND at.is_active = 1 AND (at.expires_at IS NULL OR at.expires_at > NOW())
    ");
    $stmt->execute([$token]);
    $tokenData = $stmt->fetch();
    
    if (!$tokenData) {
        jsonError('Geçersiz veya süresi dolmuş token', 401);
    }
    
    // Son kullanım zamanını güncelle
    $stmt = db()->prepare("UPDATE api_tokens SET last_used_at = NOW() WHERE id = ?");
    $stmt->execute([$tokenData['id']]);
    
    return $tokenData;
}

// Request method ve path
$method = $_SERVER['REQUEST_METHOD'];
$path = trim($_SERVER['PATH_INFO'] ?? '', '/');
$pathParts = explode('/', $path);
$productId = isset($pathParts[0]) && is_numeric($pathParts[0]) ? (int)$pathParts[0] : null;

try {
    switch ($method) {
        // GET /api/products - Tüm ürünleri listele
        // GET /api/products/{id} - Tek ürün getir
        case 'GET':
            if ($productId) {
                // Tek ürün
                $stmt = db()->prepare("
                    SELECT p.*, c.title as category_name, s.name as supplier_name
                    FROM products p
                    LEFT JOIN categories c ON p.category_id = c.id
                    LEFT JOIN suppliers s ON p.supplier_id = s.id
                    WHERE p.id = ? AND p.is_active = 1
                ");
                $stmt->execute([$productId]);
                $product = $stmt->fetch();
                
                if (!$product) {
                    jsonError('Ürün bulunamadı', 404);
                }
                
                jsonSuccess($product);
            } else {
                // Tüm ürünler
                $page = max(1, (int)($_GET['page'] ?? 1));
                $limit = min(100, max(1, (int)($_GET['limit'] ?? 25)));
                $offset = ($page - 1) * $limit;
                $search = $_GET['search'] ?? '';
                $category = (int)($_GET['category'] ?? 0);
                
                $where = ["p.is_active = 1"];
                $params = [];
                
                if ($search) {
                    $where[] = "(p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ?)";
                    $params[] = "%{$search}%";
                    $params[] = "%{$search}%";
                    $params[] = "%{$search}%";
                }
                
                if ($category) {
                    $where[] = "p.category_id = ?";
                    $params[] = $category;
                }
                
                $whereClause = implode(' AND ', $where);
                
                // Toplam
                $stmt = db()->prepare("SELECT COUNT(*) FROM products p WHERE {$whereClause}");
                $stmt->execute($params);
                $total = $stmt->fetchColumn();
                
                // Ürünler
                $stmt = db()->prepare("
                    SELECT p.*, c.title as category_name, s.name as supplier_name
                    FROM products p
                    LEFT JOIN categories c ON p.category_id = c.id
                    LEFT JOIN suppliers s ON p.supplier_id = s.id
                    WHERE {$whereClause}
                    ORDER BY p.name ASC
                    LIMIT {$limit} OFFSET {$offset}
                ");
                $stmt->execute($params);
                $products = $stmt->fetchAll();
                
                jsonSuccess([
                    'products' => $products,
                    'pagination' => [
                        'total' => (int)$total,
                        'page' => $page,
                        'limit' => $limit,
                        'total_pages' => ceil($total / $limit)
                    ]
                ]);
            }
            break;
        
        // POST /api/products - Yeni ürün ekle
        case 'POST':
            validateApiToken();
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (empty($input['name'])) {
                jsonError('Ürün adı zorunludur', 400);
            }
            
            $stmt = db()->prepare("
                INSERT INTO products (name, category_id, supplier_id, sku, barcode, quantity, min_stock, unit, purchase_price, sale_price, location, description)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $input['name'],
                $input['category_id'] ?? null,
                $input['supplier_id'] ?? null,
                $input['sku'] ?? null,
                $input['barcode'] ?? null,
                $input['quantity'] ?? 0,
                $input['min_stock'] ?? 10,
                $input['unit'] ?? 'adet',
                $input['purchase_price'] ?? 0,
                $input['sale_price'] ?? 0,
                $input['location'] ?? null,
                $input['description'] ?? null
            ]);
            
            $newId = db()->lastInsertId();
            
            jsonSuccess(['id' => $newId], 'Ürün başarıyla eklendi');
            break;
        
        // PUT /api/products/{id} - Ürün güncelle
        case 'PUT':
            validateApiToken();
            
            if (!$productId) {
                jsonError('Ürün ID gerekli', 400);
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            // Ürün var mı kontrol et
            $stmt = db()->prepare("SELECT id FROM products WHERE id = ?");
            $stmt->execute([$productId]);
            if (!$stmt->fetch()) {
                jsonError('Ürün bulunamadı', 404);
            }
            
            $updateFields = [];
            $params = [];
            
            $allowedFields = ['name', 'category_id', 'supplier_id', 'sku', 'barcode', 'min_stock', 'unit', 'purchase_price', 'sale_price', 'location', 'description'];
            
            foreach ($allowedFields as $field) {
                if (isset($input[$field])) {
                    $updateFields[] = "{$field} = ?";
                    $params[] = $input[$field];
                }
            }
            
            if (empty($updateFields)) {
                jsonError('Güncellenecek alan bulunamadı', 400);
            }
            
            $updateFields[] = "updated_at = NOW()";
            $params[] = $productId;
            
            $stmt = db()->prepare("UPDATE products SET " . implode(', ', $updateFields) . " WHERE id = ?");
            $stmt->execute($params);
            
            jsonSuccess(['id' => $productId], 'Ürün güncellendi');
            break;
        
        // DELETE /api/products/{id} - Ürün sil
        case 'DELETE':
            validateApiToken();
            
            if (!$productId) {
                jsonError('Ürün ID gerekli', 400);
            }
            
            $stmt = db()->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$productId]);
            
            if ($stmt->rowCount() === 0) {
                jsonError('Ürün bulunamadı', 404);
            }
            
            jsonSuccess(null, 'Ürün silindi');
            break;
        
        default:
            jsonError('Desteklenmeyen HTTP metodu', 405);
    }
} catch (PDOException $e) {
    error_log("API Error: " . $e->getMessage());
    jsonError('Veritabanı hatası', 500);
}

