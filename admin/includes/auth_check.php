<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/services/AuthService.php';
require_once dirname(__DIR__, 2) . '/services/SecurityService.php';

// Apply Content Security Policy, X-Frame-Options, XSS protection headers
SecurityService::applySecurityHeaders();

// Enforce Central RBAC & Session Security
require_once dirname(__DIR__, 2) . '/config/rbac.php';
RBAC::checkAdminAuth();

// Require authenticated session
AuthService::requireAdmin();

// Validate session integrity (Hijacking protection & 30-min auto-logout)
SecurityService::validateSession();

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
