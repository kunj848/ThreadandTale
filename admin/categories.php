<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/services/ProductService.php';
require_once dirname(__DIR__) . '/services/MongoDBService.php';
require_once dirname(__DIR__) . '/services/ImageStorageService.php';

$db = Database::getInstance();
$mongo = MongoDBService::getInstance();
$flashes = function_exists('get_flashes') ? get_flashes() : [];

// Handle Delete Category
if (isset($_GET['action']) && $_GET['action'] === 'delete' && !empty($_GET['id'])) {
    $delId = $_GET['id'];
    try {
        if (is_numeric($delId)) {
            $db->delete('categories', 'id = :id', ['id' => (int)$delId]);
        }
        if ($mongo && $mongo->isConnected()) {
            $mongo->delete('categories', ['_id' => $delId]);
            $mongo->delete('categories', ['id' => (int)$delId]);
        }
        set_flash('success', 'Category removed successfully.');
    } catch (Exception $e) {
        set_flash('error', 'Error removing category: ' . $e->getMessage());
    }
    redirect(base_url('admin/categories.php'));
}

// Fetch categories from MongoDB Atlas (with SQLite fallback)
$categories = [];
try {
    if ($mongo && $mongo->isConnected()) {
        $atlasCats = $mongo->find('categories', [], ['sort' => ['createdAt' => -1]]);
        if (!empty($atlasCats)) {
            // Count registered products per category
            $atlasProducts = $mongo->find('products', []);
            $catProductCounts = [];
            foreach ($atlasProducts as $ap) {
                $cId = (string)($ap['category_id'] ?? '');
                if ($cId !== '') {
                    $catProductCounts[$cId] = ($catProductCounts[$cId] ?? 0) + 1;
                }
            }

            foreach ($atlasCats as $ac) {
                $cId = (string)($ac['id'] ?? ($ac['id_str'] ?? ($ac['_id'] ?? 1)));
                $pCount = $catProductCounts[$cId] ?? 0;
                // Check if SQLite also has products with this category id
                try {
                    $sqlCount = $db->fetchOne("SELECT COUNT(*) as c FROM products WHERE category_id = :cid", ['cid' => $cId]);
                    if (!empty($sqlCount['c']) && $sqlCount['c'] > $pCount) {
                        $pCount = (int)$sqlCount['c'];
                    }
                } catch (Exception $e) {}

                $categories[] = [
                    'id' => $ac['id'] ?? ($ac['id_str'] ?? ($ac['_id'] ?? 1)),
                    'name' => $ac['name'] ?? '',
                    'slug' => $ac['slug'] ?? '',
                    'image_url' => $ac['imageUrl'] ?? ($ac['image_url'] ?? 'assets/images/women_col.jpg'),
                    'is_active' => !empty($ac['isActive']) ? 1 : (!empty($ac['is_active']) ? 1 : 0),
                    'products_count' => $pCount
                ];
            }
        }
    }
} catch (Exception $e) {}

if (empty($categories)) {
    try {
        $categories = $db->fetchAll("
            SELECT c.*, 
                   (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) as products_count
            FROM categories c
            ORDER BY c.created_at DESC
        ");
    } catch (Exception $e) {
        $categories = [];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Categories Management — Thread & Tale Luxury Admin</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alex+Brush&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400;1,600&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">

    <style>
        .cat-page-container { display: flex; flex-direction: column; gap: 22px; }
        .cat-breadcrumbs { display: flex; align-items: center; gap: 8px; font-size: 13px; color: #796856; font-weight: 500; }
        .cat-breadcrumbs a { color: #796856; text-decoration: none; }
        .cat-breadcrumbs a:hover { color: #c59b27; }
        .cat-breadcrumbs span.curr { color: #2b1f17; font-weight: 600; }

        .cat-hero-banner {
            position: relative;
            background: linear-gradient(135deg, #FBF8F3 0%, #F5ECE0 45%, #EEDECB 100%);
            border-radius: 24px;
            padding: 38px 45px;
            border: 1px solid rgba(214, 186, 149, 0.45);
            display: flex;
            align-items: center;
            justify-content: space-between;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(74, 48, 25, 0.05);
        }
        .cat-hero-title { font-family: 'Playfair Display', serif; font-size: 38px; font-weight: 700; color: #1a120c; margin: 0 0 6px 0; }
        .cat-hero-subtitle { font-size: 14.5px; color: #736150; margin: 0; }
        .cat-hero-accent-text { font-family: 'Alex Brush', cursive; font-size: 52px; color: #9d7b56; transform: rotate(-5deg); white-space: nowrap; user-select: none; }

        .cat-main-grid { display: grid; grid-template-columns: 1.55fr 1fr; gap: 24px; align-items: start; }
        .cat-card { background: #ffffff; border-radius: 22px; border: 1px solid rgba(225, 214, 200, 0.65); padding: 26px 28px; box-shadow: 0 8px 24px rgba(60, 40, 20, 0.04); }
        .cat-card-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; }
        .cat-card-title-group { display: flex; align-items: center; gap: 12px; }
        .cat-header-icon-box { width: 40px; height: 40px; border-radius: 12px; background: #FAF3EB; color: #b5832e; display: flex; align-items: center; justify-content: center; font-size: 17px; border: 1px solid rgba(214, 186, 149, 0.35); }
        .cat-card-title { font-family: 'Playfair Display', serif; font-size: 20px; font-weight: 700; color: #1b120c; margin: 0; }
        .cat-card-sub { font-size: 12.5px; color: #8c7866; margin: 2px 0 0 0; }

        .cat-search-filter-row { display: flex; align-items: center; gap: 10px; }
        .cat-search-pill { position: relative; width: 200px; }
        .cat-search-pill input { width: 100%; height: 38px; border-radius: 20px; background: #FDFBF8; border: 1px solid #EADBCC; padding: 0 14px 0 32px; font-size: 12.5px; color: #2b1f17; outline: none; }
        .cat-search-pill i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); font-size: 12px; color: #a4917d; }
        .cat-icon-btn { width: 38px; height: 38px; border-radius: 12px; background: #FDFBF8; border: 1px solid #EADBCC; color: #796856; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; text-decoration: none; }
        .cat-icon-btn:hover, .cat-icon-btn.active { background: #23180F; color: #ffffff; border-color: #23180F; }

        .cat-table-wrap { width: 100%; overflow-x: auto; margin-top: 10px; }
        .cat-table { width: 100%; border-collapse: separate; border-spacing: 0; }
        .cat-table th { background: #FAF6F0; color: #5d4b3b; font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px; padding: 12px 14px; border-top: 1px solid #EFE6DA; border-bottom: 1px solid #EFE6DA; text-align: left; }
        .cat-table th:first-child { border-top-left-radius: 10px; border-bottom-left-radius: 10px; width: 38px; text-align: center; }
        .cat-table th:last-child { border-top-right-radius: 10px; border-bottom-right-radius: 10px; text-align: right; }
        .cat-table td { padding: 14px 14px; border-bottom: 1px solid #F4EDE2; font-size: 13.5px; color: #2b1f17; vertical-align: middle; }
        .cat-table tr:hover td { background: #FDFAF6; }
        .cat-row-img { width: 36px; height: 36px; border-radius: 8px; object-fit: cover; border: 1px solid #E7DAC9; margin-right: 10px; }
        .cat-name-cell { display: flex; align-items: center; font-weight: 600; color: #1a120c; }
        .cat-slug-badge { background: #F5EFE6; color: #79644f; padding: 4px 10px; border-radius: 8px; font-size: 12px; font-family: monospace; }
        .cat-count-badge { background: #FAF3E6; color: #9d7524; font-weight: 700; padding: 4px 10px; border-radius: 12px; font-size: 12px; display: inline-block; }
        .cat-status-dot { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; }
        .cat-status-dot.active { color: #1b8738; }
        .cat-status-dot.active::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: #1b8738; }
        .cat-status-dot.inactive { color: #a4917d; }
        .cat-status-dot.inactive::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: #a4917d; }

        .cat-form-group { margin-bottom: 18px; }
        .cat-form-label { display: block; font-size: 13px; font-weight: 600; color: #2b1f17; margin-bottom: 7px; }
        .cat-form-label span.req { color: #d93838; }
        .cat-input-wrap { position: relative; }
        .cat-input-wrap i.field-icon { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); font-size: 13px; color: #9e8975; }
        .cat-input-wrap input, .cat-input-wrap select, .cat-input-wrap textarea { width: 100%; border-radius: 14px; background: #FAF8F5; border: 1px solid #E5D9CB; padding: 11px 16px 11px 38px; font-size: 13px; color: #1a120c; outline: none; box-sizing: border-box; }
        .cat-input-wrap textarea { padding: 12px 14px 12px 38px; resize: vertical; min-height: 85px; }
        .cat-input-wrap textarea + i.field-icon { top: 18px; transform: none; }

        .cat-img-dropzone { border: 1.5px dashed #D6C2AA; background: #FAF7F2; border-radius: 16px; padding: 22px 16px; text-align: center; cursor: pointer; }
        .cat-dropzone-icon { font-size: 26px; color: #b5832e; margin-bottom: 6px; }
        .cat-dropzone-text { font-size: 13px; font-weight: 600; color: #2b1f17; }
        .cat-dropzone-sub { font-size: 11.5px; color: #927e6b; }

        .cat-toggle-row { display: flex; align-items: center; justify-content: space-between; padding: 12px 0 6px 0; }
        .cat-toggle-left { display: flex; align-items: center; gap: 10px; }
        .switch-toggle { position: relative; display: inline-block; width: 46px; height: 25px; }
        .switch-toggle input { opacity: 0; width: 0; height: 0; }
        .switch-slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #d5c8b8; transition: .3s; border-radius: 25px; }
        .switch-slider:before { position: absolute; content: ""; height: 19px; width: 19px; left: 3px; bottom: 3px; background-color: white; transition: .3s; border-radius: 50%; }
        .switch-toggle input:checked + .switch-slider { background-color: #b5832e; }
        .switch-toggle input:checked + .switch-slider:before { transform: translateX(21px); }

        .btn-create-category { width: 100%; background: #23180F; color: #ffffff; border: none; border-radius: 14px; padding: 13px 20px; font-size: 14px; font-weight: 600; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 10px; box-sizing: border-box; }
        .btn-create-category:hover { background: #3d2c1c; }

        @media (max-width: 1100px) {
            .cat-main-grid { grid-template-columns: 1fr; }
            .cat-hero-accent-text { display: none; }
        }
    </style>
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="admin-main">
    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="admin-content" role="main">
        <div class="cat-page-container">
            
            <div class="cat-breadcrumbs">
                <a href="<?= base_url('admin/dashboard.php') ?>"><i class="fas fa-home"></i> Home</a>
                <i class="fas fa-chevron-right" style="font-size: 10px; opacity: 0.5;"></i>
                <span class="curr">Categories</span>
            </div>

            <section class="cat-hero-banner" aria-label="Categories Management">
                <div class="cat-hero-left">
                    <h1 class="cat-hero-title">Categories Management</h1>
                    <p class="cat-hero-subtitle">Organize and structure your fashion departments.</p>
                </div>
                <div class="cat-hero-accent-text">Fashion Collections</div>
            </section>

            <div class="cat-main-grid">
                
                <!-- Left: All Categories -->
                <div class="cat-card">
                    <div class="cat-card-header">
                        <div class="cat-card-title-group">
                            <div class="cat-header-icon-box"><i class="fas fa-th-large"></i></div>
                            <div>
                                <h2 class="cat-card-title">All Categories</h2>
                                <p class="cat-card-sub">Manage your product categories</p>
                            </div>
                        </div>

                        <div class="cat-search-filter-row">
                            <div class="cat-search-pill">
                                <i class="fas fa-search"></i>
                                <input type="text" placeholder="Search categories..." id="catSearchInput" onkeyup="filterCategoriesTable()">
                            </div>
                            <button type="button" class="cat-icon-btn active"><i class="fas fa-table-cells-large"></i></button>
                        </div>
                    </div>

                    <?php if (empty($categories)): ?>
                        <div style="text-align: center; padding: 40px 20px;">
                            <i class="fas fa-folder-open" style="font-size: 40px; color: #CCA36D; margin-bottom: 10px;"></i>
                            <h3 style="font-family: 'Playfair Display', serif; font-size: 20px; margin: 0 0 6px 0;">No categories yet</h3>
                            <p style="color: #8c7866; font-size: 13.5px;">Create your first category using the form on the right.</p>
                        </div>
                    <?php else: ?>
                        <div class="cat-table-wrap">
                            <table class="cat-table" id="categoriesTable">
                                <thead>
                                    <tr>
                                        <th><input type="checkbox" id="selectAllCats" onclick="toggleAllCats(this)"></th>
                                        <th>ID</th>
                                        <th>CATEGORY</th>
                                        <th>SLUG</th>
                                        <th>PRODUCTS</th>
                                        <th>STATUS</th>
                                        <th>ACTIONS</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($categories as $cat): ?>
                                        <tr>
                                            <td style="text-align: center;">
                                                <input type="checkbox" class="cat-checkbox" value="<?= $cat['id'] ?>">
                                            </td>
                                            <td>
                                                <span style="font-family: monospace; font-size: 11.5px; font-weight: 700; color: #8C7662; background: #F5EFE6; padding: 3px 8px; border-radius: 6px;">
                                                    #<?= e($cat['id']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="cat-name-cell">
                                                    <img src="<?= asset($cat['image_url'] ?? 'assets/images/women_col.jpg') ?>" alt="<?= e($cat['name']) ?>" class="cat-row-img" onerror="this.src='<?= asset('assets/images/women_col.jpg') ?>'">
                                                    <span><?= e($cat['name']) ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="cat-slug-badge">/<?= e($cat['slug']) ?></span>
                                            </td>
                                            <td>
                                                <span class="cat-count-badge" style="font-weight: 700;"><?= (int)$cat['products_count'] ?> products</span>
                                            </td>
                                            <td>
                                                <span class="cat-status-dot <?= !empty($cat['is_active']) ? 'active' : 'inactive' ?>">
                                                    <?= !empty($cat['is_active']) ? 'Active' : 'Inactive' ?>
                                                </span>
                                            </td>
                                            <td style="text-align: right; white-space: nowrap;">
                                                <button type="button" class="cat-icon-btn" style="width: 30px; height: 30px; font-size: 11px; color: #b5832e; margin-right: 4px;" title="Edit Category" onclick="openEditCategoryModal(<?= htmlspecialchars(json_encode($cat), ENT_QUOTES, 'UTF-8') ?>)">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <a href="<?= base_url('admin/categories.php?action=delete&id=' . urlencode($cat['id'])) ?>" onclick="return confirm('Are you sure you want to delete \'<?= e(addslashes($cat['name'])) ?>\'?');" class="cat-icon-btn" style="width: 30px; height: 30px; font-size: 11px; color: #dc2626;" title="Delete Category">
                                                    <i class="fas fa-trash-alt"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Right: Create Category Form -->
                <div class="cat-card">
                    <div class="cat-card-header">
                        <div class="cat-card-title-group">
                            <div class="cat-header-icon-box"><i class="fas fa-folder-plus"></i></div>
                            <div>
                                <h2 class="cat-card-title">Create Category</h2>
                                <p class="cat-card-sub">Add a new category to your fashion store</p>
                            </div>
                        </div>
                    </div>

                    <form id="createCatForm" enctype="multipart/form-data">
                        <!-- Category Name * -->
                        <div class="cat-form-group">
                            <label class="cat-form-label" for="catNameInput">Category Name <span class="req">*</span></label>
                            <div class="cat-input-wrap">
                                <i class="fas fa-tag field-icon"></i>
                                <input type="text" name="name" id="catNameInput" placeholder="Enter category name" required oninput="autoGenCatSlug(this.value)">
                            </div>
                        </div>

                        <!-- URL Slug * -->
                        <div class="cat-form-group">
                            <label class="cat-form-label" for="catSlugInput">URL Slug <span class="req">*</span></label>
                            <div class="cat-input-wrap">
                                <i class="fas fa-link field-icon"></i>
                                <input type="text" name="slug" id="catSlugInput" placeholder="auto-generated-slug" required>
                            </div>
                        </div>

                        <!-- Description -->
                        <div class="cat-form-group">
                            <label class="cat-form-label" for="catDescInput">Description</label>
                            <div class="cat-input-wrap">
                                <i class="fas fa-file-alt field-icon"></i>
                                <textarea name="description" id="catDescInput" placeholder="Enter category description..." maxlength="500"></textarea>
                            </div>
                        </div>

                        <!-- Category Image (Optional) -->
                        <div class="cat-form-group">
                            <label class="cat-form-label">Category Image (Optional)</label>
                            <div class="cat-img-dropzone" onclick="document.getElementById('catImageInput').click();">
                                <i class="fas fa-image cat-dropzone-icon"></i>
                                <div class="cat-dropzone-text">Drag & drop an image here</div>
                                <div class="cat-dropzone-sub">or click to browse</div>
                                <div id="catImgPreviewName" style="margin-top: 6px; font-weight: 600; color: #b5832e; font-size: 12px;"></div>
                            </div>
                            <input type="file" name="category_image" id="catImageInput" style="display: none;" accept="image/*" onchange="handleCatImageSelect(this)">
                        </div>

                        <!-- Visibility Status -->
                        <div class="cat-toggle-row">
                            <div class="cat-toggle-left">
                                <i class="far fa-eye"></i>
                                <span>Visibility Status</span>
                            </div>
                            <label class="switch-toggle">
                                <input type="checkbox" name="is_active" value="1" checked>
                                <span class="switch-slider"></span>
                            </label>
                        </div>

                        <!-- Submit Button -->
                        <button type="submit" class="btn-create-category">
                            <i class="fas fa-plus"></i> Create Category
                        </button>
                    </form>
                </div>

            </div>

        </div>
    </main>
</div>

<script>
    // Live REST API Asynchronous Submission for Categories
    document.addEventListener('DOMContentLoaded', function() {
        var catForm = document.getElementById('createCatForm');
        if (catForm) {
            catForm.addEventListener('submit', function(e) {
                e.preventDefault();

                var submitBtn = document.querySelector('.btn-create-category');
                var originalHtml = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving to MongoDB Atlas...';
                submitBtn.disabled = true;

                var formData = new FormData(this);

                var apiUrl = '<?= base_url("api/v1/categories/create.php") ?>' || '../api/v1/categories/create.php';

                fetch(apiUrl, {
                    method: 'POST',
                    body: formData
                })
                .then(function(res) {
                    return res.text().then(function(text) {
                        try {
                            return JSON.parse(text);
                        } catch (e) {
                            console.error('Non-JSON response from server:', text);
                            throw new Error('Server returned: ' + (text.substring(0, 100) || res.statusText));
                        }
                    });
                })
                .then(function(data) {
                    if (data.success) {
                        alert(data.message);
                        window.location.reload();
                    } else {
                        alert('Error: ' + (data.message || 'Failed to create category'));
                        submitBtn.innerHTML = originalHtml;
                        submitBtn.disabled = false;
                    }
                })
                .catch(function(err) {
                    alert('Error: ' + (err.message || 'Could not reach category API.'));
                    submitBtn.innerHTML = originalHtml;
                    submitBtn.disabled = false;
                });
            });
        }
    });

    function autoGenCatSlug(val) {
        var slugInput = document.getElementById('catSlugInput');
        if (slugInput) {
            slugInput.value = val.toLowerCase().trim().replace(/[^a-z0-9\s-]/g, '').replace(/\s+/g, '-').replace(/-+/g, '-');
        }
    }

    function handleCatImageSelect(input) {
        var nameBox = document.getElementById('catImgPreviewName');
        if (input.files && input.files[0]) {
            nameBox.textContent = 'Selected: ' + input.files[0].name;
        }
    }

    function filterCategoriesTable() {
        var input = document.getElementById('catSearchInput');
        var filter = input.value.toLowerCase();
        var table = document.getElementById('categoriesTable');
        if (!table) return;
        var tr = table.getElementsByTagName('tr');
        for (var i = 1; i < tr.length; i++) {
            var txt = tr[i].textContent || tr[i].innerText;
            tr[i].style.display = (txt.toLowerCase().indexOf(filter) > -1) ? '' : 'none';
        }
    }

    function toggleAllCats(source) {
        var checkboxes = document.querySelectorAll('.cat-checkbox');
        checkboxes.forEach(function(c) { c.checked = source.checked; });
    }

    // Modal Edit Category Handlers
    function openEditCategoryModal(cat) {
        document.getElementById('editCatId').value = cat.id || '';
        document.getElementById('editCatName').value = cat.name || '';
        document.getElementById('editCatSlug').value = cat.slug || '';
        document.getElementById('editCatDesc').value = cat.description || '';
        document.getElementById('editCatActive').checked = (parseInt(cat.is_active) === 1);
        
        // Show current image preview in edit modal
        var previewImg = document.getElementById('editCatImgPreview');
        if (previewImg) {
            previewImg.src = cat.image_url ? (window.BASE_URL + '/' + cat.image_url.replace(/^\/+/, '')) : (window.BASE_URL + '/assets/images/women_col.jpg');
        }
        var fileLabel = document.getElementById('editCatFileChosenName');
        if (fileLabel) fileLabel.textContent = 'No file chosen';

        document.getElementById('editCatModal').style.display = 'flex';
    }

    function closeEditCategoryModal() {
        document.getElementById('editCatModal').style.display = 'none';
    }

    function previewEditCatFile(input) {
        var fileLabel = document.getElementById('editCatFileChosenName');
        var previewImg = document.getElementById('editCatImgPreview');
        if (input.files && input.files[0]) {
            if (fileLabel) fileLabel.textContent = input.files[0].name;
            if (previewImg) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
    }

    function handleEditCategorySubmit(e) {
        e.preventDefault();
        var form = document.getElementById('editCategoryForm');
        var submitBtn = document.getElementById('saveEditCatBtn');
        var originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating in Database...';
        submitBtn.disabled = true;

        var formData = new FormData(form);

        fetch('<?= base_url("api/v1/categories/update.php") ?>', {
            method: 'POST',
            body: formData
        })
        .then(function(r) { 
            return r.text().then(function(text) {
                try {
                    return JSON.parse(text.trim());
                } catch(e) {
                    console.error('Server response:', text);
                    // If JSON parse failed, check if success message is present inside text
                    if (text.indexOf('"success":true') !== -1) {
                        return { success: true, message: 'Category updated successfully!' };
                    }
                    throw new Error(text.substring(0, 120));
                }
            });
        })
        .then(function(data) {
            if (data.success) {
                submitBtn.innerHTML = '<i class="fas fa-check"></i> Updated!';
                setTimeout(function() {
                    window.location.reload();
                }, 700);
            } else {
                alert('Update failed: ' + (data.message || 'Error'));
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        })
        .catch(function(err) {
            alert('Error updating category: ' + (err.message || 'Network error'));
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        });
    }
</script>

<!-- Luxury Edit Category Modal -->
<div id="editCatModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(18, 12, 8, 0.7); backdrop-filter: blur(8px); z-index: 99999; align-items: center; justify-content: center; padding: 20px;">
    <div style="background: #FFFFFF; border-radius: 24px; border: 1.5px solid #E8DFD1; width: 100%; max-width: 520px; padding: 30px; box-shadow: 0 25px 60px rgba(0,0,0,0.3); position: relative;">
        <button type="button" onclick="closeEditCategoryModal()" style="position: absolute; top: 20px; right: 20px; background: none; border: none; font-size: 18px; color: #796856; cursor: pointer;">
            <i class="fas fa-times"></i>
        </button>

        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px;">
            <div class="cat-header-icon-box" style="margin: 0;"><i class="fas fa-edit"></i></div>
            <div>
                <h3 style="font-family: 'Playfair Display', serif; font-size: 20px; margin: 0; color: #1A120B;">Edit Category</h3>
                <p style="margin: 2px 0 0; font-size: 12.5px; color: #796856;">Modify category details, slug and visibility</p>
            </div>
        </div>

        <form id="editCategoryForm" onsubmit="handleEditCategorySubmit(event)">
            <input type="hidden" name="id" id="editCatId">

            <div class="cat-form-group">
                <label class="cat-form-label">Category Name <span class="req">*</span></label>
                <div class="cat-input-wrap">
                    <i class="fas fa-tag field-icon"></i>
                    <input type="text" name="name" id="editCatName" required class="padd-input" style="width: 100%; padding: 10px 14px 10px 38px; border-radius: 12px; border: 1px solid #D6C2AA;">
                </div>
            </div>

            <div class="cat-form-group">
                <label class="cat-form-label">URL Slug <span class="req">*</span></label>
                <div class="cat-input-wrap">
                    <i class="fas fa-link field-icon"></i>
                    <input type="text" name="slug" id="editCatSlug" required class="padd-input" style="width: 100%; padding: 10px 14px 10px 38px; border-radius: 12px; border: 1px solid #D6C2AA;">
                </div>
            </div>

            <div class="cat-form-group">
                <label class="cat-form-label">Description</label>
                <div class="cat-input-wrap">
                    <i class="fas fa-file-alt field-icon"></i>
                    <textarea name="description" id="editCatDesc" style="width: 100%; padding: 10px 14px 10px 38px; border-radius: 12px; border: 1px solid #D6C2AA; font-family: inherit; font-size: 13px;" rows="3"></textarea>
                </div>
            </div>

            <div class="cat-form-group">
                <label class="cat-form-label">Category Image</label>
                <div style="display: flex; align-items: center; gap: 14px; background: #FAF7F2; padding: 12px; border-radius: 14px; border: 1.5px dashed #D6C2AA;">
                    <img id="editCatImgPreview" src="<?= asset('assets/images/women_col.jpg') ?>" alt="Preview" style="width: 58px; height: 58px; border-radius: 10px; object-fit: cover; border: 1.5px solid #E8DFD1; box-shadow: 0 4px 10px rgba(0,0,0,0.06);">
                    <div style="flex: 1;">
                        <input type="file" name="category_image" id="editCatImageFile" accept="image/*" style="display: none;" onchange="previewEditCatFile(this)">
                        <button type="button" onclick="document.getElementById('editCatImageFile').click()" style="padding: 6px 14px; border-radius: 8px; border: 1px solid #C59B27; background: #FFFFFF; color: #B68620; font-size: 12px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                            <i class="fas fa-upload"></i> Choose New Image
                        </button>
                        <div id="editCatFileChosenName" style="font-size: 11.5px; color: #8C7866; margin-top: 4px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 240px;">No file chosen</div>
                    </div>
                </div>
            </div>

            <div class="cat-toggle-row" style="margin-bottom: 22px;">
                <div class="cat-toggle-left">
                    <i class="far fa-eye"></i>
                    <span>Active Status</span>
                </div>
                <label class="switch-toggle">
                    <input type="checkbox" name="is_active" id="editCatActive" value="1">
                    <span class="switch-slider"></span>
                </label>
            </div>

            <div style="display: flex; gap: 12px; justify-content: flex-end;">
                <button type="button" onclick="closeEditCategoryModal()" style="padding: 10px 20px; border-radius: 12px; border: 1px solid #D6C2AA; background: transparent; color: #4a3b2c; font-weight: 600; cursor: pointer;">Cancel</button>
                <button type="submit" id="saveEditCatBtn" style="padding: 10px 24px; border-radius: 12px; border: none; background: linear-gradient(135deg, #B68620 0%, #C59B27 100%); color: #FFFFFF; font-weight: 700; cursor: pointer;">Save Changes</button>
            </div>
        </form>
    </div>
</div>

</body>
</html>