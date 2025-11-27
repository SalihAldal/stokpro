<?php
/**
 * ================================================================
 * STOKPRO - Dashboard
 * Ana yönetim paneli sayfası
 * ================================================================
 */

$pageTitle = 'Dashboard';
$pageDescription = 'Genel Bakış ve İstatistikler';

require_once __DIR__ . '/layout/header.php';

// ================================================================
// İSTATİSTİKLER
// ================================================================

// Toplam ürün sayısı
$totalProducts = db()->query("SELECT COUNT(*) FROM products WHERE is_active = 1")->fetchColumn();

// Kritik stok sayısı
$criticalStock = db()->query("SELECT COUNT(*) FROM products WHERE quantity <= min_stock AND quantity > 0 AND is_active = 1")->fetchColumn();

// Stok tükenen ürünler
$outOfStock = db()->query("SELECT COUNT(*) FROM products WHERE quantity = 0 AND is_active = 1")->fetchColumn();

// Toplam tedarikçi
$totalSuppliers = db()->query("SELECT COUNT(*) FROM suppliers WHERE is_active = 1")->fetchColumn();

// Bu ay stok hareketleri
$monthlyMovements = db()->query("
    SELECT COUNT(*) FROM stock_movements 
    WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) 
    AND YEAR(created_at) = YEAR(CURRENT_DATE())
")->fetchColumn();

// Toplam stok değeri
$totalValue = db()->query("SELECT COALESCE(SUM(quantity * purchase_price), 0) FROM products WHERE is_active = 1")->fetchColumn();

// ================================================================
// GRAFİK VERİLERİ
// ================================================================

// Kategori bazlı ürün dağılımı
$categoryData = db()->query("
    SELECT c.title, COUNT(p.id) as count, c.color
    FROM categories c
    LEFT JOIN products p ON c.id = p.category_id AND p.is_active = 1
    WHERE c.is_active = 1
    GROUP BY c.id
    ORDER BY count DESC
    LIMIT 8
")->fetchAll();

$categoryLabels = array_column($categoryData, 'title');
$categoryValues = array_column($categoryData, 'count');
$categoryColors = array_column($categoryData, 'color');

// Son 7 gün stok hareketleri
$last7DaysMovements = db()->query("
    SELECT 
        DATE(created_at) as date,
        SUM(CASE WHEN type = 'in' THEN qty ELSE 0 END) as stock_in,
        SUM(CASE WHEN type = 'out' THEN qty ELSE 0 END) as stock_out
    FROM stock_movements
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at)
    ORDER BY date ASC
")->fetchAll();

// ================================================================
// SON HAREKETLİLİKLER
// ================================================================

// Son 10 stok hareketi
$recentMovements = db()->query("
    SELECT sm.*, p.name as product_name, p.sku, a.fullname as admin_name
    FROM stock_movements sm
    JOIN products p ON sm.product_id = p.id
    LEFT JOIN admins a ON sm.admin_id = a.id
    ORDER BY sm.created_at DESC
    LIMIT 10
")->fetchAll();

// Kritik stoktaki ürünler
$criticalProducts = db()->query("
    SELECT p.*, c.title as category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.quantity <= p.min_stock AND p.is_active = 1
    ORDER BY p.quantity ASC
    LIMIT 5
")->fetchAll();
?>

<!-- Sayfa Başlığı -->
<div class="page-header">
    <div>
        <h1 class="page-title">Dashboard</h1>
        <p class="page-subtitle">Depo ve stok durumunuzun genel görünümü</p>
    </div>
    <div class="page-actions">
        <a href="product-add.php" class="btn btn-primary">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            Yeni Ürün
        </a>
    </div>
</div>

<!-- İstatistik Kartları -->
<div class="grid grid-4 mb-lg">
    <!-- Toplam Ürün -->
    <div class="card stat-card">
        <div class="stat-card-header">
            <div class="stat-icon primary">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                </svg>
            </div>
        </div>
        <div class="stat-value"><?= number_format($totalProducts) ?></div>
        <div class="stat-label">Toplam Ürün</div>
    </div>
    
    <!-- Kritik Stok -->
    <div class="card stat-card">
        <div class="stat-card-header">
            <div class="stat-icon warning">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                    <line x1="12" y1="9" x2="12" y2="13"></line>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
            </div>
        </div>
        <div class="stat-value"><?= number_format($criticalStock + $outOfStock) ?></div>
        <div class="stat-label">Kritik/Tükenen Stok</div>
        <?php if ($criticalStock > 0 || $outOfStock > 0): ?>
        <a href="products.php?stock=critical" class="stat-change down">
            <span><?= $outOfStock ?> tükenen, <?= $criticalStock ?> kritik</span>
        </a>
        <?php endif; ?>
    </div>
    
    <!-- Toplam Tedarikçi -->
    <div class="card stat-card">
        <div class="stat-card-header">
            <div class="stat-icon success">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
            </div>
        </div>
        <div class="stat-value"><?= number_format($totalSuppliers) ?></div>
        <div class="stat-label">Tedarikçi</div>
    </div>
    
    <!-- Bu Ay Hareket -->
    <div class="card stat-card">
        <div class="stat-card-header">
            <div class="stat-icon info">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline>
                    <polyline points="17 6 23 6 23 12"></polyline>
                </svg>
            </div>
        </div>
        <div class="stat-value"><?= number_format($monthlyMovements) ?></div>
        <div class="stat-label">Bu Ay Hareket</div>
    </div>
</div>

<!-- Toplam Stok Değeri Banner -->
<div class="card mb-lg" style="background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%); color: white;">
    <div class="card-body" style="padding: var(--space-lg);">
        <div class="d-flex align-center justify-between flex-wrap gap-md">
            <div>
                <div style="font-size: 0.875rem; opacity: 0.9; margin-bottom: var(--space-xs);">Toplam Stok Değeri (Maliyet)</div>
                <div style="font-size: 2rem; font-weight: 700;"><?= formatMoney($totalValue) ?></div>
            </div>
            <a href="products.php" class="btn" style="background: rgba(255,255,255,0.2); color: white;">
                Tüm Ürünleri Gör
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
            </a>
        </div>
    </div>
</div>

<!-- Grafikler -->
<div class="grid grid-2 mb-lg">
    <!-- Kategori Dağılımı -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Kategori Bazlı Ürün Dağılımı</h3>
        </div>
        <div class="card-body">
            <div class="chart-container" style="height: 280px;">
                <canvas id="categoryChart"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Son 7 Gün Hareketler -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Son 7 Gün Stok Hareketleri</h3>
        </div>
        <div class="card-body">
            <div class="chart-container" style="height: 280px;">
                <canvas id="movementsChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Alt Bölüm: Son Hareketler ve Kritik Stok -->
<div class="grid grid-2">
    <!-- Son Stok Hareketleri -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Son Stok Hareketleri</h3>
            <a href="stock-movements.php" class="btn btn-ghost btn-sm">Tümünü Gör</a>
        </div>
        <div class="card-body p-0">
            <?php if (empty($recentMovements)): ?>
            <div class="empty-state">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="3" y1="9" x2="21" y2="9"></line>
                    <line x1="9" y1="21" x2="9" y2="9"></line>
                </svg>
                <p class="empty-state-title">Henüz hareket yok</p>
                <p class="empty-state-text">Stok hareketleri burada görünecek</p>
            </div>
            <?php else: ?>
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Ürün</th>
                            <th>Tür</th>
                            <th>Miktar</th>
                            <th>Tarih</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentMovements as $movement): ?>
                        <tr>
                            <td>
                                <div style="font-weight: 500;"><?= clean($movement['product_name']) ?></div>
                                <div class="text-muted" style="font-size: 0.75rem;"><?= clean($movement['sku']) ?></div>
                            </td>
                            <td>
                                <?php if ($movement['type'] === 'in'): ?>
                                <span class="badge badge-success">Giriş</span>
                                <?php else: ?>
                                <span class="badge badge-danger">Çıkış</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="font-medium <?= $movement['type'] === 'in' ? 'text-success' : 'text-danger' ?>">
                                    <?= $movement['type'] === 'in' ? '+' : '-' ?><?= number_format($movement['qty']) ?>
                                </span>
                            </td>
                            <td class="text-muted"><?= timeAgo($movement['created_at']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Kritik Stok Uyarıları -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--warning); margin-right: 8px; vertical-align: -3px;">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                    <line x1="12" y1="9" x2="12" y2="13"></line>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
                Kritik Stok Uyarıları
            </h3>
            <a href="products.php?stock=critical" class="btn btn-ghost btn-sm">Tümünü Gör</a>
        </div>
        <div class="card-body p-0">
            <?php if (empty($criticalProducts)): ?>
            <div class="empty-state">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="color: var(--success)">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
                <p class="empty-state-title">Harika!</p>
                <p class="empty-state-text">Tüm stoklar yeterli seviyede</p>
            </div>
            <?php else: ?>
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Ürün</th>
                            <th>Stok</th>
                            <th>Min. Stok</th>
                            <th>Durum</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($criticalProducts as $product): ?>
                        <tr>
                            <td>
                                <div style="font-weight: 500;"><?= clean($product['name']) ?></div>
                                <div class="text-muted" style="font-size: 0.75rem;"><?= clean($product['category_name'] ?? 'Kategorisiz') ?></div>
                            </td>
                            <td class="font-medium <?= $product['quantity'] == 0 ? 'text-danger' : 'text-warning' ?>">
                                <?= number_format($product['quantity']) ?>
                            </td>
                            <td class="text-muted"><?= number_format($product['min_stock']) ?></td>
                            <td><?= stockStatusBadge($product['quantity'], $product['min_stock']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
// Grafik verileri için JavaScript
$pageScripts = <<<SCRIPT
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Kategori Pasta Grafiği
    const categoryData = {
        labels: <?= json_encode($categoryLabels) ?>,
        values: <?= json_encode(array_map('intval', $categoryValues)) ?>,
        colors: <?= json_encode($categoryColors) ?>
    };
    
    if (categoryData.values.some(v => v > 0)) {
        Charts.createPieChart('categoryChart', categoryData, { type: 'doughnut' });
    } else {
        document.getElementById('categoryChart').parentElement.innerHTML = '<div class="empty-state"><p class="text-muted">Henüz kategori verisi yok</p></div>';
    }
    
    // Son 7 Gün Çubuk Grafiği
    const movementsDates = <?= json_encode(array_column($last7DaysMovements, 'date')) ?>;
    const stockIn = <?= json_encode(array_map('intval', array_column($last7DaysMovements, 'stock_in'))) ?>;
    const stockOut = <?= json_encode(array_map('intval', array_column($last7DaysMovements, 'stock_out'))) ?>;
    
    // Tarih formatla
    const formattedDates = movementsDates.map(date => {
        const d = new Date(date);
        return d.toLocaleDateString('tr-TR', { day: 'numeric', month: 'short' });
    });
    
    if (movementsDates.length > 0) {
        Charts.createBarChart('movementsChart', {
            labels: formattedDates,
            datasets: [
                {
                    label: 'Giriş',
                    data: stockIn,
                    backgroundColor: '#22c55e',
                    borderRadius: 6,
                    maxBarThickness: 30
                },
                {
                    label: 'Çıkış',
                    data: stockOut,
                    backgroundColor: '#ef4444',
                    borderRadius: 6,
                    maxBarThickness: 30
                }
            ]
        });
    } else {
        document.getElementById('movementsChart').parentElement.innerHTML = '<div class="empty-state"><p class="text-muted">Son 7 günde hareket yok</p></div>';
    }
});
</script>
SCRIPT;

require_once __DIR__ . '/layout/footer.php';
?>

