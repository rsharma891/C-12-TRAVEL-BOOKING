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
    <title>Manage Flights | Admin</title>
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
                <h1><i class="fas fa-plane"></i> Manage Flights</h1>
                <div class="user-info">
                    <span>Active Admin: <strong><?= sanitize($username) ?></strong></span>
                    <button class="admin-btn admin-btn-primary" style="margin-left:1.5rem;" onclick="showAddForm()"><i class="fas fa-plus"></i> Add Flight</button>
                    <a href="logout.php" class="admin-btn-secondary" style="margin-left:0.5rem; padding: 8px 12px;"><i class="fas fa-power-off"></i></a>
                </div>
            </div>

            <!-- Filters -->
            <div class="filter-bar">
                <input type="text" id="searchFilter" class="admin-input" placeholder="Search by airline, number, or route..." onkeyup="loadFlights()" style="max-width:400px;">
            </div>

            <!-- Flights Table -->
            <div class="table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Number</th><th>Airline</th><th>Source</th><th>Destination</th>
                            <th>Timing</th><th>Class</th><th>Price</th><th>Seats</th><th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="flightsList"></tbody>
                </table>
            </div>
            <div id="pagination" class="pagination"></div>

            <!-- Add/Edit Modal -->
            <div id="flightModal" class="admin-modal">
                <div class="admin-modal-content" style="max-width:680px;">
                    <button class="admin-modal-close" onclick="closeModal()"><i class="fas fa-times"></i></button>
                    <h2 id="modalTitle">Add Flight</h2>
                    <form id="flightForm" onsubmit="event.preventDefault(); saveFlight();">
                        <input type="hidden" id="flightId">
                        
                        <div class="admin-form-row-2">
                            <div class="admin-form-group">
                                <label>Flight Number</label>
                                <input type="text" id="flightNumber" class="admin-input" required placeholder="e.g. AI101">
                            </div>
                            <div class="admin-form-group">
                                <label>Airline</label>
                                <input type="text" id="airlineName" class="admin-input" required placeholder="e.g. Air India">
                            </div>
                        </div>

                        <div class="admin-form-row-2">
                            <div class="admin-form-group">
                                <label>Source</label>
                                <input type="text" id="flightSource" class="admin-input" required placeholder="Starting city">
                            </div>
                            <div class="admin-form-group">
                                <label>Destination</label>
                                <input type="text" id="flightDestination" class="admin-input" required placeholder="Target city">
                            </div>
                        </div>

                        <div class="admin-form-row-2">
                            <div class="admin-form-group">
                                <label>Departure Time</label>
                                <input type="text" id="flightDeparture" class="admin-input" placeholder="e.g. 10:00:00">
                            </div>
                            <div class="admin-form-group">
                                <label>Arrival Time</label>
                                <input type="text" id="flightArrival" class="admin-input" placeholder="e.g. 12:00:00">
                            </div>
                        </div>

                        <div class="admin-form-row-2">
                            <div class="admin-form-group">
                                <label>Seat Class</label>
                                <select id="flightClass" class="admin-select" required>
                                    <option value="Economy">Economy</option>
                                    <option value="Premium Economy">Premium Economy</option>
                                    <option value="Business">Business</option>
                                    <option value="First Class">First Class</option>
                                </select>
                            </div>
                            <div class="admin-form-group">
                                <label>Fare (₹)</label>
                                <input type="number" id="flightPrice" class="admin-input" required min="1" step="0.01">
                            </div>
                        </div>

                        <div class="admin-form-group">
                            <label>Seats Available</label>
                            <input type="number" id="flightSeats" class="admin-input" required min="0">
                        </div>

                        <div class="admin-modal-actions">
                            <button type="button" class="admin-btn admin-btn-secondary" onclick="closeModal()">Cancel</button>
                            <button type="submit" class="admin-btn admin-btn-primary" style="flex:2;">Save Flight</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    <script src="../assets/js/admin-script.js?v=42"></script>
    <script>
        $(document).ready(function () { loadFlights(); });

        async function loadFlights(page) {
            page = page || 1;
            var search = document.getElementById('searchFilter').value;
            var url = '/travelmate1/api/admin/flights.php?page=' + page;
            if (search) url += '&search=' + encodeURIComponent(search);

            var res = await adminAPI(url);
            var $tbody = document.getElementById('flightsList');
            $tbody.innerHTML = '';

            if (res.data.data.length === 0) {
                $tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;">No flights found.</td></tr>';
                return;
            }

            res.data.data.forEach(function (f) {
                var timing = '<div style="font-size:0.8rem;opacity:0.8;">DEP: ' + (f.departure_time || '—') + '</div>' +
                             '<div style="font-size:0.8rem;opacity:0.8;">ARR: ' + (f.arrival_time || '—') + '</div>';
                
                $tbody.innerHTML +=
                    '<tr>' +
                        '<td>' + (f.flight_number || '—') + '</td>' +
                        '<td><strong>' + escapeHtml(f.airline) + '</strong></td>' +
                        '<td>' + escapeHtml(f.source) + '</td>' +
                        '<td>' + escapeHtml(f.destination) + '</td>' +
                        '<td>' + timing + '</td>' +
                        '<td><span class="badge" style="background:rgba(255,255,255,0.1)">' + f.seat_type + '</span></td>' +
                        '<td>₹' + parseFloat(f.price).toLocaleString() + '</td>' +
                        '<td>' + f.seats_available + '</td>' +
                        '<td>' +
                            '<div style="display:flex;gap:5px;justify-content:flex-end;">' +
                                '<button class="btn-sm btn-edit" onclick=\'editFlight(' + JSON.stringify(f) + ')\'><i class="fas fa-edit"></i></button> ' +
                                '<button class="btn-sm btn-delete" onclick="deleteFlight(' + f.id + ')"><i class="fas fa-trash"></i></button>' +
                            '</div>' +
                        '</td>' +
                    '</tr>';
            });

            renderPagination(res.data.pagination, 'loadFlights');
        }

        function showAddForm() {
            document.getElementById('modalTitle').textContent = 'Add Flight';
            document.getElementById('flightForm').reset();
            document.getElementById('flightId').value = '';
            document.getElementById('flightModal').style.display = 'flex';
        }

        function editFlight(f) {
            document.getElementById('modalTitle').textContent = 'Edit Flight';
            document.getElementById('flightId').value = f.id;
            document.getElementById('flightNumber').value = f.flight_number || '';
            document.getElementById('airlineName').value = f.airline;
            document.getElementById('flightSource').value = f.source;
            document.getElementById('flightDestination').value = f.destination;
            document.getElementById('flightDeparture').value = f.departure_time || '';
            document.getElementById('flightArrival').value = f.arrival_time || '';
            document.getElementById('flightClass').value = f.seat_type;
            document.getElementById('flightPrice').value = f.price;
            document.getElementById('flightSeats').value = f.seats_available;
            document.getElementById('flightModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('flightModal').style.display = 'none';
        }

        async function saveFlight() {
            var id = document.getElementById('flightId').value;
            var data = {
                flight_number: document.getElementById('flightNumber').value,
                airline: document.getElementById('airlineName').value,
                source: document.getElementById('flightSource').value,
                destination: document.getElementById('flightDestination').value,
                departure_time: document.getElementById('flightDeparture').value,
                arrival_time: document.getElementById('flightArrival').value,
                seat_type: document.getElementById('flightClass').value,
                price: parseFloat(document.getElementById('flightPrice').value),
                seats_available: parseInt(document.getElementById('flightSeats').value)
            };

            var method = id ? 'PUT' : 'POST';
            if (id) data.id = parseInt(id);

            var res = await adminAPI('/travelmate1/api/admin/flights.php', method, data);
            if (res.data.success) {
                closeModal();
                loadFlights();
                showToast(res.data.message, 'success');
            } else {
                alert(res.data.message || 'Error saving flight.');
            }
        }

        async function deleteFlight(id) {
            if (!confirm('Are you sure you want to delete this flight?')) return;
            var res = await adminAPI('/travelmate1/api/admin/flights.php', 'DELETE', { id: id });
            if (res.data.success) {
                loadFlights();
                showToast('Flight deleted.', 'info');
            }
        }
    </script>
</body>
</html>
