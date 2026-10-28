<?php
// ==============================================================================
// Thread & Tale - Live REST API & MongoDB Atlas Activity Monitor
// Usage: php tests/monitor_api.php
// ==============================================================================

$logFile = dirname(__DIR__) . '/logs/api.log';

echo "\n====================================================================\n";
echo "   📡 THREAD & TALE — LIVE REST API & MONGODB ATLAS MONITOR\n";
echo "====================================================================\n";
echo "   Listening for incoming API requests in real time...\n";
echo "   Endpoint: POST /api/v1/auth/login.php\n";
echo "   Database: MongoDB Atlas (threadandteals)\n";
echo "   Press Ctrl+C to stop monitoring.\n";
echo "====================================================================\n\n";

if (!file_exists($logFile)) {
    @file_put_contents($logFile, "");
}

$lastPos = filesize($logFile);

// Print recent entries
$recent = file($logFile);
if (!empty($recent)) {
    echo "--- RECENT ACTIVITY ---\n";
    foreach (array_slice($recent, -5) as $line) {
        echo "   ⚡ " . trim($line) . "\n";
    }
    echo "-----------------------\n\n";
}

echo "🔴 LIVE STREAM ACTIVE:\n";

while (true) {
    clearstatcache(false, $logFile);
    $currentSize = filesize($logFile);
    if ($currentSize > $lastPos) {
        $fp = fopen($logFile, 'r');
        fseek($fp, $lastPos);
        while ($line = fgets($fp)) {
            echo "   🔥 " . trim($line) . "\n";
        }
        $lastPos = ftell($fp);
        fclose($fp);
    }
    usleep(500000); // 0.5s poll
}
