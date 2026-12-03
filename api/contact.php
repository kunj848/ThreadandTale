<?php
// ==============================================================================
// Thread & Tale — Contact Us API Endpoint
// Reusable, secure server-side email dispatching to threadandtale280@gmail.com
// ==============================================================================

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/services/MailService.php';

header('Content-Type: application/json; charset=UTF-8');

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

// Parse Input (JSON or form-urlencoded)
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$input = [];
if (stripos($contentType, 'application/json') !== false) {
    $input = tt_read_json_body(131072);
} else {
    $input = $_POST;
}
$input = tt_sanitize_input($input);
if (!empty($_SESSION['csrf_token'])) {
    tt_verify_csrf($input);
}

// Honeypot anti-spam check
if (!empty($input['website']) || !empty($input['honeypot'])) {
    // Silently drop bot submissions
    echo json_encode(['success' => true, 'message' => 'Your message has been received.']);
    exit;
}

$name = trim($input['name'] ?? '');
$email = trim($input['email'] ?? '');
$phone = trim($input['phone'] ?? '');
$subject = trim($input['subject'] ?? 'Atelier Consultation');
$message = trim($input['message'] ?? '');

// Server-side Validation
$errors = [];
if (mb_strlen($name) < 2) {
    $errors[] = 'Please provide your full name (at least 2 characters).';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please provide a valid email address.';
}

if (mb_strlen($message) < 5) {
    $errors[] = 'Please enter your message or inquiry (at least 5 characters).';
}

if (!empty($errors)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => implode(' ', $errors), 'errors' => $errors]);
    exit;
}

// Simple session-based Rate Limiting (max 5 submissions per 10 minutes)
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
$now = time();
$_SESSION['contact_rate_limit'] = $_SESSION['contact_rate_limit'] ?? [];
$_SESSION['contact_rate_limit'] = array_filter($_SESSION['contact_rate_limit'], function($t) use ($now) {
    return ($now - $t) < 600;
});
if (count($_SESSION['contact_rate_limit']) >= 5) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many inquiries submitted recently. Please wait a few minutes before trying again.']);
    exit;
}
$_SESSION['contact_rate_limit'][] = $now;

try {
    $res = MailService::sendContactEnquiry($name, $email, $phone, $subject, $message);
    if (!empty($res['success'])) {
        echo json_encode([
            'success' => true,
            'message' => 'Thank you for reaching out! Your inquiry has been securely dispatched to our Atelier Concierge at threadtale280@gmail.com. Our Sihor, Bhavnagar atelier will connect with you shortly.'
        ]);
    } else {
        http_response_code(502);
        echo json_encode([
            'success' => false,
            'message' => 'We could not dispatch your email at this moment. ' . ($res['message'] ?? 'Please try again later or contact us directly.')
        ]);
    }
} catch (\Throwable $e) {
    error_log('[Contact API Error] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An unexpected server error occurred while sending your inquiry. Please try again shortly.'
    ]);
}
