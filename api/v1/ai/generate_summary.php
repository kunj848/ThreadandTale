<?php
header('Content-Type: application/json; charset=UTF-8');

$productName = trim($_GET['name'] ?? $_POST['name'] ?? '');
$category = trim($_GET['category'] ?? $_POST['category'] ?? '');

if (empty($productName)) {
    echo json_encode(['success' => false, 'message' => 'Product name is required']);
    exit;
}

// Sophisticated fashion luxury copy generator engine
$lower = strtolower($productName);

// High-end adjectives and fabric associations
$fabrics = ['pure Mulberry silk', 'rich georgette', 'breathable linen-cotton', 'chanderi silk', 'organza blend', 'handwoven satin', 'plush velvet'];
$finishes = ['handcrafted gold zari embroidery', 'artisanal thread embellishments', 'bespoke antique foil accents', 'meticulous French seam finishes', 'subtle royal zari border'];
$occasions = ['festive galas & celebratory evenings', 'grand weddings & cocktail soirees', 'effortless everyday luxury', 'poised festive occasions', 'versatile regal occasions'];

// Specific product type matches
if (strpos($lower, 'panjabi') !== false || strpos($lower, 'punjabi') !== false) {
    $summary = "Exquisite handcrafted Punjabi suit ensemble featuring rich artisanal thread work, soft flowing silhouette, and ornate gold-trimmed borders.";
    $desc = "Celebrate traditional opulence with this bespoke Punjabi ensemble. Meticulously tailored from breathable luxury fabric, adorned with intricate needlework across the yoke and hemline. Paired effortlessly with a flowing dupatta.";
} elseif (strpos($lower, 'kurti') !== false || strpos($lower, 'anarkali') !== false) {
    $summary = "Regal royal kurti silhouette woven in rich georgette with shimmering antique zari highlights and flared designer hemline.";
    $desc = "Immerse in timeless royalty. This designer kurti boasts artisanal hand-embroidery along the collar and cuffs, crafted to drape with supreme elegance.";
} elseif (strpos($lower, 'saree') !== false || strpos($lower, 'sari') !== false) {
    $summary = "Handwoven heritage silk saree featuring luminous golden pallu work, intricate borders, and featherweight regal drape.";
    $desc = "A timeless masterpiece of Indian weaving tradition. Woven from supreme mulberry silk with gilded zari detailing, offering an ethereal festive allure.";
} elseif (strpos($lower, 'lehenga') !== false || strpos($lower, 'choli') !== false) {
    $summary = "Magnificent bridal lehenga crafted with dense multi-tonal embroidery, sequin flare, and matching embellished choli.";
    $desc = "A grand celebration of couture craftsmanship. Designed for unforgettable wedding festivities with voluminous kalis and hand-stitched motifs.";
} elseif (strpos($lower, 'shirt') !== false) {
    $summary = "Tailored luxury casual shirt cut from Egyptian cotton blend with refined mother-of-pearl buttons and crisp collar.";
    $desc = "Understated modern refinement. Tailored for an impeccably sharp silhouette, breathable texture, and durable day-to-evening versatility.";
} elseif (strpos($lower, 'jacket') !== false) {
    $summary = "Structured luxury jacket featuring signature brass hardware, tailored architectural lapels, and silky inner lining.";
    $desc = "A contemporary wardrobe statement. Cut with clean architectural lines and elevated with premium bespoke hardware for modern sophistication.";
} elseif (strpos($lower, 'bag') !== false || strpos($lower, 'handbag') !== false) {
    $summary = "Handcrafted full-grain Italian leather bag detailed with 24k gold-plated turn-lock hardware and suede lining.";
    $desc = "Sculpted from supple full-grain leather with tailored edges and compartmentalized organization for discerning connoisseurs.";
} elseif (strpos($lower, 'watch') !== false) {
    $summary = "Champagne gold stainless steel timepiece accented with luminous mother-of-pearl dial and diamond-cut indices.";
    $desc = "Precision engineering meets fine jewelry craftsmanship. Features water-resistant casing and an elegant interlocking bracelet.";
} else {
    $nameClean = ucwords($productName);
    $summary = "Artisanal luxury {$nameClean} meticulously tailored with premium fabric, delicate accents, and timeless couture styling.";
    $desc = "Indulge in effortless sophistication with the {$nameClean}. Cut from superior hand-picked textiles, this piece balances modern comfort with classical grandeur.";
}

// Truncate summary to fit 140 chars gracefully
if (mb_strlen($summary) > 140) {
    $summary = mb_substr($summary, 0, 137) . '...';
}

echo json_encode([
    'success' => true,
    'product_name' => $productName,
    'summary' => $summary,
    'description' => $desc
]);
exit;

