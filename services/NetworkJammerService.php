<?php
// ==============================================================================
// Thread & Tale - Enterprise Physical Network Jammer Service
// Controls automatic Wi-Fi disconnection and 30-second auto-reconnection
// ==============================================================================

class NetworkJammerService {
    public const DEFAULT_DURATION = 30; // 30 seconds

    /**
     * Engage physical network jammer asynchronously
     * Disconnects Wi-Fi & LAN Ethernet Cable immediately, waits $duration seconds, then reconnects
     */
    public static function engage(int $duration = self::DEFAULT_DURATION): array {
        if ($duration <= 0) {
            $duration = self::DEFAULT_DURATION;
        }

        $scriptPath = __DIR__ . DIRECTORY_SEPARATOR . 'jammer_daemon.ps1';
        if (!file_exists($scriptPath)) {
            return [
                'success' => false,
                'message' => 'Jammer daemon script not found.'
            ];
        }

        // On Windows, dispatch hidden PowerShell background process
        if (PHP_OS_FAMILY === 'Windows') {
            $cmd = sprintf(
                'powershell.exe -ExecutionPolicy Bypass -WindowStyle Hidden -File "%s" %d',
                $scriptPath,
                $duration
            );
            
            // Launch asynchronously so HTTP response is returned immediately
            pclose(popen("start /B " . $cmd, "r"));

            // Log event
            $logDir = dirname(__DIR__) . '/logs';
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0777, true);
            }
            $logLine = sprintf(
                "[%s] [JAMMER SERVICE] Dispatched background physical network jammer (Wi-Fi & LAN) for %d seconds\n",
                date('Y-m-d H:i:s'),
                $duration
            );
            @file_put_contents($logDir . '/jammer.log', $logLine, FILE_APPEND);

            return [
                'success' => true,
                'duration' => $duration,
                'status' => 'ENGAGED',
                'message' => "Physical Network Jammer engaged for {$duration} seconds. Wi-Fi & LAN Network Cable disconnected; auto-reconnect scheduled."
            ];
        }

        return [
            'success' => false,
            'message' => 'Network Jammer currently configured for Windows host.'
        ];
    }
}
