<?php
/**
 * Email Sending Module - TravelMate
 * Uses PHPMailer for reliable SMTP email delivery
 * Configuration: config/email.php
 */

require_once __DIR__ . '/../config/email.php';

/**
 * Core function to send emails via PHPMailer + Gmail SMTP
 * 
 * @param string $to      Recipient email address
 * @param string $subject Email subject
 * @param string $htmlBody HTML-formatted email body
 * @return bool True if sent successfully, false otherwise
 */
function sendMail($to, $subject, $htmlBody) {
    
    // Global email sending flag (for development/testing)
    if (!SEND_EMAILS_ENABLED) {
        error_log("Email sending disabled. Email to $to would have subject: $subject");
        return false;
    }

    try {
        // Load PHPMailer
        $vendorPath = __DIR__ . '/../vendor/autoload.php';
        
        if (!file_exists($vendorPath)) {
            // Fallback: Try to load PHPMailer classes directly from attached folder
            $phpMailerPath = __DIR__ . '/../PHPMailer/src/PHPMailer.php';
            if (!file_exists($phpMailerPath)) {
                error_log("PHPMailer library not found at: $phpMailerPath");
                return false;
            }
            
            // Load PHPMailer classes manually
            require_once $phpMailerPath;
            require_once __DIR__ . '/../PHPMailer/src/Exception.php';
            require_once __DIR__ . '/../PHPMailer/src/SMTP.php';
        } else {
            require_once $vendorPath;
        }

        // Create mail instance using fully qualified namespace
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        
        // ===== SMTP Configuration =====
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;           // smtp.gmail.com
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USERNAME;       // Gmail address
        $mail->Password   = MAIL_PASSWORD;       // App Password (16 chars)
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;  // STARTTLS for port 587
        $mail->Port       = MAIL_PORT;           // 587 for TLS

        // ===== Message Configuration =====
        $mail->setFrom(MAIL_FROM_ADDRESS, MAIL_FROM_NAME);
        $mail->addAddress($to);
        
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        
        // Set alt text body (for clients that don't support HTML)
        $mail->AltBody = strip_tags($htmlBody);

        // Send the email
        $mail->send();
        
        error_log("✅ Email sent successfully to: $to (Subject: $subject)");
        return true;

    } catch (\PHPMailer\PHPMailer\Exception $e) {
        error_log("❌ Email sending failed to $to");
        error_log("Error: " . (isset($mail) ? $mail->ErrorInfo : $e->getMessage()));
        return false;
    }
}

/**
 * Backward compatibility wrapper
 */
function sendEmail($to, $subject, $body) {
    return sendMail($to, $subject, $body);
}

// ─────────────────────────────────────────────────────────────
// ACTIVATION EMAIL
// ─────────────────────────────────────────────────────────────

/**
 * Send account activation email with a token link.
 *
 * @param string $toEmail    Recipient email
 * @param string $toName     Recipient name
 * @param string $activationLink Full URL of the activation link
 * @return bool              True if sent successfully
 */
function sendActivationEmail(string $toEmail, string $toName, string $activationLink): bool {
    $subject = 'Activate Your TravelMate Account ✈️';
    $safeName = htmlspecialchars($toName, ENT_QUOTES, 'UTF-8');
    $safeLink = htmlspecialchars($activationLink, ENT_QUOTES, 'UTF-8');

    $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#0f0f1a;font-family:'Segoe UI',Arial,sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#0f0f1a;padding:40px 20px;">
    <tr><td align="center">
      <table width="600" cellpadding="0" cellspacing="0" style="background:#1a1a2e;border-radius:16px;overflow:hidden;border:1px solid rgba(233,69,96,0.2);">
        <!-- Header -->
        <tr><td style="background:linear-gradient(135deg,#e94560,#c23152);padding:36px 32px;text-align:center;">
          <h1 style="margin:0;color:#fff;font-size:26px;font-weight:800;letter-spacing:-0.5px;">✈️ TravelMate</h1>
          <p style="margin:8px 0 0;color:rgba(255,255,255,0.85);font-size:14px;">Your Adventure Awaits</p>
        </td></tr>
        <!-- Body -->
        <tr><td style="padding:40px 36px;">
          <h2 style="color:#fff;margin:0 0 16px;font-size:22px;">👋 Hi {$safeName}!</h2>
          <p style="color:rgba(255,255,255,0.75);line-height:1.7;margin:0 0 20px;">
            Welcome to TravelMate! You're one step away from unlocking amazing travel deals.
            Click the button below to activate your account.
          </p>
          <div style="text-align:center;margin:32px 0;">
            <a href="{$safeLink}"
               style="background:linear-gradient(135deg,#e94560,#c23152);color:#fff;text-decoration:none;
                      padding:16px 40px;border-radius:50px;font-weight:700;font-size:16px;
                      display:inline-block;letter-spacing:0.3px;box-shadow:0 8px 25px rgba(233,69,96,0.4);">
              ✅ Activate My Account
            </a>
          </div>
          <p style="color:rgba(255,255,255,0.45);font-size:12px;line-height:1.6;margin:24px 0 0;">
            Or copy this link into your browser:<br>
            <a href="{$safeLink}" style="color:#e94560;word-break:break-all;">{$activationLink}</a>
          </p>
          <p style="color:rgba(255,255,255,0.45);font-size:12px;margin-top:16px;">
            If you didn't create an account, you can safely ignore this email.
          </p>
        </td></tr>
        <!-- Footer -->
        <tr><td style="background:#111124;padding:20px 32px;text-align:center;border-top:1px solid rgba(255,255,255,0.06);">
          <p style="color:rgba(255,255,255,0.3);font-size:12px;margin:0;">
            © 2026 TravelMate. All rights reserved.
          </p>
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;

    return sendMail($toEmail, $subject, $html);
}

// ─────────────────────────────────────────────────────────────
// OTP EMAIL
// ─────────────────────────────────────────────────────────────

/**
 * Send password reset OTP via email.
 *
 * @param string $toEmail  Recipient email
 * @param string $toName   Recipient name
 * @param string $otp      6-digit OTP code
 * @return bool            True if sent successfully
 */
function sendOTPEmail(string $toEmail, string $toName, string $otp): bool {
    $subject = 'Your TravelMate Password Reset OTP 🔐';
    $safeName = htmlspecialchars($toName, ENT_QUOTES, 'UTF-8');

    $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#0f0f1a;font-family:'Segoe UI',Arial,sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#0f0f1a;padding:40px 20px;">
    <tr><td align="center">
      <table width="600" cellpadding="0" cellspacing="0" style="background:#1a1a2e;border-radius:16px;overflow:hidden;border:1px solid rgba(233,69,96,0.2);">
        <!-- Header -->
        <tr><td style="background:linear-gradient(135deg,#e94560,#c23152);padding:36px 32px;text-align:center;">
          <h1 style="margin:0;color:#fff;font-size:26px;font-weight:800;">🔐 Password Reset</h1>
          <p style="margin:8px 0 0;color:rgba(255,255,255,0.85);font-size:14px;">TravelMate Security</p>
        </td></tr>
        <!-- Body -->
        <tr><td style="padding:40px 36px;text-align:center;">
          <h2 style="color:#fff;margin:0 0 12px;font-size:20px;text-align:left;">Hi {$safeName},</h2>
          <p style="color:rgba(255,255,255,0.75);line-height:1.7;margin:0 0 28px;text-align:left;">
            We received a request to reset your TravelMate password.
            Use the OTP below — it expires in <strong style="color:#e94560;">10 minutes</strong>.
          </p>
          <!-- OTP Box -->
          <div style="background:rgba(233,69,96,0.08);border:2px dashed rgba(233,69,96,0.4);border-radius:16px;padding:28px 32px;margin:0 auto 28px;display:inline-block;">
            <p style="color:rgba(255,255,255,0.5);font-size:12px;margin:0 0 12px;text-transform:uppercase;letter-spacing:2px;">Your OTP Code</p>
            <div style="font-size:48px;font-weight:900;letter-spacing:12px;color:#e94560;font-family:'Courier New',monospace;">{$otp}</div>
            <p style="color:rgba(255,255,255,0.4);font-size:11px;margin:12px 0 0;">Valid for 10 minutes only</p>
          </div>
          <p style="color:rgba(255,255,255,0.5);font-size:13px;margin:0;text-align:left;">
            ⚠️ Never share this OTP with anyone. TravelMate will never ask for it.
          </p>
          <p style="color:rgba(255,255,255,0.4);font-size:12px;margin:16px 0 0;text-align:left;">
            If you didn't request a password reset, please ignore this email and your account remains secure.
          </p>
        </td></tr>
        <!-- Footer -->
        <tr><td style="background:#111124;padding:20px 32px;text-align:center;border-top:1px solid rgba(255,255,255,0.06);">
          <p style="color:rgba(255,255,255,0.3);font-size:12px;margin:0;">
            © 2026 TravelMate. All rights reserved.
          </p>
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;

    return sendMail($toEmail, $subject, $html);
}

