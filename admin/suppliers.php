<?php
/**
 * ================================================================
 * STOKPRO - Tedarikçi Yönetimi
 * Tedarikçilerin listesi ve yönetimi
 * ================================================================
 */

$pageTitle = 'Tedarikçiler';
$pageDescription = 'Tedarikçi yönetimi';

require_once __DIR__ . '/layout/header.php';

$action = input('action');
$editId = (int)input('id');
$errors = [];
$editSupplier = null;

// Düzenleme modunda mı?
if ($editId) {
    $stmt = db()->prepare("SELECT * FROM suppliers WHERE id = ?");
    $stmt->execute([$editId]);
    $editSupplier = $stmt->fetch();
    if (!$editSupplier) {
        $editId = 0;
    }
}

// Form verisi
$formData = $editSupplier ?: [
    'name' => '',
    'code' => '',
    'contact_person' => '',
    'phone' => '',
    'email' => '',
    'address' => '',
    'city' => '',
    'notes' => ''
];

// ================================================================
// FORM İŞLEMLERİ
// ================================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Güvenlik doğrulaması başarısız.';
    } else {
        $postAction = $_POST['action'] ?? '';
        
        // SİLME
        if ($postAction === 'delete') {
            $deleteId = (int)($_POST['delete_id'] ?? 0);
            if ($deleteId) {
                // Tedarikçiye bağlı ürün sayısı
                $stmt = db()->prepare("SELECT COUNT(*) FROM products WHERE supplier_id = ?");
                $stmt->execute([$deleteId]);
                $productCount = $stmt->fetchColumn();
                
                if ($productCount > 0) {
                    setFlash('error', "Bu tedarikçiye bağlı {$productCount} ürün var. Önce ürünleri başka tedarikçiye taşıyın.");
                } else {
                    $stmt = db()->prepare("DELETE FROM suppliers WHERE id = ?");
                    $stmt->execute([$deleteId]);
                    logActivity('delete', 'suppliers', $deleteId);
                    setFlash('success', 'Tedarikçi başarıyla silindi.');
                }
                header('Location: suppliers.php');
                exit;
            }
        }
        
        // EKLEME / GÜNCELLEME
        else {
            $formData = [
                'name' => trim($_POST['name'] ?? ''),
                'code' => trim($_POST['code'] ?? ''),
                'contact_person' => trim($_POST['contact_person'] ?? ''),
                'phone' => trim($_POST['phone'] ?? ''),
                'email' => trim($_POST['email'] ?? ''),
                'address' => trim($_POST['address'] ?? ''),
                'city' => trim($_POST['city'] ?? ''),
                'notes' => trim($_POST['notes'] ?? '')
            ];
            
            // Validasyon
            if (empty($formData['name'])) {
                $errors['name'] = 'Tedarikçi adı zorunludur.';
            }
            
            if (!empty($formData['email']) && !filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Geçerli bir e-posta adresi girin.';
            }
            
            // Kaydet
            if (empty($errors)) {
                try {
                    if ($editId) {
                        // Güncelle
                        $stmt = db()->prepare("
                            UPDATE suppliers SET 
                                name = ?, code = ?, contact_person = ?, phone = ?, 
                                email = ?, address = ?, city = ?, notes = ?, updated_at = NOW()
                            WHERE id = ?
                        ");
                        $stmt->execute([
                            $formData['name'],
                            $formData['code'] ?: null,
                            $formData['contact_person'] ?: null,
                            $formData['phone'] ?: null,
                            $formData['email'] ?: null,
                            $formData['address'] ?: null,
                            $formData['city'] ?: null,
                            $formData['notes'] ?: null,
                            $editId
                        ]);
                        logActivity('update', 'suppliers', $editId);
                        setFlash('success', 'Tedarikçi güncellendi.');
                    } else {
                        // Ekle
                        $stmt = db()->prepare("
                            INSERT INTO suppliers (name, code, contact_person, phone, email, address, city, notes)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([
                            $formData['name'],
                            $formData['code'] ?: null,
                            $formData['contact_person'] ?: null,
                            $formData['phone'] ?: null,
                            $formData['email'] ?: null,
                            $formData['address'] ?: null,
                            $formData['city'] ?: null,
                            $formData['notes'] ?: null
                        ]);
                        $newId = db()->lastInsertId();
                        logActivity('create', 'suppliers', $newId);
                        setFlash('success', 'Tedarikçi başarıyla eklendi.');
                    }
                    
                    header('Location: suppliers.php');
                    exit;
                    
                } catch (PDOException $e) {
                    error_log("Supplier Error: " . $e->getMessage());
                    $errors['general'] = 'Bir hata oluştu.';
                }
            }
        }
    }
}

// Tedarikçileri getir (ürün sayılarıyla)
$suppliers = db()->query("
    SELECT s.*, COUNT(p.id) as product_count
    FROM suppliers s
    LEFT JOIN products p ON s.id = p.supplier_id AND p.is_active = 1
    WHERE s.is_active = 1
    GROUP BY s.id
    ORDER BY s.name ASC
")->fetchAll();
?>

<!-- Sayfa Başlığı -->
<div class="page-header">
    <div>
        <h1 class="page-title">Tedarikçiler</h1>
        <p class="page-subtitle"><?= count($suppliers) ?> tedarikçi</p>
    </div>
</div>

<div class="grid grid-3">
    <!-- Sol: Tedarikçi Listesi -->
    <div style="grid-column: span 2;">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Tüm Tedarikçiler</h3>
            </div>
            
            <?php if (empty($suppliers)): ?>
            <div class="empty-state">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
                <p class="empty-state-title">Henüz tedarikçi yok</p>
                <p class="empty-state-text">Sağdaki formu kullanarak ilk tedarikçinizi ekleyin.</p>
            </div>
            <?php else: ?>
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tedarikçi</th>
                            <th>İletişim</th>
                            <th>Şehir</th>
                            <th>Ürün Sayısı</th>
                            <th style="width: 100px;">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($suppliers as $sup): ?>
                        <tr>
                            <td>
                                <div class="font-medium"><?= clean($sup['name']) ?></div>
                                <?php if ($sup['code']): ?>
                                <div class="text-muted" style="font-size: 0.75rem;">Kod: <?= clean($sup['code']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($sup['phone']): ?>
                                <div style="font-size: 0.875rem;">
                                    <a href="tel:<?= clean($sup['phone']) ?>" style="color: var(--text);"><?= clean($sup['phone']) ?></a>
                                </div>
                                <?php endif; ?>
                                <?php if ($sup['email']): ?>
                                <div class="text-muted" style="font-size: 0.75rem;">
                                    <a href="mailto:<?= clean($sup['email']) ?>"><?= clean($sup['email']) ?></a>
                                </div>
                                <?php endif; ?>
                                <?php if (!$sup['phone'] && !$sup['email']): ?>
                                <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-muted"><?= clean($sup['city'] ?: '-') ?></td>
                            <td>
                                <a href="products.php?supplier=<?= $sup['id'] ?>" class="badge badge-secondary">
                                    <?= number_format($sup['product_count']) ?> ürün
                                </a>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="suppliers.php?id=<?= $sup['id'] ?>" class="btn btn-ghost btn-icon btn-sm" title="Düzenle">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                        </svg>
                                    </a>
                                    <button type="button" class="btn btn-ghost btn-icon btn-sm text-danger" 
                                            onclick="deleteSupplier(<?= $sup['id'] ?>, '<?= clean(addslashes($sup['name'])) ?>', <?= $sup['product_count'] ?>)" 
                                            title="Sil">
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
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Sağ: Ekleme/Düzenleme Formu -->
    <div>
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><?= $editId ? 'Tedarikçi Düzenle' : 'Yeni Tedarikçi' ?></h3>
                <?php if ($editId): ?>
                <a href="suppliers.php" class="btn btn-ghost btn-sm">İptal</a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (!empty($errors['general'])): ?>
                <div class="alert alert-danger mb-md">
                    <?= clean($errors['general']) ?>
                </div>
                <?php endif; ?>
                
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    
                    <div class="form-group">
                        <label class="form-label" for="name">
                            Tedarikçi Adı <span class="required">*</span>
                        </label>
                        <input type="text" id="name" name="name" class="input <?= isset($errors['name']) ? 'error' : '' ?>" 
                               value="<?= clean($formData['name']) ?>" placeholder="Şirket adı">
                        <?php if (isset($errors['name'])): ?>
                        <div class="form-error"><?= $errors['name'] ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="code">Tedarikçi Kodu</label>
                        <input type="text" id="code" name="code" class="input" 
                               value="<?= clean($formData['code']) ?>" placeholder="Ör: SUP001">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="contact_person">Yetkili Kişi</label>
                        <input type="text" id="contact_person" name="contact_person" class="input" 
                               value="<?= clean($formData['contact_person']) ?>" placeholder="Ad Soyad">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="phone">Telefon</label>
                        <input type="tel" id="phone" name="phone" class="input" 
                               value="<?= clean($formData['phone']) ?>" placeholder="0212 000 00 00">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="email">E-posta</label>
                        <input type="email" id="email" name="email" class="input <?= isset($errors['email']) ? 'error' : '' ?>" 
                               value="<?= clean($formData['email']) ?>" placeholder="ornek@sirket.com">
                        <?php if (isset($errors['email'])): ?>
                        <div class="form-error"><?= $errors['email'] ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="city">Şehir</label>
                        <input type="text" id="city" name="city" class="input" 
                               value="<?= clean($formData['city']) ?>" placeholder="Ör: İstanbul">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="address">Adres</label>
                        <textarea id="address" name="address" class="textarea" rows="2" 
                                  placeholder="Tam adres"><?= clean($formData['address']) ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="notes">Notlar</label>
                        <textarea id="notes" name="notes" class="textarea" rows="2" 
                                  placeholder="Ek notlar..."><?= clean($formData['notes']) ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-full">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <?php if ($editId): ?>
                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                            <polyline points="17 21 17 13 7 13 7 21"></polyline>
                            <polyline points="7 3 7 8 15 8"></polyline>
                            <?php else: ?>
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                            <?php endif; ?>
                        </svg>
                        <?= $editId ? 'Güncelle' : 'Tedarikçi Ekle' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Silme Formu -->
<form id="delete-form" method="POST" style="display: none;">
    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="delete_id" id="delete-id">
</form>

<?php
$pageScripts = <<<SCRIPT
<script>
function deleteSupplier(id, name, productCount) {
    if (productCount > 0) {
        Toast.warning('Bu tedarikçiye bağlı ' + productCount + ' ürün var. Önce ürünleri başka tedarikçiye taşıyın.', 'Silinemez');
        return;
    }
    
    Modal.confirm({
        title: 'Tedarikçi Sil',
        message: '<strong>' + name + '</strong> tedarikçisini silmek istediğinize emin misiniz?',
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

