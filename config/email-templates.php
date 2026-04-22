<?php
/**
 * Email Templates
 * TravelMate - HTML email templates for notifications
 */

/**
 * Welcome email after user registration
 * 
 * @param string $user_name User's name
 * @return string HTML email body
 */
function emailWelcome($user_name) {
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <style>
            body { font-family: 'Arial', sans-serif; background: #f5f5f5; color: #333; }
            .container { max-width: 600px; margin: 20px auto; background: #fff; border-radius: 10px; padding: 0; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            .header { background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%); color: #fff; padding: 30px 20px; text-align: center; }
            .header h1 { margin: 0; font-size: 28px; }
            .content { padding: 30px 20px; }
            .content h2 { color: #1a1a2e; margin-top: 0; }
            .button { display: inline-block; background: linear-gradient(135deg, #e94560, #c23152); color: #fff; padding: 12px 30px; border-radius: 5px; text-decoration: none; margin: 20px 0; }
            .footer { background: #f9f9f9; border-top: 1px solid #eee; padding: 20px; text-align: center; font-size: 12px; color: #999; }
            .highlight { color: #e94560; font-weight: bold; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>✈️ Welcome to TravelMate!</h1>
            </div>
            <div class='content'>
                <h2>Hello {$user_name},</h2>
                <p>Welcome to TravelMate, your one-stop platform for all travel bookings!</p>
                <p>We're excited to have you on board. Whether you're planning a quick city getaway or a cross-country adventure, we've got you covered with:</p>
                <ul>
                    <li>✈️ Flights to destinations worldwide</li>
                    <li>🚂 Train bookings across India</li>
                    <li>🚌 Comfortable bus services</li>
                    <li>🚕 On-demand cab rentals</li>
                    <li>🏨 Luxury hotel stays</li>
                </ul>
                <p>Get started now and explore amazing destinations!</p>
                <a href='https://travelmate.com/frontend/dashboard.php' class='button'>View Dashboard</a>
            </div>
            <div class='footer'>
                <p>&copy; 2026 TravelMate. All rights reserved.<br>Need help? Contact us at support@travelmate.com</p>
            </div>
        </div>
    </body>
    </html>";
}

/**
 * Account activation email
 * 
 * @param string $user_name User's name
 * @param string $activation_link Activation URL
 * @return string HTML email body
 */
function emailActivation($user_name, $activation_link) {
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: 'Arial', sans-serif; background: #f5f5f5; color: #333; }
            .container { max-width: 600px; margin: 20px auto; background: #fff; border-radius: 10px; padding: 0; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            .header { background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%); color: #fff; padding: 30px 20px; text-align: center; }
            .header h1 { margin: 0; font-size: 24px; }
            .content { padding: 30px 20px; text-align: center; }
            .button { display: inline-block; background: #e94560; color: #fff; padding: 12px 30px; border-radius: 5px; text-decoration: none; margin: 20px 0; font-weight: bold; }
            .footer { background: #f9f9f9; border-top: 1px solid #eee; padding: 20px; text-align: center; font-size: 12px; color: #999; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🔒 Account Activation</h1>
            </div>
            <div class='content'>
                <h2>Hi {$user_name},</h2>
                <p>Thank you for registering with TravelMate!</p>
                <p>Please click the button below to activate your account and start booking your next journey.</p>
                <a href='{$activation_link}' class='button'>Activate My Account</a>
                <p style='font-size: 12px; color: #666; margin-top: 20px;'>If the button doesn't work, copy and paste this link into your browser:<br>{$activation_link}</p>
            </div>
            <div class='footer'>
                <p>&copy; 2026 TravelMate. All rights reserved.<br>Support: support@travelmate.com</p>
            </div>
        </div>
    </body>
    </html>";
}

/**
 * Booking confirmation email
 * 
 * @param string $user_name User's name
 * @param string $booking_ref Booking reference number
 * @param string $route_name Route/destination name
 * @param string $booking_date Booking date
 * @param int $passengers Number of passengers
 * @param float $amount Total booking amount
 * @return string HTML email body
 */
function emailBookingConfirmation($user_name, $booking_ref, $route_name, $booking_date, $passengers, $amount) {
    $formatted_amount = number_format($amount, 2);
    $formatted_date = date('F d, Y', strtotime($booking_date));
    
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: 'Arial', sans-serif; background: #f5f5f5; color: #333; }
            .container { max-width: 600px; margin: 20px auto; background: #fff; border-radius: 10px; padding: 0; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            .header { background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%); color: #fff; padding: 30px 20px; text-align: center; }
            .header h1 { margin: 0; font-size: 24px; }
            .content { padding: 30px 20px; }
            .booking-card { background: #f9f9f9; border-left: 4px solid #e94560; padding: 20px; border-radius: 5px; margin: 20px 0; }
            .booking-card p { margin: 10px 0; display: flex; justify-content: space-between; }
            .booking-card strong { color: #1a1a2e; }
            .total { font-size: 18px; font-weight: bold; color: #e94560; border-top: 1px solid #ddd; padding-top: 10px; }
            .button { display: inline-block; background: #e94560; color: #fff; padding: 12px 30px; border-radius: 5px; text-decoration: none; margin: 20px 0; }
            .footer { background: #f9f9f9; border-top: 1px solid #eee; padding: 20px; text-align: center; font-size: 12px; color: #999; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>✅ Booking Confirmed!</h1>
            </div>
            <div class='content'>
                <h2>Hi {$user_name},</h2>
                <p>Your booking has been confirmed successfully. Below are your booking details:</p>
                <div class='booking-card'>
                    <p><span>Booking Reference</span> <strong>{$booking_ref}</strong></p>
                    <p><span>Destination/Route</span> <strong>{$route_name}</strong></p>
                    <p><span>Date</span> <strong>{$formatted_date}</strong></p>
                    <p><span>Number of Passengers</span> <strong>{$passengers}</strong></p>
                    <p class='total'><span>Total Amount</span> <strong>₹{$formatted_amount}</strong></p>
                </div>
                <p>Save your booking reference for check-in and support purposes. You can view and manage your bookings anytime from your dashboard.</p>
                <a href='https://travelmate.com/frontend/dashboard.php' class='button'>View My Bookings</a>
            </div>
            <div class='footer'>
                <p>&copy; 2026 TravelMate. All rights reserved.<br>For support, contact: support@travelmate.com</p>
            </div>
        </div>
    </body>
    </html>";
}

/**
 * Payment receipt email
 * 
 * @param string $user_name User's name
 * @param string $booking_ref Booking reference
 * @param string $payment_id Razorpay payment ID
 * @param float $amount Amount paid
 * @param string $route_name Route name
 * @return string HTML email body
 */
function emailPaymentReceipt($user_name, $booking_ref, $payment_id, $amount, $route_name) {
    $formatted_amount = number_format($amount, 2);
    $receipt_date = date('F d, Y h:i A');
    
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: 'Arial', sans-serif; background: #f5f5f5; color: #333; }
            .container { max-width: 600px; margin: 20px auto; background: #fff; border-radius: 10px; padding: 0; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            .header { background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%); color: #fff; padding: 30px 20px; text-align: center; }
            .header h1 { margin: 0; font-size: 24px; }
            .content { padding: 30px 20px; }
            .receipt { background: #f9f9f9; padding: 20px; border-radius: 5px; margin: 20px 0; border: 1px solid #ddd; }
            .receipt p { margin: 10px 0; display: flex; justify-content: space-between; }
            .receipt strong { color: #1a1a2e; }
            .receipt-header { font-weight: bold; font-size: 16px; border-bottom: 2px solid #2ecc71; padding-bottom: 10px; margin-bottom: 15px; }
            .total-line { border-top: 2px solid #2ecc71; padding-top: 10px; font-size: 18px; font-weight: bold; color: #2ecc71; }
            .footer { background: #f9f9f9; border-top: 1px solid #eee; padding: 20px; text-align: center; font-size: 12px; color: #999; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>💳 Payment Receipt</h1>
            </div>
            <div class='content'>
                <h2>Hi {$user_name},</h2>
                <p>Thank you for your payment! Your transaction has been completed successfully.</p>
                <div class='receipt'>
                    <div class='receipt-header'>Receipt Details</div>
                    <p><span>Booking Reference</span> <strong>{$booking_ref}</strong></p>
                    <p><span>Payment ID</span> <strong>{$payment_id}</strong></p>
                    <p><span>Route/Destination</span> <strong>{$route_name}</strong></p>
                    <p><span>Receipt Date</span> <strong>{$receipt_date}</strong></p>
                    <p class='total-line'><span>Amount Paid</span> <strong>₹{$formatted_amount}</strong></p>
                </div>
                <p>Your booking is now confirmed and active. You can proceed with your journey. Have a great trip!</p>
            </div>
            <div class='footer'>
                <p>&copy; 2026 TravelMate. All rights reserved.<br>For issues, contact: support@travelmate.com</p>
            </div>
        </div>
    </body>
    </html>";
}

/**
 * Booking cancellation email
 * 
 * @param string $user_name User's name
 * @param string $booking_ref Booking reference
 * @param string $route_name Route name
 * @param float $refund_amount Refund amount
 * @param string $reason Cancellation reason
 * @return string HTML email body
 */
function emailBookingCancellation($user_name, $booking_ref, $route_name, $refund_amount, $reason = '') {
    $formatted_amount = number_format($refund_amount, 2);
    
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: 'Arial', sans-serif; background: #f5f5f5; color: #333; }
            .container { max-width: 600px; margin: 20px auto; background: #fff; border-radius: 10px; padding: 0; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            .header { background: linear-gradient(135deg, #e67e22 0%, #d35400 100%); color: #fff; padding: 30px 20px; text-align: center; }
            .header h1 { margin: 0; font-size: 24px; }
            .content { padding: 30px 20px; }
            .cancel-card { background: #fff3cd; border-left: 4px solid #e67e22; padding: 20px; border-radius: 5px; margin: 20px 0; }
            .cancel-card p { margin: 10px 0; display: flex; justify-content: space-between; }
            .cancel-card strong { color: #1a1a2e; }
            .refund-amount { font-size: 18px; font-weight: bold; color: #27ae60; border-top: 1px solid #e67e22; padding-top: 10px; }
            .note { background: #f0f0f0; padding: 15px; border-radius: 5px; margin: 15px 0; font-size: 14px; }
            .footer { background: #f9f9f9; border-top: 1px solid #eee; padding: 20px; text-align: center; font-size: 12px; color: #999; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>❌ Booking Cancelled</h1>
            </div>
            <div class='content'>
                <h2>Hi {$user_name},</h2>
                <p>Your booking has been cancelled successfully.</p>
                <div class='cancel-card'>
                    <p><span>Booking Reference</span> <strong>{$booking_ref}</strong></p>
                    <p><span>Route/Destination</span> <strong>{$route_name}</strong></p>
                    <p class='refund-amount'><span>Refund Amount</span> <strong>₹{$formatted_amount}</strong></p>
                </div>
                <div class='note'>
                    <strong>Refund Information:</strong><br>
                    Your refund will be processed within 5-7 business days to your original payment method.
                </div>
                <p>If you have any questions about this cancellation or your refund, please feel free to reach out to our support team.</p>
            </div>
            <div class='footer'>
                <p>&copy; 2026 TravelMate. All rights reserved.<br>Support: support@travelmate.com</p>
            </div>
        </div>
    </body>
    </html>";
}

/**
 * Booking status update email (for admin-initiated status changes)
 * 
 * @param string $user_name User's name
 * @param string $booking_ref Booking reference
 * @param string $new_status New booking status
 * @param string $message Additional message
 * @return string HTML email body
 */
function emailBookingStatusUpdate($user_name, $booking_ref, $new_status, $message = '') {
    $status_color = ($new_status === 'Confirmed') ? '#2ecc71' : (($new_status === 'Cancelled') ? '#e74c3c' : '#3498db');
    
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: 'Arial', sans-serif; background: #f5f5f5; color: #333; }
            .container { max-width: 600px; margin: 20px auto; background: #fff; border-radius: 10px; padding: 0; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            .header { background: {$status_color}; color: #fff; padding: 30px 20px; text-align: center; }
            .header h1 { margin: 0; font-size: 24px; }
            .content { padding: 30px 20px; }
            .status-badge { display: inline-block; background: {$status_color}; color: #fff; padding: 8px 16px; border-radius: 20px; font-weight: bold; margin: 10px 0; }
            .message-box { background: #f9f9f9; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid {$status_color}; }
            .footer { background: #f9f9f9; border-top: 1px solid #eee; padding: 20px; text-align: center; font-size: 12px; color: #999; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>📋 Booking Status Updated</h1>
            </div>
            <div class='content'>
                <h2>Hi {$user_name},</h2>
                <p>Your booking status has been updated.</p>
                <p><strong>Booking Reference:</strong> {$booking_ref}</p>
                <div class='status-badge'>{$new_status}</div>
                {$message}
                <div class='message-box'>
                    <p>Please check your dashboard for more details about your booking.</p>
                </div>
            </div>
            <div class='footer'>
                <p>&copy; 2026 TravelMate. All rights reserved.<br>Support: support@travelmate.com</p>
            </div>
        </div>
    </body>
    </html>";
}
