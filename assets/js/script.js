/**
 * TravelMate — Main JavaScript v5
 * Professional upgrade: toasts, skeletons, booking modal, debounce, lazy images
 */

// ============================================================
// CONFIGURATION
// ============================================================
var API_BASE = '/travelmate1/api';

var TYPE_IMAGES = {
    hotel: ['https://images.unsplash.com/photo-1566073771259-6a8506099945?w=600&q=70',
        'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?w=600&q=70',
        'https://images.unsplash.com/photo-1551882547-ff40c63fe5fa?w=600&q=70',
        'https://images.unsplash.com/photo-1582719508461-905c673771fd?w=600&q=70'],
    train: ['https://images.unsplash.com/photo-1540026145354-2d8bd21a3bcc?w=600&q=70',
        'https://images.unsplash.com/photo-1474487548417-781cb71495f3?w=600&q=70'],
    bus: ['https://images.unsplash.com/photo-1570125909517-53cb21c89ff2?w=600&q=70',
        'https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?w=600&q=70'],
    flight: ['https://images.unsplash.com/photo-1436491865332-7a61a109cc05?w=600&q=70',
        'https://images.unsplash.com/photo-1464037866556-6812c9d1c72e?w=600&q=70'],
    cab: ['https://images.unsplash.com/photo-1610647752706-3bb12232b3ab?w=600&q=70',
        'https://images.unsplash.com/photo-1549317661-bd32c8ce0db2?w=600&q=70']
};

function getTypeImage(type, seed) {
    seed = seed || 0;
    var imgs = TYPE_IMAGES[type] || TYPE_IMAGES['hotel'];
    return imgs[seed % imgs.length];
}

var popularLocations = [
    'Goa', 'Manali', 'Jaipur', 'Udaipur', 'Mumbai', 'Delhi', 'Bangalore', 'Cochin',
    'Dubai', 'London', 'Singapore', 'Pune', 'Chennai', 'Agra', 'Kolkata', 'Gandhinagar',
    'Ahmedabad', 'Hyderabad', 'Mahabaleshwar', 'Mysore', 'Pondicherry', 'Lonavala'
];

// ============================================================
// HOMEPAGE TABS
// ============================================================
window.switchTab = function (type) {
    // Buttons
    $('.tab-btn').removeClass('active');
    $('.tab-btn[data-type="' + type + '"]').addClass('active');

    // Panels
    $('.hero-search-panel').addClass('hidden');
    $('#panel-' + type).removeClass('hidden');

    showToast('Switching to ' + type + '...', 'info', 800);
};

// = : API CALL WRAPPER : =
async function apiCall(url, method, body) {
    method = method || 'GET';
    var opts = {
        method: method,
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    };
    if (body && method !== 'GET') {
        var csrf = $('meta[name="csrf-token"]').attr('content') || '';
        body.csrf_token = csrf;
        opts.body = JSON.stringify(body);
    }
    try {
        var res = await fetch(url, opts);
        var data = await res.json();
        return { status: res.status, data: data };
    } catch (err) {
        console.error('API Error:', err);
        return { status: 500, data: { success: false, message: 'Network error. Please try again.' } };
    }
}

// ============================================================
// TOAST NOTIFICATION SYSTEM
// ============================================================
var TOAST_ICONS = {
    success: 'fa-circle-check',
    error: 'fa-circle-xmark',
    info: 'fa-circle-info',
    warning: 'fa-triangle-exclamation'
};

window.showToast = function (message, type, duration) {
    type = type || 'info';
    duration = duration || 4000;
    var id = 'toast-' + Date.now();
    var icon = TOAST_ICONS[type] || TOAST_ICONS.info;
    var $toast = $(
        '<div class="toast ' + type + '" id="' + id + '" role="alert">' +
        '<i class="fas ' + icon + '"></i>' +
        '<span>' + sanitizeHTML(message) + '</span>' +
        '<button class="toast-close" onclick="dismissToast(\'' + id + '\')">&times;</button>' +
        '</div>'
    );

    if ($('#toast-container').length === 0) {
        $('body').append('<div id="toast-container"></div>');
    }
    $('#toast-container').append($toast);

    setTimeout(function () { dismissToast(id); }, duration);
};

window.dismissToast = function (id) {
    var $t = $('#' + id);
    if (!$t.length) return;
    $t.addClass('removing');
    setTimeout(function () { $t.remove(); }, 320);
};

// ============================================================
// SKELETON CARDS
// ============================================================
function showSkeletonCards(containerId, n) {
    n = n || 6;
    var $c = $('#' + containerId);
    $c.empty();
    for (var i = 0; i < n; i++) {
        $c.append(
            '<div class="skeleton-card">' +
            '<div class="sk-img"></div>' +
            '<div class="sk-body">' +
            '<div class="sk-line w100"></div>' +
            '<div class="sk-line w75"></div>' +
            '<div class="sk-line w50"></div>' +
            '</div>' +
            '</div>'
        );
    }
}

// ============================================================
// STAR RATING HTML
// ============================================================
function renderStars(rating) {
    var r = Math.round(parseFloat(rating) || 0);
    r = Math.max(0, Math.min(5, r));
    var html = '<span class="card-stars">';
    for (var i = 1; i <= 5; i++) {
        html += '<i class="fa' + (i <= r ? 's' : 'r') + ' fa-star star' + (i <= r ? '' : ' empty') + '"></i>';
    }
    html += '</span>';
    return html;
}

function getAvailBadge(seats) {
    seats = parseInt(seats) || 0;
    if (seats === 0) return '<span class="avail-badge sold-out">Sold Out</span>';
    if (seats <= 5) return '<span class="avail-badge limited">Only ' + seats + ' left</span>';
    return '<span class="avail-badge available">Available</span>';
}

// ============================================================
// RENDER RESULTS — Booking.com/Airbnb style
// ============================================================
function renderResults(results, type) {
    var $c = $('#results-container');
    $c.empty();

    if (!results || results.length === 0) {
        $c.html(
            '<div class="no-results">' +
            '<i class="fas fa-search"></i>' +
            '<p>No results found. Try a different search.</p>' +
            '</div>'
        );
        return;
    }

    // Summary banner
    $c.append(
        '<div class="results-summary" style="grid-column:1/-1;">' +
        'Found <strong>' + results.length + '</strong> available ' +
        (type === 'hotel' ? 'hotels' : type + 's') +
        '</div>'
    );

    results.forEach(function (item, idx) {
        $c.append(buildCard(item, type, idx, false));
    });
}

function buildCard(item, type, idx, isRec) {
    var title = sanitizeHTML(item.name || 'Unknown');
    var subtitle = sanitizeHTML(getServiceSubtitle(item, type));
    var desc = sanitizeHTML(item.description || '');
    var fallbackImg = getTypeImage(type, idx);
    var imgUrl = (item.image && item.image.trim() !== '') ? item.image : fallbackImg;
    var price = parseFloat(item.price || 0);
    var stars = renderStars(item.rating_value || 0);
    var avail = getAvailBadge(item.available_seats);
    var rCount = item.review_count > 0 ? '(' + item.review_count + ' reviews)' : '(No reviews)';
    var ratingNum = item.rating_value > 0 ? parseFloat(item.rating_value).toFixed(1) : 'New';
    var perLabel = type === 'hotel' ? '/night' : '/person';

    var recBadge = isRec ? '<span class="rec-badge"><i class="fas fa-fire-flame-curved"></i> Top Rated</span>' : '';

    return (
        '<div class="result-card' + (isRec ? ' recommendation-card' : '') + '" data-id="' + item.id + '">' +
        '<div class="card-image" style="background-image:url(\'' + imgUrl + '\')" onerror="this.style.backgroundImage=\'url(' + fallbackImg + ')\'">' +
        recBadge +
        avail +
        '<span class="rating-badge"><i class="fas fa-star"></i> ' + ratingNum + ' ' + rCount + '</span>' +
        '</div>' +
        '<div class="card-content">' +
        '<h3 title="' + title + '">' + title + '</h3>' +
        '<p class="card-location"><i class="fas fa-location-dot"></i> ' + subtitle + '</p>' +
        stars +
        (desc ? '<p class="card-description">' + desc + '</p>' : '') +
        '<div class="card-footer">' +
        '<div>' +
        '<span class="card-price">₹' + price.toLocaleString('en-IN') + '</span>' +
        '<small>' + perLabel + '</small>' +
        '</div>' +
        '<div style="display:flex;gap:6px;">' +
        '<button class="btn btn-outline btn-sm" onclick="openDetailsModal(\'' + type + '\',' + item.id + ')">Details</button>' +
        '<button class="btn btn-accent btn-sm" onclick="openBookingModal(\'' + type + '\',' + item.id + ')">Book Now</button>' +
        '</div>' +
        '</div>' +
        '</div>' +
        '</div>'
    );
}

// ============================================================
// SERVICE HELPERS
// ============================================================
function getServiceTitle(item, type) { return item.name || 'Unknown'; }

function getServiceSubtitle(item, type) {
    var d = item.details || {};
    switch (type) {
        case 'train': return (item.source || '') + ' → ' + (item.destination || '') + (item.seat_type ? ' | ' + item.seat_type : '') + (item.train_number ? ' | ' + item.train_number : '');
        case 'bus': return (item.source || '') + ' → ' + (item.destination || '') + (d.operator ? ' | ' + d.operator : '');
        case 'flight': return (item.source || '') + ' → ' + (item.destination || '') + (d.airline ? ' | ' + d.airline : '');
        case 'cab': return 'Driver: ' + (item.driver_name || 'Available') + ' | ₹' + (item.price || 0) + '/km';
        case 'hotel': return (item.source || 'Multiple locations') + (d.rating ? ' | ' + d.rating + '★ Hotel' : '');
        default: return (item.source || '') + (item.destination ? ' → ' + item.destination : '');
    }
}

// ============================================================
// SEARCH FUNCTION
// ============================================================
var _searchTimer = null;

async function performSearch(type) { await searchCategory(type); }

var _inflight = {};
var _searchTimers = {};
var _currentSearchType = '';
var _currentSearchPage = 1;

async function performSearch(type) { await searchCategory(type, 1); }

async function searchCategory(type, page) {
    page = page || 1;
    _currentSearchType = type;
    _currentSearchPage = page;

    if (_inflight[type]) return;
    _inflight[type] = true;

    var source = $('input[name="source"]').val() || '';
    var dest = $('input[name="destination"]').val() || '';
    var loc = $('input[name="location"]').val() || '';
    var searchSrc = (type === 'hotel') ? loc : source;
    var searchDest = (type === 'hotel') ? '' : dest;

    var url = API_BASE + '/search.php?type=' + encodeURIComponent(type) + '&page=' + page;
    if (searchSrc) url += '&source=' + encodeURIComponent(searchSrc);
    if (searchDest) url += '&destination=' + encodeURIComponent(searchDest);

    if (page === 1) showSkeletonCards('results-container', 6);

    var response = await apiCall(url);
    _inflight[type] = false;

    if (response.data && response.data.success && response.data.data && response.data.data.length > 0) {
        renderResults(response.data.data, type);
        renderSearchPagination(response.data.pagination, type);
    } else {
        var msg = (response.data && response.data.message) || 'No results found.';
        $('#results-container').html(
            '<div class="no-results" style="grid-column:1/-1;">' +
            '<i class="fas fa-plane-slash"></i>' +
            '<p>' + sanitizeHTML(msg) + '</p>' +
            '<small style="color:var(--text-muted)">Try a different city or leave blank to see all.</small>' +
            '</div>'
        );
        $('#search-pagination').empty();
    }
}

function renderSearchPagination(pagination, type) {
    var $pag = $('#search-pagination');
    if (!$pag.length) {
        $('#results-container').after('<div id="search-pagination" class="search-pagination"></div>');
        $pag = $('#search-pagination');
    }
    $pag.empty();
    if (!pagination || pagination.pages <= 1) return;

    var current = pagination.page;
    var total = pagination.pages;

    var html = '';
    if (current > 1) {
        html += '<button class="pag-btn" onclick="searchCategory(\'' + type + '\',' + (current - 1) + ')">' +
            '<i class="fas fa-chevron-left"></i></button>';
    }
    for (var i = 1; i <= total; i++) {
        html += '<button class="pag-btn' + (i === current ? ' pag-active' : '') + '" onclick="searchCategory(\'' + type + '\',' + i + ')">' + i + '</button>';
    }
    if (current < total) {
        html += '<button class="pag-btn" onclick="searchCategory(\'' + type + '\',' + (current + 1) + ')">' +
            '<i class="fas fa-chevron-right"></i></button>';
    }
    $pag.html(html);
}

// AJAX live-search: auto-trigger on input with 400ms debounce
function setupLiveSearch(type) {
    var $inputs = $('input[name="source"], input[name="destination"], input[name="location"]');
    $inputs.on('input', function () {
        clearTimeout(_searchTimers[type]);
        _searchTimers[type] = setTimeout(function () {
            searchCategory(type, 1);
        }, 400);
    });
}


// ============================================================
// RECOMMENDATIONS LOADER
// ============================================================
window.loadRecommendationsSection = async function (type) {
    var containerId = 'recommendations-container';
    showSkeletonCards(containerId, 6);

    var response = await apiCall(API_BASE + '/recommendations.php?type=' + type + '&limit=6');

    var $c = $('#' + containerId);
    $c.empty();

    if (response.data && response.data.success && response.data.data && response.data.data.length > 0) {
        response.data.data.forEach(function (item, idx) {
            $c.append(buildCard(item, type, idx, true));
        });
    } else {
        $c.html(
            '<div class="no-results" style="grid-column:1/-1;">' +
            '<i class="fas fa-star"></i>' +
            '<p>Recommendations will appear here once we have some bookings and reviews.</p>' +
            '</div>'
        );
    }
};

// alias used by some pages
window.loadRecommendations = window.loadRecommendationsSection;

// ============================================================
// DETAILS MODAL
// ============================================================
var currentItem = null;

window.openDetailsModal = async function (type, id) {
    showToast('Loading details…', 'info', 2000);
    var response = await apiCall(API_BASE + '/search.php?id=' + id);
    if (!response.data || !response.data.success) {
        showToast('Failed to load details. Please try again.', 'error');
        return;
    }

    var item = response.data.data;
    if (!item) { showToast('Item not found.', 'error'); return; }

    currentItem = item;
    currentItem.itemType = type;
    var d = item.details || {};
    var imgUrl = item.image || getTypeImage(type, id % 4);
    var stars = renderStars(item.rating_value || 0);

    // Build amenities from details object
    var amenities = '';
    var amenityMap = {
        class: 'Train Class', operator: 'Operator', airline: 'Airline',
        car_type: 'Cab Type', rating: 'Star Rating', amenities: 'Amenities'
    };
    Object.keys(d).forEach(function (k) {
        if (d[k] && amenityMap[k]) {
            amenities += '<span class="amenity-chip"><i class="fas fa-check-circle"></i> ' + amenityMap[k] + ': ' + sanitizeHTML(String(d[k])) + '</span>';
        }
    });

    var html = '<div class="detail-modal-content">' +
        '<img src="' + imgUrl + '" class="modal-img" alt="' + sanitizeHTML(item.name) + '" onerror="this.style.display=\'none\'">' +
        '<h2>' + sanitizeHTML(item.name) + '</h2>' +
        '<p class="subtitle"><i class="fas fa-location-dot"></i> ' + sanitizeHTML(getServiceSubtitle(item, type)) + '</p>' +
        '<div id="modal-rating-stars">' + stars + '</div>' +
        '<div class="detail-info-row">' +
        '<div class="detail-info-chip"><strong>Price</strong>₹' + parseFloat(item.price).toLocaleString('en-IN') + '</div>' +
        '<div class="detail-info-chip"><strong>Availability</strong>' + (item.available_seats || 'N/A') + ' seats/rooms</div>' +
        (item.departure_time ? '<div class="detail-info-chip"><strong>Departs</strong>' + item.departure_time + '</div>' : '') +
        (item.arrival_time ? '<div class="detail-info-chip"><strong>Arrives</strong>' + item.arrival_time + '</div>' : '') +
        '</div>' +
        (item.description ? '<p style="color:var(--text-muted);font-size:0.9rem;margin-bottom:1rem;">' + sanitizeHTML(item.description) + '</p>' : '') +
        (amenities ? '<div class="details-amenities">' + amenities + '</div>' : '') +
        '<div id="reviews-area"></div>' +
        '<button class="btn btn-accent btn-full mt-2" onclick="openBookingModal(\'' + type + '\',' + id + ')"><i class="fas fa-calendar-check"></i> Book Now</button>' +
        '</div>';

    showModal('detailsModal', html, true);
    loadReviews(type, id);
};

// ============================================================
// BOOKING MODAL
// ============================================================
window.openBookingModal = async function (type, id) {
    var userMeta = $('meta[name="user-id"]').attr('content');
    if (!userMeta) {
        showToast('Please login to make a booking.', 'warning');
        setTimeout(function () { window.location.href = '/travelmate1/frontend/login.php'; }, 1500);
        return;
    }

    // Fetch item details if not already loaded
    if (!currentItem || currentItem.id != id || currentItem.itemType != type) {
        showToast('Loading details…', 'info', 1000);
        var response = await apiCall(API_BASE + '/search.php?type=' + type + '&id=' + id);
        if (!response.data || !response.data.success || !response.data.data) {
            showToast('Failed to load details. Please try again.', 'error');
            return;
        }
        currentItem = response.data.data;
        currentItem.itemType = type;
    }

    var item = currentItem;
    var today = new Date().toISOString().split('T')[0];
    var maxD = new Date(); maxD.setFullYear(maxD.getFullYear() + 1);
    var maxStr = maxD.toISOString().split('T')[0];
    var price = parseFloat(item.price || 0);
    var isHotel = type === 'hotel';

    var formHtml =
        '<div class="booking-form">' +
        '<h2><i class="fas fa-calendar-check" style="color:var(--accent)"></i> Book: ' + sanitizeHTML(item.name) + '</h2>' +
        '<div class="item-summary">' +
        '<i class="fas fa-location-dot"></i> ' + sanitizeHTML(getServiceSubtitle(item, type)) +
        ' &nbsp;|&nbsp; <i class="fas fa-tag"></i> ₹' + price.toLocaleString('en-IN') + (isHotel ? '/night' : '/person') +
        '</div>' +
        (isHotel ?
            '<div class="form-row">' +
            '<div class="form-group"><label>Check-in Date</label><input type="date" id="checkIn" min="' + today + '" max="' + maxStr + '" value="' + today + '" onchange="calcHotelTotal(' + price + ')"></div>' +
            '<div class="form-group"><label>Check-out Date</label><input type="date" id="checkOut" min="' + today + '" max="' + maxStr + '" onchange="calcHotelTotal(' + price + ')"></div>' +
            '</div>' +
            '<div class="form-group"><label>Guests</label><input type="number" id="bookingPassengers" min="1" max="10" value="1" onchange="calcHotelTotal(' + price + ')"></div>'
            :
            '<div class="form-group"><label>Travel Date</label><input type="date" id="checkIn" min="' + today + '" max="' + maxStr + '" value="' + today + '"></div>' +
            '<div class="form-group"><label>Passengers</label><input type="number" id="bookingPassengers" min="1" max="10" value="1" onchange="calcTripTotal(' + price + ')"></div>'
        ) +
        '<div class="form-group">' +
            '<label>Have a Promo Code?</label>' +
            '<div style="display:flex; gap:8px;">' +
                '<input type="text" id="offerCode" placeholder="Enter offer code" style="flex:1; padding:10px; border-radius:8px; border:1px solid rgba(255,255,255,0.2); background:rgba(255,255,255,0.05); color:#fff;">' +
                '<button onclick="applyOffer()" style="padding:10px 20px; background:var(--accent); color:#fff; border:none; border-radius:8px; cursor:pointer; white-space:nowrap;">Apply</button>' +
            '</div>' +
            '<div id="offerMessage" style="margin-top:8px; font-size:0.85rem;"></div>' +
        '</div>' +
        '<div class="price-breakdown" style="text-align:center;">' +
        '<div class="price-row" style="justify-content:center;"><span>' + (isHotel ? 'Per night' : 'Per person') + '</span><span>₹' + price.toLocaleString('en-IN') + '</span></div>' +
        '<div class="price-row" id="nightsRow" style="' + (isHotel ? 'justify-content:center;' : 'display:none') + '"><span>Nights</span><span id="nightsCount">1</span></div>' +
        '<div class="price-row" id="discountRow" style="display:none; justify-content:center; color:#2ecc71;"><span>Discount</span><span id="discountAmount">-₹0</span></div>' +
        '<div class="price-row total" style="justify-content:center;"><span>Total</span><span id="bookingTotal">₹' + price.toLocaleString('en-IN') + '</span></div>' +
        '</div>' +
        '<button class="btn btn-accent btn-full mt-1" id="confirmBookingBtn" onclick="submitBooking(\'' + type + '\', ' + item.id + ')"><i class="fas fa-lock"></i> Confirm & Pay</button>' +
        '<p style="text-align:center;font-size:0.78rem;color:var(--text-muted);margin-top:8px;"><i class="fas fa-shield-halved"></i> Secure booking &nbsp;|&nbsp; <i class="fas fa-rotate-left"></i> Free cancellation</p>' +
        '</div>';

    // Close details modal if open, open booking modal
    $('#detailsModal').remove();
    showModal('bookingModal', formHtml, false);

    // Set checkout to tomorrow by default for hotels
    if (isHotel) {
        var tom = new Date(); tom.setDate(tom.getDate() + 1);
        $('#checkOut').val(tom.toISOString().split('T')[0]);
        calcHotelTotal(price);
    }
};

window.calcHotelTotal = function (pricePerNight) {
    var ci = new Date($('#checkIn').val());
    var co = new Date($('#checkOut').val());
    var nights = Math.max(1, Math.round((co - ci) / 86400000));
    var guests = parseInt($('#bookingPassengers').val()) || 1;
    var total = pricePerNight * nights * guests;
    $('#nightsCount').text(nights);
    $('#bookingTotal').text('₹' + total.toLocaleString('en-IN'));
    $('#nightsRow').show();
    window.bookingBaseTotal = total;
    applyStoredDiscount();
};

window.calcTripTotal = function (pricePerPerson) {
    var pass = parseInt($('#bookingPassengers').val()) || 1;
    var total = pricePerPerson * pass;
    $('#bookingTotal').text('₹' + total.toLocaleString('en-IN'));
    window.bookingBaseTotal = total;
    applyStoredDiscount();
};

window.bookingDiscount = 0;
window.bookingBaseTotal = 0;

window.applyOffer = async function() {
    var code = $('#offerCode').val().trim().toUpperCase();
    var $msg = $('#offerMessage');
    
    if (!code) {
        $msg.html('<span style="color:#e74c3c;">Please enter an offer code</span>');
        return;
    }
    
    var total = window.bookingBaseTotal || parseFloat($('#bookingTotal').text().replace('₹', '').replace(/,/g, ''));
    
    var response = await apiCall(API_BASE + '/offers.php', 'POST', {
        offer_code: code,
        amount: total
    });
    
    if (response.data && response.data.success) {
        window.bookingDiscount = response.data.data.discount;
        var finalAmount = response.data.data.final_amount;
        
        $('#discountRow').show();
        $('#discountAmount').text('-₹' + window.bookingDiscount.toLocaleString('en-IN'));
        $('#bookingTotal').text('₹' + finalAmount.toLocaleString('en-IN'));
        $msg.html('<span style="color:#2ecc71;"><i class="fas fa-check-circle"></i> ' + response.data.message + '</span>');
    } else {
        window.bookingDiscount = 0;
        $('#discountRow').hide();
        $msg.html('<span style="color:#e74c3c;"><i class="fas fa-times-circle"></i> ' + (response.data.message || 'Invalid offer code') + '</span>');
    }
};

function applyStoredDiscount() {
    if (window.bookingDiscount > 0) {
        var total = window.bookingBaseTotal;
        var finalAmount = total - window.bookingDiscount;
        $('#discountRow').show();
        $('#discountAmount').text('-₹' + window.bookingDiscount.toLocaleString('en-IN'));
        $('#bookingTotal').text('₹' + finalAmount.toLocaleString('en-IN'));
    }
}

window.submitBooking = async function (type, routeId) {
    var date = $('#checkIn').val();
    var passengers = parseInt($('#bookingPassengers').val()) || 1;

    // Validate booking form
    if (!date) {
        showToast('Please select a travel date.', 'warning');
        return;
    }
    if (passengers < 1 || passengers > 10) {
        showToast('Passengers must be between 1 and 10.', 'warning');
        return;
    }

    // Show passenger details form
    showPassengerDetailsForm(type, routeId, date, passengers);
};

window.confirmPassengerBooking = async function (type, routeId, date, passengers, collectedPassengers) {
    var $btn = $('#confirmBookingBtn');
    $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Processing…');

    // Use pre-collected passenger data (collected before modal closed)
    var p = (collectedPassengers && collectedPassengers.length > 0) ? collectedPassengers[0] : {};

    var offerCode = ($('#offerCode').val() || window.appliedOfferCode || '').trim().toUpperCase();

    var response = await apiCall(API_BASE + '/booking.php', 'POST', {
        item_type: type,
        route_id: routeId,
        booking_date: date,
        passengers: passengers,
        passenger_name: p.name || '',
        passenger_email: p.email || '',
        passenger_phone: p.phone || '',
        passenger_gender: p.gender || '',
        passenger_age: p.age || 0,
        offer_code: offerCode
    });

    if (response.data && response.data.success) {
        var bookingId = response.data.data.booking_id;
        
        // Apply offer usage if discount was applied
        if (offerCode) {
            await apiCall(API_BASE + '/offers.php', 'POST', {
                offer_code: offerCode,
                amount: window.bookingBaseTotal,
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
            $btn.prop('disabled', false).html('<i class="fas fa-lock"></i> Confirm & Pay');
            return;
        }
        
        var orderData = orderResponse.data.data;
        var paymentMode = orderResponse.data.mode || 'razorpay';
        
        if (paymentMode === 'simulated') {
            // ── Simulated Payment UI (no real Razorpay keys) ──
            showSimulatedPayment(bookingId, orderData, $btn);
            return;
        }
        
        // 2. Open Razorpay Checkout (real mode)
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
                    $btn.prop('disabled', false).html('<i class="fas fa-lock"></i> Retry Payment');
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
                    $btn.prop('disabled', false).html('<i class="fas fa-lock"></i> Retry Payment');
                }
            }
        };
        var rzp1 = new window.Razorpay(options);
        rzp1.open();
    } else {
        var msg = (response.data && response.data.message) || 'Booking failed. Please try again.';
        showToast(msg, 'error');
        $btn.prop('disabled', false).html('<i class="fas fa-lock"></i> Confirm & Pay');
    }
};

// ============================================================
// REVIEWS
// ============================================================
window.loadReviews = async function (type, routeId) {
    var response = await apiCall(API_BASE + '/reviews.php?route_id=' + routeId + '&type=' + type);
    if (!response.data || !response.data.success) return;

    var reviews = response.data.data || [];
    var stats = response.data.stats || { average_rating: 0, review_count: 0 };
    
    if ($('#modal-rating-stars').length) {
        $('#modal-rating-stars').html(renderStars(stats.average_rating));
    }

    var html =
        '<div class="reviews-section">' +
        '<h3 style="margin-bottom:1rem"><i class="fas fa-comments"></i> Customer Reviews</h3>' +
        '<div style="background:linear-gradient(135deg,rgba(232,67,148,0.08),rgba(255,107,53,0.06));border:1px solid var(--border-subtle);border-radius:8px;padding:1rem;display:flex;justify-content:space-between;align-items:center;margin-bottom:1.2rem">' +
        '<div>' +
        '<p style="font-size:0.78rem;color:var(--text-muted);margin-bottom:2px">Average Rating</p>' +
        '<p style="font-size:2rem;font-weight:800;color:var(--warning);">' + parseFloat(stats.average_rating).toFixed(1) + ' ⭐</p>' +
        '</div>' +
        '<p style="font-size:0.85rem;color:var(--text-muted)">' + stats.review_count + ' reviews</p>' +
        '</div>';

    if (reviews.length === 0) {
        html += '<p style="color:var(--text-muted);font-style:italic;font-size:0.88rem">No reviews yet. Be the first to review after your trip!</p>';
    } else {
        reviews.forEach(function (r) {
            html +=
                '<div class="review-item">' +
                '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">' +
                '<strong style="color:var(--text);font-size:0.9rem">' + sanitizeHTML(r.user_name || 'Anonymous') + '</strong>' +
                '<span style="color:var(--warning);font-size:0.85rem">' + renderStars(r.rating) + '</span>' +
                '</div>' +
                '<p style="color:var(--text-muted);font-size:0.85rem;margin-bottom:4px">' + sanitizeHTML(r.comment || '') + '</p>' +
                '<p style="font-size:0.75rem;color:var(--text-muted)">' + formatDate(r.created_at) + '</p>' +
                '</div>';
        });
    }

    // Review submission form (only shown if user is logged in)
    var userLoggedIn = $('meta[name="user-id"]').attr('content');
    if (userLoggedIn) {
        html +=
            '<div class="review-form-wrap" style="margin-top:1.5rem;padding-top:1.2rem;border-top:1px solid var(--border-subtle);">' +
            '<h4 style="color:var(--text);margin-bottom:0.8rem;font-size:0.95rem"><i class="fas fa-star" style="color:var(--warning)"></i> Write a Review</h4>' +
            '<div class="star-picker" style="display:flex;gap:6px;margin-bottom:0.8rem;" id="starPicker">' +
            [1, 2, 3, 4, 5].map(function (n) {
                return '<span data-val="' + n + '" onclick="setReviewStar(' + n + ')" style="font-size:1.6rem;cursor:pointer;color:var(--border-subtle);transition:color 0.2s" title="' + n + ' star">★</span>';
            }).join('') +
            '</div>' +
            '<input type="hidden" id="reviewRating" value="0">' +
            '<textarea id="reviewComment" placeholder="Share your experience..." rows="3" style="width:100%;padding:0.75rem;border-radius:8px;border:1.5px solid var(--border-subtle);background:var(--bg-input);color:var(--text);font-size:0.88rem;resize:vertical;box-sizing:border-box;font-family:inherit;margin-bottom:0.7rem;"></textarea>' +
            '<button onclick="submitReview(\'' + type + '\', ' + routeId + ')" class="btn btn-accent" style="padding:0.6rem 1.5rem;">' +
            '<i class="fas fa-paper-plane"></i> Submit Review</button>' +
            '</div>';
    }

    html += '</div>';
    $('#reviews-area').html(html);
};

window.setReviewStar = function (val) {
    $('#reviewRating').val(val);
    $('#starPicker span').each(function (i) {
        $(this).css('color', i < val ? 'var(--warning)' : 'var(--border-subtle)');
    });
};

window.submitReview = async function (type, routeId) {
    var rating = parseInt($('#reviewRating').val()) || 0;
    var comment = $('#reviewComment').val().trim();
    var csrf = $('meta[name="csrf-token"]').attr('content');

    if (!rating || rating < 1 || rating > 5) {
        showToast('Please select a star rating (1–5).', 'warning');
        return;
    }
    if (!comment || comment.length < 5) {
        showToast('Please write at least 5 characters in your review.', 'warning');
        return;
    }

    // We need a booking_id — look for it in the page URL params or the currentItem
    // Try to find user's confirmed booking for this route via the bookings API
    showToast('Submitting review…', 'info', 2000);
    var bookResp = await apiCall(API_BASE + '/booking.php?action=user_bookings');
    if (!bookResp.data || !bookResp.data.success) {
        showToast('Could not verify your booking. Please make sure you have a confirmed booking for this service.', 'error');
        return;
    }
    var bookings = bookResp.data.data || [];
    var confirmed = bookings.find(function (b) { return String(b.route_name) === String(currentItem.name) && b.status === 'Confirmed'; });
    if (!confirmed) {
        showToast('You can only review services you have booked and confirmed.', 'warning');
        return;
    }

    var resp = await apiCall(API_BASE + '/reviews.php', 'POST', {
        booking_id: confirmed.id,
        rating: rating,
        comment: comment,
        csrf_token: csrf
    });
    if (resp.data && resp.data.success) {
        showToast('Review submitted! Thank you.', 'success');
        // Reload reviews
        setTimeout(function () { loadReviews(type, routeId); }, 800);
    } else {
        var msg = (resp.data && resp.data.message) || 'Failed to submit review.';
        showToast(msg, 'error');
    }
};

// ============================================================
// MODAL ENGINE
// ============================================================
window.showModal = function (id, content, wide) {
    $('#' + id).remove();
    var cls = 'modal-content' + (wide ? ' modal-wide' : '');
    $('body').append(
        '<div id="' + id + '" class="modal" style="display:flex">' +
        '<div class="' + cls + '">' +
        '<span class="close-btn" onclick="closeModal(\'' + id + '\')">&times;</span>' +
        content +
        '</div>' +
        '</div>'
    );
    $('body').addClass('menu-open');
};

window.closeModal = function (id) {
    $('#' + id).remove();
    $('body').removeClass('menu-open');
};

$(document).on('click', '.modal', function (e) {
    if ($(e.target).hasClass('modal')) {
        $(e.target).remove();
        $('body').removeClass('menu-open');
    }
});

// ============================================================
// MOBILE MENU
// ============================================================
function setupMobileMenu() {
    adjustBodyLayout();
    $(window).on('resize', adjustBodyLayout);
}

function adjustBodyLayout() {
    var isDesktop = window.innerWidth > 1024;
    if (isDesktop) {
        $('.mobile-header-bar').hide();
        $('header').removeClass('active');
        $('#menuOverlay').removeClass('active');
        $('body').removeClass('menu-open');
    } else {
        $('.mobile-header-bar').show();
    }
}

window.toggleMobileMenu = function () {
    var $sidebar = $('header');
    var $overlay = $('#menuOverlay');
    var $spans = $('.menu-toggle span');

    $sidebar.toggleClass('active');
    $overlay.toggleClass('active');
    $('body').toggleClass('menu-open');

    if ($sidebar.hasClass('active')) {
        $spans.eq(0).css({ transform: 'rotate(45deg) translate(5px, 6px)' });
        $spans.eq(1).css({ opacity: '0', transform: 'scaleX(0)' });
        $spans.eq(2).css({ transform: 'rotate(-45deg) translate(5px, -6px)' });
    } else {
        $spans.css({ transform: 'none', opacity: '' });
    }
};

// Close sidebar when clicking a nav link
$(document).on('click', '.nav-links a', function () {
    if ($('header').hasClass('active')) toggleMobileMenu();
});

// Close on Escape
$(document).on('keydown', function (e) {
    if (e.key === 'Escape') {
        if ($('header').hasClass('active')) toggleMobileMenu();
        $('.modal').remove();
        $('body').removeClass('menu-open');
    }
});

// ============================================================
// SEARCH SUGGESTIONS (autocomplete)
// ============================================================
function setupSearchSuggestions() {
    var $inputs = $('input[name="source"], input[name="destination"], input[name="location"]');
    $inputs.each(function () {
        var $input = $(this);
        $input.on('input', function () {
            var val = $input.val().toLowerCase().trim();
            $('.search-suggestions').remove();
            if (val.length < 1) return;

            var matches = popularLocations.filter(function (l) {
                return l.toLowerCase().indexOf(val) === 0;
            }).slice(0, 5);

            if (matches.length > 0) {
                var $s = $('<div class="search-suggestions"></div>');
                matches.forEach(function (loc) {
                    $s.append(
                        $('<div class="suggestion-item"><i class="fas fa-location-dot" style="color:var(--accent);margin-right:6px;font-size:0.8rem"></i>' + loc + '</div>').on('click', function () {
                            $input.val(loc);
                            $('.search-suggestions').remove();
                        })
                    );
                });
                $input.after($s);
            }
        });
    });

    $(document).on('click', function (e) {
        if (!$(e.target).closest('.search-suggestions, input').length) {
            $('.search-suggestions').remove();
        }
    });
}

// ============================================================
// HOMEPAGE HERO TABS
// ============================================================
function setupHeroTabs() {
    var pages = {
        trains: '/travelmate1/frontend/trains.php',
        bus: '/travelmate1/frontend/bus.php',
        flights: '/travelmate1/frontend/flights.php',
        cabs: '/travelmate1/frontend/cabs.php',
        hotels: '/travelmate1/frontend/hotels.php'
    };

    // Switch active tab (used inline on index.php)
    window.switchTab = function (type) {
        $('.tab-btn').removeClass('active');
        $('.tab-btn[data-type="' + type + '"]').addClass('active');
        $('.hero-search-panel').addClass('hidden');
        $('#panel-' + type).removeClass('hidden');
    };

    // Hero search submit goes to page
    window.heroSearch = function (type) {
        var url = pages[type];
        if (url) window.location.href = url;
    };
}

// ============================================================
// UTILITY
// ============================================================
function sanitizeHTML(str) {
    if (!str) return '';
    var div = document.createElement('div');
    div.textContent = String(str);
    return div.innerHTML;
}

function formatDate(dateStr) {
    if (!dateStr) return '';
    return new Date(dateStr).toLocaleDateString('en-IN', { year: 'numeric', month: 'short', day: 'numeric' });
}

// ============================================================
// PASSENGER DETAILS FORM
// ============================================================
window.showPassengerDetailsForm = function (type, routeId, date, passengers) {
    var typeLabel = { train: 'Train', bus: 'Bus', flight: 'Flight', cab: 'Cab', hotel: 'Hotel' }[type] || type;
    var icon = { train: 'fa-train', bus: 'fa-bus', flight: 'fa-plane', cab: 'fa-taxi', hotel: 'fa-hotel' }[type] || 'fa-ticket-alt';
    var iconBg = { train: 'linear-gradient(135deg,#3b82f6,#1d4ed8)', bus: 'linear-gradient(135deg,#22c55e,#15803d)', flight: 'linear-gradient(135deg,#e84393,#c7326e)', cab: 'linear-gradient(135deg,#f59e0b,#d97706)', hotel: 'linear-gradient(135deg,#a855f7,#7c3aed)' }[type] || 'linear-gradient(135deg,#667eea,#764ba2)';

    var inputStyle = 'width:100%;padding:0.75rem 1rem;border-radius:9px;border:1px solid rgba(255,255,255,0.12);background:rgba(255,255,255,0.06);color:#f1f5f9;font-size:0.9rem;box-sizing:border-box;outline:none;transition:border-color 0.2s,box-shadow 0.2s;font-family:inherit;';
    var labelStyle = 'display:block;font-size:0.8rem;font-weight:600;color:#94a3b8;margin-bottom:0.4rem;text-transform:uppercase;letter-spacing:0.05em;';

    var formHtml = '<div style="display:flex;flex-direction:column;height:100%;overflow:hidden;">' +
        /* Header */
        '<div style="display:flex;align-items:center;gap:1rem;padding:1.25rem 1.5rem 1rem;border-bottom:1px solid rgba(255,255,255,0.08);background:linear-gradient(135deg,rgba(102,126,234,0.1),rgba(118,75,162,0.07));flex-shrink:0;">' +
            '<div style="width:50px;height:50px;border-radius:14px;background:' + iconBg + ';display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.25rem;box-shadow:0 6px 16px rgba(0,0,0,0.3);flex-shrink:0;">' +
                '<i class="fas ' + icon + '"></i>' +
            '</div>' +
            '<div>' +
                '<h2 style="margin:0 0 3px;font-size:1.1rem;font-weight:800;color:#f1f5f9;">Passenger Details</h2>' +
                '<p style="margin:0;font-size:0.82rem;color:#94a3b8;">' + passengers + ' passenger' + (passengers > 1 ? 's' : '') + ' &middot; ' + typeLabel + ' booking</p>' +
            '</div>' +
        '</div>' +
        /* Scrollable body */
        '<div style="flex:1;min-height:0;overflow-y:auto;padding:1.25rem 1.5rem;scrollbar-width:thin;scrollbar-color:rgba(232,67,148,0.4) transparent;">' +
        '<form id="passengerForm" style="display:flex;flex-direction:column;gap:1.1rem;">';

    for (var i = 1; i <= passengers; i++) {
        formHtml += '<div style="background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);border-radius:14px;padding:1.1rem;margin-bottom:1rem;">' +
            '<div style="display:flex;align-items:center;gap:0.6rem;margin-bottom:1rem;">' +
                '<div style="width:28px;height:28px;border-radius:50%;background:linear-gradient(135deg,#e84393,#c7326e);display:flex;align-items:center;justify-content:center;color:#fff;font-size:0.7rem;font-weight:800;">' + i + '</div>' +
                '<span style="font-weight:700;font-size:0.9rem;color:#e2e8f0;">Passenger ' + i + '</span>' +
            '</div>' +
            '<div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;">' +
                '<div>' +
                    '<label style="' + labelStyle + '">Full Name *</label>' +
                    '<input type="text" class="passenger-name" data-index="' + i + '" placeholder="Full name" style="' + inputStyle + '">' +
                    '<small class="error-msg" style="color:#f87171;display:none;font-size:0.75rem;margin-top:4px;"></small>' +
                '</div>' +
                '<div>' +
                    '<label style="' + labelStyle + '">Email *</label>' +
                    '<input type="email" class="passenger-email" data-index="' + i + '" placeholder="Email address" style="' + inputStyle + '">' +
                    '<small class="error-msg" style="color:#f87171;display:none;font-size:0.75rem;margin-top:4px;"></small>' +
                '</div>' +
                '<div>' +
                    '<label style="' + labelStyle + '">Phone *</label>' +
                    '<input type="tel" class="passenger-phone" data-index="' + i + '" placeholder="10-digit number" style="' + inputStyle + '">' +
                    '<small class="error-msg" style="color:#f87171;display:none;font-size:0.75rem;margin-top:4px;"></small>' +
                '</div>' +
                '<div>' +
                    '<label style="' + labelStyle + '">Gender *</label>' +
                    '<select class="passenger-gender" data-index="' + i + '" style="' + inputStyle + 'cursor:pointer;">' +
                        '<option value="" style="background:#1e293b; color:#f1f5f9;">Select gender</option>' +
                        '<option value="Male" style="background:#1e293b; color:#f1f5f9;">Male</option>' +
                        '<option value="Female" style="background:#1e293b; color:#f1f5f9;">Female</option>' +
                        '<option value="Other" style="background:#1e293b; color:#f1f5f9;">Other</option>' +
                    '</select>' +
                    '<small class="error-msg" style="color:#f87171;display:none;font-size:0.75rem;margin-top:4px;"></small>' +
                '</div>' +
                '<div style="grid-column: 1 / -1;">' +
                    '<label style="' + labelStyle + '">Age *</label>' +
                    '<input type="number" class="passenger-age" data-index="' + i + '" min="1" max="120" placeholder="Age (1-120)" style="' + inputStyle + '">' +
                    '<small class="error-msg" style="color:#f87171;display:none;font-size:0.75rem;margin-top:4px;"></small>' +
                '</div>' +
            '</div>' +
        '</div>';
    }

    formHtml += '</form>' +
        '</div>' +
        /* Footer */
        '<div style="display:flex;gap:0.75rem;padding:1rem 1.5rem;border-top:1px solid rgba(255,255,255,0.1);background:linear-gradient(135deg,rgba(13,27,42,1),rgba(27,45,66,0.99));flex-shrink:0;">' +
            '<button class="be-cancel-btn" onclick="closeModal(\'passengerModal\')" style="flex:1;padding:0.8rem;border-radius:10px;border:1px solid rgba(255,255,255,0.15);background:rgba(255,255,255,0.06);color:#94a3b8;font-size:0.92rem;font-weight:600;cursor:pointer;transition:all 0.2s;"><i class="fas fa-times"></i> Cancel</button>' +
            '<button class="be-confirm-btn" onclick="validateAndConfirmPassengers(\'' + type + '\',' + routeId + ',\'' + date + '\',' + passengers + ')" style="flex:2;padding:0.8rem 1.5rem;border-radius:10px;border:none;background:linear-gradient(135deg,#1a6ef7,#0d5ce5);color:#fff;font-size:0.95rem;font-weight:700;cursor:pointer;transition:all 0.25s;box-shadow:0 4px 18px rgba(26,110,247,0.4);"><i class="fas fa-check"></i> Confirm Details</button>' +
        '</div>' +
        '</div>';

    showModal('passengerModal', formHtml, true);
};

window.validateAndConfirmPassengers = function (type, routeId, date, passengers) {
    var isValid = true;
    var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    // Clear previous errors
    $('.error-msg').hide().text('');
    $('.passenger-name, .passenger-email, .passenger-phone, .passenger-gender, .passenger-age').css('border-color', 'var(--border-subtle)');

    for (var i = 1; i <= passengers; i++) {
        var $name = $('.passenger-name[data-index="' + i + '"]');
        var $email = $('.passenger-email[data-index="' + i + '"]');
        var $phone = $('.passenger-phone[data-index="' + i + '"]');
        var $gender = $('.passenger-gender[data-index="' + i + '"]');
        var $age = $('.passenger-age[data-index="' + i + '"]');

        var name = $name.val().trim();
        var email = $email.val().trim();
        var phone = $phone.val().trim().replace(/\D/g, '');
        var gender = $gender.val().trim();
        var age = parseInt($age.val()) || 0;

        // Validate name
        if (!name || name.length < 2) {
            $name.css('border-color', '#e74c3c');
            $name.next('.error-msg').text('Name must be at least 2 characters').show();
            isValid = false;
        }

        // Validate email
        if (!email || !emailRegex.test(email)) {
            $email.css('border-color', '#e74c3c');
            $email.next('.error-msg').text('Please enter a valid email').show();
            isValid = false;
        }

        // Validate phone
        if (!phone || phone.length !== 10) {
            $phone.css('border-color', '#e74c3c');
            $phone.next('.error-msg').text('Phone must be exactly 10 digits').show();
            isValid = false;
        }

        // Validate gender
        if (!gender) {
            $gender.css('border-color', '#e74c3c');
            $gender.next('.error-msg').text('Please select a gender').show();
            isValid = false;
        }

        // Validate age
        if (age < 1 || age > 120) {
            $age.css('border-color', '#e74c3c');
            $age.next('.error-msg').text('Age must be between 1 and 120').show();
            isValid = false;
        }
    }

    if (!isValid) {
        showToast('Please fix the errors in passenger details.', 'warning');
        return;
    }

    // *** CRITICAL: Collect passenger data BEFORE closing the modal ***
    // The modal DOM is destroyed on close, so we must grab values first.
    var collectedPassengers = [];
    for (var j = 1; j <= passengers; j++) {
        collectedPassengers.push({
            name:   $('.passenger-name[data-index="' + j + '"]').val().trim(),
            email:  $('.passenger-email[data-index="' + j + '"]').val().trim(),
            phone:  $('.passenger-phone[data-index="' + j + '"]').val().trim().replace(/\D/g, ''),
            gender: $('.passenger-gender[data-index="' + j + '"]').val(),
            age:    parseInt($('.passenger-age[data-index="' + j + '"]').val()) || 0
        });
    }

    closeModal('passengerModal');
    showToast('Passenger details confirmed. Processing booking…', 'success', 1500);
    setTimeout(function () {
        confirmPassengerBooking(type, routeId, date, passengers, collectedPassengers);
    }, 500);
};

// ============================================================
// SIMULATED PAYMENT UI
// ============================================================
window.showSimulatedPayment = async function (bookingId, orderData, $btn) {
    var amount    = parseFloat(orderData.amount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 });
    var amountRaw = parseFloat(orderData.amount || 0);
    var userName  = orderData.user_name  || 'Customer';
    var userEmail = orderData.user_email || '';

    /* ── Razorpay-style modal HTML ── */
    var html =
    '<div id="rzpDemoOverlay" style="position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,0.65);backdrop-filter:blur(4px);">' +
      '<div id="rzpDemoModal" style="width:100%;max-width:780px;height:auto;max-height:90vh;background:#fff;border-radius:8px;overflow:hidden;display:flex;flex-direction:column;box-shadow:0 24px 80px rgba(0,0,0,0.5);font-family:\'Lato\',sans-serif;">' +

        /* ── Header ── */
        '<div style="display:flex;align-items:stretch;background:#fff;flex-shrink:0;">' +
          /* Left brand panel */
          '<div style="width:250px;min-width:250px;background:linear-gradient(180deg,#2d3494 0%,#1a237e 100%);padding:1.5rem 1.25rem;display:flex;flex-direction:column;gap:0.75rem;color:#fff;">' +
            '<div style="display:flex;align-items:center;gap:0.6rem;margin-bottom:0.25rem;">' +
              '<div style="width:40px;height:40px;border-radius:50%;background:rgba(255,255,255,0.15);display:flex;align-items:center;justify-content:center;font-size:1.1rem;">✈️</div>' +
              '<div>' +
                '<div style="font-weight:700;font-size:0.95rem;">TravelMate</div>' +
                '<div style="font-size:0.72rem;opacity:0.7;">Secure Checkout</div>' +
              '</div>' +
            '</div>' +
            '<div style="background:rgba(255,255,255,0.1);border-radius:8px;padding:0.85rem;">' +
              '<div style="font-size:0.72rem;opacity:0.7;margin-bottom:2px;">Amount to Pay</div>' +
              '<div style="font-size:1.5rem;font-weight:800;">₹' + amount + '</div>' +
            '</div>' +
            '<div style="font-size:0.75rem;opacity:0.5;display:flex;align-items:center;gap:4px;margin-top:auto;">' +
              '<span>🔒</span> Secured by Razorpay (Demo)' +
            '</div>' +
          '</div>' +

          /* Right payment panel */
          '<div style="flex:1;display:flex;flex-direction:column;overflow:hidden;">' +

            /* Close button */
            '<div style="display:flex;justify-content:flex-end;padding:0.6rem 0.75rem 0;">' +
              '<button id="rzpDemoClose" style="background:none;border:none;cursor:pointer;font-size:1.3rem;color:#999;line-height:1;" title="Close">✕</button>' +
            '</div>' +

            /* Payment method tabs */
            '<div style="display:flex;border-bottom:1px solid #e8e8e8;padding:0 1.25rem;">' +
              '<button class="rzp-tab active" data-tab="upi"      style="padding:0.6rem 0.9rem;border:none;background:none;cursor:pointer;font-size:0.82rem;font-weight:600;color:#2d3494;border-bottom:2px solid #2d3494;margin-bottom:-1px;">UPI</button>' +
              '<button class="rzp-tab"        data-tab="card"     style="padding:0.6rem 0.9rem;border:none;background:none;cursor:pointer;font-size:0.82rem;font-weight:600;color:#666;border-bottom:2px solid transparent;margin-bottom:-1px;">Card</button>' +
              '<button class="rzp-tab"        data-tab="netbank"  style="padding:0.6rem 0.9rem;border:none;background:none;cursor:pointer;font-size:0.82rem;font-weight:600;color:#666;border-bottom:2px solid transparent;margin-bottom:-1px;">Net Banking</button>' +
              '<button class="rzp-tab"        data-tab="wallet"   style="padding:0.6rem 0.9rem;border:none;background:none;cursor:pointer;font-size:0.82rem;font-weight:600;color:#666;border-bottom:2px solid transparent;margin-bottom:-1px;">Wallet</button>' +
            '</div>' +

            /* Tab panels */
            '<div style="flex:1;overflow-y:auto;padding:1.25rem;">' +

              /* UPI Tab */
              '<div id="rzp-tab-upi" class="rzp-panel" style="display:block;">' +
                '<p style="font-size:0.8rem;color:#555;margin-bottom:1rem;">Enter your UPI ID to pay instantly</p>' +
                '<div style="display:flex;gap:0.5rem;margin-bottom:1rem;">' +
                  '<input id="rzpUpiId" type="text" placeholder="yourname@upi" value="demo@razorpay" style="flex:1;padding:0.65rem 0.9rem;border:1px solid #ddd;border-radius:6px;font-size:0.9rem;outline:none;">' +
                  '<button id="rzpVerifyUpi" style="padding:0.65rem 1rem;background:#2d3494;color:#fff;border:none;border-radius:6px;cursor:pointer;font-size:0.82rem;font-weight:600;">Verify</button>' +
                '</div>' +
                '<div id="rzpUpiStatus" style="font-size:0.8rem;color:#27ae60;display:none;margin-bottom:0.75rem;">✓ demo@razorpay — Valid UPI ID</div>' +
                '<div style="text-align:center;color:#999;font-size:0.78rem;margin:1rem 0;">— or pay using QR code —</div>' +
                '<div style="text-align:center;">' +
                  '<div style="display:inline-block;padding:1rem;background:#f5f5f5;border-radius:10px;margin-bottom:0.5rem;">' +
                    '<svg width="120" height="120" viewBox="0 0 120 120" style="display:block;">' +
                      '<rect width="120" height="120" fill="#f5f5f5"/>' +
                      /* QR eye top-left */
                      '<rect x="10" y="10" width="30" height="30" fill="#2d3494" rx="3"/><rect x="16" y="16" width="18" height="18" fill="#f5f5f5" rx="1"/><rect x="21" y="21" width="8" height="8" fill="#2d3494"/>' +
                      /* QR eye top-right */
                      '<rect x="80" y="10" width="30" height="30" fill="#2d3494" rx="3"/><rect x="86" y="16" width="18" height="18" fill="#f5f5f5" rx="1"/><rect x="91" y="21" width="8" height="8" fill="#2d3494"/>' +
                      /* QR eye bottom-left */
                      '<rect x="10" y="80" width="30" height="30" fill="#2d3494" rx="3"/><rect x="16" y="86" width="18" height="18" fill="#f5f5f5" rx="1"/><rect x="21" y="91" width="8" height="8" fill="#2d3494"/>' +
                      /* QR data dots */
                      '<rect x="50" y="10" width="6" height="6" fill="#2d3494"/><rect x="60" y="10" width="6" height="6" fill="#2d3494"/><rect x="70" y="10" width="6" height="6" fill="#2d3494"/>' +
                      '<rect x="50" y="20" width="6" height="6" fill="#2d3494"/><rect x="70" y="20" width="6" height="6" fill="#2d3494"/>' +
                      '<rect x="50" y="30" width="6" height="6" fill="#2d3494"/><rect x="60" y="30" width="6" height="6" fill="#2d3494"/>' +
                      '<rect x="50" y="50" width="6" height="6" fill="#2d3494"/><rect x="60" y="50" width="6" height="6" fill="#2d3494"/><rect x="70" y="50" width="6" height="6" fill="#2d3494"/>' +
                      '<rect x="50" y="60" width="6" height="6" fill="#2d3494"/><rect x="70" y="60" width="6" height="6" fill="#2d3494"/>' +
                      '<rect x="50" y="70" width="6" height="6" fill="#2d3494"/><rect x="60" y="70" width="6" height="6" fill="#2d3494"/>' +
                      '<rect x="80" y="50" width="6" height="6" fill="#2d3494"/><rect x="90" y="50" width="6" height="6" fill="#2d3494"/><rect x="100" y="50" width="6" height="6" fill="#2d3494"/>' +
                      '<rect x="80" y="60" width="6" height="6" fill="#2d3494"/><rect x="100" y="60" width="6" height="6" fill="#2d3494"/>' +
                      '<rect x="80" y="70" width="6" height="6" fill="#2d3494"/><rect x="90" y="70" width="6" height="6" fill="#2d3494"/><rect x="100" y="70" width="6" height="6" fill="#2d3494"/>' +
                      '<rect x="10" y="50" width="6" height="6" fill="#2d3494"/><rect x="20" y="50" width="6" height="6" fill="#2d3494"/><rect x="30" y="50" width="6" height="6" fill="#2d3494"/>' +
                      '<rect x="10" y="60" width="6" height="6" fill="#2d3494"/><rect x="30" y="60" width="6" height="6" fill="#2d3494"/>' +
                      '<rect x="10" y="70" width="6" height="6" fill="#2d3494"/><rect x="20" y="70" width="6" height="6" fill="#2d3494"/><rect x="30" y="70" width="6" height="6" fill="#2d3494"/>' +
                    '</svg>' +
                  '</div>' +
                  '<p style="font-size:0.75rem;color:#888;margin:0;">Scan with any UPI app</p>' +
                '</div>' +
              '</div>' +

              /* Card Tab */
              '<div id="rzp-tab-card" class="rzp-panel" style="display:none;">' +
                '<p style="font-size:0.8rem;color:#555;margin-bottom:1rem;">Enter your debit or credit card details</p>' +
                '<div style="margin-bottom:0.75rem;">' +
                  '<label style="font-size:0.78rem;color:#555;display:block;margin-bottom:4px;">Card Number</label>' +
                  '<input type="text" value="4111 1111 1111 1111" maxlength="19" style="width:100%;padding:0.65rem;border:1px solid #ddd;border-radius:6px;font-size:0.9rem;box-sizing:border-box;" placeholder="1234 5678 9012 3456">' +
                '</div>' +
                '<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:0.75rem;margin-bottom:0.75rem;">' +
                  '<div>' +
                    '<label style="font-size:0.78rem;color:#555;display:block;margin-bottom:4px;">Expiry Month</label>' +
                    '<input type="text" value="12" maxlength="2" style="width:100%;padding:0.65rem;border:1px solid #ddd;border-radius:6px;font-size:0.9rem;box-sizing:border-box;" placeholder="MM">' +
                  '</div>' +
                  '<div>' +
                    '<label style="font-size:0.78rem;color:#555;display:block;margin-bottom:4px;">Expiry Year</label>' +
                    '<input type="text" value="28" maxlength="2" style="width:100%;padding:0.65rem;border:1px solid #ddd;border-radius:6px;font-size:0.9rem;box-sizing:border-box;" placeholder="YY">' +
                  '</div>' +
                  '<div>' +
                    '<label style="font-size:0.78rem;color:#555;display:block;margin-bottom:4px;">CVV</label>' +
                    '<input type="password" value="123" maxlength="3" style="width:100%;padding:0.65rem;border:1px solid #ddd;border-radius:6px;font-size:0.9rem;box-sizing:border-box;" placeholder="•••">' +
                  '</div>' +
                '</div>' +
                '<div style="margin-bottom:1rem;">' +
                  '<label style="font-size:0.78rem;color:#555;display:block;margin-bottom:4px;">Name on Card</label>' +
                  '<input type="text" value="' + userName + '" style="width:100%;padding:0.65rem;border:1px solid #ddd;border-radius:6px;font-size:0.9rem;box-sizing:border-box;" placeholder="Full name">' +
                '</div>' +
                '<div style="display:flex;gap:0.5rem;align-items:center;font-size:0.75rem;color:#888;">' +
                  '<span>🔒</span><span>Your card info is 100% secure</span>' +
                  '<img src="https://cdn.razorpay.com/static/assets/pay_methods_branding.png" style="height:18px;margin-left:auto;" onerror="this.style.display=\'none\'">' +
                '</div>' +
              '</div>' +

              /* Net Banking Tab */
              '<div id="rzp-tab-netbank" class="rzp-panel" style="display:none;">' +
                '<p style="font-size:0.8rem;color:#555;margin-bottom:0.75rem;">Select your bank</p>' +
                '<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:0.5rem;margin-bottom:1rem;">' +
                  ['SBI','HDFC','ICICI','Axis','Kotak','PNB','BOB','Yes Bank','Canara','IndusInd','Federal','IDFC'].map(function(b) {
                    return '<div class="rzp-bank-opt" style="border:1px solid #e0e0e0;border-radius:6px;padding:0.6rem 0.4rem;text-align:center;cursor:pointer;font-size:0.75rem;font-weight:600;color:#333;transition:all 0.15s;">' + b + '</div>';
                  }).join('') +
                '</div>' +
                '<p style="font-size:0.78rem;color:#555;margin-bottom:0.5rem;">Or select from all banks:</p>' +
                '<select style="width:100%;padding:0.65rem;border:1px solid #ddd;border-radius:6px;font-size:0.85rem;">' +
                  '<option>-- Select Bank --</option>' +
                  ['State Bank of India','HDFC Bank','ICICI Bank','Axis Bank','Kotak Mahindra','Punjab National Bank'].map(function(b){return '<option>'+b+'</option>';}).join('') +
                '</select>' +
              '</div>' +

              /* Wallet Tab */
              '<div id="rzp-tab-wallet" class="rzp-panel" style="display:none;">' +
                '<p style="font-size:0.8rem;color:#555;margin-bottom:0.75rem;">Select your wallet</p>' +
                '<div style="display:grid;grid-template-columns:repeat(2,1fr);gap:0.75rem;">' +
                  [ ['📱','PhonePe'], ['💚','Paytm'], ['🔵','Mobikwik'], ['🟠','Freecharge'], ['🟣','Airtel Money'], ['🔴','Jio Money'] ].map(function(w) {
                    return '<div class="rzp-wallet-opt" style="border:1px solid #e0e0e0;border-radius:8px;padding:0.75rem;display:flex;align-items:center;gap:0.5rem;cursor:pointer;font-size:0.85rem;font-weight:600;color:#333;transition:all 0.15s;"><span style="font-size:1.3rem;">' + w[0] + '</span>' + w[1] + '</div>';
                  }).join('') +
                '</div>' +
              '</div>' +

            '</div><!-- panels -->' +

            /* Pay button footer */
            '<div style="padding:1rem 1.25rem;border-top:1px solid #eee;background:#fafafa;flex-shrink:0;">' +
              '<button id="rzpDemoPayNow" style="width:100%;padding:0.85rem;background:#2d3494;color:#fff;border:none;border-radius:6px;font-size:0.95rem;font-weight:700;cursor:pointer;transition:background 0.2s;">' +
                'Pay ₹' + amount +
              '</button>' +
              '<p style="text-align:center;font-size:0.72rem;color:#aaa;margin:0.5rem 0 0;">🔒 Secured by <strong>Razorpay</strong> • Demo Mode — No real money charged</p>' +
            '</div>' +

          '</div><!-- right panel -->' +
        '</div><!-- header -->' +

      '</div><!-- modal -->' +
    '</div><!-- overlay -->';

    $('body').append(html);

    /* ── UPI verify button (instant demo feedback) ── */
    $('#rzpVerifyUpi').on('click', function() {
        $('#rzpUpiStatus').fadeIn(200);
    });

    /* ── Bank option highlight ── */
    $(document).on('click', '.rzp-bank-opt', function() {
        $('.rzp-bank-opt').css({ background:'', color:'#333', borderColor:'#e0e0e0' });
        $(this).css({ background:'#eef0ff', color:'#2d3494', borderColor:'#2d3494' });
    });

    /* ── Wallet option highlight ── */
    $(document).on('click', '.rzp-wallet-opt', function() {
        $('.rzp-wallet-opt').css({ background:'', color:'#333', borderColor:'#e0e0e0' });
        $(this).css({ background:'#eef0ff', color:'#2d3494', borderColor:'#2d3494' });
    });

    /* ── Tab switching ── */
    $(document).on('click', '.rzp-tab', function() {
        var tab = $(this).data('tab');
        $('.rzp-tab').css({ color:'#666', borderBottomColor:'transparent' });
        $(this).css({ color:'#2d3494', borderBottomColor:'#2d3494' });
        $('.rzp-panel').hide();
        $('#rzp-tab-' + tab).show();
    });

    /* ── Close ── */
    $('#rzpDemoClose').on('click', function() {
        $('#rzpDemoOverlay').remove();
        showToast('Payment cancelled. Booking remains Pending.', 'warning');
        if ($btn) $btn.prop('disabled', false).html('<i class="fas fa-lock"></i> Retry Payment');
    });

    /* ── Pay Now ── */
    $('#rzpDemoPayNow').on('click', async function() {
        var $payBtn = $(this);
        $payBtn.prop('disabled', true).html('<span style="display:inline-flex;align-items:center;gap:6px;"><svg width="18" height="18" viewBox="0 0 38 38" stroke="#fff" fill="none"><g transform="translate(1 1)" stroke-width="3"><circle cx="18" cy="18" r="18" stroke-opacity=".3"/><path d="M36 18c0-9.94-8.06-18-18-18"><animateTransform attributeName="transform" type="rotate" from="0 18 18" to="360 18 18" dur="0.8s" repeatCount="indefinite"/></path></g></svg> Processing…</span>');

        var verifyResponse = await apiCall(API_BASE + '/payment.php', 'POST', {
            action:     'simulate_pay',
            booking_id: bookingId,
            order_id:   orderData.order_id
        });

        $('#rzpDemoOverlay').remove();

        if (verifyResponse.data && verifyResponse.data.success) {
            showToast('🎉 Payment successful! Booking confirmed. Redirecting…', 'success', 2500);
            setTimeout(function () {
                window.location.href = 'dashboard.php';
            }, 1500);
        } else {
            showToast((verifyResponse.data && verifyResponse.data.message) || 'Payment failed. Please retry.', 'error');
            if ($btn) $btn.prop('disabled', false).html('<i class="fas fa-lock"></i> Retry Payment');
        }
    });
};



// ============================================================
// INIT
// ============================================================
$(document).ready(function () {
    setupSearchSuggestions();
    setupMobileMenu();
    setupHeroTabs();
    // Auto-detect page type and enable live search
    var pageType = $('body').data('search-type') || '';
    if (pageType) {
        setupLiveSearch(pageType);
        searchCategory(pageType, 1); // initial load on page open
    }
});
