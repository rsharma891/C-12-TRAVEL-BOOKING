/**
 * TravelMate â€” Booking Engine v2
 * Booking.com-style 3-step flow:
 *   Step 1: List (compact rows / cards)
 *   Step 2: View Details modal  â†’ Continue
 *   Step 3: Passenger form modal â†’ Pay & Confirm â†’ Dashboard
 */

// â”€â”€â”€ Global Data Store â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
window.itemDataMap = {};   // key: "type_id"  â†’ item object
window.paxCounts   = {};   // key: "type_id"  â†’ integer

// â”€â”€â”€ Passenger counter â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
window.bePaxChange = function(key, delta) {
    if (!window.paxCounts[key]) window.paxCounts[key] = 1;
    var next = window.paxCounts[key] + delta;
    if (next < 1)  next = 1;
    if (next > 10) next = 10;
    window.paxCounts[key] = next;
    var el = document.getElementById('pax-' + key);
    if (el) el.textContent = next;
};

// â”€â”€â”€ Store item helper â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
window.beStoreItem = function(type, item) {
    var key = type + '_' + item.id;
    window.itemDataMap[key] = Object.assign({}, item, { itemType: type });
    if (!window.paxCounts[key]) window.paxCounts[key] = 1;
    return key;
};

// â”€â”€â”€ Helpers â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
function beFormatTime(dt) {
    if (!dt) return 'N/A';
    var d = new Date(dt);
    if (isNaN(d.getTime())) return dt;
    return d.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit', hour12: true });
}

function beCalcDuration(dep, arr) {
    if (!dep || !arr) return '';
    var d1 = new Date(dep), d2 = new Date(arr);
    if (isNaN(d1) || isNaN(d2)) return '';
    var mins = Math.round((d2 - d1) / 60000);
    if (mins <= 0) return '';
    var h = Math.floor(mins / 60), m = mins % 60;
    return h > 0 ? h + 'h ' + m + 'm' : m + 'm';
}

function beSanitize(str) {
    if (!str) return '';
    var d = document.createElement('div');
    d.textContent = String(str);
    return d.innerHTML;
}

function beCheckLogin() {
    var meta = document.querySelector('meta[name="user-id"]');
    return meta && meta.getAttribute('content');
}

// â”€â”€â”€ Passenger counter HTML widget â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
window.bePaxWidget = function(key, max) {
    max = max || 10;
    return (
        '<div class="be-pax-widget">' +
            '<button class="be-pax-btn" onclick="bePaxChange(\'' + key + '\',-1)" title="Remove">&#8722;</button>' +
            '<span class="be-pax-num" id="pax-' + key + '">1</span>' +
            '<button class="be-pax-btn" onclick="bePaxChange(\'' + key + '\',1)" title="Add">+</button>' +
        '</div>' +
        '<span class="be-pax-label">passengers</span>'
    );
};

// â”€â”€â”€ STEP 2: Details Modal â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
window.openDetailsPanel = function(type, id) {
    var key  = type + '_' + id;
    var item = window.itemDataMap[key];
    if (!item) {
        if (typeof showToast === 'function') showToast('Item details not found. Please reload.', 'error');
        return;
    }

    var icon = { train: 'fa-train', bus: 'fa-bus', flight: 'fa-plane', cab: 'fa-taxi', hotel: 'fa-hotel' }[type] || 'fa-ticket-alt';
    var iconBg = { train: 'linear-gradient(135deg,#3b82f6,#1d4ed8)', bus: 'linear-gradient(135deg,#22c55e,#15803d)', flight: 'linear-gradient(135deg,#e84393,#c7326e)', cab: 'linear-gradient(135deg,#f59e0b,#d97706)', hotel: 'linear-gradient(135deg,#a855f7,#7c3aed)' }[type] || 'linear-gradient(135deg,#667eea,#764ba2)';
    var typeLabel = { train: 'Train', bus: 'Bus', flight: 'Flight', cab: 'Cab', hotel: 'Hotel' }[type] || type;
    var depTime  = beFormatTime(item.departure_time);
    var arrTime  = beFormatTime(item.arrival_time);
    var duration = beCalcDuration(item.departure_time, item.arrival_time);
    var price    = parseFloat(item.price || 0);
    var pax      = window.paxCounts[key] || 1;
    var total    = price * pax;
    window.bookingBaseTotal = total;
    window.bookingDiscount = 0;
    var isHotel  = type === 'hotel';

    /* â”€â”€ Build detail sections based on type â”€â”€ */
    var routeLine = '';
    if (item.source && item.destination) {
        routeLine = (
            '<div class="be-timeline">' +
                '<div class="be-tl-point">' +
                    '<div class="be-tl-dot dep"></div>' +
                    '<div class="be-tl-info">' +
                        '<div class="be-tl-time">' + depTime + '</div>' +
                        '<div class="be-tl-place">' + beSanitize(item.source) + '</div>' +
                    '</div>' +
                '</div>' +
                '<div class="be-tl-line">' +
                    '<div class="be-tl-dur">' + (duration || '') + '</div>' +
                    '<div class="be-tl-track"><div class="be-tl-arrow"></div></div>' +
                '</div>' +
                '<div class="be-tl-point">' +
                    '<div class="be-tl-dot arr"></div>' +
                    '<div class="be-tl-info">' +
                        '<div class="be-tl-time">' + arrTime + '</div>' +
                        '<div class="be-tl-place">' + beSanitize(item.destination) + '</div>' +
                    '</div>' +
                '</div>' +
            '</div>'
        );
    }

    /* â”€â”€ Service-specific detail chips â”€â”€ */
    var chips = '';
    if (item.seat_type || item.class)     chips += beChip('fa-couch',    'Class',    item.seat_type || item.class);
    if (item.train_number)                chips += beChip('fa-hashtag',  'Train No', item.train_number);
    if (item.bus_number)                  chips += beChip('fa-hashtag',  'Bus No',   item.bus_number);
    if (item.flight_number)               chips += beChip('fa-hashtag',  'Flight',   item.flight_number);
    if (item.airline)                     chips += beChip('fa-plane',    'Airline',  item.airline);
    if (item.driver_name)                 chips += beChip('fa-user',     'Driver',   item.driver_name);
    if (item.available_seats != null)     chips += beChip('fa-chair',    'Seats Left', item.available_seats);
    if (item.rating)                      chips += beChip('fa-star',     'Rating',   item.rating + ' â˜…');

    /* â”€â”€ Fare info / policies â”€â”€ */
    var fareSection = (
        '<div class="be-detail-section">' +
            '<div class="be-ds-title"><i class="fas fa-file-invoice-dollar"></i> Fare &amp; Policy</div>' +
            '<div class="be-ds-row"><span>Price per person</span><span>₹' + price.toLocaleString('en-IN') + '</span></div>' +
            '<div class="be-ds-row"><span>' + (isHotel ? 'Guests' : 'Passengers') + '</span><span id="be-modal-pax">' + pax + '</span></div>' +
            '<div class="be-ds-row" id="be-modal-discount-row" style="display:none; color:#10b981;"><span>Discount</span><span id="be-modal-discount-amt">-₹0</span></div>' +
            '<div class="be-ds-row total-row"><span>Total</span><span id="be-modal-total">₹' + total.toLocaleString('en-IN') + '</span></div>' +
        '</div>'
    );

    var promoSection = (
        '<div class="be-detail-section" style="margin-top:1rem;">' +
            '<div class="be-ds-title"><i class="fas fa-tags"></i> Apply Offer</div>' +
            '<div style="display:flex; gap:8px;">' +
                '<input type="text" id="beOfferCode" placeholder="Enter promo code" style="flex:1; padding:8px 12px; border-radius:8px; border:1px solid rgba(255,255,255,0.1); background:rgba(0,0,0,0.2); color:#fff; outline:none; font-family:inherit;">' +
                '<button onclick="applyBeOffer(' + price + ')" style="background:var(--accent, #e84393); border:none; padding:0 15px; border-radius:8px; color:#fff; font-weight:600; cursor:pointer;">Apply</button>' +
            '</div>' +
            '<div id="beOfferMessage" style="margin-top:8px; font-size:0.8rem;"></div>' +
        '</div>'
    );

    var infoSection = '';
    if (!isHotel && type !== 'cab') {
        infoSection = (
            '<div class="be-detail-section">' +
                '<div class="be-ds-title"><i class="fas fa-info-circle"></i> Inclusions</div>' +
                beInfoRow('fa-check-circle', 'Confirmed seat', '') +
                beInfoRow('fa-check-circle', 'Cancellation allowed', 'With charges') +
                beInfoRow('fa-check-circle', 'ID proof required', 'At boarding') +
            '</div>'
        );
    }
    if (type === 'flight') {
        infoSection = (
            '<div class="be-detail-section">' +
                '<div class="be-ds-title"><i class="fas fa-suitcase"></i> Baggage</div>' +
                beInfoRow('fa-check-circle', '1 personal item', 'Included') +
                beInfoRow('fa-check-circle', '1 carry-on bag (7 kg)', 'Included') +
                beInfoRow('fa-check-circle', '1 checked bag (23 kg)', 'Included') +
            '</div>'
        );
    }
    if (type === 'hotel') {
        infoSection = (
            '<div class="be-detail-section">' +
                '<div class="be-ds-title"><i class="fas fa-concierge-bell"></i> Amenities</div>' +
                beInfoRow('fa-check-circle', 'Free Wi-Fi', 'Included') +
                beInfoRow('fa-check-circle', 'Breakfast', 'As per plan') +
                beInfoRow('fa-check-circle', 'Free cancellation', 'Before check-in') +
            '</div>'
        );
    }

    /* â”€â”€ Date context â”€â”€ */
    var bookingDate = getPageDate(type);

    // Build HTML with separate scrollable body and fixed footer
    var html = (
        '<div class="be-detail-modal">' +
            '<div class="be-dm-header">' +
                '<div class="be-dm-icon" style="background:' + iconBg + '">' +
                    '<i class="fas ' + icon + '"></i>' +
                '</div>' +
                '<div style="flex:1;min-width:0;">' +
                    '<h2 class="be-dm-title">Your ' + typeLabel + (item.destination ? ' to ' + beSanitize(item.destination) : '') + '</h2>' +
                    '<p class="be-dm-subtitle">' + beSanitize(item.name || '') + (item.description ? ' &middot; ' + beSanitize(item.description) : '') + '</p>' +
                '</div>' +
            '</div>' +
            '<div class="be-dm-body">' +
                routeLine +
                (chips ? '<div class="be-chips">' + chips + '</div>' : '') +
                infoSection +
                fareSection +
                promoSection +
            '</div>' +
            '<div class="be-dm-footer">' +
                '<div>' +
                    '<div class="be-dm-price" id="be-footer-total">₹' + total.toLocaleString('en-IN') + '<small> total</small></div>' +
                    '<div style="font-size:0.75rem;color:var(--text-muted);margin-top:2px;">' + pax + ' passenger' + (pax > 1 ? 's' : '') + ' &middot; ₹' + price.toLocaleString('en-IN') + '/person</div>' +
                '</div>' +
                '<button class="be-continue-btn" onclick="continueToPassengers(\'' + type + '\',' + id + ',\'' + bookingDate + '\')">' +
                    'Continue <i class="fas fa-arrow-right"></i>' +
                '</button>' +
            '</div>' +
        '</div>'
    );

    closeAllModals();
    if (typeof showModal === 'function') {
        showModal('beDetailsModal', html, false);
    }
};

function beChip(icon, label, value) {
    return (
        '<div class="be-chip">' +
            '<i class="fas ' + icon + '"></i>' +
            '<span><strong>' + label + ':</strong> ' + beSanitize(String(value)) + '</span>' +
        '</div>'
    );
}

function beInfoRow(icon, label, value) {
    return (
        '<div class="be-ds-row">' +
            '<span><i class="fas ' + icon + '" style="color:#10b981;margin-right:6px;"></i>' + label + '</span>' +
            '<span style="color:var(--text-muted);font-size:0.85rem;">' + value + '</span>' +
        '</div>'
    );
}

function getPageDate(type) {
    var selectors = {
        train:  '#train-date',
        bus:    '#bus-date',
        flight: '#flight-date',
        cab:    '#cab-date',
        hotel:  '#checkin-date'
    };
    var el = document.querySelector(selectors[type] || '');
    if (el && el.value) return el.value;
    return new Date().toISOString().split('T')[0];
}

function closeAllModals() {
    ['beDetailsModal', 'bePassengerModal', 'detailsModal', 'bookingModal'].forEach(function(id) {
        var el = document.getElementById(id);
        if (el) el.remove();
    });
    document.body.classList.remove('menu-open');
}

// â”€â”€â”€ STEP 3: Continue to Passenger Form â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
window.continueToPassengers = function(type, id, bookingDate) {
    if (!beCheckLogin()) {
        if (typeof showToast === 'function') showToast('Please login to make a booking.', 'warning');
        setTimeout(function() { window.location.href = '/travelmate1/frontend/login.php'; }, 1500);
        return;
    }

    var key  = type + '_' + id;
    var item = window.itemDataMap[key];
    if (!item) { if (typeof showToast === 'function') showToast('Item not found. Reload the page.', 'error'); return; }

    var passengers = window.paxCounts[key] || 1;
    if (!bookingDate) bookingDate = getPageDate(type);

    // Set global currentItem for script.js passenger form
    window.currentItem = item;

    // Store discount so `script.js` can use it
    window.appliedOfferCode = document.getElementById('beOfferCode') ? document.getElementById('beOfferCode').value.trim().toUpperCase() : '';

    // Close details modal
    var dm = document.getElementById('beDetailsModal');
    if (dm) dm.remove();
    document.body.classList.remove('menu-open');

    // Open passenger details form (from script.js)
    if (typeof showPassengerDetailsForm === 'function') {
        showPassengerDetailsForm(type, parseInt(id), bookingDate, passengers);
    } else {
        if (typeof showToast === 'function') showToast('Booking system not ready. Please refresh.', 'error');
    }
};

window.applyBeOffer = async function(pricePerPerson) {
    var codeInput = document.getElementById('beOfferCode');
    var code = codeInput ? codeInput.value.trim().toUpperCase() : '';
    window.appliedOfferCode = code;
    var msg = document.getElementById('beOfferMessage');
    
    if (!code) {
        msg.innerHTML = '<span style="color:#ef4444;">Please enter an offer code.</span>';
        return;
    }
    
    var pax = parseInt(document.getElementById('be-modal-pax').innerText) || 1;
    var baseTotal = pricePerPerson * pax;
    
    // Quick API call
    try {
        var opts = {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ offer_code: code, amount: baseTotal })
        };
        var csrf = document.querySelector('meta[name="csrf-token"]');
        if (csrf) {
            var body = { offer_code: code, amount: baseTotal, csrf_token: csrf.content };
            opts.body = JSON.stringify(body);
        }
        var response = await fetch('/travelmate1/api/offers.php', opts);
        var data = await response.json();
        
        if (data.success) {
            var discount = data.data.discount;
            var finalAmount = data.data.final_amount;
            window.bookingDiscount = discount;
            
            document.getElementById('be-modal-discount-row').style.display = 'flex';
            document.getElementById('be-modal-discount-amt').innerText = '-₹' + discount.toLocaleString('en-IN');
            document.getElementById('be-modal-total').innerText = '₹' + finalAmount.toLocaleString('en-IN');
            document.getElementById('be-footer-total').innerHTML = '₹' + finalAmount.toLocaleString('en-IN') + '<small> total</small>';
            
            msg.innerHTML = '<span style="color:#10b981;"><i class="fas fa-check-circle"></i> ' + data.message + '</span>';
        } else {
            window.bookingDiscount = 0;
            document.getElementById('be-modal-discount-row').style.display = 'none';
            document.getElementById('be-modal-total').innerText = '₹' + baseTotal.toLocaleString('en-IN');
            document.getElementById('be-footer-total').innerHTML = '₹' + baseTotal.toLocaleString('en-IN') + '<small> total</small>';
            msg.innerHTML = '<span style="color:#ef4444;"><i class="fas fa-times-circle"></i> ' + (data.message || 'Invalid offer code') + '</span>';
        }
    } catch(err) {
        msg.innerHTML = '<span style="color:#ef4444;">Error applying offer.</span>';
    }
};

// â”€â”€â”€ Compact Row builder (Trains / Bus / Flights) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
window.beCompactRow = function(item, type, opts) {
    opts = opts || {};
    var key       = beStoreItem(type, item);
    var icon      = opts.icon      || 'fa-ticket-alt';
    var numField  = opts.numField  || 'train_number';
    var seatColor = item.available_seats > 50 ? '#10b981' : (item.available_seats > 10 ? '#f59e0b' : '#ef4444');
    var price     = parseFloat(item.price || 0);

    var row = (
        '<div class="be-list-row">' +
            /* Left: icon + name */
            '<div class="be-lr-name">' +
                '<div class="be-lr-icon"><i class="fas ' + icon + '"></i></div>' +
                '<div>' +
                    '<div class="be-lr-title">' + beSanitize(item.name) + '</div>' +
                    (item[numField] ? '<div class="be-lr-sub">#' + beSanitize(item[numField]) + '</div>' : '') +
                '</div>' +
            '</div>' +
            /* Route */
            '<div class="be-lr-route">' +
                '<span>' + beSanitize(item.source || '') + '</span>' +
                '<i class="fas fa-long-arrow-alt-right be-lr-arrow"></i>' +
                '<span>' + beSanitize(item.destination || '') + '</span>' +
            '</div>' +
            /* Timing */
            '<div class="be-lr-timing">' +
                '<span class="be-lr-time dep">' + beFormatTime(item.departure_time) + '</span>' +
                (item.departure_time && item.arrival_time ? '<div class="be-lr-dur">' + (beCalcDuration(item.departure_time, item.arrival_time) || '&middot;') + '</div>' : '') +
                '<span class="be-lr-time arr">' + beFormatTime(item.arrival_time) + '</span>' +
            '</div>' +
            /* Class badge */
            '<div class="be-lr-class">' +
                '<span class="be-class-badge">' + beSanitize(item.seat_type || item.airline || 'Standard') + '</span>' +
            '</div>' +
            /* Seats */
            '<div class="be-lr-seats">' +
                '<span class="be-seat-num" style="color:' + seatColor + ';">' + (item.available_seats || 0) + '</span>' +
                '<span class="be-seat-lbl">left</span>' +
            '</div>' +
            /* Fare */
            '<div class="be-lr-fare">' +
                '<span class="be-fare-price">₹' + price.toLocaleString('en-IN') + '</span>' +
                '<span class="be-fare-lbl">/ person</span>' +
            '</div>' +
            /* Passengers + CTA */
            '<div class="be-lr-actions">' +
                '<div class="be-pax-zone">' + bePaxWidget(key, item.available_seats) + '</div>' +
                '<button class="be-view-btn" onclick="openDetailsPanel(\'' + type + '\',' + item.id + ')">' +
                    '<i class="fas fa-eye"></i> View Details' +
                '</button>' +
            '</div>' +
        '</div>'
    );
    return row;
};

// â”€â”€â”€ Card builder (Cabs / Hotels) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
window.beCard = function(item, type, opts) {
    opts = opts || {};
    var key      = beStoreItem(type, item);
    var icon     = opts.icon || 'fa-hotel';
    var perLabel = (type === 'hotel') ? '/night' : '/km';
    var fallback = (type === 'cab')
        ? 'https://images.unsplash.com/photo-1549317661-bd32c8ce0db2?w=600&q=70'
        : 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=600&q=70';
    var imgUrl   = (item.image && item.image.trim()) ? item.image : fallback;
    var price    = parseFloat(item.price || 0);
    var subtitle = '';
    if (type === 'cab')   subtitle = '<i class="fas fa-user"></i> ' + beSanitize(item.driver_name || 'Driver available');
    if (type === 'hotel') subtitle = '<i class="fas fa-location-dot"></i> ' + beSanitize(item.source || item.location || 'View location');

    var avail = item.available_seats > 0
        ? '<span class="be-avail available">Available</span>'
        : '<span class="be-avail unavailable">Unavailable</span>';

    return (
        '<div class="be-service-card">' +
            '<div class="be-card-img" style="background-image:url(\'' + imgUrl + '\')">' +
                avail +
            '</div>' +
            '<div class="be-card-body">' +
                '<h3 class="be-card-title">' + beSanitize(item.name) + '</h3>' +
                '<p class="be-card-sub">' + subtitle + '</p>' +
                '<div class="be-card-footer">' +
                    '<div>' +
                        '<div class="be-card-price">₹' + price.toLocaleString('en-IN') + '</div>' +
                        '<div class="be-card-per">' + perLabel + '</div>' +
                    '</div>' +
                    '<div class="be-card-cta">' +
                        '<div class="be-pax-zone">' + bePaxWidget(key, item.available_seats) + '</div>' +
                        '<button class="be-view-btn" onclick="openDetailsPanel(\'' + type + '\',' + item.id + ')">' +
                            '<i class="fas fa-eye"></i> View Details' +
                        '</button>' +
                    '</div>' +
                '</div>' +
            '</div>' +
        '</div>'
    );
};

// â”€â”€â”€ Styles â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
(function injectStyles() {
    if (document.getElementById('be-styles')) return;
    var s = document.createElement('style');
    s.id = 'be-styles';
    s.textContent = `
/* â”€â”€ List Row â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
.be-results-wrap {
    background: rgba(13,27,42,0.98);
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 12px 40px rgba(0,0,0,0.35);
    border: 1px solid rgba(255,255,255,0.07);
    margin: 1rem 0;
}
.be-results-header {
    background: linear-gradient(135deg,#667eea 0%,#764ba2 100%);
    padding: 1.25rem 1.75rem;
    color: #fff;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-size: 1.1rem;
    font-weight: 700;
    letter-spacing: 0.01em;
}
.be-list-row {
    display: grid;
    grid-template-columns: 2fr 1.4fr 1.2fr 1fr 0.8fr 1fr 1.6fr;
    align-items: center;
    gap: 0.5rem;
    padding: 1.1rem 1.25rem;
    border-bottom: 1px solid rgba(255,255,255,0.06);
    transition: background 0.2s;
}
.be-list-row:last-child { border-bottom: none; }
.be-list-row:hover { background: rgba(102,126,234,0.08); }
.be-list-header {
    display: grid;
    grid-template-columns: 2fr 1.4fr 1.2fr 1fr 0.8fr 1fr 1.6fr;
    gap: 0.5rem;
    padding: 0.75rem 1.25rem;
    background: rgba(102,126,234,0.08);
    border-bottom: 2px solid rgba(232,67,148,0.4);
    font-weight: 600;
    font-size: 0.82rem;
    color: rgba(148,163,184,0.9);
    text-transform: uppercase;
    letter-spacing: 0.06em;
}
.be-lr-name { display:flex; align-items:center; gap:0.75rem; }
.be-lr-icon {
    width: 44px; height: 44px; flex-shrink: 0;
    background: linear-gradient(135deg,#667eea,#764ba2);
    border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: 1.1rem;
    box-shadow: 0 4px 12px rgba(102,126,234,0.35);
}
.be-lr-title { font-weight: 700; font-size: 0.95rem; color: #e2e8f0; }
.be-lr-sub   { color: #64748b; font-size: 0.78rem; margin-top: 2px; }
.be-lr-route { display:flex; align-items:center; justify-content:center; gap:6px; font-weight:600; font-size:0.88rem; text-align:center; }
.be-lr-arrow { color:#e84393; font-size:0.9rem; }
.be-lr-timing { display:flex; flex-direction:column; align-items:center; gap:2px; }
.be-lr-time   { font-weight:700; font-size:0.88rem; }
.be-lr-time.dep { color:#e84393; }
.be-lr-time.arr { color:#10b981; }
.be-lr-dur    { font-size:0.72rem; color:#94a3b8; background:rgba(102,126,234,0.14); padding:2px 8px; border-radius:10px; }
.be-lr-class { text-align:center; }
.be-class-badge {
    display: inline-block;
    background: linear-gradient(135deg,#667eea,#764ba2);
    color: #fff;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.78rem;
    font-weight: 600;
    white-space: nowrap;
}
.be-lr-seats { display:flex; flex-direction:column; align-items:center; gap:2px; }
.be-seat-num { font-size:1.3rem; font-weight:800; }
.be-seat-lbl { font-size:0.72rem; color:#64748b; }
.be-lr-fare { text-align:right; }
.be-fare-price { font-size:1.2rem; font-weight:800; color:#e84393; display:block; }
.be-fare-lbl   { font-size:0.72rem; color:#64748b; }
.be-lr-actions { display:flex; flex-direction:column; align-items:center; gap:6px; }
.be-pax-zone { display:flex; flex-direction:column; align-items:center; gap:2px; }
.be-pax-widget { display:flex; align-items:center; gap:8px; }
.be-pax-btn {
    width:28px; height:28px; border-radius:50%;
    border:2px solid #e84393;
    background:transparent; color:#e84393;
    font-size:1.1rem; font-weight:700;
    cursor:pointer; display:flex; align-items:center; justify-content:center;
    transition:all 0.2s; line-height:1;
}
.be-pax-btn:hover { background:#e84393; color:#fff; box-shadow:0 0 10px rgba(232,67,148,0.4); }
.be-pax-num { min-width:24px; text-align:center; font-weight:700; font-size:1rem; color:#e2e8f0; }
.be-pax-label { font-size:0.7rem; color:#64748b; }
.be-view-btn {
    background: linear-gradient(135deg,#e84393,#c7326e);
    color: #fff;
    border: none;
    border-radius: 9px;
    padding: 0.55rem 1.1rem;
    font-size: 0.82rem;
    font-weight: 600;
    cursor: pointer;
    display: flex; align-items:center; gap:6px;
    transition: all 0.25s;
    white-space: nowrap;
    box-shadow: 0 4px 14px rgba(232,67,148,0.35);
}
.be-view-btn:hover { transform:translateY(-2px); box-shadow:0 8px 20px rgba(232,67,148,0.5); }

/* â”€â”€ Cards (Cabs / Hotels) â”€â”€ */
.be-cards-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 1.5rem;
    padding: 0.5rem 0;
}
.be-service-card {
    background: linear-gradient(145deg,rgba(27,45,66,0.95),rgba(13,27,42,0.9));
    border: 1px solid rgba(255,255,255,0.07);
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 6px 24px rgba(0,0,0,0.2);
    transition: transform 0.3s, box-shadow 0.3s;
}
.be-service-card:hover { transform:translateY(-6px); box-shadow:0 14px 36px rgba(0,0,0,0.3), 0 0 20px rgba(232,67,148,0.1); }
.be-card-img {
    height: 190px;
    background-size: cover;
    background-position: center;
    position: relative;
}
.be-avail {
    position: absolute; top:10px; right:10px;
    padding: 4px 12px; border-radius:10px;
    font-size:0.75rem; font-weight:700;
    -webkit-backdrop-filter: blur(8px);
    backdrop-filter: blur(8px);
}
.be-avail.available   { background:rgba(16,185,129,0.85); color:#fff; }
.be-avail.unavailable { background:rgba(239,68,68,0.85); color:#fff; }
.be-card-body { padding:1.25rem; }
.be-card-title { font-size:1.05rem; font-weight:700; margin-bottom:6px; color:#e2e8f0; }
.be-card-sub   { font-size:0.85rem; color:#94a3b8; margin-bottom:1rem; }
.be-card-footer { display:flex; justify-content:space-between; align-items:flex-end; padding-top:1rem; border-top:1px solid rgba(255,255,255,0.07); }
.be-card-price { font-size:1.4rem; font-weight:800; color:#e84393; }
.be-card-per   { font-size:0.75rem; color:#64748b; }
.be-card-cta   { display:flex; flex-direction:column; align-items:flex-end; gap:6px; }

/* â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
   DETAILS MODAL â€” flex column, scrollable body, pinned footer
   â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• */
.be-detail-modal {
    display: flex;
    flex-direction: column;
    height: 100%;
    flex: 1;
    overflow: hidden;
}

/* Header â€” never scrolls */
.be-dm-header {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1.25rem 1.5rem 1rem;
    border-bottom: 1px solid rgba(255,255,255,0.08);
    background: linear-gradient(135deg,rgba(102,126,234,0.1),rgba(118,75,162,0.07));
    flex-shrink: 0;
}
.be-dm-icon {
    width: 52px; height: 52px; flex-shrink: 0;
    border-radius: 14px;
    display:flex; align-items:center; justify-content:center;
    color:#fff; font-size:1.3rem;
    box-shadow: 0 6px 18px rgba(0,0,0,0.3);
}
.be-dm-title   { font-size:1.15rem; font-weight:800; margin:0 0 3px; color:#f1f5f9; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.be-dm-subtitle{ font-size:0.83rem; color:#94a3b8; margin:0; }

/* Body â€” scrollable */
.be-dm-body {
    flex: 1;
    min-height: 0;
    overflow-y: auto;
    padding: 1.25rem 1.5rem;
    scrollbar-width: thin;
    scrollbar-color: rgba(232,67,148,0.4) transparent;
}
.be-dm-body::-webkit-scrollbar { width: 5px; }
.be-dm-body::-webkit-scrollbar-track { background: transparent; }
.be-dm-body::-webkit-scrollbar-thumb { background: rgba(232,67,148,0.35); border-radius: 3px; }

/* Timeline */
.be-timeline {
    display:flex; align-items:center;
    background: rgba(102,126,234,0.07);
    border:1px solid rgba(102,126,234,0.18);
    border-radius:14px;
    padding:1.1rem 1.25rem;
    margin-bottom:1.25rem;
}
.be-tl-point { display:flex; align-items:center; gap:10px; }
.be-tl-dot {
    width:14px; height:14px; border-radius:50%; border:3px solid; flex-shrink:0;
}
.be-tl-dot.dep { border-color:#667eea; background:rgba(102,126,234,0.25); }
.be-tl-dot.arr { border-color:#10b981; background:rgba(16,185,129,0.25); }
.be-tl-time    { font-weight:800; font-size:1.05rem; color:#f1f5f9; }
.be-tl-place   { font-size:0.82rem; color:#94a3b8; margin-top:3px; }
.be-tl-line    { flex:1; display:flex; flex-direction:column; align-items:center; gap:5px; margin:0 1rem; }
.be-tl-dur     { font-size:0.75rem; color:#e84393; font-weight:700; background:rgba(232,67,148,0.12); padding:3px 10px; border-radius:12px; white-space:nowrap; }
.be-tl-track   { width:100%; height:2px; background:linear-gradient(90deg,#667eea,#e84393); border-radius:2px; position:relative; }
.be-tl-arrow::after {
    content:''; position:absolute; right:-1px; top:50%;
    transform:translateY(-50%);
    border:5px solid transparent; border-left-color:#e84393;
}

/* Chips */
.be-chips { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:1.25rem; }
.be-chip {
    display:flex; align-items:center; gap:6px;
    background:rgba(102,126,234,0.1); border:1px solid rgba(102,126,234,0.22);
    border-radius:9px; padding:6px 12px; font-size:0.82rem; color:#e2e8f0;
}
.be-chip i { color:#e84393; font-size:0.8rem; }

/* Detail sections */
.be-detail-section {
    background: rgba(255,255,255,0.02);
    border: 1px solid rgba(255,255,255,0.07);
    border-radius: 12px;
    padding: 1rem 1.1rem;
    margin-bottom: 1rem;
}
.be-ds-title {
    font-weight: 700; font-size: 0.88rem; color: #e2e8f0;
    margin-bottom: 0.75rem; display:flex; align-items:center; gap:7px;
}
.be-ds-title i { color: #e84393; }
.be-ds-row {
    display: flex; justify-content:space-between; align-items:center;
    padding: 7px 0; font-size: 0.88rem; color: #e2e8f0;
    border-bottom: 1px solid rgba(255,255,255,0.04);
}
.be-ds-row:last-child { border-bottom: none; }
.be-ds-row.total-row {
    font-weight:800; font-size:1rem; color:#e84393;
    margin-top:6px; padding-top:10px;
    border-top:1px solid rgba(232,67,148,0.25); border-bottom:none;
}

/* Footer â€” ALWAYS pinned, never scrolls */
.be-dm-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1rem 1.5rem;
    border-top: 1px solid rgba(255,255,255,0.1);
    background: linear-gradient(135deg,rgba(13,27,42,1),rgba(27,45,66,0.99));
    flex-shrink: 0;
}
.be-dm-price { font-size:1.55rem; font-weight:800; color:#e84393; line-height:1.15; }
.be-dm-price small { font-size:0.72rem; color:#94a3b8; font-weight:400; margin-left:2px; }
.be-continue-btn {
    background: linear-gradient(135deg,#1a6ef7,#0d5ce5);
    color: #fff;
    border: none;
    border-radius: 12px;
    padding: 0.8rem 2rem;
    font-size: 0.98rem;
    font-weight: 700;
    cursor: pointer;
    display: flex; align-items:center; gap:9px;
    transition: all 0.25s;
    box-shadow: 0 4px 18px rgba(26,110,247,0.4);
    white-space: nowrap;
}
.be-continue-btn:hover { opacity:0.92; transform:translateY(-2px); box-shadow:0 8px 24px rgba(26,110,247,0.55); }

/* No results / Loading */
.be-no-results {
    text-align:center; padding:4rem 2rem; color:#94a3b8;
}
.be-no-results i { font-size:3rem; margin-bottom:1rem; opacity:0.5; display:block; }
.be-no-results p { font-size:1rem; }
.be-loading { text-align:center; padding:4rem 2rem; }
.be-loading i { font-size:3rem; color:#e84393; animation:fa-spin 1s linear infinite; }

/* Responsive */
@media (max-width: 900px) {
    .be-list-row, .be-list-header {
        grid-template-columns: 1fr;
        gap: 0.4rem;
    }
    .be-list-row { border-radius:10px; margin-bottom:0.5rem; }
    .be-dm-header { padding: 1rem 1.2rem 0.8rem; }
    .be-dm-body { padding: 1rem 1.2rem; }
    .be-dm-footer { padding: 0.85rem 1.2rem; }
    .be-continue-btn { padding: 0.7rem 1.5rem; font-size:0.9rem; }
}
`;
    document.head.appendChild(s);
})();