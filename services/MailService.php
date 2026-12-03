<?php
// ==============================================================================
// Thread & Tale - Enterprise SMTP Mail Service
// Native RFC 5321 / RFC 5322 pure-PHP SMTP client with SSL/TLS support
// Zero external dependencies, supports Gmail App Passwords & HTML templates
// ==============================================================================

require_once dirname(__DIR__) . '/config/app.php';

class MailService {
    private static ?array $config = null;

    private static function getConfig(): array {
        if (self::$config === null) {
            self::$config = require dirname(__DIR__) . '/config/mail.php';
        }
        return self::$config;
    }

    /**
     * Send an OTP Verification Code email to an administrator or customer
     */
    public static function sendOtpEmail(
        string $recipientEmail, 
        string $recipientName, 
        string $otpCode, 
        ?string $ip = null, 
        ?string $userAgent = null
    ): array {
        $ip = $ip ?? ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $userAgent = $userAgent ?? ($_SERVER['HTTP_USER_AGENT'] ?? 'Web Browser');
        $config = self::getConfig();
        $expiryMinutes = ceil(($config['otp']['expiry_seconds'] ?? 600) / 60);

        $subject = "Thread & Tale — {$otpCode} is your Administrator Sign-In Code";
        $htmlBody = self::buildOtpEmailHtml($recipientName, $otpCode, $expiryMinutes, $ip, $userAgent);
        $plainText = "Your Thread & Tale Administrator Verification Code is: {$otpCode}\n\nThis code will expire in {$expiryMinutes} minutes.\nIP Address: {$ip}\n\nIf you did not request this code, please immediately check your account security.";

        return self::sendMail($recipientEmail, $recipientName, $subject, $htmlBody, $plainText);
    }

    /**
     * Send branded Thread & Tale Invoice Email with PDF Attachment
     */
    public static function sendInvoiceEmail(
        string $recipientEmail,
        string $recipientName,
        array $orderData,
        string $pdfFullPath
    ): array {
        $recipientEmail = strtolower(trim($recipientEmail));
        if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid recipient email address.'];
        }
        if (empty($pdfFullPath) || !is_file($pdfFullPath) || @filesize($pdfFullPath) <= 0) {
            return ['success' => false, 'message' => 'Invoice PDF file is missing or unreadable.'];
        }

        $orderId = (string)($orderData['order_number'] ?? 'ORD-0000');
        $invoiceNumber = (string)($orderData['invoice_number'] ?? $orderId);
        $orderDate = (string)($orderData['created_at'] ?? date('Y-m-d H:i:s'));
        $orderTotal = '₹' . number_format((float)($orderData['total_amount'] ?? 0), 2);
        $paymentStatus = (string)($orderData['payment_status'] ?? 'Cash On Delivery');

        $safeName = htmlspecialchars($recipientName ?: 'Valued Customer', ENT_QUOTES, 'UTF-8');
        $safeOrderId = htmlspecialchars($orderId, ENT_QUOTES, 'UTF-8');
        $safeInvoiceNo = htmlspecialchars($invoiceNumber, ENT_QUOTES, 'UTF-8');
        $safeOrderDate = htmlspecialchars($orderDate, ENT_QUOTES, 'UTF-8');
        $safeOrderTotal = htmlspecialchars($orderTotal, ENT_QUOTES, 'UTF-8');
        $safePayStatus = htmlspecialchars($paymentStatus, ENT_QUOTES, 'UTF-8');
        $logoUrl = htmlspecialchars(asset('assets/images/logo.jpg'), ENT_QUOTES, 'UTF-8');

        $subject = "Your Thread & Tale Invoice – Order #{$orderId}";
        $htmlBody = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{$subject}</title>
</head>
<body style="margin:0;padding:0;background-color:#F8F5EF;font-family:'Helvetica Neue',Arial,sans-serif;color:#30251F;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#F8F5EF;padding:28px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:600px;background:#FFFFFF;border-radius:20px;overflow:hidden;border:1px solid #D6B77A;">
          <tr>
            <td style="background:#30251F;padding:26px 24px;text-align:center;">
              <img src="{$logoUrl}" alt="Thread &amp; Tale" width="46" height="46" style="border-radius:50%;border:2px solid #D6B77A;object-fit:cover;margin-bottom:8px;">
              <h1 style="margin:0;font-family:Georgia,serif;font-size:22px;color:#D6B77A;letter-spacing:0.08em;text-transform:uppercase;">Thread &amp; Tale</h1>
            </td>
          </tr>
          <tr>
            <td style="padding:30px 28px;">
              <p style="font-size:15px;margin:0 0 14px 0;">Dear <strong>{$safeName}</strong>,</p>
              <p style="font-size:14px;line-height:1.65;color:#4A3B32;margin:0 0 18px 0;">
                Thank you for shopping with Thread &amp; Tale! Your order has been successfully placed. We have attached your invoice PDF for your reference.
              </p>
              <table role="presentation" width="100%" cellspacing="0" cellpadding="8" border="0" style="background:#F8F5EF;border:1px solid #D6B77A;border-radius:14px;margin-bottom:20px;font-size:13.5px;">
                <tr><td style="color:#77716B;width:42%;"><strong>Order ID:</strong></td><td style="color:#30251F;font-weight:700;">#{$safeOrderId}</td></tr>
                <tr><td style="color:#77716B;"><strong>Invoice Number:</strong></td><td style="color:#30251F;font-weight:700;">{$safeInvoiceNo}</td></tr>
                <tr><td style="color:#77716B;"><strong>Order Date:</strong></td><td style="color:#30251F;">{$safeOrderDate}</td></tr>
                <tr><td style="color:#77716B;"><strong>Order Total:</strong></td><td style="color:#30251F;font-weight:700;">{$safeOrderTotal}</td></tr>
                <tr><td style="color:#77716B;"><strong>Payment Status:</strong></td><td style="color:#30251F;">{$safePayStatus}</td></tr>
              </table>
              <p style="font-size:14px;line-height:1.6;color:#30251F;margin:0 0 18px 0;">Your invoice is attached as a PDF.</p>
              <p style="font-size:14px;line-height:1.6;color:#4A3B32;margin:0;">
                Thank you for choosing Thread &amp; Tale.<br><br>
                Warm regards,<br>
                <strong>Team Thread &amp; Tale</strong>
              </p>
            </td>
          </tr>
          <tr>
            <td style="background:#F8F5EF;border-top:1px solid #E9DFD0;padding:16px 24px;text-align:center;font-size:11.5px;color:#77716B;">
              Thread &amp; Tale Haute Couture &bull; Support: threadtale280@gmail.com
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;

        $plainText = "Dear {$recipientName},\n\nThank you for shopping with Thread & Tale!\n\nYour order has been successfully placed. We have attached your invoice PDF for your reference.\n\nOrder Details:\n- Order ID: {$orderId}\n- Invoice Number: {$invoiceNumber}\n- Order Date: {$orderDate}\n- Order Total: {$orderTotal}\n- Payment Status: {$paymentStatus}\n\nYour invoice is attached as a PDF.\n\nThank you for choosing Thread & Tale.\n\nWarm regards,\nTeam Thread & Tale";

        $attachments = [[
            'path' => $pdfFullPath,
            'name' => basename($pdfFullPath),
            'type' => 'application/pdf'
        ]];

        return self::sendMail($recipientEmail, $recipientName, $subject, $htmlBody, $plainText, $attachments);
    }

    /**
     * Dispatch email asynchronously in the background so the user's HTTP request responds in milliseconds!
     */
    public static function sendEmailAsync(
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody,
        string $textBody = '',
        array $attachments = []
    ): bool {
        $tempDir = dirname(__DIR__) . '/storage/mail_queue';
        if (!is_dir($tempDir)) {
            @mkdir($tempDir, 0777, true);
        }

        $jobId = uniqid('mail_', true) . '.json';
        $jobFile = $tempDir . '/' . $jobId;
        $data = json_encode([
            'toEmail' => $toEmail,
            'toName' => $toName,
            'subject' => $subject,
            'htmlBody' => $htmlBody,
            'textBody' => $textBody,
            'attachments' => $attachments
        ], JSON_UNESCAPED_SLASHES);

        if (@file_put_contents($jobFile, $data) === false) {
            // Fallback to synchronous if disk write fails
            self::sendMail($toEmail, $toName, $subject, $htmlBody, $textBody, $attachments);
            return true;
        }

        $workerScript = dirname(__DIR__) . '/scripts/async_mail_worker.php';
        $phpBin = PHP_BINARY ?: 'php';

        if (stripos(PHP_OS, 'WIN') === 0) {
            // Non-blocking background launch on Windows without popping cmd window
            $cmd = "start /B \"\" \"{$phpBin}\" \"{$workerScript}\" \"{$jobFile}\" > NUL 2>&1";
            @pclose(@popen($cmd, "r"));
        } else {
            // Unix/Linux background execution
            $cmd = "\"{$phpBin}\" \"{$workerScript}\" \"{$jobFile}\" > /dev/null 2>&1 &";
            @exec($cmd);
        }
        return true;
    }

    /**
     * Generic sendEmail: delivers email directly and synchronously via Gmail SMTP
     */
    public static function sendEmail(
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody,
        string $textBody = '',
        bool $async = false
    ): array {
        if ($async) {
            self::sendEmailAsync($toEmail, $toName, $subject, $htmlBody, $textBody);
            return [
                'success' => true,
                'message' => 'Dispatched asynchronously.',
                'recipient' => $toEmail,
                'timestamp' => date('Y-m-d H:i:s')
            ];
        }
        return self::sendMail($toEmail, $toName, $subject, $htmlBody, $textBody);
    }

    /**
     * Core SMTP Sender with socket communication
     */
    public static function sendMail(
        string $toEmail, 
        string $toName, 
        string $subject, 
        string $htmlBody, 
        string $textBody = '',
        array $attachments = []
    ): array {
        $cfg = self::getConfig();
        $fromEmail = $cfg['from']['address'] ?? 'threadtale280@gmail.com';
        $fromName = $cfg['from']['name'] ?? 'Thread & Tale Security';

        // 1. Priority: Check for Google Apps Script Webhook (Port 443 - zero Render firewall blocks)
        $webhookUrl = env('GMAIL_WEBHOOK_URL');
        if (!empty($webhookUrl)) {
            $apiResult = self::sendViaGoogleWebhook($webhookUrl, $toEmail, $subject, $htmlBody, $textBody, $attachments);
            if ($apiResult['success']) {
                self::logMailActivity($toEmail, $subject, 'SUCCESS', 'Delivered via Google Apps Script Webhook');
                return $apiResult;
            }
        }

        // 2. Check for Brevo HTTPS API (Port 443 - free 300 emails/day)
        $brevoKey = env('BREVO_API_KEY');
        if (!empty($brevoKey)) {
            $apiResult = self::sendViaBrevo($brevoKey, $fromEmail, $fromName, $toEmail, $subject, $htmlBody, $textBody, $attachments);
            if ($apiResult['success']) {
                self::logMailActivity($toEmail, $subject, 'SUCCESS', 'Delivered via Brevo HTTPS API');
                return $apiResult;
            }
        }

        // 3. Check for Resend HTTPS API (Port 443)
        $resendKey = env('RESEND_API_KEY');
        if (!empty($resendKey)) {
            $apiResult = self::sendViaResend($resendKey, $fromEmail, $fromName, $toEmail, $subject, $htmlBody, $textBody, $attachments);
            if ($apiResult['success']) {
                self::logMailActivity($toEmail, $subject, 'SUCCESS', 'Delivered via Resend HTTPS API');
                return $apiResult;
            }
        }
        $host = $cfg['host'];
        $port = (int)$cfg['port'];
        $secure = strtolower($cfg['secure']);
        $user = $cfg['username'];
        $pass = $cfg['password'];
        $fromEmail = $cfg['from']['address'];
        $fromName = $cfg['from']['name'];

        $socketHost = ($secure === 'ssl') ? "ssl://{$host}" : $host;
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            ]
        ]);

        $timeout = 10;
        $errno = 0;
        $errstr = '';
        $logs = [];

        $socket = @stream_socket_client($socketHost . ':' . $port, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
        if (!$socket && $port === 465) {
            $port = 587;
            $secure = 'tls';
            $socketHost = $host;
            $socket = @stream_socket_client($socketHost . ':' . $port, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
        }
        if (!$socket) {
            $errorMsg = "SMTP Connection Failed to {$host}:{$port} ({$errstr} - {$errno})";
            self::logMailActivity($toEmail, $subject, 'WARNING', $errorMsg . ' -> Attempting FormSubmit HTTPS Fallback...');
            
            // Automatic HTTPS Port 443 Fallback for Render Free Tier
            $fsResult = self::sendViaFormSubmit($toEmail, $subject, $textBody, $htmlBody);
            if ($fsResult['success']) {
                self::logMailActivity($toEmail, $subject, 'SUCCESS', 'Delivered via FormSubmit HTTPS (Port 443)');
                return $fsResult;
            }

            self::logMailActivity($toEmail, $subject, 'FAILED', $errorMsg);
            return [
                'success' => false,
                'message' => $errorMsg,
                'debug' => $logs
            ];
        }

        stream_set_timeout($socket, $timeout);

        // Helper closures
        $readResponse = function() use ($socket, &$logs) {
            $data = '';
            while ($line = fgets($socket, 512)) {
                $data .= $line;
                $logs[] = '< ' . trim($line);
                if (substr($line, 3, 1) === ' ') {
                    break;
                }
            }
            return $data;
        };

        $sendCommand = function(string $cmd, array $expectedCodes) use ($socket, $readResponse, &$logs) {
            $logs[] = '> ' . (str_starts_with($cmd, 'AUTH') ? 'AUTH ...' : trim($cmd));
            fputs($socket, $cmd . "\r\n");
            $response = $readResponse();
            $code = (int)substr($response, 0, 3);
            if (!in_array($code, $expectedCodes, true)) {
                throw new \Exception("SMTP command failed ({$cmd}). Server responded: " . trim($response));
            }
            return $response;
        };

        try {
            // Initial server greeting
            $greeting = $readResponse();
            if ((int)substr($greeting, 0, 3) !== 220) {
                throw new \Exception("Unexpected server greeting: " . trim($greeting));
            }

            // EHLO
            $sendCommand("EHLO localhost", [250]);

            // Handle STARTTLS if configured
            if ($secure === 'tls') {
                $sendCommand("STARTTLS", [220]);
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new \Exception("Failed to establish TLS encryption handshake");
                }
                $sendCommand("EHLO localhost", [250]);
            }

            // Authentication
            $sendCommand("AUTH LOGIN", [334]);
            $sendCommand(base64_encode($user), [334]);
            $sendCommand(base64_encode($pass), [235]);

            // Sender & Recipient
            $sendCommand("MAIL FROM:<{$fromEmail}>", [250]);
            $sendCommand("RCPT TO:<{$toEmail}>", [250, 251]);

            // Data Payload
            $sendCommand("DATA", [354]);

            // Check for logo file to attach as inline CID
            $logoPath = dirname(__DIR__) . '/assets/images/logo_email.jpg';
            if (!file_exists($logoPath)) {
                $logoPath = dirname(__DIR__) . '/assets/images/logo.jpg';
            }
            $hasLogo = file_exists($logoPath);
            $logoData = $hasLogo ? chunk_split(base64_encode(file_get_contents($logoPath))) : null;

            // Compose RFC 2046 / RFC 2387 MIME message (Multipart/Mixed with Multipart/Related and Attachments)
            $hasAttachments = !empty($attachments);
            $mixedBoundary = '=_tt_mix_' . md5(uniqid((string)mt_rand(), true));
            $relBoundary = '=_tt_rel_' . md5(uniqid((string)mt_rand(), true));
            $altBoundary = '=_tt_alt_' . md5(uniqid((string)mt_rand(), true));
            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
            $encodedToName = '=?UTF-8?B?' . base64_encode($toName) . '?=';

            $topContentType = $hasAttachments 
                ? "multipart/mixed; boundary=\"{$mixedBoundary}\"" 
                : "multipart/related; boundary=\"{$relBoundary}\"";

            $headers = [
                'Date: ' . date('r'),
                "From: {$encodedFromName} <{$fromEmail}>",
                "To: {$encodedToName} <{$toEmail}>",
                "Subject: {$encodedSubject}",
                'MIME-Version: 1.0',
                "Content-Type: {$topContentType}",
                'X-Mailer: ThreadAndTale-PHP-SMTP/2.0',
                'X-Priority: 1 (Highest)'
            ];

            $message = implode("\r\n", $headers) . "\r\n\r\n";

            if ($hasAttachments) {
                $message .= "--{$mixedBoundary}\r\n";
                $message .= "Content-Type: multipart/related; boundary=\"{$relBoundary}\"\r\n\r\n";
            }

            // Part 1: multipart/alternative (Plain Text + HTML)
            $message .= "--{$relBoundary}\r\n";
            $message .= "Content-Type: multipart/alternative; boundary=\"{$altBoundary}\"\r\n\r\n";

            if (!empty($textBody)) {
                $message .= "--{$altBoundary}\r\n";
                $message .= "Content-Type: text/plain; charset=UTF-8\r\n";
                $message .= "Content-Transfer-Encoding: base64\r\n\r\n";
                $message .= chunk_split(base64_encode($textBody)) . "\r\n";
            }

            $message .= "--{$altBoundary}\r\n";
            $message .= "Content-Type: text/html; charset=UTF-8\r\n";
            $message .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $message .= chunk_split(base64_encode($htmlBody)) . "\r\n";
            $message .= "--{$altBoundary}--\r\n\r\n";

            // Part 2: Embedded Logo Image (CID: threadtale_logo)
            if ($hasLogo && $logoData) {
                $message .= "--{$relBoundary}\r\n";
                $message .= "Content-Type: image/jpeg; name=\"logo.jpg\"\r\n";
                $message .= "Content-Transfer-Encoding: base64\r\n";
                $message .= "Content-ID: <threadtale_logo>\r\n";
                $message .= "Content-Disposition: inline; filename=\"logo.jpg\"\r\n\r\n";
                $message .= $logoData . "\r\n";
            }

            $message .= "--{$relBoundary}--\r\n\r\n";

            // Part 3: RFC File Attachments (e.g. Tax Invoice PDF)
            if ($hasAttachments) {
                foreach ($attachments as $att) {
                    $attData = isset($att['content']) ? $att['content'] : (isset($att['path']) && file_exists($att['path']) ? file_get_contents($att['path']) : '');
                    if (empty($attData)) continue;
                    $attName = $att['name'] ?? 'Tax_Invoice.pdf';
                    $attType = $att['type'] ?? 'application/pdf';
                    $encodedAtt = chunk_split(base64_encode($attData));

                    $message .= "--{$mixedBoundary}\r\n";
                    $message .= "Content-Type: {$attType}; name=\"{$attName}\"\r\n";
                    $message .= "Content-Transfer-Encoding: base64\r\n";
                    $message .= "Content-Disposition: attachment; filename=\"{$attName}\"\r\n\r\n";
                    $message .= $encodedAtt . "\r\n";
                }
                $message .= "--{$mixedBoundary}--\r\n";
            }
            $message .= ".\r\n";

            fputs($socket, $message);
            $sendResp = $readResponse();
            if ((int)substr($sendResp, 0, 3) !== 250) {
                throw new \Exception("Message dispatch rejected by server: " . trim($sendResp));
            }

            // QUIT
            try {
                $sendCommand("QUIT", [221, 250]);
            } catch (\Throwable $e) {}

            fclose($socket);

            self::logMailActivity($toEmail, $subject, 'SUCCESS', 'Delivered via Gmail SMTP (port ' . $port . ')');

            return [
                'success' => true,
                'message' => 'Email sent successfully via Gmail SMTP server.',
                'recipient' => $toEmail,
                'timestamp' => date('Y-m-d H:i:s'),
                'debug' => $logs
            ];

        } catch (\Throwable $e) {
            if (is_resource($socket)) {
                @fclose($socket);
            }
            $errorMsg = $e->getMessage();
            self::logMailActivity($toEmail, $subject, 'FAILED', $errorMsg);
            return [
                'success' => false,
                'message' => $errorMsg,
                'debug' => $logs
            ];
        }
    }

    /**
     * Build luxury-styled HTML email for Thread & Tale OTP
     * Guaranteed single horizontal row for 6 digits on all mobile screens
     * Uses real embedded Thread & Tale logo
     * Attempt details block completely removed per user request
     */
    private static function buildOtpEmailHtml(
        string $name, 
        string $otp, 
        int $expiryMinutes, 
        string $ip, 
        string $userAgent
    ): string {
        $digits = str_split($otp);
        $digitCols = '';
        foreach ($digits as $d) {
            $digitCols .= '
            <td align="center" style="padding:0 3px; width:16.66%;">
                <div style="height:48px; line-height:48px; font-size:25px; font-weight:700; color:#F3E5AB; background:#0B1220; border:1.5px solid #D4AF37; border-radius:8px; text-align:center; font-family:\'Courier New\', Courier, monospace; box-shadow:0 4px 10px rgba(0,0,0,0.5); -webkit-text-size-adjust:none;">' . htmlspecialchars($d) . '</div>
            </td>';
        }

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thread &amp; Tale Security Passcode</title>
</head>
<body style="margin:0; padding:0; background-color:#05080F; font-family:'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#E2E8F0;">
    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background-color:#05080F; min-height:100vh; padding:25px 12px;">
        <tr>
            <td align="center">
                <!-- Outer Luxury Card Container -->
                <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="max-width:540px; background:linear-gradient(165deg, #0C1322 0%, #070B14 100%); border:1px solid rgba(212, 175, 55, 0.4); border-radius:18px; box-shadow:0 20px 50px rgba(0,0,0,0.65), 0 0 35px rgba(212,175,55,0.18); overflow:hidden;">
                    
                    <!-- Header with Real Brand Logo -->
                    <tr>
                        <td align="center" style="padding:34px 25px 18px; background:radial-gradient(circle at 50% 0%, rgba(212,175,55,0.22) 0%, transparent 70%); border-bottom:1px solid rgba(212,175,55,0.2);">
                            <!-- Real Logo Image embedded via CID -->
                            <div style="margin:0 auto 12px; width:76px; height:76px; border-radius:50%; border:2px solid #D4AF37; box-shadow:0 0 22px rgba(212,175,55,0.45); overflow:hidden; background:#070B14;">
                                <img src="cid:threadtale_logo" alt="Thread &amp; Tale" width="76" height="76" style="display:block; width:76px; height:76px; border-radius:50%; object-fit:cover;">
                            </div>
                            <h1 style="margin:0 0 4px; font-size:22px; font-weight:700; color:#F3E5AB; letter-spacing:3px; text-transform:uppercase;">Thread &amp; Tale</h1>
                            <p style="margin:0; font-size:11px; letter-spacing:3px; color:#D4AF37; text-transform:uppercase; font-weight:500;">Fashion Stories for Every You</p>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td style="padding:30px 25px 22px; text-align:center;">
                            <div style="display:inline-block; padding:4px 14px; background:rgba(212,175,55,0.12); border:1px solid rgba(212,175,55,0.4); border-radius:20px; font-size:11px; font-weight:600; color:#F3E5AB; letter-spacing:1px; text-transform:uppercase; margin-bottom:14px;">
                                🛡️ Two-Factor Authentication
                            </div>
                            
                            <h2 style="margin:0 0 10px; font-size:19px; font-weight:600; color:#FFFFFF;">Administrator Sign-In Verification</h2>
                            <p style="margin:0 0 20px; font-size:13.5px; line-height:1.6; color:#94A3B8;">
                                Hello <strong style="color:#F3E5AB;">{$name}</strong>, a login request to the <strong style="color:#FFFFFF;">Thread &amp; Tale Management Suite</strong> requires your single-use verification passcode.
                            </p>

                            <!-- Single-Row Guaranteed OTP Box -->
                            <div style="background:#080C16; border:1px solid rgba(212,175,55,0.38); border-radius:14px; padding:22px 16px; text-align:center; margin:16px 0 20px; box-shadow:inset 0 2px 8px rgba(0,0,0,0.5);">
                                <div style="font-size:11px; letter-spacing:2px; text-transform:uppercase; color:#D4AF37; margin-bottom:12px; font-weight:600;">
                                    Single-Use Security Passcode
                                </div>

                                <!-- Fixed-width 6-cell Table (Never wraps on any mobile device) -->
                                <table role="presentation" cellpadding="0" cellspacing="0" align="center" style="width:100%; max-width:270px; margin:0 auto; table-layout:fixed;">
                                    <tr>
                                        {$digitCols}
                                    </tr>
                                </table>

                                <div style="font-size:12px; color:#F59E0B; margin-top:12px; font-weight:500;">
                                    ⏳ Passcode expires in <strong>{$expiryMinutes} minutes</strong>
                                </div>
                            </div>

                            <p style="margin:16px 0 0; font-size:11.5px; line-height:1.6; color:#64748B; text-align:center;">
                                ⚠️ <strong>Security Advisory:</strong> If you did not initiate this login request, your password may be known to someone else. Please change your credentials immediately.
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td align="center" style="padding:18px 25px; background:#04070D; border-top:1px solid rgba(212,175,55,0.15); font-size:11px; color:#475569;">
                            <div style="color:#D4AF37; margin-bottom:4px; font-size:11.5px; letter-spacing:1px;">
                                &copy; 2026 Thread &amp; Tale Luxury Fashion. All rights reserved.
                            </div>
                            <div>Confidential Automated Security Notification &bull; Do Not Reply</div>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
    }

    /**
     * Dispatch email via Google Apps Script Webhook (Uses user's own Gmail via Port 443)
     */
    public static function sendViaGoogleWebhook(
        string $webhookUrl,
        string $toEmail,
        string $subject,
        string $htmlBody,
        string $textBody = ''
    ): array {
        $payload = json_encode([
            'to' => $toEmail,
            'subject' => $subject,
            'html' => $htmlBody,
            'text' => $textBody
        ]);

        if (function_exists('curl_init')) {
            $ch = curl_init($webhookUrl);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_TIMEOUT => 12
            ]);
            $res = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($code >= 200 && $code < 400) {
                return ['success' => true, 'message' => 'Email sent via Google Webhook'];
            }
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\n",
                'content' => $payload,
                'timeout' => 12,
                'follow_location' => 1
            ],
            'ssl' => ['verify_peer' => false, 'verify_peer_name' => false]
        ]);
        $res = @file_get_contents($webhookUrl, false, $context);
        if ($res !== false) {
            return ['success' => true, 'message' => 'Email sent via Google Webhook'];
        }
        return ['success' => false, 'message' => 'Google Webhook failed'];
    }

    /**
     * Dispatch email via FormSubmit HTTPS REST Gateway (Port 443 - zero Render firewall blocks)
     */
    public static function sendViaFormSubmit(
        string $toEmail,
        string $subject,
        string $textBody,
        string $htmlBody = ''
    ): array {
        $url = 'https://formsubmit.co/ajax/' . urlencode($toEmail);
        $otpCode = '';
        if (preg_match('/\b[0-9]{6}\b/', $subject . ' ' . $textBody, $matches)) {
            $otpCode = $matches[0];
        }

        $payload = json_encode([
            '_subject' => $subject,
            '_captcha' => 'false',
            '_template' => 'table',
            'Service' => 'Thread & Tale Management Suite',
            'Verification Passcode' => !empty($otpCode) ? $otpCode : 'N/A',
            'Message' => !empty($textBody) ? $textBody : "Your verification passcode is: {$otpCode}",
            'Security Advisory' => 'If you did not initiate this login request, please check your credentials immediately.'
        ]);

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Accept: application/json',
                    'User-Agent: ThreadAndTale-Security/2.0'
                ],
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_TIMEOUT => 9
            ]);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($httpCode >= 200 && $httpCode < 300) {
                return ['success' => true, 'message' => 'Email dispatched via FormSubmit HTTPS API'];
            }
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\nAccept: application/json\r\nUser-Agent: ThreadAndTale-Security/2.0\r\n",
                'content' => $payload,
                'timeout' => 9
            ],
            'ssl' => ['verify_peer' => false, 'verify_peer_name' => false]
        ]);
        $res = @file_get_contents($url, false, $context);
        if ($res !== false) {
            return ['success' => true, 'message' => 'Email dispatched via FormSubmit HTTPS stream'];
        }

        return ['success' => false, 'message' => 'FormSubmit failed'];
    }

    /**
     * Dispatch email via Brevo HTTPS API (Port 443 - free 300 emails/day)
     */
    public static function sendViaBrevo(
        string $apiKey,
        string $fromEmail,
        string $fromName,
        string $toEmail,
        string $subject,
        string $htmlBody,
        string $textBody
    ): array {
        if (!function_exists('curl_init')) {
            return ['success' => false, 'message' => 'cURL extension required for Brevo'];
        }
        $payload = json_encode([
            'sender' => ['name' => $fromName, 'email' => $fromEmail],
            'to' => [['email' => $toEmail]],
            'subject' => $subject,
            'htmlContent' => $htmlBody,
            'textContent' => $textBody
        ]);
        $ch = curl_init('https://api.brevo.com/v3/smtp/email');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'api-key: ' . trim($apiKey),
                'Content-Type: application/json'
            ],
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_TIMEOUT => 9
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code >= 200 && $code < 300) {
            return ['success' => true, 'message' => 'Email sent via Brevo HTTPS API'];
        }
        return ['success' => false, 'message' => "Brevo HTTP {$code}: " . $res];
    }

    /**
     * Dispatch email via Resend HTTPS API (Port 443)
     */
    public static function sendViaResend(
        string $apiKey,
        string $fromEmail,
        string $fromName,
        string $toEmail,
        string $subject,
        string $htmlBody,
        string $textBody
    ): array {
        if (!function_exists('curl_init')) {
            return ['success' => false, 'message' => 'cURL extension required for Resend'];
        }
        $payload = json_encode([
            'from' => "{$fromName} <{$fromEmail}>",
            'to' => [$toEmail],
            'subject' => $subject,
            'html' => $htmlBody,
            'text' => $textBody
        ]);
        $ch = curl_init('https://api.resend.com/emails');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . trim($apiKey),
                'Content-Type: application/json'
            ],
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_TIMEOUT => 9
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code >= 200 && $code < 300) {
            return ['success' => true, 'message' => 'Email sent via Resend HTTPS API'];
        }
        return ['success' => false, 'message' => "Resend HTTP {$code}: " . $res];
    }

    /**
     * Audit log helper for emails
     */
    /**
     * Send Branded Checkout Verification OTP Email to Customer's Registered Email
     */
    public static function sendCheckoutOtpEmail(
        string $recipientEmail,
        string $recipientName,
        string $otpCode
    ): array {
        $recipientEmail = strtolower(trim($recipientEmail));
        if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid registered email address.'];
        }
        $smtpUser = trim((string)env('SMTP_USER', env('MAIL_USERNAME', '')));
        $smtpPass = trim((string)env('SMTP_PASS', env('MAIL_PASSWORD', '')));
        if ($smtpUser === '' || $smtpPass === '') {
            return ['success' => false, 'message' => 'SMTP email credentials are not configured in .env.'];
        }

        $safeOtp = htmlspecialchars($otpCode, ENT_QUOTES, 'UTF-8');
        $year = date('Y');
        $subject = 'Your Thread & Tale Checkout Verification Code';

        $htmlBody = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{$subject}</title>
</head>
<body style="margin:0; padding:0; background-color:#F8F5EF; font-family:'Inter', 'Helvetica Neue', Arial, sans-serif; color:#30251F;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#F8F5EF; padding:28px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:560px; background:#FFFFFF; border-radius:18px; overflow:hidden; border:1px solid #D6B77A;">
          <tr>
            <td style="background:#30251F; padding:24px 20px; text-align:center;">
              <h1 style="margin:0; font-family:'Playfair Display', Georgia, serif; font-size:21px; font-weight:700; color:#D6B77A; letter-spacing:0.1em; text-transform:uppercase;">
                THREAD &amp; TALE &ndash; HAUTE COUTURE
              </h1>
            </td>
          </tr>
          <tr>
            <td style="padding:30px 26px;">
              <p style="font-size:15px; font-weight:600; color:#30251F; margin:0 0 12px 0;">Hello Customer,</p>
              <p style="font-size:14px; line-height:1.6; color:#4A3B32; margin:0 0 20px 0;">
                Your verification code for completing your Thread &amp; Tale checkout is:
              </p>
              <div style="background:#F8F5EF; border:1.5px solid #D6B77A; border-radius:14px; padding:18px; text-align:center; margin:0 0 22px 0;">
                <span style="font-family:'Courier New', monospace; font-size:32px; font-weight:800; letter-spacing:8px; color:#30251F;">{$safeOtp}</span>
              </div>
              <p style="font-size:13.5px; line-height:1.6; color:#4A3B32; margin:0 0 8px 0;">
                This OTP is valid for <strong>5 minutes</strong>.
              </p>
              <p style="font-size:13.5px; line-height:1.6; color:#4A3B32; margin:0 0 8px 0;">
                Please do not share this verification code with anyone.
              </p>
              <p style="font-size:13px; line-height:1.6; color:#6B625A; margin:0 0 22px 0;">
                If you did not request this verification code, you can safely ignore this email.
              </p>
              <p style="font-size:14px; color:#30251F; margin:0;">
                Regards,<br>
                <strong>Thread &amp; Tale Team</strong>
              </p>
            </td>
          </tr>
          <tr>
            <td style="background:#F8F5EF; border-top:1px solid #E9DFD0; padding:14px 20px; text-align:center; font-size:11.5px; color:#6B625A;">
              &copy; {$year} Thread &amp; Tale &ndash; Haute Couture. All rights reserved.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;

        $plainText = "Hello Customer,\n\nYour verification code for completing your Thread & Tale checkout is:\n{$otpCode}\n\nThis OTP is valid for 5 minutes.\nPlease do not share this verification code with anyone.\nIf you did not request this verification code, you can safely ignore this email.\n\nRegards,\nThread & Tale Team";

        return self::sendMail($recipientEmail, $recipientName ?: 'Customer', $subject, $htmlBody, $plainText);
    }

    /**
     * Send a clean Wishlist Confirmation email with ONLY Product Image, Name, and Price
     */
    public static function sendWishlistEmail(
        string $recipientEmail,
        string $recipientName,
        array $product
    ): array {
        $productName = trim((string)($product['name'] ?? 'Luxury Apparel'));
        $productPrice = (float)($product['price'] ?? 0);
        $rawImage = trim((string)($product['image'] ?? ($product['image_url'] ?? '')));

        // Ensure image URL is accessible outside localhost where possible, with graceful fallback
        $productImage = $rawImage;
        if ($productImage === '' || preg_match('#^https?://(?:localhost|127\.0\.0\.1)(?::\d+)?/#i', $productImage)) {
            $appUrl = rtrim((string)env('APP_URL', ''), '/');
            if ($appUrl !== '' && !preg_match('#^https?://(?:localhost|127\.0\.0\.1)#i', $appUrl) && $rawImage !== '') {
                $relPath = preg_replace('#^https?://(?:localhost|127\.0\.0\.1)(?::\d+)?(?:/s_website)?/#i', '', $rawImage);
                $productImage = $appUrl . '/' . ltrim($relPath, '/');
            }
        }

        $subject = "Your Product Has Been Added to Your Wishlist | Thread & Tale";
        $htmlBody = self::buildWishlistEmailHtml(
            $productName,
            $productPrice,
            $productImage
        );
        $formattedPrice = '₹' . number_format($productPrice);
        $plainText = "Hello,\n\nYour selected product has been added to your Thread & Tale wishlist.\n\nProduct Name: {$productName}\nPrice: {$formattedPrice}\n\nThank you for choosing Thread & Tale.";

        return self::sendMail($recipientEmail, $recipientName, $subject, $htmlBody, $plainText);
    }

    /**
     * Build clean, minimal HTML template for Wishlist Email (Image, Name, Price ONLY)
     */
    private static function buildWishlistEmailHtml(
        string $productName,
        float $productPrice,
        string $productImage
    ): string {
        $year = date('Y');
        $safeProduct = htmlspecialchars($productName, ENT_QUOTES, 'UTF-8');
        $safeImage = htmlspecialchars($productImage, ENT_QUOTES, 'UTF-8');
        $formattedPrice = '₹' . number_format($productPrice);

        $logoUrl = asset('assets/images/logo.jpg');
        $appUrl = rtrim((string)env('APP_URL', ''), '/');
        if ($appUrl !== '' && !preg_match('#^https?://(?:localhost|127\.0\.0\.1)#i', $appUrl)) {
            $logoUrl = $appUrl . '/assets/images/logo.jpg';
        }
        $safeLogo = htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8');

        $imageBlock = $safeImage !== ''
            ? "<img src=\"{$safeImage}\" alt=\"{$safeProduct}\" width=\"220\" style=\"max-width:220px; width:100%; height:auto; border-radius:12px; display:block; margin:0 auto; object-fit:cover; border:1px solid #E9DFD0;\">"
            : "<div style=\"padding:24px; background:#E9DFD0; border-radius:12px; color:#30251F; font-size:13px; font-weight:600;\">Thread &amp; Tale Couture Piece</div>";

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Your Product Has Been Added to Your Wishlist | Thread &amp; Tale</title>
</head>
<body style="margin:0; padding:0; background-color:#F8F5EF; font-family:'Helvetica Neue', Arial, sans-serif; color:#30251F;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#F8F5EF; padding:28px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:560px; background:#FFFFFF; border-radius:18px; overflow:hidden; border:1px solid #D6B77A;">
          <tr>
            <td style="background:#30251F; padding:22px 20px; text-align:center;">
              <img src="{$safeLogo}" alt="Thread &amp; Tale" width="44" height="44" style="border-radius:50%; border:2px solid #D6B77A; object-fit:cover; margin-bottom:8px;">
              <h1 style="margin:0; font-family:'Georgia', serif; font-size:22px; font-weight:700; color:#D6B77A; letter-spacing:0.08em; text-transform:uppercase;">
                Thread &amp; Tale
              </h1>
            </td>
          </tr>
          <tr>
            <td style="padding:28px 24px; text-align:center;">
              <p style="font-size:15px; color:#30251F; margin:0 0 8px 0; font-weight:600;">Hello,</p>
              <p style="font-size:14px; line-height:1.6; color:#5A493F; margin:0 0 22px 0;">
                Your selected product has been added to your Thread &amp; Tale wishlist.
              </p>

              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#F8F5EF; border:1px solid #E9DFD0; border-radius:14px; margin-bottom:22px;">
                <tr>
                  <td align="center" style="padding:20px 18px 10px 18px;">
                    {$imageBlock}
                  </td>
                </tr>
                <tr>
                  <td style="padding:10px 20px 20px 20px; text-align:center;">
                    <p style="margin:6px 0 4px 0; font-family:'Georgia', serif; font-size:18px; font-weight:700; color:#30251F;">
                      {$safeProduct}
                    </p>
                    <p style="margin:0; font-size:19px; font-weight:800; color:#9A7738;">
                      {$formattedPrice}
                    </p>
                  </td>
                </tr>
              </table>

              <p style="font-size:14px; color:#30251F; margin:0; font-weight:600;">
                Thank you for choosing Thread &amp; Tale.
              </p>
            </td>
          </tr>
          <tr>
            <td style="background:#F8F5EF; border-top:1px solid #E9DFD0; padding:16px 20px; text-align:center; font-size:11.5px; color:#77716B;">
              &copy; {$year} Thread &amp; Tale. All rights reserved.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
    }


    /**
     * Send Out of Stock / Low Stock Alert Email to Registered Administrator
     * Triggers automatically when size stock drops below 5 (or 0)
     */
    public static function sendLowStockAlertEmail(
        string $productName,
        string $sizeName,
        int $stockRemaining,
        string $productImageUrl = '',
        string $colorName = ''
    ): array {
        $cfg = self::getConfig();
        $adminEmail = $cfg['admin_registered_email'] ?? 'threadtale280@gmail.com';
        $adminName = 'Administrator';

        $isOutOfStock = ($stockRemaining <= 0);
        $statusText = $isOutOfStock ? 'OUT OF STOCK' : 'LOW STOCK ALERT (< 5)';
        $badgeColor = $isOutOfStock ? '#DC2626' : '#F59E0B';

        $subject = "🚨 {$statusText}: {$productName} (Size {$sizeName}) is {$statusText}";
        $htmlBody = self::buildLowStockEmailHtml($adminName, $productName, $sizeName, $stockRemaining, $productImageUrl, $colorName, $isOutOfStock);
        $plainText = "URGENT INVENTORY ALERT:
Product: {$productName}
Size: {$sizeName}
Color: {$colorName}
Stock Remaining: {$stockRemaining}
Status: {$statusText}

Please restock immediately in Thread & Tale Admin Portal.";

        return self::sendMail($adminEmail, $adminName, $subject, $htmlBody, $plainText);
    }

    /**
     * HTML Template for Low Stock / Out of Stock Alert
     */
    private static function buildLowStockEmailHtml(
        string $adminName,
        string $productName,
        string $sizeName,
        int $stockRemaining,
        string $productImageUrl,
        string $colorName,
        bool $isOutOfStock
    ): string {
        $year = date('Y');
        $imgTag = !empty($productImageUrl) 
            ? '<img src="' . htmlspecialchars($productImageUrl) . '" alt="' . htmlspecialchars($productName) . '" style="width:120px; height:120px; object-fit:cover; border-radius:12px; border:1.5px solid #E5B869; display:block; margin:0 auto 16px;">'
            : '';
        $statusBadge = $isOutOfStock ? 'OUT OF STOCK (0 Items)' : "CRITICAL LOW STOCK ({$stockRemaining} Left)";
        $badgeBg = $isOutOfStock ? 'rgba(239, 68, 68, 0.2)' : 'rgba(245, 158, 11, 0.2)';
        $badgeColor = $isOutOfStock ? '#EF4444' : '#F59E0B';
        $colorInfo = !empty($colorName) ? "<p style='margin:4px 0; color:#CBD5E1;'><strong>Color Variant:</strong> " . htmlspecialchars($colorName) . "</p>" : "";

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Inventory Alert</title>
</head>
<body style="margin:0; padding:0; background:#0B0711; font-family:'Plus Jakarta Sans', Arial, sans-serif; color:#E2E8F0;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#0B0711; padding:30px 10px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:540px; background:linear-gradient(145deg, #181024 0%, #0F0A18 100%); border-radius:18px; border:1.5px solid rgba(229, 184, 105, 0.4); box-shadow:0 20px 50px rgba(0,0,0,0.7); overflow:hidden;">
          <tr>
            <td style="padding:24px 20px 18px; text-align:center; background:radial-gradient(circle at 50% 0%, rgba(229,184,105,0.2) 0%, transparent 75%); border-bottom:1px solid rgba(229,184,105,0.2);">
              <h1 style="margin:0; font-size:20px; letter-spacing:2px; color:#FDE68A; text-transform:uppercase;">THREAD &amp; TALE</h1>
              <div style="font-size:11px; letter-spacing:3px; color:#E5B869; text-transform:uppercase; margin-top:4px;">Inventory Intelligence Alert</div>
            </td>
          </tr>
          <tr>
            <td style="padding:28px 24px; text-align:center;">
              <div style="display:inline-block; padding:6px 18px; border-radius:50px; background:{$badgeBg}; border:1px solid {$badgeColor}; color:{$badgeColor}; font-weight:800; font-size:12px; letter-spacing:1px; margin-bottom:18px;">
                ⚠️ {$statusBadge}
              </div>
              {$imgTag}
              <h2 style="margin:0 0 8px 0; font-size:20px; color:#FFFFFF;">{$productName}</h2>
              <div style="background:rgba(255,255,255,0.05); border:1px solid rgba(229,184,105,0.25); border-radius:12px; padding:16px; margin:16px 0; text-align:left; font-size:13.5px;">
                <p style="margin:4px 0; color:#CBD5E1;"><strong>Product Name:</strong> {$productName}</p>
                <p style="margin:4px 0; color:#CBD5E1;"><strong>Size:</strong> <span style="display:inline-block; padding:2px 8px; border-radius:4px; background:#E5B869; color:#0F0A18; font-weight:800;">{$sizeName}</span></p>
                {$colorInfo}
                <p style="margin:4px 0; color:#CBD5E1;"><strong>Remaining Stock:</strong> <span style="color:{$badgeColor}; font-weight:800; font-size:16px;">{$stockRemaining} Units</span></p>
                <p style="margin:4px 0; color:#94A3B8; font-size:12px;">Stock dropped below minimum threshold (5 units). This size is now automatically marked as Low Stock / Disabled for customers.</p>
              </div>
              <p style="color:#A1A1AA; font-size:12.5px; line-height:1.6; margin:16px 0;">
                Please replenish the inventory in the Admin Dashboard to keep purchases uninterrupted.
              </p>
              <a href="https://thread-and-tale-backend-v41h.onrender.com/admin/inventory.php" style="display:inline-block; background:linear-gradient(135deg, #FDE68A 0%, #E5B869 60%, #B3822E 100%); color:#0B0711; padding:12px 28px; border-radius:50px; text-decoration:none; font-weight:800; font-size:13px; box-shadow:0 6px 20px rgba(229,184,105,0.35);">
                Manage Inventory &rarr;
              </a>
            </td>
          </tr>
          <tr>
            <td style="background:#07040B; padding:16px 20px; text-align:center; font-size:11px; color:#64748B; border-top:1px solid rgba(229,184,105,0.15);">
              &copy; {$year} Thread &amp; Tale Haute Couture &bull; Automated Atelier Inventory System
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
    }

    /**
     * Send Customer Contact Us Enquiry email directly to threadtale280@gmail.com
     */
    public static function sendContactEnquiry(
        string $customerName, 
        string $customerEmail, 
        string $customerPhone, 
        string $subject, 
        string $message
    ): array {
        $toEmail = 'threadtale280@gmail.com';
        $toName = 'Thread & Tale Concierge';
        $dateTime = date('d M Y, h:i A T');
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $cleanSubject = trim($subject) !== '' ? trim($subject) : 'General Inquiry';
        $emailSubject = "Thread & Tale – New Contact Enquiry: " . $cleanSubject;

        $htmlBody = self::buildContactEmailHtml($customerName, $customerEmail, $customerPhone, $cleanSubject, $message, $dateTime, $ip);
        $plainText = "Thread & Tale – New Contact Enquiry\n\n" .
                     "Customer Name: {$customerName}\n" .
                     "Customer Email: {$customerEmail}\n" .
                     (!empty($customerPhone) ? "Phone Number: {$customerPhone}\n" : "") .
                     "Subject: {$cleanSubject}\n" .
                     "Location: Sihor, Bhavnagar, Gujarat\n" .
                     "Submission Date/Time: {$dateTime}\n" .
                     "IP Address: {$ip}\n\n" .
                     "Message:\n{$message}\n";

        return self::sendMail($toEmail, $toName, $emailSubject, $htmlBody, $plainText);
    }

    /**
     * Build rich HTML template for Customer Contact Us Enquiry Email
     * Sent to threadandtale280@gmail.com
     */
    public static function buildContactEmailHtml(
        string $customerName, 
        string $customerEmail, 
        string $customerPhone, 
        string $subject, 
        string $message, 
        string $dateTime, 
        string $ip
    ): string {
        $cName = htmlspecialchars($customerName);
        $cEmail = htmlspecialchars($customerEmail);
        $cPhone = htmlspecialchars($customerPhone);
        $cSub = htmlspecialchars($subject);
        $cMsg = nl2br(htmlspecialchars($message));
        $cDate = htmlspecialchars($dateTime);
        $cIp = htmlspecialchars($ip);

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thread &amp; Tale – New Contact Enquiry</title>
</head>
<body style="margin:0; padding:0; background-color:#05080F; font-family:'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#E2E8F0;">
    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background-color:#05080F; min-height:100vh; padding:30px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="max-width:580px; background:linear-gradient(165deg, #0C1322 0%, #070B14 100%); border:1px solid rgba(212, 175, 55, 0.4); border-radius:18px; box-shadow:0 20px 50px rgba(0,0,0,0.65), 0 0 35px rgba(212,175,55,0.18); overflow:hidden;">
                    <!-- Header with Real Brand Logo -->
                    <tr>
                        <td align="center" style="padding:32px 25px 20px; background:radial-gradient(circle at 50% 0%, rgba(212,175,55,0.22) 0%, transparent 70%); border-bottom:1px solid rgba(212,175,55,0.2);">
                            <div style="margin:0 auto 12px; width:72px; height:72px; border-radius:50%; border:2px solid #D4AF37; box-shadow:0 0 20px rgba(212,175,55,0.45); overflow:hidden; background:#070B14;">
                                <img src="cid:threadtale_logo" alt="Thread &amp; Tale" width="72" height="72" style="display:block; width:72px; height:72px; border-radius:50%; object-fit:cover;">
                            </div>
                            <h1 style="margin:0 0 4px; font-size:22px; font-weight:700; color:#F3E5AB; letter-spacing:3px; text-transform:uppercase;">Thread &amp; Tale</h1>
                            <p style="margin:0; font-size:11px; letter-spacing:3px; color:#D4AF37; text-transform:uppercase; font-weight:500;">Haute Couture Concierge</p>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td style="padding:28px 26px 24px;">
                            <div style="display:inline-block; padding:4px 14px; background:rgba(212,175,55,0.12); border:1px solid rgba(212,175,55,0.4); border-radius:20px; font-size:11px; font-weight:700; color:#F3E5AB; letter-spacing:1px; text-transform:uppercase; margin-bottom:14px;">
                                ✉️ New Patron Inquiry
                            </div>
                            <h2 style="margin:0 0 16px; font-size:19px; font-weight:600; color:#FFFFFF;">Customer Contact Submission</h2>

                            <!-- Contact Meta Table -->
                            <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background:#080C16; border:1px solid rgba(212,175,55,0.3); border-radius:12px; margin-bottom:20px; border-collapse:collapse;">
                                <tr>
                                    <td style="padding:12px 16px; border-bottom:1px solid rgba(212,175,55,0.15); color:#94A3B8; font-size:12px; width:130px; text-transform:uppercase; letter-spacing:0.5px;">Customer Name</td>
                                    <td style="padding:12px 16px; border-bottom:1px solid rgba(212,175,55,0.15); color:#FFFFFF; font-size:14px; font-weight:600;">{$cName}</td>
                                </tr>
                                <tr>
                                    <td style="padding:12px 16px; border-bottom:1px solid rgba(212,175,55,0.15); color:#94A3B8; font-size:12px; text-transform:uppercase; letter-spacing:0.5px;">Email Address</td>
                                    <td style="padding:12px 16px; border-bottom:1px solid rgba(212,175,55,0.15); font-size:14px; font-weight:600;"><a href="mailto:{$cEmail}" style="color:#ECC880; text-decoration:none;">{$cEmail}</a></td>
                                </tr>
                                <tr>
                                    <td style="padding:12px 16px; border-bottom:1px solid rgba(212,175,55,0.15); color:#94A3B8; font-size:12px; text-transform:uppercase; letter-spacing:0.5px;">Phone Number</td>
                                    <td style="padding:12px 16px; border-bottom:1px solid rgba(212,175,55,0.15); font-size:14px; font-weight:600;"><a href="tel:{$cPhone}" style="color:#ECC880; text-decoration:none;">{$cPhone}</a></td>
                                </tr>
                                <tr>
                                    <td style="padding:12px 16px; border-bottom:1px solid rgba(212,175,55,0.15); color:#94A3B8; font-size:12px; text-transform:uppercase; letter-spacing:0.5px;">Subject / Reason</td>
                                    <td style="padding:12px 16px; border-bottom:1px solid rgba(212,175,55,0.15); color:#F3E5AB; font-size:14px; font-weight:700;">{$cSub}</td>
                                </tr>
                                <tr>
                                    <td style="padding:12px 16px; color:#94A3B8; font-size:12px; text-transform:uppercase; letter-spacing:0.5px;">Date &amp; Time</td>
                                    <td style="padding:12px 16px; color:#CBD5E1; font-size:13px;">{$cDate} (IP: {$cIp})</td>
                                </tr>
                            </table>

                            <!-- Complete Message Box -->
                            <div style="background:#080C16; border-left:3px solid #D4AF37; border-radius:0 12px 12px 0; padding:16px 18px; margin-bottom:20px;">
                                <div style="font-size:11px; text-transform:uppercase; letter-spacing:1px; color:#D4AF37; font-weight:700; margin-bottom:8px;">Customer Message:</div>
                                <div style="font-size:14px; line-height:1.7; color:#F1F5F9;">{$cMsg}</div>
                            </div>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td align="center" style="padding:16px 25px; background:#04070D; border-top:1px solid rgba(212,175,55,0.15); font-size:11px; color:#475569;">
                            <div style="color:#D4AF37; margin-bottom:4px; font-size:11.5px; letter-spacing:1px;">&copy; 2026 Thread &amp; Tale Haute Couture Concierge &bull; Sihor, Bhavnagar</div>
                            <div>Recipient: threadtale280@gmail.com</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
    }

    private static function logMailActivity(string $recipient, string $subject, string $status, string $message): void {
        $logLine = sprintf(
            "[%s] [%s] TO: %s | SUBJ: %s | MSG: %s\n",
            date('Y-m-d H:i:s'),
            $status,
            $recipient,
            $subject,
            $message
        );
        $logFile = dirname(__DIR__) . '/logs/mail.log';
        @file_put_contents($logFile, $logLine, FILE_APPEND | LOCK_EX);

        // Also log to MongoDB Atlas if available
        try {
            require_once dirname(__DIR__) . '/services/MongoDBService.php';
            $mongo = MongoDBService::getInstance();
            if ($mongo->isConnected()) {
                $mongo->insertOne('mail_logs', [
                    'recipient' => $recipient,
                    'subject' => $subject,
                    'status' => $status,
                    'message' => $message,
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }
        } catch (\Throwable $e) {}
    }
}
