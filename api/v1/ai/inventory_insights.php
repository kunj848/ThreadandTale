<?php
// REST API to query AI Inventory Engine
header('Content-Type: application/json; charset=UTF-8');
require_once dirname(dirname(dirname(__DIR__))) . '/config/app.php';

$pythonExe = "C:\\Users\\Kunj_Khatri\\AppData\\Local\\Programs\\Python\\Python314\\python.exe";
$script = dirname(dirname(dirname(__DIR__))) . '/ai_services/ai_inventory_engine.py';

if (!file_exists($pythonExe) || !file_exists($script)) {
    http_response_code(500);
    echo json_encode(['error' => 'AI engine script or Python runtime not found']);
    exit;
}

$cmd = escapeshellcmd("{$pythonExe} {$script}");
$output = shell_exec($cmd);

if ($output) {
    echo $output;
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to execute AI Intelligence Engine']);
}

