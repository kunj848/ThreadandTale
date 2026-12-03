<?php
/**
 * Thread & Tale - Secondary MySQL Service (PDO)
 *
 * Fail-safe relational database client for `threadtale`.
 * MongoDB Atlas remains the primary database; MySQL connection or query errors
 * are recorded internally and NEVER throw into caller business logic.
 */

class MySQLService {
    private static ?MySQLService $instance = null;
    private ?PDO $pdo = null;
    private bool $isConnected = false;
    private bool $isEnabled = true;
    private ?string $lastError = null;
    private string $databaseName = 'threadtale';

    private function __construct() {
        $configPath = __DIR__ . '/../config/mysql.php';
        $config = file_exists($configPath) ? require $configPath : [];

        $this->isEnabled = (bool)($config['enabled'] ?? true);
        $this->databaseName = (string)($config['database'] ?? 'threadtale');

        if (!$this->isEnabled) {
            $this->lastError = 'MySQL sync disabled by configuration (MYSQL_SYNC_ENABLED=false).';
            return;
        }

        if (!extension_loaded('pdo_mysql')) {
            $this->lastError = 'PHP pdo_mysql extension is not loaded.';
            return;
        }

        $host = (string)($config['host'] ?? '127.0.0.1');
        $port = (int)($config['port'] ?? 3306);
        $charset = (string)($config['charset'] ?? 'utf8mb4');
        $username = (string)($config['username'] ?? 'root');
        $password = (string)($config['password'] ?? '');

        try {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $host,
                $port,
                $this->databaseName,
                $charset
            );
            $this->pdo = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 3,
            ]);
            $this->isConnected = true;
            $this->lastError = null;
        } catch (\Throwable $e) {
            $this->pdo = null;
            $this->isConnected = false;
            $this->lastError = $this->sanitizeErrorMessage($e->getMessage());
            error_log('[Thread&Tale][MySQLService] Connection failed (primary MongoDB unaffected): ' . $this->lastError);
        }
    }

    public static function getInstance(): MySQLService {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function resetInstance(): void {
        self::$instance = null;
    }

    public function isConnected(): bool {
        return $this->isConnected && $this->pdo !== null;
    }

    public function isEnabled(): bool {
        return $this->isEnabled;
    }

    public function getLastError(): ?string {
        return $this->lastError;
    }

    public function getDatabaseName(): string {
        return $this->databaseName;
    }

    public function getPdo(): ?PDO {
        return $this->pdo;
    }

    public function ping(): array {
        if (!$this->isConnected()) {
            return [
                'connected' => false,
                'enabled' => $this->isEnabled,
                'database' => $this->databaseName,
                'latency_ms' => null,
                'server_version' => null,
                'error' => $this->lastError,
            ];
        }

        $start = microtime(true);
        try {
            $stmt = $this->pdo->query('SELECT VERSION() AS ver');
            $row = $stmt ? $stmt->fetch() : null;
            $latency = round((microtime(true) - $start) * 1000, 2);
            return [
                'connected' => true,
                'enabled' => $this->isEnabled,
                'database' => $this->databaseName,
                'latency_ms' => $latency,
                'server_version' => $row['ver'] ?? null,
                'error' => null,
            ];
        } catch (\Throwable $e) {
            $this->lastError = $this->sanitizeErrorMessage($e->getMessage());
            return [
                'connected' => false,
                'enabled' => $this->isEnabled,
                'database' => $this->databaseName,
                'latency_ms' => null,
                'server_version' => null,
                'error' => $this->lastError,
            ];
        }
    }

    public function execute(string $sql, array $params = []): int {
        if (!$this->isConnected()) {
            return 0;
        }
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->rowCount();
        } catch (\Throwable $e) {
            $this->lastError = $this->sanitizeErrorMessage($e->getMessage());
            error_log('[Thread&Tale][MySQLService] Execute failed: ' . $this->lastError);
            return 0;
        }
    }

    public function fetchAll(string $sql, array $params = []): array {
        if (!$this->isConnected()) {
            return [];
        }
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {
            $this->lastError = $this->sanitizeErrorMessage($e->getMessage());
            error_log('[Thread&Tale][MySQLService] fetchAll failed: ' . $this->lastError);
            return [];
        }
    }

    public function fetchOne(string $sql, array $params = []): ?array {
        if (!$this->isConnected()) {
            return null;
        }
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch();
            return $row === false ? null : $row;
        } catch (\Throwable $e) {
            $this->lastError = $this->sanitizeErrorMessage($e->getMessage());
            error_log('[Thread&Tale][MySQLService] fetchOne failed: ' . $this->lastError);
            return null;
        }
    }

    public function upsert(string $table, array $data, array $immutableColumns = []): bool {
        if (!$this->isConnected() || empty($data)) {
            return false;
        }
        if (!preg_match('/^[a-z0-9_]+$/', $table)) {
            $this->lastError = 'Invalid MySQL table identifier.';
            return false;
        }

        $columns = [];
        $placeholders = [];
        $values = [];
        $updates = [];

        foreach ($data as $col => $val) {
            if (!preg_match('/^[a-z0-9_]+$/', (string)$col)) {
                continue;
            }
            $columns[] = "`{$col}`";
            $placeholders[] = '?';
            $values[] = $val;
            if (!in_array($col, $immutableColumns, true)) {
                $updates[] = "`{$col}` = VALUES(`{$col}`)";
            }
        }

        if (empty($columns)) {
            return false;
        }

        $updateSql = !empty($updates)
            ? implode(', ', $updates)
            : "`{$columns[0]}` = `{$columns[0]}`";
        // Fix edge case if updates is empty so no double-backtick occurs:
        if (empty($updates)) {
            $firstCol = trim($columns[0], '`');
            $updateSql = "`{$firstCol}` = `{$firstCol}`";
        }

        $sql = sprintf(
            'INSERT INTO `%s` (%s) VALUES (%s) ON DUPLICATE KEY UPDATE %s',
            $table,
            implode(', ', $columns),
            implode(', ', $placeholders),
            $updateSql
        );

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($values);
            $this->lastError = null;
            return true;
        } catch (\Throwable $e) {
            $this->lastError = $this->sanitizeErrorMessage($e->getMessage());
            error_log("[Thread&Tale][MySQLService] Upsert into {$table} failed: " . $this->lastError);
            return false;
        }
    }

    public function deleteWhere(string $table, string $whereSql, array $params = []): int {
        if (!$this->isConnected() || !preg_match('/^[a-z0-9_]+$/', $table)) {
            return 0;
        }
        try {
            $stmt = $this->pdo->prepare("DELETE FROM `{$table}` WHERE {$whereSql}");
            $stmt->execute($params);
            return $stmt->rowCount();
        } catch (\Throwable $e) {
            $this->lastError = $this->sanitizeErrorMessage($e->getMessage());
            error_log("[Thread&Tale][MySQLService] Delete from {$table} failed: " . $this->lastError);
            return 0;
        }
    }

    public function getTableCount(string $table): ?int {
        if (!$this->isConnected() || !preg_match('/^[a-z0-9_]+$/', $table)) {
            return null;
        }
        try {
            $row = $this->fetchOne("SELECT COUNT(*) AS cnt FROM `{$table}`");
            return $row !== null ? (int)$row['cnt'] : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function sanitizeErrorMessage(string $message): string {
        // Strip potential credential fragments in DSN/connection strings
        return preg_replace('/(password|pwd|secret)=[^\s;]+/i', '$1=[REDACTED]', $message) ?? $message;
    }
}
