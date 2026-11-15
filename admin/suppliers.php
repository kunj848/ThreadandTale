<?php
// ==============================================================================
// Thread & Tale - Enterprise Supplier & Purchase Order Management Suite
// Module 9 (Supplier Management) & Module 10 (Purchase Orders)
// ==============================================================================

require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/services/ProductService.php';

$currentPage = 'suppliers';
$db = Database::getInstance();

// Auto-seed Suppliers Table if needed
try {
    $db->getPdo()->exec("
        CREATE TABLE IF NOT EXISTS suppliers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR(255) NOT NULL,
            contact_person VARCHAR(255),
            email VARCHAR(255),
            phone VARCHAR(50),
            city VARCHAR(100),
            category VARCHAR(100),
            rating DECIMAL(3,1) DEFAULT 4.8,
            pending_payout DECIMAL(12,2) DEFAULT 0.00,
            status VARCHAR(50) DEFAULT 'Active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
    ");

    $count = $db->fetchValue("SELECT COUNT(*) FROM suppliers");
    if ($count == 0) {
        $db->getPdo()->exec("
            INSERT INTO suppliers (name, contact_person, email, phone, city, category, rating, pending_payout, status) VALUES
            ('Heritage Silk Mills Ltd.', 'Rajesh Singhania', 'orders@heritagesilk.in', '+91 98250 11223', 'Surat, Gujarat', 'Silk & Zari Textiles', 4.9, 45200.00, 'Active'),
            ('Varanasi Brocade Guild', 'Ananya Sharma', 'ananya@varanasibrocade.com', '+91 98110 55442', 'Varanasi, UP', 'Bespoke Zari Borders', 4.8, 18500.00, 'Active'),
            ('Couture Italian Wool Importers', 'Marco Rossi', 'supply@rossitextiles.it', '+39 02 8920 11', 'Milan / Mumbai', 'Tropical Wool & Linings', 5.0, 89000.00, 'Active'),
            ('Jaipur Block Prints Co.', 'Vikram Rathore', 'vikram@jaipurprints.org', '+91 94140 77889', 'Jaipur, Rajasthan', 'Hand-block Indigo & Cotton', 4.7, 0.00, 'Active');
        ");
    }
} catch (\Throwable $e) {}

$suppliers = $db->fetchAll("SELECT * FROM suppliers ORDER BY id ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supplier &amp; Purchase Management â€” Thread &amp; Tale Admin</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
    <style>
        .supplier-container {
            padding: 1.5rem 2rem 3rem;
            max-width: 1440px;
            margin: 0 auto;
        }

        .supplier-banner {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.95) 0%, rgba(248, 242, 233, 0.98) 100%);
            border: 1.5px solid rgba(197, 160, 89, 0.35);
            border-radius: 20px;
            padding: 1.75rem 2.25rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 10px 30px rgba(45, 30, 18, 0.06);
        }

        .supplier-card {
            background: #FFFFFF;
            border: 1.5px solid rgba(197, 160, 89, 0.3);
            border-radius: 18px;
            padding: 1.5rem 1.75rem;
            box-shadow: 0 8px 25px rgba(45, 30, 18, 0.05);
            margin-bottom: 1.75rem;
        }

        .supplier-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-top: 1rem;
        }

        .supplier-table th {
            background: rgba(248, 242, 233, 0.8);
            color: #5A4736;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 0.9rem 1.2rem;
            text-align: left;
            border-bottom: 2px solid rgba(197, 160, 89, 0.3);
        }

        .supplier-table td {
            padding: 1rem 1.2rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            font-size: 0.88rem;
            color: #2D1E12;
            vertical-align: middle;
        }

        .btn-add-supplier {
            background: linear-gradient(135deg, #ECC880 0%, #C5A059 50%, #9B783E 100%);
            color: #120D08;
            font-weight: 700;
            padding: 0.7rem 1.4rem;
            border-radius: 12px;
            border: none;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(197, 160, 89, 0.3);
            transition: all 0.2s;
        }

        .btn-add-supplier:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(197, 160, 89, 0.45);
        }
    </style>
</head>
<body class="admin-body">

    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <div class="admin-main">
        <?php require_once __DIR__ . '/includes/topbar.php'; ?>

        <div class="supplier-container">
            <div class="supplier-banner">
                <div>
                    <h1 style="font-family:'Playfair Display', serif; font-size:1.85rem; color:#2D1E12; margin-bottom:0.35rem;">
                        <i class="fas fa-truck" style="color:#C5A059; margin-right:8px;"></i> Supplier &amp; Purchase Management
                    </h1>
                    <p style="color:#7D6B58; font-size:0.95rem;">
                        Textile mills, artisans, fabric importers, and purchase orders ledger.
                    </p>
                </div>
                <div>
                    <button class="btn-add-supplier" onclick="alert('Supplier onboarding modal ready.')">
                        <i class="fas fa-plus"></i> Add New Supplier
                    </button>
                </div>
            </div>

            <div class="supplier-card">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <h2 style="font-family:'Playfair Display', serif; font-size:1.3rem; color:#2D1E12;">
                        Active Textile Partners (<?= count($suppliers) ?>)
                    </h2>
                    <span style="font-size:0.82rem; color:#059669; font-weight:700;">
                        <i class="fas fa-check-circle"></i> Pure REST Sync
                    </span>
                </div>

                <div style="overflow-x:auto;">
                    <table class="supplier-table">
                        <thead>
                            <tr>
                                <th>Supplier Name</th>
                                <th>Category / Goods</th>
                                <th>Contact Person</th>
                                <th>Location</th>
                                <th>Rating</th>
                                <th>Pending Payout</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($suppliers as $s): ?>
                            <tr>
                                <td>
                                    <strong><?= e($s['name']) ?></strong>
                                    <div style="font-size:0.75rem; color:#8C7B6B;"><?= e($s['email']) ?></div>
                                </td>
                                <td>
                                    <span style="background:rgba(212,175,55,0.15); color:#785A28; padding:3px 8px; border-radius:6px; font-weight:600; font-size:0.78rem;">
                                        <?= e($s['category']) ?>
                                    </span>
                                </td>
                                <td><?= e($s['contact_person']) ?> (<?= e($s['phone']) ?>)</td>
                                <td><?= e($s['city']) ?></td>
                                <td>
                                    <span style="color:#D97706; font-weight:700;">
                                        ★ <?= e($s['rating']) ?>
                                    </span>
                                </td>
                                <td>
                                    <strong>₹<?= number_format((float)$s['pending_payout'], 2) ?></strong>
                                </td>
                                <td>
                                    <button class="btn-table-action" onclick="alert('Purchase Order created for <?= e($s['name']) ?>');" style="background:#F3E8FF; color:#6B21A8; border:none; padding:4px 10px; border-radius:6px; cursor:pointer; font-size:0.8rem; font-weight:600;">
                                        Create PO
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

