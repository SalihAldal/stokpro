<?php
/**
 * ================================================================
 * STOKPRO - Sistem Ayarları
 * Genel sistem ayarları ve yapılandırma
 * ================================================================
 */

$pageTitle = 'Ayarlar';
$pageDescription = 'Sistem ayarları ve yapılandırma';

require_once __DIR__ . '/layout/header.php';

$success = false;

// Form gönderildi mi?
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('error', 'Güvenlik doğrulaması başarısız.');
    } else {
        $settings = [
            'company_name' => trim($_POST['company_name'] ?? ''),
            'currency' => trim($_POST['currency'] ?? 'TRY'),
            'currency_symbol' => trim($_POST['currency_symbol'] ?? '₺'),
            'low_stock_threshold' => (int)($_POST['low_stock_threshold'] ?? 10),
            'items_per_page' => (int)($_POST['items_per_page'] ?? 25),
            'date_format' => trim($_POST['date_format'] ?? 'd.m.Y'),
            'tax_rate' => (float)($_POST['tax_rate'] ?? 18),
            'primary_color' => $_POST['primary_color'] ?? '#6366f1'
        ];
        
        foreach ($settings as $key => $value) {
            setSetting($key, $value);
        }
        
        logActivity('update', 'settings', null, null, $settings);
        setFlash('success', 'Ayarlar başarıyla kaydedildi.');
        header('Location: settings.php');
        exit;
    }
}

// Mevcut ayarları al
$settings = [
    'company_name' => getSetting('company_name', 'StokPro Depo Yönetimi'),
    'currency' => getSetting('currency', 'TRY'),
    'currency_symbol' => getSetting('currency_symbol', '₺'),
    'low_stock_threshold' => getSetting('low_stock_threshold', 10),
    'items_per_page' => getSetting('items_per_page', 25),
    'date_format' => getSetting('date_format', 'd.m.Y'),
    'tax_rate' => getSetting('tax_rate', 18),
    'primary_color' => getSetting('primary_color', '#6366f1')
];
?>

<!-- Sayfa Başlığı -->
<div class="page-header">
    <div>
        <h1 class="page-title">Ayarlar</h1>
        <p class="page-subtitle">Sistem yapılandırma ayarları</p>
    </div>
</div>

<form method="POST">
    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
    
    <div class="grid grid-3">
        <div style="grid-column: span 2;">
            <!-- Genel Ayarlar -->
            <div class="card mb-lg">
                <div class="card-header">
                    <h3 class="card-title">Genel Ayarlar</h3>
                </div>
                <div class="card-body">
                    <div class="grid grid-2">
                        <div class="form-group">
                            <label class="form-label" for="company_name">Şirket / Sistem Adı</label>
                            <input type="text" id="company_name" name="company_name" class="input" 
                                   value="<?= clean($settings['company_name']) ?>" placeholder="Şirket Adı">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="primary_color">Tema Rengi</label>
                            <div class="d-flex gap-sm align-center">
                                <input type="color" id="primary_color" name="primary_color" value="<?= $settings['primary_color'] ?>" 
                                       style="width: 50px; height: 38px; padding: 4px; border: 1px solid var(--border); border-radius: var(--radius); cursor: pointer;">
                                <input type="text" class="input" value="<?= $settings['primary_color'] ?>" 
                                       style="flex: 1;" readonly onclick="document.getElementById('primary_color').click()">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Para Birimi ve Fiyatlandırma -->
            <div class="card mb-lg">
                <div class="card-header">
                    <h3 class="card-title">Para Birimi ve Fiyatlandırma</h3>
                </div>
                <div class="card-body">
                    <div class="grid grid-3">
                        <div class="form-group">
                            <label class="form-label" for="currency">Para Birimi</label>
                            <select id="currency" name="currency" class="select">
                                <option value="TRY" <?= $settings['currency'] === 'TRY' ? 'selected' : '' ?>>Türk Lirası (TRY)</option>
                                <option value="USD" <?= $settings['currency'] === 'USD' ? 'selected' : '' ?>>ABD Doları (USD)</option>
                                <option value="EUR" <?= $settings['currency'] === 'EUR' ? 'selected' : '' ?>>Euro (EUR)</option>
                                <option value="GBP" <?= $settings['currency'] === 'GBP' ? 'selected' : '' ?>>İngiliz Sterlini (GBP)</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="currency_symbol">Para Birimi Sembolü</label>
                            <input type="text" id="currency_symbol" name="currency_symbol" class="input" 
                                   value="<?= clean($settings['currency_symbol']) ?>" placeholder="₺">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="tax_rate">Varsayılan KDV Oranı (%)</label>
                            <input type="number" id="tax_rate" name="tax_rate" class="input" 
                                   value="<?= $settings['tax_rate'] ?>" min="0" max="100" step="0.01">
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Stok Ayarları -->
            <div class="card mb-lg">
                <div class="card-header">
                    <h3 class="card-title">Stok Ayarları</h3>
                </div>
                <div class="card-body">
                    <div class="grid grid-2">
                        <div class="form-group">
                            <label class="form-label" for="low_stock_threshold">Düşük Stok Uyarı Eşiği</label>
                            <input type="number" id="low_stock_threshold" name="low_stock_threshold" class="input" 
                                   value="<?= $settings['low_stock_threshold'] ?>" min="1">
                            <div class="form-hint">Bu değerin altındaki ürünler için uyarı gösterilir.</div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="items_per_page">Sayfa Başına Öğe</label>
                            <select id="items_per_page" name="items_per_page" class="select">
                                <option value="10" <?= $settings['items_per_page'] == 10 ? 'selected' : '' ?>>10</option>
                                <option value="25" <?= $settings['items_per_page'] == 25 ? 'selected' : '' ?>>25</option>
                                <option value="50" <?= $settings['items_per_page'] == 50 ? 'selected' : '' ?>>50</option>
                                <option value="100" <?= $settings['items_per_page'] == 100 ? 'selected' : '' ?>>100</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Tarih Formatı -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Tarih ve Saat</h3>
                </div>
                <div class="card-body">
                    <div class="form-group mb-0">
                        <label class="form-label" for="date_format">Tarih Formatı</label>
                        <select id="date_format" name="date_format" class="select" style="max-width: 300px;">
                            <option value="d.m.Y" <?= $settings['date_format'] === 'd.m.Y' ? 'selected' : '' ?>>31.12.2024 (Gün.Ay.Yıl)</option>
                            <option value="d/m/Y" <?= $settings['date_format'] === 'd/m/Y' ? 'selected' : '' ?>>31/12/2024 (Gün/Ay/Yıl)</option>
                            <option value="Y-m-d" <?= $settings['date_format'] === 'Y-m-d' ? 'selected' : '' ?>>2024-12-31 (Yıl-Ay-Gün)</option>
                            <option value="m/d/Y" <?= $settings['date_format'] === 'm/d/Y' ? 'selected' : '' ?>>12/31/2024 (Ay/Gün/Yıl)</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Sağ Kolon -->
        <div>
            <!-- Kaydet -->
            <div class="card mb-lg">
                <div class="card-body">
                    <button type="submit" class="btn btn-primary btn-lg w-full">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                            <polyline points="17 21 17 13 7 13 7 21"></polyline>
                            <polyline points="7 3 7 8 15 8"></polyline>
                        </svg>
                        Ayarları Kaydet
                    </button>
                </div>
            </div>
            
            <!-- Export/Import -->
            <div class="card mb-lg">
                <div class="card-header">
                    <h3 class="card-title">Veri Yönetimi</h3>
                </div>
                <div class="card-body">
                    <a href="../api/export.php?type=products" class="btn btn-secondary w-full mb-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="7 10 12 15 17 10"></polyline>
                            <line x1="12" y1="15" x2="12" y2="3"></line>
                        </svg>
                        Ürünleri CSV'ye Aktar
                    </a>
                    <a href="../api/export.php?type=movements" class="btn btn-secondary w-full">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="7 10 12 15 17 10"></polyline>
                            <line x1="12" y1="15" x2="12" y2="3"></line>
                        </svg>
                        Stok Hareketlerini Aktar
                    </a>
                </div>
            </div>
            
            <!-- Sistem Bilgisi -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Sistem Bilgisi</h3>
                </div>
                <div class="card-body">
                    <div style="font-size: 0.8125rem;">
                        <div class="d-flex justify-between mb-sm">
                            <span class="text-muted">Versiyon</span>
                            <span class="font-medium"><?= APP_VERSION ?></span>
                        </div>
                        <div class="d-flex justify-between mb-sm">
                            <span class="text-muted">PHP Versiyonu</span>
                            <span class="font-medium"><?= PHP_VERSION ?></span>
                        </div>
                        <div class="d-flex justify-between mb-sm">
                            <span class="text-muted">Veritabanı</span>
                            <span class="font-medium">MySQL</span>
                        </div>
                        <div class="d-flex justify-between">
                            <span class="text-muted">Sunucu</span>
                            <span class="font-medium"><?= $_SERVER['SERVER_SOFTWARE'] ?? 'Bilinmiyor' ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<?php
$pageScripts = <<<SCRIPT
<script>
// Renk input senkronizasyonu
document.getElementById('primary_color').addEventListener('input', function() {
    this.nextElementSibling.value = this.value;
});
</script>
SCRIPT;

require_once __DIR__ . '/layout/footer.php';
?>

