<?php
/**
 * User Dashboard — TravelMate
 */
require_once '../config/helpers.php';
requireLogin();

$pageTitle = 'My Dashboard';
$userId = $_SESSION['user_id'];
$username = $_SESSION['username'];

$mysqli = getDBConnection();
$user = mysqliFetchOne($mysqli, "SELECT name, email, phone, created_at FROM users WHERE user_id = ?", [$userId], 'i');

require_once 'includes/header.php';
?>

<div class="dashboard-container" style="max-width: 1200px; margin: 0 auto; padding: 2rem 6%;">
    <!-- Profile Header (Premium Banner) -->
    <div class="profile-banner" style="background: var(--glass); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 2.5rem; display: flex; align-items: center; gap: 2rem; margin-bottom: 3rem; box-shadow: var(--shadow); position: relative; overflow: hidden;">
        <div class="banner-glow" style="position: absolute; top: -50%; left: -20%; width: 60%; height: 200%; background: radial-gradient(circle, rgba(232, 67, 148, 0.1) 0%, transparent 70%); pointer-events: none;"></div>
        
        <div class="profile-avatar" style="width: 100px; height: 100px; background: linear-gradient(135deg, var(--accent), var(--accent-alt)); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2.5rem; font-weight: 800; color: #fff; box-shadow: 0 8px 25px rgba(232, 67, 148, 0.4); text-transform: uppercase;">
            <?= strtoupper(substr($user['name'], 0, 1)) ?>
        </div>
        
        <div class="profile-details" style="flex: 1;">
            <h1 style="font-size: 2.2rem; margin-bottom: 0.5rem; color: #fff;"><?= sanitize($user['name']) ?></h1>
            <div class="profile-meta" style="display: flex; gap: 1.5rem; flex-wrap: wrap;">
                <span style="color: var(--text-muted); font-size: 0.95rem;"><i class="fas fa-envelope" style="color: var(--accent); margin-right: 6px;"></i> <?= sanitize($user['email']) ?></span>
                <span style="color: var(--text-muted); font-size: 0.95rem;"><i class="fas fa-phone" style="color: var(--accent); margin-right: 6px;"></i> <?= sanitize($user['phone'] ?? 'Update phone') ?></span>
                <span style="color: var(--text-muted); font-size: 0.95rem;"><i class="fas fa-calendar-check" style="color: var(--accent); margin-right: 6px;"></i> Explorer since <?= date('M Y', strtotime($user['created_at'])) ?></span>
            </div>
        </div>

        <a href="edit-profile.php" class="btn btn-outline" style="border-radius: 100px; padding: 0.6rem 1.5rem;">
            <i class="fas fa-user-edit"></i> Edit Profile
        </a>
    </div>

    <!-- Main Content Grid -->
    <div class="dashboard-grid" style="display: grid; grid-template-columns: 1fr; gap: 2rem;">
        
        <!-- Bookings Section -->
        <div class="bookings-section">
            <div class="section-header" style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 2rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 1rem;">
                <div>
                    <h2 style="font-size: 1.8rem; color: #fff;"><i class="fas fa-map-marked-alt" style="color: var(--accent); margin-right: 12px;"></i> My Adventures</h2>
                    <p style="color: var(--text-muted); margin-top: 4px;">Track and manage your upcoming journeys</p>
                </div>
                <div class="booking-stats" style="display: flex; gap: 1rem;">
                    <!-- Placeholder for dynamic stats if needed later -->
                </div>
            </div>

            <div id="bookings-list" class="bookings-grid" style="display: grid; gap: 1.5rem;">
                <!-- Loading State -->
                <div class="loading-state" style="text-align: center; padding: 4rem; background: var(--glass); border-radius: var(--radius); border: 1px dashed var(--border);">
                    <i class="fas fa-circle-notch fa-spin" style="font-size: 2.5rem; color: var(--accent); margin-bottom: 1rem;"></i>
                    <p style="color: var(--text-muted);">Syncing with your travel records...</p>
                </div>
            </div>
        </div>

    </div>
</div>

<style>
    /* Dashboard specific enhancements */
    .booking-card {
        background: var(--bg-card);
        border: 1px solid var(--border-subtle);
        border-radius: var(--radius);
        padding: 1.5rem;
        display: grid;
        grid-template-columns: auto 1fr auto;
        gap: 1.5rem;
        align-items: center;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }
    .booking-card:hover {
        transform: translateY(-4px);
        border-color: var(--border);
        box-shadow: var(--shadow-lg);
        background: rgba(26, 58, 92, 0.4);
    }
    .booking-card::after {
        content: '';
        position: absolute;
        top: 0; left: 0; width: 4px; height: 100%;
        background: var(--accent);
        opacity: 0.8;
    }
    .booking-icon {
        width: 60px; height: 60px;
        background: rgba(255,255,255,0.05);
        border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.5rem; color: var(--accent);
    }
    .status-badge {
        padding: 4px 12px;
        border-radius: 100px;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .badge-confirmed { background: rgba(34, 197, 94, 0.15); color: #4ade80; border: 1px solid rgba(34, 197, 94, 0.3); }
    .badge-pending { background: rgba(245, 158, 11, 0.15); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.3); }
    .badge-cancelled { background: rgba(239, 68, 68, 0.15); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3); }

    .booking-details-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
        gap: 1rem;
        margin-top: 0.8rem;
    }
    .detail-item label {
        display: block;
        font-size: 0.7rem;
        text-transform: uppercase;
        color: var(--text-muted);
        margin-bottom: 2px;
        letter-spacing: 1px;
    }
    .detail-item span {
        font-size: 0.9rem;
        font-weight: 500;
        color: #fff;
    }

    .btn-action {
        padding: 8px 16px;
        border-radius: 8px;
        font-size: 0.85rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s;
    }
    .btn-pay { background: var(--accent); color: #fff; }
    .btn-pay:hover { background: var(--accent-hover); transform: scale(1.05); }
    .btn-cancel { background: transparent; border: 1px solid var(--danger); color: var(--danger); }
    .btn-cancel:hover { background: var(--danger); color: #fff; }
    .btn-review { background: rgba(59, 130, 246, 0.1); border: 1px solid var(--info); color: var(--info); }
    .btn-review:hover { background: var(--info); color: #fff; }

    .star-rating i.active, .star-rating i.hover {
        color: #fbbf24 !important;
        transform: scale(1.1);
    }
    .review-form-box {
        animation: slideDown 0.4s ease-out;
    }
    @keyframes slideDown {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    @media (max-width: 768px) {
        .profile-banner { flex-direction: column; text-align: center; padding: 2rem 1.5rem; }
        .profile-meta { justify-content: center; }
        .booking-card { grid-template-columns: 1fr; text-align: center; }
        .booking-icon { margin: 0 auto; }
        .booking-actions { flex-direction: column; width: 100%; }
        .btn-action { width: 100%; justify-content: center; }
    }
</style>

<script>
$(document).ready(function () {
    loadBookings();
});

async function loadBookings() {
    try {
        const response = await apiCall('/travelmate1/api/booking.php');
        const $list = $('#bookings-list');
        $list.empty();

        if (!response.data || !response.data.success || !response.data.data || response.data.data.length === 0) {
            $list.html(
                '<div class="no-bookings-box" style="text-align:center; padding:5rem 2rem; background:var(--glass); border-radius:var(--radius-lg); border:1px solid var(--border-subtle);">' +
                    '<div style="font-size:4rem; color:var(--border); margin-bottom:1.5rem;"><i class="fas fa-map-marked"></i></div>' +
                    '<h3 style="color:#fff; margin-bottom:0.5rem;">Ready for your next adventure?</h3>' +
                    '<p style="color:var(--text-muted); margin-bottom:2rem;">Your travel history is empty. Let\'s fix that!</p>' +
                    '<a href="index.php" class="btn btn-accent btn-lg" style="border-radius:100px;">Explore Destinations</a>' +
                '</div>'
            );
            return;
        }

        response.data.data.forEach(function (b) {
            const statusClass = b.booking_status === 'Confirmed' ? 'badge-confirmed' :
                              b.booking_status === 'Cancelled' ? 'badge-cancelled' : 'badge-pending';
            
            const typeIcon = getTypeIcon(b.route_type);
            
            let actions = '';
            if (b.booking_status === 'Pending') {
                actions += `<button class="btn-action btn-pay" onclick="confirmBooking(${b.booking_id})"><i class="fas fa-check-circle"></i> Confirm & Pay</button>`;
                actions += ` <button class="btn-action btn-cancel" onclick="cancelBooking(${b.booking_id})"><i class="fas fa-times"></i> Cancel</button>`;
            } else if (b.booking_status === 'Confirmed') {
                actions += `<button class="btn-action btn-cancel" onclick="cancelBooking(${b.booking_id})"><i class="fas fa-times"></i> Cancel</button>`;
                
                // Always allow users to write a review
                actions += ` <button class="btn-action btn-review" onclick="showReviewForm(${b.booking_id})"><i class="fas fa-star"></i> Write Review</button>`;
            }

            const card = `
                <div class="booking-card" id="booking-${b.booking_id}">
                    <div class="booking-icon"><i class="fas fa-${typeIcon}"></i></div>
                    <div class="booking-info">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:0.5rem;">
                            <h3 style="color:#fff; font-size:1.2rem;">${sanitizeHTML(b.route_name)}</h3>
                            <div style="display:flex; gap:8px; align-items:center;">
                                <span class="status-badge ${statusClass}">${b.booking_status}</span>
                                <span style="font-size:0.7rem; color:var(--text-muted); font-weight:600; text-transform:uppercase;">${b.route_type}</span>
                            </div>
                        </div>
                        <div class="booking-details-grid">
                            <div class="detail-item"><label>Reference</label><span>#${b.booking_ref}</span></div>
                            <div class="detail-item"><label>Travel Date</label><span>${b.booking_date}</span></div>
                            <div class="detail-item"><label>Passengers</label><span>${b.passengers} Pax</span></div>
                            <div class="detail-item"><label>Payment</label><span>₹${parseFloat(b.total_price).toLocaleString('en-IN')}</span></div>
                        </div>
                    </div>
                    <div class="booking-actions" style="display:flex; flex-direction:column; gap:8px;">
                        ${actions}
                    </div>
                    <div id="review-form-${b.booking_id}" style="grid-column: 1 / -1; margin-top: 1rem;"></div>
                </div>
            `;
            $list.append(card);
        });
    } catch (err) {
        console.error('Failed to load bookings:', err);
        $('#bookings-list').html('<p style="text-align:center; color:var(--danger);">Something went wrong while fetching your bookings. Please refresh.</p>');
    }
}

function getTypeIcon(type) {
    const icons = { train: 'train', bus: 'bus', flight: 'plane', cab: 'car', hotel: 'hotel', route: 'route' };
    return icons[type] || 'ticket-alt';
}

function sanitizeHTML(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

let selectedRating = 0;
function showReviewForm(bookingId) {
    selectedRating = 0;
    const $container = $('#review-form-' + bookingId);
    if ($container.children().length > 0) { $container.empty(); return; }

    $container.hide().html(`
        <div class="review-form-box" style="background: rgba(255,255,255,0.03); border: 1px solid var(--border-subtle); border-radius: 12px; padding: 1.5rem;">
            <h4 style="color:#fff; margin-bottom:1rem;">How was your trip?</h4>
            <div class="star-rating" id="stars-${bookingId}" style="display:flex; gap:10px; margin-bottom:1.5rem; font-size:1.8rem; color:var(--text-muted);">
                ${[1,2,3,4,5].map(v => `<i class="fas fa-star" data-val="${v}" onclick="setRating(${bookingId}, ${v})" onmouseover="hoverRating(${bookingId}, ${v})" onmouseout="hoverRating(${bookingId}, 0)" style="cursor:pointer; transition:all 0.2s;"></i>`).join('')}
            </div>
            <textarea id="comment-${bookingId}" placeholder="Share your experience (food, comfort, timing...)" style="width:100%; height:100px; background:var(--bg-input); border:1px solid var(--border-subtle); border-radius:12px; color:#fff; padding:15px; margin-bottom:1.2rem; outline:none; font-family:inherit; resize:none;"></textarea>
            <div style="display:flex; gap:12px;">
                <button class="btn btn-accent" onclick="submitDashboardReview(${bookingId})" style="padding:0.7rem 1.5rem; border-radius:10px;">Post Review</button>
                <button class="btn btn-outline" onclick="$('#review-form-${bookingId}').empty()" style="padding:0.7rem 1.5rem; border-radius:10px;">Cancel</button>
            </div>
        </div>
    `).slideDown(300);
}

function hoverRating(bookingId, val) {
    $(`#stars-${bookingId} i`).each(function () {
        const starVal = parseInt($(this).attr('data-val'));
        $(this).toggleClass('hover', starVal > 0 && starVal <= val);
    });
}

function setRating(bookingId, val) {
    selectedRating = val;
    $(`#stars-${bookingId} i`).each(function () {
        const starVal = parseInt($(this).attr('data-val'));
        $(this).toggleClass('active', starVal <= val);
    });
}

async function submitDashboardReview(bookingId) {
    const comment = $('#comment-' + bookingId).val().trim();
    if (selectedRating < 1) { showToast('Please select a rating.', 'warning'); return; }
    if (!comment) { showToast('Please write a comment.', 'warning'); return; }

    const response = await apiCall('/travelmate1/api/reviews.php', 'POST', {
        booking_id: bookingId, rating: selectedRating, comment: comment
    });

    if (response && response.data && response.data.success) {
        showToast('✅ Review posted! Thank you for your feedback 🌟', 'success');
        selectedRating = 0; // reset for next review

        // Smoothly collapse and remove the review form
        $('#review-form-' + bookingId).slideUp(400, function () {
            $(this).empty();
        });

        // Feedback given, leave the button intact so the user can review again if needed.
    } else {
        showToast((response && response.data && response.data.message) || 'Failed to submit review.', 'error');
    }
}

async function cancelBooking(bookingId) {
    if (!confirm('Are you sure you want to cancel this booking? This action cannot be undone.')) return;

    const response = await apiCall('/travelmate1/api/booking.php', 'PUT', { booking_id: bookingId });
    if (response.data.success) {
        showToast('Booking cancelled.', 'success');
        loadBookings();
    } else {
        showToast(response.data.message || 'Failed to cancel.', 'error');
    }
}

async function confirmBooking(bookingId) {
    if (!confirm('Confirm this booking and proceed with payment?')) return;

    showToast('Initializing checkout...', 'info', 2000);

    // Load razorpay script if not exists
    if (typeof Razorpay === 'undefined') {
        await new Promise((resolve) => {
            var script = document.createElement('script');
            script.src = 'https://checkout.razorpay.com/v1/checkout.js';
            script.onload = resolve;
            document.head.appendChild(script);
        });
    }

    const orderResponse = await apiCall('/travelmate1/api/payment.php', 'POST', { action: 'create_order', booking_id: bookingId });
    if (!orderResponse.data || !orderResponse.data.success) {
        showToast(orderResponse.data ? orderResponse.data.message : 'Failed to initialize payment gateway.', 'error');
        return;
    }
    
    var orderData = orderResponse.data.data;
    var paymentMode = orderResponse.data.mode || 'razorpay';

    if (paymentMode === 'simulated') {
        showSimulatedPaymentDash(bookingId, orderData);
        return;
    }

    var options = {
        "key": orderData.key_id,
        "amount": orderData.amount * 100,
        "currency": "INR",
        "name": "TravelMate",
        "description": "Booking Payment",
        "order_id": orderData.order_id,
        "handler": async function (response) {
            showToast('Payment successful! Verifying...', 'info', 3000);
            
            var verifyResponse = await apiCall('/travelmate1/api/payment.php', 'POST', {
                action: 'verify_payment',
                booking_id: bookingId,
                razorpay_payment_id: response.razorpay_payment_id,
                razorpay_order_id: response.razorpay_order_id,
                razorpay_signature: response.razorpay_signature
            });
            
            if (verifyResponse.data && verifyResponse.data.success) {
                showToast('Booking confirmed successfully!', 'success');
                setTimeout(() => loadBookings(), 1000);
            } else {
                showToast(verifyResponse.data ? verifyResponse.data.message : 'Payment verification failed.', 'error');
            }
        },
        "prefill": {
            "name": orderData.user_name,
            "email": orderData.user_email,
            "contact": orderData.user_phone
        },
        "theme": { color: "#e84393" }
    };
    
    if (orderData.key_id && orderData.key_id.startsWith('rzp_test')) {
        alert("TEST MODE RECOGNIZED!\n\nPlease do NOT scan the QR code with a real UPI app (GPay, PhonePe, etc.) — real apps will say 'Invalid UPI ID' or 'Could not load banking name' because test QR codes are not connected to real banks.\n\nTo complete your test payment, please select 'Netbanking', choose a bank name, and click 'Success' on the next test screen.");
    }

    var rzp1 = new window.Razorpay(options);
    rzp1.open();
}

async function showSimulatedPaymentDash(bookingId, orderData) {
    var amount = parseFloat(orderData.amount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 });
    var overlay = document.createElement('div');
    overlay.id = 'simPayOverlay';
    overlay.innerHTML = `
        <div style="position:fixed;inset:0;background:rgba(0,0,0,0.75);z-index:99999;display:flex;align-items:center;justify-content:center;backdrop-filter:blur(6px);">
            <div style="background:linear-gradient(135deg,#0d1b2a,#1a3a5c);border:1px solid rgba(232,67,148,0.3);border-radius:20px;padding:2.5rem;max-width:420px;width:90%;box-shadow:0 20px 60px rgba(0,0,0,0.6);text-align:center;">
                <div style="width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,#e84393,#c7326e);display:flex;align-items:center;justify-content:center;font-size:1.8rem;margin:0 auto 1.25rem;">💳</div>
                <h2 style="color:#f1f5f9;font-size:1.3rem;margin-bottom:0.4rem;">Complete Payment</h2>
                <p style="color:#94a3b8;font-size:0.88rem;margin-bottom:1.5rem;">Demo Mode — No real money charged</p>
                <div style="background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.1);border-radius:12px;padding:1.25rem;margin-bottom:1.5rem;text-align:left;">
                    <div style="display:flex;justify-content:space-between;margin-bottom:0.6rem;"><span style="color:#94a3b8;font-size:0.85rem;">Name</span><span style="color:#f1f5f9;font-size:0.85rem;font-weight:600;">${orderData.user_name || ''}</span></div>
                    <div style="display:flex;justify-content:space-between;margin-bottom:0.6rem;"><span style="color:#94a3b8;font-size:0.85rem;">Email</span><span style="color:#f1f5f9;font-size:0.85rem;">${orderData.user_email || ''}</span></div>
                    <div style="display:flex;justify-content:space-between;padding-top:0.6rem;border-top:1px solid rgba(255,255,255,0.08);"><span style="color:#94a3b8;font-size:0.9rem;font-weight:700;">Total</span><span style="color:#e84393;font-size:1.15rem;font-weight:800;">₹${amount}</span></div>
                </div>
                <div style="display:flex;flex-direction:column;gap:0.75rem;">
                    <button id="simPayNow" style="padding:0.9rem;border-radius:12px;border:none;background:linear-gradient(135deg,#e84393,#c7326e);color:#fff;font-size:1rem;font-weight:700;cursor:pointer;"><i class="fas fa-check-circle"></i> Pay ₹${amount} (Demo)</button>
                    <button id="simPayCancel" style="padding:0.75rem;border-radius:12px;border:1px solid rgba(255,255,255,0.15);background:transparent;color:#94a3b8;font-size:0.9rem;cursor:pointer;">Cancel</button>
                </div>
            </div>
        </div>`;
    document.body.appendChild(overlay);

    document.getElementById('simPayCancel').onclick = function() {
        overlay.remove();
        showToast('Payment cancelled. Booking remains Pending.', 'warning');
    };
    document.getElementById('simPayNow').onclick = async function() {
        this.disabled = true;
        this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing…';
        var verifyResponse = await apiCall('/travelmate1/api/payment.php', 'POST', {
            action: 'simulate_pay',
            booking_id: bookingId,
            order_id: orderData.order_id
        });
        overlay.remove();
        if (verifyResponse.data && verifyResponse.data.success) {
            showToast('🎉 Booking confirmed!', 'success');
            setTimeout(() => loadBookings(), 1000);
        } else {
            showToast((verifyResponse.data && verifyResponse.data.message) || 'Payment failed.', 'error');
        }
    };
}
</script>

<?php require_once 'includes/footer.php'; ?>

