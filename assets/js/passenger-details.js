// Passenger Details Form Functions

window.submitBooking = async function (type, routeId) {
    var date = $('#checkIn').val();
    var passengers = parseInt($('#bookingPassengers').val()) || 1;

    if (!date) {
        showToast('Please select a travel date.', 'warning');
        return;
    }

    // Show passenger details form
    showPassengerDetailsForm(type, routeId, date, passengers);
};

window.showPassengerDetailsForm = function (type, routeId, date, passengers) {
    var formHtml = '<div class="passenger-details-form" style="max-height:600px; overflow-y:auto;">' +
        '<h3 style="color:#fff; margin-bottom:1.5rem;"><i class="fas fa-users"></i> Passenger Details</h3>';
    
    for (var i = 1; i <= passengers; i++) {
        formHtml += '<div style="background:rgba(255,255,255,0.03); border:1px solid var(--border-subtle); border-radius:12px; padding:1.5rem; margin-bottom:1rem;">' +
            '<h4 style="color:var(--accent); margin-bottom:1rem;">Passenger ' + i + '</h4>' +
            '<div class="form-row" style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;">' +
                '<div class="form-group">' +
                    '<label>Full Name *</label>' +
                    '<input type="text" class="passenger-name" placeholder="John Doe" required style="width:100%; padding:10px; border-radius:8px; border:1px solid rgba(255,255,255,0.2); background:rgba(255,255,255,0.05); color:#fff;">' +
                '</div>' +
                '<div class="form-group">' +
                    '<label>Email *</label>' +
                    '<input type="email" class="passenger-email" placeholder="john@example.com" required style="width:100%; padding:10px; border-radius:8px; border:1px solid rgba(255,255,255,0.2); background:rgba(255,255,255,0.05); color:#fff;">' +
                '</div>' +
            '</div>' +
            '<div class="form-row" style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;">' +
                '<div class="form-group">' +
                    '<label>Phone Number *</label>' +
                    '<input type="tel" class="passenger-phone" placeholder="+91 9876543210" required style="width:100%; padding:10px; border-radius:8px; border:1px solid rgba(255,255,255,0.2); background:rgba(255,255,255,0.05); color:#fff;">' +
                '</div>' +
                '<div class="form-group">' +
                    '<label>Gender *</label>' +
                    '<select class="passenger-gender" required style="width:100%; padding:10px; border-radius:8px; border:1px solid rgba(255,255,255,0.2); background:rgba(255,255,255,0.05); color:#fff;">' +
                        '<option value="" style="background:#1e293b; color:#f1f5f9;">Select Gender</option>' +
                        '<option value="Male" style="background:#1e293b; color:#f1f5f9;">Male</option>' +
                        '<option value="Female" style="background:#1e293b; color:#f1f5f9;">Female</option>' +
                        '<option value="Other" style="background:#1e293b; color:#f1f5f9;">Other</option>' +
                    '</select>' +
                '</div>' +
            '</div>' +
            '<div class="form-group">' +
                '<label>Age *</label>' +
                '<input type="number" class="passenger-age" placeholder="25" min="1" max="120" required style="width:100%; padding:10px; border-radius:8px; border:1px solid rgba(255,255,255,0.2); background:rgba(255,255,255,0.05); color:#fff;">' +
            '</div>' +
        '</div>';
    }
    
    formHtml += '<div style="display:flex; gap:12px; margin-top:2rem;">' +
        '<button class="btn btn-accent" onclick="confirmPassengerDetails(' + routeId + ', \'' + type + '\', \'' + date + '\', ' + passengers + ')" style="flex:1;">' +
            '<i class="fas fa-check"></i> Confirm Details' +
        '</button>' +
        '<button class="btn btn-outline" onclick="closeModal(\'passengerModal\')" style="flex:1;">' +
            '<i class="fas fa-times"></i> Cancel' +
        '</button>' +
    '</div>' +
    '</div>';
    
    showModal('passengerModal', formHtml, false);
};

window.confirmPassengerDetails = async function (routeId, type, date, passengers) {
    var passengerDetails = [];
    var isValid = true;
    
    for (var i = 0; i < passengers; i++) {
        var name = $('.passenger-name').eq(i).val().trim();
        var email = $('.passenger-email').eq(i).val().trim();
        var phone = $('.passenger-phone').eq(i).val().trim();
        var gender = $('.passenger-gender').eq(i).val();
        var age = $('.passenger-age').eq(i).val();
        
        if (!name || !email || !phone || !gender || !age) {
            showToast('Please fill all details for Passenger ' + (i + 1), 'warning');
            isValid = false;
            break;
        }
        
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            showToast('Invalid email for Passenger ' + (i + 1), 'warning');
            isValid = false;
            break;
        }
        
        if (!/^[0-9]{10}$/.test(phone.replace(/[^0-9]/g, ''))) {
            showToast('Invalid phone number for Passenger ' + (i + 1) + ' (10 digits required)', 'warning');
            isValid = false;
            break;
        }
        
        if (age < 1 || age > 120) {
            showToast('Invalid age for Passenger ' + (i + 1), 'warning');
            isValid = false;
            break;
        }
        
        passengerDetails.push({ name: name, email: email, phone: phone, gender: gender, age: age });
    }
    
    if (!isValid) return;
    
    closeModal('passengerModal');
    showToast('Processing booking...', 'info', 2000);
    
    var offerCode = '';
    if ($('#offerCode').length) {
        offerCode = $('#offerCode').val() || '';
    }
    if (!offerCode && window.appliedOfferCode) {
        offerCode = window.appliedOfferCode;
    }
    offerCode = offerCode.trim().toUpperCase();
    
    var response = await apiCall(API_BASE + '/booking.php', 'POST', {
        item_type: type,
        route_id: routeId,
        booking_date: date,
        passengers: passengers,
        passenger_details: passengerDetails,
        offer_code: offerCode
    });

    if (response.data && response.data.success) {
        var bookingId = response.data.data.booking_id;
        
        // Apply offer usage if discount was applied
        if (offerCode) {
            await apiCall(API_BASE + '/offers.php', 'POST', {
                offer_code: offerCode,
                amount: window.bookingBaseTotal || 0,
                apply_usage: true
            });
        }
        
        // Load razorpay script if not exists
        if (typeof Razorpay === 'undefined') {
            await new Promise((resolve) => {
                var script = document.createElement('script');
                script.src = 'https://checkout.razorpay.com/v1/checkout.js';
                script.onload = resolve;
                document.head.appendChild(script);
            });
        }

        // 1. Create order
        var orderResponse = await apiCall(API_BASE + '/payment.php', 'POST', {
            action: 'create_order',
            booking_id: bookingId
        });
        
        if (!orderResponse.data || !orderResponse.data.success) {
            showToast(orderResponse.data ? orderResponse.data.message : 'Failed to initialize payment gateway.', 'error');
            return;
        }
        
        var orderData = orderResponse.data.data;
        
        // 2. Open Razorpay Checkout
        var options = {
            "key": orderData.key_id,
            "amount": orderData.amount * 100, // paise
            "currency": "INR",
            "name": "TravelMate",
            "description": "Booking Payment",
            "order_id": orderData.order_id,
            "handler": async function (response) {
                showToast('Payment successful! Verifying...', 'info', 3000);
                
                // 3. Verify Payment
                var verifyResponse = await apiCall(API_BASE + '/payment.php', 'POST', {
                    action: 'verify_payment',
                    booking_id: bookingId,
                    razorpay_payment_id: response.razorpay_payment_id,
                    razorpay_order_id: response.razorpay_order_id,
                    razorpay_signature: response.razorpay_signature
                });
                
                if (verifyResponse.data && verifyResponse.data.success) {
                    showToast('Booking confirmed successfully!', 'success');
                    setTimeout(function () {
                        window.location.href = 'dashboard.php';
                    }, 1200);
                } else {
                    showToast(verifyResponse.data ? verifyResponse.data.message : 'Payment verification failed.', 'error');
                }
            },
            "prefill": {
                "name": orderData.user_name,
                "email": orderData.user_email,
                "contact": orderData.user_phone
            },
            "theme": {
                "color": "#e84393"
            },
            "modal": {
                "ondismiss": function () {
                    showToast('Payment cancelled by user. Booking is Pending.', 'warning');
                }
            }
        };
        var rzp1 = new window.Razorpay(options);
        rzp1.open();
    } else {
        var msg = (response.data && response.data.message) || 'Booking failed. Please try again.';
        showToast(msg, 'error');
    }
};
