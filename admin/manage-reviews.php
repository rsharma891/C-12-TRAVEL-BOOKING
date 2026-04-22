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
    <title>Manage Reviews | Admin</title>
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
                <h1><i class="fas fa-star-half-stroke"></i> Manage Reviews</h1>
                <div class="user-info">
                    <span>Active Admin: <strong><?= sanitize($username) ?></strong></span>
                    <a href="logout.php" class="admin-btn-secondary" style="margin-left:1.5rem; padding: 8px 12px;"><i class="fas fa-power-off"></i></a>
                </div>
            </div>

            <!-- Reviews Table -->
            <div class="table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Author</th>
                            <th>Service</th>
                            <th>Category</th>
                            <th>Rating</th>
                            <th>Feedback</th>
                            <th>Posted On</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="reviewsList"></tbody>
                </table>
            </div>
            <div id="pagination" class="pagination"></div>
        </main>
    </div>
    <script src="../assets/js/admin-script.js?v=4"></script>
    <script>
        $(document).ready(function () { loadReviews(); });

        async function loadReviews(page) {
            page = page || 1;
            var res = await adminAPI('/travelmate1/api/admin/reviews.php?page=' + page);
            var $tbody = document.getElementById('reviewsList');
            $tbody.innerHTML = '';

            if (res.data.data.length === 0) {
                $tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;">No reviews found.</td></tr>';
                return;
            }

            res.data.data.forEach(function (r) {
                var stars = '';
                for (var i = 1; i <= 5; i++) {
                    stars += i <= r.rating ? '<i class="fas fa-star" style="color:#ffc107; font-size:0.8rem;"></i>' : '<i class="far fa-star" style="color:rgba(255,255,255,0.2); font-size:0.8rem;"></i>';
                }
                $tbody.innerHTML +=
                    '<tr>' +
                        '<td>' + r.id + '</td>' +
                        '<td><strong>' + escapeHtml(r.user_name) + '</strong></td>' +
                        '<td>' + escapeHtml(r.route_name) + '</td>' +
                        '<td><span class="badge badge-type-' + r.route_type + '">' + r.route_type + '</span></td>' +
                        '<td>' + stars + '</td>' +
                        '<td style="max-width:250px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; color:var(--text-muted);">' + escapeHtml(r.comment || 'No comment') + '</td>' +
                        '<td>' + r.created_at + '</td>' +
                        '<td style="text-align:right;">' +
                            '<button class="admin-btn-secondary" style="padding:6px 10px;" onclick="deleteReview(' + r.id + ')"><i class="fas fa-trash-can"></i></button>' +
                        '</td>' +
                    '</tr>';
            });

            renderPagination(res.data.pagination, 'loadReviews');
        }

        async function deleteReview(id) {
            if (!confirm('Delete this review?')) return;
            var res = await adminAPI('/travelmate1/api/admin/reviews.php', 'DELETE', { id: id });
            if (res.data.success) {
                loadReviews();
            } else {
                alert(res.data.message);
            }
        }
    </script>
</body>
</html>
