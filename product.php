<?php
/**
 * ================================================================
 * STOKPRO - Ürün Detay Sayfası (Public Frontend)
 * Tek bir ürünün detaylı görünümü
 * ================================================================
 */

require_once __DIR__ . '/db.php';

$productId = (int)input('id');

if (!$productId) {
    header('Location: index.php');
    exit;
}

// Ürünü getir
$stmt = db()->prepare("
    SELECT p.*, c.title as category_name, c.color as category_color, s.name as supplier_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN suppliers s ON p.supplier_id = s.id
    WHERE p.id = ? AND p.is_active = 1
");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: index.php');
    exit;
}

// Son stok hareketleri
$stmt = db()->prepare("
    SELECT sm.*, a.fullname as admin_name
    FROM stock_movements sm
    LEFT JOIN admins a ON sm.admin_id = a.id
    WHERE sm.product_id = ?
    ORDER BY sm.created_at DESC
    LIMIT 10
");
$stmt->execute([$productId]);
$movements = $stmt->fetchAll();

// Benzer ürünler (aynı kategoriden)
$relatedProducts = [];
if ($product['category_id']) {
    $stmt = db()->prepare("
        SELECT p.*, c.title as category_name, c.color as category_color
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.category_id = ? AND p.id != ? AND p.is_active = 1 AND p.quantity > 0
        ORDER BY RAND()
        LIMIT 4
    ");
    $stmt->execute([$product['category_id'], $productId]);
    $relatedProducts = $stmt->fetchAll();
}

$companyName = getSetting('company_name', 'StokPro');
?>
<!DOCTYPE html>
<html lang="tr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= clean($product['name']) ?> - <?= clean($companyName) ?>">
    <meta name="theme-color" content="#ffffff">
    
    <title><?= clean($product['name']) ?> - <?= clean($companyName) ?></title>
    
    <link rel="icon" type="image/svg+xml" href="assets/img/logo.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/theme.js"></script>
    
    <style>
        .frontend-wrapper {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .frontend-header {
            background: var(--card);
            border-bottom: 1px solid var(--border);
            padding: var(--space-md) var(--space-lg);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .header-inner {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: var(--space-md);
        }
        
        .frontend-logo {
            display: flex;
            align-items: center;
            gap: var(--space-sm);
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text);
        }
        
        .frontend-logo svg {
            color: var(--accent);
        }
        
        .frontend-main {
            flex: 1;
            max-width: 1400px;
            margin: 0 auto;
            padding: var(--space-lg);
            width: 100%;
        }
        
        .product-detail {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: var(--space-xl);
        }
        
        .product-gallery {
            aspect-ratio: 1;
            background: var(--bg);
            border-radius: var(--radius-lg);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-light);
        }
        
        .product-gallery svg {
            width: 120px;
            height: 120px;
        }
        
        .product-title {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--text);
            margin-bottom: var(--space-md);
        }
        
        .product-meta {
            display: flex;
            flex-wrap: wrap;
            gap: var(--space-md);
            margin-bottom: var(--space-lg);
        }
        
        .product-price-big {
            font-size: 2rem;
            font-weight: 700;
            color: var(--accent);
            margin-bottom: var(--space-md);
        }
        
        .product-specs {
            margin-top: var(--space-lg);
        }
        
        .spec-row {
            display: flex;
            padding: var(--space-sm) 0;
            border-bottom: 1px solid var(--border-light);
        }
        
        .spec-label {
            width: 140px;
            color: var(--text-muted);
            font-size: 0.875rem;
        }
        
        .spec-value {
            flex: 1;
            font-weight: 500;
        }
        
        .related-products {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: var(--space-md);
        }
        
        .related-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            overflow: hidden;
            transition: all var(--transition);
        }
        
        .related-card:hover {
            box-shadow: var(--shadow-md);
        }
        
        .related-image {
            aspect-ratio: 1;
            background: var(--bg);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-light);
        }
        
        .related-image svg {
            width: 48px;
            height: 48px;
        }
        
        .related-info {
            padding: var(--space-md);
        }
        
        .related-name {
            font-weight: 500;
            font-size: 0.875rem;
            color: var(--text);
            margin-bottom: var(--space-xs);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .related-price {
            font-weight: 700;
            color: var(--accent);
        }
        
        @media (max-width: 768px) {
            .product-detail {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="frontend-wrapper">
        <!-- Header -->
        <header class="frontend-header">
            <div class="header-inner">
                <a href="index.php" class="frontend-logo">
                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                        <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                        <line x1="12" y1="22.08" x2="12" y2="12"></line>
                    </svg>
                    <?= clean($companyName) ?>
                </a>
                
                <div class="d-flex align-center gap-sm">
                    <a href="index.php" class="btn btn-ghost">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="19" y1="12" x2="5" y2="12"></line>
                            <polyline points="12 19 5 12 12 5"></polyline>
                        </svg>
                        Ürünlere Dön
                    </a>
                    <button class="topbar-icon" data-theme-toggle aria-label="Temayı değiştir">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                        </svg>
                    </button>
                </div>
            </div>
        </header>
        
        <!-- Main Content -->
        <main class="frontend-main">
            <!-- Breadcrumb -->
            <nav style="margin-bottom: var(--space-lg); font-size: 0.875rem;">
                <a href="index.php" style="color: var(--text-muted);">Ürünler</a>
                <span style="color: var(--text-muted); margin: 0 var(--space-sm);">/</span>
                <?php if ($product['category_name']): ?>
                <a href="index.php?category=<?= $product['category_id'] ?>" style="color: var(--text-muted);"><?= clean($product['category_name']) ?></a>
                <span style="color: var(--text-muted); margin: 0 var(--space-sm);">/</span>
                <?php endif; ?>
                <span style="color: var(--text);"><?= clean($product['name']) ?></span>
            </nav>
            
            <!-- Product Detail -->
            <div class="product-detail">
                <!-- Gallery -->
                <div class="product-gallery">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                        <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                        <line x1="12" y1="22.08" x2="12" y2="12"></line>
                    </svg>
                </div>
                
                <!-- Info -->
                <div>
                    <?php if ($product['category_name']): ?>
                    <div style="margin-bottom: var(--space-sm);">
                        <span class="badge" style="background: <?= $product['category_color'] ?>20; color: <?= $product['category_color'] ?>;">
                            <?= clean($product['category_name']) ?>
                        </span>
                    </div>
                    <?php endif; ?>
                    
                    <h1 class="product-title"><?= clean($product['name']) ?></h1>
                    
                    <div class="product-meta">
                        <?php if ($product['sku']): ?>
                        <div>
                            <span class="text-muted">SKU:</span>
                            <code style="background: var(--bg); padding: 2px 8px; border-radius: 4px; margin-left: 4px;">
                                <?= clean($product['sku']) ?>
                            </code>
                        </div>
                        <?php endif; ?>
                        <?php if ($product['barcode']): ?>
                        <div>
                            <span class="text-muted">Barkod:</span>
                            <code style="background: var(--bg); padding: 2px 8px; border-radius: 4px; margin-left: 4px;">
                                <?= clean($product['barcode']) ?>
                            </code>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="product-price-big"><?= formatMoney($product['sale_price']) ?></div>
                    
                    <div class="d-flex align-center gap-md mb-lg">
                        <?= stockStatusBadge($product['quantity'], $product['min_stock']) ?>
                        <span class="text-muted">
                            Stokta <?= number_format($product['quantity']) ?> <?= clean($product['unit']) ?> mevcut
                        </span>
                    </div>
                    
                    <?php if ($product['description']): ?>
                    <div class="card mb-lg">
                        <div class="card-header">
                            <h3 class="card-title">Açıklama</h3>
                        </div>
                        <div class="card-body">
                            <p style="line-height: 1.7;"><?= nl2br(clean($product['description'])) ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Specifications -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Ürün Detayları</h3>
                        </div>
                        <div class="card-body">
                            <div class="product-specs">
                                <?php if ($product['supplier_name']): ?>
                                <div class="spec-row">
                                    <div class="spec-label">Tedarikçi</div>
                                    <div class="spec-value"><?= clean($product['supplier_name']) ?></div>
                                </div>
                                <?php endif; ?>
                                
                                <div class="spec-row">
                                    <div class="spec-label">Birim</div>
                                    <div class="spec-value"><?= clean($product['unit']) ?></div>
                                </div>
                                
                                <?php if ($product['location']): ?>
                                <div class="spec-row">
                                    <div class="spec-label">Depo Konumu</div>
                                    <div class="spec-value"><?= clean($product['location']) ?></div>
                                </div>
                                <?php endif; ?>
                                
                                <div class="spec-row">
                                    <div class="spec-label">Alış Fiyatı</div>
                                    <div class="spec-value"><?= formatMoney($product['purchase_price']) ?></div>
                                </div>
                                
                                <div class="spec-row">
                                    <div class="spec-label">Minimum Stok</div>
                                    <div class="spec-value"><?= number_format($product['min_stock']) ?> <?= clean($product['unit']) ?></div>
                                </div>
                                
                                <div class="spec-row" style="border: none;">
                                    <div class="spec-label">Eklenme Tarihi</div>
                                    <div class="spec-value"><?= formatDate($product['created_at'], 'd.m.Y') ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Stock Movements -->
            <?php if (!empty($movements)): ?>
            <div class="card mt-xl">
                <div class="card-header">
                    <h3 class="card-title">Son Stok Hareketleri</h3>
                </div>
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Tarih</th>
                                <th>Tür</th>
                                <th>Miktar</th>
                                <th>Önceki → Yeni</th>
                                <th>Not</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($movements as $mov): ?>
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
                                <td class="text-muted">
                                    <?= number_format($mov['previous_qty']) ?> → <?= number_format($mov['new_qty']) ?>
                                </td>
                                <td class="text-muted"><?= clean($mov['note'] ?: '-') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Related Products -->
            <?php if (!empty($relatedProducts)): ?>
            <div class="mt-xl">
                <h2 style="font-size: 1.25rem; font-weight: 600; margin-bottom: var(--space-lg);">Benzer Ürünler</h2>
                <div class="related-products">
                    <?php foreach ($relatedProducts as $related): ?>
                    <a href="product.php?id=<?= $related['id'] ?>" class="related-card">
                        <div class="related-image">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                            </svg>
                        </div>
                        <div class="related-info">
                            <div class="related-name"><?= clean($related['name']) ?></div>
                            <div class="related-price"><?= formatMoney($related['sale_price']) ?></div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </main>
        
        <!-- Footer -->
        <footer style="background: var(--card); border-top: 1px solid var(--border); padding: var(--space-lg); text-align: center; color: var(--text-muted); font-size: 0.875rem;">
            &copy; <?= date('Y') ?> <?= clean($companyName) ?>. Tüm hakları saklıdır.
        </footer>
    </div>
    
    <script src="assets/js/app.js"></script>
</body>
</html>

