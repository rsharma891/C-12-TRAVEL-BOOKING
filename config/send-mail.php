<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once '../PHPMailer/src/Exception.php';
require_once '../PHPMailer/src/PHPMailer.php';
require_once '../PHPMailer/src/SMTP.php';

function sendOtpMail($to, $otp)
{
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'ravishankersharma808331@gmail.com';   // your gmail
        $mail->Password   = 'ozgy vzzc nxsg ctpz';      // your gmail app password
        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;

        $mail->setFrom('ravishankersharma808331@gmail.com', 'Travelmate');
        $mail->addAddress($to);

        $mail->isHTML(true);
        $mail->Subject = 'OTP for Forgot Password';
        $mail->Body = "
                <div style='font-family: Arial, sans-serif; max-width: 650px; margin: auto; border: 1px solid #ddd; border-radius: 10px; overflow: hidden; background: #ffffff;'>

                    <div style='background: linear-gradient(135deg, #0f172a, #1e3a8a); color: #fff; padding: 20px; text-align: center;'>
                        <h2 style='margin: 0;'>🔐 Password Reset OTP</h2>
                    </div>

                    <div style='padding: 20px; color: #333;'>

                        <p>Hello,</p>
                        <p>You requested to reset your password for <strong>Travelmate</strong>.</p>

                        <div style='margin: 25px 0; text-align: center;'>
                            <p style='margin-bottom: 10px;'>Your OTP is:</p>
                            <div style='display: inline-block; padding: 15px 25px; font-size: 24px; font-weight: bold; letter-spacing: 5px; background: #f1f5f9; border: 2px dashed #1e3a8a; border-radius: 8px; color: #1e3a8a;'>
                                $otp
                            </div>
                        </div>

                        <p style='text-align: center; color: #555;'>
                            This OTP is valid for <strong>1 minute</strong>.
                        </p>

                        <div style='margin-top: 25px; padding: 15px; background: #fff3cd; border: 1px solid #ffeeba; border-radius: 8px; color: #856404;'>
                            ⚠️ Do not share this OTP with anyone. If you did not request this, please ignore this email.
                        </div>

                        <p style='margin-top: 25px;'>Thank you,<br><strong>Book My Library</strong></p>

                    </div>
                </div>
                ";

        return $mail->send();
    } catch (Exception $e) {
        return false;
    }
}
