<?php
require_once dirname(__DIR__) . '/services/MailService.php';

$recipient = 'threadtale280@gmail.com';
$adminName = 'Admin Administrator';
$otp = '741551';

echo "Sending live test email to {$recipient} with new Haute-Couture UI & CID Logo...\n";
$res = MailService::sendOtpEmail($recipient, $adminName, $otp, 10);
echo "Result:\n";
print_r($res);
