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
    <title>Reports | Admin</title>
    <meta name="csrf-token" content="<?= getCSRFToken() ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin-shared.css?v=42">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
    <div class="admin-layout">
        <?php include 'includes/sidebar.php'; ?>
        <main class="admin-main">
            <div class="admin-header">
                <h1><i class="fas fa-file-invoice-dollar"></i> Reports & Analytics</h1>
                <div class="user-info">
                    <span>Active Admin: <strong><?= sanitize($username) ?></strong></span>
                    <a href="logout.php" class="admin-btn-secondary" style="margin-left:1.5rem; padding: 8px 12px;"><i class="fas fa-power-off"></i></a>
                </div>
            </div>

            <div class="charts-grid">
                <div class="chart-card">
                    <h3><i class="fas fa-chart-area"></i> Revenue by Month</h3>
                    <canvas id="revenueChart" style="max-height: 300px;"></canvas>
                </div>
                <div class="chart-card">
                    <h3><i class="fas fa-chart-pie"></i> Booking Distribution</h3>
                    <canvas id="distributionChart" style="max-height: 300px;"></canvas>
                </div>
            </div>

            <div class="chart-card" style="margin-top: 1.5rem;">
                <h3><i class="fas fa-list-check"></i> Analytics Overview</h3>
                <div class="table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Category Type</th>
                                <th>Total Bookings</th>
                                <th style="text-align:right;">Net Revenue (₹)</th>
                            </tr>
                        </thead>
                        <tbody id="distTable"></tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
    <script src="../assets/js/admin-script.js?v=4"></script>
    <script>
        $(document).ready(function () {
            loadReportCharts();
        });

        async function loadReportCharts() {
            // Revenue chart
            var revRes = await adminAPI('/travelmate1/api/admin/reports.php?action=revenue');
            if (revRes.data.success) {
                var months = revRes.data.data.map(function (d) { return d.month; });
                var revenue = revRes.data.data.map(function (d) { return parseFloat(d.revenue); });

                new Chart(document.getElementById('revenueChart'), {
                    type: 'bar',
                    data: {
                        labels: months,
                        datasets: [{
                            label: 'Revenue (₹)',
                            data: revenue,
                            backgroundColor: 'rgba(233, 69, 96, 0.6)',
                            borderColor: '#e94560',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: { legend: { labels: { color: '#fff' } } },
                        scales: {
                            x: { ticks: { color: '#aaa' }, grid: { color: 'rgba(255,255,255,0.05)' } },
                            y: { ticks: { color: '#aaa' }, grid: { color: 'rgba(255,255,255,0.05)' } }
                        }
                    }
                });
            }

            // Distribution chart
            var distRes = await adminAPI('/travelmate1/api/admin/reports.php?action=distribution');
            if (distRes.data.success) {
                var types = distRes.data.data.map(function (d) { return d.type; });
                var counts = distRes.data.data.map(function (d) { return parseInt(d.count); });
                var colors = ['#e94560', '#3498db', '#2ecc71', '#f39c12', '#9b59b6'];

                new Chart(document.getElementById('distributionChart'), {
                    type: 'doughnut',
                    data: {
                        labels: types,
                        datasets: [{
                            data: counts,
                            backgroundColor: colors.slice(0, types.length),
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: { legend: { labels: { color: '#fff' } } }
                    }
                });

                // Table
                var $table = document.getElementById('distTable');
                $table.innerHTML = '';
                distRes.data.data.forEach(function (d) {
                    $table.innerHTML +=
                        '<tr>' +
                            '<td style="text-transform:capitalize; font-weight:600; color:#fff;">' + d.type + '</td>' +
                            '<td>' + d.count + ' Units</td>' +
                            '<td style="text-align:right; font-weight:700; color:var(--primary);">₹' + parseFloat(d.revenue).toLocaleString('en-IN') + '</td>' +
                        '</tr>';
                });
            }
        }
    </script>
</body>
</html>
