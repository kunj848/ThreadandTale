<?php
// ==============================================================================
// Thread & Tale - Database Migration: Admin OTP Table & Gmail Account Seeding
// ==============================================================================

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/services/MongoDBService.php';

$db = Database::getInstance();

// 1. Create SQLite admin_otps table
$db->getPdo()->exec("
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
");
echo "[OK] SQLite table 'admin_otps' ensured.\n";

// 2. Ensure threadtale280@gmail.com exists in SQLite admins
$exists = $db->fetchOne("SELECT id FROM admins WHERE LOWER(email) = 'threadtale280@gmail.com'");
$hash = password_hash('Admin@123456', PASSWORD_DEFAULT);

if (!$exists) {
    $stmt = $db->getPdo()->prepare("INSERT INTO admins (name, email, password_hash, role) VALUES (:name, :email, :hash, :role)");
    $stmt->execute([
        'name' => 'Thread & Tale Admin',
        'email' => 'threadtale280@gmail.com',
        'hash' => $hash,
        'role' => 'admin'
    ]);
    echo "[OK] Registered threadtale280@gmail.com into SQLite admins.\n";
} else {
    echo "[INFO] threadtale280@gmail.com already exists in SQLite admins.\n";
}

// 3. Ensure threadtale280@gmail.com exists in MongoDB Atlas if connected
$mongo = MongoDBService::getInstance();
if ($mongo->isConnected()) {
    $mongoAdmin = $mongo->findOne('admins', ['email' => 'threadtale280@gmail.com']);
    if (!$mongoAdmin) {
        $mongo->insertOne('admins', [
            'id' => 2,
            'name' => 'Thread & Tale Admin',
            'email' => 'threadtale280@gmail.com',
            'password_hash' => $hash,
            'role' => 'admin',
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        echo "[OK] Registered threadtale280@gmail.com into MongoDB Atlas admins collection.\n";
    } else {
        echo "[INFO] threadtale280@gmail.com already exists in MongoDB Atlas.\n";
    }
} else {
    echo "[INFO] MongoDB Atlas not connected via direct extension in this environment.\n";
}
