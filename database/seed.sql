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
