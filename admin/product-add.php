<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/services/ProductService.php';
require_once dirname(__DIR__) . '/services/ImageStorageService.php';

$error = null;
$success = null;
$categories = ProductService::getCategories(false);

// Handle standard single POST form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['single_product_submit'])) {
    csrf_verify();

    $name = trim($_POST['name'] ?? '');
    $sku = strtoupper(trim($_POST['sku'] ?? ''));
    $categoryId = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $price = (float)($_POST['price'] ?? 0);
    $salePrice = !empty($_POST['sale_price']) ? (float)$_POST['sale_price'] : null;
    $stockQuantity = (int)($_POST['stock_quantity'] ?? 0);
    $lowStockThreshold = (int)($_POST['low_stock_threshold'] ?? 10);
    $status = $_POST['status'] ?? 'active';
    $isFeatured = !empty($_POST['is_featured']) ? 1 : 0;
    $shortDescription = trim($_POST['short_description'] ?? '');
    $description = trim($_POST['description'] ?? '');

    // Validation
    if (empty($name) || empty($sku) || $price <= 0) {
        $error = 'Please fill in all required fields (Product Name, SKU, and a valid Price).';
    } else {
        // Image Handling
        $imageUrl = 'assets/images/kurti.jpg'; // default
        if (!empty($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = ImageStorageService::uploadProductImage($_FILES['image']);
            if ($uploadResult['success']) {
                $imageUrl = $uploadResult['image_url'];
            } else {
                $error = $uploadResult['message'];
            }
        }

        if (!$error) {
            try {
                $productId = ProductService::createProduct([
                    'name' => $name,
                    'sku' => $sku,
                    'category_id' => $categoryId,
                    'price' => $price,
                    'sale_price' => $salePrice,
                    'stock_quantity' => $stockQuantity,
                    'low_stock_threshold' => $lowStockThreshold,
                    'status' => $status,
                    'is_featured' => $isFeatured,
                    'image_url' => $imageUrl,
                    'short_description' => $shortDescription,
                    'description' => $description
                ]);

                set_flash('success', "Product \"{$name}\" was successfully created and published in database.");
                redirect(base_url('admin/products.php'));
            } catch (Exception $e) {
                $error = 'Database Error: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Add New Product — Thread & Tale Admin</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    
    <!-- Google Fonts & Font Awesome -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alex+Brush&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400;1,600&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Admin Design System -->
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="admin-main">
    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="admin-content" role="main">
        <!-- 1. Haute Couture Hero Banner matching mockup -->
        <section class="add-prod-hero" aria-label="Add Product Hero Banner">
            <div class="catalog-hero-left">
                <div class="hero-welcome-badge">
                    <span>Welcome Back, Admin</span> <span class="badge-wave">👋</span>
                </div>
                <h1 class="catalog-title">
                    Add New <span class="title-gold-serif">Product</span>
                </h1>
                <p class="catalog-subtitle">
                    Create a new luxury fashion item in your catalog.
                </p>
                <button type="submit" form="singleProductForm" class="btn-add-catalog-hero" title="Save and publish product directly">
                    <span>+ Add to Catalog</span>
                    <span class="btn-arrow-gold-circle"><i class="fas fa-arrow-right"></i></span>
                </button>
            </div>
        </section>

        <!-- 2. Dual Mode Switcher Tabs matching mockup -->
        <div class="mode-tab-bar" role="tablist">
            <button type="button" class="mode-tab-btn active" id="tabSingleBtn" onclick="switchProductMode('single')" role="tab" aria-selected="true">
                <span>💎</span> Single Luxury Item
            </button>
            <span class="mode-tab-divider">|</span>
            <button type="button" class="mode-tab-btn" id="tabBatchBtn" onclick="switchProductMode('batch')" role="tab" aria-selected="false">
                <span>🚀</span> Add Multiple Products at Once (Bulk REST API)
            </button>
            <span class="mode-tab-divider">|</span>
            <button type="button" class="mode-tab-btn" onclick="alert('Import Products: Bulk CSV/Excel importer is ready for catalog integration.');">
                <span>📥</span> Import Products
            </button>
            <span class="mode-tab-divider">|</span>
            <button type="button" class="mode-tab-btn" onclick="document.getElementById('productImageInput').click();">
                <span>☁️</span> Upload Images
            </button>
        </div>

        <!-- Alerts -->
        <?php if (!empty($error)): ?>
            <div style="background: #FDE8E8; border: 1px solid #9B1C1C; color: #9B1C1C; padding: 1rem 1.25rem; border-radius: 12px; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.65rem;">
                <i class="fas fa-exclamation-circle"></i> <?= e($error) ?>
            </div>
        <?php endif; ?>

        <!-- =========================================================================
             SECTION A: SINGLE LUXURY PRODUCT FORM (100% Mockup Match)
             ========================================================================= -->
        <div id="singleProductSection">
            <form method="POST" enctype="multipart/form-data" id="singleProductForm">
                <?= csrf_field() ?>
                <input type="hidden" name="single_product_submit" value="1">

                <div class="prod-form-layout">
                    <!-- Left Column: Product Information matching mockup -->
                    <div class="prod-card-box">
                        <div class="card-head-row">
                            <div class="card-icon-gold-badge">
                                <i class="fas fa-box-open"></i>
                            </div>
                            <div>
                                <h2 class="card-head-title">Product Information</h2>
                                <div class="card-head-sub">Enter the basic details of your product</div>
                            </div>
                            <button type="button" class="btn-view-help" onclick="toggleHelpModal(true)" aria-label="View Help">
                                <i class="far fa-question-circle"></i> View Help
                            </button>
                        </div>

                        <!-- Product Name -->
                        <div class="form-field-group">
                            <label class="form-label">Product Name <span class="req">*</span></label>
                            <div class="luxury-input-wrap">
                                <i class="fas fa-tag field-icon"></i>
                                <input type="text" name="name" id="singleProdName" required placeholder="e.g. Embroidered Royal Kurti" value="<?= e($_POST['name'] ?? '') ?>" class="luxury-input">
                            </div>
                        </div>

                        <!-- SKU & Category -->
                        <div class="form-grid-2 form-field-group">
                            <div>
                                <label class="form-label">SKU (Unique Code) <span class="req">*</span></label>
                                <div class="luxury-input-wrap">
                                    <i class="fas fa-barcode field-icon"></i>
                                    <input type="text" name="sku" id="singleProdSku" required placeholder="e.g. WK-099" value="<?= e($_POST['sku'] ?? '') ?>" class="luxury-input">
                                </div>
                            </div>
                            <div>
                                <label class="form-label">Category <span class="req">*</span></label>
                                <div class="luxury-input-wrap select-wrap">
                                    <i class="fas fa-th-large field-icon"></i>
                                    <select name="category_id" id="singleProdCategory" class="luxury-input" required>
                                        <option value="">Select Category</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?= $cat['id'] ?>" <?= (!empty($_POST['category_id']) && (int)$_POST['category_id'] === (int)$cat['id']) ? 'selected' : '' ?>>
                                                <?= e($cat['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <i class="fas fa-chevron-down select-chevron"></i>
                                </div>
                            </div>
                        </div>

                        <!-- Tip Banner matching mockup -->
                        <div class="luxury-tip-banner">
                            <span class="tip-bulb">💡</span>
                            <span class="tip-text"><strong>Tip:</strong> Use unique SKU for better inventory management.</span>
                        </div>

                        <!-- Extended Step 2 Fields (Pricing, Stock, Description, Status) -->
                        <div id="extendedFieldsArea" style="display: none; margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px dashed rgba(214, 182, 137, 0.45);">
                            <!-- Regular Price & Sale Price -->
                            <div class="form-grid-2 form-field-group">
                                <div>
                                    <label class="form-label">Regular Price (₹) <span class="req">*</span></label>
                                    <div class="luxury-input-wrap">
                                        <i class="fas fa-rupee-sign field-icon"></i>
                                        <input type="number" step="0.01" name="price" id="singleProdPrice" placeholder="1499.00" value="<?= e($_POST['price'] ?? '1499.00') ?>" class="luxury-input">
                                    </div>
                                </div>
                                <div>
                                    <label class="form-label">Sale / Original Price (₹)</label>
                                    <div class="luxury-input-wrap">
                                        <i class="fas fa-tag field-icon"></i>
                                        <input type="number" step="0.01" name="sale_price" id="singleProdSalePrice" placeholder="2499.00" value="<?= e($_POST['sale_price'] ?? '2499.00') ?>" class="luxury-input">
                                    </div>
                                </div>
                            </div>

                            <!-- Stock Quantity & Low Stock Threshold -->
                            <div class="form-grid-2 form-field-group">
                                <div>
                                    <label class="form-label">Stock Quantity <span class="req">*</span></label>
                                    <div class="luxury-input-wrap">
                                        <i class="fas fa-boxes field-icon"></i>
                                        <input type="number" name="stock_quantity" id="singleProdStock" placeholder="25" value="<?= e($_POST['stock_quantity'] ?? '25') ?>" class="luxury-input">
                                    </div>
                                </div>
                                <div>
                                    <label class="form-label">Low Stock Threshold</label>
                                    <div class="luxury-input-wrap">
                                        <i class="fas fa-exclamation-triangle field-icon"></i>
                                        <input type="number" name="low_stock_threshold" id="singleProdLowStock" placeholder="10" value="<?= e($_POST['low_stock_threshold'] ?? '10') ?>" class="luxury-input">
                                    </div>
                                </div>
                            </div>

                            <!-- Short Summary (Highlights) -->
                            <div class="form-field-group">
                                <label class="form-label">Short Summary (Highlights)</label>
                                <div class="luxury-input-wrap">
                                    <i class="fas fa-file-alt field-icon"></i>
                                    <input type="text" name="short_description" id="singleSummaryInput" maxlength="150" placeholder="Brief 1-line luxury summary" value="<?= e($_POST['short_description'] ?? '') ?>" class="luxury-input" oninput="updateCharCount(this)">
                                </div>
                                <div class="input-char-counter"><span id="summaryCharCount">0</span>/150</div>
                            </div>

                            <!-- Full Description -->
                            <div class="form-field-group" style="margin-bottom: 0;">
                                <label class="form-label">Full Couture Description</label>
                                <div class="editor-box">
                                    <div class="editor-toolbar">
                                        <select class="editor-btn" style="background:#FFF; border:1px solid #E6DACA; font-size:0.78rem;">
                                            <option>Paragraph</option>
                                            <option>Heading 2</option>
                                        </select>
                                        <button type="button" class="editor-btn" title="Bold" onclick="formatEditor('bold')"><i class="fas fa-bold"></i></button>
                                        <button type="button" class="editor-btn" title="Italic" onclick="formatEditor('italic')"><i class="fas fa-italic"></i></button>
                                        <button type="button" class="editor-btn" title="Underline" onclick="formatEditor('underline')"><i class="fas fa-underline"></i></button>
                                        <span style="color:#D4C4B5;">|</span>
                                        <button type="button" class="editor-btn" title="Bullet List"><i class="fas fa-list-ul"></i></button>
                                        <button type="button" class="editor-btn" title="Numbered List"><i class="fas fa-list-ol"></i></button>
                                    </div>
                                    <textarea name="description" id="singleProdDesc" rows="3" class="editor-textarea" placeholder="Write detailed product description..."><?= e($_POST['description'] ?? '') ?></textarea>
                                </div>
                            </div>

                            <input type="hidden" name="status" value="active">
                            <input type="hidden" name="is_featured" value="1">
                        </div>

                        <!-- Card 1 Bottom Action matching mockup -->
                        <div class="card1-bottom-action">
                            <button type="button" id="btnContinueFlow" class="btn-card-continue" onclick="handleContinueClick()">
                                <span>Continue</span> <i class="fas fa-arrow-right"></i>
                            </button>
                            <button type="submit" id="btnSaveFlow" class="btn-card-submit" style="display: none;">
                                <i class="fas fa-check"></i> Save & Publish Product
                            </button>
                        </div>

                        <!-- Bottom Golden Flourish SVG matching mockup -->
                        <svg class="bottom-gold-flourish" viewBox="0 0 100 50" fill="none">
                            <path d="M0,50 Q40,10 80,45 Q60,20 100,5" stroke="url(#goldFlow)" stroke-width="2.5" fill="none" opacity="0.8"/>
                            <defs>
                                <linearGradient id="goldFlow" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#E5BA6C" />
                                    <stop offset="100%" stop-color="#C59A45" />
                                </linearGradient>
                            </defs>
                        </svg>
                    </div>

                    <!-- Right Column: Product Images matching mockup -->
                    <div class="prod-card-box">
                        <div class="card-head-row">
                            <div class="card-icon-gold-badge">
                                <i class="far fa-image"></i>
                            </div>
                            <div>
                                <h2 class="card-head-title">Product Images</h2>
                                <div class="card-head-sub">Upload high quality images to showcase your product</div>
                            </div>
                        </div>

                        <!-- Big Dashed Dropzone Box matching mockup -->
                        <div class="luxury-dropzone-box" id="dropzoneArea" onclick="document.getElementById('productImageInput').click()">
                            <input type="file" name="image" id="productImageInput" accept="image/*" style="display:none;" onchange="previewLuxuryImage(this)">
                            
                            <!-- Center Illustration from mockup -->
                            <div class="dropzone-illu-wrap">
                                <img src="<?= asset('assets/images/upload_illustration.png') ?>" alt="Upload Images" class="dropzone-illu-img">
                            </div>

                            <div class="dropzone-main-text">Drag & Drop Images Here</div>
                            <div class="dropzone-browse-text">or <span class="click-highlight">click</span> to browse</div>

                            <!-- Image Preview Container -->
                            <div id="imagePreviewBox" style="display:none; margin: 1rem 0; padding: 0.65rem; background:#FFF; border-radius:12px; border:1px solid #DFC79E;">
                                <img id="imagePreviewImg" src="" alt="Selected Preview" style="max-height: 120px; border-radius: 8px;">
                                <div id="imagePreviewName" style="font-size: 0.75rem; color:#73675C; margin-top: 0.25rem;"></div>
                            </div>

                            <div class="dropzone-badge-footer">
                                <i class="fas fa-check-circle check-icon"></i>
                                <span>Supports: JPG, PNG, WebP | Max Size: 5MB</span>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- =========================================================================
             SECTION B: BATCH / MULTI-PRODUCT ENTRY (BULK REST API)
             ========================================================================= -->
        <div id="batchProductSection" style="display: none;">
            <div class="prod-card-box">
                <div class="card-head-row" style="border-bottom: none; margin-bottom: 0.85rem; padding-bottom: 0;">
                    <div class="card-icon-pill" style="background:#FAF0DC; color:#966F26;">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <div style="flex-grow: 1;">
                        <h2 class="card-head-title">⚡ Bulk / Multi-Product Addition via REST API</h2>
                        <div class="card-head-sub">Add multiple luxury products simultaneously. All items are sent to the REST API and stored properly in the database.</div>
                    </div>
                    <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
                        <button type="button" class="btn-back-pill" onclick="prefillSampleBatch()" title="Pre-fill 3 sample fashion items" style="border-color:#C5A059; color:#8C6A29;">
                            <i class="fas fa-magic"></i> ⚡ Pre-fill Sample Luxury Items
                        </button>
                        <button type="button" class="btn-back-pill" onclick="addBatchRow()" style="background:#171109; color:#FFF;">
                            <i class="fas fa-plus"></i> + Add Another Product Row
                        </button>
                    </div>
                </div>

                <!-- API Status Banner -->
                <div id="batchApiStatusAlert" style="display:none; margin: 1.25rem 0; padding: 1rem 1.25rem; border-radius: 12px; font-size: 0.9rem;"></div>

                <!-- Dynamic Multi-Product Table -->
                <div class="batch-table-wrap">
                    <div style="overflow-x: auto;">
                        <table class="batch-table" id="batchProductTable">
                            <thead>
                                <tr>
                                    <th style="width: 45px;">#</th>
                                    <th style="min-width: 220px;">Product Name *</th>
                                    <th style="min-width: 120px;">SKU *</th>
                                    <th style="min-width: 160px;">Category</th>
                                    <th style="min-width: 120px;">Price (₹) *</th>
                                    <th style="min-width: 120px;">Sale Price (₹)</th>
                                    <th style="min-width: 100px;">Stock *</th>
                                    <th style="min-width: 130px;">Status</th>
                                    <th style="min-width: 90px; text-align: center;">Featured</th>
                                    <th style="width: 60px; text-align: center;">Action</th>
                                </tr>
                            </thead>
                            <tbody id="batchTableBody">
                                <!-- Dynamic rows inserted by JavaScript -->
                            </tbody>
                        </table>
                    </div>

                    <!-- Batch Actions Footer -->
                    <div class="batch-actions-bar">
                        <div style="display:flex; align-items:center; gap:0.75rem;">
                            <span style="font-weight:700; color:#1A120B; font-size:0.95rem;">
                                Ready to Insert: <span id="batchCountBadge" style="background:#C5A059; color:#171109; padding:0.2rem 0.65rem; border-radius:50px; font-size:0.85rem; font-weight:800;">3</span> Products
                            </span>
                            <span style="color:#8C8074; font-size:0.8rem;">&bull; Endpoint: <code>POST /api/v1/products/index.php</code></span>
                        </div>
                        <div style="display:flex; align-items:center; gap:1rem;">
                            <button type="button" class="btn-cancel-pill" onclick="clearBatchRows()">
                                <i class="fas fa-trash-alt"></i> Clear All
                            </button>
                            <button type="button" class="btn-save-pill" id="btnSubmitBatchAPI" onclick="submitBatchProductsViaAPI()">
                                <i class="fas fa-cloud-upload-alt"></i> ✓ Save All Products via REST API
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- Category JSON helper for dynamic rows -->
<script>
    const APP_CATEGORIES = <?= json_encode($categories) ?>;
    const API_ENDPOINT = "<?= base_url('api/v1/products/index.php') ?>";
    const REDIRECT_URL = "<?= base_url('admin/products.php') ?>";

    // 1. Mode Switcher
    function switchProductMode(mode) {
        const tabSingle = document.getElementById('tabSingleBtn');
        const tabBatch = document.getElementById('tabBatchBtn');
        const secSingle = document.getElementById('singleProductSection');
        const secBatch = document.getElementById('batchProductSection');

        if (mode === 'single') {
            tabSingle.classList.add('active');
            tabBatch.classList.remove('active');
            secSingle.style.display = 'block';
            secBatch.style.display = 'none';
        } else {
            tabBatch.classList.add('active');
            tabSingle.classList.remove('active');
            secSingle.style.display = 'none';
            secBatch.style.display = 'block';
            if (document.querySelectorAll('#batchTableBody tr').length === 0) {
                prefillSampleBatch();
            }
        }
    }

    // 2. Character counter for single product summary
    function updateCharCount(input) {
        document.getElementById('summaryCharCount').innerText = input.value.length;
    }

    // 3. Image upload preview
    function previewLuxuryImage(input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            const reader = new FileReader();
            reader.onload = function (e) {
                document.getElementById('imagePreviewImg').src = e.target.result;
                document.getElementById('imagePreviewName').innerText = file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
                document.getElementById('imagePreviewBox').style.display = 'block';
            };
            reader.readAsDataURL(file);
        }
    }

    function handleContinueClick() {
        const area = document.getElementById('extendedFieldsArea');
        const btnContinue = document.getElementById('btnContinueFlow');
        const btnSave = document.getElementById('btnSaveFlow');
        
        if (area.style.display === 'none') {
            area.style.display = 'block';
            btnContinue.style.display = 'none';
            btnSave.style.display = 'inline-flex';
            area.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        } else {
            document.getElementById('singleProductForm').submit();
        }
    }

    function toggleHelpModal(show) {
        let modal = document.getElementById('helpModalOverlay');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'helpModalOverlay';
            modal.style.cssText = 'position:fixed; inset:0; background:rgba(20,14,10,0.65); backdrop-filter:blur(6px); z-index:9999; display:flex; align-items:center; justify-content:center; padding:1.5rem;';
            modal.innerHTML = `
                <div style="background:#FFFDF9; border:1.5px solid #DFC79E; border-radius:24px; padding:2rem 2.2rem; max-width:480px; width:100%; box-shadow:0 15px 40px rgba(0,0,0,0.25); position:relative;">
                    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:1.25rem;">
                        <h3 style="font-family:'Playfair Display',serif; font-size:1.35rem; color:#171109; margin:0;">Product Creation Guide</h3>
                        <button onclick="toggleHelpModal(false)" style="background:none; border:none; font-size:1.2rem; color:#73675C; cursor:pointer;">&times;</button>
                    </div>
                    <div style="font-size:0.86rem; color:#5A4739; line-height:1.6;">
                        <p style="margin-bottom:0.75rem;"><strong>1. SKU Format:</strong> Use unique alphanumeric identifiers (e.g., <code>WK-099</code>, <code>MS-014</code>) for accurate inventory syncing across MongoDB Atlas.</p>
                        <p style="margin-bottom:0.75rem;"><strong>2. High-Res Images:</strong> Upload JPG, PNG, or WebP files under 5MB. Images are automatically processed and optimized.</p>
                        <p style="margin-bottom:0.75rem;"><strong>3. One-Click Publishing:</strong> Click <em>"+ Add to Catalog"</em> on the hero banner anytime to instantly save and publish.</p>
                    </div>
                    <div style="text-align:right; margin-top:1.5rem;">
                        <button onclick="toggleHelpModal(false)" class="btn-card-continue" style="padding:0.5rem 1.4rem; font-size:0.85rem;">Got it</button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        }
        modal.style.display = show ? 'flex' : 'none';
    }

    document.addEventListener('DOMContentLoaded', () => {
        const dropzone = document.getElementById('dropzoneArea');
        if (dropzone) {
            ['dragenter', 'dragover'].forEach(eventName => {
                dropzone.addEventListener(eventName, (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    dropzone.style.borderColor = '#C5A059';
                    dropzone.style.background = '#FFFDF9';
                }, false);
            });

            ['dragleave', 'drop'].forEach(eventName => {
                dropzone.addEventListener(eventName, (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    dropzone.style.borderColor = '#DFC79E';
                    dropzone.style.background = '#FCFAF6';
                }, false);
            });

            dropzone.addEventListener('drop', (e) => {
                const dt = e.dataTransfer;
                const files = dt.files;
                if (files.length) {
                    const input = document.getElementById('productImageInput');
                    input.files = files;
                    previewLuxuryImage(input);
                }
            }, false);
        }
    });

    // 4. Editor button dummy helpers
    function formatEditor(command) {
        const ta = document.getElementById('singleProdDesc');
        const start = ta.selectionStart;
        const end = ta.selectionEnd;
        const selected = ta.value.substring(start, end);
        let replacement = selected;

        if (command === 'bold') replacement = '**' + selected + '**';
        else if (command === 'italic') replacement = '*' + selected + '*';
        else if (command === 'underline') replacement = '<u>' + selected + '</u>';

        ta.value = ta.value.substring(0, start) + replacement + ta.value.substring(end);
        ta.focus();
    }

    // =========================================================================
    // 5. Dynamic Batch / Multi-Product Addition Logic
    // =========================================================================
    let batchRowIndex = 0;

    function buildCategoryOptions(selectedId = null) {
        let html = '<option value="">Select Category</option>';
        APP_CATEGORIES.forEach(cat => {
            const sel = (selectedId && Number(selectedId) === Number(cat.id)) ? 'selected' : '';
            html += `<option value="${cat.id}" ${sel}>${cat.name}</option>`;
        });
        return html;
    }

    function addBatchRow(data = {}) {
        batchRowIndex++;
        const rowId = 'batchRow_' + batchRowIndex;
        const tbody = document.getElementById('batchTableBody');

        const name = data.name || '';
        const sku = data.sku || ('TT-' + Math.floor(100 + Math.random() * 900));
        const catId = data.category_id || (APP_CATEGORIES[0] ? APP_CATEGORIES[0].id : '');
        const price = data.price || '';
        const salePrice = data.sale_price || '';
        const stock = data.stock_quantity !== undefined ? data.stock_quantity : 20;
        const status = data.status || 'active';
        const isFeatured = data.is_featured !== undefined ? data.is_featured : 1;
        const imgUrl = data.image_url || 'assets/images/kurti.jpg';

        const tr = document.createElement('tr');
        tr.id = rowId;
        tr.innerHTML = `
            <td style="font-weight:700; color:#8C8074;">
                <span class="row-num" style="background:#FAF7F2; border:1px solid #E6DACA; padding:0.2rem 0.5rem; border-radius:6px; font-size:0.75rem;">${tbody.children.length + 1}</span>
            </td>
            <td>
                <input type="text" class="batch-input row-name" placeholder="e.g. Royal Silk Kurti" value="${name}" required>
            </td>
            <td>
                <input type="text" class="batch-input row-sku" placeholder="SKU" value="${sku}" required style="text-transform:uppercase;">
            </td>
            <td>
                <select class="batch-input row-category" style="cursor:pointer; background:#FFF;">
                    ${buildCategoryOptions(catId)}
                </select>
            </td>
            <td>
                <input type="number" step="0.01" class="batch-input row-price" placeholder="1499" value="${price}" required>
            </td>
            <td>
                <input type="number" step="0.01" class="batch-input row-saleprice" placeholder="2499" value="${salePrice}">
            </td>
            <td>
                <input type="number" class="batch-input row-stock" placeholder="20" value="${stock}" required>
            </td>
            <td>
                <select class="batch-input row-status" style="cursor:pointer; background:#FFF;">
                    <option value="active" ${status === 'active' ? 'selected' : ''}>Active</option>
                    <option value="draft" ${status === 'draft' ? 'selected' : ''}>Draft</option>
                    <option value="archived" ${status === 'archived' ? 'selected' : ''}>Archived</option>
                </select>
            </td>
            <td style="text-align: center;">
                <input type="checkbox" class="row-featured" ${isFeatured ? 'checked' : ''} style="width:18px; height:18px; accent-color:#C5A059; cursor:pointer;">
                <input type="hidden" class="row-image" value="${imgUrl}">
            </td>
            <td style="text-align: center;">
                <button type="button" class="btn-remove-row" onclick="removeBatchRow('${rowId}')" title="Remove Row">
                    <i class="fas fa-trash-alt" style="font-size:0.75rem;"></i>
                </button>
            </td>
        `;

        tbody.appendChild(tr);
        updateBatchCount();
    }

    function removeBatchRow(rowId) {
        const row = document.getElementById(rowId);
        if (row) {
            row.remove();
            renumberBatchRows();
            updateBatchCount();
        }
    }

    function renumberBatchRows() {
        const rows = document.querySelectorAll('#batchTableBody tr');
        rows.forEach((r, idx) => {
            const badge = r.querySelector('.row-num');
            if (badge) badge.innerText = idx + 1;
        });
    }

    function updateBatchCount() {
        const count = document.querySelectorAll('#batchTableBody tr').length;
        document.getElementById('batchCountBadge').innerText = count;
    }

    function clearBatchRows() {
        if (confirm('Clear all batch product rows?')) {
            document.getElementById('batchTableBody').innerHTML = '';
            updateBatchCount();
        }
    }

    // 6. Pre-fill Sample Luxury Products for 1-Click Verification
    function prefillSampleBatch() {
        const tbody = document.getElementById('batchTableBody');
        tbody.innerHTML = '';

        const samples = [
            {
                name: "Banarasi Katan Silk Saree",
                sku: "WS-045",
                category_id: 1,
                price: 4999.00,
                sale_price: 6999.00,
                stock_quantity: 18,
                status: "active",
                is_featured: 1,
                image_url: "assets/images/kurti.jpg"
            },
            {
                name: "Royal Embroidered Sherwani",
                sku: "MS-088",
                category_id: 2,
                price: 5999.00,
                sale_price: 8499.00,
                stock_quantity: 12,
                status: "active",
                is_featured: 1,
                image_url: "assets/images/shirt.jpg"
            },
            {
                name: "Handcrafted Velvet Potli Bag",
                sku: "HB-019",
                category_id: 3,
                price: 2199.00,
                sale_price: 3299.00,
                stock_quantity: 25,
                status: "active",
                is_featured: 1,
                image_url: "assets/images/bag.jpg"
            }
        ];

        samples.forEach(s => addBatchRow(s));
    }

    // =========================================================================
    // 7. Submit Multiple Products Simultaneously to REST API
    // =========================================================================
    async function submitBatchProductsViaAPI() {
        const rows = document.querySelectorAll('#batchTableBody tr');
        if (rows.length === 0) {
            alert('Please add at least one product row.');
            return;
        }

        const products = [];
        let hasError = false;

        rows.forEach((r, idx) => {
            const name = r.querySelector('.row-name').value.trim();
            const sku = r.querySelector('.row-sku').value.trim();
            const category_id = r.querySelector('.row-category').value;
            const price = parseFloat(r.querySelector('.row-price').value);
            const sale_price = parseFloat(r.querySelector('.row-saleprice').value) || null;
            const stock_quantity = parseInt(r.querySelector('.row-stock').value) || 0;
            const status = r.querySelector('.row-status').value;
            const is_featured = r.querySelector('.row-featured').checked ? 1 : 0;
            const image_url = r.querySelector('.row-image').value || 'assets/images/kurti.jpg';

            if (!name || !sku || !price || price <= 0) {
                alert(`Row #${idx + 1}: Please enter a valid Name, SKU, and Price.`);
                hasError = true;
                return;
            }

            products.push({
                name: name,
                sku: sku,
                category_id: category_id ? parseInt(category_id) : null,
                price: price,
                sale_price: sale_price,
                stock_quantity: stock_quantity,
                status: status,
                is_featured: is_featured,
                image_url: image_url,
                short_description: `Luxury fashion item ${name} with artisanal finish.`,
                description: `Handcrafted couture creation ${name} designed for Thread & Tale luxury portfolio.`
            });
        });

        if (hasError || products.length === 0) return;

        const btn = document.getElementById('btnSubmitBatchAPI');
        const alertBox = document.getElementById('batchApiStatusAlert');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Storing Products in Database via REST API...';

        alertBox.style.display = 'block';
        alertBox.style.background = '#EFF6FF';
        alertBox.style.border = '1px solid #BFDBFE';
        alertBox.style.color = '#1E40AF';
        alertBox.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Connecting to REST API: <code>' + API_ENDPOINT + '</code>...';

        try {
            const response = await fetch(API_ENDPOINT, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ products: products })
            });

            const result = await response.json();

            if (response.ok && result.success) {
                alertBox.style.background = '#DEF7EC';
                alertBox.style.border = '1px solid #03543F';
                alertBox.style.color = '#03543F';
                alertBox.innerHTML = `
                    <div style="font-weight:700; font-size:1.05rem; margin-bottom:0.35rem;">
                        <i class="fas fa-check-circle"></i> Success! ${result.count} Products Successfully Stored in Database via REST API!
                    </div>
                    <div>${result.message}</div>
                    <div style="margin-top:0.5rem; font-size:0.8rem; color:#046C4E;">
                        Redirecting to Product Catalog in 2 seconds...
                    </div>
                `;

                btn.innerHTML = '<i class="fas fa-check"></i> Successfully Stored!';
                setTimeout(() => {
                    window.location.href = REDIRECT_URL;
                }, 1800);
            } else {
                alertBox.style.background = '#FDE8E8';
                alertBox.style.border = '1px solid #9B1C1C';
                alertBox.style.color = '#9B1C1C';
                alertBox.innerHTML = '<i class="fas fa-exclamation-triangle"></i> REST API Error: ' + (result.error || 'Failed to save products.');
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-cloud-upload-alt"></i> ✓ Save All Products via REST API';
            }
        } catch (err) {
            alertBox.style.background = '#FDE8E8';
            alertBox.style.border = '1px solid #9B1C1C';
            alertBox.style.color = '#9B1C1C';
            alertBox.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Network / Connection Error: ' + err.message;
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-cloud-upload-alt"></i> ✓ Save All Products via REST API';
        }
    }
</script>

</body>
</html>
