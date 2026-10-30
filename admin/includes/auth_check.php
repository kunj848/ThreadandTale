<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/services/AuthService.php';

AuthService::requireAdmin();

// Set default profile name to MS. STUTI PATHAK
if (!empty($_SESSION['admin_logged_in'])) {
    if (empty($_SESSION['admin_name']) || $_SESSION['admin_name'] === 'Admin Administrator' || $_SESSION['admin_name'] === 'Administrator') {
        $_SESSION['admin_name'] = 'MS. STUTI PATHAK';
    }
}

$currentAdmin = AuthService::currentAdmin();
if ($currentAdmin && ($currentAdmin['name'] === 'Admin Administrator' || empty($currentAdmin['name']))) {
    $currentAdmin['name'] = 'MS. STUTI PATHAK';
}
