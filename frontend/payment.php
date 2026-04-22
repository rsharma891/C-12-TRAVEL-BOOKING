<?php
/**
 * Payment Page — Razorpay Integration
 * TravelMate
 */
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/razorpay.php';
requireLogin();

$bookingId  = isset($_GET['booking_id']) ? intval($_GET['booking_id'])     : 0;
$bookingRef = isset($_GET['ref'])        ? sanitize($_GET['ref'])           : '';
$amount     = isset($_GET['amount'])     ? floatval($_GET['amount'])        : 0;

if (!$bookingId) {
    header('Location: dashboard.php');
    exit;
}

$csrfToken = getCSRFToken();
$keyId     = RAZORPAY_KEY_ID;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Payment | TravelMate</title>
    <meta name="description" content="Complete your TravelMate booking payment securely via Razorpay.">
    <meta name="csrf-token" content="<?= $csrfToken ?>">
    <meta name="user-id"    content="<?= (int)$_SESSION['user_id'] ?>">

    <link rel="stylesheet" href="../assets/css/style.css?v=5">
    <link rel="stylesheet" href="../assets/css/custom.css?v=5">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>

    <style>
        *, *::before, *::after { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0d1117 0%, #161b22 50%, #0d1117 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }

        /* ── Card ── */
        .pay-card {
            background: rgba(22, 27, 34, 0.97);
            border: 1px solid rgba(232, 67, 148, 0.2);
            border-radius: 24px;
            padding: 2.5rem 2rem;
            width: 100%;
            max-width: 460px;
            box-shadow: 0 30px 80px rgba(0,0,0,0.6), 0 0 0 1px rgba(255,255,255,0.04);
            position: relative;
            overflow: hidden;
        }
        .pay-card::before {
            content: '';
            position: absolute;
            top: -60px; left: -60px;
            width: 200px; height: 200px;
            background: radial-gradient(circle, rgba(232,67,148,0.12) 0%, transparent 70%);
            pointer-events: none;
        }

        /* ── Header ── */
        .pay-header { text-align: center; margin-bottom: 1.8rem; }
        .pay-logo {
            width: 64px; height: 64px;
            background: linear-gradient(135deg, #e84393, #c7326e);
            border-radius: 18px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.8rem;
            margin: 0 auto 1rem;
            box-shadow: 0 8px 24px rgba(232,67,148,0.35);
        }
        .pay-header h1 { color: #f1f5f9; font-size: 1.5rem; font-weight: 800; margin: 0 0 4px; }
        .pay-header p  { color: #64748b; font-size: 0.88rem; margin: 0; }

        /* ── Summary box ── */
        .pay-summary {
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 14px;
            padding: 1.25rem 1.4rem;
            margin-bottom: 1.6rem;
        }
        .pay-summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.4rem 0;
            font-size: 0.9rem;
            color: #94a3b8;
        }
        .pay-summary-row:not(:last-child) { border-bottom: 1px solid rgba(255,255,255,0.06); }
        .pay-summary-row span:last-child   { color: #f1f5f9; font-weight: 600; }
        .pay-summary-row.total-row         { padding-top: 0.8rem; }
        .pay-summary-row.total-row span:first-child { color: #f1f5f9; font-weight: 700; font-size: 1rem; }
        .pay-summary-row.total-row span:last-child  { color: #e84393; font-size: 1.3rem; font-weight: 800; }

        /* ── Gateway badge ── */
        .gateway-row {
            display: flex; align-items: center; gap: 10px;
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.07);
            border-radius: 12px;
            padding: 0.9rem 1.2rem;
            margin-bottom: 1.5rem;
            color: #94a3b8; font-size: 0.88rem;
        }
        .gateway-row i { color: #e84393; font-size: 1.1rem; }
        .gateway-row strong { color: #f1f5f9; }

        /* ── Pay button ── */
        #payBtn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #e84393, #c7326e);
            color: #fff;
            border: none;
            border-radius: 14px;
            font-size: 1.05rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.25s;
            letter-spacing: 0.3px;
            display: flex; align-items: center; justify-content: center; gap: 8px;
        }
        #payBtn:hover   { transform: translateY(-2px); box-shadow: 0 12px 32px rgba(232,67,148,0.4); }
        #payBtn:active  { transform: translateY(0); }
        #payBtn:disabled{ opacity: 0.55; cursor: not-allowed; transform: none; box-shadow: none; }

        /* ── Security note ── */
        .secure-note {
            display: flex; align-items: center; justify-content: center; gap: 6px;
            margin-top: 1rem;
            font-size: 0.78rem;
            color: #475569;
        }
        .secure-note i { color: #22c55e; }

        /* ── Result section ── */
        #resultSection { display: none; text-align: center; padding: 1rem 0; }
        .result-icon   { font-size: 4rem; margin-bottom: 1rem; }
        .result-success .result-icon { color: #22c55e; }
        .result-failed  .result-icon { color: #ef4444; }

        .result-box {
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 12px;
            padding: 1rem 1.2rem;
            margin: 1rem 0;
            text-align: left;
        }
        .result-box p {
            display: flex; justify-content: space-between; flex-wrap: wrap;
            gap: 4px;
            color: #94a3b8; font-size: 0.88rem;
            padding: 0.35rem 0;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            word-break: break-all;
        }
        .result-box p:last-child { border: none; }
        .result-box p strong     { color: #f1f5f9; }

        .btn-dashboard {
            display: inline-block;
            margin-top: 1.2rem;
            padding: 12px 28px;
            background: linear-gradient(135deg, #e84393, #c7326e);
            color: #fff;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.95rem;
            transition: all 0.25s;
        }
        .btn-dashboard:hover { transform: translateY(-2px); box-shadow: 0 10px 28px rgba(232,67,148,0.4); }

        .btn-retry {
            width: 100%;
            margin-top: 1rem;
            padding: 13px;
            background: transparent;
            border: 1px solid rgba(232,67,148,0.4);
            border-radius: 12px;
            color: #e84393;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.25s;
            display: flex; align-items: center; justify-content: center; gap: 8px;
        }
        .btn-retry:hover { background: rgba(232,67,148,0.1); }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 1.2rem;
            font-size: 0.83rem;
            color: #475569;
            text-decoration: none;
            transition: color 0.2s;
        }
        .back-link:hover { color: #94a3b8; }

        /* ── Simulated payment overlay ── */
        #simOverlay {
            position: fixed; inset: 0;
            background: rgba(0,0,0,0.8);
            backdrop-filter: blur(8px);
            z-index: 99999;
            display: none;
            align-items: center;
            justify-content: center;
        }
        #simOverlay.active { display: flex; }
        .sim-modal {
            background: linear-gradient(135deg, #0d1b2a, #1a3a5c);
            border: 1px solid rgba(232,67,148,0.3);
            border-radius: 22px;
            padding: 2.5rem 2rem;
            max-width: 400px;
            width: 90%;
            text-align: center;
            box-shadow: 0 25px 70px rgba(0,0,0,0.7);
            animation: popIn 0.3s cubic-bezier(0.34,1.56,0.64,1);
        }
        @keyframes popIn {
            from { opacity:0; transform:scale(0.85); }
            to   { opacity:1; transform:scale(1); }
        }
        .sim-modal-icon {
            width: 68px; height: 68px;
            border-radius: 50%;
            background: linear-gradient(135deg, #e84393, #c7326e);
            display: flex; align-items: center; justify-content: center;
            font-size: 2rem;
            margin: 0 auto 1.2rem;
        }
        .sim-modal h2  { color: #f1f5f9; font-size: 1.25rem; margin: 0 0 0.3rem; }
        .sim-modal p   { color: #64748b; font-size: 0.85rem; margin: 0 0 1.5rem; }
        .sim-details {
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 12px;
            padding: 1.1rem;
            margin-bottom: 1.5rem;
            text-align: left;
        }
        .sim-row {
            display: flex; justify-content: space-between;
            padding: 0.35rem 0;
            font-size: 0.85rem;
        }
        .sim-row:not(:last-child) { border-bottom: 1px solid rgba(255,255,255,0.05); }
        .sim-row span:first-child  { color: #64748b; }
        .sim-row span:last-child   { color: #f1f5f9; font-weight: 600; }
        .sim-row.total-sim span:last-child { color: #e84393; font-size: 1.1rem; font-weight: 800; }
        #simPayBtn {
            width: 100%; padding: 13px; border: none; border-radius: 12px;
            background: linear-gradient(135deg, #e84393, #c7326e);
            color: #fff; font-size: 1rem; font-weight: 700; cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            transition: opacity 0.2s;
        }
        #simPayBtn:disabled { opacity: 0.6; cursor: not-allowed; }
        #simCancelBtn {
            width: 100%; margin-top: 0.75rem; padding: 11px; border-radius: 12px;
            border: 1px solid rgba(255,255,255,0.12); background: transparent;
            color: #64748b; font-size: 0.9rem; cursor: pointer; transition: all 0.2s;
        }
        #simCancelBtn:hover { border-color: rgba(255,255,255,0.25); color: #94a3b8; }

        @media (max-width: 500px) {
            .pay-card { padding: 1.8rem 1.2rem; border-radius: 18px; }
        }
    </style>
</head>
<body>

    <!-- ══ Payment Card ══ -->
    <div class="pay-card">

        <!-- Form section -->
        <div id="paySection">
            <div class="pay-header">
                <div class="pay-logo"><i class="fas fa-lock"></i></div>
                <h1>Secure Payment</h1>
                <p>Complete your booking safely with Razorpay</p>
            </div>

            <div class="pay-summary">
                <div class="pay-summary-row">
                    <span>Booking Reference</span>
                    <span><?= sanitize($bookingRef) ?></span>
                </div>
                <div class="pay-summary-row">
                    <span>Booking ID</span>
                    <span>#<?= $bookingId ?></span>
                </div>
                <div class="pay-summary-row total-row">
                    <span>Total Amount</span>
                    <span>₹<?= number_format($amount, 2) ?></span>
                </div>
            </div>

            <div class="gateway-row">
                <i class="fas fa-shield-halved"></i>
                <div>
                    Powered by <strong>Razorpay</strong> — 256-bit SSL encrypted
                </div>
            </div>

            <button id="payBtn" onclick="initiatePayment()">
                <i class="fas fa-lock"></i>
                Pay ₹<?= number_format($amount, 2) ?> Securely
            </button>

            <p class="secure-note">
                <i class="fas fa-circle-check"></i>
                Your payment info is never stored on our servers
            </p>
        </div>

        <!-- Result section (shown after payment) -->
        <div id="resultSection"></div>

        <a href="dashboard.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <!-- ══ Simulated Payment Overlay ══ -->
    <div id="simOverlay">
        <div class="sim-modal">
            <div class="sim-modal-icon">💳</div>
            <h2>Complete Payment</h2>
            <p>Demo Mode — No real money charged</p>
            <div class="sim-details" id="simDetails"></div>
            <button id="simPayBtn">
                <i class="fas fa-check-circle"></i>
                <span id="simPayLabel">Pay ₹<?= number_format($amount, 2) ?> (Demo)</span>
            </button>
            <button id="simCancelBtn">Cancel — Keep Booking Pending</button>
        </div>
    </div>

    <script src="../assets/js/script.js?v=5"></script>
    <script>
    // ── Globals ────────────────────────────────────────────────────────────
    var BOOKING_ID  = <?= $bookingId ?>;
    var AMOUNT      = <?= $amount ?>;
    var CSRF_TOKEN  = '<?= $csrfToken ?>';
    var BOOKING_REF = '<?= sanitize($bookingRef) ?>';
    var API_URL     = '/travelmate1/api/payment.php';

    // ── Helpers ────────────────────────────────────────────────────────────
    function setBtn(text, disabled) {
        var btn = document.getElementById('payBtn');
        btn.innerHTML = text;
        btn.disabled  = !!disabled;
    }

    async function postPayment(body) {
        body.csrf_token = CSRF_TOKEN;
        body.booking_id = BOOKING_ID;
        var res  = await fetch(API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(body)
        });
        return res.json();
    }

    // ── Main entry ─────────────────────────────────────────────────────────
    async function initiatePayment() {
        setBtn('<i class="fas fa-spinner fa-spin"></i> Creating Order…', true);

        var data;
        try {
            data = await postPayment({ action: 'create_order' });
        } catch(e) {
            showResult(false, 'Network error. Please try again.', {});
            setBtn('<i class="fas fa-lock"></i> Pay ₹<?= number_format($amount, 2) ?> Securely', false);
            return;
        }

        if (!data || !data.success) {
            showResult(false, (data && data.message) || 'Failed to create order. Please try again.', {});
            setBtn('<i class="fas fa-lock"></i> Retry Payment', false);
            return;
        }

        var od   = data.data;
        var mode = data.mode || 'razorpay';

        if (mode === 'simulated') {
            // ── Demo / Simulated mode ──────────────────────────────────
            openSimOverlay(od);
        } else {
            // ── Real Razorpay checkout ─────────────────────────────────
            openRazorpay(od);
        }
    }

    // ── Real Razorpay ──────────────────────────────────────────────────────
    function openRazorpay(od) {
        var options = {
            key:         od.key_id,
            amount:      Math.round(od.amount * 100),   // paise
            currency:    'INR',
            name:        'TravelMate',
            description: 'Booking #' + BOOKING_REF,
            image:       'https://cdn-icons-png.flaticon.com/512/1524/1524926.png',
            order_id:    od.order_id,
            handler: async function (resp) {
                setBtn('<i class="fas fa-spinner fa-spin"></i> Verifying…', true);
                var vd;
                try {
                    vd = await postPayment({
                        action:               'verify_payment',
                        razorpay_payment_id:  resp.razorpay_payment_id,
                        razorpay_order_id:    resp.razorpay_order_id,
                        razorpay_signature:   resp.razorpay_signature
                    });
                } catch(e) {
                    showResult(false, 'Verification network error. Contact support.', {});
                    return;
                }
                if (vd && vd.success) {
                    showResult(true, vd.message, vd.data);
                } else {
                    showResult(false, (vd && vd.message) || 'Verification failed. Contact support.', {});
                    setBtn('<i class="fas fa-lock"></i> Retry Payment', false);
                }
            },
            prefill: {
                name:    od.user_name  || '',
                email:   od.user_email || '',
                contact: od.user_phone || ''
            },
            theme:  { color: '#e84393' },
            modal: {
                ondismiss: function() {
                    setBtn('<i class="fas fa-lock"></i> Retry Payment', false);
                }
            }
        };
        var rzp = new Razorpay(options);
        rzp.on('payment.failed', function(resp) {
            showResult(false, 'Payment failed: ' + (resp.error.description || 'Unknown error'), {});
            setBtn('<i class="fas fa-lock"></i> Retry Payment', false);
        });
        rzp.open();
    }

    // ── Simulated overlay ──────────────────────────────────────────────────
    function openSimOverlay(od) {
        var amt = parseFloat(od.amount || AMOUNT).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.getElementById('simDetails').innerHTML =
            '<div class="sim-row"><span>Name</span><span>'  + escHtml(od.user_name  || '') + '</span></div>' +
            '<div class="sim-row"><span>Email</span><span>' + escHtml(od.user_email || '') + '</span></div>' +
            '<div class="sim-row"><span>Order</span><span>' + escHtml(od.order_id   || '') + '</span></div>' +
            '<div class="sim-row total-sim"><span>Amount</span><span>₹' + amt + '</span></div>';
        document.getElementById('simPayLabel').textContent = 'Pay ₹' + amt + ' (Demo)';

        var overlay = document.getElementById('simOverlay');
        overlay.classList.add('active');

        document.getElementById('simCancelBtn').onclick = function() {
            overlay.classList.remove('active');
            setBtn('<i class="fas fa-lock"></i> Retry Payment', false);
        };

        document.getElementById('simPayBtn').onclick = async function() {
            var btn = this;
            btn.disabled  = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing…';

            var vd;
            try {
                vd = await postPayment({ action: 'simulate_pay', order_id: od.order_id });
            } catch(e) {
                overlay.classList.remove('active');
                showResult(false, 'Network error during payment. Please try again.', {});
                setBtn('<i class="fas fa-lock"></i> Retry Payment', false);
                return;
            }

            overlay.classList.remove('active');

            if (vd && vd.success) {
                showResult(true, vd.message, vd.data);
            } else {
                showResult(false, (vd && vd.message) || 'Simulated payment failed.', {});
                setBtn('<i class="fas fa-lock"></i> Retry Payment', false);
            }
        };
    }

    // ── Show result card ───────────────────────────────────────────────────
    function showResult(success, message, data) {
        document.getElementById('paySection').style.display = 'none';

        var rs = document.getElementById('resultSection');
        rs.style.display = 'block';
        rs.className     = success ? 'result-success' : 'result-failed';

        if (success) {
            rs.innerHTML =
                '<div class="result-icon"><i class="fas fa-check-circle"></i></div>' +
                '<h2 style="color:#22c55e;margin:0 0 0.4rem;">Payment Successful!</h2>' +
                '<p style="color:#64748b;font-size:0.9rem;margin:0 0 1rem;">Your booking is confirmed. Redirecting in 3 seconds…</p>' +
                '<div class="result-box">' +
                    '<p><span>Payment ID</span> <strong>' + escHtml(data.transaction_ref || '') + '</strong></p>' +
                    '<p><span>Booking Ref</span> <strong>' + escHtml(data.booking_ref || BOOKING_REF) + '</strong></p>' +
                    '<p><span>Amount Paid</span> <strong style="color:#22c55e;">₹' + parseFloat(data.amount || AMOUNT).toLocaleString('en-IN', {minimumFractionDigits:2}) + '</strong></p>' +
                '</div>' +
                '<a href="dashboard.php" class="btn-dashboard"><i class="fas fa-gauge-high"></i> Go to Dashboard</a>';

            setTimeout(function() { window.location.href = 'dashboard.php'; }, 3000);
        } else {
            rs.innerHTML =
                '<div class="result-icon"><i class="fas fa-times-circle"></i></div>' +
                '<h2 style="color:#ef4444;margin:0 0 0.4rem;">Payment Failed</h2>' +
                '<p style="color:#64748b;font-size:0.9rem;margin:0 0 1rem;">' + escHtml(message) + '</p>' +
                '<div class="result-box">' +
                    '<p><span>Booking Ref</span> <strong>' + escHtml(BOOKING_REF) + '</strong></p>' +
                '</div>' +
                '<button class="btn-retry" onclick="retryPayment()"><i class="fas fa-rotate-right"></i> Try Again</button>';
        }
    }

    function retryPayment() {
        document.getElementById('resultSection').style.display = 'none';
        document.getElementById('paySection').style.display    = 'block';
        setBtn('<i class="fas fa-lock"></i> Pay ₹<?= number_format($amount, 2) ?> Securely', false);
    }

    function escHtml(str) {
        var d = document.createElement('div');
        d.textContent = str;
        return d.innerHTML;
    }
    </script>
</body>
</html>
