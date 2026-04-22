<?php
/**
 * Admin - Manage Users
 * TravelMate - Premium User Management
 */
require_once '../config/helpers.php';
requireAdmin();

$username = $_SESSION['username'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users | Admin Panel</title>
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
                <h1><i class="fas fa-user-gear"></i> Manage Users</h1>
                <div class="user-info">
                    <span>Active Admin: <strong><?= sanitize($username) ?></strong></span>
                    <button class="admin-btn admin-btn-primary" style="margin-left:1.5rem;" onclick="openUserModal()"><i class="fas fa-user-plus"></i> Add User</button>
                    <a href="logout.php" class="admin-btn-secondary" style="margin-left:0.5rem; padding: 8px 12px;"><i class="fas fa-power-off"></i></a>
                </div>
            </div>

            <!-- Enhanced Filters -->
            <div class="filter-bar">
                <div style="flex:1; position:relative;">
                    <i class="fas fa-search" style="position:absolute; left:15px; top:50%; transform:translateY(-50%); color:var(--text-muted);"></i>
                    <input type="text" id="searchFilter" class="admin-input" style="padding-left:45px;" placeholder="Search users by name, email, or role..." onkeyup="loadUsers()">
                </div>
            </div>

            <div class="table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Identity & Contact</th>
                            <th>Role / Credentials</th>
                            <th>Account Status</th>
                            <th>Join Date</th>
                            <th style="text-align:right;">Quick Actions</th>
                        </tr>
                    </thead>
                    <tbody id="usersList">
                        <tr><td colspan="6" class="text-center" style="padding:4rem;color:var(--text-muted)"><i class="fas fa-circle-notch fa-spin"></i> Synchronizing users...</td></tr>
                    </tbody>
                </table>
            </div>
            <div id="pagination" class="pagination"></div>

            <!-- Add/Edit Modal -->
            <div id="userModal" class="admin-modal">
                <div class="admin-modal-content" style="max-width:680px;">
                    <button class="admin-modal-close" onclick="closeModal()"><i class="fas fa-times"></i></button>
                    <h2 id="modalTitle">Add User</h2>
                    <form id="userForm" onsubmit="event.preventDefault(); saveUser();">
                        <input type="hidden" id="userId">
                        
                        <div class="admin-form-group">
                            <label>Full Name</label>
                            <input type="text" id="userName" class="admin-input" required placeholder="e.g. John Doe">
                        </div>

                        <div class="admin-form-row-2">
                            <div class="admin-form-group">
                                <label>Email Address</label>
                                <input type="email" id="userEmail" class="admin-input" required placeholder="e.g. john@example.com">
                            </div>
                            <div class="admin-form-group">
                                <label>Phone Number</label>
                                <input type="text" id="userPhone" class="admin-input" placeholder="e.g. +91 9876543210">
                            </div>
                        </div>

                        <div class="admin-form-row-2">
                            <div class="admin-form-group">
                                <label id="passLabel">Password</label>
                                <input type="text" id="userPassword" class="admin-input" placeholder="Set user password">
                            </div>
                            <div class="admin-form-group">
                                <label>Role</label>
                                <select id="userRole" class="admin-select" required>
                                    <option value="user">Standard User</option>
                                    <option value="admin">Administrator</option>
                                </select>
                            </div>
                        </div>

                        <div class="admin-form-group">
                            <label>Profile Image URL</label>
                            <input type="url" id="userImage" class="admin-input" placeholder="https://...">
                        </div>

                        <div class="admin-modal-actions" style="display:flex; gap:1rem; margin-top:2rem;">
                            <button type="button" class="admin-btn admin-btn-secondary" style="flex:1;" onclick="closeUserModal()">Discard</button>
                            <button type="submit" class="admin-btn admin-btn-primary" style="flex:2;">Save Profile</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script src="../assets/js/admin-script.js?v=6"></script>
    <script>
        $(document).ready(function () { loadUsers(); });

        async function loadUsers(page) {
            page = page || 1;
            var search = $('#searchFilter').val();
            var url = '/travelmate1/api/admin/users.php?page=' + page;
            if (search) url += '&search=' + encodeURIComponent(search);

            var res = await adminAPI(url);
            var $tbody = $('#usersList');
            $tbody.empty();

            if (!res.data.success || res.data.data.length === 0) {
                $tbody.append('<tr><td colspan="6" class="text-center" style="padding:4rem;color:var(--text-muted)">No matching users found in registry.</td></tr>');
                return;
            }

            res.data.data.forEach(function (u) {
                var statusBadge = '<span class="badge badge-confirmed">Active</span>';
                
                var roleIcon = u.role === 'admin' ? '<i class="fas fa-user-shield"></i>' : '<i class="fas fa-user"></i>';
                var roleClass = u.role === 'admin' ? 'badge-type-flight' : 'badge-type-bus';
                
                $tbody.append(
                    '<tr>' +
                        '<td>#' + u.id + '</td>' +
                        '<td>' +
                            '<div style="display:flex; align-items:center; gap:1rem;">' +
                                '<div style="width:38px; height:38px; border-radius:10px; background:linear-gradient(135deg, var(--primary), #ff6b81); display:flex; align-items:center; justify-content:center; color:#fff; font-weight:700; font-size:0.9rem;">' + u.name.charAt(0).toUpperCase() + '</div>' +
                                '<div>' +
                                    '<div style="font-weight:600; color:#fff; font-size:1.05rem;">' + escapeHtml(u.name) + '</div>' +
                                    '<div style="font-size:0.8rem; color:var(--text-muted);">' + escapeHtml(u.email) + '</div>' +
                                '</div>' +
                            '</div>' +
                        '</td>' +
                        '<td>' +
                            '<div style="font-size:0.9rem; margin-bottom:4px; color:rgba(255,255,255,0.7);">' + (u.phone || '—') + '</div>' +
                            '<span class="badge ' + roleClass + '" style="font-size:0.75rem;">' + roleIcon + ' ' + u.role.toUpperCase() + '</span>' +
                        '</td>' +
                        '<td>' + statusBadge + '</td>' +
                        '<td style="font-size:0.9rem; color:var(--text-muted);">' + u.created_at + '</td>' +
                        '<td style="text-align:right;">' +
                            '<button class="admin-btn-secondary" style="padding:8px 12px; margin-right:6px;" onclick=\'openUserModal(' + JSON.stringify(u).replace(/'/g, "&apos;") + ')\' title="Edit Profile"><i class="fas fa-user-pen"></i></button>' +
                            '<button class="admin-btn-secondary" style="padding:8px 12px; color:#ff4d4d;" onclick="deleteUser(' + u.id + ')" title="Remove Account"><i class="fas fa-user-slash"></i></button>' +
                        '</td>' +
                    '</tr>'
                );
            });

            renderPagination(res.data.pagination, 'loadUsers');
        }

        function openUserModal(user) {
            var $form = $('#userForm');
            $form[0].reset();
            $('#userId').val('');
            $('#modalTitle').text('New User Registry');
            $('#passWrapper small').text('System password is required for security.');
            
            if (user) {
                $('#modalTitle').text('Update Profile: ' + user.name);
                $('#userId').val(user.id);
                $('#userName').val(user.name);
                $('#userEmail').val(user.email);
                $('#userPhone').val(user.phone || '');
                $('#userRole').val(user.role);
                $('#passLabel').text('Password (optional)');
                $('#passWrapper small').text('Leave blank to maintain current security credentials.');
            }
            
            $('#userModal').css('display', 'flex');
        }

        function closeUserModal() {
            $('#userModal').hide();
        }

        async function saveUser() {
            var id = $('#userId').val();
            var data = {
                name: $('#userName').val(),
                email: $('#userEmail').val(),
                phone: $('#userPhone').val(),
                role: $('#userRole').val(),
                password: $('#userPassword').val()
            };

            var method = id ? 'PUT' : 'POST';
            if (id) data.user_id = id;

            var res = await adminAPI('/travelmate1/api/admin/users.php', method, data);
            if (res.data.success) {
                closeUserModal();
                loadUsers();
                alert(res.data.message);
            } else {
                alert(res.data.message || 'System error during verification.');
            }
        }

        async function deleteUser(id) {
            if (!confirm('SECURITY ALERT: Permanent account deletion. Proceed?')) return;
            var res = await adminAPI('/travelmate1/api/admin/users.php', 'DELETE', { user_id: id });
            if (res.data.success) {
                loadUsers();
            } else {
                alert(res.data.message);
            }
        }
    </script>
</body>
</html>
