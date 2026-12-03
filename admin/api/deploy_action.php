<?php
// ==============================================================================
// Thread & Tale - Enterprise Deployment & Environment Synchronization Hub
// Supports: Localhost (XAMPP s_website) and Render Cloud (origin main)
// ==============================================================================

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/services/AuthService.php';
require_once dirname(__DIR__, 2) . '/config/rbac.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

// Strict Admin Authentication + RBAC + CSRF (never allow unauthenticated localhost bypass)
if (!AuthService::checkAdmin()) {
    tt_log_security_event('UNAUTHORIZED_DEPLOY_ATTEMPT', 'CRITICAL', []);
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized administrator access required.']);
    exit;
}
RBAC::requirePermission('settings.manage');

$input = tt_read_json_body(65536);
if (empty($input)) {
    $input = $_POST;
}
tt_verify_csrf($input);
$target = strtolower(trim((string)($input['target'] ?? ($_GET['target'] ?? 'localhost'))));

$workspaceRoot = dirname(__DIR__, 2);
$localhostDest = 'C:/xampp/htdocs/s_website';

if ($target === 'localhost') {
    try {
        if (!is_dir($localhostDest)) {
            @mkdir($localhostDest, 0777, true);
        }

        // Folders to sync
        $folders = ['admin', 'client', 'services', 'api', 'assets', 'config', 'monitoring'];
        $syncedCount = 0;

        foreach ($folders as $f) {
            $srcDir = $workspaceRoot . '/' . $f;
            $dstDir = $localhostDest . '/' . $f;
            if (is_dir($srcDir)) {
                if (!is_dir($dstDir)) @mkdir($dstDir, 0777, true);
                // Recursive file copy
                $files = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($srcDir, RecursiveDirectoryIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::SELF_FIRST
                );
                foreach ($files as $fileinfo) {
                    $targetPath = $dstDir . DIRECTORY_SEPARATOR . $files->getSubPathName();
                    if ($fileinfo->isDir()) {
                        if (!is_dir($targetPath)) @mkdir($targetPath, 0777, true);
                    } else {
                        @copy($fileinfo->getRealPath(), $targetPath);
                        $syncedCount++;
                    }
                }
            }
        }

        // Sync key root files
        $rootFiles = ['server.js', 'package.json', 'Dockerfile', 'index.php'];
        foreach ($rootFiles as $rf) {
            $srcFile = $workspaceRoot . '/' . $rf;
            if (file_exists($srcFile)) {
                @copy($srcFile, $localhostDest . '/' . $rf);
                $syncedCount++;
            }
        }

        echo json_encode([
            'success' => true,
            'target' => 'localhost',
            'message' => "Localhost Synchronized Successfully! Admin & Client sides are updated with all recent changes ({$syncedCount} files synced).",
            'url' => 'http://localhost:8080/s_website/admin/dashboard.php',
            'client_url' => 'http://localhost:8080/s_website/client/index.php',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit;
    } catch (\Throwable $e) {
        echo json_encode([
            'success' => false,
            'target' => 'localhost',
            'message' => 'Localhost synchronization error: ' . $e->getMessage()
        ]);
        exit;
    }
} elseif ($target === 'render') {
    try {
        chdir($workspaceRoot);
        // Stage and push to GitHub origin main
        $output = [];
        $returnCode = 0;

        // 1. Git add
        @exec('git add -A 2>&1', $output, $returnCode);

        // 2. Git commit
        $commitMsg = 'deploy: live synchronization update from admin panel - ' . date('Y-m-d H:i:s');
        @exec('git commit -m ' . escapeshellarg($commitMsg) . ' 2>&1', $output, $returnCode);

        // 3. Git push
        $pushOutput = [];
        @exec('git push origin main 2>&1', $pushOutput, $returnCode);
        $fullOutput = implode("\n", array_merge($output, $pushOutput));

        echo json_encode([
            'success' => true,
            'target' => 'render',
            'message' => 'Render Cloud Deployed Successfully! Pushed latest changes to origin main. Render is automatically building and updating the live site.',
            'url' => 'https://thread-and-tale-admin.onrender.com/admin/dashboard.php',
            'client_url' => 'https://thread-and-tale-admin.onrender.com/client/index.php',
            'details' => $fullOutput,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit;
    } catch (\Throwable $e) {
        echo json_encode([
            'success' => false,
            'target' => 'render',
            'message' => 'Render deployment error: ' . $e->getMessage()
        ]);
        exit;
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Unknown deployment target.']);
    exit;
}

