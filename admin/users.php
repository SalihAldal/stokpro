<?php
/**
 * ================================================================
 * STOKPRO - Kullanıcı Yönetimi
 * Admin ve personel hesapları
 * ================================================================
 */

$pageTitle = 'Kullanıcılar';
$pageDescription = 'Sistem kullanıcıları yönetimi';

require_once __DIR__ . '/layout/header.php';

// Sadece admin erişebilir
requireAdmin();

$editId = (int)input('id');
$errors = [];
$editUser = null;

// Düzenleme modunda mı?
if ($editId) {
    $stmt = db()->prepare("SELECT * FROM admins WHERE id = ?");
    $stmt->execute([$editId]);
    $editUser = $stmt->fetch();
    if (!$editUser) {
        $editId = 0;
    }
}

// Form verisi
$formData = $editUser ? [
    'username' => $editUser['username'],
    'fullname' => $editUser['fullname'],
    'email' => $editUser['email'],
    'role' => $editUser['role'],
    'is_active' => $editUser['is_active']
] : [
    'username' => '',
    'fullname' => '',
    'email' => '',
    'role' => 'staff',
    'is_active' => 1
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
            if ($deleteId && $deleteId !== $_SESSION['admin_id']) {
                $stmt = db()->prepare("DELETE FROM admins WHERE id = ?");
                $stmt->execute([$deleteId]);
                logActivity('delete', 'admins', $deleteId);
                setFlash('success', 'Kullanıcı silindi.');
                header('Location: users.php');
                exit;
            }
        }
        
        // EKLEME / GÜNCELLEME
        else {
            $formData = [
                'username' => trim($_POST['username'] ?? ''),
                'fullname' => trim($_POST['fullname'] ?? ''),
                'email' => trim($_POST['email'] ?? ''),
                'role' => $_POST['role'] ?? 'staff',
                'is_active' => isset($_POST['is_active']) ? 1 : 0
            ];
            $password = $_POST['password'] ?? '';
            
            // Validasyon
            if (empty($formData['username'])) {
                $errors['username'] = 'Kullanıcı adı zorunludur.';
            } elseif (strlen($formData['username']) < 3) {
                $errors['username'] = 'Kullanıcı adı en az 3 karakter olmalıdır.';
            }
            
            // Username benzersiz mi?
            $stmt = db()->prepare("SELECT id FROM admins WHERE username = ? AND id != ?");
            $stmt->execute([$formData['username'], $editId ?: 0]);
            if ($stmt->fetch()) {
                $errors['username'] = 'Bu kullanıcı adı zaten kullanılıyor.';
            }
            
            if (!empty($formData['email']) && !filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Geçerli bir e-posta adresi girin.';
            }
            
            // Yeni kullanıcı için şifre zorunlu
            if (!$editId && empty($password)) {
                $errors['password'] = 'Şifre zorunludur.';
            } elseif (!empty($password) && strlen($password) < 6) {
                $errors['password'] = 'Şifre en az 6 karakter olmalıdır.';
            }
            
            // Kaydet
            if (empty($errors)) {
                try {
                    if ($editId) {
                        // Güncelle
                        if (!empty($password)) {
                            $stmt = db()->prepare("
                                UPDATE admins SET username = ?, fullname = ?, email = ?, role = ?, is_active = ?, password = ?, updated_at = NOW()
                                WHERE id = ?
                            ");
                            $stmt->execute([
                                $formData['username'],
                                $formData['fullname'] ?: null,
                                $formData['email'] ?: null,
                                $formData['role'],
                                $formData['is_active'],
                                hashPassword($password),
                                $editId
                            ]);
                        } else {
                            $stmt = db()->prepare("
                                UPDATE admins SET username = ?, fullname = ?, email = ?, role = ?, is_active = ?, updated_at = NOW()
                                WHERE id = ?
                            ");
                            $stmt->execute([
                                $formData['username'],
                                $formData['fullname'] ?: null,
                                $formData['email'] ?: null,
                                $formData['role'],
                                $formData['is_active'],
                                $editId
                            ]);
                        }
                        logActivity('update', 'admins', $editId);
                        setFlash('success', 'Kullanıcı güncellendi.');
                    } else {
                        // Ekle
                        $stmt = db()->prepare("
                            INSERT INTO admins (username, fullname, email, role, is_active, password)
                            VALUES (?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([
                            $formData['username'],
                            $formData['fullname'] ?: null,
                            $formData['email'] ?: null,
                            $formData['role'],
                            $formData['is_active'],
                            hashPassword($password)
                        ]);
                        $newId = db()->lastInsertId();
                        logActivity('create', 'admins', $newId);
                        setFlash('success', 'Kullanıcı başarıyla eklendi.');
                    }
                    
                    header('Location: users.php');
                    exit;
                    
                } catch (PDOException $e) {
                    error_log("User Error: " . $e->getMessage());
                    $errors['general'] = 'Bir hata oluştu.';
                }
            }
        }
    }
}

// Kullanıcıları getir
$users = db()->query("SELECT * FROM admins ORDER BY role ASC, username ASC")->fetchAll();
?>

<!-- Sayfa Başlığı -->
<div class="page-header">
    <div>
        <h1 class="page-title">Kullanıcılar</h1>
        <p class="page-subtitle"><?= count($users) ?> kullanıcı</p>
    </div>
</div>

<div class="grid grid-3">
    <!-- Sol: Kullanıcı Listesi -->
    <div style="grid-column: span 2;">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Tüm Kullanıcılar</h3>
            </div>
            
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kullanıcı</th>
                            <th>E-posta</th>
                            <th>Rol</th>
                            <th>Durum</th>
                            <th>Son Giriş</th>
                            <th style="width: 100px;">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-center gap-sm">
                                    <div class="user-avatar" style="width: 32px; height: 32px; font-size: 0.75rem;">
                                        <?= strtoupper(substr($user['fullname'] ?: $user['username'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div class="font-medium"><?= clean($user['fullname'] ?: $user['username']) ?></div>
                                        <div class="text-muted" style="font-size: 0.75rem;">@<?= clean($user['username']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-muted"><?= clean($user['email'] ?: '-') ?></td>
                            <td>
                                <?php if ($user['role'] === 'admin'): ?>
                                <span class="badge badge-primary">Yönetici</span>
                                <?php else: ?>
                                <span class="badge badge-secondary">Personel</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($user['is_active']): ?>
                                <span class="badge badge-success">Aktif</span>
                                <?php else: ?>
                                <span class="badge badge-danger">Pasif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-muted" style="font-size: 0.8125rem;">
                                <?= $user['last_login'] ? formatDate($user['last_login']) : 'Hiç giriş yapmadı' ?>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="users.php?id=<?= $user['id'] ?>" class="btn btn-ghost btn-icon btn-sm" title="Düzenle">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                        </svg>
                                    </a>
                                    <?php if ($user['id'] !== $_SESSION['admin_id']): ?>
                                    <button type="button" class="btn btn-ghost btn-icon btn-sm text-danger" 
                                            onclick="deleteUser(<?= $user['id'] ?>, '<?= clean(addslashes($user['username'])) ?>')" 
                                            title="Sil">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="3 6 5 6 21 6"></polyline>
                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                        </svg>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Sağ: Ekleme/Düzenleme Formu -->
    <div>
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><?= $editId ? 'Kullanıcı Düzenle' : 'Yeni Kullanıcı' ?></h3>
                <?php if ($editId): ?>
                <a href="users.php" class="btn btn-ghost btn-sm">İptal</a>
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
                        <label class="form-label" for="username">
                            Kullanıcı Adı <span class="required">*</span>
                        </label>
                        <input type="text" id="username" name="username" class="input <?= isset($errors['username']) ? 'error' : '' ?>" 
                               value="<?= clean($formData['username']) ?>" placeholder="kullanici_adi">
                        <?php if (isset($errors['username'])): ?>
                        <div class="form-error"><?= $errors['username'] ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="fullname">Ad Soyad</label>
                        <input type="text" id="fullname" name="fullname" class="input" 
                               value="<?= clean($formData['fullname']) ?>" placeholder="Ad Soyad">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="email">E-posta</label>
                        <input type="email" id="email" name="email" class="input <?= isset($errors['email']) ? 'error' : '' ?>" 
                               value="<?= clean($formData['email']) ?>" placeholder="ornek@email.com">
                        <?php if (isset($errors['email'])): ?>
                        <div class="form-error"><?= $errors['email'] ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="password">
                            Şifre <?= $editId ? '' : '<span class="required">*</span>' ?>
                        </label>
                        <input type="password" id="password" name="password" class="input <?= isset($errors['password']) ? 'error' : '' ?>" 
                               placeholder="<?= $editId ? 'Değiştirmek için doldurun' : 'En az 6 karakter' ?>">
                        <?php if (isset($errors['password'])): ?>
                        <div class="form-error"><?= $errors['password'] ?></div>
                        <?php endif; ?>
                        <?php if ($editId): ?>
                        <div class="form-hint">Boş bırakırsanız şifre değişmez.</div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="role">Rol</label>
                        <select id="role" name="role" class="select">
                            <option value="staff" <?= $formData['role'] === 'staff' ? 'selected' : '' ?>>Personel</option>
                            <option value="admin" <?= $formData['role'] === 'admin' ? 'selected' : '' ?>>Yönetici</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="checkbox-wrapper">
                            <input type="checkbox" name="is_active" class="checkbox" <?= $formData['is_active'] ? 'checked' : '' ?>>
                            <span>Aktif kullanıcı</span>
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-full">
                        <?= $editId ? 'Güncelle' : 'Kullanıcı Ekle' ?>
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
function deleteUser(id, username) {
    Modal.confirm({
        title: 'Kullanıcı Sil',
        message: '<strong>@' + username + '</strong> kullanıcısını silmek istediğinize emin misiniz?',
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

