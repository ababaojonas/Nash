<?php
session_start();
include 'db_connect.php';
date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$welcomeName = trim((string)($_SESSION['full_name'] ?? $_SESSION['username'] ?? $_SESSION['name'] ?? 'Staff'));

$today_date = date('Y-m-d');

/** * SYNCED DATABASE STATS */
$res_avail = $conn->query("SELECT COUNT(*) as count FROM bikes WHERE status = 'available'");
$count_avail = ($res_avail) ? $res_avail->fetch_assoc()['count'] : 0;

$res_rented = $conn->query("SELECT COUNT(*) as count FROM rentals WHERE status = 'active'");
$count_rented = ($res_rented) ? $res_rented->fetch_assoc()['count'] : 0;

$res_reserved = $conn->query("SELECT r.id, r.customer_name, b.brand, b.model_name FROM rentals r JOIN bikes b ON r.bike_id = b.id WHERE r.status = 'reserved' AND DATE(r.start_date) = '$today_date'");
$count_reserved = ($res_reserved) ? $res_reserved->num_rows : 0;

$res_maint = $conn->query("SELECT COUNT(*) as count FROM bikes WHERE status = 'maintenance'");
$count_maint = ($res_maint) ? $res_maint->fetch_assoc()['count'] : 0;

$res_returns = $conn->query("SELECT r.id, r.customer_name, b.brand, b.model_name FROM rentals r JOIN bikes b ON r.bike_id = b.id WHERE r.status = 'active' AND DATE(r.end_date) = '$today_date'");
$count_returns = ($res_returns) ? $res_returns->num_rows : 0;

$res_overdue = $conn->query("SELECT r.id, r.customer_name, b.brand, b.model_name FROM rentals r JOIN bikes b ON r.bike_id = b.id WHERE r.status = 'active' AND r.end_date < '$today_date'");
$count_overdue = ($res_overdue) ? $res_overdue->num_rows : 0;

$total_alerts = $count_reserved + $count_returns + $count_overdue;

$list_reserved = $conn->query("SELECT r.id, r.customer_name, b.brand, b.model_name FROM rentals r JOIN bikes b ON r.bike_id = b.id WHERE r.status = 'reserved' AND DATE(r.start_date) = '$today_date' ORDER BY r.start_date ASC LIMIT 6");
$list_returns = $conn->query("SELECT r.id, r.customer_name, b.brand, b.model_name FROM rentals r JOIN bikes b ON r.bike_id = b.id WHERE r.status = 'active' AND DATE(r.end_date) = '$today_date' ORDER BY r.end_date ASC LIMIT 6");
$list_overdue = $conn->query("SELECT r.id, r.customer_name, b.brand, b.model_name FROM rentals r JOIN bikes b ON r.bike_id = b.id WHERE r.status = 'active' AND r.end_date < '$today_date' ORDER BY r.end_date ASC LIMIT 6");

$recent_activity = $conn->query("SELECT r.customer_name, b.model_name, r.status, r.start_date 
                                 FROM rentals r 
                                 JOIN bikes b ON r.bike_id = b.id 
                                 ORDER BY r.id DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/jpeg" href="rk rental logo.jpg">
    <title>RK Rental | Command Center</title>
    <link href="assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/vendor/fontawesome/all.min.css">
    <script src="assets/vendor/chartjs/chart.js"></script>
    <style>
        :root {
            --rk-dark: #0a0a0a;
            --rk-red: #ff4d4d;
            --glass: rgba(18, 18, 18, 0.84);
            --rk-border: rgba(255, 255, 255, 0.14);
            --rk-muted: #b8b8b8;
            --rk-card: #111;
            --rk-bg-layer:
                radial-gradient(circle at 25% 25%, rgba(255, 255, 255, 0.03) 0 1px, transparent 1.3px) 0 0 / 18px 18px,
                radial-gradient(circle at 75% 75%, rgba(255, 255, 255, 0.018) 0 1px, transparent 1.3px) 9px 9px / 18px 18px,
                linear-gradient(180deg, #111111 0%, #090909 56%, #050505 100%);
        }
        body { background-color: var(--rk-dark); background-image: var(--rk-bg-layer); color: #fff; margin: 0; display: flex; font-family: 'Inter', sans-serif; min-height: 100vh; background-attachment: fixed; }
        #main-content { flex-grow: 1; padding: 30px; background: transparent; }
        
        .header-card { background: var(--glass); border: 1px solid var(--rk-border); border-left: 4px solid var(--rk-red); padding: 20px 30px; border-radius: 20px; backdrop-filter: blur(10px); position: relative; z-index: 1070; }

        /* Smaller Stats Cards */
        .card-stat { border: 1px solid var(--rk-border); border-radius: 16px; background: var(--rk-card); padding: 15px 10px; transition: 0.3s; text-decoration: none; display: block; border-bottom: 4px solid transparent; position: relative; z-index: 1; }
        .card-stat.is-disabled { pointer-events: none; opacity: 0.6; }
        .card-stat:hover { transform: translateY(-5px); background: #161616; border-bottom-color: var(--rk-red); }
        .stat-icon { font-size: 1.5rem; margin-bottom: 8px; opacity: 0.8; }
        .stat-value { font-family: 'Orbitron'; font-size: 1.6rem; font-weight: 800; display: block; line-height: 1; }
        .stat-label { font-family: 'Orbitron'; font-size: 0.65rem; color: var(--rk-muted); text-transform: uppercase; letter-spacing: 1px; margin-top: 5px; }
        .fleet-status-value { font-family: 'Orbitron'; font-size: 1.25rem; font-weight: 800; display: block; line-height: 1; }
        .fleet-status-label { font-family: 'Orbitron'; font-size: 0.65rem; color: var(--rk-muted); text-transform: uppercase; letter-spacing: 1px; margin-top: 6px; display: block; }

        .glass-panel { background: var(--glass); border: 1px solid var(--rk-border); border-radius: 20px; padding: 20px; height: 100%; backdrop-filter: blur(10px); position: relative; z-index: 1; }
        .feed-item { border-left: 2px solid #333; padding-left: 20px; position: relative; padding-bottom: 15px; }
        .feed-item::before { content: ''; position: absolute; left: -6px; top: 0; width: 10px; height: 10px; border-radius: 50%; background: var(--rk-red); }
        
        .notification-badge { position: absolute; top: -6px; right: -6px; min-width: 18px; height: 18px; display: inline-flex; align-items: center; justify-content: center; background: #dc3545; color: white; font-size: 0.65rem; padding: 0 5px; border-radius: 999px; border: 2px solid #141414; line-height: 1; }
        .ring-animation { animation: ring 2s infinite; color: #ffc107 !important; }
        @keyframes ring { 0% { transform: rotate(0); } 10% { transform: rotate(15deg); } 20% { transform: rotate(-15deg); } 30% { transform: rotate(10deg); } 50% { transform: rotate(0); } }
        .cursor-pointer { cursor: pointer; }
        .dropdown-menu { z-index: 1075; }
        .dropdown-item .text-muted { color: #9aa0a6 !important; }
        .notification-wrapper { position: relative; z-index: 1065; }
        .notification-menu {
            min-width: 280px;
            background: linear-gradient(180deg, #1b1f24 0%, #101214 100%);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.45);
            font-family: "Inter", "Segoe UI", "Tahoma", "Verdana", "Arial", sans-serif !important;
        }
        .notification-menu .dropdown-item {
            font-family: "Inter", "Segoe UI", "Tahoma", "Verdana", "Arial", sans-serif !important;
            color: #e6e6e6;
        }
        .notification-header {
            background: #0f1113;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            letter-spacing: 1px;
        }
        .notif-section {
            font-family: "Inter", "Segoe UI", "Tahoma", "Verdana", "Arial", sans-serif !important;
            text-transform: uppercase;
            font-size: 0.65rem;
            letter-spacing: 1px;
        }
        .notification-empty {
            color: #e6e6e6 !important;
            background: rgba(255, 255, 255, 0.04);
        }
        .welcome-line {
            color: #d6d6d6 !important;
            font-size: 0.82rem;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        .welcome-line .welcome-name {
            color: #ffffff !important;
            font-weight: 700;
        }
            :root {
}
        body { font-family: \"Inter\", sans-serif; }
        h1, h2, h3, h4, h5, h6 { font-family: var(--rk-font-head) !important; }
        @font-face {
            font-family: "Orbitron";
            src: url("assets/fonts/Orbitron-Regular.woff2") format("woff2"),
                 url("assets/fonts/Orbitron-Regular.ttf") format("truetype");
            font-weight: 400;
            font-style: normal;
            font-display: swap;
        }
        @font-face {
            font-family: "Orbitron";
            src: url("assets/fonts/Orbitron-Bold.woff2") format("woff2"),
                 url("assets/fonts/Orbitron-Bold.ttf") format("truetype");
            font-weight: 700;
            font-style: normal;
            font-display: swap;
        }
        body, button, input, select, textarea, table, th, td, .btn, .form-control, .form-select, .nav-item-link {
            font-family: "Orbitron", "Segoe UI", "Tahoma", "Verdana", "Arial", sans-serif !important;
        }</style>
    <link rel="stylesheet" href="assets/css/offline-ui.css">
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div id="main-content">
        <div class="header-card d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold m-0" style="font-family: 'Orbitron';">STAFF <span class="text-danger">DASHBOARD</span></h4>
                <div class="small welcome-line">WELCOME, <span class="welcome-name"><?php echo strtoupper(htmlspecialchars($welcomeName)); ?>!</span></div>
            </div>
            <div class="d-flex align-items-center">
                <div class="dropdown me-4 notification-wrapper">
                    <div data-bs-toggle="dropdown" class="position-relative cursor-pointer">
                        <i class="fa fa-bell fs-4 text-secondary <?php echo ($total_alerts > 0) ? 'ring-animation' : ''; ?>"></i>
                        <?php if ($total_alerts > 0): ?><span class="notification-badge"><?php echo $total_alerts; ?></span><?php endif; ?>
                    </div>
                    <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end p-0 notification-menu">
                        <li class="p-3 notification-header small"><strong>NOTIFICATIONS</strong></li>
                        <?php if ($count_overdue > 0): ?>
                            <li class="p-2 bg-danger bg-opacity-10 text-danger small px-3 notif-section">Overdue detected!</li>
                            <?php if ($list_overdue && $list_overdue->num_rows > 0): ?>
                                <?php while($row = $list_overdue->fetch_assoc()): ?>
                                    <li>
                                        <a class="dropdown-item py-2 px-3 small" href="rentals.php">
                                            <div class="fw-bold text-danger"><?php echo strtoupper(htmlspecialchars($row['customer_name'])); ?></div>
                                            <div class="text-muted"><?php echo htmlspecialchars($row['brand'] . " " . $row['model_name']); ?></div>
                                        </a>
                                    </li>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if ($count_reserved > 0): ?>
                            <li class="p-2 bg-warning bg-opacity-10 text-warning small px-3 notif-section">Today's Pickups</li>
                            <?php if ($list_reserved && $list_reserved->num_rows > 0): ?>
                                <?php while($row = $list_reserved->fetch_assoc()): ?>
                                    <li>
                                        <a class="dropdown-item py-2 px-3 small" href="today_arrivals.php">
                                            <div class="fw-bold text-warning"><?php echo strtoupper(htmlspecialchars($row['customer_name'])); ?></div>
                                            <div class="text-muted"><?php echo htmlspecialchars($row['brand'] . " " . $row['model_name']); ?></div>
                                        </a>
                                    </li>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if ($count_returns > 0): ?>
                            <li class="p-2 bg-info bg-opacity-10 text-info small px-3 notif-section">Today's Returns</li>
                            <?php if ($list_returns && $list_returns->num_rows > 0): ?>
                                <?php while($row = $list_returns->fetch_assoc()): ?>
                                    <li>
                                        <a class="dropdown-item py-2 px-3 small" href="rentals.php">
                                            <div class="fw-bold text-info"><?php echo strtoupper(htmlspecialchars($row['customer_name'])); ?></div>
                                            <div class="text-muted"><?php echo htmlspecialchars($row['brand'] . " " . $row['model_name']); ?></div>
                                        </a>
                                    </li>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if ($total_alerts === 0): ?>
                            <li class="p-3 small notification-empty">No alerts for today.</li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="text-end border-start ps-4 border-secondary">
                    <div class="fw-bold" id="liveTime" style="font-family: 'Orbitron';"><?php echo date('h:i A'); ?></div>
                    <div class="text-secondary small text-uppercase" id="liveDate"><?php echo date('M d, Y'); ?></div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-3"><a href="available_units.php" class="card-stat text-center"><i class="fa fa-motorcycle stat-icon text-success"></i><span class="stat-value text-success"><?php echo $count_avail; ?></span><span class="stat-label">Units Ready</span></a></div>
            <div class="col-md-3"><a href="return_bigbike.php" class="card-stat text-center"><i class="fa fa-key stat-icon text-danger"></i><span class="stat-value text-danger"><?php echo $count_rented; ?></span><span class="stat-label">On the Road</span></a></div>
            <div class="col-md-3"><a href="today_arrivals.php" class="card-stat text-center"><i class="fa fa-calendar-check stat-icon text-warning"></i><span class="stat-value text-warning"><?php echo $count_reserved; ?></span><span class="stat-label">Today's Pickups</span></a></div>
            <div class="col-md-3"><span class="card-stat text-center is-disabled"><i class="fa fa-tools stat-icon text-secondary"></i><span class="stat-value text-secondary"><?php echo $count_maint; ?></span><span class="stat-label">Maintenance</span></span></div>
        </div>

        <div class="row g-4">
            <div class="col-md-8">
                <div class="glass-panel">
                    <h6 class="mb-4 fw-bold text-uppercase" style="font-family: 'Orbitron'; font-size: 0.9rem; color: var(--rk-red);">
                        <i class="fa fa-stream me-2"></i>Recent Bookings
                    </h6>
                    <div class="activity-container">
                        <?php if ($recent_activity && $recent_activity->num_rows > 0): ?>
                            <?php while($act = $recent_activity->fetch_assoc()): ?>
                            <div class="feed-item">
                                <div class="d-flex justify-content-between">
                                    <span class="fw-bold text-white"><?php echo strtoupper($act['customer_name']); ?></span>
                                    <span class="text-secondary" style="font-size: 0.8rem;"><?php echo date('M d, Y', strtotime($act['start_date'])); ?></span>
                                </div>
                                <div class="text-secondary">Booking for <span class="text-danger"><?php echo $act['model_name']; ?></span> status is <strong><?php echo strtoupper($act['status']); ?></strong></div>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="text-secondary italic">No recent activity found.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="glass-panel text-center">
                    <h6 class="mb-4 fw-bold text-uppercase text-start" style="font-family: 'Orbitron'; font-size: 0.9rem; color: #0dcaf0;">
                        <i class="fa fa-chart-pie me-2"></i>Fleet Utilization
                    </h6>
                    <div style="height: 220px; position: relative;">
                        <canvas id="fleetDonutChart"></canvas>
                    </div>
                    <div class="mt-4 row g-0 text-center">
                        <div class="col-4">
                            <span class="fleet-status-value text-success"><?php echo $count_avail; ?></span>
                            <span class="fleet-status-label">Ready</span>
                        </div>
                        <div class="col-4">
                            <span class="fleet-status-value text-danger"><?php echo $count_rented; ?></span>
                            <span class="fleet-status-label">Rented</span>
                        </div>
                        <div class="col-4">
                            <span class="fleet-status-value text-secondary"><?php echo $count_maint; ?></span>
                            <span class="fleet-status-label">Shop</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
    <script>
        function updateLiveClock() {
            const now = new Date();
            const timeText = now.toLocaleTimeString('en-US', {
                hour: '2-digit',
                minute: '2-digit',
                hour12: true,
                timeZone: 'Asia/Manila'
            });
            const dateText = now.toLocaleDateString('en-US', {
                month: 'short',
                day: '2-digit',
                year: 'numeric',
                timeZone: 'Asia/Manila'
            });

            document.getElementById('liveTime').textContent = timeText;
            document.getElementById('liveDate').textContent = dateText;
        }

        updateLiveClock();
        setInterval(updateLiveClock, 1000);

        const ctx = document.getElementById('fleetDonutChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Available', 'Active Rentals', 'Maintenance'],
                datasets: [{
                    data: [<?php echo $count_avail; ?>, <?php echo $count_rented; ?>, <?php echo $count_maint; ?>],
                    backgroundColor: ['#198754', '#dc3545', '#6c757d'],
                    borderColor: '#111',
                    borderWidth: 6,
                    hoverOffset: 10
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        titleFont: { family: 'Orbitron', size: 12, weight: '600' },
                        bodyFont: { family: 'Orbitron', size: 12, weight: '500' }
                    }
                },
                cutout: '70%'
            }
        });
    </script>
</body>
</html>













