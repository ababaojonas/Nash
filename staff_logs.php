<?php
session_start();
include 'db_connect.php';

// Security: Only Admins can enter
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Handle Date Search
$search_date = isset($_GET['search_date']) ? $_GET['search_date'] : '';

/** * SQL Logic: Updated to include 'u.role' and date filtering */
$query = "SELECT 
            u.full_name, 
            u.username,
            u.role, 
            DATE(l1.timestamp) as log_date,
            l1.timestamp as time_in,
            (SELECT l2.timestamp 
             FROM staff_logs l2 
             WHERE l2.user_id = l1.user_id 
             AND l2.action = 'logout' 
             AND l2.timestamp > l1.timestamp 
             ORDER BY l2.timestamp ASC LIMIT 1) as time_out
          FROM staff_logs l1
          JOIN users u ON l1.user_id = u.id
          WHERE l1.action = 'login'";

if (!empty($search_date)) {
    $query .= " AND DATE(l1.timestamp) = '$search_date'";
}

$query .= " ORDER BY l1.timestamp DESC LIMIT 100";

$logs = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <link rel="icon" type="image/jpeg" href="rk rental logo.jpg">
    <title>RK Rental | Staff Logs</title>
    <link href="assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/vendor/fontawesome/all.min.css">
    <script src="assets/vendor/sweetalert2/sweetalert2.all.min.js"></script>
    
    <style>
        :root {
            --rk-dark: #0a0a0a;
            --rk-red: #ff4d4d;
            --glass: rgba(18, 18, 18, 0.84);
            --rk-border: rgba(255, 255, 255, 0.14);
            --rk-muted: #b8b8b8;
}

    body {
        background: var(--rk-dark);
        color: #fff;
        margin: 0;
        min-height: 100vh;
        background-attachment: fixed;
    }
        h1, h2, h3, h4, h5, h6 { font-family: var(--rk-font-head) !important; }
        /* MAIN CONTENT */
        .main-content { width: 100%; padding: 0 40px 40px; }
        @media (max-width: 991px) {
            .main-content { padding: 24px; }
        }
        .page-header { border-left: 4px solid var(--rk-red); padding-left: 20px; margin-bottom: 40px; display: flex; justify-content: space-between; align-items: center; }

        /* DESIGNED SEARCH & CLEAR SECTION */
        .search-area { display: flex; align-items: center; gap: 15px; }
        
        .search-box-wrapper {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid var(--rk-border);
            border-radius: 10px;
            padding: 5px 15px;
            display: flex;
            align-items: center;
            transition: 0.3s;
        }
        .search-box-wrapper:hover { border-color: var(--rk-red); box-shadow: 0 0 10px rgba(255, 77, 77, 0.2); }
        
        .search-box-wrapper i { color: var(--rk-red); font-size: 0.9rem; margin-right: 10px; }
        
        .search-box-wrapper input[type="date"] {
            background: transparent;
            border: none;
            color: #fff;
            font-family: 'Orbitron';
            font-size: 0.8rem;
            outline: none;
            cursor: pointer;
        }
        .search-box-wrapper input[type="date"]::-webkit-calendar-picker-indicator { filter: invert(1); opacity: 0.7; cursor: pointer; }

        .btn-clear-filter {
            background: rgba(255, 77, 77, 0.1);
            color: var(--rk-red);
            border: 1px solid var(--rk-red);
            border-radius: 6px;
            padding: 6px 12px;
            font-family: 'Orbitron';
            font-size: 0.65rem;
            text-decoration: none;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: 0.3s;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .btn-clear-filter:hover { background: var(--rk-red); color: #fff; }

        /* LOG CARD BOX */
        .log-card {
            background: var(--glass) !important;
            border: 1px solid var(--rk-border);
            border-radius: 16px; 
            padding: 0 25px 25px 25px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            max-height: 75vh; 
            overflow-y: auto; 
            position: relative;
        }

        /* CUSTOM RED SCROLLBAR */
        .log-card::-webkit-scrollbar { width: 6px; }
        .log-card::-webkit-scrollbar-track { background: transparent; }
        .log-card::-webkit-scrollbar-thumb { background: var(--rk-red); border-radius: 10px; }

        .custom-dark-table {
            width: 100%;
            color: #fff !important;
            border-collapse: separate; 
            border-spacing: 0;
        }

        /* FIXED HEADER */
        .custom-dark-table thead th {
            position: sticky;
            top: 0;
            background: #0d0d0d; 
            z-index: 100;
            color: #ffffff !important; 
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 2px;
            font-family: 'Orbitron';
            border-bottom: 2px solid var(--rk-red) !important;
            padding: 25px 10px 15px 10px;
            text-align: left;
            text-shadow: 0 2px 5px rgba(0,0,0,1);
        }

        .custom-dark-table tbody tr { border-bottom: 1px solid rgba(255,255,255,0.1) !important; }
        .custom-dark-table tbody tr:hover { background: rgba(255,77,77,0.1) !important; }
        .custom-dark-table td { padding: 18px 10px; color: #fff !important; vertical-align: middle; }

        .staff-name { font-family: 'Orbitron'; font-weight: 700; font-size: 0.95rem; color: #ffffff; display: block; }
        .staff-user { font-size: 0.8rem; color: var(--rk-red); font-weight: 600; }
        
        .role-badge {
            font-family: 'Orbitron';
            font-size: 0.65rem;
            letter-spacing: 1px;
            padding: 4px 10px;
            border-radius: 4px;
            text-transform: uppercase;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #bbb;
        }
        .role-admin { border-color: var(--rk-red); color: var(--rk-red); background: rgba(255, 77, 77, 0.1); }

        .shift-date { color: #ffffff !important; font-weight: 600; font-size: 0.9rem; } 
        .time-badge { font-family: 'Orbitron'; font-size: 0.75rem; padding: 6px 14px; border-radius: 6px; display: inline-block; min-width: 125px; text-align: center; }
        
        .bg-in { background: rgba(0, 255, 127, 0.15); color: #00ff7f; border: 1px solid rgba(0, 255, 127, 0.4); }
        .bg-out { background: rgba(255, 77, 77, 0.15); color: #ff4d4d; border: 1px solid rgba(255, 77, 77, 0.4); }
        .bg-active { background: rgba(255, 193, 7, 0.2); color: #ffc107; border: 1px dashed #ffc107; font-weight: 700; }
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
        }
    </style>
    <link rel="stylesheet" href="assets/css/offline-ui.css">
</head>
<body>

<?php include 'sidebar.php'; ?>

<main class="main-content">
    <div class="page-header">
        <div>
            <h3 class="fw-bold mb-0" style="font-family: 'Orbitron';">STAFF <span class="text-danger">LOGS</span></h3>
            <p class="small mb-0" style="color: #ccc;">Monitor employee attendance and history.</p>
        </div>

        <div class="search-area">
            <?php if(!empty($search_date)): ?>
                <a href="staff_logs.php" class="btn-clear-filter">
                    <i class="fa fa-times-circle"></i> Clear
                </a>
            <?php endif; ?>

            <form method="GET" action="staff_logs.php" class="search-box-wrapper">
                <i class="fa fa-calendar-alt"></i>
                <input type="date" name="search_date" value="<?= htmlspecialchars($search_date) ?>" onchange="this.form.submit()">
            </form>
        </div>
    </div>

    <div class="log-card">
        <table class="custom-dark-table">
            <thead>
                <tr>
                    <th>Personnel</th>
                    <th>Role</th>
                    <th>Shift Date</th>
                    <th>Time In</th>
                    <th>Time Out</th>
                </tr>
            </thead>
            <tbody>
                <?php if($logs && $logs->num_rows > 0): ?>
                    <?php while($row = $logs->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <span class="staff-name"><?= htmlspecialchars($row['full_name']) ?></span>
                            <span class="staff-user">@<?= htmlspecialchars($row['username']) ?></span>
                        </td>
                        <td>
                            <span class="role-badge <?= (strtolower($row['role']) == 'admin') ? 'role-admin' : '' ?>">
                                <?= htmlspecialchars($row['role']) ?>
                            </span>
                        </td>
                        <td>
                            <div class="shift-date"><?= date('M d, Y', strtotime($row['log_date'])) ?></div>
                        </td>
                        <td>
                            <div class="time-badge bg-in">
                                <i class="fa fa-sign-in-alt me-2"></i><?= date('h:i A', strtotime($row['time_in'])) ?>
                            </div>
                        </td>
                        <td>
                            <?php if($row['time_out']): ?>
                                <div class="time-badge bg-out">
                                    <i class="fa fa-sign-out-alt me-2"></i><?= date('h:i A', strtotime($row['time_out'])) ?>
                                </div>
                            <?php else: ?>
                                <div class="time-badge bg-active">ACTIVE NOW</div>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center py-5" style="color: #fff; opacity: 0.6;">
                            <i class="fa fa-calendar-times d-block mb-3" style="font-size: 2.5rem; color: var(--rk-red);"></i>
                            <b>No records found for this date.</b>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>


</body>
</html>
















