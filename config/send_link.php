<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once '../PHPMailer/src/Exception.php';
require_once '../PHPMailer/src/PHPMailer.php';
require_once '../PHPMailer/src/SMTP.php';

/**
 * Send Account Activation Email with a clickable activation link.
 *
 * @param string $name           User's full name
 * @param string $email          User's email address
 * @param string $activationLink Full activation URL
 * @return bool  true on success, false on failure
 */
function sendActivationEmail($name, $email, $activationLink)
{
    $mail = new PHPMailer(true);

    try {
        // ── SMTP Config ───────────────────────────────────────────────────────
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'ravishankersharma808331@gmail.com';
        $mail->Password = 'ozgy vzzc nxsg ctpz';
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        // ── From / To ─────────────────────────────────────────────────────────
        $mail->setFrom('ravishankersharma808331@gmail.com', 'TravelMate');
        $mail->addAddress($email, $name);

        // ── Content ───────────────────────────────────────────────────────────
        $mail->isHTML(true);
        $mail->Subject = 'Activate Your TravelMate Account';

        $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $safeLink = htmlspecialchars($activationLink, ENT_QUOTES, 'UTF-8');

        $mail->Body = "
        <!DOCTYPE html>
        <html lang='en'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Activate Your Account</title>
        </head>
        <body style='margin:0;padding:0;background:#f0f4f8;font-family:Arial,Helvetica,sans-serif;'>
            <table width='100%' cellpadding='0' cellspacing='0' style='background:#f0f4f8;padding:40px 0;'>
                <tr>
                    <td align='center'>
                        <table width='600' cellpadding='0' cellspacing='0' style='background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,0.08);'>

                            <!-- Header -->
                            <tr>
                                <td style='background:linear-gradient(135deg,#1a1a2e 0%,#16213e 60%,#0f3460 100%);padding:40px 40px 30px;text-align:center;'>
                                    <div style='font-size:36px;margin-bottom:10px;'>✈️</div>
                                    <h1 style='margin:0;color:#ffffff;font-size:26px;font-weight:700;letter-spacing:1px;'>TravelMate</h1>
                                    <p style='margin:6px 0 0;color:rgba(255,255,255,0.65);font-size:13px;letter-spacing:2px;text-transform:uppercase;'>Account Activation</p>
                                </td>
                            </tr>

                            <!-- Body -->
                            <tr>
                                <td style='padding:40px;'>
                                    <h2 style='margin:0 0 16px;color:#1a1a2e;font-size:20px;'>Hello, {$safeName}! 👋</h2>
                                    <p style='margin:0 0 12px;color:#555;font-size:15px;line-height:1.7;'>
                                        Welcome aboard! Your TravelMate account has been created successfully.
                                    </p>
                                    <p style='margin:0 0 28px;color:#555;font-size:15px;line-height:1.7;'>
                                        To start booking flights, trains, buses, and more — please click the button below to activate your account:
                                    </p>

                                    <!-- CTA Button -->
                                    <table width='100%' cellpadding='0' cellspacing='0'>
                                        <tr>
                                            <td align='center' style='padding:10px 0 30px;'>
                                                <a href='{$safeLink}'
                                                   style='display:inline-block;background:linear-gradient(135deg,#e94560,#c23152);color:#ffffff;text-decoration:none;font-size:16px;font-weight:700;padding:16px 44px;border-radius:50px;letter-spacing:0.5px;box-shadow:0 4px 15px rgba(233,69,96,0.4);'>
                                                    ✅ Activate My Account
                                                </a>
                                            </td>
                                        </tr>
                                    </table>

                                    <!-- Divider -->
                                    <hr style='border:none;border-top:1px solid #eee;margin:0 0 24px;'>

                                    <!-- Fallback link -->
                                    <p style='margin:0 0 8px;color:#888;font-size:13px;'>Button not working? Copy and paste this link into your browser:</p>
                                    <p style='margin:0;word-break:break-all;'>
                                        <a href='{$safeLink}' style='color:#e94560;font-size:13px;'>{$safeLink}</a>
                                    </p>
                                </td>
                            </tr>

                            <!-- Info Banner -->
                            <tr>
                                <td style='background:#f8fafc;border-top:1px solid #eef2f7;padding:24px 40px;'>
                                    <table width='100%' cellpadding='0' cellspacing='0'>
                                        <tr>
                                            <td width='40' valign='top' style='padding-right:14px;font-size:22px;'>⚠️</td>
                                            <td>
                                                <p style='margin:0;color:#666;font-size:13px;line-height:1.6;'>
                                                    If you did not create an account with TravelMate, you can safely ignore this email.
                                                    This link is valid for <strong>24 hours</strong>.
                                                </p>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>

                            <!-- Footer -->
                            <tr>
                                <td style='background:#1a1a2e;padding:24px 40px;text-align:center;'>
                                    <p style='margin:0 0 6px;color:rgba(255,255,255,0.5);font-size:12px;'>
                                        &copy; 2026 TravelMate. All rights reserved.
                                    </p>
                                    <p style='margin:0;color:rgba(255,255,255,0.35);font-size:12px;'>
                                        Need help? Contact us at <a href='mailto:support@travelmate.com' style='color:#e94560;text-decoration:none;'>support@travelmate.com</a>
                                    </p>
                                </td>
                            </tr>

                        </table>
                    </td>
                </tr>
            </table>
        </body>
        </html>";

        // Plain-text fallback
        $mail->AltBody = "Hello {$safeName},\n\nPlease activate your TravelMate account by visiting the link below:\n\n{$activationLink}\n\nThis link is valid for 24 hours.\n\nIf you did not register, ignore this email.\n\n— TravelMate Team";

        return $mail->send();

    } catch (Exception $e) {
        return false;
    }
}
?>