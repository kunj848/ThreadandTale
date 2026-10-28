<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/services/ProductService.php';

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = max(5, min(100, (int)($_GET['per_page'] ?? 10)));
$search = trim($_GET['search'] ?? '');
$categoryId = !empty($_GET['category']) ? (int)$_GET['category'] : null;
$status = $_GET['status'] ?? 'all';

$result = ProductService::getProducts([
    'search' => $search,
    'category_id' => $categoryId,
    'status' => $status
], $page, $perPage);

$products = $result['products'];
$total = $result['total'];
$totalPages = $result['total_pages'];
$categories = ProductService::getCategories(false);
$flashes = get_flashes();

// Prepare JSON products for Three.js 3D Showcase
$catalogJsonProducts = array_map(function($p) {
    return [
        'id' => (int)$p['id'],
        'name' => $p['name'],
        'sku' => $p['sku'],
        'price' => (float)$p['price'],
        'price_formatted' => format_price($p['price']),
        'sale_price' => !empty($p['sale_price']) ? format_price($p['sale_price']) : null,
        'image_url' => asset($p['image_url']),
        'category_name' => $p['category_name'] ?? 'Haute Couture',
        'category_slug' => $p['category_slug'] ?? 'women',
        'status' => $p['status'] ?? 'active',
        'stock' => (int)$p['stock_quantity'],
        'short_description' => $p['short_description'] ?? '',
        'description' => $p['description'] ?? '',
        'is_featured' => !empty($p['is_featured']),
        'slug' => $p['slug'] ?? '',
        'edit_url' => base_url('admin/product-edit.php?id=' . $p['id']),
        'view_url' => base_url('client/product-details.php?slug=' . urlencode($p['slug'] ?? ''))
    ];
}, $products);

$initialProduct = !empty($products[0]) ? $products[0] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="Thread & Tale Product Catalog — Executive haute couture luxury inventory suite.">
    <title>Product Catalog — Thread & Tale Admin</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    
    <!-- Google Fonts & Font Awesome -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alex+Brush&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400;1,600&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Admin Design System -->
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
    
    <!-- Three.js Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="admin-main">
    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="admin-content" role="main">
        <!-- Flash notifications -->
        <?php foreach ($flashes as $flash): ?>
            <div style="background: #DEF7EC; border: 1px solid #03543F; color: #03543F; padding: 0.85rem 1.25rem; border-radius: 12px; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.65rem;">
                <i class="fas fa-check-circle"></i> <?= e($flash['message']) ?>
            </div>
        <?php endforeach; ?>

        <!-- 1. Hero Showcase Banner with Realistic 3D Product Canvas & Turntable -->
        <section class="catalog-hero" aria-label="Catalog Overview Banner">
            <div class="catalog-hero-left">
                <h1 class="catalog-title">Product Catalog</h1>
                <p class="catalog-subtitle">Manage, create, and optimize your luxury inventory.</p>
                <a href="<?= base_url('admin/product-add.php') ?>" class="btn-add-catalog">
                    <i class="fas fa-plus"></i> Add New Product
                </a>
            </div>

            <!-- Three.js Interactive 3D Model Stage -->
            <div class="catalog-3d-stage" id="catalog3DStage">
                <!-- Floating Active Product 3D Info Pill -->
                <div class="stage-3d-product-pill" id="stage3DProductPill">
                    <img src="<?= $initialProduct ? asset($initialProduct['image_url']) : asset('assets/images/kurti.jpg') ?>" id="stage3DThumb" alt="Active Product" class="stage-3d-thumb">
                    <div class="stage-3d-meta">
                        <span class="stage-3d-tag" id="stage3DTag"><?= e($initialProduct['category_name'] ?? 'Haute Couture') ?></span>
                        <div class="stage-3d-name" id="stage3DName"><?= e($initialProduct['name'] ?? 'Luxury Couture') ?></div>
                        <div class="stage-3d-price" id="stage3DPrice"><?= $initialProduct ? format_price($initialProduct['price']) : '₹4,999' ?></div>
                    </div>
                </div>

                <div class="mannequin-canvas-wrap" id="canvasWrapper" title="Drag to rotate Haute Couture 3D Showcase (360°)">
                    <canvas id="mannequinCanvas"></canvas>
                </div>

                <!-- 3D Stage Interactive Controls Overlay -->
                <div class="stage-3d-controls-overlay">
                    <div class="stage-nav-pill">
                        <button type="button" class="stage-nav-btn" id="btnPrev3D" title="Previous Product in 3D" aria-label="Previous Product">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <span class="stage-nav-counter" id="prod3DCounter">1 / <?= max(1, count($products)) ?></span>
                        <button type="button" class="stage-nav-btn" id="btnNext3D" title="Next Product in 3D" aria-label="Next Product">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>

                    <div class="stage-actions-pill">
                        <button type="button" class="stage-tool-btn" id="btnToggleAutoRotate" title="Toggle 360° Auto Spin" aria-label="Toggle Auto Spin">
                            <i class="fas fa-pause" id="rotateIcon"></i>
                        </button>
                        <button type="button" class="stage-tool-btn" id="btnResetView3D" title="Reset Camera View Angle" aria-label="Reset View">
                            <i class="fas fa-compress-arrows-alt"></i>
                        </button>
                    </div>
                </div>

                <!-- 3D Interactive Badge -->
                <div class="three-hint-badge">
                    <i class="fas fa-cube"></i> Live 3D Showcase &bull; Drag 360&deg;
                </div>
            </div>

            <!-- Glassmorphic floating crown plaque matching mockup -->
            <div class="floating-glass-plaque">
                <div class="plaque-crown"><i class="fas fa-crown"></i></div>
                <div class="plaque-text">Premium<br>Fashion<br>Collection</div>
            </div>
        </section>

        <!-- 2. Catalog Filter Bar with Live Search & View Toggles -->
        <div class="catalog-filter-bar">
            <form method="GET" class="filter-left-group" id="filterForm">
                <div class="search-pill-input">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" id="tableSearchInput" placeholder="Search name or SKU..." value="<?= e($search) ?>" autocomplete="off" oninput="liveFilterCatalog(this.value)">
                </div>
                
                <select name="category" id="categoryFilterSelect" class="filter-select-pill" onchange="this.form.submit()">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $categoryId === (int)$cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>

                <select name="status" id="statusFilterSelect" class="filter-select-pill" onchange="this.form.submit()">
                    <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All Statuses</option>
                    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
                    <option value="archived" <?= $status === 'archived' ? 'selected' : '' ?>>Archived</option>
                </select>

                <button type="submit" class="btn-filter-trigger" title="Apply Filters">
                    <i class="fas fa-filter"></i> Filter
                </button>
                <?php if (!empty($search) || !empty($categoryId) || $status !== 'all'): ?>
                    <a href="<?= base_url('admin/products.php') ?>" style="font-size:0.85rem; color:#DC2626; margin-left:0.35rem; font-weight:600; text-decoration: underline;">Clear</a>
                <?php endif; ?>
            </form>

            <!-- View Toggles on Right (Table vs Grid Mode) -->
            <div class="view-mode-group">
                <button type="button" class="view-btn active" id="viewTableBtn" title="Table View" onclick="toggleViewMode('table', this)">
                    <i class="fas fa-th-large"></i>
                </button>
                <button type="button" class="view-btn" id="viewListBtn" title="Luxury 3D Grid View" onclick="toggleViewMode('grid', this)">
                    <i class="fas fa-bars"></i>
                </button>
                <button type="button" class="view-btn" title="Advanced Filter Focus" onclick="focusSearchInput()">
                    <i class="fas fa-sliders-h"></i>
                </button>
            </div>
        </div>

        <!-- 3. Luxury Product Catalog Card -->
        <div class="lux-catalog-card">
            <!-- Table View Mode -->
            <div style="overflow-x: auto;" id="productsTableWrap">
                <table class="lux-table admin-table" id="productsTable">
                    <thead>
                        <tr>
                            <th onclick="sortTable(0, 'text')" style="cursor:pointer;" title="Sort by Product Name">
                                PRODUCT <i class="fas fa-sort sort-icon" id="sortIcon0"></i>
                            </th>
                            <th onclick="sortTable(1, 'text')" style="cursor:pointer;" title="Sort by SKU">
                                SKU <i class="fas fa-sort sort-icon" id="sortIcon1"></i>
                            </th>
                            <th onclick="sortTable(2, 'text')" style="cursor:pointer;" title="Sort by Category">
                                CATEGORY <i class="fas fa-sort sort-icon" id="sortIcon2"></i>
                            </th>
                            <th onclick="sortTable(3, 'num')" style="cursor:pointer;" title="Sort by Stock Quantity">
                                STOCK <i class="fas fa-sort sort-icon" id="sortIcon3"></i>
                            </th>
                            <th onclick="sortTable(4, 'num')" style="cursor:pointer;" title="Sort by Price">
                                PRICE <i class="fas fa-sort sort-icon" id="sortIcon4"></i>
                            </th>
                            <th onclick="sortTable(5, 'text')" style="cursor:pointer;" title="Sort by Status">
                                STATUS <i class="fas fa-sort sort-icon" id="sortIcon5"></i>
                            </th>
                            <th>FEATURED</th>
                            <th style="text-align: right;">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody id="productsTableBody">
                        <?php if (empty($products)): ?>
                            <tr id="noProductsRow">
                                <td colspan="8" style="text-align: center; padding: 3.5rem 1rem; color: var(--text-muted);">
                                    <i class="fas fa-box-open" style="font-size: 2.2rem; color: #D4C4B5; margin-bottom: 0.75rem; display: block;"></i>
                                    No luxury products found matching your criteria.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($products as $idx => $prod): ?>
                                <?php
                                $catName = $prod['category_name'] ?? 'Uncategorized';
                                $catSlug = strtolower($prod['category_slug'] ?? '');
                                $catClass = 'cat-amber';
                                $catIcon = 'fa-gem';
                                if (str_contains($catSlug, 'women') || str_contains(strtolower($catName), 'women')) {
                                    $catClass = 'cat-rose';
                                    $catIcon = 'fa-shopping-bag';
                                } elseif (str_contains($catSlug, 'men') || str_contains(strtolower($catName), 'men')) {
                                    $catClass = 'cat-sky';
                                    $catIcon = 'fa-rocket';
                                }
                                ?>
                                <tr data-prod-id="<?= $prod['id'] ?>" 
                                    data-name="<?= strtolower(e($prod['name'])) ?>" 
                                    data-sku="<?= strtolower(e($prod['sku'])) ?>" 
                                    data-category="<?= strtolower(e($catName)) ?>"
                                    data-price="<?= (float)$prod['price'] ?>"
                                    data-stock="<?= (int)$prod['stock_quantity'] ?>"
                                    class="<?= $idx === 0 ? 'active-3d-row' : '' ?>">
                                    <td>
                                        <div class="table-product-cell">
                                            <!-- 3D Perspective Floating Thumbnail -->
                                            <div class="prod-thumb-3d-wrap" onclick="select3DProduct(<?= (int)$prod['id'] ?>)" title="Click to inspect in 3D Live Showcase">
                                                <img src="<?= asset($prod['image_url']) ?>" alt="<?= e($prod['name']) ?>" class="table-product-thumb" onerror="this.src='<?= asset('assets/images/kurti.jpg') ?>'">
                                                <span class="thumb-3d-tag"><i class="fas fa-cube"></i> 3D</span>
                                                <div class="thumb-shine-glare"></div>
                                            </div>
                                            <div class="table-product-name-block">
                                                <strong class="prod-title-link" onclick="select3DProduct(<?= (int)$prod['id'] ?>)" title="Click to showcase in 3D"><?= e($prod['name']) ?></strong>
                                                <span class="prod-desc-snippet"><?= e($prod['short_description'] ?: $catName) ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="prod-sku-pill"><?= e($prod['sku']) ?></span>
                                    </td>
                                    <td>
                                        <span class="cat-pill <?= $catClass ?>">
                                            <span class="cat-icon-wrap"><i class="fas <?= $catIcon ?>"></i></span>
                                            <?= e($catName) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="stock-cell-wrap">
                                            <span class="stock-num" style="<?= $prod['stock_quantity'] <= $prod['low_stock_threshold'] ? 'color:#E11D48;' : '' ?>">
                                                <?= (int)$prod['stock_quantity'] ?>
                                            </span>
                                            <?php if ($prod['stock_quantity'] <= $prod['low_stock_threshold']): ?>
                                                <span class="stock-low-pill"><i class="fas fa-exclamation-triangle"></i> Low Stock</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="price-bold"><?= format_price($prod['price']) ?></span>
                                        <?php if (!empty($prod['sale_price']) && $prod['sale_price'] > $prod['price']): ?>
                                            <span class="sale-price-strike"><?= format_price($prod['sale_price']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-active-badge">
                                            <span class="status-dot"></span> <?= ucfirst($prod['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= !empty($prod['is_featured']) ? '<span class="featured-gold-badge"><i class="fas fa-star"></i> Featured</span>' : '<span style="color:#A89B8F;">—</span>' ?>
                                    </td>
                                    <td>
                                        <div class="action-icons-wrap">
                                            <button type="button" class="action-icon-circle btn-3d-action" title="Showcase in 3D Viewer" onclick="select3DProduct(<?= (int)$prod['id'] ?>)">
                                                <i class="fas fa-cube"></i>
                                            </button>
                                            <a href="<?= base_url('client/product-details.php?slug=' . urlencode($prod['slug'])) ?>" target="_blank" class="action-icon-circle" title="View on Live Store">
                                                <i class="far fa-eye"></i>
                                            </a>
                                            <a href="<?= base_url('admin/product-edit.php?id=' . $prod['id']) ?>" class="action-icon-circle" title="Edit Product">
                                                <i class="far fa-edit"></i>
                                            </a>
                                            <a href="<?= base_url('admin/product-delete.php?id=' . $prod['id'] . '&csrf_token=' . csrf_token()) ?>" class="action-icon-circle" title="Delete Product" onclick="return confirm('Are you sure you want to permanently delete this product?');">
                                                <i class="far fa-trash-alt"></i>
                                            </a>
                                            <button type="button" class="action-icon-circle" title="Quick Specs" onclick="openProductQuickModal(<?= (int)$prod['id'] ?>)">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Luxury 3D Grid View Mode -->
            <div class="lux-grid-view" id="productsGridView" style="display: none;">
                <?php foreach ($products as $idx => $prod): ?>
                    <?php
                    $catName = $prod['category_name'] ?? 'Uncategorized';
                    $catSlug = strtolower($prod['category_slug'] ?? '');
                    $catClass = 'cat-amber';
                    if (str_contains($catSlug, 'women') || str_contains(strtolower($catName), 'women')) $catClass = 'cat-rose';
                    elseif (str_contains($catSlug, 'men') || str_contains(strtolower($catName), 'men')) $catClass = 'cat-sky';
                    ?>
                    <div class="lux-grid-card <?= $idx === 0 ? 'active-3d-card' : '' ?>" 
                         data-id="<?= $prod['id'] ?>"
                         data-name="<?= strtolower(e($prod['name'])) ?>"
                         data-sku="<?= strtolower(e($prod['sku'])) ?>"
                         data-category="<?= strtolower(e($catName)) ?>">
                        
                        <div class="grid-card-thumb-wrap" onclick="select3DProduct(<?= (int)$prod['id'] ?>)">
                            <img src="<?= asset($prod['image_url']) ?>" alt="<?= e($prod['name']) ?>" class="grid-card-img" onerror="this.src='<?= asset('assets/images/kurti.jpg') ?>'">
                            <div class="grid-card-badges">
                                <span class="grid-badge-pill <?= $catClass ?>"><?= e($catName) ?></span>
                                <?php if ($prod['stock_quantity'] <= $prod['low_stock_threshold']): ?>
                                    <span class="grid-badge-pill stock-low-pill"><i class="fas fa-exclamation-triangle"></i> Low Stock</span>
                                <?php endif; ?>
                            </div>
                            <button type="button" class="btn-grid-3d-overlay" onclick="event.stopPropagation(); select3DProduct(<?= (int)$prod['id'] ?>)">
                                <i class="fas fa-cube"></i> Live 3D View
                            </button>
                        </div>

                        <div class="grid-card-body">
                            <h3 class="grid-card-title" onclick="select3DProduct(<?= (int)$prod['id'] ?>)"><?= e($prod['name']) ?></h3>
                            <div class="grid-card-sku-row">
                                <span class="prod-sku-pill"><?= e($prod['sku']) ?></span>
                                <span class="status-active-badge"><span class="status-dot"></span> <?= ucfirst($prod['status']) ?></span>
                            </div>
                            <div class="grid-card-price-row">
                                <span class="grid-price-main"><?= format_price($prod['price']) ?></span>
                                <?php if (!empty($prod['sale_price']) && $prod['sale_price'] > $prod['price']): ?>
                                    <span class="sale-price-strike"><?= format_price($prod['sale_price']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="grid-card-footer">
                            <span style="font-size: 0.8rem; color: #8C7B6D;">
                                Stock: <strong style="color:var(--text-main);"><?= (int)$prod['stock_quantity'] ?></strong>
                            </span>
                            <div class="action-icons-wrap">
                                <button type="button" class="action-icon-circle btn-3d-action" title="Showcase in 3D" onclick="select3DProduct(<?= (int)$prod['id'] ?>)">
                                    <i class="fas fa-cube"></i>
                                </button>
                                <a href="<?= base_url('client/product-details.php?slug=' . urlencode($prod['slug'])) ?>" target="_blank" class="action-icon-circle" title="View on Store">
                                    <i class="far fa-eye"></i>
                                </a>
                                <a href="<?= base_url('admin/product-edit.php?id=' . $prod['id']) ?>" class="action-icon-circle" title="Edit">
                                    <i class="far fa-edit"></i>
                                </a>
                                <button type="button" class="action-icon-circle" title="Product Specs" onclick="openProductQuickModal(<?= (int)$prod['id'] ?>)">
                                    <i class="fas fa-ellipsis-v"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination Row -->
            <div class="table-footer-row" style="margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid rgba(230, 218, 202, 0.45);">
                <div style="font-weight: 500; color: #73675C;" id="paginationCountText">
                    Showing <?= ($total > 0) ? (($page - 1) * $perPage + 1) : 0 ?> to <?= min($total, $page * $perPage) ?> of <?= $total ?> products
                </div>
                <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; color: #73675C;">
                        <span>Show</span>
                        <select class="filter-select-pill" style="padding: 0.25rem 0.65rem; font-size: 0.825rem;" onchange="changePerPage(this.value)">
                            <option value="10" <?= $perPage === 10 ? 'selected' : '' ?>>10</option>
                            <option value="20" <?= $perPage === 20 ? 'selected' : '' ?>>20</option>
                            <option value="50" <?= $perPage === 50 ? 'selected' : '' ?>>50</option>
                        </select>
                    </div>
                    <div class="pagination-pills">
                        <a href="?page=<?= max(1, $page - 1) ?>&per_page=<?= $perPage ?>&search=<?= urlencode($search) ?>&category=<?= $categoryId ?>&status=<?= $status ?>" class="page-pill <?= $page <= 1 ? 'disabled' : '' ?>" style="border-radius: 8px;">
                            <i class="fas fa-chevron-left" style="font-size:0.75rem;"></i>
                        </a>
                        <?php for ($p = 1; $p <= max(1, $totalPages); $p++): ?>
                            <a href="?page=<?= $p ?>&per_page=<?= $perPage ?>&search=<?= urlencode($search) ?>&category=<?= $categoryId ?>&status=<?= $status ?>" class="page-pill <?= $page === $p ? 'active' : '' ?>" style="border-radius: 8px;">
                                <?= $p ?>
                            </a>
                        <?php endfor; ?>
                        <a href="?page=<?= min($totalPages, $page + 1) ?>&per_page=<?= $perPage ?>&search=<?= urlencode($search) ?>&category=<?= $categoryId ?>&status=<?= $status ?>" class="page-pill <?= $page >= $totalPages ? 'disabled' : '' ?>" style="border-radius: 8px;">
                            <i class="fas fa-chevron-right" style="font-size:0.75rem;"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- Haute Couture Product Quick Info Modal -->
<div id="productQuickModal" class="lux-modal-backdrop" style="display: none;" onclick="if(event.target===this)closeProductQuickModal();">
    <div class="lux-modal-card">
        <div class="lux-modal-header">
            <h2 class="lux-modal-title">
                <i class="fas fa-gem" style="color: var(--gold);"></i>
                <span id="modalProdTitle">Product Details</span>
            </h2>
            <button type="button" class="lux-modal-close" onclick="closeProductQuickModal()" aria-label="Close Modal">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="lux-modal-body">
            <div class="lux-modal-thumb-wrap">
                <img src="" id="modalProdImg" alt="Product Preview">
            </div>
            <div class="lux-modal-info">
                <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
                    <span class="prod-sku-pill" id="modalProdSku">SKU-000</span>
                    <span class="cat-pill cat-amber" id="modalProdCat">Collection</span>
                    <span class="status-active-badge" id="modalProdStatus"><span class="status-dot"></span> Active</span>
                </div>
                <div style="display:flex; align-items:baseline; gap:0.65rem; margin-top:0.4rem;">
                    <span class="price-bold" style="font-size: 1.4rem;" id="modalProdPrice">₹0</span>
                    <span class="sale-price-strike" id="modalProdSalePrice" style="display:none;"></span>
                </div>
                <div style="font-size:0.85rem; color:#8C7B6D; line-height:1.45;" id="modalProdDesc">
                    Luxury handcrafted piece designed exclusively for Thread & Tale.
                </div>
                <div style="margin-top:0.5rem; font-size:0.85rem;">
                    <strong>Stock Available:</strong> <span id="modalProdStock" style="color:var(--gold); font-weight:700;">0</span> units
                </div>
            </div>
        </div>
        <div class="lux-modal-actions">
            <button type="button" class="btn-filter-trigger" id="modalBtn3D" onclick="">
                <i class="fas fa-cube" style="color:var(--gold);"></i> View in 3D Showcase
            </button>
            <a href="#" id="modalBtnStore" target="_blank" class="btn-filter-trigger">
                <i class="far fa-eye"></i> View on Store
            </a>
            <a href="#" id="modalBtnEdit" class="btn-add-catalog" style="padding:0.6rem 1.4rem; font-size:0.88rem;">
                <i class="far fa-edit"></i> Edit Product
            </a>
        </div>
    </div>
</div>

<!-- Provide Catalog Products Data to Three.js and UI scripts -->
<script>
    window.CATALOG_PRODUCTS = <?= json_encode($catalogJsonProducts, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>

<!-- Three.js 3D Model Script -->
<script src="<?= asset('assets/js/three-catalog-mannequin.js') ?>"></script>
<script src="<?= asset('assets/js/admin.js') ?>"></script>

<script>
    // 1. Select Product for 3D Showcase
    function select3DProduct(productId) {
        if (typeof window.selectCatalogProduct3D === 'function') {
            window.selectCatalogProduct3D(productId);
        }
    }

    // 2. View Mode Toggle (Table View vs Luxury 3D Grid View)
    function toggleViewMode(mode, btn) {
        const tableWrap = document.getElementById('productsTableWrap');
        const gridView = document.getElementById('productsGridView');
        const tableBtn = document.getElementById('viewTableBtn');
        const gridBtn = document.getElementById('viewListBtn');

        if (mode === 'grid') {
            if (tableWrap) tableWrap.style.display = 'none';
            if (gridView) gridView.style.display = 'grid';
            if (tableBtn) tableBtn.classList.remove('active');
            if (gridBtn) gridBtn.classList.add('active');
            localStorage.setItem('tt_catalog_view', 'grid');
        } else {
            if (tableWrap) tableWrap.style.display = 'block';
            if (gridView) gridView.style.display = 'none';
            if (gridBtn) gridBtn.classList.remove('active');
            if (tableBtn) tableBtn.classList.add('active');
            localStorage.setItem('tt_catalog_view', 'table');
        }
    }

    // Restore saved view mode preference
    document.addEventListener('DOMContentLoaded', function() {
        const savedView = localStorage.getItem('tt_catalog_view');
        if (savedView === 'grid') {
            toggleViewMode('grid', document.getElementById('viewListBtn'));
        }
    });

    // 3. Focus Search Input Helper
    function focusSearchInput() {
        const input = document.getElementById('tableSearchInput');
        if (input) {
            input.focus();
            input.parentElement.style.boxShadow = '0 0 12px rgba(212, 175, 55, 0.4)';
            setTimeout(() => {
                input.parentElement.style.boxShadow = '';
            }, 1500);
        }
    }

    // 4. Live Search Filtering (Real-time client filtering)
    function liveFilterCatalog(term) {
        const query = term.toLowerCase().trim();
        const tableRows = document.querySelectorAll('#productsTableBody tr[data-prod-id]');
        const gridCards = document.querySelectorAll('.lux-grid-card');
        let visibleCount = 0;

        tableRows.forEach(row => {
            const name = row.getAttribute('data-name') || '';
            const sku = row.getAttribute('data-sku') || '';
            const cat = row.getAttribute('data-category') || '';
            const matches = !query || name.includes(query) || sku.includes(query) || cat.includes(query);
            row.style.display = matches ? '' : 'none';
            if (matches) visibleCount++;
        });

        gridCards.forEach(card => {
            const name = card.getAttribute('data-name') || '';
            const sku = card.getAttribute('data-sku') || '';
            const cat = card.getAttribute('data-category') || '';
            const matches = !query || name.includes(query) || sku.includes(query) || cat.includes(query);
            card.style.display = matches ? '' : 'none';
        });

        // Update count indicator
        const countText = document.getElementById('paginationCountText');
        if (countText) {
            if (query) {
                countText.textContent = `Showing ${visibleCount} filtered products`;
            } else {
                countText.textContent = `Showing 1 to ${tableRows.length} of ${tableRows.length} products`;
            }
        }
    }

    // 5. Table Column Sorting (Ascending / Descending)
    let currentSortColumn = -1;
    let sortDirection = 1; // 1 = asc, -1 = desc

    function sortTable(columnIndex, type) {
        const tbody = document.getElementById('productsTableBody');
        const rows = Array.from(tbody.querySelectorAll('tr[data-prod-id]'));
        if (rows.length === 0) return;

        if (currentSortColumn === columnIndex) {
            sortDirection *= -1;
        } else {
            currentSortColumn = columnIndex;
            sortDirection = 1;
        }

        // Reset all sort icons
        for (let i = 0; i <= 5; i++) {
            const icon = document.getElementById('sortIcon' + i);
            if (icon) {
                icon.className = 'fas fa-sort sort-icon';
                icon.classList.remove('active');
            }
        }

        const activeIcon = document.getElementById('sortIcon' + columnIndex);
        if (activeIcon) {
            activeIcon.className = sortDirection === 1 ? 'fas fa-sort-up sort-icon active' : 'fas fa-sort-down sort-icon active';
        }

        rows.sort((a, b) => {
            let valA, valB;
            if (columnIndex === 0) { // Product Name
                valA = a.getAttribute('data-name');
                valB = b.getAttribute('data-name');
                return valA.localeCompare(valB) * sortDirection;
            } else if (columnIndex === 1) { // SKU
                valA = a.getAttribute('data-sku');
                valB = b.getAttribute('data-sku');
                return valA.localeCompare(valB) * sortDirection;
            } else if (columnIndex === 2) { // Category
                valA = a.getAttribute('data-category');
                valB = b.getAttribute('data-category');
                return valA.localeCompare(valB) * sortDirection;
            } else if (columnIndex === 3) { // Stock
                valA = parseFloat(a.getAttribute('data-stock')) || 0;
                valB = parseFloat(b.getAttribute('data-stock')) || 0;
                return (valA - valB) * sortDirection;
            } else if (columnIndex === 4) { // Price
                valA = parseFloat(a.getAttribute('data-price')) || 0;
                valB = parseFloat(b.getAttribute('data-price')) || 0;
                return (valA - valB) * sortDirection;
            } else if (columnIndex === 5) { // Status
                valA = a.children[5].innerText.trim();
                valB = b.children[5].innerText.trim();
                return valA.localeCompare(valB) * sortDirection;
            }
            return 0;
        });

        rows.forEach(r => tbody.appendChild(r));
    }

    // 6. Pagination Per Page Handler with query preservation
    function changePerPage(perPage) {
        const url = new URL(window.location.href);
        url.searchParams.set('page', '1');
        url.searchParams.set('per_page', perPage);
        window.location.href = url.toString();
    }

    // 7. Product Quick Specs Modal
    function openProductQuickModal(productId) {
        const prod = window.CATALOG_PRODUCTS.find(p => p.id === productId);
        if (!prod) return;

        document.getElementById('modalProdTitle').textContent = prod.name;
        document.getElementById('modalProdImg').src = prod.image_url;
        document.getElementById('modalProdSku').textContent = prod.sku;
        document.getElementById('modalProdCat').textContent = prod.category_name;
        document.getElementById('modalProdPrice').textContent = prod.price_formatted;
        document.getElementById('modalProdStock').textContent = prod.stock;
        document.getElementById('modalProdDesc').textContent = prod.description || prod.short_description || 'Exclusive luxury item from the Thread & Tale Haute Couture collection.';
        
        const salePrice = document.getElementById('modalProdSalePrice');
        if (prod.sale_price) {
            salePrice.textContent = prod.sale_price;
            salePrice.style.display = 'inline';
        } else {
            salePrice.style.display = 'none';
        }

        document.getElementById('modalBtnStore').href = prod.view_url;
        document.getElementById('modalBtnEdit').href = prod.edit_url;
        document.getElementById('modalBtn3D').onclick = function() {
            closeProductQuickModal();
            select3DProduct(prod.id);
        };

        const modal = document.getElementById('productQuickModal');
        modal.style.display = 'flex';
    }

    function closeProductQuickModal() {
        const modal = document.getElementById('productQuickModal');
        if (modal) modal.style.display = 'none';
    }

    // Close on Escape key
    window.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeProductQuickModal();
    });
</script>

</body>
</html>
