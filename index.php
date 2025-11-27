<?php
/**
 * ================================================================
 * STOKPRO - Ürün Kataloğu (Public Frontend)
 * Ürün arama ve listeleme
 * ================================================================
 */

require_once __DIR__ . '/db.php';

// Filtreler
$search = input('search');
$categoryId = (int)input('category');
$view = input('view', 'grid'); // grid veya list
$page = max(1, (int)input('page', 1));
$perPage = 24;

// Sorgu oluştur
$where = ["p.is_active = 1", "p.quantity > 0"];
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

$whereClause = implode(' AND ', $where);

// Toplam sayı
$stmt = db()->prepare("SELECT COUNT(*) FROM products p WHERE {$whereClause}");
$stmt->execute($params);
$totalProducts = $stmt->fetchColumn();

$pagination = paginate($totalProducts, $page, $perPage);

// Ürünleri getir
$stmt = db()->prepare("
    SELECT p.*, c.title as category_name, c.color as category_color
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE {$whereClause}
    ORDER BY p.name ASC
    LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}
");
$stmt->execute($params);
$products = $stmt->fetchAll();

// Kategoriler
$categories = db()->query("
    SELECT c.*, COUNT(p.id) as product_count
    FROM categories c
    LEFT JOIN products p ON c.id = p.category_id AND p.is_active = 1 AND p.quantity > 0
    WHERE c.is_active = 1
    GROUP BY c.id
    HAVING product_count > 0
    ORDER BY c.title
")->fetchAll();

$companyName = getSetting('company_name', 'StokPro');
?>
<!DOCTYPE html>
<html lang="tr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= clean($companyName) ?> - Ürün Kataloğu">
    <meta name="theme-color" content="#ffffff">
    
    <title>Ürün Kataloğu - <?= clean($companyName) ?></title>
    
    <link rel="icon" type="image/svg+xml" href="assets/img/logo.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/theme.js"></script>
    
    <style>
        /* Frontend Özel Stiller */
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
        
        .header-search {
            flex: 1;
            max-width: 500px;
        }
        
        .frontend-main {
            flex: 1;
            max-width: 1400px;
            margin: 0 auto;
            padding: var(--space-lg);
            width: 100%;
        }
        
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: var(--space-lg);
        }
        
        .product-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            overflow: hidden;
            transition: all var(--transition);
        }
        
        .product-card:hover {
            box-shadow: var(--shadow-lg);
            transform: translateY(-4px);
        }
        
        .product-image {
            aspect-ratio: 1;
            background: var(--bg);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-light);
        }
        
        .product-image svg {
            width: 64px;
            height: 64px;
        }
        
        .product-info {
            padding: var(--space-md);
        }
        
        .product-category {
            font-size: 0.75rem;
            margin-bottom: var(--space-xs);
        }
        
        .product-name {
            font-size: 1rem;
            font-weight: 600;
            color: var(--text);
            margin-bottom: var(--space-xs);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .product-sku {
            font-size: 0.75rem;
            color: var(--text-muted);
            font-family: var(--font-mono);
            margin-bottom: var(--space-sm);
        }
        
        .product-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: var(--space-sm);
            border-top: 1px solid var(--border-light);
        }
        
        .product-price {
            font-size: 1.125rem;
            font-weight: 700;
            color: var(--accent);
        }
        
        .product-stock {
            font-size: 0.8125rem;
        }
        
        .frontend-sidebar {
            width: 250px;
            flex-shrink: 0;
        }
        
        .content-with-sidebar {
            display: flex;
            gap: var(--space-xl);
        }
        
        .content-main {
            flex: 1;
            min-width: 0;
        }
        
        @media (max-width: 1024px) {
            .frontend-sidebar {
                display: none;
            }
        }
        
        @media (max-width: 768px) {
            .header-search {
                display: none;
            }
            
            .product-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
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
                
                <form method="GET" class="header-search">
                    <div class="input-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="text" name="search" class="input" placeholder="Ürün ara..." value="<?= clean($search) ?>">
                    </div>
                </form>
                
                <div class="d-flex align-center gap-sm">
                    <button class="topbar-icon" data-theme-toggle aria-label="Temayı değiştir">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                        </svg>
                    </button>
                    <a href="admin/login.php" class="btn btn-secondary btn-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                            <polyline points="10 17 15 12 10 7"></polyline>
                            <line x1="15" y1="12" x2="3" y2="12"></line>
                        </svg>
                        Yönetim
                    </a>
                </div>
            </div>
        </header>
        
        <!-- Main Content -->
        <main class="frontend-main">
            <div class="content-with-sidebar">
                <!-- Sidebar -->
                <aside class="frontend-sidebar">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Kategoriler</h3>
                        </div>
                        <div class="card-body p-0">
                            <a href="index.php" class="nav-item <?= !$categoryId ? 'active' : '' ?>" style="margin: 0; border-radius: 0;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="3" width="7" height="7"></rect>
                                    <rect x="14" y="3" width="7" height="7"></rect>
                                    <rect x="14" y="14" width="7" height="7"></rect>
                                    <rect x="3" y="14" width="7" height="7"></rect>
                                </svg>
                                <span>Tüm Ürünler</span>
                                <span class="nav-badge" style="background: var(--bg); color: var(--text-muted);"><?= $totalProducts ?></span>
                            </a>
                            <?php foreach ($categories as $cat): ?>
                            <a href="index.php?category=<?= $cat['id'] ?>" class="nav-item <?= $categoryId == $cat['id'] ? 'active' : '' ?>" style="margin: 0; border-radius: 0;">
                                <span style="width: 10px; height: 10px; border-radius: 50%; background: <?= $cat['color'] ?>; flex-shrink: 0;"></span>
                                <span><?= clean($cat['title']) ?></span>
                                <span class="nav-badge" style="background: var(--bg); color: var(--text-muted);"><?= $cat['product_count'] ?></span>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </aside>
                
                <!-- Products -->
                <div class="content-main">
                    <!-- Header -->
                    <div class="page-header">
                        <div>
                            <h1 class="page-title">
                                <?php if ($search): ?>
                                "<?= clean($search) ?>" için sonuçlar
                                <?php elseif ($categoryId): ?>
                                <?php 
                                    $currentCat = array_filter($categories, fn($c) => $c['id'] == $categoryId);
                                    echo clean(reset($currentCat)['title'] ?? 'Kategori');
                                ?>
                                <?php else: ?>
                                Tüm Ürünler
                                <?php endif; ?>
                            </h1>
                            <p class="page-subtitle"><?= number_format($totalProducts) ?> ürün bulundu</p>
                        </div>
                    </div>
                    
                    <?php if (empty($products)): ?>
                    <div class="card">
                        <div class="empty-state">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                            <p class="empty-state-title">Ürün bulunamadı</p>
                            <p class="empty-state-text">Arama kriterlerinize uygun ürün bulunamadı.</p>
                            <a href="index.php" class="btn btn-primary">Tüm Ürünleri Göster</a>
                        </div>
                    </div>
                    <?php else: ?>
                    
                    <!-- Product Grid -->
                    <div class="product-grid">
                        <?php foreach ($products as $product): ?>
                        <a href="product.php?id=<?= $product['id'] ?>" class="product-card">
                            <div class="product-image">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                                    <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                                    <line x1="12" y1="22.08" x2="12" y2="12"></line>
                                </svg>
                            </div>
                            <div class="product-info">
                                <?php if ($product['category_name']): ?>
                                <div class="product-category">
                                    <span class="badge" style="background: <?= $product['category_color'] ?>20; color: <?= $product['category_color'] ?>;">
                                        <?= clean($product['category_name']) ?>
                                    </span>
                                </div>
                                <?php endif; ?>
                                <h3 class="product-name"><?= clean($product['name']) ?></h3>
                                <?php if ($product['sku']): ?>
                                <div class="product-sku"><?= clean($product['sku']) ?></div>
                                <?php endif; ?>
                                <div class="product-footer">
                                    <div class="product-price"><?= formatMoney($product['sale_price']) ?></div>
                                    <div class="product-stock">
                                        <?= stockStatusBadge($product['quantity'], $product['min_stock']) ?>
                                    </div>
                                </div>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($pagination['total_pages'] > 1): ?>
                    <div class="card mt-lg">
                        <div class="card-body">
                            <div class="pagination">
                                <div class="pagination-info">
                                    Sayfa <?= $pagination['current_page'] ?> / <?= $pagination['total_pages'] ?>
                                </div>
                                <div class="pagination-buttons">
                                    <?php 
                                    $queryParams = $_GET;
                                    unset($queryParams['page']);
                                    $queryString = http_build_query($queryParams);
                                    $baseUrl = 'index.php' . ($queryString ? "?{$queryString}&" : '?');
                                    ?>
                                    
                                    <a href="<?= $baseUrl ?>page=<?= $pagination['current_page'] - 1 ?>" class="pagination-btn" <?= !$pagination['has_prev'] ? 'disabled' : '' ?>>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"></polyline></svg>
                                    </a>
                                    
                                    <?php for ($i = max(1, $pagination['current_page'] - 2); $i <= min($pagination['total_pages'], $pagination['current_page'] + 2); $i++): ?>
                                    <a href="<?= $baseUrl ?>page=<?= $i ?>" class="pagination-btn <?= $i === $pagination['current_page'] ? 'active' : '' ?>">
                                        <?= $i ?>
                                    </a>
                                    <?php endfor; ?>
                                    
                                    <a href="<?= $baseUrl ?>page=<?= $pagination['current_page'] + 1 ?>" class="pagination-btn" <?= !$pagination['has_next'] ? 'disabled' : '' ?>>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"></polyline></svg>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php endif; ?>
                </div>
            </div>
        </main>
        
        <!-- Footer -->
        <footer style="background: var(--card); border-top: 1px solid var(--border); padding: var(--space-lg); text-align: center; color: var(--text-muted); font-size: 0.875rem;">
            &copy; <?= date('Y') ?> <?= clean($companyName) ?>. Tüm hakları saklıdır.
        </footer>
    </div>
    
    <script src="assets/js/app.js"></script>
</body>
</html>

