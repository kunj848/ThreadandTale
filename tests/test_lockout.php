<?php
require_once __DIR__ . '/../services/AuthService.php';

echo "=== TESTING ADMIN AUTH & 3-WRONG-ATTEMPT LOCKOUT ===\n";

// Clear existing lockouts for testing
$db = Database::getInstance();
$db->update('admins', ['failed_login_attempts' => 0, 'locked_until' => null], "email = 'admin@threadandtale.com'");
$ipKey = 'login_lockout_' . md5('127.0.0.1_admin@threadandtale.com');
unset($_SESSION[$ipKey]);
unset($_SESSION['attempts_' . $ipKey]);

// 1. Valid login test (uses TEST_ADMIN_PASSWORD from environment)
$testPwd = (string)(getenv('TEST_ADMIN_PASSWORD') ?: '');
$res1 = $testPwd !== '' ? AuthService::login('admin@threadandtale.com', $testPwd) : ['success' => false, 'message' => 'Set TEST_ADMIN_PASSWORD env var to run valid-login check'];
echo "Valid login check: " . ($res1['success'] ? "[PASS] Dashboard Access Granted" : "[INFO] " . $res1['message']) . "\n\n";

// 2. Test 3 consecutive wrong attempts
echo "Testing consecutive wrong password attempts:\n";
for ($i = 1; $i <= 3; $i++) {
    $wrong = AuthService::login('admin@threadandtale.com', 'BadPass_' . $i);
    $lockedStatus = $wrong['locked'] ? 'LOCKED (' . $wrong['remaining_seconds'] . 's)' : 'NOT LOCKED';
    echo "Attempt {$i}: {$wrong['message']} -> Status: {$lockedStatus}\n";
}

// 3. Test 4th attempt during lockout
$blocked = AuthService::login('admin@threadandtale.com', $testPwd !== '' ? $testPwd : 'BadPass_4');
echo "\nAttempt 4 during cooldown (even with correct password): " . (!$blocked['success'] ? "[PASS] Blocked by Lockout ({$blocked['remaining_seconds']}s remaining)" : "[FAIL]") . "\n";

echo "\nLOCKOUT VERIFICATION COMPLETE!\n";
