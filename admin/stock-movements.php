<?php
/**
 * ================================================================
 * STOKPRO - Stok Hareketleri
 * Stok giriş/çıkış işlemleri ve geçmişi
 * ================================================================
 */

$pageTitle = 'Stok Hareketleri';
$pageDescription = 'Stok giriş ve çıkış işlemleri';

require_once __DIR__ . '/layout/header.php';

// Filtreler
$productId = (int)input('product');
$type = input('type');
$page = max(1, (int)input('page', 1));
$perPage = 25;
$action = input('action');

// ================================================================
// STOK HAREKETİ EKLEME
// ================================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_movement'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('error', 'Güvenlik doğrulaması başarısız.');
    } else {
        $movementProductId = (int)($_POST['product_id'] ?? 0);
        $movementType = $_POST['movement_type'] ?? '';
        $movementQty = (int)($_POST['qty'] ?? 0);
        $movementNote = trim($_POST['note'] ?? '');
        
        if (!$movementProductId) {
            setFlash('error', 'Ürün seçilmedi.');
        } elseif (!in_array($movementType, ['in', 'out'])) {
            setFlash('error', 'Geçersiz hareket türü.');
        } elseif ($movementQty <= 0) {
            setFlash('error', 'Miktar 0\'dan büyük olmalıdır.');
        } else {
            try {
                // Ürünü getir
                $stmt = db()->prepare("SELECT id, name, quantity FROM products WHERE id = ?");
                $stmt->execute([$movementProductId]);
                $product = $stmt->fetch();
                
                if (!$product) {
                    setFlash('error', 'Ürün bulunamadı.');
                } else {
                    $previousQty = $product['quantity'];
                    $newQty = $movementType === 'in' 
                        ? $previousQty + $movementQty 
                        : $previousQty - $movementQty;
                    
                    if ($newQty < 0) {
                        setFlash('error', 'Yetersiz stok! Mevcut stok: ' . $previousQty);
                    } else {
                        // Transaction başlat
                        db()->beginTransaction();
                        
                        // Stok hareketi ekle
                        $stmt = db()->prepare("
                            INSERT INTO stock_movements (product_id, admin_id, type, qty, previous_qty, new_qty, note)
                            VALUES (?, ?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([
                            $movementProductId,
                            $_SESSION['admin_id'],
                            $movementType,
                            $movementQty,
                            $previousQty,
                            $newQty,
                            $movementNote ?: null
                        ]);
                        
                        // Ürün stokunu güncelle
                        $stmt = db()->prepare("UPDATE products SET quantity = ?, updated_at = NOW() WHERE id = ?");
                        $stmt->execute([$newQty, $movementProductId]);
                        
                        db()->commit();
                        
                        logActivity($movementType === 'in' ? 'stock_in' : 'stock_out', 'products', $movementProductId);
                        
                        $typeText = $movementType === 'in' ? 'Stok girişi' : 'Stok çıkışı';
                        setFlash('success', "{$typeText} başarıyla kaydedildi. Yeni stok: {$newQty}");
                    }
                }
            } catch (PDOException $e) {
                db()->rollBack();
                error_log("Stock Movement Error: " . $e->getMessage());
                setFlash('error', 'Bir hata oluştu.');
            }
        }
        
        header('Location: stock-movements.php' . ($productId ? "?product={$productId}" : ''));
        exit;
    }
}

// ================================================================
// SORGU
// ================================================================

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

// Toplam sayı
$countQuery = "SELECT COUNT(*) FROM stock_movements sm WHERE {$whereClause}";
$stmt = db()->prepare($countQuery);
$stmt->execute($params);
$totalMovements = $stmt->fetchColumn();

// Pagination
$pagination = paginate($totalMovements, $page, $perPage);

// Hareketleri getir
$query = "
    SELECT sm.*, p.name as product_name, p.sku, p.unit, a.fullname as admin_name
    FROM stock_movements sm
    JOIN products p ON sm.product_id = p.id
    LEFT JOIN admins a ON sm.admin_id = a.id
    WHERE {$whereClause}
    ORDER BY sm.created_at DESC
    LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}
";
$stmt = db()->prepare($query);
$stmt->execute($params);
$movements = $stmt->fetchAll();

// Ürünler (dropdown için)
$products = db()->query("
    SELECT id, name, sku, quantity, unit 
    FROM products 
    WHERE is_active = 1 
    ORDER BY name
")->fetchAll();

// Seçili ürün bilgisi
$selectedProduct = null;
if ($productId) {
    $stmt = db()->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    $selectedProduct = $stmt->fetch();
}
?>

<!-- Sayfa Başlığı -->
<div class="page-header">
    <div>
        <h1 class="page-title">Stok Hareketleri</h1>
        <p class="page-subtitle">
            <?php if ($selectedProduct): ?>
            <?= clean($selectedProduct['name']) ?> için <?= number_format($totalMovements) ?> hareket
            <?php else: ?>
            Toplam <?= number_format($totalMovements) ?> hareket
            <?php endif; ?>
        </p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-primary" data-modal-open="add-movement-modal">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            Stok Hareketi Ekle
        </button>
    </div>
</div>

<!-- Seçili Ürün Bilgisi -->
<?php if ($selectedProduct): ?>
<div class="card mb-lg" style="background: linear-gradient(135deg, var(--accent-light) 0%, var(--bg) 100%);">
    <div class="card-body">
        <div class="d-flex align-center justify-between flex-wrap gap-md">
            <div>
                <div class="text-muted" style="font-size: 0.8125rem;">Seçili Ürün</div>
                <div class="font-bold" style="font-size: 1.25rem;"><?= clean($selectedProduct['name']) ?></div>
                <div class="text-muted" style="font-size: 0.875rem;">SKU: <?= clean($selectedProduct['sku'] ?: '-') ?></div>
            </div>
            <div class="text-right">
                <div class="text-muted" style="font-size: 0.8125rem;">Mevcut Stok</div>
                <div class="font-bold" style="font-size: 2rem;"><?= number_format($selectedProduct['quantity']) ?></div>
                <div class="text-muted"><?= clean($selectedProduct['unit']) ?></div>
            </div>
            <div>
                <a href="stock-movements.php" class="btn btn-secondary btn-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                    Filtreyi Kaldır
                </a>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Filtreler -->
<div class="card mb-lg">
    <div class="card-body">
        <form method="GET" class="filter-bar">
            <!-- Ürün Seçimi -->
            <div class="filter-group">
                <select name="product" class="select" style="min-width: 250px;">
                    <option value="">Tüm Ürünler</option>
                    <?php foreach ($products as $prod): ?>
                    <option value="<?= $prod['id'] ?>" <?= $productId == $prod['id'] ? 'selected' : '' ?>>
                        <?= clean($prod['name']) ?> (<?= $prod['quantity'] ?> <?= $prod['unit'] ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <button type="submit" class="btn btn-secondary">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                </svg>
                Filtrele
            </button>
            
            <?php if ($productId || $type): ?>
            <a href="stock-movements.php" class="btn btn-ghost">Temizle</a>
            <?php endif; ?>
        </form>
        
        <!-- Tür Chip Filtreleri -->
        <div class="chip-group mt-md">
            <a href="stock-movements.php<?= $productId ? "?product={$productId}" : '' ?>" class="chip <?= !$type ? 'active' : '' ?>">
                Tümü
            </a>
            <a href="stock-movements.php?type=in<?= $productId ? "&product={$productId}" : '' ?>" class="chip <?= $type === 'in' ? 'active' : '' ?>">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--success);">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <polyline points="19 12 12 19 5 12"></polyline>
                </svg>
                Girişler
            </a>
            <a href="stock-movements.php?type=out<?= $productId ? "&product={$productId}" : '' ?>" class="chip <?= $type === 'out' ? 'active' : '' ?>">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--danger);">
                    <line x1="12" y1="19" x2="12" y2="5"></line>
                    <polyline points="5 12 12 5 19 12"></polyline>
                </svg>
                Çıkışlar
            </a>
        </div>
    </div>
</div>

<!-- Hareket Tablosu -->
<div class="card">
    <?php if (empty($movements)): ?>
    <div class="empty-state">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline>
            <polyline points="17 6 23 6 23 12"></polyline>
        </svg>
        <p class="empty-state-title">Henüz stok hareketi yok</p>
        <p class="empty-state-text">İlk stok hareketinizi eklemek için yukarıdaki butonu kullanın.</p>
        <button type="button" class="btn btn-primary" data-modal-open="add-movement-modal">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            Stok Hareketi Ekle
        </button>
    </div>
    <?php else: ?>
    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr>
                    <th>Tarih</th>
                    <th>Ürün</th>
                    <th>Tür</th>
                    <th>Miktar</th>
                    <th>Önceki → Yeni</th>
                    <th>Not</th>
                    <th>İşlemi Yapan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($movements as $mov): ?>
                <tr>
                    <td>
                        <div style="font-size: 0.875rem;"><?= formatDate($mov['created_at'], 'd.m.Y') ?></div>
                        <div class="text-muted" style="font-size: 0.75rem;"><?= formatDate($mov['created_at'], 'H:i') ?></div>
                    </td>
                    <td>
                        <a href="product-edit.php?id=<?= $mov['product_id'] ?>" class="font-medium" style="color: var(--text);">
                            <?= clean($mov['product_name']) ?>
                        </a>
                        <?php if ($mov['sku']): ?>
                        <div class="text-muted" style="font-size: 0.75rem;"><?= clean($mov['sku']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($mov['type'] === 'in'): ?>
                        <span class="badge badge-success">
                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="12" y1="5" x2="12" y2="19"></line>
                                <polyline points="19 12 12 19 5 12"></polyline>
                            </svg>
                            Giriş
                        </span>
                        <?php else: ?>
                        <span class="badge badge-danger">
                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="12" y1="19" x2="12" y2="5"></line>
                                <polyline points="5 12 12 5 19 12"></polyline>
                            </svg>
                            Çıkış
                        </span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="font-bold <?= $mov['type'] === 'in' ? 'text-success' : 'text-danger' ?>" style="font-size: 1.125rem;">
                            <?= $mov['type'] === 'in' ? '+' : '-' ?><?= number_format($mov['qty']) ?>
                        </span>
                        <span class="text-muted"><?= clean($mov['unit']) ?></span>
                    </td>
                    <td class="text-muted">
                        <?= number_format($mov['previous_qty']) ?> → <?= number_format($mov['new_qty']) ?>
                    </td>
                    <td class="text-muted" style="max-width: 200px;">
                        <?= clean($mov['note'] ?: '-') ?>
                    </td>
                    <td class="text-muted" style="font-size: 0.8125rem;">
                        <?= clean($mov['admin_name'] ?: 'Sistem') ?>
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
                <?= number_format(($pagination['offset'] + 1)) ?> - <?= number_format(min($pagination['offset'] + $perPage, $totalMovements)) ?> / <?= number_format($totalMovements) ?> hareket
            </div>
            <div class="pagination-buttons">
                <?php 
                $queryParams = $_GET;
                unset($queryParams['page']);
                $queryString = http_build_query($queryParams);
                $baseUrl = 'stock-movements.php' . ($queryString ? "?{$queryString}&" : '?');
                ?>
                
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
            </div>
        </div>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Stok Hareketi Ekleme Modal -->
<div id="add-movement-modal" class="modal-overlay">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title">Yeni Stok Hareketi</h3>
            <button class="modal-close" data-modal-close>
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            <input type="hidden" name="add_movement" value="1">
            
            <div class="modal-body">
                <!-- Ürün Seçimi -->
                <div class="form-group">
                    <label class="form-label" for="modal_product_id">
                        Ürün <span class="required">*</span>
                    </label>
                    <select id="modal_product_id" name="product_id" class="select" required>
                        <option value="">Ürün seçin...</option>
                        <?php foreach ($products as $prod): ?>
                        <option value="<?= $prod['id'] ?>" data-quantity="<?= $prod['quantity'] ?>" data-unit="<?= clean($prod['unit']) ?>"
                                <?= $productId == $prod['id'] ? 'selected' : '' ?>>
                            <?= clean($prod['name']) ?> (Stok: <?= $prod['quantity'] ?> <?= $prod['unit'] ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Hareket Türü -->
                <div class="form-group">
                    <label class="form-label">Hareket Türü <span class="required">*</span></label>
                    <div class="d-flex gap-md">
                        <label class="d-flex align-center gap-sm cursor-pointer" style="flex: 1; padding: var(--space-md); background: var(--bg); border-radius: var(--radius); border: 2px solid var(--border);" id="type-in-label">
                            <input type="radio" name="movement_type" value="in" class="radio" required checked>
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--success)">
                                <line x1="12" y1="5" x2="12" y2="19"></line>
                                <polyline points="19 12 12 19 5 12"></polyline>
                            </svg>
                            <span class="font-medium">Stok Girişi</span>
                        </label>
                        <label class="d-flex align-center gap-sm cursor-pointer" style="flex: 1; padding: var(--space-md); background: var(--bg); border-radius: var(--radius); border: 2px solid var(--border);" id="type-out-label">
                            <input type="radio" name="movement_type" value="out" class="radio" required>
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--danger)">
                                <line x1="12" y1="19" x2="12" y2="5"></line>
                                <polyline points="5 12 12 5 19 12"></polyline>
                            </svg>
                            <span class="font-medium">Stok Çıkışı</span>
                        </label>
                    </div>
                </div>
                
                <!-- Miktar -->
                <div class="form-group">
                    <label class="form-label" for="modal_qty">
                        Miktar <span class="required">*</span>
                    </label>
                    <input type="number" id="modal_qty" name="qty" class="input" min="1" value="1" required>
                    <div class="form-hint" id="qty-hint">Stok miktarını girin</div>
                </div>
                
                <!-- Not -->
                <div class="form-group mb-0">
                    <label class="form-label" for="modal_note">Not</label>
                    <textarea id="modal_note" name="note" class="textarea" rows="2" placeholder="Hareket açıklaması (opsiyonel)"></textarea>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-modal-close>İptal</button>
                <button type="submit" class="btn btn-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                    Kaydet
                </button>
            </div>
        </form>
    </div>
</div>

<?php
$pageScripts = <<<SCRIPT
<script>
document.addEventListener('DOMContentLoaded', function() {
    const productSelect = document.getElementById('modal_product_id');
    const qtyInput = document.getElementById('modal_qty');
    const qtyHint = document.getElementById('qty-hint');
    const typeInLabel = document.getElementById('type-in-label');
    const typeOutLabel = document.getElementById('type-out-label');
    const typeInputs = document.querySelectorAll('input[name="movement_type"]');
    
    // Ürün seçildiğinde mevcut stoğu göster
    productSelect.addEventListener('change', function() {
        const option = this.options[this.selectedIndex];
        const quantity = option.dataset.quantity || 0;
        const unit = option.dataset.unit || 'adet';
        qtyHint.textContent = 'Mevcut stok: ' + quantity + ' ' + unit;
    });
    
    // Tür seçildiğinde stil değiştir
    typeInputs.forEach(input => {
        input.addEventListener('change', function() {
            if (this.value === 'in') {
                typeInLabel.style.borderColor = 'var(--success)';
                typeOutLabel.style.borderColor = 'var(--border)';
            } else {
                typeOutLabel.style.borderColor = 'var(--danger)';
                typeInLabel.style.borderColor = 'var(--border)';
            }
        });
    });
    
    // Başlangıçta seçili ürün varsa hint'i güncelle
    if (productSelect.value) {
        productSelect.dispatchEvent(new Event('change'));
    }
    
    // URL'den action parametresi varsa modal'ı aç
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('action') === 'add') {
        Modal.open('add-movement-modal');
    }
});
</script>
SCRIPT;

require_once __DIR__ . '/layout/footer.php';
?>

