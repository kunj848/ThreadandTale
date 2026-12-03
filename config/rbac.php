<?php
// ==============================================================================
// Thread & Tale — Central Role-Based Access Control (RBAC) Middleware
// Protects Admin Dashboard & APIs against Unauthorized Actions & Privilege Escalation
// ==============================================================================

require_once __DIR__ . '/security.php';

class RBAC {
    // Role Hierarchy & Permission Matrix
    private static $permissions = [
        'super_admin' => [
            'dashboard.view', 'products.view', 'products.create', 'products.edit', 'products.delete',
            'orders.view', 'orders.edit', 'orders.refund', 'orders.cancel', 'orders.export',
            'customers.view', 'customers.edit', 'customers.delete', 'customers.export',
            'inventory.view', 'inventory.update',
            'suppliers.view', 'suppliers.edit',
            'ai_copilot.access', 'audit.view', 'settings.manage', 'rbac.manage'
        ],
        'admin' => [
            'dashboard.view', 'products.view', 'products.create', 'products.edit', 'products.delete',
            'orders.view', 'orders.edit', 'orders.refund', 'orders.cancel', 'orders.export',
            'customers.view', 'customers.edit', 'customers.export',
            'inventory.view', 'inventory.update',
            'suppliers.view', 'suppliers.edit',
            'ai_copilot.access', 'audit.view'
        ],
        'product_manager' => [
            'dashboard.view', 'products.view', 'products.create', 'products.edit',
            'inventory.view', 'inventory.update'
        ],
        'order_manager' => [
            'dashboard.view', 'orders.view', 'orders.edit', 'orders.cancel', 'orders.export',
            'customers.view'
        ],
        'payment_manager' => [
            'dashboard.view', 'orders.view', 'orders.refund', 'audit.view'
        ],
        'customer_support' => [
            'dashboard.view', 'orders.view', 'customers.view'
        ],
        'viewer' => [
            'dashboard.view', 'products.view', 'orders.view'
        ]
    ];

    /**
     * Verify if current session has authenticated admin access
     */
    public static function checkAdminAuth() {
        if (empty($_SESSION['admin_logged_in']) || empty($_SESSION['admin_id'])) {
            tt_audit_log('UNAUTHORIZED_ADMIN_ACCESS', 'admin_portal', null, 'BLOCKED');
            if (self::isApiRequest()) {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Authentication required.']);
                exit;
            }
            header("Location: " . base_url('admin/login.php?error=session_expired'));
            exit;
        }
    }

    /**
     * Enforce specific permission for an admin user
     */
    public static function requirePermission($permission) {
        self::checkAdminAuth();

        $role = $_SESSION['admin_role'] ?? 'viewer';
        $allowed = self::$permissions[$role] ?? [];

        if (!in_array($permission, $allowed, true)) {
            tt_audit_log('PERMISSION_DENIED', $permission, null, 'BLOCKED', [
                'role' => $role,
                'required' => $permission
            ]);

            if (self::isApiRequest()) {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'error' => "Access Denied: You do not have permission for '{$permission}'."
                ]);
                exit;
            }

            http_response_code(403);
            die('<!DOCTYPE html><html><body style="font-family:sans-serif;background:#150D08;color:#FAF5EE;padding:5rem;text-align:center;">' .
                '<h1 style="color:#C5A059;">403 — Access Denied</h1>' .
                '<p>Your role (<strong>' . htmlspecialchars($role) . '</strong>) does not have authorization to perform: <code>' . htmlspecialchars($permission) . '</code>.</p>' .
                '<a href="' . base_url('admin/dashboard.php') . '" style="color:#C5A059;text-decoration:none;border:1px solid #C5A059;padding:8px 18px;border-radius:20px;">Return to Dashboard</a>' .
                '</body></html>');
        }
    }

    /**
     * Check if client request expects JSON
     */
    private static function isApiRequest() {
        return (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
            || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (isset($_SERVER['REQUEST_URI']) && strpos($_SERVER['REQUEST_URI'], '/api/') !== false);
    }
}

