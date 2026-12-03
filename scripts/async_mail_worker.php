<?php
// scripts/async_mail_worker.php
// Thread & Tale - Asynchronous Background Mail Worker CLI
if (php_sapi_name() !== 'cli') {
    exit(1);
}

if ($argc < 2) {
    exit(1);
}

$jobFile = $argv[1];
if (!file_exists($jobFile)) {
    exit(1);
}

$raw = file_get_contents($jobFile);
@unlink($jobFile); // Clean up immediately

if (!$raw) {
    exit(1);
}

$payload = json_decode($raw, true);
if (!$payload || empty($payload['toEmail']) || empty($payload['subject'])) {
    exit(1);
}

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/services/MailService.php';

try {
    MailService::sendMail(
        $payload['toEmail'],
        $payload['toName'] ?? '',
        $payload['subject'],
        $payload['htmlBody'] ?? '',
        $payload['textBody'] ?? '',
        $payload['attachments'] ?? []
    );
} catch (\Throwable $e) {
    error_log("[AsyncMailWorker Error] " . $e->getMessage());
}
exit(0);

