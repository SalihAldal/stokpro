<?php
/**
 * ================================================================
 * STOKPRO - Ürün Düzenle
 * Mevcut ürünü güncelleme formu
 * ================================================================
 */

require_once __DIR__ . '/../db.php';
requireLogin();

// Ürün ID kontrolü
$productId = (int)($_GET['id'] ?? 0);
if (!$productId) {
    header('Location: products.php');
    exit;
}

// Ürünü getir
$stmt = db()->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    setFlash('error', 'Ürün bulunamadı.');
    header('Location: products.php');
    exit;
}

$pageTitle = 'Ürün Düzenle';
$pageDescription = $product['name'];

// Kategoriler ve tedarikçiler
$categories = db()->query("SELECT id, title FROM categories WHERE is_active = 1 ORDER BY title")->fetchAll();
$suppliers = db()->query("SELECT id, name FROM suppliers WHERE is_active = 1 ORDER BY name")->fetchAll();

$errors = [];
$data = $product;

// Form gönderildi mi?
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Güvenlik doğrulaması başarısız.';
    } else {
        $oldData = $product;
        
        // Verileri al
        $data = [
            'name' => trim($_POST['name'] ?? ''),
            'category_id' => $_POST['category_id'] ?: null,
            'supplier_id' => $_POST['supplier_id'] ?: null,
            'sku' => trim($_POST['sku'] ?? ''),
            'barcode' => trim($_POST['barcode'] ?? ''),
            'min_stock' => (int)($_POST['min_stock'] ?? 10),
            'unit' => trim($_POST['unit'] ?? 'adet'),
            'purchase_price' => floatval(str_replace(',', '.', $_POST['purchase_price'] ?? 0)),
            'sale_price' => floatval(str_replace(',', '.', $_POST['sale_price'] ?? 0)),
            'location' => trim($_POST['location'] ?? ''),
            'description' => trim($_POST['description'] ?? '')
        ];
        
        // Mevcut quantity'yi koru (stok hareketleri üzerinden değiştirilecek)
        $data['quantity'] = $product['quantity'];
        $data['id'] = $productId;
        
        // Validasyon
        if (empty($data['name'])) {
            $errors['name'] = 'Ürün adı zorunludur.';
        }
        
        if (!empty($data['sku'])) {
            // SKU benzersiz mi? (kendi SKU'su hariç)
            $stmt = db()->prepare("SELECT id FROM products WHERE sku = ? AND id != ?");
            $stmt->execute([$data['sku'], $productId]);
            if ($stmt->fetch()) {
                $errors['sku'] = 'Bu SKU zaten kullanılıyor.';
            }
        }
        
        if ($data['purchase_price'] < 0) {
            $errors['purchase_price'] = 'Alış fiyatı negatif olamaz.';
        }
        
        if ($data['sale_price'] < 0) {
            $errors['sale_price'] = 'Satış fiyatı negatif olamaz.';
        }
        
        // Hata yoksa kaydet
        if (empty($errors)) {
            try {
                $stmt = db()->prepare("
                    UPDATE products SET 
                        name = ?, category_id = ?, supplier_id = ?, sku = ?, barcode = ?,
                        min_stock = ?, unit = ?, purchase_price = ?, sale_price = ?,
                        location = ?, description = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                
                $stmt->execute([
                    $data['name'],
                    $data['category_id'],
                    $data['supplier_id'],
                    $data['sku'] ?: null,
                    $data['barcode'] ?: null,
                    $data['min_stock'],
                    $data['unit'],
                    $data['purchase_price'],
                    $data['sale_price'],
                    $data['location'] ?: null,
                    $data['description'] ?: null,
                    $productId
                ]);
                
                logActivity('update', 'products', $productId, $oldData, $data);
                
                setFlash('success', 'Ürün başarıyla güncellendi.');
                header('Location: products.php');
                exit;
                
            } catch (PDOException $e) {
                error_log("Product Update Error: " . $e->getMessage());
                $errors['general'] = 'Ürün güncellenirken bir hata oluştu.';
            }
        }
    }
}

// Son stok hareketleri
$stmt = db()->prepare("
    SELECT sm.*, a.fullname as admin_name
    FROM stock_movements sm
    LEFT JOIN admins a ON sm.admin_id = a.id
    WHERE sm.product_id = ?
    ORDER BY sm.created_at DESC
    LIMIT 5
");
$stmt->execute([$productId]);
$recentMovements = $stmt->fetchAll();

require_once __DIR__ . '/layout/header.php';
?>

<!-- Sayfa Başlığı -->
<div class="page-header">
    <div>
        <h1 class="page-title">Ürün Düzenle</h1>
        <p class="page-subtitle"><?= clean($product['name']) ?></p>
    </div>
    <div class="page-actions">
        <a href="stock-movements.php?product=<?= $productId ?>" class="btn btn-secondary">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline>
                <polyline points="17 6 23 6 23 12"></polyline>
            </svg>
            Stok Geçmişi
        </a>
        <a href="products.php" class="btn btn-secondary">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
            Geri Dön
        </a>
    </div>
</div>

<?php if (!empty($errors['general'])): ?>
<div class="alert alert-danger mb-lg">
    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="10"></circle>
        <line x1="15" y1="9" x2="9" y2="15"></line>
        <line x1="9" y1="9" x2="15" y2="15"></line>
    </svg>
    <span><?= clean($errors['general']) ?></span>
</div>
<?php endif; ?>

<form method="POST" data-validate>
    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
    
    <div class="grid grid-3">
        <!-- Sol Kolon - Temel Bilgiler -->
        <div style="grid-column: span 2;">
            <div class="card mb-lg">
                <div class="card-header">
                    <h3 class="card-title">Temel Bilgiler</h3>
                </div>
                <div class="card-body">
                    <div class="grid grid-2">
                        <!-- Ürün Adı -->
                        <div class="form-group" style="grid-column: span 2;">
                            <label class="form-label" for="name">
                                Ürün Adı <span class="required">*</span>
                            </label>
                            <input type="text" id="name" name="name" class="input <?= isset($errors['name']) ? 'error' : '' ?>" 
                                   value="<?= clean($data['name']) ?>" data-rules="required" placeholder="Ürün adını girin">
                            <?php if (isset($errors['name'])): ?>
                            <div class="form-error"><?= $errors['name'] ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Kategori -->
                        <div class="form-group">
                            <label class="form-label" for="category_id">Kategori</label>
                            <select id="category_id" name="category_id" class="select">
                                <option value="">Kategori Seçin</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= $data['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                                    <?= clean($cat['title']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Tedarikçi -->
                        <div class="form-group">
                            <label class="form-label" for="supplier_id">Tedarikçi</label>
                            <select id="supplier_id" name="supplier_id" class="select">
                                <option value="">Tedarikçi Seçin</option>
                                <?php foreach ($suppliers as $sup): ?>
                                <option value="<?= $sup['id'] ?>" <?= $data['supplier_id'] == $sup['id'] ? 'selected' : '' ?>>
                                    <?= clean($sup['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- SKU -->
                        <div class="form-group">
                            <label class="form-label" for="sku">SKU (Stok Kodu)</label>
                            <div class="input-group">
                                <input type="text" id="sku" name="sku" class="input <?= isset($errors['sku']) ? 'error' : '' ?>" 
                                       value="<?= clean($data['sku']) ?>" placeholder="PRD-XXXXXX">
                                <button type="button" class="btn btn-secondary" data-generate-sku="sku">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21.5 2v6h-6M2.5 22v-6h6M2 11.5a10 10 0 0 1 18.8-4.3M22 12.5a10 10 0 0 1-18.8 4.2"/>
                                    </svg>
                                </button>
                            </div>
                            <?php if (isset($errors['sku'])): ?>
                            <div class="form-error"><?= $errors['sku'] ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Barkod -->
                        <div class="form-group">
                            <label class="form-label" for="barcode">Barkod</label>
                            <input type="text" id="barcode" name="barcode" class="input" 
                                   value="<?= clean($data['barcode']) ?>" placeholder="8690000000000">
                        </div>
                        
                        <!-- Açıklama -->
                        <div class="form-group" style="grid-column: span 2;">
                            <label class="form-label" for="description">Açıklama</label>
                            <textarea id="description" name="description" class="textarea" rows="3" 
                                      placeholder="Ürün hakkında detaylı bilgi..."><?= clean($data['description']) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Fiyatlandırma -->
            <div class="card mb-lg">
                <div class="card-header">
                    <h3 class="card-title">Fiyatlandırma</h3>
                </div>
                <div class="card-body">
                    <div class="grid grid-2">
                        <!-- Alış Fiyatı -->
                        <div class="form-group">
                            <label class="form-label" for="purchase_price">Alış Fiyatı (₺)</label>
                            <input type="text" id="purchase_price" name="purchase_price" class="input <?= isset($errors['purchase_price']) ? 'error' : '' ?>" 
                                   value="<?= number_format($data['purchase_price'], 2, ',', '') ?>" 
                                   placeholder="0,00" inputmode="decimal">
                            <?php if (isset($errors['purchase_price'])): ?>
                            <div class="form-error"><?= $errors['purchase_price'] ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Satış Fiyatı -->
                        <div class="form-group">
                            <label class="form-label" for="sale_price">Satış Fiyatı (₺)</label>
                            <input type="text" id="sale_price" name="sale_price" class="input <?= isset($errors['sale_price']) ? 'error' : '' ?>" 
                                   value="<?= number_format($data['sale_price'], 2, ',', '') ?>" 
                                   placeholder="0,00" inputmode="decimal">
                            <?php if (isset($errors['sale_price'])): ?>
                            <div class="form-error"><?= $errors['sale_price'] ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Son Stok Hareketleri -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Son Stok Hareketleri</h3>
                    <a href="stock-movements.php?product=<?= $productId ?>" class="btn btn-ghost btn-sm">Tümünü Gör</a>
                </div>
                <?php if (empty($recentMovements)): ?>
                <div class="card-body">
                    <p class="text-muted text-center">Henüz stok hareketi yok.</p>
                </div>
                <?php else: ?>
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Tarih</th>
                                <th>Tür</th>
                                <th>Miktar</th>
                                <th>Not</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentMovements as $mov): ?>
                            <tr>
                                <td><?= formatDate($mov['created_at']) ?></td>
                                <td>
                                    <?php if ($mov['type'] === 'in'): ?>
                                    <span class="badge badge-success">Giriş</span>
                                    <?php else: ?>
                                    <span class="badge badge-danger">Çıkış</span>
                                    <?php endif; ?>
                                </td>
                                <td class="font-medium <?= $mov['type'] === 'in' ? 'text-success' : 'text-danger' ?>">
                                    <?= $mov['type'] === 'in' ? '+' : '-' ?><?= number_format($mov['qty']) ?>
                                </td>
                                <td class="text-muted"><?= clean($mov['note'] ?: '-') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Sağ Kolon - Stok Bilgileri -->
        <div>
            <!-- Mevcut Stok Durumu -->
            <div class="card mb-lg" style="background: linear-gradient(135deg, var(--accent-light) 0%, var(--bg) 100%);">
                <div class="card-body text-center">
                    <div class="text-muted mb-sm">Mevcut Stok</div>
                    <div style="font-size: 2.5rem; font-weight: 700; color: var(--text);">
                        <?= number_format($data['quantity']) ?>
                    </div>
                    <div class="text-muted"><?= clean($data['unit']) ?></div>
                    <div class="mt-md">
                        <?= stockStatusBadge($data['quantity'], $data['min_stock']) ?>
                    </div>
                    <div class="mt-md">
                        <a href="stock-movements.php?action=add&product=<?= $productId ?>" class="btn btn-primary btn-sm">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="12" y1="5" x2="12" y2="19"></line>
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                            </svg>
                            Stok Hareketi Ekle
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="card mb-lg">
                <div class="card-header">
                    <h3 class="card-title">Stok Ayarları</h3>
                </div>
                <div class="card-body">
                    <!-- Minimum Stok -->
                    <div class="form-group">
                        <label class="form-label" for="min_stock">Minimum Stok Seviyesi</label>
                        <input type="number" id="min_stock" name="min_stock" class="input" 
                               value="<?= $data['min_stock'] ?>" min="0">
                        <div class="form-hint">Bu seviyenin altına düşünce uyarı alırsınız.</div>
                    </div>
                    
                    <!-- Birim -->
                    <div class="form-group">
                        <label class="form-label" for="unit">Birim</label>
                        <select id="unit" name="unit" class="select">
                            <option value="adet" <?= $data['unit'] === 'adet' ? 'selected' : '' ?>>Adet</option>
                            <option value="kg" <?= $data['unit'] === 'kg' ? 'selected' : '' ?>>Kilogram (kg)</option>
                            <option value="gr" <?= $data['unit'] === 'gr' ? 'selected' : '' ?>>Gram (gr)</option>
                            <option value="lt" <?= $data['unit'] === 'lt' ? 'selected' : '' ?>>Litre (lt)</option>
                            <option value="ml" <?= $data['unit'] === 'ml' ? 'selected' : '' ?>>Mililitre (ml)</option>
                            <option value="metre" <?= $data['unit'] === 'metre' ? 'selected' : '' ?>>Metre</option>
                            <option value="paket" <?= $data['unit'] === 'paket' ? 'selected' : '' ?>>Paket</option>
                            <option value="kutu" <?= $data['unit'] === 'kutu' ? 'selected' : '' ?>>Kutu</option>
                            <option value="koli" <?= $data['unit'] === 'koli' ? 'selected' : '' ?>>Koli</option>
                        </select>
                    </div>
                    
                    <!-- Depo Konumu -->
                    <div class="form-group mb-0">
                        <label class="form-label" for="location">Depo Konumu</label>
                        <input type="text" id="location" name="location" class="input" 
                               value="<?= clean($data['location']) ?>" placeholder="Ör: Raf A-01">
                    </div>
                </div>
            </div>
            
            <!-- Kaydet Butonu -->
            <div class="card">
                <div class="card-body">
                    <button type="submit" class="btn btn-primary btn-lg w-full">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                            <polyline points="17 21 17 13 7 13 7 21"></polyline>
                            <polyline points="7 3 7 8 15 8"></polyline>
                        </svg>
                        Değişiklikleri Kaydet
                    </button>
                    
                    <a href="products.php" class="btn btn-ghost w-full mt-sm">İptal</a>
                </div>
            </div>
            
            <!-- Meta Bilgiler -->
            <div class="card mt-lg">
                <div class="card-body">
                    <div style="font-size: 0.8125rem; color: var(--text-muted);">
                        <div class="d-flex justify-between mb-sm">
                            <span>Oluşturulma:</span>
                            <span><?= formatDate($product['created_at']) ?></span>
                        </div>
                        <?php if ($product['updated_at']): ?>
                        <div class="d-flex justify-between">
                            <span>Son Güncelleme:</span>
                            <span><?= formatDate($product['updated_at']) ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/layout/footer.php'; ?>

