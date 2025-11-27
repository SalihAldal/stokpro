<?php
/**
 * ================================================================
 * STOKPRO - Ürün Listesi
 * Tüm ürünlerin yönetimi
 * ================================================================
 */

$pageTitle = 'Ürünler';
$pageDescription = 'Ürün listesi ve yönetimi';

require_once __DIR__ . '/layout/header.php';

// ================================================================
// FİLTRELER
// ================================================================
$search = input('search');
$categoryId = input('category');
$supplierId = input('supplier');
$stockStatus = input('stock');
$page = max(1, (int)input('page', 1));
$perPage = 25;

// ================================================================
// SİLME İŞLEMİ
// ================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $deleteId = (int)$_POST['delete_id'];
        
        try {
            // Önce ürünün var olduğunu kontrol et
            $stmt = db()->prepare("SELECT id, name FROM products WHERE id = ?");
            $stmt->execute([$deleteId]);
            $product = $stmt->fetch();
            
            if ($product) {
                // Ürünü sil (soft delete yerine is_active = 0 yapabiliriz, ama şimdilik gerçek silme)
                $stmt = db()->prepare("DELETE FROM products WHERE id = ?");
                $stmt->execute([$deleteId]);
                
                logActivity('delete', 'products', $deleteId, $product);
                setFlash('success', 'Ürün başarıyla silindi.');
            }
        } catch (PDOException $e) {
            error_log("Product Delete Error: " . $e->getMessage());
            setFlash('error', 'Ürün silinirken bir hata oluştu.');
        }
        
        header('Location: products.php');
        exit;
    }
}

// ================================================================
// SORGU OLUŞTUR
// ================================================================
$where = ["p.is_active = 1"];
$params = [];

if ($search) {
    $where[] = "(p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

if ($categoryId) {
    $where[] = "p.category_id = ?";
    $params[] = $categoryId;
}

if ($supplierId) {
    $where[] = "p.supplier_id = ?";
    $params[] = $supplierId;
}

if ($stockStatus === 'critical') {
    $where[] = "p.quantity <= p.min_stock";
} elseif ($stockStatus === 'out') {
    $where[] = "p.quantity = 0";
} elseif ($stockStatus === 'low') {
    $where[] = "p.quantity > p.min_stock AND p.quantity <= p.min_stock * 2";
} elseif ($stockStatus === 'ok') {
    $where[] = "p.quantity > p.min_stock * 2";
}

$whereClause = implode(' AND ', $where);

// Toplam sayı
$countQuery = "SELECT COUNT(*) FROM products p WHERE {$whereClause}";
$stmt = db()->prepare($countQuery);
$stmt->execute($params);
$totalProducts = $stmt->fetchColumn();

// Pagination
$pagination = paginate($totalProducts, $page, $perPage);

// Ürünleri getir
$query = "
    SELECT p.*, c.title as category_name, c.color as category_color, s.name as supplier_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN suppliers s ON p.supplier_id = s.id
    WHERE {$whereClause}
    ORDER BY p.created_at DESC
    LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}
";
$stmt = db()->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Kategoriler ve tedarikçiler (filtre için)
$categories = db()->query("SELECT id, title FROM categories WHERE is_active = 1 ORDER BY title")->fetchAll();
$suppliers = db()->query("SELECT id, name FROM suppliers WHERE is_active = 1 ORDER BY name")->fetchAll();
?>

<!-- Sayfa Başlığı -->
<div class="page-header">
    <div>
        <h1 class="page-title">Ürünler</h1>
        <p class="page-subtitle"><?= number_format($totalProducts) ?> ürün listeleniyor</p>
    </div>
    <div class="page-actions">
        <a href="product-add.php" class="btn btn-primary">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            Yeni Ürün Ekle
        </a>
    </div>
</div>

<!-- Filtreler -->
<div class="card mb-lg">
    <div class="card-body">
        <form method="GET" class="filter-bar">
            <!-- Arama -->
            <div class="filter-search">
                <div class="input-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="text" name="search" class="input" placeholder="Ürün adı, SKU veya barkod ara..." value="<?= clean($search) ?>">
                </div>
            </div>
            
            <!-- Kategori -->
            <div class="filter-group">
                <select name="category" class="select" style="min-width: 160px;">
                    <option value="">Tüm Kategoriler</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= $categoryId == $cat['id'] ? 'selected' : '' ?>><?= clean($cat['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Tedarikçi -->
            <div class="filter-group">
                <select name="supplier" class="select" style="min-width: 160px;">
                    <option value="">Tüm Tedarikçiler</option>
                    <?php foreach ($suppliers as $sup): ?>
                    <option value="<?= $sup['id'] ?>" <?= $supplierId == $sup['id'] ? 'selected' : '' ?>><?= clean($sup['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <button type="submit" class="btn btn-secondary">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                </svg>
                Filtrele
            </button>
            
            <?php if ($search || $categoryId || $supplierId || $stockStatus): ?>
            <a href="products.php" class="btn btn-ghost">Temizle</a>
            <?php endif; ?>
        </form>
        
        <!-- Stok Durumu Chip Filtreleri -->
        <div class="chip-group mt-md">
            <a href="products.php<?= $search ? "?search={$search}" : '' ?>" class="chip <?= !$stockStatus ? 'active' : '' ?>">
                Tümü
            </a>
            <a href="products.php?stock=critical<?= $search ? "&search={$search}" : '' ?>" class="chip <?= $stockStatus === 'critical' ? 'active' : '' ?>">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                </svg>
                Kritik Stok
            </a>
            <a href="products.php?stock=out<?= $search ? "&search={$search}" : '' ?>" class="chip <?= $stockStatus === 'out' ? 'active' : '' ?>">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="15" y1="9" x2="9" y2="15"></line>
                    <line x1="9" y1="9" x2="15" y2="15"></line>
                </svg>
                Stok Yok
            </a>
            <a href="products.php?stock=low<?= $search ? "&search={$search}" : '' ?>" class="chip <?= $stockStatus === 'low' ? 'active' : '' ?>">
                Düşük Stok
            </a>
            <a href="products.php?stock=ok<?= $search ? "&search={$search}" : '' ?>" class="chip <?= $stockStatus === 'ok' ? 'active' : '' ?>">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
                Yeterli
            </a>
        </div>
    </div>
</div>

<!-- Ürün Tablosu -->
<div class="card">
    <?php if (empty($products)): ?>
    <div class="empty-state">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
            <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
            <line x1="12" y1="22.08" x2="12" y2="12"></line>
        </svg>
        <p class="empty-state-title">Ürün bulunamadı</p>
        <p class="empty-state-text">
            <?php if ($search || $categoryId || $supplierId || $stockStatus): ?>
            Arama kriterlerinize uygun ürün bulunamadı.
            <?php else: ?>
            Henüz ürün eklenmemiş. İlk ürününüzü ekleyin!
            <?php endif; ?>
        </p>
        <a href="product-add.php" class="btn btn-primary">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            Yeni Ürün Ekle
        </a>
    </div>
    <?php else: ?>
    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr>
                    <th>Ürün</th>
                    <th>Kategori</th>
                    <th>SKU</th>
                    <th>Stok</th>
                    <th>Min. Stok</th>
                    <th>Alış Fiyatı</th>
                    <th>Satış Fiyatı</th>
                    <th>Durum</th>
                    <th style="width: 120px;">İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                <tr>
                    <td>
                        <div style="font-weight: 500;"><?= clean($product['name']) ?></div>
                        <?php if ($product['supplier_name']): ?>
                        <div class="text-muted" style="font-size: 0.75rem;"><?= clean($product['supplier_name']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($product['category_name']): ?>
                        <span class="badge" style="background: <?= $product['category_color'] ?>20; color: <?= $product['category_color'] ?>;">
                            <?= clean($product['category_name']) ?>
                        </span>
                        <?php else: ?>
                        <span class="text-muted">-</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <code style="font-size: 0.8125rem; background: var(--bg); padding: 2px 6px; border-radius: 4px;">
                            <?= clean($product['sku'] ?: '-') ?>
                        </code>
                    </td>
                    <td class="font-medium <?= $product['quantity'] <= $product['min_stock'] ? ($product['quantity'] == 0 ? 'text-danger' : 'text-warning') : '' ?>">
                        <?= number_format($product['quantity']) ?> <?= clean($product['unit']) ?>
                    </td>
                    <td class="text-muted"><?= number_format($product['min_stock']) ?></td>
                    <td><?= formatMoney($product['purchase_price']) ?></td>
                    <td class="font-medium"><?= formatMoney($product['sale_price']) ?></td>
                    <td><?= stockStatusBadge($product['quantity'], $product['min_stock']) ?></td>
                    <td>
                        <div class="actions">
                            <a href="product-edit.php?id=<?= $product['id'] ?>" class="btn btn-ghost btn-icon btn-sm" title="Düzenle">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                </svg>
                            </a>
                            <a href="stock-movements.php?product=<?= $product['id'] ?>" class="btn btn-ghost btn-icon btn-sm" title="Stok Geçmişi">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline>
                                    <polyline points="17 6 23 6 23 12"></polyline>
                                </svg>
                            </a>
                            <button type="button" class="btn btn-ghost btn-icon btn-sm text-danger" title="Sil" onclick="deleteProduct(<?= $product['id'] ?>, '<?= clean(addslashes($product['name'])) ?>')">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="3 6 5 6 21 6"></polyline>
                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                </svg>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <?php if ($pagination['total_pages'] > 1): ?>
    <div class="card-footer">
        <div class="pagination">
            <div class="pagination-info">
                <?= number_format(($pagination['offset'] + 1)) ?> - <?= number_format(min($pagination['offset'] + $perPage, $totalProducts)) ?> / <?= number_format($totalProducts) ?> ürün
            </div>
            <div class="pagination-buttons">
                <?php 
                $queryParams = $_GET;
                unset($queryParams['page']);
                $queryString = http_build_query($queryParams);
                $baseUrl = 'products.php' . ($queryString ? "?{$queryString}&" : '?');
                ?>
                
                <a href="<?= $baseUrl ?>page=1" class="pagination-btn" <?= !$pagination['has_prev'] ? 'disabled' : '' ?>>
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="11 17 6 12 11 7"></polyline>
                        <polyline points="18 17 13 12 18 7"></polyline>
                    </svg>
                </a>
                <a href="<?= $baseUrl ?>page=<?= $pagination['current_page'] - 1 ?>" class="pagination-btn" <?= !$pagination['has_prev'] ? 'disabled' : '' ?>>
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="15 18 9 12 15 6"></polyline>
                    </svg>
                </a>
                
                <?php
                $start = max(1, $pagination['current_page'] - 2);
                $end = min($pagination['total_pages'], $pagination['current_page'] + 2);
                
                for ($i = $start; $i <= $end; $i++):
                ?>
                <a href="<?= $baseUrl ?>page=<?= $i ?>" class="pagination-btn <?= $i === $pagination['current_page'] ? 'active' : '' ?>">
                    <?= $i ?>
                </a>
                <?php endfor; ?>
                
                <a href="<?= $baseUrl ?>page=<?= $pagination['current_page'] + 1 ?>" class="pagination-btn" <?= !$pagination['has_next'] ? 'disabled' : '' ?>>
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="9 18 15 12 9 6"></polyline>
                    </svg>
                </a>
                <a href="<?= $baseUrl ?>page=<?= $pagination['total_pages'] ?>" class="pagination-btn" <?= !$pagination['has_next'] ? 'disabled' : '' ?>>
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="13 17 18 12 13 7"></polyline>
                        <polyline points="6 17 11 12 6 7"></polyline>
                    </svg>
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Silme Formu (Gizli) -->
<form id="delete-form" method="POST" style="display: none;">
    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
    <input type="hidden" name="delete_id" id="delete-id">
</form>

<?php
$pageScripts = <<<SCRIPT
<script>
function deleteProduct(id, name) {
    Modal.confirm({
        title: 'Ürünü Sil',
        message: '<strong>' + name + '</strong> ürününü silmek istediğinize emin misiniz?<br><br><small class="text-muted">Bu işlem geri alınamaz ve ürüne ait stok hareketleri de silinecektir.</small>',
        confirmText: 'Evet, Sil',
        type: 'danger',
        onConfirm: function() {
            document.getElementById('delete-id').value = id;
            document.getElementById('delete-form').submit();
        }
    });
}
</script>
SCRIPT;

require_once __DIR__ . '/layout/footer.php';
?>

