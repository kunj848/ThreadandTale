<?php
// Background worker to send OTP email asynchronously without blocking the user
ignore_user_abort(true);
set_time_limit(60);

if ($argc < 4) {
    exit(1);
}

$recipientEmail = $argv[1];
$recipientName = $argv[2];
$otpCode = $argv[3];
$ip = $argv[4] ?? '127.0.0.1';
$userAgent = $argv[5] ?? 'Web Browser';

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/services/MailService.php';

MailService::sendOtpEmail($recipientEmail, $recipientName, $otpCode, $ip, $userAgent);

