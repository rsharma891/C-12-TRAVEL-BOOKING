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
    <title>Manage Hotels | Admin</title>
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
                <h1><i class="fas fa-building-user"></i> Manage Hotels</h1>
                <div class="user-info">
                    <span>Active Admin: <strong><?= sanitize($username) ?></strong></span>
                    <button class="admin-btn admin-btn-primary" style="margin-left:1.5rem;" onclick="showAddForm()"><i class="fas fa-plus"></i> Add Hotel</button>
                    <a href="logout.php" class="admin-btn-secondary" style="margin-left:0.5rem; padding: 8px 12px;"><i class="fas fa-power-off"></i></a>
                </div>
            </div>

            <!-- Filters -->
            <div class="filter-bar">
                <input type="text" id="searchFilter" class="admin-input" placeholder="Search by name or location..." onkeyup="loadHotels()">
            </div>

            <!-- Hotels Table -->
            <div class="table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Preview</th>
                            <th>Hotel Name</th>
                            <th>Location</th>
                            <th>Price / Night</th>
                            <th>Availability</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="hotelsList"></tbody>
                </table>
            </div>
            <div id="pagination" class="pagination"></div>

            <!-- Add/Edit Modal -->
            <div id="hotelModal" class="admin-modal">
                <div class="admin-modal-content" style="max-width:680px;">
                    <button class="admin-modal-close" onclick="closeModal()"><i class="fas fa-times"></i></button>
                    <h2 id="modalTitle">Add Hotel</h2>
                    <form id="hotelForm" onsubmit="event.preventDefault(); saveHotel();">
                        <input type="hidden" id="hotelId">
                        
                        <div class="admin-form-group">
                            <label>Hotel Name</label>
                            <input type="text" id="hotelName" class="admin-input" required placeholder="e.g. The Taj Palace">
                        </div>

                        <div class="admin-form-row-2">
                            <div class="admin-form-group">
                                <label>Location</label>
                                <input type="text" id="hotelLocation" class="admin-input" required placeholder="City name">
                            </div>
                            <div class="admin-form-group">
                                <label>Price per Night (₹)</label>
                                <input type="number" id="hotelPrice" class="admin-input" required min="1" step="0.01">
                            </div>
                        </div>

                        <div class="admin-form-group">
                            <label>Description</label>
                            <button type="submit" class="admin-btn admin-btn-primary" style="flex:2;">Save Property</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script src="../assets/js/admin-script.js?v=4"></script>
    <script>
        $(document).ready(function () { loadHotels(); });

        async function loadHotels(page) {
            page = page || 1;
            var search = document.getElementById('searchFilter').value;
            
            try {
                const pdo = await fetch('/travelmate1/api/admin/hotels.php?page=' + page + (search ? '&search=' + encodeURIComponent(search) : ''));
                const res = await pdo.json();
                
                var $tbody = document.getElementById('hotelsList');
                $tbody.innerHTML = '';

                if (!res.success || res.data.length === 0) {
                    $tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;">No hotels found.</td></tr>';
                    return;
                }

                res.data.forEach(function (h) {
                    $tbody.innerHTML +=
                        '<tr>' +
                            '<td><img src="' + (h.image || '../assets/img/placeholder-hotel.jpg') + '" class="admin-table-img" style="width:50px; height:40px; border-radius:4px; object-fit:cover;"></td>' +
                            '<td>' + escapeHtml(h.hotel_name) + '</td>' +
                            '<td>' + escapeHtml(h.location) + '</td>' +
                            '<td>₹' + parseFloat(h.price_per_night).toLocaleString('en-IN') + '</td>' +
                            '<td>Available</td>' +
                            '<td>' +
                                '<button class="btn-sm btn-edit" onclick=\'editHotel(' + JSON.stringify(h).replace(/'/g, "&apos;") + ')\'><i class="fas fa-edit"></i></button> ' +
                                '<button class="btn-sm btn-delete" onclick="deleteHotel(' + h.hotel_id + ')"><i class="fas fa-trash"></i></button>' +
                            '</td>' +
                        '</tr>';
                });
            } catch (e) {
                document.getElementById('hotelsList').innerHTML = '<tr><td colspan="6" style="text-align:center;">Error loading hotels.</td></tr>';
            }
        }

        function showAddForm() {
            document.getElementById('modalTitle').textContent = 'Add New Hotel';
            document.getElementById('hotelForm').reset();
            document.getElementById('hotelId').value = '';
            document.getElementById('imagePreviewContainer').style.display = 'none';
            document.getElementById('hotelModal').style.display = 'flex';
        }

        function editHotel(h) {
            document.getElementById('modalTitle').textContent = 'Edit Hotel Property';
            document.getElementById('hotelId').value = h.hotel_id;
            document.getElementById('hotelName').value = h.hotel_name;
            document.getElementById('hotelLocation').value = h.location;
            document.getElementById('hotelPrice').value = h.price_per_night;
            document.getElementById('hotelSeats').value = 10;
            document.getElementById('hotelImage').value = h.image || '';
            document.getElementById('hotelDescription').value = h.description || '';
            previewImage(h.image);
            document.getElementById('hotelModal').style.display = 'flex';
        }

        function closeHotelModal() {
            document.getElementById('hotelModal').style.display = 'none';
        }

        function previewImage(url) {
            var $container = document.getElementById('imagePreviewContainer');
            var $img = document.getElementById('imagePreview');
            if (url && url.startsWith('http')) {
                $img.src = url;
                $container.style.display = 'block';
            } else {
                $container.style.display = 'none';
            }
        }

        async function saveHotel() {
            var id = document.getElementById('hotelId').value;
            var data = {
                hotel_name: document.getElementById('hotelName').value,
                location: document.getElementById('hotelLocation').value,
                price_per_night: parseFloat(document.getElementById('hotelPrice').value),
                image: document.getElementById('hotelImage').value,
                description: document.getElementById('hotelDescription').value,
                rating: 4.5
            };

            if (id) data.hotel_id = parseInt(id);

            try {
                const response = await fetch('/travelmate1/api/admin/hotels.php', {
                    method: id ? 'PUT' : 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify(data)
                });
                
                const res = await response.json();
                
                if (res.success) {
                    closeHotelModal();
                    loadHotels();
                    alert(res.message);
                } else {
                    alert(res.message || 'Error saving hotel.');
                }
            } catch (e) {
                alert('Network error: ' + e.message);
            }
        }

        async function deleteHotel(id) {
            if (!confirm('Delete this hotel?')) return;
            
            try {
                const response = await fetch('/travelmate1/api/admin/hotels.php', {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ hotel_id: id })
                });
                
                const res = await response.json();
                
                if (res.success) {
                    loadHotels();
                    alert(res.message);
                } else {
                    alert(res.message);
                }
            } catch (e) {
                alert('Network error: ' + e.message);
            }
        }
    </script>
</body>
</html>
