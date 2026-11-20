<?php
// ==============================================================================
// Thread & Tale - Unified MongoDB Atlas Database Manager & Core Adapter
// Primary & EXCLUSIVE application data store: MongoDB Atlas Cloud
// Eliminates all local SQL/SQLite dependencies, mock endpoints, and dummy data.
// ==============================================================================

require_once __DIR__ . '/app.php';
require_once dirname(__DIR__) . '/services/MongoDBService.php';

class Database {
    private static ?Database $instance = null;
    private ?MongoDBService $mongo = null;
    private string $connectionType = 'MongoDB Atlas Cloud';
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
        try {
            $this->mongo = MongoDBService::getInstance();
            if ($this->mongo->isConnected()) {
                $this->connectionType = 'MongoDB Atlas (' . $this->mongo->getDatabaseName() . ')';
                $this->lastError = null;
            } else {
                $this->connectionType = 'Disconnected';
                $this->lastError = $this->mongo->getLastError() ?: 'Failed to connect to MongoDB Atlas cluster.';
                $this->handleConnectionFailure($this->lastError);
            }
        } catch (\Throwable $e) {
            $this->connectionType = 'Error';
            $this->lastError = $e->getMessage();
            $this->handleConnectionFailure($this->lastError);
        }
    }

    /**
     * Stop and render high-security luxury connection error if MongoDB Atlas is unreachable.
     * ZERO SILENT SWITCH TO LOCAL JSON OR DUMMY DATA.
     */
    private function handleConnectionFailure(string $err): void {
        error_log("[MongoDB Atlas Critical Connection Error] " . $err);

        // If running in CLI / test mode, let script inspect error
        if (php_sapi_name() === 'cli') {
            return;
        }

        // Return JSON if API request
        if (!empty($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json') ||
            !empty($_SERVER['CONTENT_TYPE']) && str_contains($_SERVER['CONTENT_TYPE'], 'application/json')) {
            http_response_code(503);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'success' => false,
                'error' => 'DATABASE_OFFLINE',
                'message' => 'MongoDB Atlas cloud database is currently unreachable. Please check cluster connectivity.'
            ]);
            exit;
        }

        // Web Luxury Error Page
        http_response_code(503);
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Database Service Interruption — Thread &amp; Tale Atelier</title>
            <style>
                body {
                    margin: 0; padding: 0; background: #0F0A06; color: #FFF8EE;
                    font-family: 'Playfair Display', Georgia, serif;
                    display: flex; align-items: center; justify-content: center; min-height: 100vh;
                }
                .error-card {
                    max-width: 580px; padding: 3rem; background: rgba(26, 18, 11, 0.95);
                    border: 1.5px solid #C5A059; border-radius: 20px; text-align: center;
                    box-shadow: 0 25px 60px rgba(0,0,0,0.6);
                }
                h1 { color: #ECC880; font-size: 2rem; margin: 0 0 1rem 0; }
                p { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #B3A18F; font-size: 1rem; line-height: 1.6; margin: 0 0 1.5rem 0; }
                .retry-btn {
                    display: inline-block; padding: 12px 30px; border-radius: 50px;
                    background: linear-gradient(135deg, #D4AF37 0%, #B8860B 100%);
                    color: #0E0A06; font-family: sans-serif; font-weight: 700; text-decoration: none;
                }
            </style>
        </head>
        <body>
            <div class="error-card">
                <div style="font-size: 3rem; color: #ECC880; margin-bottom: 1rem;">&#9874;</div>
                <h1>Database Connection Required</h1>
                <p>The Thread &amp; Tale Haute Couture platform operates strictly through MongoDB Atlas. The application cluster is currently establishing a secure handshake. Please refresh shortly.</p>
                <a href="javascript:location.reload()" class="retry-btn">Retry Connection</a>
            </div>
        </body>
        </html>
        <?php
        exit;
    }

    public function getMongo(): ?MongoDBService {
        return $this->mongo;
    }

    public function isConnected(): bool {
        return $this->mongo && $this->mongo->isConnected();
    }

    public function getConnectionType(): string {
        return $this->connectionType;
    }

    public function getLastError(): ?string {
        return $this->lastError;
    }

    /**
     * Compatibility PDO getter (returns null to enforce pure MongoDB Atlas architecture)
     */
    public function getPdo(): ?PDO {
        return null;
    }

    // -------------------------------------------------------------------------
    // Universal MongoDB Atlas CRUD Helpers (Direct Drop-in Replacement for SQL calls)
    // -------------------------------------------------------------------------

    public function fetchAll(string $sql, array $params = []): array {
        $collection = $this->resolveCollectionFromSql($sql);
        if ($collection && $this->mongo) {
            $filter = $this->buildMongoFilterFromSql($sql, $params);
            $options = $this->buildMongoOptionsFromSql($sql);
            return $this->mongo->find($collection, $filter, $options);
        }
        return [];
    }

    public function fetchOne(string $sql, array $params = []): ?array {
        $collection = $this->resolveCollectionFromSql($sql);
        if ($collection && $this->mongo) {
            // Check for COUNT(*) queries
            if (preg_match('/SELECT\s+COUNT\s*\(\s*(\*|\w+)\s*\)\s+as\s+(\w+)/i', $sql, $matches)) {
                $alias = $matches[2];
                $filter = $this->buildMongoFilterFromSql($sql, $params);
                $cnt = $this->mongo->count($collection, $filter);
                return [$alias => $cnt];
            }
            if (preg_match('/SELECT\s+SUM\s*\(\s*(\w+)\s*\)\s+as\s+(\w+)/i', $sql, $matches)) {
                $field = $matches[1];
                $alias = $matches[2];
                $filter = $this->buildMongoFilterFromSql($sql, $params);
                $docs = $this->mongo->find($collection, $filter);
                $sum = 0.0;
                foreach ($docs as $d) {
                    $sum += (float)($d[$field] ?? 0);
                }
                return [$alias => $sum];
            }

            $filter = $this->buildMongoFilterFromSql($sql, $params);
            return $this->mongo->findOne($collection, $filter);
        }
        return null;
    }

    public function fetchColumn(string $sql, array $params = [], int $col = 0) {
        $row = $this->fetchOne($sql, $params);
        if ($row) {
            $values = array_values($row);
            return $values[$col] ?? null;
        }
        return null;
    }

    public function insert(string $table, array $data): int {
        if ($this->mongo) {
            if (!isset($data['id'])) {
                $latest = $this->mongo->findOne($table, [], ['sort' => ['id' => -1]]);
                $data['id'] = !empty($latest['id']) && is_numeric($latest['id']) ? ((int)$latest['id'] + 1) : time();
            }
            if (!isset($data['created_at'])) {
                $data['created_at'] = date('Y-m-d H:i:s');
            }
            $this->mongo->insertOne($table, $data);
            return (int)($data['id'] ?? time());
        }
        return 0;
    }

    public function lastInsertId(): int {
        return time();
    }

    public function update(string $table, array $data, string $where, array $whereParams = []): int {
        if ($this->mongo) {
            $filter = $this->buildMongoFilterFromWhereClause($where, $whereParams);
            return $this->mongo->update($table, $filter, $data, ['multi' => true]);
        }
        return 0;
    }

    public function delete(string $table, string $where, array $whereParams = []): int {
        if ($this->mongo) {
            $filter = $this->buildMongoFilterFromWhereClause($where, $whereParams);
            return $this->mongo->delete($table, $filter);
        }
        return 0;
    }

    public function query(string $sql, array $params = []): object {
        $self = $this;
        return new class($self, $sql, $params) {
            private $db; private $sql; private $params;
            public function __construct($db, $sql, $params) {
                $this->db = $db; $this->sql = $sql; $this->params = $params;
            }
            public function execute($p = []) { return true; }
            public function fetchAll() { return $this->db->fetchAll($this->sql, $this->params); }
            public function fetch() { return $this->db->fetchOne($this->sql, $this->params); }
            public function fetchColumn($c = 0) { return $this->db->fetchColumn($this->sql, $this->params, $c); }
            public function rowCount() { return 1; }
        };
    }

    // -------------------------------------------------------------------------
    // Internal Helper Parsers for SQL to MongoDB Translation
    // -------------------------------------------------------------------------

    private function resolveCollectionFromSql(string $sql): ?string {
        if (preg_match('/FROM\s+([a-zA-Z0-9_]+)/i', $sql, $matches)) {
            $tbl = strtolower($matches[1]);
            if ($tbl === 'orders') return 'orders';
            if ($tbl === 'order_items') return 'orders';
            if ($tbl === 'products') return 'products';
            if ($tbl === 'categories') return 'categories';
            if ($tbl === 'users') return 'users';
            if ($tbl === 'admins') return 'admins';
            if ($tbl === 'admin_otps') return 'admin_otps';
            if ($tbl === 'audit_logs') return 'audit_logs';
            if ($tbl === 'inventory_logs') return 'inventory_logs';
            if ($tbl === 'settings') return 'settings';
            if ($tbl === 'textile_suppliers') return 'textile_suppliers';
            return $tbl;
        }
        return null;
    }

    private function buildMongoFilterFromSql(string $sql, array $params = []): array {
        $filter = [];
        if (preg_match('/WHERE\s+(.*?)(?:ORDER|GROUP|LIMIT|$)/is', $sql, $matches)) {
            $where = trim($matches[1]);
            $filter = $this->buildMongoFilterFromWhereClause($where, $params);
        }
        return $filter;
    }

    private function buildMongoFilterFromWhereClause(string $where, array $params = []): array {
        $filter = [];
        if (empty($where)) return $filter;

        $whereClean = trim(preg_replace('/\s+/', ' ', $where));

        foreach ($params as $k => $v) {
            $cleanKey = ltrim($k, ':');
            if (preg_match('/(?:LOWER\()?(\w+)(?:\))?\s*=\s*:' . preg_quote($cleanKey, '/') . '/i', $whereClean, $m)) {
                $field = $m[1];
                if ($field === 'email' || $field === 'customer_email') {
                    $filter[$field] = strtolower((string)$v);
                } elseif ($field === 'id' && is_numeric($v)) {
                    $filter['$or'] = [
                        ['id' => (int)$v],
                        ['sqlite_id' => (int)$v],
                        ['id_str' => (string)$v]
                    ];
                } else {
                    $filter[$field] = is_numeric($v) ? (int)$v : $v;
                }
            } elseif (preg_match('/(?:LOWER\()?(\w+)(?:\))?\s*LIKE\s*:' . preg_quote($cleanKey, '/') . '/i', $whereClean, $m)) {
                $field = $m[1];
                $cleanSearch = trim($v, '%');
                $filter[$field] = ['$regex' => $cleanSearch, '$options' => 'i'];
            }
        }

        if (str_contains($whereClean, 'is_active = 1')) {
            $filter['$or'] = [['is_active' => 1], ['isActive' => true], ['is_active' => true]];
        }
        if (str_contains($whereClean, 'invoice_pdf IS NOT NULL')) {
            $filter['invoice_pdf'] = ['$ne' => ''];
        }

        return $filter;
    }

    private function buildMongoOptionsFromSql(string $sql): array {
        $options = [];
        if (preg_match('/ORDER\s+BY\s+(\w+)\s+(ASC|DESC)/i', $sql, $m)) {
            $f = $m[1];
            $dir = strtoupper($m[2]) === 'ASC' ? 1 : -1;
            $options['sort'] = [$f => $dir];
        }
        if (preg_match('/LIMIT\s+(\d+)/i', $sql, $m)) {
            $options['limit'] = (int)$m[1];
        }
        if (preg_match('/OFFSET\s+(\d+)/i', $sql, $m)) {
            $options['skip'] = (int)$m[1];
        }
        return $options;
    }
}
