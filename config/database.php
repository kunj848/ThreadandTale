<?php
// ==============================================================================
// Thread & Tale - Dual-Resilient Database Manager
// Supports Supabase PostgreSQL (PDO / REST) with automatic fallback
// ==============================================================================

require_once __DIR__ . '/app.php';

class Database {
    private static ?Database $instance = null;
    private ?PDO $pdo = null;
    private string $connectionType = 'none';
    private ?string $lastError = null;

    private function __construct() {
        $this->connect();
    }

    public static function getInstance(): Database {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    private function connect(): void {
        $driver = env('DB_CONNECTION', 'pgsql');
        $host = env('DB_HOST', '');
        $port = env('DB_PORT', '5432');
        $database = env('DB_NAME', 'postgres');
        $username = env('DB_USER', '');
        $password = env('DB_PASSWORD', '');

        // 1. Try Supabase PostgreSQL via PDO if password and username are configured
        if (!empty($host) && !empty($username) && !empty($password)) {
            try {
                $dsn = "pgsql:host={$host};port={$port};dbname={$database};sslmode=require";
                $options = [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_TIMEOUT => 5
                ];
                $this->pdo = new PDO($dsn, $username, $password, $options);
                $this->connectionType = 'Supabase PostgreSQL (PDO)';
                return;
            } catch (PDOException $e) {
                error_log("Supabase PDO Connection Failed: " . $e->getMessage());
                $this->lastError = $e->getMessage();
            }
        }

        // 2. Local Fallback Database (SQLite) for immediate testability and zero downtime
        try {
            $sqliteFile = ROOT_PATH . '/database/local_store.sqlite';
            $isNew = !file_exists($sqliteFile);
            $this->pdo = new PDO("sqlite:" . $sqliteFile, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
            $this->connectionType = 'Local SQLite (Ready for Supabase Sync)';

            if ($isNew) {
                $this->initializeLocalSchema();
            }
        } catch (PDOException $e) {
            error_log("Local Database Connection Failed: " . $e->getMessage());
            $this->lastError = $e->getMessage();
        }
    }

    private function initializeLocalSchema(): void {
        if (!$this->pdo) return;
        $schema = "
        CREATE TABLE IF NOT EXISTS admins (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT UNIQUE NOT NULL,
            password_hash TEXT NOT NULL,
            role TEXT DEFAULT 'admin',
            failed_login_attempts INTEGER DEFAULT 0,
            locked_until DATETIME NULL,
            last_login_at DATETIME NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            slug TEXT UNIQUE NOT NULL,
            description TEXT NULL,
            image_url TEXT NULL,
            is_active INTEGER DEFAULT 1,
            display_order INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            category_id INTEGER,
            name TEXT NOT NULL,
            slug TEXT UNIQUE NOT NULL,
            sku TEXT UNIQUE NOT NULL,
            description TEXT NULL,
            short_description TEXT NULL,
            price REAL NOT NULL DEFAULT 0.00,
            sale_price REAL NULL,
            stock_quantity INTEGER NOT NULL DEFAULT 0,
            low_stock_threshold INTEGER NOT NULL DEFAULT 10,
            status TEXT NOT NULL DEFAULT 'active',
            image_url TEXT NULL,
            gallery_images TEXT DEFAULT '[]',
            is_featured INTEGER DEFAULT 0,
            rating REAL DEFAULT 5.0,
            review_count INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_number TEXT UNIQUE NOT NULL,
            customer_name TEXT NOT NULL,
            customer_email TEXT NOT NULL,
            customer_phone TEXT NOT NULL,
            shipping_address TEXT NOT NULL,
            city TEXT NULL,
            postal_code TEXT NULL,
            total_amount REAL NOT NULL DEFAULT 0.00,
            status TEXT NOT NULL DEFAULT 'pending',
            payment_status TEXT NOT NULL DEFAULT 'paid',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS order_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_id INTEGER,
            product_id INTEGER,
            product_name TEXT NOT NULL,
            unit_price REAL NOT NULL,
            quantity INTEGER NOT NULL DEFAULT 1,
            total_price REAL NOT NULL
        );
        CREATE TABLE IF NOT EXISTS settings (
            key TEXT PRIMARY KEY,
            value TEXT NULL,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
        ";
        $this->pdo->exec($schema);

        // Seed initial data (Default password: Admin@123456)
        $adminHash = password_hash('Admin@123456', PASSWORD_DEFAULT);
        $seedSql = "
        INSERT OR IGNORE INTO admins (id, name, email, password_hash, role)
        VALUES (1, 'Admin Administrator', 'admin@threadandtale.com', '{$adminHash}', 'admin');

        INSERT OR IGNORE INTO categories (id, name, slug, description, image_url, is_active, display_order)
        VALUES 
        (1, 'Women Collection', 'women', 'Exquisite Indian couture, embroidered Anarkali kurtis, designer sarees, and modern ethnic silhouettes.', 'assets/images/women_col.jpg', 1, 1),
        (2, 'Men Collection', 'men', 'Refined casual shirts, tailored jackets, timeless kurtas, and luxury menswear.', 'assets/images/men_col.jpg', 1, 2),
        (3, 'Accessories Collection', 'accessories', 'Handcrafted leather bags, gold-accented timepieces, and artisan statement jewelry.', 'assets/images/accessories_col.jpg', 1, 3);

        INSERT OR IGNORE INTO products (id, category_id, name, slug, sku, description, short_description, price, sale_price, stock_quantity, low_stock_threshold, status, image_url, is_featured, rating, review_count)
        VALUES
        (1, 1, 'Embroidered Anarkali Kurti', 'embroidered-anarkali-kurti', 'WK-001', 'Indulge in royal sophistication with our hand-embroidered Anarkali Kurti. Meticulously handcrafted from premium rich georgette silk with shimmering antique zari embroidery across the neckline, sleeves, and flared hemline.', 'Royal maroon georgette kurti with intricate gold zari embroidery and matching dupatta.', 1499.00, 2499.00, 25, 10, 'active', 'assets/images/kurti.jpg', 1, 5.0, 24),
        (2, 2, 'Men''s Casual Shirt', 'mens-casual-shirt', 'MS-014', 'Crafted from the finest breathable Egyptian cotton blend with a tailored luxury fit. Features mother-of-pearl buttons and a structured semi-spread collar.', 'Tailored luxury brown casual shirt with fine cotton blend and premium button finish.', 1299.00, 1899.00, 8, 10, 'active', 'assets/images/shirt.jpg', 1, 4.8, 18),
        (3, 3, 'Luxury Hand Bag', 'luxury-hand-bag', 'HB-003', 'An epitome of elegance. This structured handbag is sculpted from supple full-grain Italian leather in warm cream, appointed with bespoke 24k gold-plated turn-lock hardware.', 'Structured Italian leather handbag with gold turn-lock hardware and suede interior.', 2499.00, 3999.00, 15, 10, 'active', 'assets/images/bag.jpg', 1, 4.9, 32),
        (4, 3, 'Elegant Watch for Women', 'elegant-watch-for-women', 'WW-011', 'A timeless jewellery timepiece featuring a mother-of-pearl dial with diamond-cut hour markers, encased in brushed champagne gold stainless steel.', 'Champagne gold stainless steel timepiece with mother-of-pearl dial.', 1899.00, 2999.00, 6, 10, 'active', 'assets/images/watch.jpg', 1, 4.9, 39),
        (5, 2, 'Men''s Denim Jacket', 'mens-denim-jacket', 'MJ-021', 'Modern urban luxury denim jacket with bespoke brass buttons and a comfortable regular fit. Stone-washed for supreme softness and vintage appeal.', 'Classic stone-washed denim jacket with custom brass finish.', 1999.00, 2799.00, 32, 10, 'active', 'assets/images/shirt_2.jpg', 0, 4.7, 15),
        (6, 1, 'Chanderi Silk Saree', 'chanderi-silk-saree', 'WS-009', 'Handwoven pure Chanderi silk saree with rich golden border and intricate pallu work. Lightweight yet regal, suitable for grand celebrations.', 'Pure handwoven Chanderi silk saree with traditional gold border.', 3499.00, 4999.00, 12, 10, 'active', 'assets/images/kurti_2.jpg', 1, 5.0, 41);

        INSERT OR IGNORE INTO settings (key, value)
        VALUES 
        ('store_name', 'Thread & Tale'),
        ('store_tagline', 'Fashion Stories for Every You'),
        ('currency_symbol', '₹');
        ";
        $this->pdo->exec($seedSql);
    }

    public function getPdo(): ?PDO {
        return $this->pdo;
    }

    public function getConnectionType(): string {
        return $this->connectionType;
    }

    public function getLastError(): ?string {
        return $this->lastError;
    }

    public function query(string $sql, array $params = []): PDOStatement {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function fetchAll(string $sql, array $params = []): array {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }

    public function fetchOne(string $sql, array $params = []): ?array {
        $stmt = $this->query($sql, $params);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    public function fetchColumn(string $sql, array $params = [], int $col = 0) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchColumn($col);
    }

    public function insert(string $table, array $data): int {
        $columns = array_keys($data);
        $placeholders = array_map(fn($col) => ':' . $col, $columns);
        $sql = "INSERT INTO {$table} (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $this->query($sql, $data);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(string $table, array $data, string $where, array $whereParams = []): int {
        $fields = [];
        $params = [];
        foreach ($data as $key => $val) {
            $fields[] = "{$key} = :upd_{$key}";
            $params["upd_{$key}"] = $val;
        }
        $params = array_merge($params, $whereParams);
        $sql = "UPDATE {$table} SET " . implode(', ', $fields) . " WHERE {$where}";
        $stmt = $this->query($sql, $params);
        return $stmt->rowCount();
    }

    public function delete(string $table, string $where, array $whereParams = []): int {
        $sql = "DELETE FROM {$table} WHERE {$where}";
        $stmt = $this->query($sql, $whereParams);
        return $stmt->rowCount();
    }
}
