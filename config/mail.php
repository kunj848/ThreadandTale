<?php
// ==============================================================================
// Thread & Tale - Enterprise SMTP & Mail Configuration
// Supports Gmail SSL/TLS with Google App Passwords
// ==============================================================================

require_once __DIR__ . '/app.php';

return [
    'driver' => 'smtp',
    'host' => env('SMTP_HOST', 'smtp.gmail.com'),
    'port' => (int)env('SMTP_PORT', 465),
    'secure' => env('SMTP_SECURE', 'ssl'), // 'ssl' (port 465) or 'tls' (port 587)
    'username' => env('SMTP_USER', 'threadtale280@gmail.com'),
    'password' => env('SMTP_PASS', 'wumpgpcknkpfblza'),
    'from' => [
        'address' => env('SMTP_FROM_EMAIL', 'threadtale280@gmail.com'),
        'name' => env('SMTP_FROM_NAME', 'Thread & Tale Security')
    ],
    'admin_registered_email' => env('ADMIN_REGISTERED_EMAIL', 'threadtale280@gmail.com'),
    'otp' => [
        'length' => 6,
        'expiry_seconds' => (int)env('OTP_EXPIRY_SECONDS', 600), // 10 minutes
        'resend_cooldown' => (int)env('OTP_RESEND_COOLDOWN', 60), // 60 seconds
        'max_attempts' => 5
    ]
];
