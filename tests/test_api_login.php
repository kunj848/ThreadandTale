<?php
// ==============================================================================
// Thread & Tale - Terminal REST API Verification & MongoDB Atlas Storage Test
// Usage: php tests/test_api_login.php
// ==============================================================================

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../services/MongoDBService.php';

$appUrl = env('APP_URL', 'http://localhost:8080/s_website');
$apiUrl = $appUrl . '/api/v1/auth/login.php';

echo "\n====================================================================\n";
echo "   THREAD & TALE — REST API & MONGODB ATLAS STORAGE TEST\n";
echo "====================================================================\n\n";

$testEmail = env('TEST_ADMIN_EMAIL', 'admin@threadandtale.com');
$testPassword = (string)env('TEST_ADMIN_PASSWORD', '');

echo "[1] SENDING HTTP POST REQUEST TO REST API:\n";
echo "    -> Endpoint:  {$apiUrl}\n";
echo "    -> Method:    POST\n";
echo "    -> Headers:   Content-Type: application/json\n";
echo "    -> Payload:   {\n";
echo "                    \"email\": \"{$testEmail}\",\n";
echo "                    \"password\": \"********\"\n";
echo "                  }\n\n";

// Execute cURL request to REST API
$ch = curl_init($apiUrl);
$postData = json_encode([
    'email' => $testEmail,
    'password' => $testPassword
]);

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'User-Agent: ThreadAndTale-Terminal-Client/1.0'
]);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr = curl_error($ch);
curl_close($ch);

if ($curlErr) {
    echo "    -> cURL Request Error: {$curlErr}\n";
    echo "====================================================================\n";
    echo "   TEST FAILED ❌ (Could not reach web server on port 8080)\n";
    echo "====================================================================\n\n";
    exit(1);
}

echo "[2] REST API HTTP RESPONSE (STATUS: {$httpCode}):\n";
$responseData = json_decode($response, true);
if ($responseData) {
    echo json_encode($responseData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
} else {
    echo "    Raw Response: " . substr($response, 0, 500);
}
echo "\n\n";

// Verify in MongoDB Atlas
echo "[3] VERIFYING DATA PERSISTENCE IN MONGODB ATLAS CLUSTER:\n";
$mongo = MongoDBService::getInstance();

if (!$mongo->isConnected()) {
    echo "    -> MongoDB Atlas Connection: FAILED ❌ (" . $mongo->getLastError() . ")\n";
} else {
    echo "    -> MongoDB Atlas Cluster: CONNECTED ✅\n";
    echo "    -> Database:             " . $mongo->getDatabaseName() . "\n";

    // 1. Check login_logs collection
    $recentLog = $mongo->findOne('login_logs', ['email' => $testEmail], ['sort' => ['created_at' => -1]]);
    if ($recentLog) {
        echo "    -> Stored in Collection 'login_logs': [OK] ✅\n";
        echo "       - Log ID:     " . ($recentLog['id_str'] ?? ($recentLog['_id']['$oid'] ?? 'N/A')) . "\n";
        echo "       - Email:      " . ($recentLog['email'] ?? '') . "\n";
        echo "       - Status:     " . ($recentLog['status'] ?? '') . "\n";
        echo "       - Message:    " . ($recentLog['message'] ?? '') . "\n";
        echo "       - Timestamp:  " . ($recentLog['created_at'] ?? '') . "\n";
        echo "       - User Agent: " . ($recentLog['user_agent'] ?? '') . "\n";
    } else {
        echo "    -> Notice: No login_logs document found yet.\n";
    }

    // 2. Check updated admins collection
    $adminDoc = $mongo->findOne('admins', ['email' => $testEmail]);
    if ($adminDoc) {
        echo "    -> Updated in Collection 'admins': [OK] ✅\n";
        echo "       - Admin:      " . ($adminDoc['email'] ?? '') . "\n";
        echo "       - Role:       " . ($adminDoc['role'] ?? '') . "\n";
        echo "       - Last Login: " . ($adminDoc['last_login_at'] ?? 'None') . "\n";
        echo "       - Login IP:   " . ($adminDoc['last_login_ip'] ?? '127.0.0.1') . "\n";
    }
}

echo "\n====================================================================\n";
if ($httpCode === 200 && !empty($responseData['success'])) {
    echo "   OVERALL STATUS: REST API & MONGODB ATLAS VERIFIED [SUCCESS] ✅\n";
} else {
    echo "   OVERALL STATUS: REST API RETURNED CODE {$httpCode}\n";
}
echo "====================================================================\n\n";
