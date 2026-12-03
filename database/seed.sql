-- ==============================================================================
-- Thread & Tale - Initial Seed Configuration
-- Primary Cloud Database: MongoDB Atlas (threadandteals)
-- Note: All live products, categories and stock are managed dynamically in MongoDB Atlas.
-- ==============================================================================

-- 1. Default Administrator Account (MS. STUTI PATHAK / admin@threadandtale.com)
INSERT INTO admins (name, email, password_hash, role)
VALUES (
    'MS. STUTI PATHAK',
    'admin@threadandtale.com',
    '$2y$10$X6.ddfcO3MZu0IY3UN8br.XwBuvz5PDf6wSNh4JXUafq6MSmybI5K',
    'admin'
) ON CONFLICT (email) DO NOTHING;

-- 2. Store Configuration Settings
INSERT INTO settings (key, value)
VALUES 
    ('store_name', 'Thread & Tale'),
    ('store_tagline', 'Fashion Stories for Every You'),
    ('currency_symbol', '₹')
ON CONFLICT (key) DO NOTHING;

-- 3. Initial Active Catalog Seed (Red T-Shirt Men & Men Category)
INSERT INTO categories (id, name, slug, description, image_url, parent_id, is_active, display_order)
VALUES (2, 'tishrt', 'men', NULL, 'assets/images/categories/cat_9b2b72580fc1c75e_1793681217.jpg', NULL, 1, 0)
ON CONFLICT (id) DO NOTHING;

INSERT INTO products (id, category_id, name, slug, sku, description, short_description, price, sale_price, stock_quantity, low_stock_threshold, stock_status, status, image_url, parent_id, gallery_images, is_featured, rating, review_count, last_restocked_at, created_at, updated_at, colors, variants, sizes)
VALUES (16, 2, 'Red T-Shirt Men', 'red-t-shirt-men', 'TSH-2026-001', '<p>Understated modern refinement. Tailored for an impeccably sharp silhouette, breathable texture, and durable day-to-evening versatility.</p>', 'Tailored luxury casual shirt cut from Egyptian cotton blend with refined mother-of-pearl buttons and crisp collar.', 450.0, 450.0, 30, 10, 'in_stock', 'active', 'assets/uploads/products/prod_baf97e43abd11ad1_1794829129.webp', NULL, '[{"secure_url":"assets/uploads/products/prod_baf97e43abd11ad1_1794829129.webp","public_id":null,"is_primary":true}]', 1, 5.0, 0, '2026-11-16 11:38:49', '2026-11-16 11:38:49', '2026-11-16 11:38:49', '[{"name":"Jet Black","hex":"#000000","image":"assets/uploads/products/prod_recolor_000000_1794829081.webp","sizes":{"S":"10","M":"10","L":"10"},"gallery":[]},{"name":"Emerald Green","hex":"#10b981","image":"assets/uploads/products/prod_recolor_10b981_1794829093.webp","sizes":{"S":"10","M":"10","L":"10"},"gallery":[]}]', '[{"size":"S","stock":10,"price_delta":0},{"size":"M","stock":10,"price_delta":0},{"size":"L","stock":10,"price_delta":0}]', '["S","M","L"]')
ON CONFLICT (id) DO NOTHING;
