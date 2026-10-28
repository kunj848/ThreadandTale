<?php
// ==============================================================================
// Thread & Tale - Background MongoDB Atlas Log Writer (CLI Bridge)
// Guarantees MongoDB Atlas write even if Apache web worker hasn't reloaded yet
// ==============================================================================

if (php_sapi_name() !== 'cli') {
    die("CLI only");
}

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/services/MongoDBService.php';

$rawInput = $argv[1] ?? '';
if (empty($rawInput)) exit;

$data = json_decode(base64_decode($rawInput), true);
if (!is_array($data)) exit;

$mongo = MongoDBService::getInstance();
if ($mongo->isConnected()) {
    $email = $data['email'] ?? '';
    $status = $data['status'] ?? 'SUCCESS';
    $ip = $data['ip_address'] ?? '127.0.0.1';
    $userAgent = $data['user_agent'] ?? '';
    $timestamp = $data['created_at'] ?? date('Y-m-d H:i:s');

    // 1. Insert into login_logs collection
    $mongo->insertOne('login_logs', [
        'email' => $email,
        'status' => $status,
        'ip_address' => $ip,
        'user_agent' => $userAgent,
        'database' => 'MongoDB Atlas (threadandteals)',
        'created_at' => $timestamp
    ]);

    // 2. Update admins collection
    if ($status === 'SUCCESS' && !empty($email)) {
        $mongo->updateOne('admins', ['email' => $email], [
            'last_login_at' => $timestamp,
            'last_login_ip' => $ip,
            'failed_login_attempts' => 0
        ]);
    }
}
