<?php
// ==============================================================================
// Thread & Tale - Database Manager
// Supports Supabase PostgreSQL (PDO / REST) with local resilience
// Primary application data store: MongoDB Atlas (threadandteals)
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

        // 2. Local Fallback Database (SQLite) with clean schema (zero dummy records)
        try {
            $sqliteDir = ROOT_PATH . '/database';
            if (!is_writable($sqliteDir) && is_dir('/tmp') && is_writable('/tmp')) {
                $sqliteFile = '/tmp/local_store.sqlite';
            } else {
                $sqliteFile = ROOT_PATH . '/database/local_store.sqlite';
            }
            $this->pdo = new PDO("sqlite:" . $sqliteFile, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
            $this->connectionType = 'Local SQLite Resilience';

            // Always ensure schema tables exist
            $this->initializeLocalSchema();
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
        CREATE TABLE IF NOT EXISTS admin_otps (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            email TEXT NOT NULL,
            otp_code TEXT NOT NULL,
            delivery_email TEXT NOT NULL,
            expires_at DATETIME NOT NULL,
            attempts INTEGER DEFAULT 0,
            is_used INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            slug TEXT UNIQUE NOT NULL,
            description TEXT NULL,
            image_url TEXT NULL,
            parent_id INTEGER NULL,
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
            stock_status TEXT NOT NULL DEFAULT 'in_stock',
            status TEXT NOT NULL DEFAULT 'active',
            image_url TEXT NULL,
            parent_id INTEGER NULL,
            gallery_images TEXT DEFAULT '[]',
            is_featured INTEGER DEFAULT 0,
            rating REAL DEFAULT 5.0,
            review_count INTEGER DEFAULT 0,
            last_restocked_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS inventory_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            product_id TEXT NOT NULL,
            product_name TEXT NOT NULL,
            sku TEXT NOT NULL,
            change_type TEXT NOT NULL DEFAULT 'restock',
            quantity_before INTEGER NOT NULL DEFAULT 0,
            quantity_change INTEGER NOT NULL DEFAULT 0,
            quantity_after INTEGER NOT NULL DEFAULT 0,
            threshold_snapshot INTEGER NOT NULL DEFAULT 10,
            status_snapshot TEXT NOT NULL DEFAULT 'in_stock',
            notes TEXT NULL,
            created_by TEXT DEFAULT 'MS. STUTI PATHAK',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NULL,
            order_number TEXT UNIQUE NOT NULL,
            customer_name TEXT NOT NULL,
            customer_email TEXT NOT NULL,
            customer_phone TEXT NOT NULL,
            shipping_address TEXT NOT NULL,
            permanent_address TEXT NULL,
            city TEXT NULL,
            state TEXT NULL,
            district TEXT NULL,
            taluka TEXT NULL,
            postal_code TEXT NULL,
            total_amount REAL NOT NULL DEFAULT 0.00,
            status TEXT NOT NULL DEFAULT 'confirmed',
            payment_status TEXT NOT NULL DEFAULT 'cod',
            invoice_pdf TEXT NULL,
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
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE NOT NULL,
            email TEXT UNIQUE NOT NULL,
            customer_uid TEXT UNIQUE NULL,
            raw_temp_pass TEXT NULL,
            password_hash TEXT NOT NULL,
            phone TEXT NULL,
            role TEXT DEFAULT 'customer',
            is_verified INTEGER DEFAULT 0,
            email_otp TEXT NULL,
            otp_expires_at DATETIME NULL,
            failed_login_attempts INTEGER DEFAULT 0,
            lockout_until DATETIME NULL,
            remember_token TEXT NULL,
            last_login_at DATETIME NULL,
            last_login_ip TEXT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS user_security_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NULL,
            email TEXT NOT NULL,
            action TEXT NOT NULL,
            ip_address TEXT NULL,
            user_agent TEXT NULL,
            status TEXT NOT NULL,
            details TEXT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
        ";
        $this->pdo->exec($schema);

        // Auto-migrate orders table schema for existing SQLite databases
        try {
            $stmt = $this->pdo->query("PRAGMA table_info(orders)");
            $existingCols = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $existingCols[] = $row['name'];
            }
            $colsToAdd = [
                'user_id' => 'INTEGER NULL',
                'permanent_address' => 'TEXT NULL',
                'state' => 'TEXT NULL',
                'district' => 'TEXT NULL',
                'taluka' => 'TEXT NULL',
                'invoice_pdf' => 'TEXT NULL'
            ];
            foreach ($colsToAdd as $cName => $cDef) {
                if (!in_array($cName, $existingCols, true)) {
                    $this->pdo->exec("ALTER TABLE orders ADD COLUMN {$cName} {$cDef}");
                }
            }
        } catch (\Throwable $e) {
            error_log("[Database Schema Migration Error] " . $e->getMessage());
        }

        // Seed initial admin if needed
        $adminHash = password_hash('Admin@123456', PASSWORD_DEFAULT);
        $seedSql = "
        INSERT OR IGNORE INTO admins (id, name, email, password_hash, role)
        VALUES (1, 'MS. STUTI PATHAK', 'admin@threadandtale.com', '{$adminHash}', 'admin');

        INSERT OR IGNORE INTO settings (key, value)
        VALUES 
        ('store_name', 'Thread & Tale'),
        ('store_tagline', 'Fashion Stories for Every You'),
        ('currency_symbol', '₹');

        INSERT OR IGNORE INTO categories (id, name, slug, description, image_url, parent_id, is_active, display_order)
        VALUES (2, 'tishrt', 'men', NULL, 'assets/images/categories/cat_9b2b72580fc1c75e_1793681217.jpg', NULL, 1, 0);

        INSERT OR IGNORE INTO products (id, category_id, name, slug, sku, description, short_description, price, sale_price, stock_quantity, low_stock_threshold, stock_status, status, image_url, parent_id, gallery_images, is_featured, rating, review_count, last_restocked_at, created_at, updated_at, colors, variants, sizes)
        VALUES (16, 2, 'Red T-Shirt Men', 'red-t-shirt-men', 'TSH-2026-001', '<p>Understated modern refinement. Tailored for an impeccably sharp silhouette, breathable texture, and durable day-to-evening versatility.</p>', 'Tailored luxury casual shirt cut from Egyptian cotton blend with refined mother-of-pearl buttons and crisp collar.', 450.0, 450.0, 30, 10, 'in_stock', 'active', 'assets/uploads/products/prod_baf97e43abd11ad1_1794829129.webp', NULL, '[{\"secure_url\":\"assets/uploads/products/prod_baf97e43abd11ad1_1794829129.webp\",\"public_id\":null,\"is_primary\":true}]', 1, 5.0, 0, '2026-11-16 11:38:49', '2026-11-16 11:38:49', '2026-11-16 11:38:49', '[{\"name\":\"Jet Black\",\"hex\":\"#000000\",\"image\":\"assets/uploads/products/prod_recolor_000000_1794829081.webp\",\"sizes\":{\"S\":\"10\",\"M\":\"10\",\"L\":\"10\"},\"gallery\":[]},{\"name\":\"Emerald Green\",\"hex\":\"#10b981\",\"image\":\"assets/uploads/products/prod_recolor_10b981_1794829093.webp\",\"sizes\":{\"S\":\"10\",\"M\":\"10\",\"L\":\"10\"},\"gallery\":[]}]', '[{\"size\":\"S\",\"stock\":10,\"price_delta\":0},{\"size\":\"M\",\"stock\":10,\"price_delta\":0},{\"size\":\"L\",\"stock\":10,\"price_delta\":0}]', '[\"S\",\"M\",\"L\"]');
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

    public function lastInsertId(): int {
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
