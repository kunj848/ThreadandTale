-- ==============================================================================
-- Thread & Tale - Supabase PostgreSQL Schema
-- Project Reference: qytjfdcgkrysjsarphpe
-- Thread & Tale - Enterprise E-Commerce & Inventory Schema
-- Primary Cloud Database: MongoDB Atlas (threadandteals)
-- Relational Spec: Supabase PostgreSQL (qytjfdcgkrysjsarphpe)
-- ==============================================================================
-- 1. Create Admins Table
-- 1. Admins Table
CREATE TABLE IF NOT EXISTS admins (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(50) DEFAULT 'admin',
    failed_login_attempts INT DEFAULT 0,
    locked_until TIMESTAMP NULL,
    last_login_at TIMESTAMP NULL,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
-- 2. Create Categories Table
-- 2. Categories Table
CREATE TABLE IF NOT EXISTS categories (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    description TEXT NULL,
    image_url TEXT NULL,
    parent_id INT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
-- 3. Create Products Table
-- 3. Products Table
CREATE TABLE IF NOT EXISTS products (
    id SERIAL PRIMARY KEY,
    category_id INT REFERENCES categories(id) ON DELETE
    SET NULL,
        name VARCHAR(200) NOT NULL,
        slug VARCHAR(200) UNIQUE NOT NULL,
        sku VARCHAR(50) UNIQUE NOT NULL,
        description TEXT NULL,
        short_description VARCHAR(500) NULL,
        price DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        sale_price DECIMAL(10, 2) NULL,
        stock_quantity INT NOT NULL DEFAULT 0,
        low_stock_threshold INT NOT NULL DEFAULT 10,
        status VARCHAR(20) NOT NULL DEFAULT 'active',
        -- 'active', 'draft', 'archived'
        image_url TEXT NULL,
        gallery_images JSONB DEFAULT '[]'::jsonb,
        is_featured BOOLEAN DEFAULT FALSE,
        rating DECIMAL(2, 1) DEFAULT 5.0,
        review_count INT DEFAULT 0,
        created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP category_id INT REFERENCES categories(id) ON DELETE
    SET NULL,
        name VARCHAR(200) NOT NULL,
        slug VARCHAR(200) UNIQUE NOT NULL,
        sku VARCHAR(50) UNIQUE NOT NULL,
        description TEXT NULL,
        short_description VARCHAR(500) NULL,
        price DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        sale_price DECIMAL(10, 2) NULL,
        stock_quantity INT NOT NULL DEFAULT 0,
        low_stock_threshold INT NOT NULL DEFAULT 10,
        stock_status VARCHAR(20) NOT NULL DEFAULT 'in_stock',
        -- 'in_stock', 'low_stock', 'out_of_stock'
        status VARCHAR(20) NOT NULL DEFAULT 'active',
        -- 'active', 'draft', 'archived'
        image_url TEXT NULL,
        gallery_images JSONB DEFAULT '[]'::jsonb,
        is_featured BOOLEAN DEFAULT FALSE,
        rating DECIMAL(2, 1) DEFAULT 5.0,
        review_count INT DEFAULT 0,
        last_restocked_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
        created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
-- Indexes for high-performance querying
CREATE INDEX IF NOT EXISTS idx_products_category ON products(category_id);
CREATE INDEX IF NOT EXISTS idx_products_status ON products(status);
CREATE INDEX IF NOT EXISTS idx_products_stock ON products(stock_quantity);
CREATE INDEX IF NOT EXISTS idx_products_featured ON products(is_featured);
CREATE INDEX IF NOT EXISTS idx_products_price ON products(price);
CREATE INDEX IF NOT EXISTS idx_products_slug ON products(slug);
-- 4. Create Orders Table
-- 4. Inventory & Stock Movement Audit Logs (Dedicated Stock Tracking Schema)
CREATE TABLE IF NOT EXISTS inventory_logs (
    id SERIAL PRIMARY KEY,
    product_id VARCHAR(64) NOT NULL,
    product_name VARCHAR(255) NOT NULL,
    sku VARCHAR(100) NOT NULL,
    change_type VARCHAR(50) NOT NULL DEFAULT 'restock',
    -- 'restock', 'sale', 'adjustment', 'damage', 'return'
    quantity_before INT NOT NULL DEFAULT 0,
    quantity_change INT NOT NULL DEFAULT 0,
    quantity_after INT NOT NULL DEFAULT 0,
    threshold_snapshot INT NOT NULL DEFAULT 10,
    status_snapshot VARCHAR(50) NOT NULL DEFAULT 'in_stock',
    -- 'in_stock', 'low_stock', 'out_of_stock'
    notes TEXT,
    created_by VARCHAR(255) DEFAULT 'MS. STUTI PATHAK',
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_inventory_product_id ON inventory_logs(product_id);
CREATE INDEX IF NOT EXISTS idx_inventory_created_at ON inventory_logs(created_at);
-- 5. Orders Table
CREATE TABLE IF NOT EXISTS orders (
    id SERIAL PRIMARY KEY,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    customer_name VARCHAR(150) NOT NULL,
    customer_email VARCHAR(150) NOT NULL,
    customer_phone VARCHAR(30) NOT NULL,
    shipping_address TEXT NOT NULL,
    city VARCHAR(100) NULL,
    postal_code VARCHAR(20) NULL,
    total_amount DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    status VARCHAR(30) NOT NULL DEFAULT 'pending',
    -- 'pending', 'processing', 'completed', 'cancelled'
    payment_status VARCHAR(30) NOT NULL DEFAULT 'paid',
    -- 'pending', 'paid', 'failed'
    status VARCHAR(30) NOT NULL DEFAULT 'pending',
    -- 'pending', 'processing', 'completed', 'cancelled'
    payment_status VARCHAR(30) NOT NULL DEFAULT 'paid',
    -- 'pending', 'paid', 'failed'
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
-- 5. Create Order Items Table
-- 6. Order Items Table
CREATE TABLE IF NOT EXISTS order_items (
    id SERIAL PRIMARY KEY,
    order_id INT REFERENCES orders(id) ON DELETE CASCADE,
    product_id INT REFERENCES products(id) ON DELETE
    SET NULL,
        product_name VARCHAR(200) NOT NULL,
        unit_price DECIMAL(10, 2) NOT NULL,
        quantity INT NOT NULL DEFAULT 1,
        total_price DECIMAL(10, 2) NOT NULL product_id INT REFERENCES products(id) ON DELETE
    SET NULL,
        product_name VARCHAR(200) NOT NULL,
        unit_price DECIMAL(10, 2) NOT NULL,
        quantity INT NOT NULL DEFAULT 1,
        total_price DECIMAL(10, 2) NOT NULL
);
-- 6. Create Settings Table
-- 7. Settings Table
CREATE TABLE IF NOT EXISTS settings (
    key VARCHAR(100) PRIMARY KEY,
    value TEXT NULL,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
-- ==============================================================================
-- Supabase Row Level Security (RLS) Policies
-- MongoDB Atlas (threadandteals) Collection Schemas:
-- Explorer: https://cloud.mongodb.com/v2/6ae093230a7b4c847fd838f4#/explorer/6ae0934102d5f8a02d3ac03d/threadandteals
-- ==============================================================================
ALTER TABLE products ENABLE ROW LEVEL SECURITY;
ALTER TABLE categories ENABLE ROW LEVEL SECURITY;
ALTER TABLE orders ENABLE ROW LEVEL SECURITY;
-- Allow public read access to active products
DROP POLICY IF EXISTS "Public can view active products" ON products;
CREATE POLICY "Public can view active products" ON products FOR
SELECT USING (status = 'active');
-- Allow public read access to active categories
DROP POLICY IF EXISTS "Public can view active categories" ON categories;
CREATE POLICY "Public can view active categories" ON categories FOR
SELECT USING (is_active = TRUE);
--
-- Collection: products
-- Document Structure:
-- {
--   "_id": ObjectId("6ae4afdb0dde30e76609ef41"),
--   "name": "kurti",
--   "slug": "kurti",
--   "sku": "WOM-2026-00002",
--   "category_id": 1,
--   "description": "...",
--   "short_description": "...",
--   "price": 900.0,
--   "sale_price": 480.0,
--   "stock_quantity": 25,
--   "low_stock_threshold": 10,
--   "stock_status": "in_stock",            // "in_stock" | "low_stock" | "out_of_stock"
--   "status": "active",                   // "active" | "draft" | "archived"
--   "image_url": "assets/uploads/products/prod_30f054e50060c4d9_1793372122.webp",
--   "gallery_images": [
--     { "secure_url": "...", "public_id": null, "is_primary": 1 }
--   ],
--   "is_featured": 1,
--   "variants": [ { "size": "S", "stock": 10, "price_delta": 0 } ],
--   "rating": 5.0,
--   "review_count": 0,
--   "last_restocked_at": "2026-10-30 20:55:00",
--   "created_at": "2026-10-30 15:55:23",
--   "updated_at": "2026-10-30 20:55:00"
-- }
--
-- Collection: categories
-- Document Structure:
-- {
--   "_id": ObjectId("6ae4b2eb0dde30e76609ef4f"),
--   "id": 8,
--   "name": "kurta",
--   "slug": "/women",
--   "prefix": "KUR",
--   "description": "women kurta",
--   "parent_id": null,
--   "imageUrl": "assets/images/categories/cat_43f7a24eed3f2272_1793372907.png",
--   "cloudinary": null,
--   "isActive": 1,
--   "productsCount": 1,
--   "created_at": "2026-10-30 16:08:27",
--   "updated_at": "2026-10-30 16:08:27"
-- }
--
-- Collection: inventory_logs (Dedicated Stock Tracking)
-- Document Structure:
-- {
--   "_id": ObjectId("..."),
--   "product_id": "6ae4afdb0dde30e76609ef41",
--   "product_name": "kurti",
--   "sku": "WOM-2026-00002",
--   "change_type": "restock",             // "restock" | "sale" | "adjustment" | "damage" | "return"
--   "quantity_before": 5,
--   "quantity_change": 20,
--   "quantity_after": 25,
--   "threshold_snapshot": 10,
--   "status_snapshot": "in_stock",        // "in_stock" | "low_stock" | "out_of_stock"
--   "notes": "Restock received via Admin Portal",
--   "created_by": "MS. STUTI PATHAK",
--   "created_at": "2026-10-30 20:55:00"
-- }
-- ==============================================================================
-- Supabase Storage Bucket Setup for 'products'
-- Run this in Supabase SQL editor if using Supabase Storage
-- ==============================================================================
INSERT INTO storage.buckets (id, name, public)
VALUES ('products', 'products', true) ON CONFLICT (id) DO NOTHING;
DROP POLICY IF EXISTS "Public Access to Products Bucket" ON storage.objects;
CREATE POLICY "Public Access to Products Bucket" ON storage.objects FOR
SELECT USING (bucket_id = 'products');
DROP POLICY IF EXISTS "Admin Uploads to Products Bucket" ON storage.objects;
CREATE POLICY "Admin Uploads to Products Bucket" ON storage.objects FOR
INSERT WITH CHECK (bucket_id = 'products');