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
    <title>Manage Buses | Admin</title>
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
                <h1><i class="fas fa-bus"></i> Manage Buses</h1>
                <div class="user-info">
                    <span>Active Admin: <strong><?= sanitize($username) ?></strong></span>
                    <button class="admin-btn admin-btn-primary" style="margin-left:1.5rem;" onclick="showAddForm()"><i class="fas fa-plus"></i> Add Bus</button>
                    <a href="logout.php" class="admin-btn-secondary" style="margin-left:0.5rem; padding: 8px 12px;"><i class="fas fa-power-off"></i></a>
                </div>
            </div>

            <!-- Filters -->
            <div class="filter-bar">
                <input type="text" id="searchFilter" class="admin-input" placeholder="Search by name, number, or route..." onkeyup="loadBuses()" style="max-width:400px;">
            </div>

            <!-- Buses Table -->
            <div class="table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Number</th><th>Name</th><th>Source</th><th>Destination</th>
                            <th>Timing</th><th>Type</th><th>Price</th><th>Seats</th><th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="busesList"></tbody>
                </table>
            </div>
            <div id="pagination" class="pagination"></div>

            <!-- Add/Edit Modal -->
            <div id="busModal" class="admin-modal">
                <div class="admin-modal-content" style="max-width:680px;">
                    <button class="admin-modal-close" onclick="closeModal()"><i class="fas fa-times"></i></button>
                    <h2 id="modalTitle">Add Bus</h2>
                    <form id="busForm" onsubmit="event.preventDefault(); saveBus();">
                        <input type="hidden" id="busId">
                        
                        <div class="admin-form-row-2">
                            <div class="admin-form-group">
                                <label>Bus Number</label>
                                <input type="text" id="busNumber" class="admin-input" required placeholder="e.g. GS101">
                            </div>
                            <div class="admin-form-group">
                                <label>Bus Name</label>
                                <input type="text" id="busName" class="admin-input" required placeholder="e.g. Gujarat Travels">
                            </div>
                        </div>

                        <div class="admin-form-row-2">
                            <div class="admin-form-group">
                                <label>Source</label>
                                <input type="text" id="busSource" class="admin-input" required placeholder="Starting city">
                            </div>
                            <div class="admin-form-group">
                                <label>Destination</label>
                                <input type="text" id="busDestination" class="admin-input" required placeholder="Target city">
                            </div>
                        </div>

                        <div class="admin-form-row-2">
                            <div class="admin-form-group">
                                <label>Departure Time</label>
                                <input type="text" id="busDeparture" class="admin-input" placeholder="e.g. 09:00:00">
                            </div>
                            <div class="admin-form-group">
                                <label>Arrival Time</label>
                                <input type="text" id="busArrival" class="admin-input" placeholder="e.g. 13:00:00">
                            </div>
                        </div>

                        <div class="admin-form-row-2">
                            <div class="admin-form-group">
                                <label>Bus Type</label>
                                <select id="busClass" class="admin-select" required>
                                    <option value="AC Sleeper">AC Sleeper</option>
                                    <option value="Non AC Sleeper">Non AC Sleeper</option>
                                    <option value="AC Seater">AC Seater</option>
                                    <option value="Non AC Seater">Non AC Seater</option>
                                </select>
                            </div>
                            <div class="admin-form-group">
                                <label>Fare (₹)</label>
                                <input type="number" id="busPrice" class="admin-input" required min="1" step="0.01">
                            </div>
                        </div>

                        <div class="admin-form-group">
                            <label>Seats Available</label>
                            <input type="number" id="busSeats" class="admin-input" required min="0">
                        </div>

                        <div class="admin-modal-actions">
                            <button type="button" class="admin-btn admin-btn-secondary" onclick="closeModal()">Cancel</button>
                            <button type="submit" class="admin-btn admin-btn-primary" style="flex:2;">Save Bus</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    <script src="../assets/js/admin-script.js?v=42"></script>
    <script>
        $(document).ready(function () { loadBuses(); });

        async function loadBuses(page) {
            page = page || 1;
            var search = document.getElementById('searchFilter').value;
            var url = '/travelmate1/api/admin/buses.php?page=' + page;
            if (search) url += '&search=' + encodeURIComponent(search);

            var res = await adminAPI(url);
            var $tbody = document.getElementById('busesList');
            $tbody.innerHTML = '';

            if (res.data.data.length === 0) {
                $tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;">No buses found.</td></tr>';
                return;
            }

            res.data.data.forEach(function (b) {
                var timing = '<div style="font-size:0.8rem;opacity:0.8;">DEP: ' + (b.departure_time || '—') + '</div>' +
                             '<div style="font-size:0.8rem;opacity:0.8;">ARR: ' + (b.arrival_time || '—') + '</div>';
                
                $tbody.innerHTML +=
                    '<tr>' +
                        '<td>' + b.bus_number + '</td>' +
                        '<td><strong>' + escapeHtml(b.bus_name) + '</strong></td>' +
                        '<td>' + escapeHtml(b.source) + '</td>' +
                        '<td>' + escapeHtml(b.destination) + '</td>' +
                        '<td>' + timing + '</td>' +
                        '<td><span class="badge" style="background:rgba(255,255,255,0.1)">' + b.seat_type + '</span></td>' +
                        '<td>₹' + parseFloat(b.price).toLocaleString() + '</td>' +
                        '<td>' + b.seats_available + '</td>' +
                        '<td>' +
                            '<div style="display:flex;gap:5px;justify-content:flex-end;">' +
                                '<button class="btn-sm btn-edit" onclick=\'editBus(' + JSON.stringify(b) + ')\'><i class="fas fa-edit"></i></button> ' +
                                '<button class="btn-sm btn-delete" onclick="deleteBus(' + b.id + ')"><i class="fas fa-trash"></i></button>' +
                            '</div>' +
                        '</td>' +
                    '</tr>';
            });

            renderPagination(res.data.pagination, 'loadBuses');
        }

        function showAddForm() {
            document.getElementById('modalTitle').textContent = 'Add Bus';
            document.getElementById('busForm').reset();
            document.getElementById('busId').value = '';
            document.getElementById('busModal').style.display = 'flex';
        }

        function editBus(b) {
            document.getElementById('modalTitle').textContent = 'Edit Bus';
            document.getElementById('busId').value = b.id;
            document.getElementById('busNumber').value = b.bus_number;
            document.getElementById('busName').value = b.bus_name;
            document.getElementById('busSource').value = b.source;
            document.getElementById('busDestination').value = b.destination;
            document.getElementById('busDeparture').value = b.departure_time || '';
            document.getElementById('busArrival').value = b.arrival_time || '';
            document.getElementById('busClass').value = b.seat_type;
            document.getElementById('busPrice').value = b.price;
            document.getElementById('busSeats').value = b.seats_available;
            document.getElementById('busModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('busModal').style.display = 'none';
        }

        async function saveBus() {
            var id = document.getElementById('busId').value;
            var data = {
                bus_number: document.getElementById('busNumber').value,
                bus_name: document.getElementById('busName').value,
                source: document.getElementById('busSource').value,
                destination: document.getElementById('busDestination').value,
                departure_time: document.getElementById('busDeparture').value,
                arrival_time: document.getElementById('busArrival').value,
                seat_type: document.getElementById('busClass').value,
                price: parseFloat(document.getElementById('busPrice').value),
                seats_available: parseInt(document.getElementById('busSeats').value)
            };

            var method = id ? 'PUT' : 'POST';
            if (id) data.id = parseInt(id);

            var res = await adminAPI('/travelmate1/api/admin/buses.php', method, data);
            if (res.data.success) {
                closeModal();
                loadBuses();
                showToast(res.data.message, 'success');
            } else {
                alert(res.data.message || 'Error saving bus.');
            }
        }

        async function deleteBus(id) {
            if (!confirm('Are you sure you want to delete this bus?')) return;
            var res = await adminAPI('/travelmate1/api/admin/buses.php', 'DELETE', { id: id });
            if (res.data.success) {
                loadBuses();
                showToast('Bus deleted.', 'info');
            }
        }
    </script>
</body>
</html>
