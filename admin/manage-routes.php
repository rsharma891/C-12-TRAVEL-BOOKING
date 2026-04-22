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
    <title>Manage Routes | Admin</title>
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
                <h1><i class="fas fa-shuffle"></i> Manage Routes</h1>
                <div class="user-info">
                    <span>Active Admin: <strong><?= sanitize($username) ?></strong></span>
                    <button class="admin-btn admin-btn-primary" style="margin-left:1.5rem;" onclick="showAddForm()"><i class="fas fa-plus"></i> Add Route</button>
                    <a href="logout.php" class="admin-btn-secondary" style="margin-left:0.5rem; padding: 8px 12px;"><i class="fas fa-power-off"></i></a>
                </div>
            </div>

            <!-- Filters -->
            <div class="filter-bar">
                <div style="display:flex; gap:1rem; flex:1;">
                    <select id="typeFilter" class="admin-select" style="max-width:200px;" onchange="loadRoutes()">
                        <option value="">All Types</option>
                        <option value="train">Trains</option>
                        <option value="bus">Buses</option>
                        <option value="flight">Flights</option>
                        <option value="cab">Cabs</option>
                        <option value="hotel">Hotels</option>
                    </select>
                    <input type="text" id="searchFilter" class="admin-input" placeholder="Search by name, source, or dest..." onkeyup="loadRoutes()">
                </div>
            </div>

            <!-- Routes Table -->
            <div class="table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th><th>Type</th><th>Name</th><th>Source</th><th>Destination</th>
                            <th>Price</th><th>Availability</th><th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="routesList"></tbody>
                </table>
            </div>
            <div id="pagination" class="pagination"></div>

            <!-- Add/Edit Modal -->
            <div id="routeModal" class="admin-modal">
                <div class="admin-modal-content" style="max-width:680px;">
                    <button class="admin-modal-close" onclick="closeRouteModal()"><i class="fas fa-times"></i></button>
                    <h2 id="modalTitle">Add Route</h2>
                    <form id="routeForm" onsubmit="event.preventDefault(); saveRoute();">
                        <input type="hidden" id="routeId">
                        
                        <div class="admin-form-row-2">
                            <div class="admin-form-group">
                                <label>Service Type</label>
                                <select id="routeType" class="admin-select" required onchange="toggleHotelFields()">
                                    <option value="">Select Type</option>
                                    <option value="train">Train</option>
                                    <option value="bus">Bus</option>
                                    <option value="flight">Flight</option>
                                    <option value="cab">Cab</option>
                                    <option value="hotel">Hotel</option>
                                </select>
                            </div>
                            <div class="admin-form-group">
                                <label>Service Name</label>
                                <input type="text" id="routeName" class="admin-input" required placeholder="e.g. Rajdhani Express">
                            </div>
                        </div>

                        <div class="admin-form-row-2">
                            <div class="admin-form-group">
                                <label id="sourceLabel">Source / Location</label>
                                <input type="text" id="routeSource" class="admin-input" required placeholder="City name">
                            </div>
                            <div class="admin-form-group" id="destGroup">
                                <label>Destination</label>
                                <input type="text" id="routeDestination" class="admin-input" placeholder="City name">
                            </div>
                        </div>

                        <div class="admin-form-row-2" id="timeGroup">
                            <div class="admin-form-group">
                                <label>Departure Time</label>
                                <input type="time" id="routeDeparture" class="admin-input">
                            </div>
                            <div class="admin-form-group">
                                <label>Arrival Time</label>
                                <input type="time" id="routeArrival" class="admin-input">
                            </div>
                        </div>

                        <div class="admin-form-row-2">
                            <div class="admin-form-group">
                                <label>Price (₹)</label>
                                <input type="number" id="routePrice" class="admin-input" required min="1" step="0.01">
                            </div>
                            <div class="admin-form-group">
                                <label>Available Capacity</label>
                                <input type="number" id="routeSeats" class="admin-input" required min="1" value="10">
                            </div>
                        </div>

                        <div class="admin-form-group">
                            <label>Image URL</label>
                            <input type="url" id="routeImage" class="admin-input" placeholder="https://unsplash.com/...">
                        </div>

                        <div class="admin-form-group">
                            <label>Description</label>
                            <textarea id="routeDescription" class="admin-textarea" rows="4" placeholder="Tell users about this service..."></textarea>
                        </div>

                        <div class="admin-modal-actions">
                            <button type="button" class="admin-btn admin-btn-secondary" onclick="closeRouteModal()">Cancel</button>
                            <button type="submit" class="admin-btn admin-btn-primary" style="flex:2;">Confirm & Save</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    <script src="../assets/js/admin-script.js?v=4"></script>
    <script>
        $(document).ready(function () { loadRoutes(); });

        function toggleHotelFields() {
            var type = document.getElementById('routeType').value;
            var isHotel = type === 'hotel';
            document.getElementById('destGroup').style.display = isHotel ? 'none' : '';
            document.getElementById('timeGroup').style.display = (isHotel || type === 'cab') ? 'none' : '';
            document.getElementById('sourceLabel').textContent = isHotel ? 'Location' : 'Source';
        }

        async function loadRoutes(page) {
            page = page || 1;
            var type = document.getElementById('typeFilter').value;
            var search = document.getElementById('searchFilter').value;
            var url = '/travelmate1/api/admin/routes.php?page=' + page;
            if (type) url += '&type=' + type;
            if (search) url += '&search=' + encodeURIComponent(search);

            var res = await adminAPI(url);
            var $tbody = document.getElementById('routesList');
            $tbody.innerHTML = '';

            if (res.data.data.length === 0) {
                $tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;">No routes found.</td></tr>';
                return;
            }

            res.data.data.forEach(function (r) {
                $tbody.innerHTML +=
                    '<tr>' +
                        '<td>' + r.id + '</td>' +
                        '<td><span class="badge badge-type-' + r.type + '">' + r.type + '</span></td>' +
                        '<td>' + escapeHtml(r.name) + '</td>' +
                        '<td>' + escapeHtml(r.source) + '</td>' +
                        '<td>' + escapeHtml(r.destination || '—') + '</td>' +
                        '<td>₹' + parseFloat(r.price).toLocaleString('en-IN') + '</td>' +
                        '<td>' + r.available_seats + '</td>' +
                        '<td>' +
                            '<button class="btn-sm btn-edit" onclick=\'editRoute(' + JSON.stringify(r) + ')\'><i class="fas fa-edit"></i></button> ' +
                            '<button class="btn-sm btn-delete" onclick="deleteRoute(' + r.id + ')"><i class="fas fa-trash"></i></button>' +
                        '</td>' +
                    '</tr>';
            });

            renderPagination(res.data.pagination, 'loadRoutes');
        }

        function showAddForm() {
            document.getElementById('modalTitle').textContent = 'Add Route';
            document.getElementById('routeForm').reset();
            document.getElementById('routeId').value = '';
            document.getElementById('destGroup').style.display = '';
            document.getElementById('timeGroup').style.display = '';
            document.getElementById('routeModal').style.display = 'flex';
        }

        function editRoute(r) {
            document.getElementById('modalTitle').textContent = 'Edit Route';
            document.getElementById('routeId').value = r.id;
            document.getElementById('routeType').value = r.type;
            document.getElementById('routeName').value = r.name;
            document.getElementById('routeSource').value = r.source;
            document.getElementById('routeDestination').value = r.destination || '';
            document.getElementById('routeDeparture').value = r.departure_time || '';
            document.getElementById('routeArrival').value = r.arrival_time || '';
            document.getElementById('routePrice').value = r.price;
            document.getElementById('routeSeats').value = r.available_seats;
            document.getElementById('routeImage').value = r.image || '';
            document.getElementById('routeDescription').value = r.description || '';
            toggleHotelFields();
            document.getElementById('routeModal').style.display = 'flex';
        }

        function closeRouteModal() {
            document.getElementById('routeModal').style.display = 'none';
        }

        async function saveRoute() {
            var id = document.getElementById('routeId').value;
            var data = {
                type: document.getElementById('routeType').value,
                name: document.getElementById('routeName').value,
                source: document.getElementById('routeSource').value,
                destination: document.getElementById('routeDestination').value || null,
                departure_time: document.getElementById('routeDeparture').value || null,
                arrival_time: document.getElementById('routeArrival').value || null,
                price: parseFloat(document.getElementById('routePrice').value),
                available_seats: parseInt(document.getElementById('routeSeats').value),
                image: document.getElementById('routeImage').value,
                description: document.getElementById('routeDescription').value
            };

            var method = id ? 'PUT' : 'POST';
            if (id) data.id = parseInt(id);

            var res = await adminAPI('/travelmate1/api/admin/routes.php', method, data);
            if (res.data.success) {
                closeRouteModal();
                loadRoutes();
                alert(res.data.message);
            } else {
                alert(res.data.message || 'Error saving route.');
            }
        }

        async function deleteRoute(id) {
            if (!confirm('Delete this route? This will also delete related bookings.')) return;
            var res = await adminAPI('/travelmate1/api/admin/routes.php', 'DELETE', { id: id });
            if (res.data.success) {
                loadRoutes();
            } else {
                alert(res.data.message);
            }
        }
    </script>
</body>
</html>
