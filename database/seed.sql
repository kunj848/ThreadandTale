-- ==============================================================================
-- Thread & Tale - Initial Seed Data
-- ==============================================================================

-- 1. Insert Default Administrator (admin@threadandtale.com / admin123)
INSERT INTO admins (name, email, password_hash, role)
VALUES (
    'Admin Administrator',
    'admin@threadandtale.com',
    '$2y$10$X6.ddfcO3MZu0IY3UN8br.XwBuvz5PDf6wSNh4JXUafq6MSmybI5K',
    'admin'
) ON CONFLICT (email) DO NOTHING;

-- 2. Insert Categories matching reference mockup
INSERT INTO categories (id, name, slug, description, image_url, is_active, display_order)
VALUES 
(1, 'Women Collection', 'women', 'Exquisite Indian couture, embroidered Anarkali kurtis, designer sarees, and modern ethnic silhouettes.', 'assets/images/women_col.jpg', TRUE, 1),
(2, 'Men Collection', 'men', 'Refined casual shirts, tailored jackets, timeless kurtas, and luxury menswear.', 'assets/images/men_col.jpg', TRUE, 2),
(3, 'Accessories Collection', 'accessories', 'Handcrafted leather bags, gold-accented timepieces, and artisan statement jewelry.', 'assets/images/accessories_col.jpg', TRUE, 3)
ON CONFLICT (id) DO UPDATE SET 
    name = EXCLUDED.name, 
    slug = EXCLUDED.slug, 
    image_url = EXCLUDED.image_url;

-- 3. Insert Products matching reference mockup exactly
INSERT INTO products (id, category_id, name, slug, sku, description, short_description, price, sale_price, stock_quantity, low_stock_threshold, status, image_url, is_featured, rating, review_count)
VALUES
(
    1,
    1,
    'Embroidered Anarkali Kurti',
    'embroidered-anarkali-kurti',
    'WK-001',
    'Indulge in royal sophistication with our hand-embroidered Anarkali Kurti. Meticulously handcrafted from premium rich georgette silk with shimmering antique zari embroidery across the neckline, sleeves, and flared hemline. Includes matching soft dupatta.',
    'Royal maroon georgette kurti with intricate gold zari embroidery and matching dupatta.',
    1499.00,
    2499.00,
    25,
    10,
    'active',
    'assets/images/kurti.jpg',
    TRUE,
    5.0,
    24
),
(
    2,
    2,
    'Men''s Casual Shirt',
    'mens-casual-shirt',
    'MS-014',
    'Crafted from the finest breathable Egyptian cotton blend with a tailored luxury fit. Features mother-of-pearl buttons, a structured semi-spread collar, and reinforced stitching for effortless day-to-evening style.',
    'Tailored luxury brown casual shirt with fine cotton blend and premium button finish.',
    1299.00,
    1899.00,
    8,
    10,
    'active',
    'assets/images/shirt.jpg',
    TRUE,
    4.8,
    18
),
(
    3,
    3,
    'Luxury Hand Bag',
    'luxury-hand-bag',
    'HB-003',
    'An epitome of elegance. This structured handbag is sculpted from supple full-grain Italian leather in warm cream, appointed with bespoke 24k gold-plated turn-lock hardware and an adjustable shoulder strap.',
    'Structured Italian leather handbag with gold turn-lock hardware and suede interior.',
    2499.00,
    3999.00,
    15,
    10,
    'active',
    'assets/images/bag.jpg',
    TRUE,
    4.9,
    32
),
(
    4,
    3,
    'Elegant Watch for Women',
    'elegant-watch-for-women',
    'WW-011',
    'A timeless jewellery timepiece featuring a mother-of-pearl dial with diamond-cut hour markers, encased in brushed champagne gold stainless steel with a high-precision Japanese quartz movement.',
    'Champagne gold stainless steel timepiece with mother-of-pearl dial.',
    1899.00,
    2999.00,
    6,
    10,
    'active',
    'assets/images/watch.jpg',
    TRUE,
    4.9,
    39
),
(
    5,
    2,
    'Men''s Denim Jacket',
    'mens-denim-jacket',
    'MJ-021',
    'Modern urban luxury denim jacket with bespoke brass buttons and a comfortable regular fit. Stone-washed for supreme softness and vintage appeal.',
    'Classic stone-washed denim jacket with custom brass finish.',
    1999.00,
    2799.00,
    32,
    10,
    'active',
    'assets/images/shirt_2.jpg',
    FALSE,
    4.7,
    15
),
(
    6,
    1,
    'Chanderi Silk Saree',
    'chanderi-silk-saree',
    'WS-009',
    'Handwoven pure Chanderi silk saree with rich golden border and intricate pallu work. Lightweight yet regal, suitable for grand celebrations.',
    'Pure handwoven Chanderi silk saree with traditional gold border.',
    3499.00,
    4999.00,
    12,
    10,
    'active',
    'assets/images/kurti_2.jpg',
    TRUE,
    5.0,
    41
)
ON CONFLICT (id) DO UPDATE SET 
    name = EXCLUDED.name,
    price = EXCLUDED.price,
    stock_quantity = EXCLUDED.stock_quantity,
    image_url = EXCLUDED.image_url;

-- 4. Initial Store Settings
INSERT INTO settings (key, value)
VALUES 
('store_name', 'Thread & Tale'),
('store_tagline', 'Fashion Stories for Every You'),
('contact_email', 'concierge@threadandtale.com'),
('contact_phone', '+91 98765 43210'),
('currency_symbol', '₹'),
('free_shipping_threshold', '999')
ON CONFLICT (key) DO NOTHING;
