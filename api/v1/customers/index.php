<?php
// ==============================================================================
// Thread & Tale - Enterprise Customer Management API (REST)
// Handles:
//  1. GET    - Fetch single customer details (action: 'get')
//  2. POST   - Update customer profile (action: 'update')
//  3. POST   - Delete or safely archive customer (action: 'delete')
// ==============================================================================

header('Content-Type: application/json; charset=utf-8');

require_once dirname(dirname(__DIR__)) . '/config/app.php';
require_once dirname(dirname(__DIR__)) . '/config/rbac.php';
require_once dirname(dirname(__DIR__)) . '/services/AuthService.php';
require_once dirname(dirname(__DIR__)) . '/services/UserAuthService.php';

if (!AuthService::checkAdmin()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized admin access required.']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
RBAC::requirePermission($method === 'GET' ? 'customers.view' : 'customers.edit');

try {
    if ($method === 'GET') {
        $action = $_GET['action'] ?? 'get';
        $uid = trim($_GET['customer_uid'] ?? $_GET['id'] ?? '');

        if ($action === 'get') {
            if (empty($uid)) {
                echo json_encode(['success' => false, 'message' => 'Customer ID or UID is required.']);
                exit;
            }

            $customer = UserAuthService::getCustomerById($uid);
            if (!$customer) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Customer not found.']);
                exit;
            }

            echo json_encode(['success' => true, 'data' => $customer]);
            exit;
        }

        echo json_encode(['success' => false, 'message' => 'Invalid GET action.']);
        exit;
    }

    if ($method === 'POST') {
        $input = tt_read_json_body(1048576);
        if (empty($input)) {
            $input = $_POST;
        }
        $input = tt_sanitize_input($input);
        tt_verify_csrf($input);
        $action = $input['action'] ?? '';

        if ($action === 'update') {
            $uid = trim($input['customer_uid'] ?? $input['id'] ?? '');
            if (empty($uid)) {
                echo json_encode(['success' => false, 'message' => 'Customer ID is required for update.']);
                exit;
            }

            $result = UserAuthService::updateCustomer($uid, [
                'username'    => $input['username'] ?? '',
                'email'       => $input['email'] ?? '',
                'phone'       => $input['phone'] ?? '',
                'is_verified' => isset($input['is_verified']) ? (int)$input['is_verified'] : 1
            ]);

            echo json_encode($result);
            exit;
        }

        if ($action === 'delete') {
            $uid = trim($input['customer_uid'] ?? $input['id'] ?? '');
            if (empty($uid)) {
                echo json_encode(['success' => false, 'message' => 'Customer ID is required for deletion.']);
                exit;
            }

            $result = UserAuthService::deleteCustomer($uid);
            echo json_encode($result);
            exit;
        }

        echo json_encode(['success' => false, 'message' => 'Unknown POST action.']);
        exit;
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
} catch (\Throwable $e) {
    error_log('[Customers API Error] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An internal server error occurred while processing customer records.'
    ]);
}
