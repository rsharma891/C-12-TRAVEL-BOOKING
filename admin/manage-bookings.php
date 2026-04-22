<?php
require_once '../config/helpers.php';
requireAdmin();
$username = $_SESSION['username'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings | Admin</title>
    <meta name="csrf-token" content="<?= getCSRFToken() ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin-shared.css?v=42">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>
        <main class="admin-main">
            <div class="admin-header">
                <h1><i class="fas fa-receipt"></i> Manage Bookings</h1>
                <div class="user-info">
                    <span>Active Admin: <strong><?= sanitize($username) ?></strong></span>
                    <a href="logout.php" class="admin-btn-secondary" style="margin-left:1.5rem; padding: 8px 12px;"><i class="fas fa-power-off"></i></a>
                </div>
            </div>

            <!-- Filters -->
            <div class="filter-bar">
                <div style="display:flex; gap:1rem; flex:1;">
                    <select id="statusFilter" class="admin-select" style="max-width:160px;" onchange="loadBookings()">
                        <option value="">All Status</option>
                        <option value="Pending">Pending</option>
                        <option value="Confirmed">Confirmed</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                    <select id="typeFilter" class="admin-select" style="max-width:160px;" onchange="loadBookings()">
                        <option value="">All Types</option>
                        <option value="train">Train</option>
                        <option value="bus">Bus</option>
                        <option value="flight">Flight</option>
                        <option value="cab">Cab</option>
                        <option value="hotel">Hotel</option>
                    </select>
                    <input type="text" id="searchFilter" class="admin-input" placeholder="Search by ref or user name..." onkeyup="loadBookings()">
                </div>
            </div>

            <!-- Bookings Table -->
            <div class="table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Ref #</th>
                            <th>Customer</th>
                            <th>Service</th>
                            <th>Category</th>
                            <th>Date</th>
                            <th>Units</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="bookingsList"></tbody>
                </table>
            </div>
            <div id="pagination" class="pagination"></div>
        </main>
    </div>
    <script src="../assets/js/admin-script.js?v=4"></script>
    <script>
        $(document).ready(function () { loadBookings(); });

        async function loadBookings(page) {
            page = page || 1;
            var url = '/travelmate1/api/admin/bookings.php?page=' + page;
            var status = document.getElementById('statusFilter').value;
            var type = document.getElementById('typeFilter').value;
            var search = document.getElementById('searchFilter').value;
            if (status) url += '&status=' + status;
            if (type) url += '&type=' + type;
            if (search) url += '&search=' + encodeURIComponent(search);

            console.log('Loading bookings from:', url);
            var res = await adminAPI(url);
            console.log('Bookings response:', res);
            
            var $tbody = document.getElementById('bookingsList');
            $tbody.innerHTML = '';

            if (!res.data || !res.data.success || !res.data.data || res.data.data.length === 0) {
                $tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;">No bookings found.</td></tr>';
                return;
            }

            res.data.data.forEach(function (b) {
                var statusClass = b.booking_status === 'Confirmed' ? 'badge-confirmed' :
                                  b.booking_status === 'Cancelled' ? 'badge-cancelled' : 'badge-pending';
                $tbody.innerHTML +=
                    '<tr>' +
                        '<td>' + escapeHtml(b.booking_ref) + '</td>' +
                        '<td>' + escapeHtml(b.user_name) + '</td>' +
                        '<td>' + escapeHtml(b.route_name) + '</td>' +
                        '<td>' + (b.route_type || 'N/A') + '</td>' +
                        '<td>' + b.booking_date + '</td>' +
                        '<td>' + b.passengers + '</td>' +
                        '<td>₹' + parseFloat(b.total_price).toLocaleString('en-IN') + '</td>' +
                        '<td><span class="badge ' + statusClass + '">' + b.booking_status + '</span></td>' +
                        '<td style="text-align:right;">' +
                            (b.booking_status === 'Pending' ? '<button class="btn-sm btn-success" onclick="confirmBooking(' + b.booking_id + ')" style="background:#10b981;margin-right:0.5rem;"><i class="fas fa-check"></i> Confirm</button>' : '') +
                            (b.booking_status !== 'Cancelled' ? '<button class="btn-sm btn-delete" onclick="cancelBooking(' + b.booking_id + ')"><i class="fas fa-ban"></i> Cancel</button>' : '—') +
                        '</td>' +
                    '</tr>';
            });

            renderPagination(res.data.pagination, 'loadBookings');
        }

        async function confirmBooking(id) {
            if (!confirm('Confirm this booking?')) return;
            try {
                var res = await adminAPI('/travelmate1/api/admin/bookings.php', 'PUT', { booking_id: id, status: 'Confirmed' });
                if (res.data && res.data.success) {
                    alert('Booking confirmed successfully!');
                    loadBookings();
                } else {
                    alert('Error: ' + (res.data ? res.data.message : 'Unknown error'));
                }
            } catch (e) {
                alert('Network error: ' + e.message);
            }
        }

        async function cancelBooking(id) {
            if (!confirm('Cancel this booking? Seats will be restored.')) return;
            try {
                var res = await adminAPI('/travelmate1/api/admin/bookings.php', 'PUT', { booking_id: id, status: 'Cancelled' });
                if (res.data && res.data.success) {
                    alert('Booking cancelled successfully!');
                    loadBookings();
                } else {
                    alert('Error: ' + (res.data ? res.data.message : 'Unknown error'));
                }
            } catch (e) {
                alert('Network error: ' + e.message);
            }
        }
    </script>
</body>
</html>
