/**
 * TravelMate Admin - JavaScript (Dynamic Version)
 * 
 * Uses Fetch API to communicate with admin APIs.
 * No localStorage - all data from MySQL via PHP endpoints.
 */

// =============================================
// ADMIN API HELPER
// =============================================

/**
 * Make an admin API call
 * @param {string} url
 * @param {string} method
 * @param {object|null} body
 * @returns {Promise}
 */
async function adminAPI(url, method, body) {
    method = method || 'GET';
    body = body || null;

    var opts = {
        method: method,
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    };

    if (body && method !== 'GET') {
        // Automatically add CSRF token if available in meta tags
        var csrf = document.querySelector('meta[name="csrf-token"]');
        if (csrf && !body.csrf_token) {
            body.csrf_token = csrf.getAttribute('content');
        }
        opts.body = JSON.stringify(body);
    }

    try {
        var res = await fetch(url, opts);
        var data = await res.json();
        return { status: res.status, data: data };
    } catch (err) {
        console.error('Admin API Error:', err);
        return { status: 500, data: { success: false, message: 'Network error.' } };
    }
}

// =============================================
// ESCAPE HTML (prevent XSS in JS output)
// =============================================
function escapeHtml(str) {
    if (!str) return '';
    var div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

// =============================================
// PAGINATION RENDERER
// =============================================
function renderPagination(paginationData, callbackName) {
    var $container = document.getElementById('pagination');
    if (!$container) return;
    $container.innerHTML = '';

    if (!paginationData || paginationData.pages <= 1) return;

    var currentPage = paginationData.page;
    var totalPages = paginationData.pages;

    // Previous button
    if (currentPage > 1) {
        var prevBtn = document.createElement('button');
        prevBtn.textContent = '← Prev';
        prevBtn.onclick = function () { window[callbackName](currentPage - 1); };
        $container.appendChild(prevBtn);
    }

    // Page numbers (show max 5 around current)
    var startPage = Math.max(1, currentPage - 2);
    var endPage = Math.min(totalPages, currentPage + 2);

    for (var i = startPage; i <= endPage; i++) {
        var btn = document.createElement('button');
        btn.textContent = i;
        if (i === currentPage) btn.className = 'active';
        (function (page) {
            btn.onclick = function () { window[callbackName](page); };
        })(i);
        $container.appendChild(btn);
    }

    // Next button
    if (currentPage < totalPages) {
        var nextBtn = document.createElement('button');
        nextBtn.textContent = 'Next →';
        nextBtn.onclick = function () { window[callbackName](currentPage + 1); };
        $container.appendChild(nextBtn);
    }
}

// =============================================
// DASHBOARD STATS LOADER
// =============================================
async function loadDashboardStats() {
    var res = await adminAPI('/travelmate1/api/admin/reports.php?action=stats');

    if (!res.data.success) return;

    var stats = res.data.data;

    // Update stat cards
    var usersEl = document.getElementById('statUsers');
    var bookingsEl = document.getElementById('statBookings');
    var routesEl = document.getElementById('statRoutes');
    var revenueEl = document.getElementById('statRevenue');

    if (usersEl) usersEl.textContent = stats.total_users;
    if (bookingsEl) bookingsEl.textContent = stats.total_bookings;
    if (routesEl) routesEl.textContent = stats.total_routes;
    if (revenueEl) revenueEl.textContent = '₹' + parseFloat(stats.total_revenue).toLocaleString('en-IN');

    // Recent bookings table
    var $tbody = document.getElementById('recentBookings');
    if ($tbody && stats.recent_bookings) {
        $tbody.innerHTML = '';
        if (stats.recent_bookings.length === 0) {
            $tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;">No bookings yet.</td></tr>';
        } else {
            stats.recent_bookings.forEach(function (b) {
                var statusClass = b.status === 'Confirmed' ? 'badge-confirmed' :
                    b.status === 'Cancelled' ? 'badge-cancelled' : 'badge-pending';
                $tbody.innerHTML +=
                    '<tr>' +
                    '<td>' + escapeHtml(b.booking_ref) + '</td>' +
                    '<td>' + escapeHtml(b.user_name) + '</td>' +
                    '<td>' + escapeHtml(b.route_name) + '</td>' +
                    '<td>₹' + parseFloat(b.total_price).toLocaleString('en-IN') + '</td>' +
                    '<td><span class="badge ' + statusClass + '">' + b.status + '</span></td>' +
                    '</tr>';
            });
        }
    }

    // Load charts
    loadDashboardCharts();
}

async function loadDashboardCharts() {
    // Distribution chart
    var distRes = await adminAPI('/travelmate1/api/admin/reports.php?action=distribution');
    if (distRes.data.success) {
        var distEl = document.getElementById('distributionChart');
        if (distEl) {
            var types = distRes.data.data.map(function (d) { return d.type; });
            var counts = distRes.data.data.map(function (d) { return parseInt(d.count); });
            var colors = ['#e94560', '#3498db', '#2ecc71', '#f39c12', '#9b59b6'];

            new Chart(distEl, {
                type: 'doughnut',
                data: {
                    labels: types,
                    datasets: [{ data: counts, backgroundColor: colors.slice(0, types.length), borderWidth: 0 }]
                },
                options: { responsive: true, plugins: { legend: { labels: { color: '#fff' } } } }
            });
        }
    }

    // Revenue chart
    var revRes = await adminAPI('/travelmate1/api/admin/reports.php?action=revenue');
    if (revRes.data.success) {
        var revEl = document.getElementById('revenueChart');
        if (revEl) {
            var months = revRes.data.data.map(function (d) { return d.month; });
            var revenue = revRes.data.data.map(function (d) { return parseFloat(d.revenue); });

            new Chart(revEl, {
                type: 'bar',
                data: {
                    labels: months,
                    datasets: [{
                        label: 'Revenue (₹)',
                        data: revenue,
                        backgroundColor: 'rgba(233, 69, 96, 0.6)',
                        borderColor: '#e94560',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { labels: { color: '#fff' } } },
                    scales: {
                        x: { ticks: { color: '#aaa' }, grid: { color: 'rgba(255,255,255,0.05)' } },
                        y: { ticks: { color: '#aaa' }, grid: { color: 'rgba(255,255,255,0.05)' } }
                    }
                }
            });
        }
    }
}

// =============================================
// AUTO-LOAD DASHBOARD if on dashboard page
// =============================================
$(document).ready(function () {
    if (document.getElementById('statUsers')) {
        loadDashboardStats();
    }

    // Highlight active nav link
    var currentPage = window.location.pathname.split('/').pop();
    $('.admin-nav a').each(function () {
        if ($(this).attr('href') === currentPage) {
            $(this).addClass('active');
        }
    });
});
