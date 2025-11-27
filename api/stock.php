<?php
/**
 * ================================================================
 * STOKPRO - Stock Movements API
 * RESTful API endpoint for stock operations
 * ================================================================
 */

require_once __DIR__ . '/../db.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Token');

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
        SELECT at.*, a.username, a.id as admin_id
        FROM api_tokens at 
        JOIN admins a ON at.admin_id = a.id 
        WHERE at.token = ? AND at.is_active = 1 AND (at.expires_at IS NULL OR at.expires_at > NOW())
    ");
    $stmt->execute([$token]);
    $tokenData = $stmt->fetch();
    
    if (!$tokenData) {
        jsonError('Geçersiz veya süresi dolmuş token', 401);
    }
    
    $stmt = db()->prepare("UPDATE api_tokens SET last_used_at = NOW() WHERE id = ?");
    $stmt->execute([$tokenData['id']]);
    
    return $tokenData;
}

$method = $_SERVER['REQUEST_METHOD'];
$path = trim($_SERVER['PATH_INFO'] ?? '', '/');
$pathParts = explode('/', $path);
$action = $pathParts[0] ?? '';

try {
    switch ($method) {
        // GET /api/stock - Stok hareketlerini listele
        // GET /api/stock?product_id=X - Ürüne göre filtrele
        case 'GET':
            $page = max(1, (int)($_GET['page'] ?? 1));
            $limit = min(100, max(1, (int)($_GET['limit'] ?? 25)));
            $offset = ($page - 1) * $limit;
            $productId = (int)($_GET['product_id'] ?? 0);
            $type = $_GET['type'] ?? '';
            
            $where = ["1=1"];
            $params = [];
            
            if ($productId) {
                $where[] = "sm.product_id = ?";
                $params[] = $productId;
            }
            
            if ($type && in_array($type, ['in', 'out'])) {
                $where[] = "sm.type = ?";
                $params[] = $type;
            }
            
            $whereClause = implode(' AND ', $where);
            
            // Toplam
            $stmt = db()->prepare("SELECT COUNT(*) FROM stock_movements sm WHERE {$whereClause}");
            $stmt->execute($params);
            $total = $stmt->fetchColumn();
            
            // Hareketler
            $stmt = db()->prepare("
                SELECT sm.*, p.name as product_name, p.sku, a.fullname as admin_name
                FROM stock_movements sm
                JOIN products p ON sm.product_id = p.id
                LEFT JOIN admins a ON sm.admin_id = a.id
                WHERE {$whereClause}
                ORDER BY sm.created_at DESC
                LIMIT {$limit} OFFSET {$offset}
            ");
            $stmt->execute($params);
            $movements = $stmt->fetchAll();
            
            jsonSuccess([
                'movements' => $movements,
                'pagination' => [
                    'total' => (int)$total,
                    'page' => $page,
                    'limit' => $limit,
                    'total_pages' => ceil($total / $limit)
                ]
            ]);
            break;
        
        // POST /api/stock/add - Stok girişi
        // POST /api/stock/remove - Stok çıkışı
        case 'POST':
            $tokenData = validateApiToken();
            
            if (!in_array($action, ['add', 'remove'])) {
                jsonError('Geçersiz işlem. Kullanım: /api/stock/add veya /api/stock/remove', 400);
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            $productId = (int)($input['product_id'] ?? 0);
            $qty = (int)($input['qty'] ?? 0);
            $note = trim($input['note'] ?? '');
            
            if (!$productId) {
                jsonError('Ürün ID gerekli', 400);
            }
            
            if ($qty <= 0) {
                jsonError('Miktar 0\'dan büyük olmalı', 400);
            }
            
            // Ürünü getir
            $stmt = db()->prepare("SELECT id, name, quantity FROM products WHERE id = ? AND is_active = 1");
            $stmt->execute([$productId]);
            $product = $stmt->fetch();
            
            if (!$product) {
                jsonError('Ürün bulunamadı', 404);
            }
            
            $type = $action === 'add' ? 'in' : 'out';
            $previousQty = $product['quantity'];
            $newQty = $type === 'in' ? $previousQty + $qty : $previousQty - $qty;
            
            if ($newQty < 0) {
                jsonError("Yetersiz stok. Mevcut: {$previousQty}", 400);
            }
            
            db()->beginTransaction();
            
            try {
                // Stok hareketi ekle
                $stmt = db()->prepare("
                    INSERT INTO stock_movements (product_id, admin_id, type, qty, previous_qty, new_qty, note)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $productId,
                    $tokenData['admin_id'],
                    $type,
                    $qty,
                    $previousQty,
                    $newQty,
                    $note ?: null
                ]);
                
                $movementId = db()->lastInsertId();
                
                // Ürün stokunu güncelle
                $stmt = db()->prepare("UPDATE products SET quantity = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$newQty, $productId]);
                
                db()->commit();
                
                jsonSuccess([
                    'movement_id' => $movementId,
                    'product_id' => $productId,
                    'type' => $type,
                    'qty' => $qty,
                    'previous_qty' => $previousQty,
                    'new_qty' => $newQty
                ], $type === 'in' ? 'Stok girişi başarılı' : 'Stok çıkışı başarılı');
                
            } catch (Exception $e) {
                db()->rollBack();
                throw $e;
            }
            break;
        
        default:
            jsonError('Desteklenmeyen HTTP metodu', 405);
    }
} catch (PDOException $e) {
    error_log("API Error: " . $e->getMessage());
    jsonError('Veritabanı hatası', 500);
}

