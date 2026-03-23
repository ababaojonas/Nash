<?php
session_start();
include 'db_connect.php';

// Security: Only Admins can enter
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// --- DATA FETCHING ---
$total_bikes = $conn->query("SELECT COUNT(*) as count FROM bikes")->fetch_assoc()['count'] ?? 0;
$rented_bikes = $conn->query("SELECT COUNT(*) as count FROM bikes WHERE status='rented'")->fetch_assoc()['count'] ?? 0;
$maint_bikes = $conn->query("SELECT COUNT(*) as count FROM bikes WHERE status='maintenance'")->fetch_assoc()['count'] ?? 0;
$avail_bikes = $total_bikes - ($rented_bikes + $maint_bikes);

$total_revenue = $conn->query("SELECT SUM(total_price + late_fee) as total FROM rentals")->fetch_assoc()['total'] ?? 0;
$total_staff = $conn->query("SELECT COUNT(*) as count FROM users WHERE role='staff'")->fetch_assoc()['count'] ?? 0;

// --- REVENUE CHART DATA ---
$months = [];
$amounts = [];

for ($i = 5; $i >= 0; $i--) {
    $month_start = date('Y-m-01', strtotime("-$i months"));
    $month_end = date('Y-m-t', strtotime("-$i months"));
    $month_label = date('F', strtotime("-$i months"));
    
    $query = $conn->query("SELECT SUM(total_price + late_fee) as amt FROM rentals WHERE start_date BETWEEN '$month_start' AND '$month_end'");
    $row = $query->fetch_assoc();
    
    $months[] = $month_label;
    $amounts[] = (int)($row['amt'] ?? 0);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/jpeg" href="rk rental logo.jpg">
    <title>RK Rental | Admin Command Center</title>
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
            --rk-bg-layer:
                radial-gradient(circle at 25% 25%, rgba(255, 255, 255, 0.03) 0 1px, transparent 1.3px) 0 0 / 18px 18px,
                radial-gradient(circle at 75% 75%, rgba(255, 255, 255, 0.018) 0 1px, transparent 1.3px) 9px 9px / 18px 18px,
                linear-gradient(180deg, #111111 0%, #090909 56%, #050505 100%);
        }

        body {
            background-color: var(--rk-dark);
            background-image: var(--rk-bg-layer);
            color: #fff;
            margin: 0;
            font-family: 'Inter', sans-serif;
            display: flex; 
            min-height: 100vh;
            background-attachment: fixed;
        }

        .main-content { margin-left: 0; flex-grow: 1; padding: 40px; }
        
        .glass-card {
            background: var(--glass);
            border: 1px solid var(--rk-border);
            box-shadow: 0 6px 18px rgba(0,0,0,0.45);
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 20px;
            backdrop-filter: blur(10px);
        }
        
        .stat-val { font-family: 'Orbitron'; font-size: 1.8rem; font-weight: 700; margin: 0; color: #fff; }
        .stat-label { font-size: 0.7rem; text-transform: uppercase; color: var(--rk-muted); letter-spacing: 2px; }
        .revenue-orbitron {
            font-family: 'Orbitron', "Segoe UI Symbol", "Arial Unicode MS", "Noto Sans", "DejaVu Sans", "Segoe UI", Arial, sans-serif !important;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        .fleet-status-value { font-family: 'Orbitron'; font-size: 1.25rem; font-weight: 800; display: block; line-height: 1; }
        .fleet-status-label { font-family: 'Orbitron'; font-size: 0.65rem; color: var(--rk-muted); text-transform: uppercase; letter-spacing: 1px; margin-top: 6px; display: block; }

        .chart-container { position: relative; height: 280px; width: 100%; }
        .donut-container { position: relative; height: 220px; width: 100%; }

        .log-container { background: rgba(0, 0, 0, 0.3); border-radius: 12px; }
        .log-row { display: flex; align-items: center; padding: 15px 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
        .log-icon { width: 40px; height: 40px; border-radius: 8px; background: rgba(255, 77, 77, 0.2); display: flex; align-items: center; justify-content: center; margin-right: 15px; color: var(--rk-red); }
        .log-price { font-family: 'Orbitron'; color: #2ecc71; font-size: 0.9rem; }
        .currency-safe {
            font-family: "Segoe UI Symbol", "Arial Unicode MS", "Noto Sans", "DejaVu Sans", "Segoe UI", Arial, sans-serif !important;
        }
        .currency-safe.revenue-orbitron {
            font-family: 'Orbitron', "Segoe UI Symbol", "Arial Unicode MS", "Noto Sans", "DejaVu Sans", "Segoe UI", Arial, sans-serif !important;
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

<main class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-5">
        <div>
            <h3 class="fw-bold mb-0" style="font-family: 'Orbitron';">ADMIN <span class="text-danger">DASHBOARD</span></h3>
            <h6 class="mb-0 fw-bold">Welcome, <?php echo $_SESSION['full_name']; ?>!</h6>
        </div>
        <span class="badge bg-danger p-2" style="font-size: 0.6rem;">ADMIN ACCESS</span>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="glass-card text-center"><p class="stat-label">Total Units</p><h2 class="stat-val"><?php echo $total_bikes; ?></h2></div></div>
        <div class="col-md-3"><div class="glass-card text-center"><p class="stat-label">Deployments</p><h2 class="stat-val text-danger"><?php echo $rented_bikes; ?></h2></div></div>
        <div class="col-md-3"><div class="glass-card text-center"><p class="stat-label">Revenue</p><h2 class="stat-val text-success currency-safe revenue-orbitron"><?php echo ($total_revenue >= 1000000) ? "&#8369;" . number_format($total_revenue / 1000000, 1) . "M" : "&#8369;" . number_format($total_revenue / 1000, 1) . "K"; ?></h2></div></div>
        <div class="col-md-3"><div class="glass-card text-center"><p class="stat-label">Total Staff</p><h2 class="stat-val"><?php echo $total_staff; ?></h2></div></div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-8"><div class="glass-card"><p class="stat-label mb-4">Monthly Revenue Growth</p><div class="chart-container"><canvas id="revenueChart"></canvas></div></div></div>
        <div class="col-lg-4">
            <div class="glass-card text-center">
                <h6 class="mb-4 fw-bold text-uppercase text-start" style="font-family: 'Orbitron'; font-size: 0.9rem; color: #0dcaf0;">
                    <i class="fa fa-chart-pie me-2"></i>Fleet Utilization
                </h6>
                <div class="donut-container">
                    <canvas id="utilizationChart"></canvas>
                </div>
                <div class="mt-4 row g-0 text-center">
                    <div class="col-4">
                        <span class="fleet-status-value text-success"><?php echo $avail_bikes; ?></span>
                        <span class="fleet-status-label">Ready</span>
                    </div>
                    <div class="col-4">
                        <span class="fleet-status-value text-danger"><?php echo $rented_bikes; ?></span>
                        <span class="fleet-status-label">Rented</span>
                    </div>
                    <div class="col-4">
                        <span class="fleet-status-value text-secondary"><?php echo $maint_bikes; ?></span>
                        <span class="fleet-status-label">Shop</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="glass-card">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <p class="stat-label mb-0">Recent Activity Logs</p>
            <a href="rental_history.php" class="btn btn-sm btn-outline-danger" style="font-size: 0.6rem;">FULL HISTORY</a>
        </div>
        <div class="log-container">
            <?php 
            $recent = $conn->query("SELECT r.*, b.model_name FROM rentals r JOIN bikes b ON r.bike_id = b.id ORDER BY r.id DESC LIMIT 5");
            while($row = $recent->fetch_assoc()): ?>
            <div class="log-row">
                <div class="log-icon"><i class="fa fa-motorcycle"></i></div>
                <div class="flex-grow-1"><h6><?php echo $row['customer_name']; ?></h6><p class="mb-0 text-secondary" style="font-size:0.7rem;">Unit: <?php echo $row['model_name']; ?></p></div>
                <div class="text-end"><span class="log-price currency-safe">&#8369;<?php echo number_format($row['total_price'] + $row['late_fee'], 0); ?></span></div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</main>

<script>
    // Revenue Line Chart - Solid Circles
    new Chart(document.getElementById('revenueChart').getContext('2d'), {
        type: 'line',
        data: {
            labels: <?php echo json_encode($months); ?>,
            datasets: [{
                data: <?php echo json_encode($amounts); ?>,
                borderColor: '#ff4d4d',
                backgroundColor: 'rgba(255, 77, 77, 0.1)',
                fill: true,
                tension: 0.4,
                pointRadius: 6,
                pointBackgroundColor: '#ff4d4d',
                pointBorderColor: '#ff4d4d',
                pointBorderWidth: 2,
                pointStyle: 'circle'
            }]
        },
        options: { 
            responsive: true, 
            maintainAspectRatio: false, 
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const value = Number(context.raw || 0);
                            return '₱' + value.toLocaleString('en-PH');
                        }
                    }
                }
            }, 
            scales: { 
                y: {
                    grid: { color: '#222' },
                    ticks: {
                        color: '#666',
                        callback: function(value) {
                            return '₱' + Number(value || 0).toLocaleString('en-PH');
                        }
                    }
                }, 
                x: { grid: { display: false }, ticks: { color: '#666' } } 
            } 
        }
    });

    // Fleet Doughnut Chart (same style as staff dashboard)
    new Chart(document.getElementById('utilizationChart').getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: ['Available', 'Active Rentals', 'Maintenance'],
            datasets: [{
                data: [<?php echo $avail_bikes; ?>, <?php echo $rented_bikes; ?>, <?php echo $maint_bikes; ?>],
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















