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
    <title>Manage Trains | Admin</title>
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
                <h1><i class="fas fa-train"></i> Manage Trains</h1>
                <div class="user-info">
                    <span>Active Admin: <strong><?= sanitize($username) ?></strong></span>
                    <button class="admin-btn admin-btn-primary" style="margin-left:1.5rem;" onclick="showAddForm()"><i class="fas fa-plus"></i> Add Train</button>
                    <a href="logout.php" class="admin-btn-secondary" style="margin-left:0.5rem; padding: 8px 12px;"><i class="fas fa-power-off"></i></a>
                </div>
            </div>

            <!-- Filters -->
            <div class="filter-bar">
                <input type="text" id="searchFilter" class="admin-input" placeholder="Search by name, number, or route..." onkeyup="loadTrains()" style="max-width:400px;">
            </div>

            <!-- Trains Table -->
            <div class="table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Number</th><th>Name</th><th>Source</th><th>Destination</th>
                            <th>Timing</th><th>Class</th><th>Price</th><th>Seats</th><th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="trainsList"></tbody>
                </table>
            </div>
            <div id="pagination" class="pagination"></div>

            <!-- Add/Edit Modal -->
            <div id="trainModal" class="admin-modal">
                <div class="admin-modal-content" style="max-width:680px;">
                    <button class="admin-modal-close" onclick="closeModal()"><i class="fas fa-times"></i></button>
                    <h2 id="modalTitle">Add Train</h2>
                    <form id="trainForm" onsubmit="event.preventDefault(); saveTrain();">
                        <input type="hidden" id="trainId">
                        
                        <div class="admin-form-row-2">
                            <div class="admin-form-group">
                                <label>Train Number</label>
                                <input type="text" id="trainNumber" class="admin-input" required placeholder="e.g. 12951">
                            </div>
                            <div class="admin-form-group">
                                <label>Train Name</label>
                                <input type="text" id="trainName" class="admin-input" required placeholder="e.g. Rajdhani Express">
                            </div>
                        </div>

                        <div class="admin-form-row-2">
                            <div class="admin-form-group">
                                <label>Source</label>
                                <input type="text" id="trainSource" class="admin-input" required placeholder="Starting station">
                            </div>
                            <div class="admin-form-group">
                                <label>Destination</label>
                                <input type="text" id="trainDestination" class="admin-input" required placeholder="Target station">
                            </div>
                        </div>

                        <div class="admin-form-row-2">
                            <div class="admin-form-group">
                                <label>Departure Time</label>
                                <input type="text" id="trainDeparture" class="admin-input" placeholder="e.g. 16:00:00">
                            </div>
                            <div class="admin-form-group">
                                <label>Arrival Time</label>
                                <input type="text" id="trainArrival" class="admin-input" placeholder="e.g. 08:00:00">
                            </div>
                        </div>

                        <div class="admin-form-row-2">
                            <div class="admin-form-group">
                                <label>Seat Class</label>
                                <select id="trainClass" class="admin-select" required>
                                    <option value="AC 1 Tier">AC 1 Tier</option>
                                    <option value="AC 2 Tier">AC 2 Tier</option>
                                    <option value="AC 3 Tier">AC 3 Tier</option>
                                    <option value="Sleeper">Sleeper</option>
                                    <option value="General">General</option>
                                </select>
                            </div>
                            <div class="admin-form-group">
                                <label>Fare (₹)</label>
                                <input type="number" id="trainPrice" class="admin-input" required min="1" step="0.01">
                            </div>
                        </div>

                        <div class="admin-form-group">
                            <label>Seats Available</label>
                            <input type="number" id="trainSeats" class="admin-input" required min="0">
                        </div>

                        <div class="admin-modal-actions">
                            <button type="button" class="admin-btn admin-btn-secondary" onclick="closeModal()">Cancel</button>
                            <button type="submit" class="admin-btn admin-btn-primary" style="flex:2;">Save Train</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    <script src="../assets/js/admin-script.js?v=42"></script>
    <script>
        $(document).ready(function () { loadTrains(); });

        async function loadTrains(page) {
            page = page || 1;
            var search = document.getElementById('searchFilter').value;
            var url = '/travelmate1/api/admin/trains.php?page=' + page;
            if (search) url += '&search=' + encodeURIComponent(search);

            var res = await adminAPI(url);
            var $tbody = document.getElementById('trainsList');
            $tbody.innerHTML = '';

            if (res.data.data.length === 0) {
                $tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;">No trains found.</td></tr>';
                return;
            }

            res.data.data.forEach(function (t) {
                var timing = '<div style="font-size:0.8rem;opacity:0.8;">DEP: ' + (t.departure_time || '—') + '</div>' +
                             '<div style="font-size:0.8rem;opacity:0.8;">ARR: ' + (t.arrival_time || '—') + '</div>';
                
                $tbody.innerHTML +=
                    '<tr>' +
                        '<td>' + t.train_number + '</td>' +
                        '<td><strong>' + escapeHtml(t.train_name) + '</strong></td>' +
                        '<td>' + escapeHtml(t.source) + '</td>' +
                        '<td>' + escapeHtml(t.destination) + '</td>' +
                        '<td>' + timing + '</td>' +
                        '<td><span class="badge" style="background:rgba(255,255,255,0.1)">' + t.seat_type + '</span></td>' +
                        '<td>₹' + parseFloat(t.price).toLocaleString() + '</td>' +
                        '<td>' + t.seats_available + '</td>' +
                        '<td>' +
                            '<div style="display:flex;gap:5px;justify-content:flex-end;">' +
                                '<button class="btn-sm btn-edit" onclick=\'editTrain(' + JSON.stringify(t) + ')\'><i class="fas fa-edit"></i></button> ' +
                                '<button class="btn-sm btn-delete" onclick="deleteTrain(' + t.id + ')"><i class="fas fa-trash"></i></button>' +
                            '</div>' +
                        '</td>' +
                    '</tr>';
            });

            renderPagination(res.data.pagination, 'loadTrains');
        }

        function showAddForm() {
            document.getElementById('modalTitle').textContent = 'Add Train';
            document.getElementById('trainForm').reset();
            document.getElementById('trainId').value = '';
            document.getElementById('trainModal').style.display = 'flex';
        }

        function editTrain(t) {
            document.getElementById('modalTitle').textContent = 'Edit Train';
            document.getElementById('trainId').value = t.id;
            document.getElementById('trainNumber').value = t.train_number;
            document.getElementById('trainName').value = t.train_name;
            document.getElementById('trainSource').value = t.source;
            document.getElementById('trainDestination').value = t.destination;
            document.getElementById('trainDeparture').value = t.departure_time || '';
            document.getElementById('trainArrival').value = t.arrival_time || '';
            document.getElementById('trainClass').value = t.seat_type;
            document.getElementById('trainPrice').value = t.price;
            document.getElementById('trainSeats').value = t.seats_available;
            document.getElementById('trainModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('trainModal').style.display = 'none';
        }

        async function saveTrain() {
            var id = document.getElementById('trainId').value;
            var data = {
                train_number: document.getElementById('trainNumber').value,
                train_name: document.getElementById('trainName').value,
                source: document.getElementById('trainSource').value,
                destination: document.getElementById('trainDestination').value,
                departure_time: document.getElementById('trainDeparture').value,
                arrival_time: document.getElementById('trainArrival').value,
                seat_type: document.getElementById('trainClass').value,
                price: parseFloat(document.getElementById('trainPrice').value),
                seats_available: parseInt(document.getElementById('trainSeats').value)
            };

            var method = id ? 'PUT' : 'POST';
            if (id) data.id = parseInt(id);

            var res = await adminAPI('/travelmate1/api/admin/trains.php', method, data);
            if (res.data.success) {
                closeModal();
                loadTrains();
                showToast(res.data.message, 'success');
            } else {
                alert(res.data.message || 'Error saving train.');
            }
        }

        async function deleteTrain(id) {
            if (!confirm('Are you sure you want to delete this train?')) return;
            var res = await adminAPI('/travelmate1/api/admin/trains.php', 'DELETE', { id: id });
            if (res.data.success) {
                loadTrains();
                showToast('Train deleted.', 'info');
            }
        }
    </script>
</body>
</html>
