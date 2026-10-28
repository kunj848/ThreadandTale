<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/services/ProductService.php';

$db = Database::getInstance();
$categories = ProductService::getCategories(false);
$flashes = get_flashes();

// Add new category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    csrf_verify();
    $name = trim($_POST['name'] ?? '');
    $slug = slugify($_POST['slug'] ?? $name);
    $desc = trim($_POST['description'] ?? '');

    if (!empty($name)) {
        $db->insert('categories', [
            'name' => $name,
            'slug' => $slug,
            'description' => $desc,
            'image_url' => 'assets/images/women_col.jpg',
            'is_active' => 1
        ]);
        set_flash('success', "Category \"{$name}\" created successfully.");
        redirect(base_url('admin/categories.php'));
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories — Thread & Tale Admin</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="admin-main">
    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="admin-content">
        <?php foreach ($flashes as $flash): ?>
            <div style="background: #DEF7EC; border: 1px solid #03543F; color: #03543F; padding: 0.85rem 1.25rem; border-radius: 8px; margin-bottom: 1.5rem;">
                <i class="fas fa-check-circle"></i> <?= e($flash['message']) ?>
            </div>
        <?php endforeach; ?>

        <div class="dashboard-header">
            <div>
                <h1 class="dashboard-title">Categories Management</h1>
                <div class="dashboard-subtitle">Organize and structure your fashion departments.</div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
            <!-- Categories List -->
            <div class="table-card">
                <h3 class="card-title" style="margin-bottom: 1.25rem;">Active Categories</h3>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Slug</th>
                            <th>Products</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 0.85rem;">
                                        <img src="<?= asset($cat['image_url'] ?? 'assets/images/women_col.jpg') ?>" style="width: 40px; height: 40px; border-radius: 8px; object-fit: cover;">
                                        <strong><?= e($cat['name']) ?></strong>
                                    </div>
                                </td>
                                <td><code><?= e($cat['slug']) ?></code></td>
                                <td><span style="font-weight: 700;"><?= (int)$cat['product_count'] ?> items</span></td>
                                <td>
                                    <span class="badge-status badge-instock">&bull; Active</span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Create Category Form -->
            <div class="table-card" style="height: fit-content;">
                <h3 class="card-title" style="margin-bottom: 1.25rem;">Add New Category</h3>
                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">

                    <div style="margin-bottom: 1.25rem;">
                        <label style="display:block; font-size:0.85rem; font-weight:600; margin-bottom:0.4rem;">Category Name</label>
                        <input type="text" name="name" required placeholder="e.g. Festive Couture" style="width:100%; padding:0.65rem 1rem; border:1px solid var(--card-border); border-radius:8px; outline:none;">
                    </div>

                    <div style="margin-bottom: 1.25rem;">
                        <label style="display:block; font-size:0.85rem; font-weight:600; margin-bottom:0.4rem;">Slug (optional)</label>
                        <input type="text" name="slug" placeholder="festive-couture" style="width:100%; padding:0.65rem 1rem; border:1px solid var(--card-border); border-radius:8px; outline:none;">
                    </div>

                    <div style="margin-bottom: 1.5rem;">
                        <label style="display:block; font-size:0.85rem; font-weight:600; margin-bottom:0.4rem;">Description</label>
                        <textarea name="description" rows="3" placeholder="Brief description of this collection" style="width:100%; padding:0.65rem 1rem; border:1px solid var(--card-border); border-radius:8px; outline:none;"></textarea>
                    </div>

                    <button type="submit" class="btn-add-product" style="width: 100%; justify-content: center;">
                        <i class="fas fa-plus"></i> Create Category
                    </button>
                </form>
            </div>
        </div>
    </main>
</div>

</body>
</html>
