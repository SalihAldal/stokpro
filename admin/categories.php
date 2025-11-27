<?php
/**
 * ================================================================
 * STOKPRO - Kategori Yönetimi
 * Ürün kategorilerinin listesi ve yönetimi
 * ================================================================
 */

$pageTitle = 'Kategoriler';
$pageDescription = 'Ürün kategorileri yönetimi';

require_once __DIR__ . '/layout/header.php';

$action = input('action');
$editId = (int)input('id');
$errors = [];
$editCategory = null;

// Düzenleme modunda mı?
if ($editId) {
    $stmt = db()->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$editId]);
    $editCategory = $stmt->fetch();
    if (!$editCategory) {
        $editId = 0;
    }
}

// Form verisi
$formData = $editCategory ?: [
    'title' => '',
    'description' => '',
    'color' => '#6366f1'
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
                // Kategoriye bağlı ürün sayısı
                $stmt = db()->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
                $stmt->execute([$deleteId]);
                $productCount = $stmt->fetchColumn();
                
                if ($productCount > 0) {
                    setFlash('error', "Bu kategoriye bağlı {$productCount} ürün var. Önce ürünleri başka kategoriye taşıyın.");
                } else {
                    $stmt = db()->prepare("DELETE FROM categories WHERE id = ?");
                    $stmt->execute([$deleteId]);
                    logActivity('delete', 'categories', $deleteId);
                    setFlash('success', 'Kategori başarıyla silindi.');
                }
                header('Location: categories.php');
                exit;
            }
        }
        
        // EKLEME / GÜNCELLEME
        else {
            $formData = [
                'title' => trim($_POST['title'] ?? ''),
                'description' => trim($_POST['description'] ?? ''),
                'color' => $_POST['color'] ?? '#6366f1'
            ];
            
            // Validasyon
            if (empty($formData['title'])) {
                $errors['title'] = 'Kategori adı zorunludur.';
            }
            
            // Kaydet
            if (empty($errors)) {
                try {
                    if ($editId) {
                        // Güncelle
                        $stmt = db()->prepare("
                            UPDATE categories SET title = ?, description = ?, color = ?, slug = ?, updated_at = NOW()
                            WHERE id = ?
                        ");
                        $stmt->execute([
                            $formData['title'],
                            $formData['description'] ?: null,
                            $formData['color'],
                            slugify($formData['title']),
                            $editId
                        ]);
                        logActivity('update', 'categories', $editId);
                        setFlash('success', 'Kategori güncellendi.');
                    } else {
                        // Ekle
                        $stmt = db()->prepare("
                            INSERT INTO categories (title, description, color, slug)
                            VALUES (?, ?, ?, ?)
                        ");
                        $stmt->execute([
                            $formData['title'],
                            $formData['description'] ?: null,
                            $formData['color'],
                            slugify($formData['title'])
                        ]);
                        $newId = db()->lastInsertId();
                        logActivity('create', 'categories', $newId);
                        setFlash('success', 'Kategori başarıyla eklendi.');
                    }
                    
                    header('Location: categories.php');
                    exit;
                    
                } catch (PDOException $e) {
                    error_log("Category Error: " . $e->getMessage());
                    $errors['general'] = 'Bir hata oluştu.';
                }
            }
        }
    }
}

// Kategorileri getir (ürün sayılarıyla)
$categories = db()->query("
    SELECT c.*, COUNT(p.id) as product_count
    FROM categories c
    LEFT JOIN products p ON c.id = p.category_id AND p.is_active = 1
    WHERE c.is_active = 1
    GROUP BY c.id
    ORDER BY c.sort_order ASC, c.title ASC
")->fetchAll();
?>

<!-- Sayfa Başlığı -->
<div class="page-header">
    <div>
        <h1 class="page-title">Kategoriler</h1>
        <p class="page-subtitle"><?= count($categories) ?> kategori</p>
    </div>
</div>

<div class="grid grid-3">
    <!-- Sol: Kategori Listesi -->
    <div style="grid-column: span 2;">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Tüm Kategoriler</h3>
            </div>
            
            <?php if (empty($categories)): ?>
            <div class="empty-state">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
                </svg>
                <p class="empty-state-title">Henüz kategori yok</p>
                <p class="empty-state-text">Sağdaki formu kullanarak ilk kategorinizi ekleyin.</p>
            </div>
            <?php else: ?>
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th>Ürün Sayısı</th>
                            <th>Açıklama</th>
                            <th style="width: 100px;">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-center gap-sm">
                                    <span style="width: 12px; height: 12px; border-radius: 50%; background: <?= $cat['color'] ?>;"></span>
                                    <span class="font-medium"><?= clean($cat['title']) ?></span>
                                </div>
                            </td>
                            <td>
                                <a href="products.php?category=<?= $cat['id'] ?>" class="badge badge-secondary">
                                    <?= number_format($cat['product_count']) ?> ürün
                                </a>
                            </td>
                            <td class="text-muted"><?= clean($cat['description'] ?: '-') ?></td>
                            <td>
                                <div class="actions">
                                    <a href="categories.php?id=<?= $cat['id'] ?>" class="btn btn-ghost btn-icon btn-sm" title="Düzenle">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                        </svg>
                                    </a>
                                    <button type="button" class="btn btn-ghost btn-icon btn-sm text-danger" 
                                            onclick="deleteCategory(<?= $cat['id'] ?>, '<?= clean(addslashes($cat['title'])) ?>', <?= $cat['product_count'] ?>)" 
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
                <h3 class="card-title"><?= $editId ? 'Kategori Düzenle' : 'Yeni Kategori' ?></h3>
                <?php if ($editId): ?>
                <a href="categories.php" class="btn btn-ghost btn-sm">İptal</a>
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
                        <label class="form-label" for="title">
                            Kategori Adı <span class="required">*</span>
                        </label>
                        <input type="text" id="title" name="title" class="input <?= isset($errors['title']) ? 'error' : '' ?>" 
                               value="<?= clean($formData['title']) ?>" placeholder="Ör: Elektronik">
                        <?php if (isset($errors['title'])): ?>
                        <div class="form-error"><?= $errors['title'] ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="color">Renk</label>
                        <div class="d-flex gap-sm align-center">
                            <input type="color" id="color" name="color" value="<?= $formData['color'] ?>" 
                                   style="width: 50px; height: 38px; padding: 4px; border: 1px solid var(--border); border-radius: var(--radius); cursor: pointer;">
                            <input type="text" class="input" value="<?= $formData['color'] ?>" 
                                   style="flex: 1;" readonly onclick="document.getElementById('color').click()">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="description">Açıklama</label>
                        <textarea id="description" name="description" class="textarea" rows="3" 
                                  placeholder="Kategori açıklaması (opsiyonel)"><?= clean($formData['description']) ?></textarea>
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
                        <?= $editId ? 'Güncelle' : 'Kategori Ekle' ?>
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
function deleteCategory(id, name, productCount) {
    if (productCount > 0) {
        Toast.warning('Bu kategoriye bağlı ' + productCount + ' ürün var. Önce ürünleri başka kategoriye taşıyın.', 'Silinemez');
        return;
    }
    
    Modal.confirm({
        title: 'Kategori Sil',
        message: '<strong>' + name + '</strong> kategorisini silmek istediğinize emin misiniz?',
        confirmText: 'Evet, Sil',
        type: 'danger',
        onConfirm: function() {
            document.getElementById('delete-id').value = id;
            document.getElementById('delete-form').submit();
        }
    });
}

// Renk input senkronizasyonu
document.getElementById('color').addEventListener('input', function() {
    this.nextElementSibling.value = this.value;
});
</script>
SCRIPT;

require_once __DIR__ . '/layout/footer.php';
?>

