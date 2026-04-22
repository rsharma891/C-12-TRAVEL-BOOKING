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
    <title>Manage Content | Admin</title>
    <meta name="csrf-token" content="<?= getCSRFToken() ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin-shared.css?v=42">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        .admin-textarea {
            width: 100%;
            padding: 10px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            color: #fff;
            border-radius: 8px;
            font-family: inherit;
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>
        <main class="admin-main">
            <div class="admin-header">
                <h1><i class="fas fa-file-alt"></i> Manage Dynamic Content</h1>
                <div class="user-info">
                    <span>Active Admin: <strong><?= sanitize($username) ?></strong></span>
                    <button class="admin-btn admin-btn-primary" style="margin-left:1.5rem;" onclick="showAddForm()"><i class="fas fa-plus"></i> Add Content Entry</button>
                    <a href="logout.php" class="admin-btn-secondary" style="margin-left:0.5rem; padding: 8px 12px;"><i class="fas fa-power-off"></i></a>
                </div>
            </div>

            <!-- Filters -->
            <div class="filter-bar">
                <div style="display:flex; gap:1rem; flex:1;">
                    <select id="pageFilter" class="admin-select" style="max-width:200px;" onchange="loadContent()">
                        <option value="">All Pages</option>
                        <option value="index">Index / Home</option>
                        <option value="about">About</option>
                        <option value="register">Register</option>
                        <option value="login">Login</option>
                    </select>
                    <input type="text" id="searchFilter" class="admin-input" placeholder="Search by section name..." onkeyup="loadContent()">
                </div>
            </div>

            <!-- Content Table -->
            <div class="table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th><th>Page Name</th><th>Section Name</th><th>Content Preview</th><th>Last Updated</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="contentList"></tbody>
                </table>
            </div>
            <div id="pagination" class="pagination"></div>

            <!-- Add/Edit Modal -->
            <div id="contentModal" class="admin-modal">
                <div class="admin-modal-content" style="max-width:680px;">
                    <button class="admin-modal-close" onclick="closeContentModal()"><i class="fas fa-times"></i></button>
                    <h2 id="modalTitle">Add Content</h2>
                    <form id="contentForm" onsubmit="event.preventDefault(); saveContent();">
                        <input type="hidden" id="contentId">
                        
                        <div class="admin-form-row-2">
                            <div class="admin-form-group">
                                <label>Page Name</label>
                                <input type="text" id="pageName" class="admin-input" required placeholder="e.g. index">
                            </div>
                            <div class="admin-form-group">
                                <label>Section Name</label>
                                <input type="text" id="sectionName" class="admin-input" required placeholder="e.g. hero_title">
                            </div>
                        </div>

                        <div class="admin-form-group">
                            <label>Content (HTML allowed)</label>
                            <textarea id="sectionContent" class="admin-textarea" rows="8" placeholder="Enter text or HTML here..."></textarea>
                        </div>

                        <div class="admin-modal-actions">
                            <button type="button" class="admin-btn admin-btn-secondary" onclick="closeContentModal()">Cancel</button>
                            <button type="submit" class="admin-btn admin-btn-primary" style="flex:2;">Confirm & Save</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    <script src="../assets/js/admin-script.js?v=4"></script>
    <script>
        $(document).ready(function () { loadContent(); });

        async function loadContent(page) {
            page = page || 1;
            var pageFilter = document.getElementById('pageFilter').value;
            var search = document.getElementById('searchFilter').value;
            var url = '/travelmate1/api/admin/content.php?page=' + page;
            if (pageFilter) url += '&page_name=' + pageFilter;
            if (search) url += '&search=' + encodeURIComponent(search);

            var res = await adminAPI(url);
            var $tbody = document.getElementById('contentList');
            $tbody.innerHTML = '';

            if (res.data.data.length === 0) {
                $tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;">No content entries found.</td></tr>';
                return;
            }

            res.data.data.forEach(function (c) {
                var excerpt = document.createElement('div');
                excerpt.innerHTML = c.content;
                var textSnippet = (excerpt.innerText || excerpt.textContent).substring(0, 50);
                if ((excerpt.innerText || excerpt.textContent).length > 50) textSnippet += '...';

                $tbody.innerHTML +=
                    '<tr>' +
                        '<td>' + c.id + '</td>' +
                        '<td>' + escapeHtml(c.page_name) + '</td>' +
                        '<td>' + escapeHtml(c.section_name) + '</td>' +
                        '<td><small>' + escapeHtml(textSnippet) + '</small></td>' +
                        '<td>' + new Date(c.updated_at).toLocaleString() + '</td>' +
                        '<td style="text-align:right;">' +
                            '<button class="btn-sm btn-edit" onclick=\'editContent(' + JSON.stringify(c).replace(/'/g, "&#39;") + ')\'><i class="fas fa-edit"></i></button> ' +
                            '<button class="btn-sm btn-delete" onclick="deleteContent(' + c.id + ')"><i class="fas fa-trash"></i></button>' +
                        '</td>' +
                    '</tr>';
            });

            renderPagination(res.data.pagination, 'loadContent');
        }

        function showAddForm() {
            document.getElementById('modalTitle').textContent = 'Add Content';
            document.getElementById('contentForm').reset();
            document.getElementById('contentId').value = '';
            document.getElementById('contentModal').style.display = 'flex';
        }

        function editContent(c) {
            document.getElementById('modalTitle').textContent = 'Edit Content';
            document.getElementById('contentId').value = c.id;
            document.getElementById('pageName').value = c.page_name;
            document.getElementById('sectionName').value = c.section_name;
            document.getElementById('sectionContent').value = c.content;
            document.getElementById('contentModal').style.display = 'flex';
        }

        function closeContentModal() {
            document.getElementById('contentModal').style.display = 'none';
        }

        async function saveContent() {
            var id = document.getElementById('contentId').value;
            var data = {
                page_name: document.getElementById('pageName').value,
                section_name: document.getElementById('sectionName').value,
                content: document.getElementById('sectionContent').value
            };

            var method = id ? 'PUT' : 'POST';
            if (id) data.id = parseInt(id);

            var res = await adminAPI('/travelmate1/api/admin/content.php', method, data);
            if (res.data.success) {
                closeContentModal();
                loadContent();
                // We use standard alert here due to context
                alert("Content saved successfully.");
            } else {
                alert(res.data.message || 'Error saving content.');
            }
        }

        async function deleteContent(id) {
            if (!confirm('Are you sure you want to delete this content section?')) return;
            var res = await adminAPI('/travelmate1/api/admin/content.php', 'DELETE', { id: id });
            if (res.data.success) {
                loadContent();
            } else {
                alert(res.data.message);
            }
        }
        
        function escapeHtml(unsafe) {
            if (!unsafe) return '';
            return unsafe
                 .replace(/&/g, "&amp;")
                 .replace(/</g, "&lt;")
                 .replace(/>/g, "&gt;")
                 .replace(/"/g, "&quot;")
                 .replace(/'/g, "&#039;");
        }
    </script>
</body>
</html>
