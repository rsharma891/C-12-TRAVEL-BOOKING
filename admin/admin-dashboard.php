<?php
/**
 * Admin Dashboard
 * TravelMate - Real-time stats from database
 */
require_once '../config/helpers.php';
requireAdmin();

$username = $_SESSION['username'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | TravelMate</title>
    <meta name="csrf-token" content="<?= getCSRFToken() ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin-shared.css?v=42">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="admin-main">
            <div class="admin-header">
                <h1><i class="fas fa-chart-line"></i> Dashboard</h1>
                <div class="user-info">
                    <span>Active Admin: <strong><?= sanitize($username) ?></strong></span>
                    <a href="logout.php" class="admin-btn-secondary" style="padding: 8px 12px;"><i class="fas fa-sign-out-alt"></i></a>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon icon-users"><i class="fas fa-users-viewfinder"></i></div>
                    <h3>Total Users</h3>
                    <div class="stat-value" id="statUsers">0</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-bookings"><i class="fas fa-ticket"></i></div>
                    <h3>Total Bookings</h3>
                    <div class="stat-value" id="statBookings">0</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-routes"><i class="fas fa-boxes-stacked"></i></div>
                    <h3>Total Inventory</h3>
                    <div class="stat-value" id="statRoutes">0</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-revenue"><i class="fas fa-vault"></i></div>
                    <h3>Total Revenue</h3>
                    <div class="stat-value" id="statRevenue">₹0</div>
                </div>
            </div>

            <!-- Secondary Grid: Recent & Charts -->
            <div class="charts-grid">
                <div class="chart-card">
                    <h3><i class="fas fa-table-list"></i> Recent Bookings</h3>
                    <div class="table-container">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Ref</th>
                                    <th>User</th>
                                    <th>Route</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="recentBookings">
                                <tr><td colspan="5" class="text-center" style="padding:3rem;color:var(--text-muted)">
                                    <i class="fas fa-circle-notch fa-spin"></i> Fetching activity...
                                </td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="chart-card">
                    <h3><i class="fas fa-chart-pie"></i> Distribution</h3>
                    <canvas id="distributionChart" style="max-height: 250px;"></canvas>
                </div>
            </div>

            <div class="chart-card" style="margin-top: 1.5rem;">
                <h3><i class="fas fa-chart-area"></i> Revenue Growth</h3>
                <canvas id="revenueChart" style="height: 300px;"></canvas>
            </div>
        </main>
    </div>

    <script src="../assets/js/admin-script.js?v=4"></script>
</body>
</html>
