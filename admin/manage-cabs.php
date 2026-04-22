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
    <title>Manage Cabs | Admin</title>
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
                <h1><i class="fas fa-taxi"></i> Manage Cabs</h1>
                <div class="user-info">
                    <span>Active Admin: <strong><?= sanitize($username) ?></strong></span>
                    <button class="admin-btn admin-btn-primary" style="margin-left:1.5rem;" onclick="showAddForm()"><i class="fas fa-plus"></i> Add Cab</button>
                    <a href="logout.php" class="admin-btn-secondary" style="margin-left:0.5rem; padding: 8px 12px;"><i class="fas fa-power-off"></i></a>
                </div>
            </div>

            <!-- Filters -->
            <div class="filter-bar">
                <input type="text" id="searchFilter" class="admin-input" placeholder="Search by cab or driver name..." onkeyup="loadCabs()" style="max-width:400px;">
            </div>

            <!-- Cabs Table -->
            <div class="table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Image</th><th>Cab Name</th><th>Driver</th><th>Fare / KM</th><th>Status</th><th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="cabsList"></tbody>
                </table>
            </div>
            <div id="pagination" class="pagination"></div>

            <!-- Add/Edit Modal -->
            <div id="cabModal" class="admin-modal">
                <div class="admin-modal-content" style="max-width:580px;">
                    <button class="admin-modal-close" onclick="closeModal()"><i class="fas fa-times"></i></button>
                    <h2 id="modalTitle">Add Cab</h2>
                    <form id="cabForm" onsubmit="event.preventDefault(); saveCab();">
                        <input type="hidden" id="cabId">
                        
                        <div class="admin-form-group">
                            <label>Cab Name</label>
                            <input type="text" id="cabName" class="admin-input" required placeholder="e.g. Toyota Camry">
                        </div>

                        <div class="admin-form-group">
                            <label>Driver Name</label>
                            <input type="text" id="driverName" class="admin-input" required placeholder="e.g. John Doe">
                        </div>

                        <div class="admin-form-row-2">
                            <div class="admin-form-group">
                                <label>Price per KM (₹)</label>
                                <input type="number" id="pricePerKm" class="admin-input" required min="1" step="0.1">
                            </div>
                            <div class="admin-form-group">
                                <label>Availability</label>
                                <select id="availableStatus" class="admin-select" required>
                                    <option value="1">Available</option>
                                    <option value="0">Unavailable</option>
                                </select>
                            </div>
                        </div>

                        <div class="admin-form-group">
                            <label>Image URL</label>
                            <input type="url" id="cabImage" class="admin-input" placeholder="https://...">
                        </div>

                        <div class="admin-modal-actions">
                            <button type="button" class="admin-btn admin-btn-secondary" onclick="closeModal()">Cancel</button>
                            <button type="submit" class="admin-btn admin-btn-primary" style="flex:2;">Save Cab</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    <script src="../assets/js/admin-script.js?v=42"></script>
    <script>
        $(document).ready(function () { loadCabs(); });

        async function loadCabs(page) {
            page = page || 1;
            var search = document.getElementById('searchFilter').value;
            var url = '/travelmate1/api/admin/cabs.php?page=' + page;
            if (search) url += '&search=' + encodeURIComponent(search);

            var res = await adminAPI(url);
            var $tbody = document.getElementById('cabsList');
            $tbody.innerHTML = '';

            if (res.data.data.length === 0) {
                $tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;">No cabs found.</td></tr>';
                return;
            }

            res.data.data.forEach(function (c) {
                var statusLabel = c.available_status == 1 ? '<span class="badge badge-success">Available</span>' : '<span class="badge badge-danger">Unavailable</span>';
                var img = c.image ? '<img src="' + c.image + '" style="width:50px;height:40px;border-radius:4px;object-fit:cover;border:1px solid rgba(255,255,255,0.1)">' : '<div style="width:50px;height:40px;background:#333;border-radius:4px;display:flex;align-items:center;justify-content:center;"><i class="fas fa-car-side" style="opacity:0.4;"></i></div>';
                
                $tbody.innerHTML +=
                    '<tr>' +
                        '<td>' + img + '</td>' +
                        '<td><strong>' + escapeHtml(c.cab_name) + '</strong></td>' +
                        '<td>' + escapeHtml(c.driver_name) + '</td>' +
                        '<td>₹' + parseFloat(c.price_per_km).toFixed(2) + '</td>' +
                        '<td>' + statusLabel + '</td>' +
                        '<td>' +
                            '<div style="display:flex;gap:5px;justify-content:flex-end;">' +
                                '<button class="btn-sm btn-edit" onclick=\'editCab({id:' + c.id + ',cab_name:"' + addslashes(c.cab_name) + '",driver_name:"' + addslashes(c.driver_name) + '",price_per_km:' + c.price_per_km + ',available_status:' + c.available_status + ',image:"' + (c.image || '') + '"})\'><i class="fas fa-edit"></i></button> ' +
                                '<button class="btn-sm btn-delete" onclick="deleteCab(' + c.id + ')"><i class="fas fa-trash"></i></button>' +
                            '</div>' +
                        '</td>' +
                    '</tr>';
            });

            renderPagination(res.data.pagination, 'loadCabs');
        }

        function addslashes(str) {
            return str.replace(/[\\"']/g, '\\$&').replace(/\u0000/g, '\\0');
        }

        function showAddForm() {
            document.getElementById('modalTitle').textContent = 'Add Cab';
            document.getElementById('cabForm').reset();
            document.getElementById('cabId').value = '';
            document.getElementById('cabModal').style.display = 'flex';
        }

        function editCab(c) {
            document.getElementById('modalTitle').textContent = 'Edit Cab';
            document.getElementById('cabId').value = c.id;
            document.getElementById('cabName').value = c.cab_name;
            document.getElementById('driverName').value = c.driver_name;
            document.getElementById('pricePerKm').value = c.price_per_km;
            document.getElementById('availableStatus').value = c.available_status;
            document.getElementById('cabImage').value = c.image || '';
            document.getElementById('cabModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('cabModal').style.display = 'none';
        }

        async function saveCab() {
            var id = document.getElementById('cabId').value;
            var data = {
                cab_name: document.getElementById('cabName').value,
                driver_name: document.getElementById('driverName').value,
                price_per_km: parseFloat(document.getElementById('pricePerKm').value),
                available_status: parseInt(document.getElementById('availableStatus').value),
                image: document.getElementById('cabImage').value
            };

            var method = id ? 'PUT' : 'POST';
            if (id) data.id = parseInt(id);

            var res = await adminAPI('/travelmate1/api/admin/cabs.php', method, data);
            if (res.data.success) {
                closeModal();
                loadCabs();
                showToast(res.data.message, 'success');
            } else {
                alert(res.data.message || 'Error saving cab.');
            }
        }

        async function deleteCab(id) {
            if (!confirm('Are you sure you want to delete this cab?')) return;
            var res = await adminAPI('/travelmate1/api/admin/cabs.php', 'DELETE', { id: id });
            if (res.data.success) {
                loadCabs();
                showToast('Cab deleted.', 'info');
            }
        }
    </script>
</body>
</html>
